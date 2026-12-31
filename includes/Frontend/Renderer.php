<?php
/**
 * Specification table renderer.
 *
 * Shared render path for the product tab, the [specifico] shortcode and the
 * Specification Table block, so all three resolve data identically, fire the
 * same hooks and load the same (overridable) template.
 *
 * @package specifico
 */

namespace WpAxiom\Specifico\Frontend;

use WpAxiom\Specifico\Mapping_Resolver;
use WpAxiom\Specifico\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Renderer {

	/**
	 * Resolve, filter, and output a product's specification table.
	 *
	 * Outputs nothing when the product has no specifications.
	 *
	 * @param int $product_id WooCommerce product post ID.
	 * @return void
	 */
	public static function render( $product_id ) {
		$product_id = (int) $product_id;

		$groups = Mapping_Resolver::resolve_product_groups( $product_id );

		/**
		 * Filters the render-ready specification groups before output.
		 *
		 * Lets developers reorder, hide, or inject groups/rows programmatically.
		 *
		 * @param array $groups     Render-ready groups.
		 * @param int   $product_id Product ID.
		 */
		$groups = apply_filters( 'specifico_table_groups', $groups, $product_id );

		self::render_groups( $groups, $product_id );
	}

	/**
	 * Output render-ready groups through the specification table template.
	 *
	 * The groups must already have passed the `specifico_table_groups` filter.
	 * Used directly by the Specification Table block for a specific table, which
	 * belongs to no product (product ID 0).
	 *
	 * @param array $groups     Render-ready groups.
	 * @param int   $product_id Product ID, or 0 when the table has no product.
	 * @return void
	 */
	public static function render_groups( $groups, $product_id = 0 ) {
		$product_id = (int) $product_id;

		if ( ! is_array( $groups ) || empty( $groups ) ) {
			return;
		}

		$product = $product_id && function_exists( 'wc_get_product' ) ? wc_get_product( $product_id ) : null;

		// A variation can still fill an empty row, so variable products keep it.
		if ( $product instanceof \WC_Product && ! $product->is_type( 'variable' ) ) {
			$groups = self::drop_empty_linked_rows( $groups );

			if ( empty( $groups ) ) {
				return;
			}
		}

		// Product-level values per stable row key: what each cell falls back to
		// while no variation is chosen.
		$base_values = [];

		foreach ( $groups as $gi => $group ) {
			if ( ! is_array( $group ) || empty( $group['inputGroups'] ) ) {
				continue;
			}
			foreach ( $group['inputGroups'] as $ri => $row ) {
				$row_key                 = Mapping_Resolver::row_key( $row, $gi, $ri );
				$base_values[ $row_key ] = is_array( $row ) && isset( $row[1]['value'] ) ? $row[1]['value'] : '';
			}
		}

		// Show the variation the shopper lands on, not the parent's joined
		// option list, so the first paint matches the pre-selected variation.
		$variation_id = $product_id ? Mapping_Resolver::default_variation_id( $product_id ) : 0;

		if ( $variation_id ) {
			$groups = Mapping_Resolver::apply_variation_values( $groups, $variation_id, $product->get_default_attributes() );
		}

		$style    = Settings::table_style();
		$show_sub = Settings::show_group_headings();

		wc_get_template(
			'specification-table.php',
			[
				'groups'      => $groups,
				'base_values' => $base_values,
				'style'       => $style,
				'style_vars'  => Custom_Style::inline_vars( $style ),
				'show_sub'    => $show_sub,
				'product_id'  => $product_id,
			],
			'specifico/',
			SPECIFICO_PATH . 'templates/'
		);
	}

	/**
	 * Leave out rows that read a source and have no value for this product, and
	 * groups with nothing left. One linked table covers many products, and each
	 * fills in different fields.
	 *
	 * Only for output: the product save handler uses the resolved rows to decide
	 * which stored values to keep, so the resolver returns them all. Row indexes
	 * are kept because positional row keys depend on them.
	 *
	 * @param array $groups Render-ready groups.
	 * @return array
	 */
	private static function drop_empty_linked_rows( array $groups ) {
		foreach ( $groups as $gi => $group ) {
			if ( ! is_array( $group ) || empty( $group['inputGroups'] ) || ! is_array( $group['inputGroups'] ) ) {
				continue;
			}

			foreach ( $group['inputGroups'] as $ri => $row ) {
				if ( ! empty( $row[1]['source'] ) && '' === trim( (string) ( $row[1]['value'] ?? '' ) ) ) {
					unset( $groups[ $gi ]['inputGroups'][ $ri ] );
				}
			}

			if ( empty( $groups[ $gi ]['inputGroups'] ) ) {
				unset( $groups[ $gi ] );
			}
		}

		return $groups;
	}
}
