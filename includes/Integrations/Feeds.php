<?php
/**
 * Product feed plugin adapters.
 *
 * Offers every specification row as a source field in the field mapping of
 * Product Feed PRO (AdTribes) and CTX Feed (WebAppick), under a "Specifico"
 * group. Field keys come from row labels (see Specs::field_key()), and values
 * from specifico_get_specs(), so a feed carries what the product page shows,
 * per variation.
 *
 * Two more fields carry the whole table. "All specifications (product
 * detail)" mapped to Google's Product detail becomes one `g:product_detail`
 * per row (group title as section, label as name); "All specifications
 * (text)" is every row as `Label: Value; Label: Value`.
 *
 * The hooks below only fire inside those plugins, so registering them when a
 * plugin is missing costs nothing.
 *
 * @package specifico
 */

namespace WpAxiom\Specifico\Integrations;

use WpAxiom\Specifico\Specs;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Feeds {

	/**
	 * Register the adapters.
	 *
	 * @return void
	 */
	public static function init() {
		// Product Feed PRO 13.3.7+: field picker (this filter runs on every
		// call; its custom-attributes filter is skipped while a 24-hour cache
		// is warm) and per-item data, which runs before its filters and rules.
		add_filter( 'adt_product_feed_attributes', [ __CLASS__, 'pfp_attributes' ] );
		add_filter( 'adt_get_product_data', [ __CLASS__, 'pfp_product_data' ], 10, 3 );

		// Product Feed PRO 13.5.8+: turn the "All specifications (product
		// detail)" field into one nested product_detail per row in XML feeds.
		add_filter( 'adt_product_feed_xml_product', [ __CLASS__, 'pfp_xml_product' ], 10, 4 );
		add_filter( 'adt_product_feed_csv_row_data', [ __CLASS__, 'pfp_csv_row' ], 10, 4 );

		// CTX Feed 8.0.27+ (V8 engine): field picker and value resolution.
		add_filter( 'ctxfeed_product_attribute_dropdown', [ __CLASS__, 'ctx_dropdown' ], 10, 2 );
		add_filter( 'ctxfeed_pre_resolve_wc_attribute', [ __CLASS__, 'ctx_resolve' ], 10, 3 );

		// CTX Feed: the same field, mapped to Attribute Value (Product
		// Detail), becomes one section/name/value triplet per row before CTX
		// groups them, so its own XML and CSV writers do the rest.
		add_filter( 'ctxfeed_transformed_product', [ __CLASS__, 'ctx_transformed_product' ], 10, 2 );
	}

	/**
	 * "All specifications (product detail)" texts CTX Feed resolved in this
	 * request, mapped to their product ID. Resolution and grouping run one
	 * product after the other, so a short list is enough.
	 *
	 * @var array
	 */
	private static $ctx_details = [];

	/**
	 * Whether the product CTX Feed resolved last had no specifications for
	 * the "All specifications (product detail)" field.
	 *
	 * @var bool
	 */
	private static $ctx_empty = false;

	/**
	 * Group label shown in both plugins' pickers.
	 *
	 * @return string
	 */
	private static function group_label() {
		return __( 'Specifico', 'specifico' );
	}

	/**
	 * Product Feed PRO: add the Specifico group to the attribute catalog.
	 *
	 * @param array $attributes Group label => [ key => label ].
	 * @return array
	 */
	public static function pfp_attributes( $attributes ) {
		$fields = Specs::fields();

		if ( ! is_array( $attributes ) || empty( $fields ) ) {
			return $attributes;
		}

		$attributes[ self::group_label() ] = $fields;

		return $attributes;
	}

	/**
	 * Product Feed PRO: add each specification value to the item's data, keyed
	 * by field. An existing key (a real meta key of the same name) is kept.
	 *
	 * @param array       $product_data Item data.
	 * @param mixed       $feed         Feed object.
	 * @param \WC_Product $product      Product or variation.
	 * @return array
	 */
	public static function pfp_product_data( $product_data, $feed, $product = null ) {
		if ( ! is_array( $product_data ) || empty( $product_data ) || ! $product instanceof \WC_Product ) {
			return $product_data;
		}

		$fields = Specs::fields();
		if ( empty( $fields ) ) {
			return $product_data;
		}

		foreach ( array_keys( $fields ) as $field ) {
			if ( array_key_exists( $field, $product_data ) ) {
				continue;
			}

			$value = Specs::field_value( $product->get_id(), $field );
			if ( '' !== $value ) {
				$product_data[ $field ] = $value;
			}
		}

		return $product_data;
	}

	/**
	 * CTX Feed: add the Specifico group to the mapping dropdown.
	 *
	 * @param array  $groups  List of [ optionGroup, options ] arrays.
	 * @param string $context 'full' or 'basic'.
	 * @return array
	 */
	public static function ctx_dropdown( $groups, $context = 'full' ) {
		if ( ! is_array( $groups ) || 'basic' === $context ) {
			return $groups;
		}

		$fields = Specs::fields();
		if ( empty( $fields ) ) {
			return $groups;
		}

		$groups[] = [
			'optionGroup' => self::group_label(),
			'options'     => $fields,
		];

		return $groups;
	}

	/**
	 * CTX Feed: answer for Specifico fields, let everything else through.
	 *
	 * @param mixed       $pre     Null to continue resolution.
	 * @param string      $attr    Source attribute key.
	 * @param \WC_Product $product Product or variation.
	 * @return mixed
	 */
	public static function ctx_resolve( $pre, $attr, $product = null ) {
		if ( null !== $pre || ! is_string( $attr ) || 0 !== strpos( $attr, Specs::FIELD_PREFIX ) || ! $product instanceof \WC_Product ) {
			return $pre;
		}

		if ( ! array_key_exists( $attr, Specs::fields() ) ) {
			return $pre;
		}

		$value = Specs::field_value( $product->get_id(), $attr );

		if ( Specs::ALL_DETAILS_FIELD === $attr ) {
			if ( '' === $value ) {
				self::$ctx_empty = true;
			} else {
				if ( count( self::$ctx_details ) >= 20 ) {
					array_shift( self::$ctx_details );
				}
				self::$ctx_details[ $value ] = $product->get_id();
			}
		}

		return $value;
	}

	/**
	 * CTX Feed: replace the "All specifications (product detail)" value mapped
	 * to `attribute_value` (or a typed `product_detail`) with one
	 * section_name / attribute_name / attribute_value triplet per row. Any
	 * section_name or attribute_name mapped in the same triplet is dropped.
	 *
	 * @param array $data   Product data keyed by merchant attribute (`##N`
	 *                      marks a repeated attribute).
	 * @param mixed $config Feed config.
	 * @return array
	 */
	public static function ctx_transformed_product( $data, $config = null ) {
		// CTX resolves a product's attributes and then transforms it, one
		// product at a time, so this flag belongs to the product in hand.
		$empty           = self::$ctx_empty;
		self::$ctx_empty = false;

		if ( ! is_array( $data ) || ( empty( self::$ctx_details ) && ! $empty ) ) {
			return $data;
		}

		// Only Google channels group product_detail triplets; elsewhere the
		// field stays one text value.
		$provider = is_object( $config ) && method_exists( $config, 'get_provider' ) ? (string) $config->get_provider() : '';
		if ( 0 !== strpos( $provider, 'google' ) ) {
			return $data;
		}

		// In XML a product with no specifications gets no product_detail at
		// all, rather than a block holding one empty attribute_value. CSV and
		// TXT rows keep the empty cell so their columns stay aligned.
		$type = is_object( $config ) && method_exists( $config, 'get_feed_type' ) ? strtolower( (string) $config->get_feed_type() ) : '';
		if ( 'xml' !== $type ) {
			$empty = false;
		}

		$targets = [];
		foreach ( $data as $key => $value ) {
			$base = self::ctx_base( (string) $key );
			if ( 'attribute_value' !== $base && 'product_detail' !== $base ) {
				continue;
			}
			if ( is_string( $value ) && isset( self::$ctx_details[ $value ] ) ) {
				$targets[ (string) $key ] = self::$ctx_details[ $value ];
			} elseif ( $empty && ( '' === $value || null === $value ) ) {
				$targets[ (string) $key ] = 0;
			}
		}

		if ( empty( $targets ) ) {
			return $data;
		}

		// Sibling parts of a replaced triplet share its ##N suffix.
		$drop = [];
		foreach ( array_keys( $targets ) as $key ) {
			$suffix                          = (string) substr( $key, strlen( self::ctx_base( $key ) ) );
			$drop[ 'section_name' . $suffix ]   = true;
			$drop[ 'attribute_name' . $suffix ] = true;
		}

		$out = [];
		$n   = 0;
		foreach ( $data as $key => $value ) {
			$key = (string) $key;

			if ( isset( $drop[ $key ] ) && ! isset( $targets[ $key ] ) ) {
				continue;
			}

			if ( ! isset( $targets[ $key ] ) ) {
				$out[ $key ] = $value;
				continue;
			}

			foreach ( Specs::product_details( $targets[ $key ] ) as $detail ) {
				++$n;
				// A section is always written so every triplet stays three
				// parts long: CTX starts a new group when a part repeats.
				$section = '' !== $detail['section_name'] ? $detail['section_name'] : __( 'General', 'specifico' );

				$out[ 'section_name##specifico' . $n ]    = $section;
				$out[ 'attribute_name##specifico' . $n ]  = $detail['attribute_name'];
				$out[ 'attribute_value##specifico' . $n ] = $detail['attribute_value'];
			}
		}

		return $out;
	}

	/**
	 * CTX Feed attribute key without its `##N` repeat suffix.
	 *
	 * @param string $key Attribute key.
	 * @return string
	 */
	private static function ctx_base( $key ) {
		$pos = strpos( $key, '##' );

		return false === $pos ? $key : substr( $key, 0, $pos );
	}

	/**
	 * Product Feed PRO: expand the "All specifications (product detail)" field
	 * mapped to Product detail into one `g:product_detail` per row. Feeds on
	 * its newer XML writer get nested groups; older feeds get one marker
	 * string per row, the format its legacy writer reads.
	 *
	 * CSV feeds need nothing here: the field's value is already Google's
	 * `Section:Name:Value,…` text, which Product Feed PRO writes as is.
	 *
	 * @param array       $item    Item payload keyed by feed tag.
	 * @param array       $channel Channel config.
	 * @param mixed       $feed    Feed object.
	 * @param \WC_Product $product Product or variation.
	 * @return array
	 */
	public static function pfp_xml_product( $item, $channel = null, $feed = null, $product = null ) {
		if ( ! is_array( $item ) || ! $product instanceof \WC_Product ) {
			return $item;
		}

		$marker = '||' . Specs::ALL_DETAILS_FIELD . '#';
		$text   = null;
		$found  = false;
		$out    = [];

		foreach ( $item as $key => $value ) {
			if ( ! is_string( $key ) || ! preg_match( '/^g:product_detail(_.*)?$/', $key ) ) {
				$out[ $key ] = $value;
				continue;
			}

			// Marker string from a plain field mapping.
			if ( is_string( $value ) && false !== strpos( $value, $marker ) ) {
				$found = true;
				continue;
			}

			// Resolved sub-attribute groups, where the field feeds attribute_value.
			if ( is_array( $value ) ) {
				if ( null === $text ) {
					$text = Specs::field_value( $product->get_id(), Specs::ALL_DETAILS_FIELD );
				}

				$kept = [];
				foreach ( $value as $group ) {
					if ( '' !== $text && is_array( $group ) && in_array( $text, array_column( $group, 'value' ), true ) ) {
						$found = true;
						continue;
					}
					$kept[] = $group;
				}

				if ( ! empty( $kept ) ) {
					$out[ $key ] = $kept;
				}
				continue;
			}

			$out[ $key ] = $value;
		}

		// Product Feed PRO 13.5.8+ gives Product detail sub-attributes as soon
		// as it is mapped, and then ignores the parent's own source. The field
		// mapped as that source is what counts here.
		if ( ! $found && self::pfp_parent_mapped( $feed ) ) {
			$found = true;
		}

		if ( ! $found ) {
			return $item;
		}

		$details = Specs::product_details( $product->get_id() );
		if ( empty( $details ) ) {
			return $out;
		}

		if ( self::pfp_new_writer( $feed, $channel ) ) {
			$groups = [];
			foreach ( $details as $detail ) {
				$groups[] = [
					[
						'tag'   => 'g:section_name',
						'value' => $detail['section_name'],
					],
					[
						'tag'   => 'g:attribute_name',
						'value' => $detail['attribute_name'],
					],
					[
						'tag'   => 'g:attribute_value',
						'value' => $detail['attribute_value'],
					],
				];
			}

			// Another product_detail mapped as a plain field keeps its marker
			// string under a key of its own.
			if ( isset( $out['g:product_detail'] ) && ! is_array( $out['g:product_detail'] ) ) {
				$out['g:product_detail_specifico_kept'] = $out['g:product_detail'];
				unset( $out['g:product_detail'] );
			}

			$existing                = isset( $out['g:product_detail'] ) && is_array( $out['g:product_detail'] ) ? $out['g:product_detail'] : [];
			$out['g:product_detail'] = array_merge( $existing, $groups );

			return $out;
		}

		// Legacy writer: "section||name#value". It splits on "#" and ":", so
		// those characters are taken out of the parts.
		foreach ( $details as $i => $detail ) {
			$section = ucfirst( str_replace( [ '_', ':', '#', '|' ], ' ', $detail['section_name'] ) );
			$name    = str_replace( [ ':', '#', '|' ], ' ', $detail['attribute_name'] );
			$value   = str_replace( '#', ' ', $detail['attribute_value'] );

			$out[ 'g:product_detail_specifico' . ( $i + 1 ) ] = $section . '||' . $name . '#' . $value;
		}

		return $out;
	}

	/**
	 * Product Feed PRO CSV: write the field's text into a Product detail
	 * column mapped to it. Its sub-attribute writer would otherwise build the
	 * cell from the (empty) sub-attributes.
	 *
	 * @param array $row          Cells in column order.
	 * @param array $columns      Column config: attribute, mapfrom, prefix, suffix.
	 * @param array $product_data Item data keyed by source field.
	 * @param mixed $feed         Feed object.
	 * @return array
	 */
	public static function pfp_csv_row( $row, $columns = [], $product_data = [], $feed = null ) {
		if ( ! is_array( $row ) || ! is_array( $columns ) || ! is_array( $product_data ) ) {
			return $row;
		}

		$text = isset( $product_data[ Specs::ALL_DETAILS_FIELD ] ) ? (string) $product_data[ Specs::ALL_DETAILS_FIELD ] : '';

		foreach ( array_values( $columns ) as $index => $column ) {
			if ( ! is_array( $column ) || ! array_key_exists( $index, $row ) ) {
				continue;
			}

			$attribute = (string) ( $column['attribute'] ?? '' );
			$mapfrom   = (string) ( $column['mapfrom'] ?? '' );

			if ( in_array( $attribute, [ 'g:product_detail', 'product_detail' ], true ) && Specs::ALL_DETAILS_FIELD === $mapfrom ) {
				$row[ $index ] = $text;
			}
		}

		return $row;
	}

	/**
	 * Whether the feed maps Product detail to the whole-table field.
	 *
	 * @param mixed $feed Feed object.
	 * @return bool
	 */
	private static function pfp_parent_mapped( $feed ) {
		if ( ! is_object( $feed ) ) {
			return false;
		}

		try {
			$attributes = $feed->feed_attributes;
		} catch ( \Throwable $e ) {
			return false;
		}

		if ( ! is_array( $attributes ) ) {
			return false;
		}

		foreach ( $attributes as $attribute ) {
			if ( is_array( $attribute )
				&& in_array( (string) ( $attribute['feed_name'] ?? '' ), [ 'g:product_detail', 'product_detail' ], true )
				&& Specs::ALL_DETAILS_FIELD === (string) ( $attribute['source_value'] ?? '' ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Whether Product Feed PRO writes this feed with its newer XML writer,
	 * which takes nested groups as arrays.
	 *
	 * @param mixed $feed    Feed object.
	 * @param mixed $channel Channel config.
	 * @return bool
	 */
	private static function pfp_new_writer( $feed, $channel ) {
		$writer = '\AdTribes\PFP\Classes\Feed_Writers\Feed_Writer_XML';

		if ( ! is_object( $feed ) || ! class_exists( $writer ) || ! method_exists( $writer, 'uses_new_writer' ) ) {
			return false;
		}

		try {
			return (bool) $writer::uses_new_writer( $feed, $channel );
		} catch ( \Throwable $e ) {
			return false;
		}
	}
}
