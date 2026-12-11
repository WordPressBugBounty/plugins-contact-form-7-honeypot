<?php
/**
 * Multistep CF7 tags, generator, validation, and frontend bootstrap.
 *
 * @package CF7Apps
 * @since   3.9.0
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'CF7Apps_Multistep_Tags' ) ) :

	/**
	 * Multistep tag handler.
	 */
	class CF7Apps_Multistep_Tags {

		/**
		 * Canonical multistep tag pattern.
		 */
		const TAG_PATTERN = '/\[multistep\s+(first-step|add-step)\s+"([^"]*)"\s*\]/i';

		/**
		 * Loose multistep tag pattern used for normalization.
		 */
		const TAG_PATTERN_LOOSE = '/\[multistep\s+([^\]"\']+?)\s*(?:"([^"]*)"|\'([^\']*)\'|)\s*\]/iu';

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
		 * @var CF7Apps_Multistep_Form
		 */
		private $app;

		/**
		 * Constructor.
		 *
		 * @param CF7Apps_Multistep_Form $app App instance.
		 */
		public function __construct( CF7Apps_Multistep_Form $app ) {
			$this->app = $app;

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
			add_action( 'wpcf7_save_contact_form', array( $this, 'validate_form_on_save' ), 15, 3 );
			add_action( 'admin_notices', array( $this, 'render_save_validation_notice' ) );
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
		 * Whether the current request should render multistep markup.
		 *
		 * @return bool
		 */
		private function should_wrap_for_display() {
			if ( is_admin() && ! wp_doing_ajax() ) {
				return false;
			}

			return true;
		}

		/**
		 * Register multistep form tag.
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
				'multistep',
				array( $this, 'form_tag_handler' ),
				array(
					'name-attr'      => false,
					'display-hidden' => true,
				)
			);
			$registered = true;
		}

		/**
		 * Render multistep boundary marker.
		 *
		 * @return string
		 */
		public function form_tag_handler() {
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
						'multistep',
						__( 'multistep', 'contact-form-7-honeypot' ),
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
			$args    = wp_parse_args( $args, array() );
			$id_attr = isset( $args['content'] ) ? $args['content'] : 'tag-generator-panel-multistep';
			?>
			<header class="description-box">
				<h3><?php echo esc_html( __( 'Form-tag Generator: Multistep Form', 'contact-form-7-honeypot' ) ); ?></h3>
			</header>

			<div class="control-box cf7apps-msf-tag-generator" id="<?php echo esc_attr( $id_attr ); ?>-controls">
				<div class="cf7apps-msf-tag-generator__row">
					<label class="cf7apps-msf-tag-generator__label" for="<?php echo esc_attr( $id_attr . '-label' ); ?>">
						<?php echo esc_html( __( 'Label Name', 'contact-form-7-honeypot' ) ); ?>
					</label>
					<input
						type="text"
						id="<?php echo esc_attr( $id_attr . '-label' ); ?>"
						class="cf7apps-msf-tag-generator__input cf7apps-msf-tag-label"
						placeholder="<?php echo esc_attr( __( 'e.g. Personal Details', 'contact-form-7-honeypot' ) ); ?>"
					/>
				</div>

				<div class="cf7apps-msf-tag-generator__step-type">
					<p class="cf7apps-msf-tag-generator__step-type-label">
						<?php echo esc_html( __( 'Step Type', 'contact-form-7-honeypot' ) ); ?>
					</p>

					<div class="cf7apps-msf-tag-generator__options" role="radiogroup" aria-label="<?php echo esc_attr( __( 'Step Type', 'contact-form-7-honeypot' ) ); ?>">
						<label class="cf7apps-msf-tag-generator__option">
							<input
								type="radio"
								name="<?php echo esc_attr( $id_attr . '-step-type' ); ?>"
								class="cf7apps-msf-tag-step-type"
								value="first-step"
								checked="checked"
							/>
							<span class="cf7apps-msf-tag-generator__option-body">
								<span class="cf7apps-msf-tag-generator__option-title">
									<?php echo esc_html( __( 'First Step', 'contact-form-7-honeypot' ) ); ?>
								</span>
								<span class="cf7apps-msf-tag-generator__option-desc">
									<?php echo esc_html( __( 'Marks the beginning of the multistep form. Only one First Step is allowed per form.', 'contact-form-7-honeypot' ) ); ?>
								</span>
							</span>
						</label>

						<label class="cf7apps-msf-tag-generator__option">
							<input
								type="radio"
								name="<?php echo esc_attr( $id_attr . '-step-type' ); ?>"
								class="cf7apps-msf-tag-step-type"
								value="add-step"
							/>
							<span class="cf7apps-msf-tag-generator__option-body">
								<span class="cf7apps-msf-tag-generator__option-title">
									<?php echo esc_html( __( 'Add Step', 'contact-form-7-honeypot' ) ); ?>
								</span>
								<span class="cf7apps-msf-tag-generator__option-desc">
									<?php echo esc_html( __( 'Creates an additional step at this position. Insert one for each extra step the final Add Step shows the Submit button.', 'contact-form-7-honeypot' ) ); ?>
								</span>
							</span>
						</label>
					</div>
				</div>
			</div>

			<footer class="insert-box">
				<div class="cf7apps-msf-tag-generator__footer-inner">
					<input
						type="text"
						id="<?php echo esc_attr( $id_attr . '-tag-input' ); ?>"
						class="code cf7apps-msf-tag-preview cf7apps-msf-tag-generator__preview"
						data-tag-part="tag"
						readonly="readonly"
						onfocus="this.select()"
						value='[multistep first-step "Step 1"]'
					/>
					<input
						type="button"
						class="button insert-tag cf7apps-msf-insert cf7apps-msf-tag-generator__insert"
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

			$style_path = plugin_dir_path( dirname( __FILE__ ) ) . 'assets/css/multistep-tag-generator.css';
			if ( ! file_exists( $style_path ) ) {
				return;
			}

			wp_enqueue_style(
				'cf7apps-multistep-tag-generator',
				plugin_dir_url( dirname( __FILE__ ) ) . 'assets/css/multistep-tag-generator.css',
				array( 'contact-form-7-admin' ),
				filemtime( $style_path )
			);

			$script_path = plugin_dir_path( dirname( __FILE__ ) ) . 'assets/js/multistep-tag-generator.js';
			if ( file_exists( $script_path ) ) {
				wp_enqueue_script(
					'cf7apps-multistep-tag-generator',
					plugin_dir_url( dirname( __FILE__ ) ) . 'assets/js/multistep-tag-generator.js',
					array( 'wpcf7-admin' ),
					filemtime( $script_path ),
					true
				);

				/* translators: %d: step number. */
				$step_label_format = __( 'Step %d', 'contact-form-7-honeypot' );

				wp_localize_script(
					'cf7apps-multistep-tag-generator',
					'cf7appsMsfTagGenerator',
					array(
						'stepLabelFormat' => $step_label_format,
					)
				);
			}
		}

		/**
		 * Whether the current request is a CF7 admin screen.
		 *
		 * @param string $hook Admin page hook.
		 * @return bool
		 */
		private function is_cf7_admin_page( $hook = '' ) {
			$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

			if ( $screen && false !== strpos( (string) $screen->id, 'wpcf7' ) ) {
				return true;
			}

			$cf7_hooks = array( 'toplevel_page_wpcf7', 'contact_page_wpcf7', 'contact_page_wpcf7-new' );
			if ( in_array( $hook, $cf7_hooks, true ) ) {
				return true;
			}

			global $pagenow;
			if ( 'admin.php' === $pagenow && isset( $_GET['page'] ) ) {
				$page = sanitize_text_field( wp_unslash( $_GET['page'] ) );
				return false !== strpos( $page, 'wpcf7' );
			}

			return false;
		}

		/**
		 * Fallback loader for the tag generator script.
		 */
		public function render_tag_generator_script() {
			if ( ! $this->is_app_enabled() || ! $this->is_cf7_admin_page() ) {
				return;
			}

			if ( wp_script_is( 'cf7apps-multistep-tag-generator', 'done' ) ) {
				return;
			}

			$script_path = plugin_dir_path( dirname( __FILE__ ) ) . 'assets/js/multistep-tag-generator.js';
			if ( ! file_exists( $script_path ) ) {
				return;
			}

			if ( ! wp_script_is( 'cf7apps-multistep-tag-generator', 'enqueued' ) ) {
				wp_enqueue_script(
					'cf7apps-multistep-tag-generator',
					plugin_dir_url( dirname( __FILE__ ) ) . 'assets/js/multistep-tag-generator.js',
					array( 'wpcf7-admin' ),
					filemtime( $script_path ),
					true
				);
			}

			wp_print_scripts( 'cf7apps-multistep-tag-generator' );
		}

		/**
		 * Get the stored CF7 form template from post meta.
		 *
		 * @param int $form_id Form ID.
		 * @return string
		 */
		public static function get_stored_form_template( $form_id ) {
			$form_id = absint( $form_id );

			if ( $form_id <= 0 ) {
				return '';
			}

			return self::normalize_form_template( (string) get_post_meta( $form_id, '_form', true ) );
		}

		/**
		 * Ensure the editor always works with multistep shortcode tags.
		 *
		 * @param string $form_template Form template.
		 * @return string
		 */
		public static function normalize_form_template( $form_template ) {
			if ( ! is_string( $form_template ) || '' === $form_template ) {
				return '';
			}

			$form_template = self::decode_form_template_entities( $form_template );

			if ( false !== strpos( $form_template, 'cf7apps-msf-step' ) ) {
				$form_template = self::unwrap_form_steps( $form_template );
			}

			$form_template = self::canonicalize_multistep_tags( $form_template );

			return self::fix_duplicate_first_steps( $form_template );
		}

		/**
		 * Decode entities and normalize whitespace inside multistep tags.
		 *
		 * @param string $form_template Form template.
		 * @return string
		 */
		public static function decode_form_template_entities( $form_template ) {
			$form_template = html_entity_decode( $form_template, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			$form_template = str_replace(
				array( "\u{201C}", "\u{201D}", "\u{2018}", "\u{2019}", "\u{00A0}", "\u{200B}" ),
				array( '"', '"', "'", "'", ' ', '' ),
				$form_template
			);

			return $form_template;
		}

		/**
		 * Extract the step label from a loose multistep tag match.
		 *
		 * @param array<int, string> $matches Regex matches.
		 * @return string
		 */
		private static function extract_loose_tag_label( array $matches ) {
			if ( isset( $matches[2] ) && '' !== $matches[2] ) {
				return trim( (string) $matches[2] );
			}

			if ( isset( $matches[3] ) && '' !== $matches[3] ) {
				return trim( (string) $matches[3] );
			}

			return '';
		}

		/**
		 * Whether a step label should be auto-generated.
		 *
		 * @param string $label Step label.
		 * @return bool
		 */
		private static function is_placeholder_step_label( $label ) {
			return '' === $label || 'Step Name' === $label;
		}

		/**
		 * Collect numeric step labels already present in the form template.
		 *
		 * @param string $form_template Form template.
		 * @return array<int, bool>
		 */
		private static function collect_used_step_numbers( $form_template ) {
			$used_numbers = array();

			if ( ! preg_match_all( self::TAG_PATTERN_LOOSE, $form_template, $all_matches, PREG_SET_ORDER ) ) {
				return $used_numbers;
			}

			foreach ( $all_matches as $match ) {
				$label = self::extract_loose_tag_label( $match );

				if ( self::is_placeholder_step_label( $label ) ) {
					continue;
				}

				if ( preg_match( '/^Step\s+(\d+)$/iu', $label, $numbered ) ) {
					$used_numbers[ (int) $numbered[1] ] = true;
				}
			}

			return $used_numbers;
		}

		/**
		 * Allocate the next available "Step N" label number.
		 *
		 * @param array<int, bool> $used_numbers Used step numbers, by reference.
		 * @return int
		 */
		private static function allocate_next_step_number( array &$used_numbers ) {
			$number = 1;

			while ( isset( $used_numbers[ $number ] ) ) {
				++$number;
			}

			$used_numbers[ $number ] = true;

			return $number;
		}

		/**
		 * Normalize multistep tag variants into canonical shortcode syntax.
		 *
		 * @param string $form_template Form template.
		 * @return string
		 */
		public static function canonicalize_multistep_tags( $form_template ) {
			if ( ! preg_match( self::TAG_PATTERN_LOOSE, $form_template ) ) {
				return $form_template;
			}

			$used_step_numbers = self::collect_used_step_numbers( $form_template );

			return (string) preg_replace_callback(
				self::TAG_PATTERN_LOOSE,
				static function ( $matches ) use ( &$used_step_numbers ) {
					$type_token = preg_split( '/\s+/', trim( (string) $matches[1] ) );
					$type       = self::normalize_step_type_token( $type_token[0] ?? '' );
					$label      = self::extract_loose_tag_label( $matches );

					if ( self::is_placeholder_step_label( $label ) ) {
						$number = self::allocate_next_step_number( $used_step_numbers );
						$label  = sprintf(
							/* translators: %d: multistep progress label number */
							__( 'Step %d', 'contact-form-7-honeypot' ),
							$number
						);
					}

					$label = str_replace( '"', '\\"', $label );

					return '[multistep ' . $type . ' "' . $label . '"]';
				},
				$form_template
			);
		}

		/**
		 * Normalize a multistep type token.
		 *
		 * @param string $token Raw type token.
		 * @return string
		 */
		public static function normalize_step_type_token( $token ) {
			$token = strtolower( trim( (string) $token ) );
			$token = str_replace(
				array( '–', '—', '−', '‑', ' ', '_' ),
				'-',
				$token
			);
			$token = preg_replace( '/-+/', '-', $token );

			if ( in_array( $token, array( 'first-step', 'firststep', 'first' ), true ) ) {
				return 'first-step';
			}

			if ( in_array( $token, array( 'add-step', 'addstep', 'step', 'add' ), true ) ) {
				return 'add-step';
			}

			if ( false !== strpos( $token, 'first' ) ) {
				return 'first-step';
			}

			return 'add-step';
		}

		/**
		 * Convert extra first-step tags into add-step tags.
		 *
		 * @param string $form_template Form template.
		 * @return string
		 */
		public static function fix_duplicate_first_steps( $form_template ) {
			if ( ! is_string( $form_template ) || ! preg_match( self::TAG_PATTERN, $form_template ) ) {
				return $form_template;
			}

			$has_first_step = false;

			return (string) preg_replace_callback(
				self::TAG_PATTERN,
				static function ( $matches ) use ( &$has_first_step ) {
					$raw_type = strtolower( $matches[1] );
					$label    = $matches[2];

					if ( 'first-step' !== $raw_type ) {
						return $matches[0];
					}

					if ( ! $has_first_step ) {
						$has_first_step = true;
						return $matches[0];
					}

					return '[multistep add-step "' . $label . '"]';
				},
				$form_template
			);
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
		 * Convert frontend step wrappers back into multistep shortcode tags.
		 *
		 * @param string $form_template Form template.
		 * @return string
		 */
		public static function unwrap_form_steps( $form_template ) {
			if ( ! is_string( $form_template ) || false === strpos( $form_template, 'cf7apps-msf-step' ) ) {
				return $form_template;
			}

			$form_template = preg_replace_callback(
				'/<div\s+class="cf7apps-msf-step"[^>]*data-step-type="([^"]*)"[^>]*data-step-label="([^"]*)"[^>]*>/i',
				static function ( $matches ) {
					$raw_type = strtolower( $matches[1] );
					$type     = ( 'first-step' === $raw_type ) ? 'first-step' : 'add-step';
					$label    = html_entity_decode( $matches[2], ENT_QUOTES, 'UTF-8' );

					return '[multistep ' . $type . ' "' . $label . '"]';
				},
				$form_template
			);

			$form_template = preg_replace_callback(
				'/<div\s+class="cf7apps-msf-step"[^>]*data-step-label="([^"]*)"[^>]*data-step-type="([^"]*)"[^>]*>/i',
				static function ( $matches ) {
					$raw_type = strtolower( $matches[2] );
					$type     = ( 'first-step' === $raw_type ) ? 'first-step' : 'add-step';
					$label    = html_entity_decode( $matches[1], ENT_QUOTES, 'UTF-8' );

					return '[multistep ' . $type . ' "' . $label . '"]';
				},
				$form_template
			);

			$form_template = preg_replace( '/<\/div>\s*(?=\[multistep)/i', '', $form_template );
			$form_template = preg_replace( '/<\/div>\s*(?=\[submit)/i', '', $form_template );
			$form_template = preg_replace( '/<\/div>\s*$/', '', trim( $form_template ) );

			return $form_template;
		}

		/**
		 * Parse multistep tags from a form template.
		 *
		 * @param string $form_template Form template.
		 * @return array<int, array{type:string,label:string,index:int}>
		 */
		public static function parse_steps( $form_template ) {
			$steps = array();

			if ( ! is_string( $form_template ) || '' === $form_template ) {
				return $steps;
			}

			$form_template = self::normalize_form_template( $form_template );

			if ( preg_match_all( self::TAG_PATTERN, $form_template, $matches, PREG_SET_ORDER ) ) {
				foreach ( $matches as $index => $match ) {
					$steps[] = array(
						'type'  => 'first-step' === strtolower( $match[1] ) ? 'first-step' : 'add-step',
						'label' => trim( $match[2] ),
						'index' => $index,
					);
				}
			}

			if ( empty( $steps ) ) {
				$steps = self::parse_steps_from_wrappers( $form_template );
			}

			return $steps;
		}

		/**
		 * Parse step markers from frontend wrapper markup.
		 *
		 * @param string $form_template Form template.
		 * @return array<int, array{type:string,label:string,index:int}>
		 */
		public static function parse_steps_from_wrappers( $form_template ) {
			$steps = array();

			if ( ! is_string( $form_template ) || false === strpos( $form_template, 'cf7apps-msf-step' ) ) {
				return $steps;
			}

			$patterns = array(
				'/<div[^>]*class="[^"]*cf7apps-msf-step[^"]*"[^>]*data-step-type="([^"]*)"[^>]*data-step-label="([^"]*)"[^>]*>/i',
				'/<div[^>]*class="[^"]*cf7apps-msf-step[^"]*"[^>]*data-step-label="([^"]*)"[^>]*data-step-type="([^"]*)"[^>]*>/i',
			);

			foreach ( $patterns as $pattern_index => $pattern ) {
				if ( ! preg_match_all( $pattern, $form_template, $matches, PREG_SET_ORDER ) ) {
					continue;
				}

				foreach ( $matches as $index => $match ) {
					if ( 0 === $pattern_index ) {
						$raw_type = $match[1];
						$label    = $match[2];
					} else {
						$label    = $match[1];
						$raw_type = $match[2];
					}

					$steps[] = array(
						'type'  => self::normalize_step_type_token( $raw_type ),
						'label' => html_entity_decode( trim( $label ), ENT_QUOTES, 'UTF-8' ),
						'index' => $index,
					);
				}

				if ( ! empty( $steps ) ) {
					break;
				}
			}

			return $steps;
		}

		/**
		 * Validate multistep template structure.
		 *
		 * @param string $form_template Form template.
		 * @return true|WP_Error
		 */
		public static function validate_template( $form_template ) {
			$steps = self::parse_steps( $form_template );

			if ( empty( $steps ) ) {
				return true;
			}

			$first_steps = array_filter(
				$steps,
				static function ( $step ) {
					return 'first-step' === $step['type'];
				}
			);

			if ( count( $first_steps ) !== 1 ) {
				return new WP_Error(
					'cf7apps_msf_invalid_first_step',
					__( 'Multistep forms must contain exactly one First Step tag.', 'contact-form-7-honeypot' )
				);
			}

			if ( count( $steps ) < 2 ) {
				return new WP_Error(
					'cf7apps_msf_missing_add_step',
					__( 'Multistep forms must contain at least one Add Step tag.', 'contact-form-7-honeypot' )
				);
			}

			foreach ( $steps as $step ) {
				if ( '' === $step['label'] ) {
					return new WP_Error(
						'cf7apps_msf_empty_step_label',
						__( 'Each multistep tag must include a non-empty step label.', 'contact-form-7-honeypot' )
					);
				}
			}

			if ( 'first-step' !== $steps[0]['type'] ) {
				return new WP_Error(
					'cf7apps_msf_first_step_order',
					__( 'The first multistep tag in the form must be a First Step.', 'contact-form-7-honeypot' )
				);
			}

			return true;
		}

		/**
		 * Validate form template on save.
		 *
		 * @param WPCF7_ContactForm $contact_form Contact form.
		 */
		public function validate_form_on_save( $contact_form, $data = array(), $context = 'save' ) {
			if ( 'save' !== $context || ! $this->is_app_enabled() || ! $contact_form instanceof WPCF7_ContactForm ) {
				return;
			}

			$form_template = isset( $data['form'] ) ? (string) $data['form'] : (string) $contact_form->prop( 'form' );
			$result          = self::validate_template( self::normalize_form_template( $form_template ) );

			if ( true === $result ) {
				delete_transient( 'cf7apps_msf_save_error_' . get_current_user_id() );
				return;
			}

			set_transient(
				'cf7apps_msf_save_error_' . get_current_user_id(),
				$result->get_error_message(),
				MINUTE_IN_SECONDS
			);
		}

		/**
		 * Show validation error after failed save.
		 */
		public function render_save_validation_notice() {
			if ( ! current_user_can( 'wpcf7_edit_contact_form' ) ) {
				return;
			}

			$message = get_transient( 'cf7apps_msf_save_error_' . get_current_user_id() );
			if ( ! $message ) {
				return;
			}

			delete_transient( 'cf7apps_msf_save_error_' . get_current_user_id() );

			printf(
				'<div class="notice notice-error is-dismissible"><p>%s</p></div>',
				esc_html( $message )
			);
		}

		/**
		 * Keep shortcodes in admin and wrap steps only for frontend rendering.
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

			return self::wrap_form_steps( $form_template );
		}

		/**
		 * Ensure wrapped markup and queue frontend assets when a form renders.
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

			$this->ensure_form_wrapped( $contact_form );
			$this->register_frontend_form( $contact_form->id() );
		}

		/**
		 * Wrap step markup on the live contact form object if needed.
		 *
		 * @param WPCF7_ContactForm $contact_form Contact form.
		 */
		private function ensure_form_wrapped( $contact_form ) {
			$form_template = (string) $contact_form->prop( 'form' );

			if ( false !== strpos( $form_template, 'cf7apps-msf-step' ) ) {
				return;
			}

			$normalized = self::normalize_form_template( $form_template );
			$wrapped    = self::wrap_form_steps( $normalized );

			if ( $wrapped === $form_template ) {
				return;
			}

			$properties         = $contact_form->get_properties();
			$properties['form'] = $wrapped;
			$contact_form->set_properties( $properties );
		}

		/**
		 * Queue a form config for frontend bootstrapping.
		 *
		 * @param int $form_id Form ID.
		 */
		private function register_frontend_form( $form_id ) {
			$form_id = absint( $form_id );

			if ( $form_id <= 0 ) {
				return;
			}

			$config = $this->build_frontend_form_config( $form_id );

			if ( empty( $config['steps'] ) ) {
				return;
			}

			self::$frontend_forms[ (string) $form_id ] = $config;
			$this->enqueue_frontend_assets();
		}

		/**
		 * Build frontend config for a multistep form.
		 *
		 * @param int $form_id Form ID.
		 * @return array{steps: array, settings: array}
		 */
		private function build_frontend_form_config( $form_id ) {
			$steps = self::parse_steps( self::get_stored_form_template( $form_id ) );

			return array(
				'steps'    => array_values(
					array_map(
						static function ( $step ) {
							return array(
								'label' => $step['label'],
								'type'  => $step['type'],
							);
						},
						$steps
					)
				),
				'settings' => $this->app->get_form_settings( $form_id ),
			);
		}

		/**
		 * Never persist frontend wrapper markup in the saved form template.
		 *
		 * @param WPCF7_ContactForm $contact_form Contact form.
		 * @param array             $data         Save payload.
		 * @param string            $context      Save context.
		 */
		public function normalize_saved_form_template( $contact_form, $data, $context ) {
			if ( 'save' !== $context || ! $contact_form instanceof WPCF7_ContactForm ) {
				return;
			}

			$form_template = isset( $data['form'] ) ? (string) $data['form'] : (string) $contact_form->prop( 'form' );
			$normalized    = self::normalize_form_template( $form_template );

			if ( $normalized === $form_template ) {
				return;
			}

			$properties         = $contact_form->get_properties();
			$properties['form'] = $normalized;
			$contact_form->set_properties( $properties );
		}

		/**
		 * Replace multistep tags with step wrapper markup.
		 *
		 * @param string $form_template Form template.
		 * @return string
		 */
		public static function wrap_form_steps( $form_template ) {
			if ( ! preg_match_all( self::TAG_PATTERN, $form_template, $matches, PREG_OFFSET_CAPTURE ) ) {
				return $form_template;
			}

			$steps = self::parse_steps( $form_template );
			if ( empty( $steps ) ) {
				return $form_template;
			}

			$output      = '';
			$cursor      = 0;
			$step_index  = 0;
			$match_count = count( $matches[0] );

			foreach ( $matches[0] as $position => $match ) {
				$tag_start = $match[1];
				$tag_text  = $match[0];
				$tag_end   = $tag_start + strlen( $tag_text );

				if ( 0 === $position ) {
					$output .= substr( $form_template, $cursor, $tag_start - $cursor );
				}

				$step = $steps[ $step_index ];
				$output .= sprintf(
					'<div class="cf7apps-msf-step" data-step-index="%1$d" data-step-type="%2$s" data-step-label="%3$s">',
					(int) $step_index,
					esc_attr( $step['type'] ),
					esc_attr( $step['label'] )
				);

				$next_tag_start = ( $position + 1 < $match_count ) ? $matches[0][ $position + 1 ][1] : strlen( $form_template );
				$segment        = substr( $form_template, $tag_end, $next_tag_start - $tag_end );
				$output        .= $segment;
				$output        .= '</div>';

				$cursor = $next_tag_start;
				++$step_index;
			}

			if ( $cursor < strlen( $form_template ) ) {
				$output .= substr( $form_template, $cursor );
			}

			return $output;
		}

		/**
		 * Enqueue frontend assets when forms are discoverable in content.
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
		 * Localize queued frontend form configs before scripts print.
		 */
		public function finalize_frontend_assets() {
			if ( is_admin() || empty( self::$frontend_forms ) ) {
				return;
			}

			$this->enqueue_frontend_assets();

			wp_localize_script(
				'cf7apps-multistep-form',
				'cf7appsMultistepForms',
				array(
					'forms' => self::$frontend_forms,
					'i18n'  => array(
						'next'   => __( 'Next', 'contact-form-7-honeypot' ),
						'back'   => __( 'Back', 'contact-form-7-honeypot' ),
						'submit' => __( 'Submit', 'contact-form-7-honeypot' ),
					),
				)
			);
		}

		/**
		 * Register multistep frontend CSS/JS once per request.
		 */
		private function enqueue_frontend_assets() {
			if ( self::$frontend_assets_enqueued ) {
				return;
			}

			$style_path  = plugin_dir_path( dirname( __FILE__ ) ) . 'assets/css/multistep-form.css';
			$script_path = plugin_dir_path( dirname( __FILE__ ) ) . 'assets/js/multistep-form.js';

			wp_enqueue_style(
				'cf7apps-multistep-form',
				plugin_dir_url( dirname( __FILE__ ) ) . 'assets/css/multistep-form.css',
				array(),
				file_exists( $style_path ) ? filemtime( $style_path ) : '1.0.0'
			);

			wp_enqueue_script(
				'cf7apps-multistep-form',
				plugin_dir_url( dirname( __FILE__ ) ) . 'assets/js/multistep-form.js',
				array( 'contact-form-7' ),
				file_exists( $script_path ) ? filemtime( $script_path ) : '1.0.0',
				true
			);

			self::$frontend_assets_enqueued = true;
		}

		/**
		 * Discover multistep-enabled form IDs for the current request.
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
		 * @param array $blocks Parsed blocks.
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
	}

endif;
