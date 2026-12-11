<?php

defined( 'ABSPATH' ) || exit;

if( ! class_exists( 'CF7Apps' ) ):
class CF7Apps {
    private static $instance;

    /**
     * Initialize the class
     * 
     * @since 3.0.0
     */
    public static function instance() {
        if ( ! isset( self::$instance ) && ! ( self::$instance instanceof CF7Apps ) ) {
            self::$instance = new CF7Apps;
        }

        return self::$instance;
    }

    /**
     * Constructor
     * 
     * @since 3.0.0
     */
    public function __construct() {
        $this->init();
    }

    /**
     * Initialize the plugin
     * 
     * @since 3.0.0
     */
    public function init() {
        // Check if Contact Form 7 is active
        if ( ! $this->is_contact_form_7_active() ) {
            add_action( 'admin_notices', array( $this, 'cf7_not_active_notice' ) );
            // Never deactivate during the activation request — that races WP's
            // activate flow and can leave menus/hooks unregistered.
            add_action( 'admin_init', array( $this, 'maybe_deactivate_without_cf7' ) );
            return; // Don't initialize if CF7 is not active
        }

        $this->includes();
        $this->register_hooks();
        $this->add_actions();
    }

    /**
     * Deactivate CF7 Apps when Contact Form 7 is missing (outside activation).
     *
     * @since 3.8.1
     */
    public function maybe_deactivate_without_cf7() {
        if ( $this->is_contact_form_7_active() ) {
            return;
        }

        if ( ! function_exists( 'deactivate_plugins' ) ) {
            include_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        deactivate_plugins( CF7APPS_PLUGIN );
    }

    /**
     * Check if Contact Form 7 is active
     * 
     * @return bool
     * @since 3.0.0
     */
    private function is_contact_form_7_active() {
        if ( ! function_exists( 'is_plugin_active' ) ) {
            include_once( ABSPATH . 'wp-admin/includes/plugin.php' );
        }
        
        return is_plugin_active( 'contact-form-7/wp-contact-form-7.php' );
    }

    /**
     * Show admin notice when Contact Form 7 is not active
     * 
     * @since 3.0.0
     */
    public function cf7_not_active_notice() {
        ?>
        <div class="notice notice-error is-dismissible">
            <p>
                <?php
                echo wp_kses(
                    sprintf(
                        /* translators: 1: plugin name wrapped in strong tags, 2: link to install Contact Form 7 */
                        __( '%1$s requires Contact Form 7 to be installed and activated. %2$s', 'contact-form-7-honeypot' ),
                        '<strong>CF7 Apps</strong>',
                        '<a href="' . esc_url( admin_url( 'plugin-install.php?s=contact+form+7&tab=search&type=term' ) ) . '">' . esc_html__( 'Install Contact Form 7', 'contact-form-7-honeypot' ) . '</a>'
                    ),
                    array(
                        'strong' => array(),
                        'a'      => array(
                            'href' => true,
                        ),
                    )
                );
                ?>
            </p>
        </div>
        <?php
    }

    /**
     * Include necessary files
     * 
     * @since 3.0.0
     */
    public function includes() {
        require_once 'cf7apps-functions.php';
        require_once 'abstract/abstract-cf7apps-app.php';
        require_once 'class-cf7apps-recommended-plugins.php';
        require_once 'class-cf7apps-domain-authentication.php';
        require_once 'apps/cf7apps-init-apps.php';
        require_once 'rest-api/class-cf7apps-base-rest-api.php';
        require_once 'rest-api/wp-admin/v1/rest-api.php';
    }

    /**
     * Register necessary hooks
     * 
     * @since 3.0.0
     */
    public function register_hooks() {
        register_activation_hook( CF7APPS_PLUGIN, array( $this, 'activate' ) );
        register_deactivation_hook( CF7APPS_PLUGIN, array( $this, 'deactivate' ) );
    }

    /**
     * Activation hook
     * 
     * @since 3.0.0
     */
    public function activate() {
        $cf7apps_settings = get_option( 'cf7apps_settings' );
        $legacy_settings = get_option( 'honeypot4cf7_config' );

        if( $legacy_settings ) {
            // Update to new system.
            cf7apps_migrate_legacy_settings();
        }
        elseif( ! $cf7apps_settings ) {
            // Save new settings.
            $default_settings = cf7apps_get_default_settings();

            cf7apps_save_app_settings( 'honeypot', $default_settings );
        }
        
        flush_rewrite_rules( false );
    }

    /**
     * Deactivation hook
     * 
     * @since 3.3.0
     */
    public function deactivate() {
        flush_rewrite_rules( false );
    }

    /**
     * Add necessary actions
     * 
     * @since 3.0.0
     */
    public function add_actions() {
        // Priority 20: after Contact Form 7 registers its parent menu (priority 9).
        add_action( 'admin_menu', array( $this, 'admin_menu' ), 20 );
        add_action( 'admin_init', array( $this, 'redirect_legacy_admin_page_slug' ), 1 );
    }

    /**
     * Redirect old dashboard URLs that used the wp.org plugin slug as `page=`.
     *
     * @since 3.10.0
     */
    public function redirect_legacy_admin_page_slug() {
        if ( ! isset( $_GET['page'] ) || 'contact-form-7-honeypot' !== $_GET['page'] ) {
            return;
        }

        $args         = wp_unslash( $_GET );
        $args['page'] = cf7apps_get_admin_page_slug();

        wp_safe_redirect( admin_url( add_query_arg( $args, 'admin.php' ) ) );
        exit;
    }

    /**
     * Add admin menu | Action Callback
     * 
     * @since 3.0.0
     */
    public function admin_menu() {
        $page_id = add_submenu_page(
            cf7apps_get_cf7_parent_menu_slug(),
            'CF7 Apps',
            'CF7 Apps',
            'manage_options',
            cf7apps_get_admin_page_slug(),
            array( $this, 'cf7_apps' ),
            3
        );

        add_action( "admin_print_styles-{$page_id}", array( $this, 'admin_styles' ) );
    }

    /**
     * CF7 Apps Page | Action Callback
     * 
     * @since 3.0.0
     */
    public function admin_styles() {
        $asset_file = CF7APPS_PLUGIN_DIR . '/build/index.asset.php';
        
        if ( ! file_exists( $asset_file ) ) {
            return;
        }

        $asset = include $asset_file;

        wp_enqueue_script(
            'cf7apps-script',
            CF7APPS_PLUGIN_DIR_URL . '/build/index.js',
            $asset['dependencies'],
            $asset['version'],
            array(
                'in_footer' => true
            )
        );

        wp_set_script_translations(
            'cf7apps-script',
            'contact-form-7-honeypot',
            CF7APPS_PLUGIN_DIR . '/languages'
        );

        wp_localize_script(
            'cf7apps-script',
            'CF7Apps',
            apply_filters(
                'cf7apps_localize_script',
                array(
                    'hasPro'        => cf7apps_has_pro(),
                    'restURL'       => rest_url(),
                    'nonce'         => wp_create_nonce( 'wp_rest' ),
                    'assetsURL'     => CF7APPS_PLUGIN_DIR_URL . '/assets',
                    'appIndexURL'   => cf7apps_get_admin_page_url(),
                    'adminPageSlug' => cf7apps_get_admin_page_slug(),
                    'pluginVersion' => CF7APPS_VERSION,
                )
            )
        );

        $css_handle = is_rtl() ? 'cf7apps-style-rtl' : 'cf7apps-style';
        $css_file = is_rtl() ? '/build/index-rtl.css' : '/build/index.css';
        wp_enqueue_style(
            $css_handle,
            CF7APPS_PLUGIN_DIR_URL . $css_file,
            array_filter(
                $asset['dependencies'],
                function ( $style ) {
                    return wp_style_is( $style, 'registered' );
                }
            ),
            $asset['version']
        );

        /**
         * Fires after CF7 Apps dashboard assets are enqueued.
         *
         * Used by CF7 Apps Pro to attach its admin bundle after the free shell.
         *
         * @since 3.8.0
         */
        do_action( 'cf7apps_admin_assets_enqueued' );
    }

    /**
     * CF7 Apps Page | Callback
     * 
     * @since 3.0.0
     */
    public function cf7_apps() {
        echo '<div id="root"></div>';
    }
}
endif;