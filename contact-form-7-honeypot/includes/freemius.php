<?php
/**
 * Freemius SDK bootstrap for CF7 Apps.
 *
 * Loads the SDK from vendor/freemius and initializes the product
 * configuration. Kept separate from the main plugin file so third-party
 * SDK files can live under vendor/ (Plugin Check default exclusions).
 *
 * @since 3.2.1
 * @package CF7Apps
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'cf7h_fs' ) ) {
	/**
	 * Freemius SDK helper.
	 *
	 * @since 3.2.1
	 *
	 * @return Freemius
	 */
	function cf7h_fs() {
		global $cf7h_fs;

		if ( ! isset( $cf7h_fs ) ) {
			require_once dirname( __DIR__ ) . '/vendor/freemius/start.php';

			$cf7h_fs = fs_dynamic_init(
				array(
					'id'             => '21471',
					'slug'           => 'contact-form-7-honeypot',
					'type'           => 'plugin',
					'public_key'     => 'pk_ad07f3a314c2ac84f528f0a53268c',
					'is_premium'     => false,
					'has_addons'     => true,
					'has_paid_plans' => false,
					'menu'           => array(
						'slug'       => 'cf7apps',
						'first-path' => 'admin.php?page=cf7apps',
						'parent'     => array(
							// CF7 6.2+ uses wpcf7-dashboard; older builds use wpcf7.
							'slug' => cf7apps_get_cf7_parent_menu_slug(),
						),
						'account'    => false,
						'contact'    => false,
						'support'    => false,
						'addons'     => false,
					),
				)
			);
		}

		return $cf7h_fs;
	}

	// Init Freemius.
	cf7h_fs();
	// Signal that SDK was initiated.
	do_action( 'cf7h_fs_loaded' );
}
