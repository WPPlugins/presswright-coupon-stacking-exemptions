<?php
/**
 * Plugin Name:       Presswright Coupon Stacking Exemptions for WooCommerce
 * Plugin URI:        https://www.presswright.com/plugins/coupon-stacking-exemptions/
 * Description:       Let chosen coupon-code prefixes stack with Individual use only coupons.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            Presswright
 * Author URI:        https://www.presswright.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       presswright-coupon-stacking-exemptions
 * Domain Path:       /languages
 * Requires Plugins:  woocommerce
 * WC requires at least: 9.0
 * WC tested up to:   11.3.2
 *
 * @package Coupon_Stacking_Exemptions
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'COUPON_STACKING_EXEMPTIONS_VERSION' ) ) {
	define( 'COUPON_STACKING_EXEMPTIONS_VERSION', '1.0.0' );
}

if ( ! defined( 'COUPON_STACKING_EXEMPTIONS_FILE' ) ) {
	define( 'COUPON_STACKING_EXEMPTIONS_FILE', __FILE__ );
}

if ( ! defined( 'COUPON_STACKING_EXEMPTIONS_PATH' ) ) {
	define( 'COUPON_STACKING_EXEMPTIONS_PATH', plugin_dir_path( __FILE__ ) );
}

require_once COUPON_STACKING_EXEMPTIONS_PATH . 'includes/class-coupon-stacking-exemptions-prefix-sanitizer.php';
require_once COUPON_STACKING_EXEMPTIONS_PATH . 'includes/class-coupon-stacking-exemptions-options.php';
require_once COUPON_STACKING_EXEMPTIONS_PATH . 'includes/class-coupon-stacking-exemptions-matcher.php';
require_once COUPON_STACKING_EXEMPTIONS_PATH . 'includes/class-coupon-stacking-exemptions-stacking.php';
require_once COUPON_STACKING_EXEMPTIONS_PATH . 'includes/class-coupon-stacking-exemptions-discount-rules.php';
require_once COUPON_STACKING_EXEMPTIONS_PATH . 'includes/class-coupon-stacking-exemptions-settings.php';
require_once COUPON_STACKING_EXEMPTIONS_PATH . 'includes/class-coupon-stacking-exemptions-plugin.php';

add_action( 'before_woocommerce_init', array( 'Coupon_Stacking_Exemptions_Plugin', 'declare_compatibility' ) );
add_action( 'plugins_loaded', array( 'Coupon_Stacking_Exemptions_Plugin', 'init' ), 20 );
register_activation_hook( COUPON_STACKING_EXEMPTIONS_FILE, array( 'Coupon_Stacking_Exemptions_Plugin', 'activate' ) );
