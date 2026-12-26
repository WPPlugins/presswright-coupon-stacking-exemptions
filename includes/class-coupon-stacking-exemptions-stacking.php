<?php
/**
 * Individual-use coupon stacking.
 *
 * @package Coupon_Stacking_Exemptions
 */

defined( 'ABSPATH' ) || exit;

/**
 * Named callbacks for the two WooCommerce individual-use filters.
 *
 * Checked against WooCommerce 11.3.2. The classic cart
 * (WC_Cart::apply_coupon) removes applied coupons that are not in the keep
 * list, then appends any keep-list entry that was not already applied.
 * The Store API (CartController::apply_coupon) only removes applied coupons
 * missing from the keep list. It does not add codes that were not applied.
 * This class therefore returns only codes that are already applied, using
 * the exact applied string so the classic cart's strict array_search matches.
 *
 * The classic cart handles a new individual-use coupon before it checks for
 * one already in the cart. The Store API does the reverse. Each filter is
 * handled on its own so the order does not matter.
 */
class Coupon_Stacking_Exemptions_Stacking {

	/**
	 * Matcher.
	 *
	 * @var Coupon_Stacking_Exemptions_Matcher
	 */
	private $matcher;

	/**
	 * @param Coupon_Stacking_Exemptions_Matcher $matcher Matcher.
	 */
	public function __construct( Coupon_Stacking_Exemptions_Matcher $matcher ) {
		$this->matcher = $matcher;
	}

	/**
	 * Register both stacking filters.
	 */
	public function register_hooks() {
		add_filter( 'woocommerce_apply_individual_use_coupon', array( $this, 'filter_apply_individual_use_coupon' ), 10, 3 );
		add_filter( 'woocommerce_apply_with_individual_use_coupon', array( $this, 'filter_apply_with_individual_use_coupon' ), 10, 4 );
	}

	/**
	 * Coupons to keep when an individual-use coupon is applied.
	 *
	 * Keeps every already-applied exempt coupon. If the coupon being applied
	 * is itself exempt, keeps every already-applied coupon. Codes that are
	 * not already applied are not returned, including ones an earlier filter
	 * added. Those would be appended by the classic cart.
	 *
	 * @param mixed  $keep             Coupons an earlier filter asked to keep.
	 * @param mixed  $coupon           Coupon being applied.
	 * @param mixed  $applied_coupons  Coupons already applied.
	 * @return string[]
	 */
	public function filter_apply_individual_use_coupon( $keep, $coupon, $applied_coupons ) {
		$applied_coupons = $this->code_list( $applied_coupons );
		$applied_exact   = $this->applied_index( $applied_coupons );
		$new_code        = $this->code_of( $coupon );
		$new_exempt      = $this->matcher->is_exempt( $new_code, is_object( $coupon ) ? $coupon : null );
		$kept            = array();

		if ( is_array( $keep ) ) {
			foreach ( $keep as $code ) {
				if ( ! is_scalar( $code ) ) {
					continue;
				}
				$normalized = Coupon_Stacking_Exemptions_Prefix_Sanitizer::normalize_code( $code );
				if ( isset( $applied_exact[ $normalized ] ) ) {
					$kept[ $normalized ] = $applied_exact[ $normalized ];
				}
			}
		}

		foreach ( $applied_coupons as $applied_code ) {
			$applied_exempt = $this->matcher->is_exempt( $applied_code );
			if ( ! $new_exempt && ! $applied_exempt ) {
				continue;
			}
			if ( ! $this->allow_stack( 'keep_existing', $new_code, $applied_code, $applied_coupons ) ) {
				continue;
			}
			$normalized = Coupon_Stacking_Exemptions_Prefix_Sanitizer::normalize_code( $applied_code );
			if ( isset( $applied_exact[ $normalized ] ) ) {
				$kept[ $normalized ] = $applied_exact[ $normalized ];
			}
		}

		$kept_list = array_values( $kept );

		$this->record(
			array(
				'hook'              => 'woocommerce_apply_individual_use_coupon',
				'coupon_code'       => $new_code,
				'new_coupon_exempt' => $new_exempt,
				'kept'              => $kept_list,
				'applied_coupons'   => $applied_coupons,
			)
		);

		return $kept_list;
	}

	/**
	 * Whether a coupon may be added while an individual-use coupon is in the cart.
	 *
	 * Returns true when the new coupon or the individual-use coupon is exempt.
	 * Otherwise the incoming value is left unchanged, so another plugin that
	 * already allowed the coupon is not overridden.
	 *
	 * WooCommerce allows the coupon unless this filter returns exactly false.
	 *
	 * @param mixed $allowed            Value from earlier filters. WooCommerce passes false.
	 * @param mixed $coupon             Coupon being applied.
	 * @param mixed $individual_coupon  Individual-use coupon already in the cart.
	 * @param mixed $applied_coupons    Coupons already applied.
	 * @return mixed
	 */
	public function filter_apply_with_individual_use_coupon( $allowed, $coupon, $individual_coupon, $applied_coupons ) {
		$applied_coupons   = $this->code_list( $applied_coupons );
		$new_code          = $this->code_of( $coupon );
		$individual_code   = $this->code_of( $individual_coupon );
		$new_exempt        = $this->matcher->is_exempt( $new_code, is_object( $coupon ) ? $coupon : null );
		$individual_exempt = $this->matcher->is_exempt( $individual_code, is_object( $individual_coupon ) ? $individual_coupon : null );
		$result            = $allowed;

		if ( ( $new_exempt || $individual_exempt ) && $this->allow_stack( 'allow_new', $new_code, $individual_code, $applied_coupons ) ) {
			$result = true;
		}

		$this->record(
			array(
				'hook'                  => 'woocommerce_apply_with_individual_use_coupon',
				'allowed'               => false !== $result,
				'coupon_code'           => $new_code,
				'individual_use_code'   => $individual_code,
				'new_coupon_exempt'     => $new_exempt,
				'individual_use_exempt' => $individual_exempt,
				'applied_coupons'       => $applied_coupons,
			)
		);

		return $result;
	}

	/**
	 * Whether this pair may stack. An add-on can veto the pair.
	 *
	 * A false return stops this plugin from keeping or allowing the pair.
	 * It does not remove a code that an earlier WooCommerce filter already
	 * put on the keep list, and it does not force the other individual-use
	 * filter back to false if another plugin set it to true.
	 *
	 * @param string   $direction        keep_existing or allow_new.
	 * @param string   $coupon_code      Coupon being applied.
	 * @param string   $other_code       The other coupon in the pair.
	 * @param string[] $applied_coupons  Coupons already applied.
	 * @return bool
	 */
	private function allow_stack( $direction, $coupon_code, $other_code, array $applied_coupons ) {
		$allowed = apply_filters(
			'coupon_stacking_exemptions_allow_stack',
			true,
			array(
				'direction'        => $direction,
				'coupon_code'      => $coupon_code,
				'other_code'       => $other_code,
				'applied_coupons'  => $applied_coupons,
			)
		);

		return (bool) $allowed;
	}

	/**
	 * Record one stacking decision for a future log.
	 *
	 * @param array<string, mixed> $decision Decision details.
	 */
	private function record( array $decision ) {
		do_action( 'coupon_stacking_exemptions_decision', $decision );
	}

	/**
	 * Coupon code from a coupon object or a string.
	 *
	 * @param mixed $coupon Coupon.
	 * @return string
	 */
	private function code_of( $coupon ) {
		if ( is_object( $coupon ) && is_callable( array( $coupon, 'get_code' ) ) ) {
			$code = $coupon->get_code();
			return is_scalar( $code ) ? (string) $code : '';
		}

		if ( is_scalar( $coupon ) ) {
			return (string) $coupon;
		}

		return '';
	}

	/**
	 * Applied codes as strings.
	 *
	 * @param mixed $applied_coupons Applied coupons.
	 * @return string[]
	 */
	private function code_list( $applied_coupons ) {
		if ( ! is_array( $applied_coupons ) ) {
			return array();
		}

		$codes = array();
		foreach ( $applied_coupons as $code ) {
			if ( is_scalar( $code ) ) {
				$codes[] = (string) $code;
			}
		}

		return $codes;
	}

	/**
	 * Map a normalized code to the exact string WooCommerce has applied.
	 *
	 * @param string[] $applied_coupons Applied codes.
	 * @return array<string, string>
	 */
	private function applied_index( array $applied_coupons ) {
		$index = array();

		foreach ( $applied_coupons as $code ) {
			$normalized = Coupon_Stacking_Exemptions_Prefix_Sanitizer::normalize_code( $code );
			if ( '' === $normalized ) {
				continue;
			}
			$index[ $normalized ] = $code;
		}

		return $index;
	}
}
