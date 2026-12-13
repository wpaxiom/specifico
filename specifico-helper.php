<?php
/**
 * Specifico helper functions
 *
 * @package specifico
 * @author WpAxiom <info@wpaxiom.com>
 * @version 1.0.0
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! function_exists( 'specifico_get_specs' ) ) {
	/**
	 * A product's resolved specification rows.
	 *
	 * Returns what the Specifications tab shows for the product: its mapped
	 * table or custom table, values read from sources such as ACF, values set
	 * on the product and, when given a variation ID, that variation's values.
	 *
	 * Each row: [ 'group', 'label', 'value', 'key', 'field', 'source' ].
	 * `key` is the row's stable key; `field` is the label-based key product
	 * feed plugins use, e.g. `specifico_screen_size`. Values may contain links.
	 *
	 * @since 1.0.13
	 *
	 * @param int   $product_id Product or variation ID.
	 * @param array $args {
	 *     Optional.
	 *
	 *     @type bool   $visible_only Return nothing when the product's
	 *                                specifications are switched off. Default true.
	 *     @type string $format       'rows' (default) or 'map' for label => value.
	 * }
	 * @return array
	 */
	function specifico_get_specs( $product_id, $args = [] ) {
		if ( ! class_exists( '\WpAxiom\Specifico\Specs' ) ) {
			return [];
		}

		return \WpAxiom\Specifico\Specs::get( (int) $product_id, is_array( $args ) ? $args : [] );
	}
}

// End of file specifico-helper.php.
