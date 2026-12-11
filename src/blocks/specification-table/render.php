<?php
/**
 * Specification Table: server-side render.
 *
 * Resolves the table from the block attributes and renders it through the
 * shared Renderer, so the block loads the same template as the product tab and
 * the [specifico] shortcode. A theme override at
 * yourtheme/specifico/specification-table.php therefore changes all three.
 *
 * WordPress invokes this file via the block metadata render callback
 * `ob_start(); require $file; return ob_get_clean();`, so it ECHOES its output
 * (into the wrapping buffer) rather than `return`ing it.
 *
 * @package specifico
 * @var array $attributes Block attributes.
 */

use WpAxiom\Specifico\Mapping_Resolver;
use WpAxiom\Specifico\Frontend\Renderer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$specifico_atts     = $attributes ?? array();
$specifico_source   = $specifico_atts['source'] ?? 'current-product';
$specifico_table_id = (int) ( $specifico_atts['tableId'] ?? 0 );

ob_start();

if ( 'specific-table' === $specifico_source && $specifico_table_id ) {
	/**
	 * Render a specific table directly (not tied to any product).
	 *
	 * This filter is documented in includes/Frontend/Renderer.php.
	 *
	 * @param array $groups     Render-ready groups.
	 * @param int   $product_id Product ID (0 = no product).
	 */
	$specifico_groups = apply_filters( 'specifico_table_groups', Mapping_Resolver::get_table_groups( $specifico_table_id ), 0 );

	Renderer::render_groups( $specifico_groups, 0 );
} else {
	// Auto-detect: use the current product from the loop.
	global $product;
	$specifico_product_id = $product instanceof \WC_Product ? (int) $product->get_id() : (int) get_the_ID();

	// Same rule as the product tab: a product with specifications switched off
	// shows no table. This matters most in the Single Product template.
	$specifico_enabled = $specifico_product_id && 'yes' === get_post_meta( $specifico_product_id, '_specifico_spec', true );

	/** This filter is documented in includes/Frontend/Tab.php */
	if ( $specifico_product_id && apply_filters( 'specifico_show_table', $specifico_enabled, $specifico_product_id ) ) {
		Renderer::render( $specifico_product_id );
	}
}

$specifico_table = ob_get_clean();

// No table, no wrapper: an empty block leaves nothing behind on the page.
if ( '' === trim( $specifico_table ) ) {
	return;
}

// The block wrapper carries the alignment (Wide, Full) and the block's class names;
// without it the table always sits at the theme's content width.
echo '<div ' . get_block_wrapper_attributes() . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_block_wrapper_attributes() escapes its output.
echo $specifico_table; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the template.
echo '</div>';
