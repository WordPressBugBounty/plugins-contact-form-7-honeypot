<?php
/**
 * Free-side payment gateway dashboard teasers (Stripe / PayPal / Square).
 *
 * Registers Pro-gated cards + promo settings screens when CF7 Apps Pro is not
 * installed. Real payment gateways are provided by Pro only.
 *
 * @package CF7Apps
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'CF7Apps_Payment_Gateway_Teaser_App' ) ) :
	/**
	 * Shared base for free payment gateway promo apps.
	 *
	 * @since 3.9.1
	 */
	abstract class CF7Apps_Payment_Gateway_Teaser_App extends CF7Apps_App {

		/**
		 * Short gateway name used in copy (Stripe, PayPal, Square).
		 *
		 * @var string
		 */
		protected $gateway_label = '';

		/**
		 * Promo screen headline.
		 *
		 * @var string
		 */
		protected $promo_heading = '';

		/**
		 * Promo screen supporting sentence.
		 *
		 * @var string
		 */
		protected $promo_intro = '';

		/**
		 * Promo feature bullets.
		 *
		 * @var string[]
		 */
		protected $promo_features = array();

		/**
		 * Relative asset paths for settings preview screenshots.
		 *
		 * @var string[]
		 */
		protected $promo_preview_images = array();

		/**
		 * Shared teaser metadata.
		 *
		 * @since 3.9.1
		 */
		protected function setup_teaser_defaults() {
			$this->priority             = 40;
			$this->has_admin_settings   = true;
			$this->has_internal_settings = false;
			$this->is_pro               = true;
			$this->by_default_enabled   = false;
			$this->parent_menu          = 'payment';
			$this->parent_menu_order    = 40;
			$this->setting_tabs         = array();
		}

		/**
		 * Absolute URLs for promo preview screenshots.
		 *
		 * Each item has a cropped `thumb` for the teaser cards and a full
		 * uncropped `full` image for the lightbox.
		 *
		 * @since 3.9.1
		 * @return array<int, array{thumb:string,full:string}>
		 */
		protected function get_promo_preview_urls() {
			$base = defined( 'CF7APPS_PLUGIN_DIR_URL' ) ? CF7APPS_PLUGIN_DIR_URL : '';
			$urls = array();

			foreach ( $this->promo_preview_images as $relative_path ) {
				if ( ! is_string( $relative_path ) || '' === $relative_path ) {
					continue;
				}

				$relative_path = ltrim( $relative_path, '/' );
				$thumb_url     = trailingslashit( $base ) . $relative_path;
				$full_relative = preg_replace(
					'#^(assets/images/dashboard/payment-promo/)#',
					'$1full/',
					$relative_path
				);
				$full_url = trailingslashit( $base ) . ltrim( (string) $full_relative, '/' );

				$urls[] = array(
					'thumb' => $thumb_url,
					'full'  => $full_url,
				);
			}

			return $urls;
		}

		/**
		 * Admin settings schema — free promo template only.
		 *
		 * @since 3.9.1
		 * @return array
		 */
		public function admin_settings() {
			return array(
				'general' => array(
					'fields' => array(
						'template' => 'PaymentGatewayProTeaser',
					),
				),
			);
		}

		/**
		 * Append promo payload for the free settings screen.
		 *
		 * @since 3.9.1
		 * @return array
		 */
		public function get_settings() {
			$settings = parent::get_settings();

			$settings['is_pro_teaser']  = true;
			$settings['has_pro']       = function_exists( 'cf7apps_has_pro' ) && cf7apps_has_pro();
			$settings['upgrade_url']   = 'https://cf7apps.com/pricing/?utm_source=plugin&utm_medium=in-plugin&utm_campaign=upgrade-to-pro&utm_content=' . rawurlencode( $this->id );
			$settings['settings_title'] = sprintf(
				/* translators: %s: payment gateway name (Stripe, PayPal, Square) */
				__( '%s Integration Settings', 'cf7apps' ),
				$this->gateway_label
			);
			$settings['promo'] = array(
				'gateway'  => $this->gateway_label,
				'heading'  => $this->promo_heading,
				'intro'    => $this->promo_intro,
				'features' => $this->promo_features,
				'previews' => $this->get_promo_preview_urls(),
			);

			return $settings;
		}
	}
endif;

if ( ! class_exists( 'CF7Apps_Stripe_Teaser_App' ) ) :
	/**
	 * Stripe Pro teaser for the free plugin.
	 *
	 * @since 3.9.1
	 */
	class CF7Apps_Stripe_Teaser_App extends CF7Apps_Payment_Gateway_Teaser_App {

		/**
		 * Constructor.
		 *
		 * @since 3.9.1
		 */
		public function __construct() {
			$this->setup_teaser_defaults();
			$this->id                = 'stripe';
			$this->priority          = 40;
			$this->title             = __( 'Stripe', 'cf7apps' );
			$this->description       = __( 'Accept payments in Contact Form 7 using Stripe, including one-time and subscription payments.', 'cf7apps' );
			$this->documentation_url = 'https://cf7apps.com/docs/payment-gateways/stripe/';
			$this->gateway_label     = __( 'Stripe', 'cf7apps' );
			$this->promo_heading     = __( 'Accept Stripe Payments in Your Forms', 'cf7apps' );
			$this->promo_intro       = __( "Connect your Stripe account and send customers to Stripe's secure checkout when they submit a form.", 'cf7apps' );
			$this->promo_features    = array(
				__( 'Connect your Stripe account in a few clicks', 'cf7apps' ),
				__( 'Test mode before you go live', 'cf7apps' ),
				__( 'Amount, quantity and product from your form fields', 'cf7apps' ),
				__( 'Promotion codes, automatic taxes and shipping countries', 'cf7apps' ),
			);
			$this->promo_preview_images = array(
				'assets/images/dashboard/payment-promo/stripe-connect.png',
				'assets/images/dashboard/payment-promo/stripe-payment-settings.png',
				'assets/images/dashboard/payment-promo/stripe-redirect-settings.png',
			);
		}
	}
endif;

if ( ! class_exists( 'CF7Apps_PayPal_Teaser_App' ) ) :
	/**
	 * PayPal Pro teaser for the free plugin.
	 *
	 * @since 3.9.1
	 */
	class CF7Apps_PayPal_Teaser_App extends CF7Apps_Payment_Gateway_Teaser_App {

		/**
		 * Constructor.
		 *
		 * @since 3.9.1
		 */
		public function __construct() {
			$this->setup_teaser_defaults();
			$this->id                = 'paypal';
			$this->priority          = 41;
			$this->title             = __( 'PayPal', 'cf7apps' );
			$this->description       = __( 'Accept payments in Contact Form 7 using PayPal, including one-time and subscription payments.', 'cf7apps' );
			$this->documentation_url = 'https://cf7apps.com/docs/payment-gateways/paypal/';
			$this->gateway_label     = __( 'PayPal', 'cf7apps' );
			$this->promo_heading     = __( 'Accept PayPal Payments in Your Forms', 'cf7apps' );
			$this->promo_intro       = __( "Connect your PayPal account and send customers to PayPal's secure checkout when they submit a form.", 'cf7apps' );
			$this->promo_features    = array(
				__( 'Connect your PayPal account in a few clicks', 'cf7apps' ),
				__( 'Live and test modes', 'cf7apps' ),
				__( 'Amount, quantity and product from your form fields', 'cf7apps' ),
				__( 'Your own success and failure pages after payment', 'cf7apps' ),
			);
			$this->promo_preview_images = array(
				'assets/images/dashboard/payment-promo/paypal-connect.png',
				'assets/images/dashboard/payment-promo/paypal-payment-settings.png',
				'assets/images/dashboard/payment-promo/paypal-redirect-settings.png',
			);
		}
	}
endif;

if ( ! class_exists( 'CF7Apps_Square_Teaser_App' ) ) :
	/**
	 * Square Pro teaser for the free plugin.
	 *
	 * @since 3.9.1
	 */
	class CF7Apps_Square_Teaser_App extends CF7Apps_Payment_Gateway_Teaser_App {

		/**
		 * Constructor.
		 *
		 * @since 3.9.1
		 */
		public function __construct() {
			$this->setup_teaser_defaults();
			$this->id                = 'square';
			$this->priority          = 42;
			$this->title             = __( 'Square', 'cf7apps' );
			$this->description       = __( 'Accept payments in Contact Form 7 using Square, including one-time and subscription payments.', 'cf7apps' );
			$this->documentation_url = 'https://cf7apps.com/docs/payment-gateways/square/';
			$this->gateway_label     = __( 'Square', 'cf7apps' );
			$this->promo_heading     = __( 'Accept Square Payments in Your Forms', 'cf7apps' );
			$this->promo_intro       = __( "Connect your Square account and send customers to Square's secure checkout when they submit a form.", 'cf7apps' );
			$this->promo_features    = array(
				__( 'Connect your Square account and pick a location', 'cf7apps' ),
				__( 'Currency synced from your Square account', 'cf7apps' ),
				__( 'Amount, quantity and product from your form fields', 'cf7apps' ),
				__( 'Your own success and failure pages after payment', 'cf7apps' ),
			);
			$this->promo_preview_images = array(
				'assets/images/dashboard/payment-promo/square-connect.png',
				'assets/images/dashboard/payment-promo/square-payment-settings.png',
				'assets/images/dashboard/payment-promo/square-redirect-settings.png',
			);
		}
	}
endif;

/**
 * Register free payment teasers only when Pro is not active.
 *
 * @since 3.9.1
 *
 * @param array $apps Registered app class names.
 * @return array
 */
function cf7apps_register_payment_teaser_apps( $apps ) {
	if ( function_exists( 'cf7apps_has_pro' ) && cf7apps_has_pro() ) {
		return $apps;
	}

	$apps[] = 'CF7Apps_Stripe_Teaser_App';
	$apps[] = 'CF7Apps_PayPal_Teaser_App';
	$apps[] = 'CF7Apps_Square_Teaser_App';

	return $apps;
}
add_filter( 'cf7apps_apps', 'cf7apps_register_payment_teaser_apps' );
