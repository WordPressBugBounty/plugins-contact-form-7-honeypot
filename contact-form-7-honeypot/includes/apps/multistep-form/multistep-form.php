<?php
/**
 * Multistep Form app.
 *
 * @package CF7Apps
 * @since   3.9.0
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'CF7Apps_Multistep_Form' ) && class_exists( 'CF7Apps_App' ) ) :

	/**
	 * Multistep Form app.
	 */
	class CF7Apps_Multistep_Form extends CF7Apps_App {

		/**
		 * Constructor.
		 */
		public function __construct() {
			$this->id                    = 'multistep-form';
			$this->priority              = 5;
			$this->title                 = __( 'Multi-Step Form', 'contact-form-7-honeypot' );
			$this->description           = __( 'Divide long forms into multiple steps with a progress bar to improve completion rates and user experience.', 'contact-form-7-honeypot' );
			$this->icon                  = CF7APPS_PLUGIN_DIR_URL . '/assets/images/dashboard/multistep-form.svg';
			$this->has_admin_settings    = true;
			$this->has_internal_settings = true;
			$this->is_pro                = false;
			$this->by_default_enabled    = false;
			$this->documentation_url     = 'https://cf7apps.com/docs/general/multistep-form/';
			$this->parent_menu           = 'general';

			add_filter( 'cf7apps_before_save_internal_app_settings', array( $this, 'filter_internal_settings_before_save' ), 10, 3 );
			add_action( 'init', array( $this, 'boot_tags' ), 3 );
		}

		/**
		 * Boot tag handler once.
		 */
		public function boot_tags() {
			if ( ! class_exists( 'CF7Apps_Multistep_Tags', false ) ) {
				require_once plugin_dir_path( __FILE__ ) . 'includes/class-cf7apps-multistep-tags.php';
				new CF7Apps_Multistep_Tags( $this );
			}
		}

		/**
		 * Global admin settings (enable toggle only).
		 *
		 * @return array
		 */
		public function admin_settings() {
			return array(
				'general' => array(
					'fields' => array(
						'notice'        => array(
							'type'  => 'notice',
							'class' => 'info',
							'text'  => __( 'Kindly note that the Multistep form App does not have global settings. This App\'s settings can be found when a form is edited.', 'contact-form-7-honeypot' ),
						),
						'is_enabled'    => array(
							'title'   => __( 'Enable Multi-Step Form', 'contact-form-7-honeypot' ),
							'type'    => 'checkbox',
							'default' => false,
							'help'    => __( 'When enabled, the multistep form-tag and step navigation become available in Contact Form 7. Configure per-form step settings from the CF7 Apps panel while editing a form.', 'contact-form-7-honeypot' ),
						),
						'save_settings' => array(
							'type'  => 'save_button',
							'text'  => __( 'Save Settings', 'contact-form-7-honeypot' ),
							'class' => 'button-primary',
						),
					),
				),
			);
		}

		/**
		 * Per-form internal settings shell (React template).
		 *
		 * @return array
		 */
		public function internal_settings() {
			return array(
				'general' => array(
					'fields' => array(
						'template' => 'MultistepFormAdmin',
					),
				),
			);
		}

		/**
		 * Default per-form settings.
		 *
		 * @return array
		 */
		public function get_default_form_settings() {
			return array(
				'is_enabled'                => false,
				'remove_validation'         => false,
				'back_button_text'          => __( 'Back', 'contact-form-7-honeypot' ),
				'next_button_text'          => __( 'Next', 'contact-form-7-honeypot' ),
				'button_padding_vertical'   => 10,
				'button_padding_horizontal' => 20,
				'progress_bar_template'     => 'numbers',
				'active_step_color'         => '#0D2149',
				'inactive_step_color'       => '#FFFFFF',
				'activated_line_color'      => '#0D2149',
				'unactivated_line_color'    => '#FFFFFF',
			);
		}

		/**
		 * Get merged per-form settings.
		 *
		 * @param int $form_id Form ID.
		 * @return array
		 */
		public function get_form_settings( $form_id ) {
			$form_id = absint( $form_id );
			$defaults = $this->get_default_form_settings();
			$saved    = $this->get_individual_option( $form_id );

			if ( ! is_array( $saved ) ) {
				$saved = array();
			}

			return $this->sanitize_form_settings( wp_parse_args( $saved, $defaults ) );
		}

		/**
		 * Attach saved form settings for the React template.
		 *
		 * @param int $form_id Form ID.
		 * @return array
		 */
		public function get_internal_settings( $form_id ) {
			$settings = parent::get_internal_settings( $form_id );
			$settings['multistep_form_settings'] = $this->get_form_settings( $form_id );

			return $settings;
		}

		/**
		 * Sanitize per-form settings before save.
		 *
		 * @param array      $app_settings Settings payload.
		 * @param string     $id           App ID.
		 * @param int|string $form_id      Form ID.
		 * @return array
		 */
		public function filter_internal_settings_before_save( $app_settings, $id, $form_id ) {
			if ( $this->id !== $id || ! is_array( $app_settings ) ) {
				return $app_settings;
			}

			return $this->sanitize_form_settings( $app_settings );
		}

		/**
		 * Sanitize per-form settings values.
		 *
		 * @param array $settings Settings.
		 * @return array
		 */
		public function sanitize_form_settings( $settings ) {
			if ( ! is_array( $settings ) ) {
				return $this->get_default_form_settings();
			}

			$defaults = $this->get_default_form_settings();
			$settings = wp_parse_args( $settings, $defaults );

			$settings['is_enabled']                = cf7apps_is_internal_setting_truthy( $settings['is_enabled'] ?? false );
			$settings['remove_validation']         = cf7apps_is_internal_setting_truthy( $settings['remove_validation'] ?? false );
			$settings['back_button_text']          = sanitize_text_field( (string) $settings['back_button_text'] );
			$settings['next_button_text']          = sanitize_text_field( (string) $settings['next_button_text'] );
			$settings['button_padding_vertical']   = max( 0, absint( $settings['button_padding_vertical'] ) );
			$settings['button_padding_horizontal'] = max( 0, absint( $settings['button_padding_horizontal'] ) );
			$settings['progress_bar_template']     = in_array( $settings['progress_bar_template'], array( 'titles', 'numbers' ), true )
				? $settings['progress_bar_template']
				: 'numbers';

			foreach ( array( 'active_step_color', 'inactive_step_color', 'activated_line_color', 'unactivated_line_color' ) as $color_key ) {
				$color = sanitize_hex_color( (string) $settings[ $color_key ] );
				$settings[ $color_key ] = $color ? $color : $defaults[ $color_key ];
			}

			return $settings;
		}

		/**
		 * Whether multistep should run for a form.
		 *
		 * @param int    $form_id      Form ID.
		 * @param string $form_content Optional form template.
		 * @return bool
		 */
		public function should_process_form( $form_id, $form_content = '' ) {
			if ( ! cf7apps_is_internal_setting_truthy( $this->get_option( 'is_enabled' ) ) ) {
				return false;
			}

			if ( '' === $form_content && class_exists( 'CF7Apps_Multistep_Tags' ) ) {
				$form_content = CF7Apps_Multistep_Tags::get_stored_form_template( $form_id );
			}

			if ( '' === $form_content ) {
				return false;
			}

			$steps = CF7Apps_Multistep_Tags::parse_steps( $form_content );
			if ( empty( $steps ) ) {
				return false;
			}

			$form_settings = $this->get_form_settings( $form_id );
			if ( empty( $form_settings['is_enabled'] ) ) {
				return false;
			}

			return true === CF7Apps_Multistep_Tags::validate_template( $form_content );
		}

		/**
		 * Register app.
		 *
		 * @param array $apps Apps.
		 * @return array
		 */
		public static function initialize_module( $apps ) {
			$apps[] = __CLASS__;
			return $apps;
		}
	}

	add_filter( 'cf7apps_apps', array( CF7Apps_Multistep_Form::class, 'initialize_module' ) );

endif;
