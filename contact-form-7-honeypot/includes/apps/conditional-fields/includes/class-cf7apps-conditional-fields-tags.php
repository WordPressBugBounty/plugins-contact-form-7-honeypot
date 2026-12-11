<?php
/**
 * Conditional Fields CF7 tags, generator, and frontend bootstrap.
 *
 * @package CF7Apps
 * @since   3.9.0
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'CF7Apps_Conditional_Fields_Tags' ) ) :

	/**
	 * Conditional fields tag handler.
	 */
	class CF7Apps_Conditional_Fields_Tags {

		/**
		 * Opening conditional tag pattern.
		 */
		const OPEN_TAG_PATTERN = '/\[conditional\s+([^\]\s]+)\s*\]/i';

		/**
		 * Whether the tag generator is registered.
		 *
		 * @var bool
		 */
		private static $tag_generator_registered = false;

		/**
		 * Frontend form configs queued during render.
		 *
		 * @var array<string, array>
		 */
		private static $frontend_forms = array();

		/**
		 * Whether frontend assets were enqueued.
		 *
		 * @var bool
		 */
		private static $frontend_assets_enqueued = false;

		/**
		 * App instance.
		 *
		 * @var CF7Apps_Conditional_Fields
		 */
		private $app;

		/**
		 * Constructor.
		 *
		 * @param CF7Apps_Conditional_Fields $app App instance.
		 */
		public function __construct( CF7Apps_Conditional_Fields $app ) {
			$this->app = $app;

			require_once plugin_dir_path( __FILE__ ) . 'class-cf7apps-conditional-fields-evaluator.php';

			add_action( 'wpcf7_init', array( $this, 'register_form_tags' ), 5 );
			add_action( 'wpcf7_admin_init', array( $this, 'add_form_tag_generator' ), 10 );
			add_filter( 'wpcf7_contact_form_property_form', array( $this, 'filter_form_property' ), 20, 2 );
			add_action( 'wpcf7_contact_form', array( $this, 'prepare_frontend_form' ), 20, 1 );
			add_action( 'wpcf7_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
			add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ), 30 );
			add_action( 'wp_footer', array( $this, 'finalize_frontend_assets' ), 5 );
			add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_scripts' ), 20 );
			add_action( 'admin_footer', array( $this, 'render_tag_generator_script' ), 20 );
			add_action( 'wpcf7_save_contact_form', array( $this, 'normalize_saved_form_template' ), 1, 3 );
			add_action( 'admin_notices', array( $this, 'render_save_validation_notice' ) );
			add_filter( 'wpcf7_validate', array( $this, 'skip_hidden_field_validation' ), 20, 2 );
			add_filter( 'wpcf7_posted_data', array( $this, 'filter_posted_data' ), 20, 1 );
			add_filter( 'wpcf7_mail_tag_replaced_conditional', array( $this, 'replace_conditional_mail_tag' ), 10, 4 );
		}

		/**
		 * Whether the app is globally enabled.
		 *
		 * @return bool
		 */
		private function is_app_enabled() {
			return cf7apps_is_internal_setting_truthy( $this->app->get_option( 'is_enabled' ) );
		}

		/**
		 * Whether the current request should render conditional markup.
		 *
		 * @return bool
		 */
		private function should_wrap_for_display() {
			if ( ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ( is_admin() && ! wp_doing_ajax() ) ) {
				return false;
			}

			return true;
		}

		/**
		 * Register conditional form tags.
		 */
		public function register_form_tags() {
			if ( ! $this->is_app_enabled() || ! function_exists( 'wpcf7_add_form_tag' ) ) {
				return;
			}

			static $registered = false;
			if ( $registered ) {
				return;
			}

			wpcf7_add_form_tag(
				'conditional',
				array( $this, 'form_tag_handler' ),
				array(
					'name-attr'               => true,
					'display-hidden'          => true,
					'zero-controls-container' => true,
					'not-for-mail'            => true,
				)
			);
			$registered = true;
		}

		/**
		 * Render conditional boundary marker.
		 *
		 * @return string
		 */
		public function form_tag_handler() {
			return '';
		}

		/**
		 * Omit conditional rule markers from mail output.
		 *
		 * @param string|false|null $replaced  Replacement value.
		 * @param mixed             $submitted Submitted value.
		 * @param bool              $html      HTML context.
		 * @param WPCF7_MailTag     $mail_tag  Mail tag instance.
		 * @return string
		 */
		public function replace_conditional_mail_tag( $replaced, $submitted, $html, $mail_tag ) {
			unset( $submitted, $html, $mail_tag );

			return '';
		}

		/**
		 * Register CF7 tag generator.
		 */
		public function add_form_tag_generator() {
			if ( self::$tag_generator_registered || ! $this->is_app_enabled() || ! defined( 'WPCF7_VERSION' ) ) {
				return;
			}

			if ( class_exists( 'WPCF7_TagGenerator' ) ) {
				$tag_generator = WPCF7_TagGenerator::get_instance();
				if ( method_exists( $tag_generator, 'add' ) ) {
					$tag_generator->add(
						'conditional',
						__( 'conditional', 'contact-form-7-honeypot' ),
						array( $this, 'form_tag_generator' ),
						array( 'version' => 2 )
					);
					self::$tag_generator_registered = true;
				}
			}
		}

		/**
		 * Tag generator panel.
		 *
		 * @param WPCF7_ContactForm $contact_form Contact form.
		 * @param array|string      $args         Args.
		 */
		public function form_tag_generator( $contact_form, $args = '' ) {
			$args       = wp_parse_args( $args, array() );
			$id_attr    = isset( $args['content'] ) ? $args['content'] : 'tag-generator-panel-conditional';
			$info_icon  = CF7APPS_PLUGIN_DIR_URL . '/includes/apps/cf7-internal-settings/assets/images/form-editor/info-icon.svg';
			$preview    = '[conditional rule-name] [text company-name] [/conditional]';
			?>
			<header class="description-box cf7apps-cf-tag-generator__header">
				<h3><?php echo esc_html( __( 'Form-tag Generator: Conditional Fields', 'contact-form-7-honeypot' ) ); ?></h3>
				<div class="cf7apps-cf-tag-generator__notice">
					<img
						class="cf7apps-cf-tag-generator__notice-icon"
						src="<?php echo esc_url( $info_icon ); ?>"
						width="16"
						height="16"
						alt=""
						aria-hidden="true"
					/>
					<p class="cf7apps-cf-tag-generator__notice-text">
						<?php
						echo wp_kses(
							sprintf(
								/* translators: %s: bold label "CF Apps Settings" */
								__( 'Enter a Rule Name. Place the fields you want to show or hide between the opening and closing conditional tags. For further settings, click %s or scroll down.', 'contact-form-7-honeypot' ),
								'<strong>' . esc_html__( 'CF Apps Settings', 'contact-form-7-honeypot' ) . '</strong>'
							),
							array(
								'strong' => array(),
							)
						);
						?>
					</p>
				</div>
			</header>

			<div class="control-box cf7apps-cf-tag-generator" id="<?php echo esc_attr( $id_attr ); ?>-controls">
				<div class="cf7apps-cf-tag-generator__row">
					<label class="cf7apps-cf-tag-generator__label" for="<?php echo esc_attr( $id_attr . '-rule' ); ?>">
						<?php echo esc_html( __( 'Rule Name', 'contact-form-7-honeypot' ) ); ?>
					</label>
					<input
						type="text"
						id="<?php echo esc_attr( $id_attr . '-rule' ); ?>"
						class="cf7apps-cf-tag-generator__input cf7apps-cf-tag-rule-name"
						placeholder="<?php echo esc_attr( __( 'e.g. Personal Details', 'contact-form-7-honeypot' ) ); ?>"
						autocomplete="off"
					/>
				</div>
			</div>

			<footer class="insert-box">
				<div class="cf7apps-cf-tag-generator__footer-inner">
					<input
						type="text"
						id="<?php echo esc_attr( $id_attr . '-tag-input' ); ?>"
						class="code cf7apps-cf-tag-preview cf7apps-cf-tag-generator__preview"
						data-tag-part="tag"
						readonly="readonly"
						onfocus="this.select()"
						value="<?php echo esc_attr( $preview ); ?>"
					/>
					<input
						type="button"
						class="button insert-tag cf7apps-cf-insert cf7apps-cf-tag-generator__insert"
						data-taggen="insert-tag"
						value="<?php echo esc_attr( __( 'Insert Tag', 'contact-form-7-honeypot' ) ); ?>"
					/>
				</div>
			</footer>
			<?php
		}

		/**
		 * Enqueue admin assets for the tag generator popup.
		 *
		 * @param string $hook Current admin page hook.
		 */
		public function enqueue_admin_scripts( $hook = '' ) {
			if ( ! $this->is_app_enabled() || ! $this->is_cf7_admin_page( $hook ) ) {
				return;
			}

			$style_path = plugin_dir_path( dirname( __FILE__ ) ) . 'assets/css/conditional-tag-generator.css';
			if ( file_exists( $style_path ) ) {
				wp_enqueue_style(
					'cf7apps-conditional-tag-generator',
					plugin_dir_url( dirname( __FILE__ ) ) . 'assets/css/conditional-tag-generator.css',
					array( 'contact-form-7-admin' ),
					filemtime( $style_path )
				);
			}

			$script_path = plugin_dir_path( dirname( __FILE__ ) ) . 'assets/js/conditional-tag-generator.js';
			if ( file_exists( $script_path ) ) {
				wp_enqueue_script(
					'cf7apps-conditional-tag-generator',
					plugin_dir_url( dirname( __FILE__ ) ) . 'assets/js/conditional-tag-generator.js',
					array( 'wpcf7-admin' ),
					filemtime( $script_path ),
					true
				);
			}
		}

		/**
		 * Fallback loader for the tag generator script.
		 */
		public function render_tag_generator_script() {
			if ( ! $this->is_app_enabled() || ! $this->is_cf7_admin_page() ) {
				return;
			}

			if ( wp_script_is( 'cf7apps-conditional-tag-generator', 'done' ) ) {
				return;
			}

			$script_path = plugin_dir_path( dirname( __FILE__ ) ) . 'assets/js/conditional-tag-generator.js';
			if ( ! file_exists( $script_path ) ) {
				return;
			}

			if ( ! wp_script_is( 'cf7apps-conditional-tag-generator', 'enqueued' ) ) {
				wp_enqueue_script(
					'cf7apps-conditional-tag-generator',
					plugin_dir_url( dirname( __FILE__ ) ) . 'assets/js/conditional-tag-generator.js',
					array( 'wpcf7-admin' ),
					filemtime( $script_path ),
					true
				);
			}

			wp_print_scripts( 'cf7apps-conditional-tag-generator' );
		}

		/**
		 * Whether current screen is CF7 admin.
		 *
		 * @param string $hook Hook suffix.
		 * @return bool
		 */
		private function is_cf7_admin_page( $hook = '' ) {
			if ( function_exists( 'get_current_screen' ) ) {
				$screen = get_current_screen();
				if ( $screen && false !== strpos( (string) $screen->id, 'wpcf7' ) ) {
					return true;
				}
			}

			return false !== strpos( (string) $hook, 'wpcf7' );
		}

		/**
		 * Get stored form template.
		 *
		 * @param int $form_id Form ID.
		 * @return string
		 */
		public static function get_stored_form_template( $form_id ) {
			$form_id = absint( $form_id );

			if ( $form_id <= 0 ) {
				return '';
			}

			// Read raw post meta to avoid wpcf7_contact_form_property_form filters
			// (filter_form_property -> should_process_form -> get_stored_form_template).
			return self::normalize_form_template( (string) get_post_meta( $form_id, '_form', true ) );
		}

		/**
		 * Normalize stored template (unwrap frontend wrappers).
		 *
		 * @param string $form_template Form template.
		 * @return string
		 */
		public static function normalize_form_template( $form_template ) {
			if ( ! is_string( $form_template ) || '' === $form_template ) {
				return '';
			}

			if ( false !== strpos( $form_template, 'cf7apps-cf-group' ) ) {
				$form_template = self::unwrap_conditional_groups( $form_template );
			}

			return $form_template;
		}

		/**
		 * Parse conditional blocks from template.
		 *
		 * @param string $form_template Form template.
		 * @return array<int, array{name:string,content:string}>
		 */
		public static function parse_conditional_blocks( $form_template ) {
			$blocks = array();

			if ( ! is_string( $form_template ) || '' === $form_template ) {
				return $blocks;
			}

			$form_template = self::normalize_form_template( $form_template );
			$pattern       = '/\[conditional\s+([^\]\s]+)\s*\](.*?)\[\/conditional\]/is';

			if ( preg_match_all( $pattern, $form_template, $matches, PREG_SET_ORDER ) ) {
				foreach ( $matches as $match ) {
					$blocks[] = array(
						'name'    => sanitize_title( (string) $match[1] ),
						'content' => (string) $match[2],
					);
				}
			}

			return $blocks;
		}

		/**
		 * Rename rule references in form template.
		 *
		 * @param string               $form_template Form template.
		 * @param array<string,string>   $renames       Old => new names.
		 * @return string
		 */
		public static function rename_rules_in_template( $form_template, $renames ) {
			if ( ! is_string( $form_template ) || empty( $renames ) ) {
				return (string) $form_template;
			}

			foreach ( $renames as $old_name => $new_name ) {
				$old_name = sanitize_title( (string) $old_name );
				$new_name = sanitize_title( (string) $new_name );

				if ( '' === $old_name || '' === $new_name || $old_name === $new_name ) {
					continue;
				}

				$form_template = preg_replace(
					'/\[conditional\s+' . preg_quote( $old_name, '/' ) . '\s*\]/i',
					'[conditional ' . $new_name . ']',
					$form_template
				);
			}

			return $form_template;
		}

		/**
		 * Convert frontend wrappers back into conditional shortcode tags.
		 *
		 * @param string $form_template Form template.
		 * @return string
		 */
		public static function unwrap_conditional_groups( $form_template ) {
			if ( ! is_string( $form_template ) || false === strpos( $form_template, 'cf7apps-cf-group' ) ) {
				return $form_template;
			}

			return (string) preg_replace_callback(
				'/<div[^>]*class="[^"]*cf7apps-cf-group[^"]*"[^>]*data-cf7apps-rule="([^"]*)"[^>]*>(.*?)<\/div>/is',
				static function ( $matches ) {
					$name    = sanitize_title( (string) $matches[1] );
					$content = (string) $matches[2];

					return '[conditional ' . $name . ']' . $content . '[/conditional]';
				},
				$form_template
			);
		}

		/**
		 * Wrap conditional blocks for frontend display.
		 *
		 * @param string $form_template Form template.
		 * @return string
		 */
		public static function wrap_conditional_groups( $form_template ) {
			if ( ! is_string( $form_template ) || ! preg_match( self::OPEN_TAG_PATTERN, $form_template ) ) {
				return $form_template;
			}

			return (string) preg_replace_callback(
				'/\[conditional\s+([^\]\s]+)\s*\](.*?)\[\/conditional\]/is',
				static function ( $matches ) {
					$name    = sanitize_title( (string) $matches[1] );
					$content = (string) $matches[2];

					return sprintf(
						'<div class="cf7apps-cf-group" data-cf7apps-rule="%1$s" hidden>%2$s</div>',
						esc_attr( $name ),
						$content
					);
				},
				$form_template
			);
		}

		/**
		 * Filter form property for frontend rendering.
		 *
		 * @param string            $form_template Form template.
		 * @param WPCF7_ContactForm $contact_form  Contact form.
		 * @return string
		 */
		public function filter_form_property( $form_template, $contact_form ) {
			if ( ! $contact_form instanceof WPCF7_ContactForm || ! is_string( $form_template ) ) {
				return $form_template;
			}

			$form_template = self::normalize_form_template( $form_template );

			if ( ! $this->should_wrap_for_display() ) {
				return $form_template;
			}

			if ( ! $this->app->should_process_form( $contact_form->id(), $form_template ) ) {
				return $form_template;
			}

			return self::wrap_conditional_groups( $form_template );
		}

		/**
		 * Prepare frontend form assets.
		 *
		 * @param WPCF7_ContactForm $contact_form Contact form.
		 */
		public function prepare_frontend_form( $contact_form ) {
			if ( ! $contact_form instanceof WPCF7_ContactForm || ! $this->should_wrap_for_display() ) {
				return;
			}

			if ( ! $this->app->should_process_form( $contact_form->id() ) ) {
				return;
			}

			$this->register_frontend_form( $contact_form->id() );
		}

		/**
		 * Queue frontend config.
		 *
		 * @param int $form_id Form ID.
		 */
		private function register_frontend_form( $form_id ) {
			$form_id = absint( $form_id );
			if ( $form_id <= 0 ) {
				return;
			}

			$config = $this->build_frontend_form_config( $form_id );
			if ( empty( $config['rules'] ) ) {
				return;
			}

			self::$frontend_forms[ (string) $form_id ] = $config;
			$this->enqueue_frontend_assets();
		}

		/**
		 * Build frontend config.
		 *
		 * @param int $form_id Form ID.
		 * @return array
		 */
		private function build_frontend_form_config( $form_id ) {
			$settings = $this->app->get_form_settings( $form_id );

			return array(
				'rules'    => isset( $settings['rules'] ) && is_array( $settings['rules'] ) ? $settings['rules'] : array(),
				'settings' => array(
					'is_enabled' => ! empty( $settings['is_enabled'] ),
				),
			);
		}

		/**
		 * Never persist frontend wrapper markup.
		 *
		 * @param WPCF7_ContactForm $contact_form Contact form.
		 * @param array             $data         Save payload.
		 * @param string            $context      Save context.
		 */
		public function normalize_saved_form_template( $contact_form, $data, $context ) {
			if ( 'save' !== $context || ! $contact_form instanceof WPCF7_ContactForm ) {
				return;
			}

			$form_template = isset( $data['form'] )
				? (string) $data['form']
				: self::get_stored_form_template( $contact_form->id() );
			$normalized    = self::normalize_form_template( $form_template );

			if ( $normalized === $form_template ) {
				return;
			}

			$properties         = $contact_form->get_properties();
			$properties['form'] = $normalized;
			$contact_form->set_properties( $properties );
		}

		/**
		 * Show save validation notice.
		 */
		public function render_save_validation_notice() {
			if ( ! current_user_can( 'wpcf7_edit_contact_form' ) ) {
				return;
			}

			$message = get_transient( 'cf7apps_cf_save_error_' . get_current_user_id() );
			if ( ! $message ) {
				return;
			}

			delete_transient( 'cf7apps_cf_save_error_' . get_current_user_id() );

			printf(
				'<div class="notice notice-error is-dismissible"><p>%s</p></div>',
				esc_html( $message )
			);
		}

		/**
		 * Enqueue frontend assets.
		 */
		public function enqueue_scripts() {
			if ( is_admin() || ! $this->is_app_enabled() || ! class_exists( 'WPCF7_ContactForm' ) ) {
				return;
			}

			$forms_to_boot = $this->discover_forms_in_request();
			foreach ( $forms_to_boot as $form_id ) {
				$this->register_frontend_form( $form_id );
			}
		}

		/**
		 * Discover forms in current request.
		 *
		 * @return int[]
		 */
		private function discover_forms_in_request() {
			$form_ids = array();

			if ( is_singular() ) {
				$post = get_post();
				if ( $post instanceof WP_Post ) {
					$form_ids = array_merge( $form_ids, $this->get_form_ids_from_content( $post->post_content ) );
				}
			}

			$form_ids = array_merge( $form_ids, array_keys( self::$frontend_forms ) );

			$form_ids = array_values(
				array_unique(
					array_filter(
						array_map( 'absint', $form_ids )
					)
				)
			);

			$enabled_forms = array();

			foreach ( $form_ids as $form_id ) {
				if ( $this->app->should_process_form( $form_id ) ) {
					$enabled_forms[] = $form_id;
				}
			}

			return $enabled_forms;
		}

		/**
		 * Resolve a CF7 form post ID from a shortcode id/hash/title reference.
		 *
		 * @param string $reference Shortcode id, hash, or numeric ID.
		 * @param string $title     Optional form title fallback.
		 * @return int
		 */
		public static function resolve_form_id( $reference = '', $title = '' ) {
			$reference = trim( (string) $reference );
			$title     = trim( (string) $title );

			if ( '' !== $reference && function_exists( 'wpcf7_get_contact_form_by_hash' ) ) {
				$contact_form = wpcf7_get_contact_form_by_hash( $reference );
				if ( $contact_form instanceof WPCF7_ContactForm ) {
					return (int) $contact_form->id();
				}
			}

			if ( '' !== $reference && class_exists( 'WPCF7_ContactForm' ) ) {
				$contact_form = wpcf7_contact_form( absint( $reference ) );
				if ( $contact_form instanceof WPCF7_ContactForm ) {
					return (int) $contact_form->id();
				}
			}

			if ( '' !== $title && function_exists( 'wpcf7_get_contact_form_by_title' ) ) {
				$contact_form = wpcf7_get_contact_form_by_title( $title );
				if ( $contact_form instanceof WPCF7_ContactForm ) {
					return (int) $contact_form->id();
				}
			}

			return 0;
		}

		/**
		 * Collect CF7 form IDs referenced in post content.
		 *
		 * @param string $content Post content.
		 * @return int[]
		 */
		private function get_form_ids_from_content( $content ) {
			$form_ids = array();

			if ( ! is_string( $content ) || '' === $content ) {
				return $form_ids;
			}

			$pattern = get_shortcode_regex( array( 'contact-form-7' ) );
			if ( preg_match_all( '/' . $pattern . '/', $content, $matches, PREG_SET_ORDER ) ) {
				foreach ( $matches as $match ) {
					$atts = array(
						'id'    => '',
						'title' => '',
					);

					if ( ! empty( $match[3] ) ) {
						$atts = shortcode_atts(
							$atts,
							shortcode_parse_atts( $match[3] ),
							'contact-form-7'
						);
					}

					$form_id = self::resolve_form_id( $atts['id'], $atts['title'] );
					if ( $form_id > 0 ) {
						$form_ids[] = $form_id;
					}
				}
			}

			if ( function_exists( 'parse_blocks' ) ) {
				$this->collect_form_ids_from_blocks( parse_blocks( $content ), $form_ids );
			}

			return array_values( array_unique( array_filter( array_map( 'absint', $form_ids ) ) ) );
		}

		/**
		 * Collect form IDs from Gutenberg blocks.
		 *
		 * @param array $blocks   Parsed blocks.
		 * @param int[] $form_ids Collected form IDs.
		 */
		private function collect_form_ids_from_blocks( $blocks, &$form_ids ) {
			foreach ( (array) $blocks as $block ) {
				if ( empty( $block['blockName'] ) ) {
					continue;
				}

				if ( 'contact-form-7/contact-form-selector' === $block['blockName'] ) {
					$attrs   = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
					$form_id = self::resolve_form_id(
						isset( $attrs['id'] ) ? (string) $attrs['id'] : '',
						isset( $attrs['title'] ) ? (string) $attrs['title'] : ''
					);

					if ( $form_id > 0 ) {
						$form_ids[] = $form_id;
					}
				}

				if ( ! empty( $block['innerBlocks'] ) ) {
					$this->collect_form_ids_from_blocks( $block['innerBlocks'], $form_ids );
				}
			}
		}

		/**
		 * Enqueue frontend JS/CSS once.
		 */
		private function enqueue_frontend_assets() {
			if ( self::$frontend_assets_enqueued ) {
				return;
			}

			$style_path = plugin_dir_path( dirname( __FILE__ ) ) . 'assets/css/conditional-fields.css';
			if ( file_exists( $style_path ) ) {
				wp_enqueue_style(
					'cf7apps-conditional-fields',
					plugin_dir_url( dirname( __FILE__ ) ) . 'assets/css/conditional-fields.css',
					array(),
					filemtime( $style_path )
				);
			}

			$script_path = plugin_dir_path( dirname( __FILE__ ) ) . 'assets/js/conditional-fields.js';
			if ( file_exists( $script_path ) ) {
				wp_enqueue_script(
					'cf7apps-conditional-fields',
					plugin_dir_url( dirname( __FILE__ ) ) . 'assets/js/conditional-fields.js',
					array(),
					filemtime( $script_path ),
					true
				);
			}

			self::$frontend_assets_enqueued = true;
		}

		/**
		 * Print localized frontend config.
		 */
		public function finalize_frontend_assets() {
			if ( empty( self::$frontend_forms ) ) {
				return;
			}

			$data = array(
				'forms' => self::$frontend_forms,
				'i18n'  => array(
					'noScript' => __( 'Conditional fields require JavaScript to show and hide fields dynamically.', 'contact-form-7-honeypot' ),
				),
			);

			wp_add_inline_script(
				'cf7apps-conditional-fields',
				'window.cf7appsConditionalFields = ' . wp_json_encode( $data ) . ';',
				'before'
			);

			wp_print_scripts( 'cf7apps-conditional-fields' );
		}

		/**
		 * Skip validation for hidden conditional fields.
		 *
		 * @param WPCF7_Validation $result Validation result.
		 * @param array            $tags     Form tags.
		 * @return WPCF7_Validation
		 */
		public function skip_hidden_field_validation( $result, $tags ) {
			if ( ! class_exists( 'WPCF7_Submission' ) ) {
				return $result;
			}

			$submission = WPCF7_Submission::get_instance();
			if ( ! $submission ) {
				return $result;
			}

			$contact_form = $submission->get_contact_form();
			if ( ! $contact_form instanceof WPCF7_ContactForm ) {
				return $result;
			}

			$form_id = (int) $contact_form->id();
			if ( ! $this->app->should_process_form( $form_id ) ) {
				return $result;
			}

			$hidden_fields = $this->get_hidden_field_names( $form_id, $submission->get_posted_data() );
			if ( empty( $hidden_fields ) ) {
				return $result;
			}

			foreach ( $hidden_fields as $field_name ) {
				if ( isset( $result->invalid_fields[ $field_name ] ) ) {
					unset( $result->invalid_fields[ $field_name ] );
				}
			}

			return $result;
		}

		/**
		 * Remove hidden conditional field values from posted data.
		 *
		 * @param array $posted_data Posted data.
		 * @return array
		 */
		public function filter_posted_data( $posted_data ) {
			if ( ! is_array( $posted_data ) || ! class_exists( 'WPCF7_Submission' ) ) {
				return $posted_data;
			}

			$submission = WPCF7_Submission::get_instance();
			if ( ! $submission ) {
				return $posted_data;
			}

			$contact_form = $submission->get_contact_form();
			if ( ! $contact_form instanceof WPCF7_ContactForm ) {
				return $posted_data;
			}

			$form_id = (int) $contact_form->id();
			if ( ! $this->app->should_process_form( $form_id ) ) {
				return $posted_data;
			}

			$hidden_fields = $this->get_hidden_field_names( $form_id, $posted_data );
			foreach ( $hidden_fields as $field_name ) {
				unset( $posted_data[ $field_name ] );
			}

			$conditional_tags = $contact_form->scan_form_tags(
				array(
					'type' => 'conditional',
				)
			);

			foreach ( $conditional_tags as $tag ) {
				if ( ! empty( $tag->name ) ) {
					unset( $posted_data[ $tag->name ] );
				}
			}

			$blocks = self::parse_conditional_blocks( self::get_stored_form_template( $form_id ) );
			foreach ( $blocks as $block ) {
				$rule_name = isset( $block['name'] ) ? (string) $block['name'] : '';
				if ( '' !== $rule_name ) {
					unset( $posted_data[ $rule_name ] );
				}
			}

			return $posted_data;
		}

		/**
		 * Get field names inside hidden conditional groups.
		 *
		 * @param int   $form_id     Form ID.
		 * @param array $posted_data Posted values.
		 * @return string[]
		 */
		private function get_hidden_field_names( $form_id, $posted_data ) {
			$hidden_fields = array();
			$settings      = $this->app->get_form_settings( $form_id );
			$rules         = isset( $settings['rules'] ) && is_array( $settings['rules'] ) ? $settings['rules'] : array();
			$template      = self::get_stored_form_template( $form_id );
			$blocks        = self::parse_conditional_blocks( $template );

			if ( empty( $rules ) || empty( $blocks ) ) {
				return $hidden_fields;
			}

			$rules_by_name = array();
			foreach ( $rules as $rule ) {
				if ( ! empty( $rule['name'] ) ) {
					$rules_by_name[ $rule['name'] ] = $rule;
				}
			}

			foreach ( $blocks as $block ) {
				$name = isset( $block['name'] ) ? (string) $block['name'] : '';
				if ( '' === $name || empty( $rules_by_name[ $name ] ) ) {
					continue;
				}

				$visible = CF7Apps_Conditional_Fields_Evaluator::is_group_visible( $rules_by_name[ $name ], $posted_data );
				if ( $visible ) {
					continue;
				}

				$field_names = $this->extract_field_names_from_content( $block['content'] );
				$hidden_fields = array_merge( $hidden_fields, $field_names );
			}

			return array_values( array_unique( $hidden_fields ) );
		}

		/**
		 * Extract CF7 field names from template content.
		 *
		 * @param string $content Template chunk.
		 * @return string[]
		 */
		private function extract_field_names_from_content( $content ) {
			$names = array();

			if ( ! is_string( $content ) || '' === $content ) {
				return $names;
			}

			if ( preg_match_all( '/\[[^\]]*?\s+([a-zA-Z0-9_:-]+)/', $content, $matches ) ) {
				foreach ( $matches[1] as $name ) {
					$name = sanitize_key( (string) $name );
					if ( '' !== $name && ! in_array( $name, array( 'conditional', 'multistep', 'submit' ), true ) ) {
						$names[] = $name;
					}
				}
			}

			return array_values( array_unique( $names ) );
		}
	}

endif;
