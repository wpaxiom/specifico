<?php
/**
 * Value sources.
 *
 * A group attribute row can take its value from somewhere other than the text
 * typed into Specifico. The row stores a source reference ("acf:field_abc123")
 * next to its typed value, and the typed value becomes the fallback.
 *
 * Precedence for a product that inherits its mapped table:
 *
 *   variation value  >  product value  >  source value  >  typed table value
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

		if ( ! preg_match( '/^([a-z0-9_]+):([A-Za-z0-9_\-]+)$/', $source, $m ) ) {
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
		$types = (array) apply_filters( 'specifico_source_types', [ 'acf' ] );

		return in_array( $m[1], $types, true ) ? $m[1] . ':' . $m[2] : '';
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
	 * @param string $source     Source reference.
	 * @param int    $product_id Product ID.
	 * @return string Empty string when the source has no value, so the row
	 *                falls back to its typed value.
	 */
	public static function resolve( $source, $product_id ) {
		$source = self::sanitize( $source );
		$value  = '';

		if ( '' !== $source ) {
			list( $type, $key ) = explode( ':', $source, 2 );

			if ( 'acf' === $type ) {
				$value = self::acf_value( $key, (int) $product_id );
			}
		}

		/**
		 * Filters the value a row reads from its source.
		 *
		 * Return an empty string to fall back to the row's typed value.
		 *
		 * @since 1.0.12
		 *
		 * @param string $value      Resolved value.
		 * @param string $source     Source reference, e.g. "acf:field_abc123".
		 * @param int    $product_id Product ID.
		 */
		$value = apply_filters( 'specifico_source_value', $value, $source, (int) $product_id );

		return is_scalar( $value ) ? wp_kses_post( trim( (string) $value ) ) : '';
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
		foreach ( $groups as $gi => $group ) {
			if ( ! is_array( $group ) || empty( $group['inputGroups'] ) || ! is_array( $group['inputGroups'] ) ) {
				continue;
			}

			foreach ( $group['inputGroups'] as $ri => $row ) {
				if ( empty( $row[1]['source'] ) ) {
					continue;
				}

				$value = self::resolve( $row[1]['source'], $product_id );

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
		foreach ( $groups as $gi => $group ) {
			if ( ! is_array( $group ) || empty( $group['inputGroups'] ) || ! is_array( $group['inputGroups'] ) ) {
				continue;
			}

			foreach ( $group['inputGroups'] as $ri => $row ) {
				$cell = $row[1] ?? null;

				if ( ! is_array( $cell ) || empty( $cell['source'] ) || '' !== trim( (string) ( $cell['value'] ?? '' ) ) ) {
					continue;
				}

				$value = self::resolve( $cell['source'], $product_id );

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
		foreach ( $groups as $gi => $group ) {
			if ( ! is_array( $group ) || empty( $group['inputGroups'] ) || ! is_array( $group['inputGroups'] ) ) {
				continue;
			}

			foreach ( $group['inputGroups'] as $ri => $row ) {
				if ( ! empty( $row[1]['source'] ) ) {
					$groups[ $gi ]['inputGroups'][ $ri ][1]['sourceValue'] = self::resolve( $row[1]['source'], $product_id );
				}
			}
		}

		return $groups;
	}

	/**
	 * Drop stored product values that only repeat a sourced row's typed value.
	 *
	 * Before 1.0.11 the metabox saved every row of an inherited table, so many
	 * products hold a copy of the typed table value. On a row that now reads an
	 * ACF field, such a copy would hide the field forever, so it is not treated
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

				if ( is_array( $cell ) && ! empty( $cell['source'] ) && (string) $value === (string) ( $cell['value'] ?? '' ) ) {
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
