<?php
/**
 * Decide whether a coupon code is exempt.
 *
 * @package Coupon_Stacking_Exemptions
 */

defined( 'ABSPATH' ) || exit;

/**
 * Prefix matcher. A separate add-on can change the result through filters.
 */
class Coupon_Stacking_Exemptions_Matcher {

	/**
	 * Settings injected by tests. Null reads the saved option.
	 *
	 * @var array{enabled: bool, prefixes: string[]}|null
	 */
	private $settings_override;

	/**
	 * Prefixes for this request, after the prefixes filter.
	 *
	 * @var string[]|null
	 */
	private $prefixes_cache = null;

	/**
	 * @param array{enabled?: bool, prefixes?: string[]}|null $settings Optional settings. Null uses the saved option.
	 */
	public function __construct( $settings = null ) {
		$this->settings_override = is_array( $settings ) ? $settings : null;
	}

	/**
	 * Whether the free prefix rules are turned on.
	 *
	 * @return bool
	 */
	public function is_enabled() {
		$settings = $this->settings();

		return ! empty( $settings['enabled'] );
	}

	/**
	 * Prefixes to compare, including any added by another plugin.
	 *
	 * The numeric cap applies when settings are saved, not here, so the
	 * prefixes filter can add more than three.
	 *
	 * @return string[]
	 */
	public function get_prefixes() {
		if ( null !== $this->prefixes_cache ) {
			return $this->prefixes_cache;
		}

		$settings = $this->settings();
		$stored   = array();
		if ( isset( $settings['prefixes'] ) && is_array( $settings['prefixes'] ) ) {
			$stored = $settings['prefixes'];
		}

		$filtered = apply_filters( 'coupon_stacking_exemptions_prefixes', $stored );
		if ( ! is_array( $filtered ) ) {
			$filtered = $stored;
		}

		$clean = array();
		foreach ( $filtered as $prefix ) {
			if ( is_array( $prefix ) || is_object( $prefix ) ) {
				continue;
			}
			$prefix = Coupon_Stacking_Exemptions_Prefix_Sanitizer::normalize_code( $prefix );
			if ( '' === $prefix ) {
				continue;
			}
			$clean[ $prefix ] = $prefix;
		}

		$this->prefixes_cache = array_values( $clean );

		return $this->prefixes_cache;
	}

	/**
	 * Whether this coupon may stack past an Individual use only restriction.
	 *
	 * The enable toggle gates prefix matching. The is_exempt filter still
	 * runs when the toggle is off, so an add-on can exempt a coupon itself.
	 *
	 * @param mixed  $code   Coupon code.
	 * @param object $coupon Coupon object when the caller has one, otherwise null.
	 * @return bool
	 */
	public function is_exempt( $code, $coupon = null ) {
		$normalized = Coupon_Stacking_Exemptions_Prefix_Sanitizer::normalize_code( $code );
		$exempt     = false;

		if ( $this->is_enabled() && '' !== $normalized ) {
			foreach ( $this->get_prefixes() as $prefix ) {
				if ( '' === $prefix ) {
					continue;
				}
				if ( 0 === strpos( $normalized, $prefix ) ) {
					$exempt = true;
					break;
				}
			}
		}

		if ( ! is_object( $coupon ) ) {
			$coupon = null;
		}

		return (bool) apply_filters( 'coupon_stacking_exemptions_is_exempt', $exempt, $normalized, $coupon );
	}

	/**
	 * Settings for this matcher.
	 *
	 * @return array{enabled: bool, prefixes: string[]}
	 */
	private function settings() {
		if ( null !== $this->settings_override ) {
			return array(
				'enabled'  => ! empty( $this->settings_override['enabled'] ),
				'prefixes' => isset( $this->settings_override['prefixes'] ) && is_array( $this->settings_override['prefixes'] ) ? $this->settings_override['prefixes'] : array(),
			);
		}

		return Coupon_Stacking_Exemptions_Options::get();
	}
}
