<?php
/**
 * Remove the plugin option when the plugin is deleted.
 *
 * WordPress runs this file once. On multisite, delete the option on every
 * site so a network delete does not leave it behind.
 *
 * @package Coupon_Stacking_Exemptions
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Delete this plugin's saved settings for the current site.
 */
function coupon_stacking_exemptions_delete_options() {
	delete_option( 'coupon_stacking_exemptions' );
}

if ( is_multisite() ) {
	$coupon_stacking_exemptions_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);

	if ( is_array( $coupon_stacking_exemptions_site_ids ) ) {
		foreach ( $coupon_stacking_exemptions_site_ids as $coupon_stacking_exemptions_site_id ) {
			switch_to_blog( (int) $coupon_stacking_exemptions_site_id );
			coupon_stacking_exemptions_delete_options();
			restore_current_blog();
		}
	}
}

coupon_stacking_exemptions_delete_options();
