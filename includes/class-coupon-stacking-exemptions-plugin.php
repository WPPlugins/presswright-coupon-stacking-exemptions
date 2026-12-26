<?php
/**
 * Plugin bootstrap.
 *
 * @package Coupon_Stacking_Exemptions
 */

defined( 'ABSPATH' ) || exit;

/**
 * Loads the plugin after WooCommerce and declares compatibility.
 */
class Coupon_Stacking_Exemptions_Plugin {

	/**
	 * Shared matcher.
	 *
	 * @var Coupon_Stacking_Exemptions_Matcher|null
	 */
	private static $matcher = null;

	/**
	 * Stacking callbacks.
	 *
	 * @var Coupon_Stacking_Exemptions_Stacking|null
	 */
	private static $stacking = null;

	/**
	 * Discount Rules callbacks.
	 *
	 * @var Coupon_Stacking_Exemptions_Discount_Rules|null
	 */
	private static $discount_rules = null;

	/**
	 * Declare High-Performance Order Storage and Cart/Checkout block compatibility.
	 *
	 * The plugin does not read or write orders. The stacking filters also run
	 * in the Store API used by the Cart and Checkout blocks.
	 */
	public static function declare_compatibility() {
		if ( ! class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			return;
		}

		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', COUPON_STACKING_EXEMPTIONS_FILE, true );
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', COUPON_STACKING_EXEMPTIONS_FILE, true );
	}

	/**
	 * Store the default option the first time the plugin is activated.
	 */
	public static function activate() {
		if ( false === get_option( Coupon_Stacking_Exemptions_Options::KEY, false ) ) {
			add_option( Coupon_Stacking_Exemptions_Options::KEY, Coupon_Stacking_Exemptions_Options::defaults(), '', true );
		}
	}

	/**
	 * Hook the plugin once WooCommerce is loaded.
	 */
	public static function init() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', array( __CLASS__, 'woocommerce_missing_notice' ) );
			return;
		}

		self::$matcher  = new Coupon_Stacking_Exemptions_Matcher();
		self::$stacking = new Coupon_Stacking_Exemptions_Stacking( self::$matcher );
		self::$stacking->register_hooks();

		if ( is_admin() ) {
			Coupon_Stacking_Exemptions_Settings::register();
		}

		if ( self::is_discount_rules_active() ) {
			self::$discount_rules = new Coupon_Stacking_Exemptions_Discount_Rules( self::$matcher );
			self::$discount_rules->register_hooks();
		}
	}

	/**
	 * Whether Discount Rules for WooCommerce is active.
	 *
	 * WDR_VERSION is defined in the plugin's main file as soon as it loads,
	 * which is before plugins_loaded.
	 *
	 * @return bool
	 */
	public static function is_discount_rules_active() {
		return defined( 'WDR_VERSION' ) || class_exists( '\Wdr\App\Controllers\ManageDiscount' );
	}

	/**
	 * Tell an administrator that WooCommerce is required.
	 */
	public static function woocommerce_missing_notice() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		echo '<div class="notice notice-error"><p>';
		echo esc_html__( 'Presswright Coupon Stacking Exemptions for WooCommerce requires WooCommerce to be installed and active.', 'presswright-coupon-stacking-exemptions' );
		echo '</p></div>';
	}
}
