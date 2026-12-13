<?php
/**
 * Resolved specifications as flat rows.
 *
 * The public read API behind `specifico_get_specs()`. Every value comes from
 * Mapping_Resolver, so a row reads exactly what the Specifications tab shows:
 * mapped table, value sources, product values and, for a variation ID, that
 * variation's values.
 *
 * Each row also carries a field key built from its untranslated label
 * ("Screen size" -> `specifico_screen_size`), which product feed plugins use to
 * map the row to a feed attribute.
 *
 * @package specifico
 */

namespace WpAxiom\Specifico;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Specs {

	/**
	 * Prefix of every field key.
	 */
	const FIELD_PREFIX = 'specifico_';

	/**
	 * Field holding every row as Google `product_detail` entries in the text
	 * format (`Section:Name:Value,Section:Name:Value`). The feed adapters
	 * expand it into one nested `product_detail` per row in XML feeds.
	 *
	 * Row field keys never contain a hyphen (see field_key()), so these two
	 * keys cannot clash with a row label.
	 */
	const ALL_DETAILS_FIELD = 'specifico_all-product-details';

	/**
	 * Field holding every row as plain text (`Label: Value; Label: Value`).
	 */
	const ALL_TEXT_FIELD = 'specifico_all-text';

	/**
	 * Google Merchant Center limits for `product_detail`: section and
	 * attribute names up to 140 characters, values up to 1,000, and up to
	 * 1,000 entries per item.
	 */
	const DETAIL_NAME_MAX  = 140;
	const DETAIL_VALUE_MAX = 1000;
	const DETAIL_MAX_ROWS  = 1000;

	/**
	 * Most resolved products kept in the per-request cache. A feed run walks
	 * thousands of products, so old entries are dropped as new ones arrive.
	 */
	const CACHE_LIMIT = 200;

	/**
	 * Per-request cache of resolved rows, keyed by product, language and args.
	 *
	 * @var array
	 */
	private static $cache = [];

	/**
	 * Per-request field index, see index().
	 *
	 * @var array|null
	 */
	private static $index = null;

	/**
	 * Hook cache invalidation.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'clean_post_cache', [ __CLASS__, 'forget' ] );
	}

	/**
	 * A product's resolved specification rows.
	 *
	 * @param int   $product_id Product or variation ID.
	 * @param array $args {
	 *     @type bool   $visible_only Return nothing when the product's
	 *                                specifications are switched off (the
	 *                                `specifico_show_table` filter decides).
	 *                                Default true.
	 *     @type string $format       'rows' (default) or 'map' (label => value,
	 *                                first row wins).
	 * }
	 * @return array
	 */
	public static function get( $product_id, array $args = [] ) {
		$args = wp_parse_args(
			$args,
			[
				'visible_only' => true,
				'format'       => 'rows',
			]
		);

		$product_id = (int) $product_id;
		$rows       = self::rows( $product_id, (bool) $args['visible_only'] );

		/**
		 * Filters the rows returned by specifico_get_specs().
		 *
		 * @since 1.0.13
		 *
		 * @param array $rows       Rows: group, label, value, key, field, source.
		 * @param int   $product_id Product or variation ID.
		 * @param array $args       Arguments passed to specifico_get_specs().
		 */
		$rows = apply_filters( 'specifico_specs', $rows, $product_id, $args );
		$rows = is_array( $rows ) ? $rows : [];

		if ( 'map' === $args['format'] ) {
			$map = [];
			foreach ( $rows as $row ) {
				if ( isset( $row['label'], $row['value'] ) && ! isset( $map[ $row['label'] ] ) ) {
					$map[ $row['label'] ] = $row['value'];
				}
			}
			return $map;
		}

		return $rows;
	}

	/**
	 * The value of one field for a product, as plain text.
	 *
	 * @param int    $product_id Product or variation ID.
	 * @param string $field      Field key, e.g. `specifico_material`.
	 * @return string Empty string when the product has no such row.
	 */
	public static function field_value( $product_id, $field ) {
		if ( self::ALL_DETAILS_FIELD === $field ) {
			return self::details_text( self::product_details( $product_id ) );
		}

		if ( self::ALL_TEXT_FIELD === $field ) {
			$parts = [];
			foreach ( self::get( $product_id ) as $row ) {
				$value = self::plain( $row['value'] ?? '' );
				if ( '' !== $value ) {
					$parts[] = self::plain( $row['label'] ?? '' ) . ': ' . $value;
				}
			}
			return implode( '; ', $parts );
		}

		foreach ( self::get( $product_id ) as $row ) {
			if ( isset( $row['field'], $row['value'] ) && $row['field'] === $field ) {
				return self::plain( $row['value'] );
			}
		}

		return '';
	}

	/**
	 * A product's rows as Google `product_detail` entries: the group title is
	 * the section, the label the attribute name. Trimmed to Google's limits.
	 *
	 * @param int $product_id Product or variation ID.
	 * @return array List of [ section_name, attribute_name, attribute_value ].
	 */
	public static function product_details( $product_id ) {
		$details = [];

		foreach ( self::get( $product_id ) as $row ) {
			$name  = self::clip( self::plain( $row['label'] ?? '' ), self::DETAIL_NAME_MAX );
			$value = self::clip( self::plain( $row['value'] ?? '' ), self::DETAIL_VALUE_MAX );

			if ( '' === $name || '' === $value ) {
				continue;
			}

			$details[] = [
				'section_name'    => self::clip( self::plain( $row['group'] ?? '' ), self::DETAIL_NAME_MAX ),
				'attribute_name'  => $name,
				'attribute_value' => $value,
			];

			if ( count( $details ) >= self::DETAIL_MAX_ROWS ) {
				break;
			}
		}

		/**
		 * Filters the `product_detail` entries sent to product feeds.
		 *
		 * @since 1.0.13
		 *
		 * @param array $details    List of [ section_name, attribute_name, attribute_value ].
		 * @param int   $product_id Product or variation ID.
		 */
		$details = apply_filters( 'specifico_feed_product_details', $details, (int) $product_id );

		return is_array( $details ) ? array_values( $details ) : [];
	}

	/**
	 * Join `product_detail` entries in Google's text feed format. A part that
	 * holds a colon, comma, double quote or line break is wrapped in double
	 * quotes with inner quotes doubled (Merchant Center help 14998273).
	 *
	 * @param array $details See product_details().
	 * @return string
	 */
	public static function details_text( array $details ) {
		$entries = [];

		foreach ( $details as $detail ) {
			$parts = [
				(string) ( $detail['section_name'] ?? '' ),
				(string) ( $detail['attribute_name'] ?? '' ),
				(string) ( $detail['attribute_value'] ?? '' ),
			];

			foreach ( $parts as $i => $part ) {
				if ( '' !== $part && false !== strpbrk( $part, ":,\"\t\r\n" ) ) {
					$parts[ $i ] = '"' . str_replace( '"', '""', $part ) . '"';
				}
			}

			$entries[] = implode( ':', $parts );
		}

		return implode( ',', $entries );
	}

	/**
	 * Read entries back from details_text() output.
	 *
	 * @param string $text Joined entries.
	 * @return array See product_details(). Empty when the text is malformed.
	 */
	public static function parse_details_text( $text ) {
		$text    = (string) $text;
		$length  = strlen( $text );
		$entries = [];
		$parts   = [];
		$part    = '';
		$quoted  = false;

		for ( $i = 0; $i < $length; $i++ ) {
			$char = $text[ $i ];

			if ( $quoted ) {
				if ( '"' === $char ) {
					if ( $i + 1 < $length && '"' === $text[ $i + 1 ] ) {
						$part .= '"';
						++$i;
					} else {
						$quoted = false;
					}
				} else {
					$part .= $char;
				}
				continue;
			}

			if ( '"' === $char && '' === $part ) {
				$quoted = true;
			} elseif ( ':' === $char ) {
				$parts[] = $part;
				$part    = '';
			} elseif ( ',' === $char ) {
				$parts[]   = $part;
				$entries[] = $parts;
				$parts     = [];
				$part      = '';
			} else {
				$part .= $char;
			}
		}

		if ( $quoted ) {
			return [];
		}

		$parts[]   = $part;
		$entries[] = $parts;
		$details   = [];

		foreach ( $entries as $entry ) {
			if ( 3 !== count( $entry ) ) {
				return [];
			}
			$details[] = [
				'section_name'    => $entry[0],
				'attribute_name'  => $entry[1],
				'attribute_value' => $entry[2],
			];
		}

		return $details;
	}

	/**
	 * Every field key a product could have, with a label for pickers. The two
	 * whole-table fields come first, then one field per row label.
	 *
	 * @return array Field key => label.
	 */
	public static function fields() {
		$fields = [];
		if ( ! empty( self::index()['fields'] ) ) {
			$fields[ self::ALL_DETAILS_FIELD ] = __( 'All specifications (product detail)', 'specifico' );
			$fields[ self::ALL_TEXT_FIELD ]    = __( 'All specifications (text)', 'specifico' );
		}
		foreach ( self::index()['fields'] as $field => $label ) {
			$fields[ $field ] = $label;
		}

		/**
		 * Filters the specification fields offered to product feed plugins.
		 *
		 * Remove a key to hide that field from feed pickers.
		 *
		 * @since 1.0.13
		 *
		 * @param array $fields Field key => label.
		 */
		$fields = apply_filters( 'specifico_feed_fields', $fields );

		return is_array( $fields ) ? $fields : [];
	}

	/**
	 * Field key for a row label.
	 *
	 * @param string $label Row label, untranslated.
	 * @return string Empty string when the label is empty.
	 */
	public static function field_key( $label ) {
		$label = trim( wp_strip_all_tags( (string) $label ) );
		if ( '' === $label ) {
			return '';
		}

		$slug = sanitize_title( $label );

		// Labels with no Latin letters come out of sanitize_title() as
		// percent-encoded bytes; give those a short, stable hash instead.
		if ( '' === $slug || false !== strpos( $slug, '%' ) ) {
			$slug = 'row_' . substr( md5( $label ), 0, 8 );
		}

		return self::FIELD_PREFIX . sanitize_key( str_replace( '-', '_', $slug ) );
	}

	/**
	 * A row value or label as plain text on one line.
	 *
	 * @param mixed $text Text.
	 * @return string
	 */
	private static function plain( $text ) {
		$text = html_entity_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES, 'UTF-8' );

		return trim( (string) preg_replace( '/\s+/u', ' ', $text ) );
	}

	/**
	 * Cut text to a number of characters.
	 *
	 * @param string $text Text.
	 * @param int    $max  Most characters.
	 * @return string
	 */
	private static function clip( $text, $max ) {
		if ( function_exists( 'mb_strlen' ) && mb_strlen( $text, 'UTF-8' ) > $max ) {
			return rtrim( mb_substr( $text, 0, $max, 'UTF-8' ) );
		}

		return $text;
	}

	/**
	 * Drop cached rows for a product when its post cache is cleaned.
	 *
	 * @param int $post_id Post ID.
	 * @return void
	 */
	public static function forget( $post_id ) {
		$post_id = (int) $post_id;
		$type    = get_post_type( $post_id );

		if ( 'specifico-groups' === $type || 'specifico-table' === $type ) {
			self::$cache = [];
			self::$index = null;
			return;
		}

		foreach ( array_keys( self::$cache ) as $key ) {
			if ( 0 === strpos( $key, $post_id . '|' ) ) {
				unset( self::$cache[ $key ] );
			}
		}
	}

	/**
	 * Resolve and flatten, through the cache.
	 *
	 * @param int  $product_id   Product or variation ID.
	 * @param bool $visible_only See get().
	 * @return array
	 */
	private static function rows( $product_id, $visible_only ) {
		if ( $product_id <= 0 || ! function_exists( 'wc_get_product' ) ) {
			return [];
		}

		$cache_key = $product_id . '|' . self::current_language() . '|' . ( $visible_only ? 1 : 0 );
		if ( isset( self::$cache[ $cache_key ] ) ) {
			return self::$cache[ $cache_key ];
		}

		$product = wc_get_product( $product_id );
		$rows    = $product instanceof \WC_Product ? self::resolve( $product, $visible_only ) : [];

		if ( count( self::$cache ) >= self::CACHE_LIMIT ) {
			array_shift( self::$cache );
		}
		self::$cache[ $cache_key ] = $rows;

		return $rows;
	}

	/**
	 * Resolve a product's rows.
	 *
	 * @param \WC_Product $product      Product or variation.
	 * @param bool        $visible_only See get().
	 * @return array
	 */
	private static function resolve( \WC_Product $product, $visible_only ) {
		$variation_id = $product instanceof \WC_Product_Variation ? $product->get_id() : 0;
		$parent_id    = $variation_id ? (int) $product->get_parent_id() : $product->get_id();

		if ( $visible_only ) {
			$enabled = 'yes' === get_post_meta( $parent_id, '_specifico_spec', true );

			/** This filter is documented in includes/Frontend/Tab.php */
			if ( ! apply_filters( 'specifico_show_table', $enabled, $parent_id ) ) {
				return [];
			}
		}

		$groups = Mapping_Resolver::resolve_product_groups( $parent_id );

		/** This filter is documented in includes/Frontend/Renderer.php */
		$groups = apply_filters( 'specifico_table_groups', $groups, $parent_id );

		if ( ! is_array( $groups ) || empty( $groups ) ) {
			return [];
		}

		if ( $variation_id ) {
			$groups = Mapping_Resolver::apply_variation_values( $groups, $variation_id );
		}

		$row_fields = self::index()['rows'];
		$rows       = [];

		foreach ( $groups as $gi => $group ) {
			if ( ! is_array( $group ) || empty( $group['inputGroups'] ) || ! is_array( $group['inputGroups'] ) ) {
				continue;
			}

			foreach ( $group['inputGroups'] as $ri => $row ) {
				$label = isset( $row[0]['value'] ) ? trim( (string) $row[0]['value'] ) : '';
				$value = isset( $row[1]['value'] ) && is_scalar( $row[1]['value'] ) ? trim( (string) $row[1]['value'] ) : '';

				if ( '' === $label || '' === $value ) {
					continue;
				}

				$key = Mapping_Resolver::row_key( $row, $gi, $ri );

				$rows[] = [
					'group'  => isset( $group['title'] ) ? (string) $group['title'] : '',
					'label'  => $label,
					'value'  => $value,
					'key'    => $key,
					'field'  => $row_fields[ $key ] ?? self::field_key( $label ),
					'source' => isset( $row[1]['source'] ) ? (string) $row[1]['source'] : '',
				];
			}
		}

		return $rows;
	}

	/**
	 * Field index built from every group's rows, untranslated.
	 *
	 * @return array {
	 *     @type array $fields Field key => first label seen.
	 *     @type array $rows   Stable row key => field key.
	 * }
	 */
	private static function index() {
		if ( null !== self::$index ) {
			return self::$index;
		}

		$index    = [
			'fields' => [],
			'rows'   => [],
		];
		// get_posts() defaults suppress_filters to true, so query filters are skipped without saying so.
		$group_ids = get_posts(
			[
				'post_type'   => 'specifico-groups',
				'post_status' => [ 'publish', 'draft', 'private' ],
				'numberposts' => -1,
				'fields'      => 'ids',
				'orderby'     => 'ID',
				'order'       => 'ASC',
			]
		);

		foreach ( $group_ids as $group_id ) {
			$attrs = get_post_meta( $group_id, '_specifico_attr', true );
			if ( ! is_array( $attrs ) ) {
				continue;
			}

			foreach ( $attrs as $key => $attr ) {
				$label = is_array( $attr ) ? (string) ( $attr['attributeName'] ?? '' ) : '';
				$field = self::field_key( $label );
				if ( '' === $field ) {
					continue;
				}

				// Same key Mapping_Resolver::get_table_groups() gives the row.
				$row_key = ! empty( $attr['id'] )
					? sanitize_key( (string) $attr['id'] )
					: 'group-' . (int) $group_id . '-row-' . (int) $key;

				$index['rows'][ $row_key ] = $field;
				if ( ! isset( $index['fields'][ $field ] ) ) {
					$index['fields'][ $field ] = trim( wp_strip_all_tags( $label ) );
				}
			}
		}

		ksort( $index['fields'] );
		self::$index = $index;

		return $index;
	}

	/**
	 * Current WPML or Polylang language, so cached rows never cross languages.
	 *
	 * @return string
	 */
	private static function current_language() {
		if ( function_exists( 'pll_current_language' ) ) {
			return (string) pll_current_language();
		}

		return (string) apply_filters( 'wpml_current_language', '' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML public API hook.
	}
}
