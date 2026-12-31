<?php
/**
 * Value sources.
 *
 * A group attribute row can take its value from somewhere other than the text
 * typed into Specifico. The row stores a source reference next to its typed
 * value, and the typed value becomes the fallback:
 *
 *   acf:field_abc123        an ACF field
 *   wc_attr:pa_material     a global WooCommerce attribute
 *   wc_attr:sleeve-length   a custom attribute, by its sanitized name
 *   wc_field:weight         WooCommerce product data, see WC_FIELDS
 *
 * Precedence for a product that inherits its mapped table:
 *
 *   value typed for the variation  >  value typed on the product  >
 *   the variation's own WooCommerce value (wc_attr, wc_field)  >
 *   source value  >  typed table value
 *
 * A custom table copied from a table (1.0.13+) keeps each row's source and the
 * typed value as `fallback`: a value typed on the product wins, an empty one
 * reads the source, then the fallback. See apply_custom().
 *
 * @package specifico
 */

namespace WpAxiom\Specifico;

if ( ! defined( 'ABSPATH' ) ) exit;

class Value_Source {

	/**
	 * ACF field types a row can read from. Every one of them resolves to a
	 * short string; layout and relational fields (repeater, group, image,
	 * relationship, ...) are left out on purpose.
	 */
	const ACF_TYPES = [
		'text',
		'textarea',
		'number',
		'range',
		'email',
		'url',
		'select',
		'radio',
		'button_group',
		'checkbox',
		'true_false',
	];

	/**
	 * WooCommerce product data a row can read, as the key of a `wc_field`
	 * reference.
	 */
	const WC_FIELDS = [ 'weight', 'dimensions', 'length', 'width', 'height', 'sku', 'gtin' ];

	/**
	 * Whether Advanced Custom Fields (free or Pro) is loaded.
	 *
	 * @return bool
	 */
	public static function acf_active() {
		return function_exists( 'get_field' ) && function_exists( 'acf_get_field_groups' ) && function_exists( 'acf_get_fields' );
	}

	/**
	 * Normalize a stored or submitted source reference.
	 *
	 * @param mixed $source Raw value.
	 * @return string "type:key", or '' for a typed value.
	 */
	public static function sanitize( $source ) {
		if ( ! is_string( $source ) ) {
			return '';
		}

		$source = trim( $source );

		// WooCommerce percent-encodes attribute keys in non-Latin scripts, so
		// "%d1%86" is part of a valid attribute reference.
		if ( ! preg_match( '/^([a-z0-9_]+):((?:[A-Za-z0-9_\-]|%[A-Fa-f0-9]{2})+)$/', $source, $m ) ) {
			return '';
		}

		if ( 'wc_attr' !== $m[1] && false !== strpos( $m[2], '%' ) ) {
			return '';
		}

		if ( 'wc_field' === $m[1] && ! in_array( $m[2], self::WC_FIELDS, true ) ) {
			return '';
		}

		/**
		 * Filters the source types a row may reference.
		 *
		 * Add a type here, then resolve it with the `specifico_source_value` filter.
		 *
		 * @since 1.0.12
		 *
		 * @param string[] $types Allowed source types.
		 */
		$types = (array) apply_filters( 'specifico_source_types', [ 'acf', 'wc_attr', 'wc_field' ] );

		return in_array( $m[1], $types, true ) ? $m[1] . ':' . $m[2] : '';
	}

	/**
	 * Normalize the source of a submitted row.
	 *
	 * A custom attribute is submitted by the name the merchant typed, in
	 * `sourceName`, next to an open "wc_attr:" reference. The key is built here
	 * so it always matches the one WooCommerce uses.
	 *
	 * @since 1.0.15
	 *
	 * @param array $row Submitted attribute row.
	 * @return string See sanitize().
	 */
	public static function sanitize_row( array $row ) {
		$source = $row['source'] ?? '';

		if ( 'wc_attr:' === $source && isset( $row['sourceName'] ) && is_scalar( $row['sourceName'] ) ) {
			$source .= sanitize_title( (string) $row['sourceName'] );
		}

		return self::sanitize( $source );
	}

	/**
	 * Whether a reference reads WooCommerce data, which variations can hold
	 * their own version of.
	 *
	 * @since 1.0.15
	 *
	 * @param mixed $source Source reference.
	 * @return bool
	 */
	public static function is_wc( $source ) {
		return is_string( $source ) && ( 0 === strpos( $source, 'wc_attr:' ) || 0 === strpos( $source, 'wc_field:' ) );
	}

	/**
	 * Every field the group editor offers, in menu order.
	 *
	 * @since 1.0.15
	 *
	 * @return array[] { value, label, group, type }; `type` is "wc_attr" or
	 *                 "wc_field", or the field type for an ACF field.
	 */
	public static function fields() {
		return array_merge( self::wc_attributes(), self::wc_fields(), self::acf_fields() );
	}

	/**
	 * Global WooCommerce attributes. Custom attributes live on each product
	 * with no central list, so they are linked by name instead.
	 *
	 * @return array[] See fields(). `name` is the attribute's own label.
	 */
	private static function wc_attributes() {
		if ( ! function_exists( 'wc_get_attribute_taxonomies' ) ) {
			return [];
		}

		$out = [];

		foreach ( (array) wc_get_attribute_taxonomies() as $attribute ) {
			$source = self::sanitize( 'wc_attr:' . sanitize_title( wc_attribute_taxonomy_name( $attribute->attribute_name ) ) );
			$name   = '' !== (string) $attribute->attribute_label ? (string) $attribute->attribute_label : (string) $attribute->attribute_name;

			if ( '' === $source ) {
				continue;
			}

			$out[] = [
				'value' => $source,
				/* translators: %s: WooCommerce attribute or product data name. */
				'label' => sprintf( __( 'Woo · %s', 'specifico' ), $name ),
				'name'  => $name,
				'group' => '',
				'type'  => 'wc_attr',
			];
		}

		usort(
			$out,
			static function ( $a, $b ) {
				return strnatcasecmp( $a['name'], $b['name'] );
			}
		);

		return $out;
	}

	/**
	 * WooCommerce product data a row can read on this site.
	 *
	 * @return array[] See fields().
	 */
	private static function wc_fields() {
		if ( ! class_exists( 'WC_Product' ) ) {
			return [];
		}

		$names = [
			'weight'     => __( 'Weight', 'specifico' ),
			'dimensions' => __( 'Dimensions', 'specifico' ),
			'length'     => __( 'Length', 'specifico' ),
			'width'      => __( 'Width', 'specifico' ),
			'height'     => __( 'Height', 'specifico' ),
			'sku'        => __( 'SKU', 'specifico' ),
			'gtin'       => __( 'GTIN', 'specifico' ),
		];

		// WooCommerce 9.1+.
		if ( ! method_exists( 'WC_Product', 'get_global_unique_id' ) ) {
			unset( $names['gtin'] );
		}

		$out = [];

		foreach ( $names as $key => $name ) {
			$out[] = [
				'value' => 'wc_field:' . $key,
				/* translators: %s: WooCommerce attribute or product data name. */
				'label' => sprintf( __( 'Woo · %s', 'specifico' ), $name ),
				'name'  => $name,
				'group' => '',
				'type'  => 'wc_field',
			];
		}

		return $out;
	}

	/**
	 * ACF fields the group editor offers, limited to field groups shown on
	 * products and to the field types listed in ACF_TYPES.
	 *
	 * @return array[] { value: "acf:<field key>", label, group, type }
	 */
	public static function acf_fields() {
		if ( ! self::acf_active() ) {
			return [];
		}

		$out = [];

		foreach ( (array) acf_get_field_groups( [ 'post_type' => 'product' ] ) as $field_group ) {
			foreach ( (array) acf_get_fields( $field_group ) as $field ) {
				if ( empty( $field['key'] ) || ! in_array( $field['type'] ?? '', self::ACF_TYPES, true ) ) {
					continue;
				}

				$out[] = [
					'value' => 'acf:' . $field['key'],
					'label' => '' !== (string) ( $field['label'] ?? '' ) ? (string) $field['label'] : (string) ( $field['name'] ?? '' ),
					'group' => (string) ( $field_group['title'] ?? '' ),
					'type'  => $field['type'],
				];
			}
		}

		// Short labels fit the group editor's column; the field group title is
		// added only where two fields share a label.
		$counts = array_count_values( array_column( $out, 'label' ) );

		foreach ( $out as $i => $item ) {
			$out[ $i ]['label'] = $counts[ $item['label'] ] > 1
				/* translators: 1: ACF field label, 2: ACF field group title. */
				? sprintf( __( 'ACF · %1$s (%2$s)', 'specifico' ), $item['label'], $item['group'] )
				/* translators: %s: ACF field label. */
				: sprintf( __( 'ACF · %s', 'specifico' ), $item['label'] );
		}

		return $out;
	}

	/**
	 * The value a source gives for one product.
	 *
	 * @param string           $source     Source reference.
	 * @param int              $product_id Product ID.
	 * @param \WC_Product|null $product    The product, when already loaded.
	 * @return string Empty string when the source has no value, so the row
	 *                falls back to its typed value.
	 */
	public static function resolve( $source, $product_id, $product = null ) {
		$source = self::sanitize( $source );
		$value  = '';

		if ( '' !== $source ) {
			list( $type, $key ) = explode( ':', $source, 2 );

			if ( 'acf' === $type ) {
				$value = self::acf_value( $key, (int) $product_id );
			} elseif ( self::is_wc( $source ) ) {
				$product = $product instanceof \WC_Product ? $product : self::load_product( $product_id );

				if ( $product ) {
					$value = 'wc_attr' === $type ? self::attribute_value( $key, $product ) : self::product_data( $key, $product );
				}
			}
		}

		return self::filter_value( $value, $source, $product_id );
	}

	/**
	 * A variation's own value for a row that reads WooCommerce data.
	 *
	 * @since 1.0.15
	 *
	 * @param string                $source    Source reference.
	 * @param \WC_Product_Variation $variation Variation.
	 * @param array                 $selected  Chosen options, [ attribute key => slug or
	 *                                         value ], for attributes the variation
	 *                                         leaves as "Any".
	 * @return string Empty string when the variation adds nothing to the
	 *                product's value.
	 */
	public static function variation_value( $source, \WC_Product_Variation $variation, array $selected = [] ) {
		// Not sanitized again: this runs for every row of every variation, the
		// key is only looked up, and stored references are clean already.
		if ( ! self::is_wc( $source ) ) {
			return '';
		}

		list( $type, $key ) = explode( ':', $source, 2 );

		$value = 'wc_attr' === $type
			? self::variation_attribute( $key, $variation, $selected )
			: self::product_data( $key, $variation );

		return '' === $value ? '' : self::filter_value( $value, $source, $variation->get_id() );
	}

	/**
	 * The option a variation has for one attribute, as display text.
	 *
	 * @since 1.0.15
	 *
	 * @param string                $key       Attribute key, as in WC_Product::get_attributes().
	 * @param \WC_Product_Variation $variation Variation.
	 * @param array                 $selected  See variation_value().
	 * @return string Empty string when the attribute is open ("Any") or not
	 *                used for variations.
	 */
	public static function variation_attribute( $key, \WC_Product_Variation $variation, array $selected = [] ) {
		$attributes = $variation->get_attributes();

		if ( ! array_key_exists( $key, $attributes ) ) {
			return '';
		}

		$option = is_scalar( $attributes[ $key ] ) ? (string) $attributes[ $key ] : '';

		if ( '' === $option && isset( $selected[ $key ] ) ) {
			$option = (string) $selected[ $key ];
		}

		if ( '' === $option ) {
			return '';
		}

		return 0 === strpos( $key, 'pa_' ) ? self::option_name( $key, $option ) : $option;
	}

	/**
	 * Name of a global attribute's option. One page asks for the same few
	 * options many times, once per variation and output, so names are kept for
	 * the request until any term changes.
	 *
	 * @param string $key    Attribute key.
	 * @param string $option Term slug.
	 * @return string The slug itself when no term has it.
	 */
	private static function option_name( $key, $option ) {
		static $names = [];

		$id = wp_cache_get_last_changed( 'terms' ) . '|' . get_locale() . '|' . $key . '|' . $option;

		if ( ! isset( $names[ $id ] ) ) {
			// Keys are encoded, taxonomy names are not.
			$taxonomy     = wc_sanitize_taxonomy_name( $key );
			$term         = taxonomy_exists( $taxonomy ) ? get_term_by( 'slug', $option, $taxonomy ) : null;
			$names[ $id ] = $term instanceof \WP_Term ? $term->name : $option;
		}

		return $names[ $id ];
	}

	/**
	 * Load a product when any row of a table reads WooCommerce data, so the
	 * rows share one object.
	 *
	 * @param array $groups     Groups with `source` on value cells.
	 * @param int   $product_id Product ID.
	 * @return \WC_Product|null
	 */
	private static function product_for( array $groups, $product_id ) {
		foreach ( $groups as $group ) {
			foreach ( is_array( $group ) ? (array) ( $group['inputGroups'] ?? [] ) : [] as $row ) {
				if ( self::is_wc( $row[1]['source'] ?? '' ) ) {
					return self::load_product( $product_id );
				}
			}
		}

		return null;
	}

	/**
	 * @param int $product_id Product ID.
	 * @return \WC_Product|null
	 */
	private static function load_product( $product_id ) {
		$product = function_exists( 'wc_get_product' ) ? wc_get_product( (int) $product_id ) : null;

		return $product instanceof \WC_Product ? $product : null;
	}

	/**
	 * Read one attribute of a product as display text, whether or not it is
	 * set to show on the product page.
	 *
	 * @param string      $key     Attribute key, as in WC_Product::get_attributes().
	 * @param \WC_Product $product Product.
	 * @return string
	 */
	private static function attribute_value( $key, \WC_Product $product ) {
		$attributes = $product->get_attributes();
		$attribute  = $attributes[ $key ] ?? null;

		if ( ! $attribute instanceof \WC_Product_Attribute ) {
			return '';
		}

		$options = $attribute->is_taxonomy()
			? wc_get_product_terms( $product->get_id(), $attribute->get_name(), [ 'fields' => 'names' ] )
			: $attribute->get_options();

		return is_array( $options ) ? implode( ', ', array_filter( array_map( 'trim', array_map( 'strval', $options ) ), 'strlen' ) ) : '';
	}

	/**
	 * Read weight, dimensions, SKU or GTIN as display text. A variation without
	 * its own value reports its parent's.
	 *
	 * @param string      $key     One of WC_FIELDS.
	 * @param \WC_Product $product Product or variation.
	 * @return string
	 */
	private static function product_data( $key, \WC_Product $product ) {
		if ( 'sku' === $key ) {
			return (string) $product->get_sku();
		}

		if ( 'gtin' === $key ) {
			return method_exists( $product, 'get_global_unique_id' ) ? (string) $product->get_global_unique_id() : '';
		}

		if ( $product->get_virtual() || ! in_array( $key, self::WC_FIELDS, true ) ) {
			return '';
		}

		// WooCommerce formats an empty weight or size as "N/A", which would hide
		// the row's fallback, so check the values first. has_weight() and
		// has_dimensions() do not help: on a variable product they are also true
		// when only a variation has them.
		if ( 'weight' === $key ) {
			$weight = $product->get_weight();

			return $weight ? (string) wc_format_weight( $weight ) : '';
		}

		$sizes = array_filter( (array) $product->get_dimensions( false ) );

		if ( 'dimensions' !== $key ) {
			$sizes = array_intersect_key( $sizes, [ $key => true ] );
		}

		return $sizes ? (string) wc_format_dimensions( $sizes ) : '';
	}

	/**
	 * Pass a resolved value through the public filter and clean it.
	 *
	 * @param string $value      Resolved value.
	 * @param string $source     Source reference.
	 * @param int    $product_id Product or variation ID.
	 * @return string
	 */
	private static function filter_value( $value, $source, $product_id ) {

		/**
		 * Filters the value a row reads from its source.
		 *
		 * Return an empty string to fall back to the row's typed value.
		 *
		 * @since 1.0.12
		 *
		 * @param string $value      Resolved value.
		 * @param string $source     Source reference, e.g. "acf:field_abc123".
		 * @param int    $product_id Product ID. A variation's ID when a
		 *                           `wc_attr` or `wc_field` row reads that variation.
		 */
		$value = apply_filters( 'specifico_source_value', $value, $source, (int) $product_id );

		$value = is_scalar( $value ) ? trim( (string) $value ) : '';

		// Plain text needs no HTML cleaning, which adds up on a product with
		// many variations and linked rows.
		return preg_match( '/[<>&\x00-\x1F]/', $value ) ? wp_kses_post( $value ) : $value;
	}

	/**
	 * Replace the typed value of every sourced row that has a value for this
	 * product. Rows keep their `source` marker and gain `sourced => true` when
	 * the source supplied the value.
	 *
	 * @param array $groups     Render-ready groups.
	 * @param int   $product_id Product ID.
	 * @return array
	 */
	public static function apply( array $groups, $product_id ) {
		$product = self::product_for( $groups, $product_id );

		foreach ( $groups as $gi => $group ) {
			if ( ! is_array( $group ) || empty( $group['inputGroups'] ) || ! is_array( $group['inputGroups'] ) ) {
				continue;
			}

			foreach ( $group['inputGroups'] as $ri => $row ) {
				if ( empty( $row[1]['source'] ) ) {
					continue;
				}

				$value = self::resolve( $row[1]['source'], $product_id, $product );

				if ( '' !== $value ) {
					$groups[ $gi ]['inputGroups'][ $ri ][1]['value']   = $value;
					$groups[ $gi ]['inputGroups'][ $ri ][1]['sourced'] = true;
				}
			}
		}

		return $groups;
	}

	/**
	 * Resolve sourced rows in a product's custom table.
	 *
	 * A custom table copied from a table keeps each row's source and the
	 * table's typed value as `fallback`. A value typed on the product wins;
	 * an empty one reads the source, then falls back.
	 *
	 * @since 1.0.13
	 *
	 * @param array $groups     The product's `_specifico_groups`.
	 * @param int   $product_id Product ID.
	 * @return array
	 */
	public static function apply_custom( array $groups, $product_id ) {
		$product = self::product_for( $groups, $product_id );

		foreach ( $groups as $gi => $group ) {
			if ( ! is_array( $group ) || empty( $group['inputGroups'] ) || ! is_array( $group['inputGroups'] ) ) {
				continue;
			}

			foreach ( $group['inputGroups'] as $ri => $row ) {
				$cell = $row[1] ?? null;

				if ( ! is_array( $cell ) || empty( $cell['source'] ) ) {
					continue;
				}

				if ( '' !== trim( (string) ( $cell['value'] ?? '' ) ) ) {
					// Typed on the product, so it beats a variation's own value.
					$groups[ $gi ]['inputGroups'][ $ri ][1]['overridden'] = true;
					continue;
				}

				$value = self::resolve( $cell['source'], $product_id, $product );

				if ( '' !== $value ) {
					$groups[ $gi ]['inputGroups'][ $ri ][1]['value']   = $value;
					$groups[ $gi ]['inputGroups'][ $ri ][1]['sourced'] = true;
				} else {
					$groups[ $gi ]['inputGroups'][ $ri ][1]['value'] = (string) ( $cell['fallback'] ?? '' );
				}
			}
		}

		return $groups;
	}

	/**
	 * Add each sourced row's current value for a product as `sourceValue`, for
	 * the product editor's placeholders. Not stored.
	 *
	 * @since 1.0.13
	 *
	 * @param array $groups     Groups with `source` on value cells.
	 * @param int   $product_id Product ID.
	 * @return array
	 */
	public static function annotate( array $groups, $product_id ) {
		$product = self::product_for( $groups, $product_id );

		foreach ( $groups as $gi => $group ) {
			if ( ! is_array( $group ) || empty( $group['inputGroups'] ) || ! is_array( $group['inputGroups'] ) ) {
				continue;
			}

			foreach ( $group['inputGroups'] as $ri => $row ) {
				if ( ! empty( $row[1]['source'] ) ) {
					$groups[ $gi ]['inputGroups'][ $ri ][1]['sourceValue'] = self::plain( self::resolve( $row[1]['source'], $product_id, $product ) );
				}
			}
		}

		return $groups;
	}

	/**
	 * Decode entities for a text input, which shows "&amp;" and "&times;" as
	 * they are.
	 *
	 * @since 1.0.15
	 *
	 * @param string $value Display HTML.
	 * @return string
	 */
	public static function plain( $value ) {
		return html_entity_decode( (string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	}

	/**
	 * Decode the values rows took from their source, for the product editor.
	 *
	 * @since 1.0.15
	 *
	 * @param array $groups Groups after apply().
	 * @return array
	 */
	public static function plain_sourced( array $groups ) {
		foreach ( $groups as $gi => $group ) {
			foreach ( is_array( $group ) ? (array) ( $group['inputGroups'] ?? [] ) : [] as $ri => $row ) {
				if ( ! empty( $row[1]['sourced'] ) ) {
					$groups[ $gi ]['inputGroups'][ $ri ][1]['value'] = self::plain( $row[1]['value'] );
				}
			}
		}

		return $groups;
	}

	/**
	 * Follow a global attribute whose slug changed, in group rows and custom
	 * product tables. WooCommerce moves the products' own data.
	 *
	 * @since 1.0.15
	 *
	 * @param int    $id       Attribute ID.
	 * @param array  $data     Attribute data, `attribute_name` is the new slug.
	 * @param string $old_slug Slug before the update.
	 */
	public static function attribute_renamed( $id, $data, $old_slug ) {
		global $wpdb;

		$new_slug = is_array( $data ) ? (string) ( $data['attribute_name'] ?? '' ) : '';
		$old      = self::sanitize( 'wc_attr:' . sanitize_title( wc_attribute_taxonomy_name( (string) $old_slug ) ) );
		$new      = self::sanitize( 'wc_attr:' . sanitize_title( wc_attribute_taxonomy_name( $new_slug ) ) );

		if ( '' === (string) $old_slug || '' === $new_slug || '' === $old || '' === $new || $old === $new ) {
			return;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Runs only when an attribute slug changes.
		$found = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT post_id, meta_key FROM {$wpdb->postmeta} WHERE meta_key IN ( '_specifico_attr', '_specifico_groups' ) AND meta_value LIKE %s",
				'%' . $wpdb->esc_like( '"' . $old . '"' ) . '%'
			)
		);

		foreach ( $found as $meta ) {
			$value = get_post_meta( (int) $meta->post_id, $meta->meta_key, true );

			if ( ! is_array( $value ) ) {
				continue;
			}

			array_walk_recursive(
				$value,
				static function ( &$item, $key ) use ( $old, $new ) {
					if ( 'source' === $key && $item === $old ) {
						$item = $new;
					}
				}
			);

			update_post_meta( (int) $meta->post_id, $meta->meta_key, wp_slash( $value ) );
		}
	}

	/**
	 * Drop stored product values that are no override on a sourced row: an empty
	 * one, and one that only repeats the row's typed value.
	 *
	 * Clearing a linked row in the metabox saves an empty value, which means
	 * "follow the source again".
	 *
	 * Before 1.0.11 the metabox saved every row of an inherited table, so many
	 * products hold a copy of the typed table value. On a row that now reads a
	 * source, such a copy would hide the source forever, so it is not treated
	 * as an override.
	 *
	 * @param array $groups         Table groups before Value_Source::apply().
	 * @param array $inherit_values Stored `_specifico_inherit_values`.
	 * @return array
	 */
	public static function drop_stale_overrides( array $groups, array $inherit_values ) {
		foreach ( $inherit_values as $gi => $rows ) {
			if ( ! is_array( $rows ) ) {
				continue;
			}
			foreach ( $rows as $ri => $value ) {
				$cell = $groups[ $gi ]['inputGroups'][ $ri ][1] ?? null;

				if ( is_array( $cell ) && ! empty( $cell['source'] ) && in_array( (string) $value, [ '', (string) ( $cell['value'] ?? '' ) ], true ) ) {
					unset( $inherit_values[ $gi ][ $ri ] );
				}
			}
		}

		return array_filter( $inherit_values );
	}

	/**
	 * Read one ACF field as display text.
	 *
	 * Formats: text, textarea, email and url as entered; number and range with
	 * the field's prepend/append text; select, radio, button group and checkbox
	 * as the choice value or label (following the field's Return Format),
	 * several choices joined with ", "; true/false as the field's on/off text,
	 * or Yes/No.
	 *
	 * @param string $field_key  ACF field key (or name).
	 * @param int    $product_id Product ID.
	 * @return string
	 */
	private static function acf_value( $field_key, $product_id ) {
		if ( ! self::acf_active() || ! $product_id ) {
			return '';
		}

		$field = function_exists( 'acf_get_field' ) ? acf_get_field( $field_key ) : null;
		$type  = is_array( $field ) ? ( $field['type'] ?? '' ) : '';

		if ( ! in_array( $type, self::ACF_TYPES, true ) ) {
			return '';
		}

		// The raw value tells "never saved" (null) apart from a saved false.
		$raw = get_field( $field_key, $product_id, false );

		if ( null === $raw ) {
			return '';
		}

		if ( 'true_false' === $type ) {
			// The edit screen saves an unticked box as 0; update_field( false )
			// saves ''. Both mean No.
			$on  = ! empty( $field['ui'] ) && '' !== (string) ( $field['ui_on_text'] ?? '' ) ? $field['ui_on_text'] : __( 'Yes', 'specifico' );
			$off = ! empty( $field['ui'] ) && '' !== (string) ( $field['ui_off_text'] ?? '' ) ? $field['ui_off_text'] : __( 'No', 'specifico' );

			return (string) ( $raw ? $on : $off );
		}

		if ( '' === $raw || ( is_array( $raw ) && empty( $raw ) ) ) {
			return '';
		}

		if ( in_array( $type, [ 'select', 'radio', 'button_group', 'checkbox' ], true ) ) {
			// Follow the field's own "Return Format": a field set to return the
			// value shows the value, "label" and "both" show the label.
			$choices   = is_array( $field['choices'] ?? null ) ? $field['choices'] : [];
			$use_label = 'value' !== ( $field['return_format'] ?? 'value' );
			$labels    = [];

			foreach ( (array) $raw as $choice ) {
				if ( ! is_scalar( $choice ) || '' === (string) $choice ) {
					continue;
				}
				$labels[] = $use_label && isset( $choices[ $choice ] ) ? (string) $choices[ $choice ] : (string) $choice;
			}

			return implode( ', ', $labels );
		}

		if ( is_array( $raw ) || is_object( $raw ) ) {
			return '';
		}

		$value = (string) $raw;

		if ( in_array( $type, [ 'number', 'range' ], true ) ) {
			$prepend = (string) ( $field['prepend'] ?? '' );
			$append  = (string) ( $field['append'] ?? '' );

			if ( '' !== $append ) {
				// "12 hours" but "45%".
				$value .= ( preg_match( '/^[\p{L}\p{N}]/u', $append ) ? ' ' : '' ) . $append;
			}

			$value = $prepend . $value;
		}

		return $value;
	}
}
