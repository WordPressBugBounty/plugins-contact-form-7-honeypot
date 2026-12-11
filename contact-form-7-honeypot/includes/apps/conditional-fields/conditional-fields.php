<?php
/**
 * Conditional Fields app.
 *
 * @package CF7Apps
 * @since   3.9.0
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'CF7Apps_Conditional_Fields' ) && class_exists( 'CF7Apps_App' ) ) :

	/**
	 * Conditional Fields app.
	 */
	class CF7Apps_Conditional_Fields extends CF7Apps_App {

		/**
		 * Constructor.
		 */
		public function __construct() {
			$this->id                    = 'conditional-fields';
			$this->priority              = 6;
			$this->title                 = __( 'Conditional Fields', 'contact-form-7-honeypot' );
			$this->description           = __( 'Show or hide form fields based on user input to create dynamic forms that display only relevant fields.', 'contact-form-7-honeypot' );
			$this->icon                  = CF7APPS_PLUGIN_DIR_URL . '/assets/images/dashboard/conditional-fields.png';
			$this->has_admin_settings    = true;
			$this->has_internal_settings = true;
			$this->is_pro                = false;
			$this->by_default_enabled    = false;
			$this->documentation_url     = 'https://cf7apps.com/docs/general/conditional-fields/';
			$this->parent_menu           = 'general';

			add_filter( 'cf7apps_before_save_internal_app_settings', array( $this, 'filter_internal_settings_before_save' ), 10, 3 );
			add_action( 'init', array( $this, 'boot_tags' ), 3 );
		}

		/**
		 * Boot tag handler once.
		 */
		public function boot_tags() {
			if ( ! cf7apps_is_internal_setting_truthy( $this->get_option( 'is_enabled' ) ) ) {
				return;
			}

			if ( ! class_exists( 'CF7Apps_Conditional_Fields_Tags', false ) ) {
				require_once plugin_dir_path( __FILE__ ) . 'includes/class-cf7apps-conditional-fields-tags.php';
				new CF7Apps_Conditional_Fields_Tags( $this );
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
						'is_enabled'    => array(
							'title'   => __( 'Enable Conditional Fields', 'contact-form-7-honeypot' ),
							'type'    => 'checkbox',
							'default' => false,
							'help'    => __( 'Enable conditional fields to show or hide form fields based on user input.', 'contact-form-7-honeypot' ),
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
						'template' => 'ConditionalFieldsAdmin',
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
				'is_enabled' => false,
				'rules'      => array(),
			);
		}

		/**
		 * Get merged per-form settings.
		 *
		 * @param int $form_id Form ID.
		 * @return array
		 */
		public function get_form_settings( $form_id ) {
			$form_id  = absint( $form_id );
			$defaults = $this->get_default_form_settings();
			$saved    = $this->get_individual_option( $form_id );

			if ( ! is_array( $saved ) ) {
				$saved = array();
			}

			$sanitized = $this->sanitize_form_settings( wp_parse_args( $saved, $defaults ), $form_id, false );

			return is_wp_error( $sanitized ) ? $defaults : $sanitized;
		}

		/**
		 * Attach saved form settings for the React template.
		 *
		 * @param int $form_id Form ID.
		 * @return array
		 */
		public function get_internal_settings( $form_id ) {
			require_once plugin_dir_path( __FILE__ ) . 'includes/class-cf7apps-conditional-fields-evaluator.php';

			$settings = parent::get_internal_settings( $form_id );
			$form_id  = absint( $form_id );

			$settings['conditional_fields_settings'] = $this->get_form_settings( $form_id );
			$settings['form_fields']                 = $this->get_form_fields( $form_id );
			$settings['rule_tag_usage']              = $this->get_rule_tag_usage( $form_id );
			$settings['operators']                   = $this->get_operator_labels();

			return $settings;
		}

		/**
		 * Operator labels for admin UI.
		 *
		 * @return array<string, string>
		 */
		public function get_operator_labels() {
			return array(
				'equals'       => __( 'Is equal to', 'contact-form-7-honeypot' ),
				'not_equals'   => __( 'Is not equal to', 'contact-form-7-honeypot' ),
				'contains'     => __( 'Contains', 'contact-form-7-honeypot' ),
				'not_contains' => __( 'Does not contain', 'contact-form-7-honeypot' ),
				'is_empty'     => __( 'Is empty', 'contact-form-7-honeypot' ),
				'is_not_empty' => __( 'Is not empty', 'contact-form-7-honeypot' ),
			);
		}

		/**
		 * Get form fields for condition builder.
		 *
		 * @param int $form_id Form ID.
		 * @return array<int, array<string, mixed>>
		 */
		public function get_form_fields( $form_id ) {
			require_once plugin_dir_path( __FILE__ ) . 'includes/class-cf7apps-conditional-fields-evaluator.php';

			$form_id = absint( $form_id );
			if ( $form_id <= 0 || ! class_exists( 'WPCF7_FormTagsManager' ) ) {
				return array();
			}

			if ( ! class_exists( 'CF7Apps_Conditional_Fields_Tags', false ) ) {
				require_once plugin_dir_path( __FILE__ ) . 'includes/class-cf7apps-conditional-fields-tags.php';
			}

			$template = CF7Apps_Conditional_Fields_Tags::get_stored_form_template( $form_id );
			if ( '' === $template ) {
				return array();
			}

			$fields = array();
			$tags   = WPCF7_FormTagsManager::get_instance()->scan( $template );

			foreach ( $tags as $tag ) {
				if ( empty( $tag->name ) || in_array( $tag->basetype, array( 'submit', 'multistep', 'conditional' ), true ) ) {
					continue;
				}

				$field = array(
					'name'  => (string) $tag->name,
					'type'  => CF7Apps_Conditional_Fields_Evaluator::normalize_field_type( $tag->basetype ),
					'label' => $this->get_field_label( $tag ),
				);

				$options = $this->get_field_options( $tag );
				if ( ! empty( $options ) ) {
					$field['options'] = $options;
				}

				$fields[] = $field;
			}

			return $fields;
		}

		/**
		 * Resolve a readable field label.
		 *
		 * @param WPCF7_FormTag $tag Form tag.
		 * @return string
		 */
		private function get_field_label( $tag ) {
			if ( ! empty( $tag->labels ) && is_array( $tag->labels ) ) {
				$label = trim( (string) reset( $tag->labels ) );
				if ( '' !== $label ) {
					return $label;
				}
			}

			return (string) $tag->name;
		}

		/**
		 * Get selectable options for a field tag.
		 *
		 * @param WPCF7_FormTag $tag Form tag.
		 * @return array<string, string>
		 */
		private function get_field_options( $tag ) {
			$options = array();

			if ( empty( $tag->values ) || ! is_array( $tag->values ) ) {
				return $options;
			}

			$labels = is_array( $tag->labels ) ? $tag->labels : array();

			foreach ( $tag->values as $index => $value ) {
				$value = (string) $value;
				if ( '' === $value ) {
					continue;
				}

				$label = isset( $labels[ $index ] ) ? (string) $labels[ $index ] : $value;
				$options[ $value ] = $label;
			}

			return $options;
		}

		/**
		 * Count conditional tag usage per rule name.
		 *
		 * @param int $form_id Form ID.
		 * @return array<string, int>
		 */
		public function get_rule_tag_usage( $form_id ) {
			$form_id = absint( $form_id );
			$usage   = array();

			if ( $form_id <= 0 ) {
				return $usage;
			}

			if ( ! class_exists( 'CF7Apps_Conditional_Fields_Tags', false ) ) {
				require_once plugin_dir_path( __FILE__ ) . 'includes/class-cf7apps-conditional-fields-tags.php';
			}

			$template = CF7Apps_Conditional_Fields_Tags::get_stored_form_template( $form_id );
			$blocks   = CF7Apps_Conditional_Fields_Tags::parse_conditional_blocks( $template );

			foreach ( $blocks as $block ) {
				$name = isset( $block['name'] ) ? (string) $block['name'] : '';
				if ( '' === $name ) {
					continue;
				}

				if ( ! isset( $usage[ $name ] ) ) {
					$usage[ $name ] = 0;
				}

				++$usage[ $name ];
			}

			return $usage;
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

			$form_id = absint( $form_id );
			$renames = array();

			if ( ! empty( $app_settings['rule_renames'] ) && is_array( $app_settings['rule_renames'] ) ) {
				$renames = $app_settings['rule_renames'];
			}

			unset( $app_settings['rule_renames'] );

			// Strict validation on save: reject duplicates/invalid rules instead of silently dropping them.
			$sanitized = $this->sanitize_form_settings( $app_settings, $form_id, true );

			if ( is_wp_error( $sanitized ) ) {
				return $sanitized;
			}

			if ( ! empty( $renames ) ) {
				$this->apply_rule_renames( $form_id, $renames );
			}

			return $sanitized;
		}

		/**
		 * Sanitize per-form settings values.
		 *
		 * @param array    $settings Settings.
		 * @param int      $form_id  Form ID.
		 * @param bool     $strict   Whether to return WP_Error on validation failure.
		 * @return array|WP_Error
		 */
		public function sanitize_form_settings( $settings, $form_id = 0, $strict = false ) {
			if ( ! is_array( $settings ) ) {
				return $strict
					? new WP_Error( 'cf7apps_cf_invalid_settings', __( 'Invalid conditional fields settings.', 'contact-form-7-honeypot' ) )
					: $this->get_default_form_settings();
			}

			require_once plugin_dir_path( __FILE__ ) . 'includes/class-cf7apps-conditional-fields-evaluator.php';

			$defaults = $this->get_default_form_settings();
			$settings = wp_parse_args( $settings, $defaults );

			$settings['is_enabled'] = cf7apps_is_internal_setting_truthy( $settings['is_enabled'] ?? false );
			$settings['rules']      = is_array( $settings['rules'] ) ? $settings['rules'] : array();

			$form_fields = $this->get_form_fields( $form_id );
			$field_map   = array();

			foreach ( $form_fields as $field ) {
				$field_map[ $field['name'] ] = $field;
			}

			$sanitized_rules = array();
			$seen_names      = array();

			foreach ( $settings['rules'] as $rule ) {
				if ( ! is_array( $rule ) ) {
					continue;
				}

				$rule_id = ! empty( $rule['id'] ) ? sanitize_key( (string) $rule['id'] ) : 'rule_' . wp_generate_password( 8, false, false );
				$name    = sanitize_title( (string) ( $rule['name'] ?? '' ) );

				if ( '' === $name ) {
					if ( $strict ) {
						return new WP_Error( 'cf7apps_cf_empty_rule_name', __( 'A rule name cannot be empty.', 'contact-form-7-honeypot' ) );
					}
					continue;
				}

				if ( isset( $seen_names[ $name ] ) ) {
					if ( $strict ) {
						return new WP_Error(
							'cf7apps_cf_duplicate_rule_name',
							__( 'Each conditional field rule must have a unique name.', 'contact-form-7-honeypot' )
						);
					}
					continue;
				}

				$seen_names[ $name ] = true;

				$logic  = isset( $rule['logic'] ) && 'any' === $rule['logic'] ? 'any' : 'all';
				$action = isset( $rule['action'] ) && 'hide' === $rule['action'] ? 'hide' : 'show';

				$conditions         = is_array( $rule['conditions'] ) ? $rule['conditions'] : array();
				$sanitized_conditions = array();

				foreach ( $conditions as $condition ) {
					if ( ! is_array( $condition ) ) {
						continue;
					}

					$field_name = sanitize_key( (string) ( $condition['field'] ?? '' ) );
					$operator   = sanitize_key( (string) ( $condition['operator'] ?? '' ) );

					if ( '' === $field_name || ! isset( $field_map[ $field_name ] ) ) {
						if ( $strict ) {
							return new WP_Error( 'cf7apps_cf_invalid_field', __( 'A referenced Contact Form 7 field does not exist.', 'contact-form-7-honeypot' ) );
						}
						continue;
					}

					$allowed_operators = CF7Apps_Conditional_Fields_Evaluator::get_operators_for_field_type( $field_map[ $field_name ]['type'] );
					if ( ! in_array( $operator, $allowed_operators, true ) ) {
						$operator = $allowed_operators[0];
					}

					$value = sanitize_text_field( (string) ( $condition['value'] ?? '' ) );
					if ( CF7Apps_Conditional_Fields_Evaluator::operator_requires_value( $operator ) && '' === $value ) {
						if ( $strict ) {
							return new WP_Error( 'cf7apps_cf_missing_value', __( 'A required condition value must be provided.', 'contact-form-7-honeypot' ) );
						}
						continue;
					}

					$sanitized_conditions[] = array(
						'field'    => $field_name,
						'operator' => $operator,
						'value'    => $value,
					);
				}

				if ( empty( $sanitized_conditions ) ) {
					if ( $strict ) {
						return new WP_Error( 'cf7apps_cf_missing_conditions', __( 'Each rule must contain at least one condition.', 'contact-form-7-honeypot' ) );
					}
					continue;
				}

				$sanitized_rules[] = array(
					'id'         => $rule_id,
					'name'       => $name,
					'logic'      => $logic,
					'action'     => $action,
					'conditions' => $sanitized_conditions,
				);
			}

			return array(
				'is_enabled' => $settings['is_enabled'],
				'rules'      => $sanitized_rules,
			);
		}

		/**
		 * Update conditional tags after rule rename.
		 *
		 * @param int                  $form_id Form ID.
		 * @param array<string,string> $renames Old name => new name.
		 */
		public function apply_rule_renames( $form_id, $renames ) {
			$form_id = absint( $form_id );
			if ( $form_id <= 0 || ! class_exists( 'WPCF7_ContactForm' ) || empty( $renames ) ) {
				return;
			}

			$contact_form = wpcf7_contact_form( $form_id );
			if ( ! $contact_form instanceof WPCF7_ContactForm ) {
				return;
			}

			if ( ! class_exists( 'CF7Apps_Conditional_Fields_Tags', false ) ) {
				require_once plugin_dir_path( __FILE__ ) . 'includes/class-cf7apps-conditional-fields-tags.php';
			}

			$template = CF7Apps_Conditional_Fields_Tags::get_stored_form_template( $form_id );
			$updated  = CF7Apps_Conditional_Fields_Tags::rename_rules_in_template( $template, $renames );

			if ( $updated === $template ) {
				return;
			}

			$properties         = $contact_form->get_properties();
			$properties['form'] = $updated;
			$contact_form->set_properties( $properties );
			$contact_form->save();
		}

		/**
		 * Whether conditional fields should run for a form.
		 *
		 * @param int    $form_id      Form ID.
		 * @param string $form_content Optional form template (avoids re-entering form property filters).
		 * @return bool
		 */
		public function should_process_form( $form_id, $form_content = '' ) {
			if ( ! cf7apps_is_internal_setting_truthy( $this->get_option( 'is_enabled' ) ) ) {
				return false;
			}

			$form_id = absint( $form_id );
			if ( $form_id <= 0 ) {
				return false;
			}

			if ( ! class_exists( 'CF7Apps_Conditional_Fields_Tags', false ) ) {
				require_once plugin_dir_path( __FILE__ ) . 'includes/class-cf7apps-conditional-fields-tags.php';
			}

			if ( '' === $form_content ) {
				$form_content = CF7Apps_Conditional_Fields_Tags::get_stored_form_template( $form_id );
			} else {
				$form_content = CF7Apps_Conditional_Fields_Tags::normalize_form_template( $form_content );
			}

			if ( empty( CF7Apps_Conditional_Fields_Tags::parse_conditional_blocks( $form_content ) ) ) {
				return false;
			}

			$saved = $this->get_individual_option( $form_id );
			if ( ! is_array( $saved ) ) {
				$saved = array();
			}

			return cf7apps_is_internal_setting_truthy( $saved['is_enabled'] ?? false );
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

	add_filter( 'cf7apps_apps', array( CF7Apps_Conditional_Fields::class, 'initialize_module' ) );

endif;
