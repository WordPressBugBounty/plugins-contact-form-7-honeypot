<?php
/**
 * Plugin Name: CF7 Apps
 * Plugin URI: https://cf7apps.com/
 * Description: CF7 Apps adds Contact Form 7 add-ons: webhook, multi-step forms, conditional fields, redirection, honeypot, hCaptcha, entries and more.
 * Author: CF7 Apps
 * Author URI: https://cf7apps.com/
 * Version: 3.10.0
 * Requires at least: 6.7
 * Requires PHP: 7.4
 * Text Domain: contact-form-7-honeypot
 * Domain Path: /languages/
 * Requires Plugins: contact-form-7
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'cf7apps_get_cf7_parent_menu_slug' ) ) {
	/**
	 * Contact Form 7 top-level admin menu slug.
	 *
	 * CF7 6.2+ renamed the parent from `wpcf7` to `wpcf7-dashboard`.
	 *
	 * @since 3.8.1
	 *
	 * @return string
	 */
	function cf7apps_get_cf7_parent_menu_slug() {
		$version = defined( 'WPCF7_VERSION' ) ? WPCF7_VERSION : '';

		if ( ! $version && defined( 'WP_PLUGIN_DIR' ) ) {
			$cf7_main = WP_PLUGIN_DIR . '/contact-form-7/wp-contact-form-7.php';
			if ( is_readable( $cf7_main ) ) {
				$plugin_data = get_file_data( $cf7_main, array( 'Version' => 'Version' ), 'plugin' );
				$version     = isset( $plugin_data['Version'] ) ? $plugin_data['Version'] : '';
			}
		}

		if ( $version && version_compare( $version, '6.2', '>=' ) ) {
			return 'wpcf7-dashboard';
		}

		global $menu;
		if ( is_array( $menu ) ) {
			foreach ( $menu as $item ) {
				if ( isset( $item[2] ) && 'wpcf7-dashboard' === $item[2] ) {
					return 'wpcf7-dashboard';
				}
			}
		}

		return 'wpcf7';
	}
}

if ( ! function_exists( 'cf7apps_get_admin_page_slug' ) ) {
	/**
	 * WordPress admin menu slug for the CF7 Apps dashboard (must match Freemius + JS routing).
	 *
	 * This is separate from the plugin text domain / wp.org slug (`contact-form-7-honeypot`).
	 *
	 * @since 3.10.0
	 *
	 * @return string
	 */
	function cf7apps_get_admin_page_slug() {
		return 'cf7apps';
	}
}

if ( ! function_exists( 'cf7apps_get_admin_page_url' ) ) {
	/**
	 * Build an admin URL for the CF7 Apps dashboard.
	 *
	 * @since 3.10.0
	 *
	 * @param array  $query_args Optional query arguments (e.g. tab).
	 * @param string $hash       Optional hash route (with or without leading #).
	 * @return string
	 */
	function cf7apps_get_admin_page_url( $query_args = array(), $hash = '' ) {
		$args = array_merge(
			array( 'page' => cf7apps_get_admin_page_slug() ),
			$query_args
		);
		$url  = admin_url( add_query_arg( $args, 'admin.php' ) );

		if ( '' !== $hash ) {
			$url .= ( '#' === $hash[0] ) ? $hash : '#' . $hash;
		}

		return $url;
	}
}

if ( ! function_exists( 'cf7apps_get_cf7_form_edit_url' ) ) {
	/**
	 * Admin URL to edit a Contact Form 7 form (works in REST where admin menu globals are unset).
	 *
	 * @since 3.10.0
	 *
	 * @param int $form_id Contact form post ID.
	 * @return string
	 */
	function cf7apps_get_cf7_form_edit_url( $form_id ) {
		return add_query_arg(
			array(
				'page'   => 'wpcf7',
				'post'   => absint( $form_id ),
				'action' => 'edit',
			),
			admin_url( 'admin.php' )
		);
	}
}

if ( ! function_exists( 'cf7apps_redirect_legacy_cf7_edit_url' ) ) {
	/**
	 * Redirect legacy post.php?page=wpcf7 edit links to the CF7 admin screen.
	 *
	 * @since 3.10.0
	 */
	function cf7apps_redirect_legacy_cf7_edit_url() {
		global $pagenow;

		if ( 'post.php' !== $pagenow ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( empty( $_GET['page'] ) || 'wpcf7' !== $_GET['page'] ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
		if ( ! $post_id ) {
			return;
		}

		wp_safe_redirect( cf7apps_get_cf7_form_edit_url( $post_id ) );
		exit;
	}
	add_action( 'admin_init', 'cf7apps_redirect_legacy_cf7_edit_url', 1 );
}

if ( ! function_exists( 'cf7apps_map_free_plugin_dependency_slug' ) ) {
	/**
	 * Map the wp.org CF7 Apps slug to the installed plugin folder.
	 *
	 * Supports both `contact-form-7-honeypot` (wp.org) and
	 * `honeypot-for-contact-form-7` (local development).
	 *
	 * @param string $slug Dependency slug from a Requires Plugins header.
	 * @return string
	 */
	function cf7apps_map_free_plugin_dependency_slug( $slug ) {
		if ( 'contact-form-7-honeypot' !== $slug ) {
			return $slug;
		}

		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$basenames = array(
			'contact-form-7-honeypot/honeypot.php',
			'honeypot-for-contact-form-7/honeypot.php',
		);

		$plugins = get_plugins();
		foreach ( $basenames as $basename ) {
			if ( isset( $plugins[ $basename ] ) ) {
				return dirname( $basename );
			}
		}

		return $slug;
	}

	add_filter( 'wp_plugin_dependencies_slug', 'cf7apps_map_free_plugin_dependency_slug' );
}

define( 'CF7APPS_VERSION', '3.10.0' );
define( 'CF7APPS_PLUGIN', __FILE__ );
define( 'CF7APPS_PLUGIN_BASENAME', plugin_basename( CF7APPS_PLUGIN ) );
define( 'CF7APPS_PLUGIN_NAME', trim( dirname( CF7APPS_PLUGIN_BASENAME ), '/' ) );
define( 'CF7APPS_PLUGIN_DIR', untrailingslashit( dirname( CF7APPS_PLUGIN ) ) );
define( 'CF7APPS_PLUGIN_DIR_URL', untrailingslashit( plugin_dir_url( CF7APPS_PLUGIN ) ) );
define( 'CF7APPS_DEP_PLUGIN', 'contact-form-7/wp-contact-form-7.php' );

// Freemius SDK (vendor/freemius) — after constants, before main plugin boot.
require_once CF7APPS_PLUGIN_DIR . '/includes/freemius.php';

require_once CF7APPS_PLUGIN_DIR . '/includes/class-cf7apps.php';

// Legacy Honeypot
require_once CF7APPS_PLUGIN_DIR . '/legacy-honeypot/legacy-honeypot.php';

/**
 * Initialize Contact Form 7 Apps
 * 
 * @since 3.0.0
 */
if( ! function_exists( 'CF7Apps' ) ):
function CF7Apps() {
	/**
	 * Fires before Contact Form 7 Apps is initialized
	 * 
	 * @since 3.0.0
	 */
	do_action( 'cf7apps_before_init' );

	$_class = CF7Apps::instance();

	/**
	 * Fires Contact Form 7 Apps is initialized
	 * 
	 * @since 3.0.0
	 */
	do_action( 'cf7apps_init' );

	return $_class;
}
endif;

CF7Apps();

/**
 * Plugin action links on Plugins → Installed Plugins (Get Pro + Settings).
 *
 * @since 3.10.0
 *
 * @param string[] $links Existing action links.
 * @return string[]
 */
function cf7apps_plugin_action_links( $links ) {
	if ( function_exists( 'cf7apps_has_pro' ) && ! cf7apps_has_pro() ) {
		array_unshift(
			$links,
			sprintf(
				'<a href="%s" target="_blank" rel="noopener noreferrer" class="cf7apps-get-pro-link">%s</a>',
				esc_url( cf7apps_get_plugins_get_pro_url() ),
				esc_html__( 'Get CF7 Apps Pro', 'contact-form-7-honeypot' )
			)
		);
	}

	if ( function_exists( 'cf7apps_get_admin_page_url' ) ) {
		$links[] = sprintf(
			'<a href="%s">%s</a>',
			esc_url( cf7apps_get_admin_page_url() ),
			esc_html__( 'Settings', 'contact-form-7-honeypot' )
		);
	}

	return $links;
}
add_filter( 'plugin_action_links_' . CF7APPS_PLUGIN_BASENAME, 'cf7apps_plugin_action_links' );
add_filter( 'network_admin_plugin_action_links_' . CF7APPS_PLUGIN_BASENAME, 'cf7apps_plugin_action_links' );

/**
 * Highlight the Get Pro action link on the Plugins screen.
 *
 * @since 3.10.0
 */
function cf7apps_plugins_page_get_pro_link_styles() {
	global $pagenow;

	if ( 'plugins.php' !== $pagenow ) {
		return;
	}

	if ( function_exists( 'cf7apps_has_pro' ) && cf7apps_has_pro() ) {
		return;
	}
	?>
	<style type="text/css">
		.cf7apps-get-pro-link {
			color: #00a32a !important;
			font-weight: 700;
		}
	</style>
	<?php
}
add_action( 'admin_head', 'cf7apps_plugins_page_get_pro_link_styles' );

/**
 * Load plugin translations.
 *
 * Prefer bundled plugin translations over stale copies in
 * wp-content/languages/plugins/ so newly added strings ship with the plugin.
 *
 * @since 3.6.2
 */
function cf7apps_load_textdomain() {
	$locale   = determine_locale();
	$rel_path = dirname( CF7APPS_PLUGIN_BASENAME ) . '/languages';
	$mofile   = CF7APPS_PLUGIN_DIR . '/languages/contact-form-7-honeypot-' . $locale . '.mo';

	load_plugin_textdomain( 'contact-form-7-honeypot', false, $rel_path );

	if ( ! is_readable( $mofile ) ) {
		return;
	}

	// Reload bundled translations last so newer strings win over WP_LANG_DIR.
	unload_textdomain( 'contact-form-7-honeypot' );
	load_textdomain( 'contact-form-7-honeypot', $mofile );
}
add_action( 'init', 'cf7apps_load_textdomain' );

/**
 * Prefer plugin-bundled translation files over outdated WP_LANG_DIR copies.
 *
 * @since 3.6.2
 *
 * @param string $file   Path to the translation file WordPress wants to load.
 * @param string $domain Text domain.
 * @param string $locale Locale code.
 * @return string
 */
function cf7apps_prefer_bundled_translation_file( $file, $domain, $locale ) {
	if ( 'contact-form-7-honeypot' !== $domain ) {
		return $file;
	}

	$bundled_php = CF7APPS_PLUGIN_DIR . '/languages/contact-form-7-honeypot-' . $locale . '.l10n.php';
	$bundled_mo  = CF7APPS_PLUGIN_DIR . '/languages/contact-form-7-honeypot-' . $locale . '.mo';

	if ( is_string( $file ) && substr( $file, -9 ) === '.l10n.php' && is_readable( $bundled_php ) ) {
		return $bundled_php;
	}

	if ( is_string( $file ) && substr( $file, -3 ) === '.mo' && is_readable( $bundled_mo ) ) {
		return $bundled_mo;
	}

	return $file;
}
add_filter( 'load_translation_file', 'cf7apps_prefer_bundled_translation_file', 10, 3 );