<?php
/**
 * Normalize and validate whitelisted coupon-code prefixes.
 *
 * @package Coupon_Stacking_Exemptions
 */

defined( 'ABSPATH' ) || exit;

/**
 * Prefix list rules shared by the settings screen and the matcher.
 */
class Coupon_Stacking_Exemptions_Prefix_Sanitizer {

	const DEFAULT_MAX = 3;

	const HARD_MAX = 100;

	/**
	 * How many prefixes the settings screen may save.
	 *
	 * Values below 1 are ignored. Values above 100 are capped so a filter
	 * cannot make the settings screen unbounded.
	 *
	 * @return int
	 */
	public static function max_prefixes() {
		$max = apply_filters( 'coupon_stacking_exemptions_max_prefixes', self::DEFAULT_MAX );

		if ( ! is_numeric( $max ) ) {
			return self::DEFAULT_MAX;
		}

		$max = (int) $max;

		if ( $max < 1 ) {
			return self::DEFAULT_MAX;
		}

		if ( $max > self::HARD_MAX ) {
			return self::HARD_MAX;
		}

		return $max;
	}

	/**
	 * Normalize a coupon code or prefix the way comparisons are made.
	 *
	 * WooCommerce 11.3.2's wc_format_coupon_code() only applies the
	 * woocommerce_coupon_code filter. It does not lowercase. Lookup is
	 * case-insensitive through wc_strtolower() and LOWER(post_title), and
	 * stored codes pass through wc_sanitize_coupon_code().
	 *
	 * @param mixed $code Raw code or prefix.
	 * @return string
	 */
	public static function normalize_code( $code ) {
		$code = (string) $code;

		if ( function_exists( 'wc_sanitize_coupon_code' ) ) {
			$code = (string) wc_sanitize_coupon_code( $code );
		} else {
			$code = self::fallback_sanitize( $code );
		}

		if ( function_exists( 'wc_format_coupon_code' ) ) {
			$formatted = wc_format_coupon_code( $code );
			if ( is_scalar( $formatted ) ) {
				$code = (string) $formatted;
			}
		}

		return self::lowercase( $code );
	}

	/**
	 * Lowercase a coupon code.
	 *
	 * @param string $code Code.
	 * @return string
	 */
	public static function lowercase( $code ) {
		$code = (string) $code;

		if ( function_exists( 'wc_strtolower' ) ) {
			return (string) wc_strtolower( $code );
		}

		if ( function_exists( 'mb_strtolower' ) ) {
			return mb_strtolower( $code, 'UTF-8' );
		}

		return strtolower( $code );
	}

	/**
	 * Character length, counting multibyte characters when possible.
	 *
	 * @param string $code Code.
	 * @return int
	 */
	public static function length( $code ) {
		$code = (string) $code;

		if ( function_exists( 'mb_strlen' ) ) {
			return (int) mb_strlen( $code, 'UTF-8' );
		}

		return strlen( $code );
	}

	/**
	 * Validate posted prefix fields.
	 *
	 * Empty fields are dropped. Invalid fields are reported and skipped.
	 * At most $max valid prefixes are kept, in the order they were entered.
	 *
	 * @param mixed $raw Posted values.
	 * @param int   $max Maximum prefixes to keep.
	 * @return array{prefixes: string[], errors: array<int, array<string, mixed>>, warnings: array<int, array<string, mixed>>}
	 */
	public static function sanitize( $raw, $max = self::DEFAULT_MAX ) {
		$result = array(
			'prefixes' => array(),
			'errors'   => array(),
			'warnings' => array(),
		);

		if ( ! is_array( $raw ) ) {
			return $result;
		}

		$max = (int) $max;
		if ( $max < 1 ) {
			$max = self::DEFAULT_MAX;
		}

		$seen          = array();
		$ignored_extra = false;

		foreach ( $raw as $index => $value ) {
			$field = self::field_number( $index );

			if ( is_array( $value ) || is_object( $value ) ) {
				$result['errors'][] = array(
					'field'  => $field,
					'reason' => 'invalid_characters',
				);
				continue;
			}

			$trimmed = trim( (string) $value );
			if ( '' === $trimmed ) {
				continue;
			}

			$decoded = html_entity_decode( $trimmed, ENT_COMPAT, 'UTF-8' );
			if ( self::contains_markup( $trimmed ) || self::contains_markup( $decoded ) ) {
				$result['errors'][] = array(
					'field'  => $field,
					'reason' => 'markup',
				);
				continue;
			}

			if ( self::contains_whitespace( $trimmed ) || self::contains_whitespace( $decoded ) ) {
				$result['errors'][] = array(
					'field'  => $field,
					'reason' => 'whitespace',
				);
				continue;
			}

			$normalized = self::normalize_code( $trimmed );
			if ( ! self::is_usable_prefix( $normalized ) ) {
				$result['errors'][] = array(
					'field'  => $field,
					'reason' => 'invalid_characters',
				);
				continue;
			}

			$length = self::length( $normalized );
			if ( $length < 2 ) {
				$result['errors'][] = array(
					'field'  => $field,
					'reason' => 'too_short',
				);
				continue;
			}

			if ( isset( $seen[ $normalized ] ) ) {
				$result['warnings'][] = array(
					'field'  => $field,
					'reason' => 'duplicate',
					'prefix' => $normalized,
				);
				continue;
			}

			if ( count( $result['prefixes'] ) >= $max ) {
				$ignored_extra = true;
				continue;
			}

			$seen[ $normalized ]   = true;
			$result['prefixes'][] = $normalized;

			if ( 2 === $length ) {
				$result['warnings'][] = array(
					'field'  => $field,
					'reason' => 'short',
					'prefix' => $normalized,
				);
			}
		}

		if ( $ignored_extra ) {
			$result['warnings'][] = array(
				'field'  => 0,
				'reason' => 'over_limit',
				'max'    => $max,
			);
		}

		return $result;
	}

	/**
	 * 1-based field number for an admin message.
	 *
	 * @param mixed $index Posted key.
	 * @return int
	 */
	private static function field_number( $index ) {
		if ( is_int( $index ) || ( is_string( $index ) && ctype_digit( $index ) ) ) {
			return ( (int) $index ) + 1;
		}

		return 0;
	}

	/**
	 * Whether a normalized prefix can be stored.
	 *
	 * @param string $prefix Normalized prefix.
	 * @return bool
	 */
	private static function is_usable_prefix( $prefix ) {
		if ( '' === $prefix ) {
			return false;
		}

		if ( self::contains_whitespace( $prefix ) ) {
			return false;
		}

		if ( false !== strpos( $prefix, '<' ) || false !== strpos( $prefix, '>' ) ) {
			return false;
		}

		if ( 1 === preg_match( '/[\x00-\x1F\x7F]/', $prefix ) ) {
			return false;
		}

		return true;
	}

	/**
	 * Whether the value contains HTML markup.
	 *
	 * @param string $value Value.
	 * @return bool
	 */
	private static function contains_markup( $value ) {
		return false !== strpos( $value, '<' ) || false !== strpos( $value, '>' );
	}

	/**
	 * Whether the value contains whitespace.
	 *
	 * @param string $value Value.
	 * @return bool
	 */
	private static function contains_whitespace( $value ) {
		return 1 === preg_match( '/\s/u', $value );
	}

	/**
	 * Sanitize a code when WooCommerce is not loaded.
	 *
	 * Mirrors the parts of wc_sanitize_coupon_code() that do not need WordPress:
	 * decode entities, drop null bytes, trim, and encode angle brackets.
	 *
	 * @param string $code Code.
	 * @return string
	 */
	private static function fallback_sanitize( $code ) {
		$code = html_entity_decode( (string) $code, ENT_COMPAT, 'UTF-8' );
		$code = str_replace( "\0", '', $code );
		$code = trim( $code );

		return str_replace( array( '<', '>' ), array( '&lt;', '&gt;' ), $code );
	}
}
