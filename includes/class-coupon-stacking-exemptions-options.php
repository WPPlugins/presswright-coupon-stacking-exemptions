<?php
/**
 * The single plugin option.
 *
 * @package Coupon_Stacking_Exemptions
 */

defined( 'ABSPATH' ) || exit;

/**
 * Read and write coupon_stacking_exemptions.
 */
class Coupon_Stacking_Exemptions_Options {

	const KEY = 'coupon_stacking_exemptions';

	/**
	 * Default settings. The feature ships turned off.
	 *
	 * @return array{enabled: bool, prefixes: string[]}
	 */
	public static function defaults() {
		return array(
			'enabled'  => false,
			'prefixes' => array(),
		);
	}

	/**
	 * Saved settings, with defaults filled in.
	 *
	 * @return array{enabled: bool, prefixes: string[]}
	 */
	public static function get() {
		$saved = get_option( self::KEY, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}

		$settings            = self::defaults();
		$settings['enabled'] = self::is_enabled_value( isset( $saved['enabled'] ) ? $saved['enabled'] : false );

		$prefixes = array();
		if ( isset( $saved['prefixes'] ) && is_array( $saved['prefixes'] ) ) {
			foreach ( $saved['prefixes'] as $prefix ) {
				if ( is_array( $prefix ) || is_object( $prefix ) ) {
					continue;
				}
				$prefix = Coupon_Stacking_Exemptions_Prefix_Sanitizer::normalize_code( $prefix );
				if ( '' !== $prefix ) {
					$prefixes[ $prefix ] = $prefix;
				}
			}
		}

		$settings['prefixes'] = array_values( $prefixes );

		return $settings;
	}

	/**
	 * Replace the saved settings.
	 *
	 * @param bool     $enabled  Whether exemptions are on.
	 * @param string[] $prefixes Normalized prefixes.
	 * @return bool
	 */
	public static function update( $enabled, array $prefixes ) {
		return update_option(
			self::KEY,
			array(
				'enabled'  => (bool) $enabled,
				'prefixes' => array_values( $prefixes ),
			),
			true
		);
	}

	/**
	 * Whether a stored flag should be treated as on.
	 *
	 * @param mixed $value Stored value.
	 * @return bool
	 */
	private static function is_enabled_value( $value ) {
		return true === $value || 1 === $value || '1' === $value || 'yes' === $value;
	}
}
