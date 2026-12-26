<?php
/**
 * Woo Discount Rules compatibility.
 *
 * @package Coupon_Stacking_Exemptions
 */

defined( 'ABSPATH' ) || exit;

/**
 * Turn Discount Rules back on when every applied coupon is exempt.
 *
 * Discount Rules 2.6.18, in the mode that disables rules when a coupon is
 * used (disable_coupon_when_rule_applied = disable_rules), sets its run flag
 * to false when the cart holds a coupon it did not create. It then runs
 * advanced_woo_discount_rules_run_discount_rules. This callback runs late so
 * it sees that flag. The mode that removes other coupons is not handled.
 *
 * Building a coupon also runs the cart-price pass before that coupon is in
 * the cart. Discount Rules does not put the original price back when a later
 * pass leaves the rules off. This class restores that price once the cart
 * contains a coupon that is not exempt.
 */
class Coupon_Stacking_Exemptions_Discount_Rules {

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
	 * Register the Discount Rules filter.
	 */
	public function register_hooks() {
		add_filter( 'advanced_woo_discount_rules_run_discount_rules', array( $this, 'filter_run_discount_rules' ), 999, 2 );
		// Discount Rules sets cart prices at 1000. Restore after that pass.
		add_action( 'woocommerce_before_calculate_totals', array( $this, 'restore_prices_when_rules_stay_off' ), 10001 );
	}

	/**
	 * Restore rules when they were turned off and every coupon is exempt.
	 *
	 * @param mixed $run  Whether Discount Rules should run.
	 * @param mixed $cart Cart object passed by Discount Rules, if any.
	 * @return mixed
	 */
	public function filter_run_discount_rules( $run, $cart = null ) {
		if ( $run ) {
			return $run;
		}

		$codes = $this->applied_codes( $cart );
		if ( empty( $codes ) ) {
			return $run;
		}

		$allowed = true;
		foreach ( $codes as $code ) {
			if ( ! $this->matcher->is_exempt( $code ) ) {
				$allowed = false;
				break;
			}
		}

		do_action(
			'coupon_stacking_exemptions_decision',
			array(
				'context'         => 'discount_rules',
				'allowed'         => $allowed,
				'applied_coupons' => $codes,
			)
		);

		if ( $allowed ) {
			return true;
		}

		return $run;
	}

	/**
	 * Put Discount Rules prices back when a non-exempt coupon keeps rules off.
	 *
	 * @param mixed $cart Cart.
	 */
	public function restore_prices_when_rules_stay_off( $cart ) {
		if ( 'disable_rules' !== $this->coupon_mode() ) {
			return;
		}

		if ( ! $this->cart_keeps_rules_off( $cart ) ) {
			return;
		}

		$items = array();
		if ( is_object( $cart ) && is_callable( array( $cart, 'get_cart' ) ) ) {
			$items = $cart->get_cart();
		}

		if ( ! is_array( $items ) ) {
			return;
		}

		foreach ( $items as $item ) {
			if ( ! is_array( $item ) || ! isset( $item['data'] ) || ! is_object( $item['data'] ) ) {
				continue;
			}

			$product = $item['data'];
			if ( ! isset( $product->awdr_product_original_price ) || ! is_numeric( $product->awdr_product_original_price ) ) {
				continue;
			}

			if ( is_callable( array( $product, 'set_price' ) ) ) {
				$product->set_price( $product->awdr_product_original_price );
			}
		}
	}

	/**
	 * Discount Rules coupon mode, or an empty string when it is not loaded.
	 *
	 * @return string
	 */
	protected function coupon_mode() {
		if ( ! class_exists( '\Wdr\App\Controllers\Configuration' ) ) {
			return '';
		}

		$config = new \Wdr\App\Controllers\Configuration();
		$mode   = $config->getConfig( 'disable_coupon_when_rule_applied', '' );

		return is_scalar( $mode ) ? (string) $mode : '';
	}

	/**
	 * Whether any applied coupon is not exempt.
	 *
	 * An empty cart leaves the rules on. A cart whose coupons are all exempt
	 * turns them back on in the run filter, so those prices stay.
	 *
	 * @param mixed $cart Cart.
	 * @return bool
	 */
	private function cart_keeps_rules_off( $cart ) {
		$codes = $this->applied_codes( $cart );
		if ( empty( $codes ) ) {
			return false;
		}

		foreach ( $codes as $code ) {
			if ( ! $this->matcher->is_exempt( $code ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Applied coupon codes from the cart Discount Rules passed, or WC()->cart.
	 *
	 * @param mixed $cart Cart.
	 * @return string[]
	 */
	private function applied_codes( $cart ) {
		$codes = null;

		if ( is_object( $cart ) && is_callable( array( $cart, 'get_applied_coupons' ) ) ) {
			$codes = $cart->get_applied_coupons();
		} elseif ( function_exists( 'WC' ) ) {
			$woocommerce = WC();
			if ( is_object( $woocommerce ) && isset( $woocommerce->cart ) && is_object( $woocommerce->cart ) && is_callable( array( $woocommerce->cart, 'get_applied_coupons' ) ) ) {
				$codes = $woocommerce->cart->get_applied_coupons();
			}
		}

		if ( ! is_array( $codes ) ) {
			return array();
		}

		$clean = array();
		foreach ( $codes as $code ) {
			if ( is_scalar( $code ) ) {
				$clean[] = (string) $code;
			}
		}

		return $clean;
	}
}
