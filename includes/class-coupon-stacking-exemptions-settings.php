<?php
/**
 * WooCommerce > Settings > Coupon Exemptions.
 *
 * @package Coupon_Stacking_Exemptions
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings tab built on the WooCommerce settings screen.
 *
 * WooCommerce checks manage_woocommerce and the woocommerce-settings nonce
 * before it runs the save action. This class checks both again.
 */
class Coupon_Stacking_Exemptions_Settings {

	const TAB = 'coupon_exemptions';

	/**
	 * Register the tab and its save handler.
	 */
	public static function register() {
		add_filter( 'woocommerce_settings_tabs_array', array( __CLASS__, 'add_tab' ), 30 );
		add_action( 'woocommerce_settings_' . self::TAB, array( __CLASS__, 'output' ) );
		add_action( 'woocommerce_settings_save_' . self::TAB, array( __CLASS__, 'save' ) );
	}

	/**
	 * Insert the tab before Advanced.
	 *
	 * @param mixed $tabs Settings tabs.
	 * @return array<string, string>
	 */
	public static function add_tab( $tabs ) {
		if ( ! is_array( $tabs ) ) {
			$tabs = array();
		}

		if ( isset( $tabs[ self::TAB ] ) ) {
			return $tabs;
		}

		$label    = __( 'Coupon Exemptions', 'presswright-coupon-stacking-exemptions' );
		$new      = array();
		$inserted = false;

		foreach ( $tabs as $key => $tab_label ) {
			if ( 'advanced' === $key ) {
				$new[ self::TAB ] = $label;
				$inserted         = true;
			}
			$new[ $key ] = $tab_label;
		}

		if ( ! $inserted ) {
			$new[ self::TAB ] = $label;
		}

		return $new;
	}

	/**
	 * Print the tab.
	 */
	public static function output() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$settings = Coupon_Stacking_Exemptions_Options::get();
		$max      = Coupon_Stacking_Exemptions_Prefix_Sanitizer::max_prefixes();
		$prefixes = $settings['prefixes'];
		$enabled  = ! empty( $settings['enabled'] );
		?>
		<h2><?php esc_html_e( 'Coupon Exemptions', 'presswright-coupon-stacking-exemptions' ); ?></h2>
		<p><?php esc_html_e( 'An exempt coupon can be used together with other coupons, even when another coupon is marked Individual use only.', 'presswright-coupon-stacking-exemptions' ); ?></p>
		<table class="form-table">
			<tbody>
				<tr valign="top">
					<th scope="row" class="titledesc">
						<label for="coupon_stacking_exemptions_enabled"><?php esc_html_e( 'Enable coupon stacking exemptions', 'presswright-coupon-stacking-exemptions' ); ?></label>
					</th>
					<td class="forminp forminp-checkbox">
						<fieldset>
							<legend class="screen-reader-text"><span><?php esc_html_e( 'Enable coupon stacking exemptions', 'presswright-coupon-stacking-exemptions' ); ?></span></legend>
							<label for="coupon_stacking_exemptions_enabled">
								<input name="coupon_stacking_exemptions_enabled" id="coupon_stacking_exemptions_enabled" type="checkbox" value="yes" <?php checked( $enabled ); ?> />
								<?php esc_html_e( 'Allow exempt coupon prefixes to stack with Individual use only coupons.', 'presswright-coupon-stacking-exemptions' ); ?>
							</label>
							<p class="description"><?php esc_html_e( 'Nothing is exempt until this is turned on and at least one prefix is saved.', 'presswright-coupon-stacking-exemptions' ); ?></p>
						</fieldset>
					</td>
				</tr>
				<tr valign="top">
					<th scope="row" class="titledesc">
						<?php esc_html_e( 'Exempt coupon-code prefixes', 'presswright-coupon-stacking-exemptions' ); ?>
					</th>
					<td class="forminp">
						<p class="description">
							<?php
							echo esc_html(
								sprintf(
									/* translators: %d: maximum number of prefixes that can be saved. */
									_n(
										'You can save up to %d prefix.',
										'You can save up to %d prefixes.',
										$max,
										'presswright-coupon-stacking-exemptions'
									),
									$max
								)
							);
							?>
						</p>
						<p class="description"><?php esc_html_e( 'Matching ignores upper and lower case, the same way WooCommerce treats coupon codes. A coupon matches when its code starts with the prefix. Include the hyphen if the codes use one, for example pts-.', 'presswright-coupon-stacking-exemptions' ); ?></p>
						<p class="description"><?php esc_html_e( 'A prefix of one character is not saved. A prefix of two characters is saved, with a warning, because it can match more coupons than you might expect.', 'presswright-coupon-stacking-exemptions' ); ?></p>
						<?php
						for ( $i = 0; $i < $max; $i++ ) {
							$value        = isset( $prefixes[ $i ] ) ? (string) $prefixes[ $i ] : '';
							$field_number = $i + 1;
							$field_id     = 'coupon_stacking_exemptions_prefix_' . $i;
							?>
							<p>
								<label for="<?php echo esc_attr( $field_id ); ?>">
									<?php
									echo esc_html(
										sprintf(
											/* translators: %d: prefix field number, starting at 1. */
											__( 'Prefix %d', 'presswright-coupon-stacking-exemptions' ),
											$field_number
										)
									);
									?>
								</label><br />
								<input
									type="text"
									class="regular-text"
									name="coupon_stacking_exemptions_prefixes[<?php echo esc_attr( (string) $i ); ?>]"
									id="<?php echo esc_attr( $field_id ); ?>"
									value="<?php echo esc_attr( $value ); ?>"
									autocomplete="off"
								/>
							</p>
							<?php
							if ( '' !== $value ) {
								self::output_match_count( $value );
							}
						}
						?>
					</td>
				</tr>
			</tbody>
		</table>
		<?php
	}

	/**
	 * Save the tab.
	 */
	public static function save() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		check_admin_referer( 'woocommerce-settings' );

		$enabled = false;
		if ( isset( $_POST['coupon_stacking_exemptions_enabled'] ) ) {
			$enabled = ( 'yes' === sanitize_text_field( wp_unslash( $_POST['coupon_stacking_exemptions_enabled'] ) ) );
		}

		$raw_prefixes = self::posted_prefixes();
		$result       = Coupon_Stacking_Exemptions_Prefix_Sanitizer::sanitize(
			$raw_prefixes,
			Coupon_Stacking_Exemptions_Prefix_Sanitizer::max_prefixes()
		);

		Coupon_Stacking_Exemptions_Options::update( $enabled, $result['prefixes'] );
		self::add_result_notices( $result );
	}

	/**
	 * Admin-facing text for a sanitizer result.
	 *
	 * @param array{errors?: array<int, array<string, mixed>>, warnings?: array<int, array<string, mixed>>} $result Sanitizer result.
	 * @return array{errors: string[], warnings: string[]}
	 */
	public static function messages_for_result( array $result ) {
		$errors   = array();
		$warnings = array();

		if ( isset( $result['errors'] ) && is_array( $result['errors'] ) ) {
			foreach ( $result['errors'] as $error ) {
				if ( is_array( $error ) ) {
					$errors[] = self::error_text( $error );
				}
			}
		}

		if ( isset( $result['warnings'] ) && is_array( $result['warnings'] ) ) {
			foreach ( $result['warnings'] as $warning ) {
				if ( is_array( $warning ) ) {
					$warnings[] = self::warning_text( $warning );
				}
			}
		}

		return array(
			'errors'   => $errors,
			'warnings' => $warnings,
		);
	}

	/**
	 * Read prefix fields from the settings form.
	 *
	 * Values are not passed through sanitize_text_field(). That would strip
	 * markup and collapse the failure into a different prefix. The prefix
	 * sanitizer rejects markup, spaces, and characters that cannot be used.
	 *
	 * @return array<int|string, string>
	 */
	private static function posted_prefixes() {
		check_admin_referer( 'woocommerce-settings' );

		if ( ! isset( $_POST['coupon_stacking_exemptions_prefixes'] ) ) {
			return array();
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Coupon_Stacking_Exemptions_Prefix_Sanitizer::sanitize() validates each field and rejects markup. sanitize_text_field() would hide that failure.
		$posted = wp_unslash( $_POST['coupon_stacking_exemptions_prefixes'] );
		if ( ! is_array( $posted ) ) {
			return array();
		}

		$raw = array();
		foreach ( $posted as $index => $field_value ) {
			if ( is_scalar( $field_value ) ) {
				$raw[ $index ] = (string) $field_value;
			} else {
				$raw[ $index ] = $field_value;
			}
		}

		return $raw;
	}

	/**
	 * Show validation errors and warnings.
	 *
	 * WooCommerce prints errors instead of messages when any error is set,
	 * so warnings are attached to the errors when a field was rejected.
	 *
	 * @param array{errors: array<int, array<string, mixed>>, warnings: array<int, array<string, mixed>>} $result Sanitizer result.
	 */
	private static function add_result_notices( array $result ) {
		if ( ! class_exists( 'WC_Admin_Settings' ) ) {
			return;
		}

		$messages = self::messages_for_result( $result );

		if ( $messages['errors'] ) {
			foreach ( array_merge( $messages['errors'], $messages['warnings'] ) as $text ) {
				WC_Admin_Settings::add_error( $text );
			}
			return;
		}

		foreach ( $messages['warnings'] as $text ) {
			WC_Admin_Settings::add_message( $text );
		}
	}

	/**
	 * Error text for one rejected field.
	 *
	 * @param array<string, mixed> $error Error details.
	 * @return string
	 */
	private static function error_text( array $error ) {
		$field  = isset( $error['field'] ) ? (int) $error['field'] : 0;
		$reason = isset( $error['reason'] ) ? (string) $error['reason'] : '';

		if ( 'too_short' === $reason ) {
			return sprintf(
				/* translators: %d: prefix field number, starting at 1. */
				__( 'Prefix %d must be at least 2 characters, so it was not saved.', 'presswright-coupon-stacking-exemptions' ),
				$field
			);
		}

		if ( 'markup' === $reason ) {
			return sprintf(
				/* translators: %d: prefix field number, starting at 1. */
				__( 'Prefix %d was not saved because it contains markup.', 'presswright-coupon-stacking-exemptions' ),
				$field
			);
		}

		if ( 'whitespace' === $reason ) {
			return sprintf(
				/* translators: %d: prefix field number, starting at 1. */
				__( 'Prefix %d was not saved because it contains spaces.', 'presswright-coupon-stacking-exemptions' ),
				$field
			);
		}

		return sprintf(
			/* translators: %d: prefix field number, starting at 1. */
			__( 'Prefix %d was not saved because it contains characters a coupon code cannot use.', 'presswright-coupon-stacking-exemptions' ),
			$field
		);
	}

	/**
	 * Notice text for a warning.
	 *
	 * @param array<string, mixed> $warning Warning details.
	 * @return string
	 */
	private static function warning_text( array $warning ) {
		$field  = isset( $warning['field'] ) ? (int) $warning['field'] : 0;
		$reason = isset( $warning['reason'] ) ? (string) $warning['reason'] : '';
		$prefix = isset( $warning['prefix'] ) ? (string) $warning['prefix'] : '';

		if ( 'duplicate' === $reason ) {
			return sprintf(
				/* translators: %d: prefix field number, starting at 1. */
				__( 'Prefix %d matches an earlier prefix, so it was not saved twice.', 'presswright-coupon-stacking-exemptions' ),
				$field
			);
		}

		if ( 'short' === $reason ) {
			return sprintf(
				/* translators: 1: prefix field number, starting at 1. 2: the two-character prefix that was saved. */
				__( 'Prefix %1$d is only two characters (%2$s) and may match more coupons than you might expect.', 'presswright-coupon-stacking-exemptions' ),
				$field,
				$prefix
			);
		}

		if ( 'over_limit' === $reason ) {
			$max = isset( $warning['max'] ) ? (int) $warning['max'] : Coupon_Stacking_Exemptions_Prefix_Sanitizer::DEFAULT_MAX;
			return sprintf(
				/* translators: %d: maximum number of prefixes that can be saved. */
				_n(
					'Only %d prefix can be saved. Extra prefixes were ignored.',
					'Only %d prefixes can be saved. Extra prefixes were ignored.',
					$max,
					'presswright-coupon-stacking-exemptions'
				),
				$max
			);
		}

		return __( 'Check the coupon prefixes and save again.', 'presswright-coupon-stacking-exemptions' );
	}

	/**
	 * Print how many existing coupons start with a saved prefix.
	 *
	 * @param string $prefix Normalized prefix.
	 */
	private static function output_match_count( $prefix ) {
		$count = self::coupon_count( $prefix );
		if ( null === $count ) {
			return;
		}

		/* translators: %s: number of coupons whose code starts with this prefix. */
		$match_text = _n(
			'Matches %s existing coupon.',
			'Matches %s existing coupons.',
			$count,
			'presswright-coupon-stacking-exemptions'
		);

		echo '<p class="description">';
		echo esc_html( sprintf( $match_text, number_format_i18n( $count ) ) );
		echo '</p>';
	}

	/**
	 * Count coupons whose code starts with a prefix.
	 *
	 * Coupons are still posts in WooCommerce 11.3. The count is case-insensitive.
	 *
	 * @param string $prefix Normalized prefix.
	 * @return int|null Null when the database is unavailable.
	 */
	private static function coupon_count( $prefix ) {
		global $wpdb;

		if ( '' === $prefix || ! is_object( $wpdb ) || ! is_callable( array( $wpdb, 'prepare' ) ) || ! is_callable( array( $wpdb, 'get_var' ) ) || ! is_callable( array( $wpdb, 'esc_like' ) ) ) {
			return null;
		}

		$like = $wpdb->esc_like( $prefix ) . '%';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Admin settings screen. The count must include coupons created a moment ago.
		$count = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(*) FROM %i WHERE post_type = %s AND post_status NOT IN ( %s, %s ) AND LOWER(post_title) LIKE %s',
				$wpdb->posts,
				'shop_coupon',
				'trash',
				'auto-draft',
				$like
			)
		);

		if ( null === $count ) {
			return null;
		}

		return (int) $count;
	}
}
