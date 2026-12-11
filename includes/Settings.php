<?php
/**
 * Plugin settings with defaults.
 *
 * `_specifico_settings` does not exist until someone saves Specifico → Settings,
 * and a save from an older screen can leave keys out. Code that needs the table
 * style or the group-heading switch reads them here, so a store that never
 * opened Settings (a fresh install, or one that only imported data from another
 * plugin) still gets a styled table with group headings.
 *
 * @package specifico
 */

namespace WpAxiom\Specifico;

if ( ! defined( 'ABSPATH' ) ) exit;

class Settings {

	/**
	 * Table style used when none is saved.
	 */
	const DEFAULT_STYLE = 'default';

	/**
	 * Values a store gets before it saves Settings.
	 *
	 * Only keys whose "unset" meaning differs from false or empty belong here.
	 * Every other setting already falls back where it is read.
	 *
	 * @return array
	 */
	public static function defaults() {
		return [
			'enable_sub_heading' => true,
			'styles'             => [
				'value' => self::DEFAULT_STYLE,
				'label' => __( 'Default', 'specifico' ),
			],
		];
	}

	/**
	 * Saved settings, with the defaults filling any missing key.
	 *
	 * @return array
	 */
	public static function get() {
		$saved = get_option( '_specifico_settings' );
		$saved = is_array( $saved ) ? $saved : [];

		$settings = array_merge( self::defaults(), $saved );

		// A save from a screen that had no style selected stored an empty one.
		if ( empty( $settings['styles']['value'] ) || ! is_string( $settings['styles']['value'] ) ) {
			$settings['styles'] = self::defaults()['styles'];
		}

		return $settings;
	}

	/**
	 * Active specification table style slug.
	 *
	 * @return string
	 */
	public static function table_style() {
		$settings = self::get();

		return sanitize_html_class( $settings['styles']['value'], self::DEFAULT_STYLE );
	}

	/**
	 * Whether group titles render as heading rows.
	 *
	 * @return bool
	 */
	public static function show_group_headings() {
		$settings = self::get();

		return ! empty( $settings['enable_sub_heading'] );
	}
}
