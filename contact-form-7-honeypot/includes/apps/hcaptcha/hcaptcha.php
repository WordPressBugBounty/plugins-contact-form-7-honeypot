<?php

defined( 'ABSPATH' ) || exit;

class CF7Apps_hCaptcha_App extends CF7Apps_App {

    /**
     * Languages supported by hCaptcha
     * 
     * @since 3.0.0
     */
    public $languages = array();

    /**
     * Selected language
     * 
     * @since 3.0.0
     */
    public $selected_language = '';

    /**
     * Constructor
     * 
     * @since 3.0.0
     */
    public function __construct() {
        $this->languages = array(
            'en'          => __( 'English', 'contact-form-7-honeypot' ),
            'af'        => __( 'Afrikaans', 'contact-form-7-honeypot' ),
            'sq'        => __( 'Albanian', 'contact-form-7-honeypot' ),
            'am'        => __( 'Amharic', 'contact-form-7-honeypot' ),
            'ar'        => __( 'Arabic', 'contact-form-7-honeypot' ),
            'hy'        => __( 'Armenian', 'contact-form-7-honeypot' ),
            'az'        => __( 'Azerbaijani', 'contact-form-7-honeypot' ),
            'eu'        => __( 'Basque', 'contact-form-7-honeypot' ),
            'be'        => __( 'Belarusian', 'contact-form-7-honeypot' ),
            'bn'        => __( 'Bengali', 'contact-form-7-honeypot' ),
            'bg'        => __( 'Bulgarian', 'contact-form-7-honeypot' ),
            'bs'        => __( 'Bosnian', 'contact-form-7-honeypot' ),
            'my'        => __( 'Burmese', 'contact-form-7-honeypot' ),
            'ca'        => __( 'Catalan', 'contact-form-7-honeypot' ),
            'ceb'       => __( 'Cebuano', 'contact-form-7-honeypot' ),
            'zh'        => __( 'Chinese', 'contact-form-7-honeypot' ),
            'zh-CN'     => __( 'Chinese Simplified', 'contact-form-7-honeypot' ),
            'zh-TW'     => __( 'Chinese Traditional', 'contact-form-7-honeypot' ),
            'co'        => __( 'Corsican', 'contact-form-7-honeypot' ),
            'hr'        => __( 'Croatian', 'contact-form-7-honeypot' ),
            'cs'        => __( 'Czech', 'contact-form-7-honeypot' ),
            'da'        => __( 'Danish', 'contact-form-7-honeypot' ),
            'nl'        => __( 'Dutch', 'contact-form-7-honeypot' ),
            'eo'        => __( 'Esperanto', 'contact-form-7-honeypot' ),
            'et'        => __( 'Estonian', 'contact-form-7-honeypot' ),
            'fa'        => __( 'Farsi/ Persian', 'contact-form-7-honeypot' ),
            'fi'        => __( 'Finnish', 'contact-form-7-honeypot' ),
            'fr'        => __( 'French', 'contact-form-7-honeypot' ),
            'fy'        => __( 'Frisian', 'contact-form-7-honeypot' ),
            'gd'        => __( 'Gaelic', 'contact-form-7-honeypot' ),
            'gl'        => __( 'Galacian', 'contact-form-7-honeypot' ),
            'ka'        => __( 'Georgian', 'contact-form-7-honeypot' ),
            'de'        => __( 'German', 'contact-form-7-honeypot' ),
            'el'        => __( 'Greek', 'contact-form-7-honeypot' ),
            'gu'        => __( 'Gujurati', 'contact-form-7-honeypot' ),
            'ht'        => __( 'Haitian', 'contact-form-7-honeypot' ),
            'ha'        => __( 'Hausa', 'contact-form-7-honeypot' ),
            'haw'       => __( 'Hawaiian', 'contact-form-7-honeypot' ),
            'he'        => __( 'Hebrew', 'contact-form-7-honeypot' ),
            'hi'        => __( 'Hindi', 'contact-form-7-honeypot' ),
            'hmn'       => __( 'Hmong', 'contact-form-7-honeypot' ),
            'hu'        => __( 'Hungarian', 'contact-form-7-honeypot' ),
            'is'        => __( 'Icelandic', 'contact-form-7-honeypot' ),
            'ig'        => __( 'Igbo', 'contact-form-7-honeypot' ),
            'id'        => __( 'Indonesian', 'contact-form-7-honeypot' ),
            'ga'        => __( 'Irish', 'contact-form-7-honeypot' ),
            'it'        => __( 'Italian', 'contact-form-7-honeypot' ),
            'ja'        => __( 'Japanese', 'contact-form-7-honeypot' ),
            'jw'        => __( 'Javanese', 'contact-form-7-honeypot' ),
            'kn'        => __( 'Kannada', 'contact-form-7-honeypot' ),
            'kk'        => __( 'Kazakh', 'contact-form-7-honeypot' ),
            'km'        => __( 'Khmer', 'contact-form-7-honeypot' ),
            'rw'        => __( 'Kinyarwanda', 'contact-form-7-honeypot' ),
            'ky'        => __( 'Kirghiz', 'contact-form-7-honeypot' ),
            'ko'        => __( 'Korean', 'contact-form-7-honeypot' ),
            'ku'        => __( 'Kurdish', 'contact-form-7-honeypot' ),
            'lo'        => __( 'Lao', 'contact-form-7-honeypot' ),
            'la'        => __( 'Latin', 'contact-form-7-honeypot' ),
            'lv'        => __( 'Latvian', 'contact-form-7-honeypot' ),
            'lt'        => __( 'Lithuanian', 'contact-form-7-honeypot' ),
            'lb'        => __( 'Luxembourgish', 'contact-form-7-honeypot' ),
            'mk'        => __( 'Macedonian', 'contact-form-7-honeypot' ),
            'mg'        => __( 'Malagasy', 'contact-form-7-honeypot' ),
            'ms'        => __( 'Malay', 'contact-form-7-honeypot' ),
            'ml'        => __( 'Malayalam', 'contact-form-7-honeypot' ),
            'mt'        => __( 'Maltese', 'contact-form-7-honeypot' ),
            'mi'        => __( 'Maori', 'contact-form-7-honeypot' ),
            'mr'        => __( 'Marathi', 'contact-form-7-honeypot' ),
            'mn'        => __( 'Mongolian', 'contact-form-7-honeypot' ),
            'me'        => __( 'Montenegrin (as Bosnian)', 'contact-form-7-honeypot' ),
            'ne'        => __( 'Nepali', 'contact-form-7-honeypot' ),
            'no'        => __( 'Norwegian', 'contact-form-7-honeypot' ),
            'ny'        => __( 'Nyanja', 'contact-form-7-honeypot' ),
            'or'        => __( 'Oriya', 'contact-form-7-honeypot' ),
            'pl'        => __( 'Polish', 'contact-form-7-honeypot' ),
            'pt'        => __( 'Portuguese', 'contact-form-7-honeypot' ),
            'ps'        => __( 'Pashto', 'contact-form-7-honeypot' ),
            'pa'        => __( 'Punjabi', 'contact-form-7-honeypot' ),
            'ro'        => __( 'Romanian', 'contact-form-7-honeypot' ),
            'ru'        => __( 'Russian', 'contact-form-7-honeypot' ),
            'sm'        => __( 'Samoan', 'contact-form-7-honeypot' ),
            'sn'        => __( 'Shona', 'contact-form-7-honeypot' ),
            'sd'        => __( 'Sindhi', 'contact-form-7-honeypot' ),
            'si'        => __( 'Sinhalese', 'contact-form-7-honeypot' ),
            'sr'        => __( 'Serbian', 'contact-form-7-honeypot' ),
            'sk'        => __( 'Slovak', 'contact-form-7-honeypot' ),
            'sl'        => __( 'Slovenian', 'contact-form-7-honeypot' ),
            'so'        => __( 'Somali', 'contact-form-7-honeypot' ),
            'st'        => __( 'Southern Sotho', 'contact-form-7-honeypot' ),
            'es'        => __( 'Spanish', 'contact-form-7-honeypot' ),
            'su'        => __( 'Sundanese', 'contact-form-7-honeypot' ),
            'sw'        => __( 'Swahili', 'contact-form-7-honeypot' ),
            'sv'        => __( 'Swedish', 'contact-form-7-honeypot' ),
            'tl'        => __( 'Tagalog', 'contact-form-7-honeypot' ),
            'tg'        => __( 'Tajik', 'contact-form-7-honeypot' ),
            'ta'        => __( 'Tamil', 'contact-form-7-honeypot' ),
            'tt'        => __( 'Tatar', 'contact-form-7-honeypot' ),
            'te'        => __( 'Teluga', 'contact-form-7-honeypot' ),
            'th'        => __( 'Thai', 'contact-form-7-honeypot' ),
            'tr'        => __( 'Turkish', 'contact-form-7-honeypot' ),
            'tk'        => __( 'Turkmen', 'contact-form-7-honeypot' ),
            'ug'        => __( 'Uyghur', 'contact-form-7-honeypot' ),
            'uk'        => __( 'Ukrainian', 'contact-form-7-honeypot' ),
            'ur'        => __( 'Urdu', 'contact-form-7-honeypot' ),
            'uz'        => __( 'Uzbek', 'contact-form-7-honeypot' ),
            'vi'        => __( 'Vietnamese', 'contact-form-7-honeypot' ),
            'cy'        => __( 'Welsh', 'contact-form-7-honeypot' ),
            'xh'        => __( 'Xhosa', 'contact-form-7-honeypot' ),
            'yi'        => __( 'Yiddish', 'contact-form-7-honeypot' ),
            'yo'        => __( 'Yoruba', 'contact-form-7-honeypot' ),
            'zu'        => __( 'Zulu', 'contact-form-7-honeypot' )
        );

        $this->id = 'hcaptcha';
        $this->priority = 2;
        $this->title = __( 'hCaptcha', 'contact-form-7-honeypot' );
        $this->description = __( 'Add hCaptcha to Contact Form 7 for secure, spam-free forms.', 'contact-form-7-honeypot' );
        $this->icon = plugin_dir_url( __FILE__ ) . 'assets/images/logo.png';
        $this->has_admin_settings = true;
        $this->is_pro = false;
        $this->by_default_enabled = false;
        $this->documentation_url = 'https://cf7apps.com/docs/spam-protection/contact-form-7-hcaptcha/';
        $this->parent_menu = 'spam-protection';

        add_action( 'wp_footer', array( $this, 'enqueue_script' ) );
        add_action( 'wpcf7_init', array( $this, 'register_shortcode' ), 10 );
        add_filter( 'wpcf7_validate', array( $this, 'validate_hcaptcha' ), 10, 2 );
        add_action( 'wpcf7_admin_init', array( $this, 'wpcf7_admin_init' ) );
    }
    
    /**
     * Register Admin Settings
     * 
     * @since 3.0.0
     */
    public function admin_settings() {
        return array(
            'general'   =>  array(
                'fields'    =>  array(
                    'title'         => __( 'hCaptcha Settings' ),
                    'description'   => __( 'Add hCaptcha to Contact Form 7 for secure, spam-free forms.', 'contact-form-7-honeypot' ),
                    'is_enabled'    => array(
                        'title'         => __( 'Enable hCaptcha App', 'contact-form-7-honeypot' ),
                        'type'          => 'checkbox',
                        'default'       => false,
                    ),
                    'site_key'     =>  array(
                        'title'             => __( 'Site Key', 'contact-form-7-honeypot' ),
                        'type'              => 'text',
                        'required'          => true,
                        'required_message'  => __( 'Site key is required.', 'contact-form-7-honeypot' ),
                        'description'       => __( 'Enter your site key. Don\'t have one? <a href="https://dashboard.hcaptcha.com/sites" target="_blank">Click here</a> to generate a new key.', 'contact-form-7-honeypot' ),
                        'class'             => 'xl'
                    ),
                    'secret_key'  =>  array(
                        'title'             => __( 'Secret Key', 'contact-form-7-honeypot' ),
                        'type'              => 'text',
                        'required'          => true,
                        'required_message'  => __( 'Secret key is required.', 'contact-form-7-honeypot' ),
                        'description'       => __( 'Enter your secret key. Don\'t have one? <a href="https://dashboard.hcaptcha.com/settings/secrets" target="_blank">Click here</a> to generate a new key.', 'contact-form-7-honeypot' ),
                        'class'             => 'xl'
                    ),
                    'invalid_message' =>  array(
                        'title'             => __( 'Invalid Captcha error message', 'contact-form-7-honeypot' ),
                        'type'              => 'text',
                        'placeholder'       => __( 'Invalid Captcha', 'contact-form-7-honeypot' ),
                        'description'       => __( 'Enter a custom message to display when CAPTCHA validation fails.', 'contact-form-7-honeypot' ),
                        'class'             => 'xl'
                    ),
                    'language' =>  array(
                        'title'             => __( 'Force hCaptcha to render in a specific language.', 'contact-form-7-honeypot' ),
                        'type'              => 'select',
                        // Set English as the default selected language.
                        'default'           => 'en',
                        'description'       => __( 'Choose a language for your CAPTCHA display.', 'contact-form-7-honeypot' ),
                        'class'             => 'xs',
                        'options'           => $this->languages
                    ),
                    'save_settings'  => array(
                        'type'          => 'save_button',
                        'text'          => __( 'Save Settings', 'contact-form-7-honeypot' ),
                        'class'         => 'button-primary'
                    )
                )
            )
        );
    }

    /**
     * Register Shortcode | Action Callback
     * 
     * @since 3.0.0
     */
    public function register_shortcode() {
        if ( function_exists( 'wpcf7_add_form_tag' ) ) {
            wpcf7_add_form_tag( 'cf7apps_hcaptcha', array( $this, 'render_cf7apps_hcaptcha' ), array( 'name-attr' => true ) );
        } else {
            wpcf7_add_shortcode( 'cf7apps_hcaptcha', array( $this, 'render_cf7apps_hcaptcha' ), true );
        }
    }

    /**
     * Renders hCaptcha
     * 
     * @param mixed $tag
     * @return string
     * 
     * @since 3.0.0
     */
    public function render_cf7apps_hcaptcha( $tag ) {
        // Support both WPCF7_FormTag (CF7 4.6+) and WPCF7_Shortcode (older)
        $tag = ( class_exists( 'WPCF7_FormTag' ) ) ? new WPCF7_FormTag( $tag ) : new WPCF7_Shortcode( $tag );

        $site_key = $this->get_option( 'site_key' );
        $global_selected_language = $this->get_option( 'language' );
        // Fall back to English when no global language has been saved.
        if ( empty( $global_selected_language ) ) {
            $global_selected_language = 'en';
        }
        
        $this->selected_language = ! empty( $tag->get_option( 'language' )[0] ) ? $tag->get_option( 'language' )[0] : '';
        $this->selected_language = empty( $this->selected_language ) ? $global_selected_language : $this->selected_language;

        // Get options from tag
        $size = !empty($tag->get_option('size')[0]) ? $tag->get_option('size')[0] : 'normal';
        $theme = !empty($tag->get_option('theme')[0]) ? $tag->get_option('theme')[0] : 'light';
        $custom_css = !empty($tag->get_option('custom-css')[0]) ? $tag->get_option('custom-css')[0] : '';

        // Build hCaptcha attributes
        $attr = array(
            'class' => 'h-captcha' . ($custom_css ? ' ' . esc_attr($custom_css) : ''),
            'data-sitekey' => esc_attr($site_key),
            'data-size' => esc_attr($size),
            'data-theme' => esc_attr($theme),
        );
        if ($this->selected_language) {
            $attr['data-lang'] = esc_attr($this->selected_language);
        }

        // Build attribute string
        $attr_str = '';
        foreach ($attr as $k => $v) {
            $attr_str .= sprintf(' %s="%s"', $k, $v);
        }

        return '<div' . $attr_str . '></div><span class="wpcf7-form-control-wrap cf7apps-hcaptcha" data-name="cf7apps-hcaptcha"><input type="hidden" name="cf7apps-hcaptcha" value="" class="wpcf7-form-control"></span>';
    }

    /**
     * Enqueue Script
     * 
     * @since 3.0.0
     */
    public function enqueue_script() {
        if( $this->get_option( 'is_enabled' ) ) {
            $site_key = $this->get_option( 'site_key' );
            $script_url = 'https://js.hcaptcha.com/1/api.js?onload=CF7AppsLoadhCaptcha';
            
            if( ! empty( $this->selected_language ) ) {
                $script_url .= "&hl={$this->selected_language}";
            }

            ?>
            <script type="text/javascript">
                var CF7AppsLoadhCaptcha = function() {
                    var hcaptcha = document.querySelectorAll( '.h-captcha' );
                    for (var i = 0; i < hcaptcha.length; i++) {
                        hcaptcha[i].setAttribute( 'data-sitekey', '<?php echo esc_js( $site_key ); ?>' );
                        hcaptcha[i].setAttribute( 'data-callback', 'cf7apps_hcaptcha_callback' );
                    }
                };
            </script>
            <script 
                src="<?php echo esc_url( $script_url ); ?>" 
                async 
                defer
            ></script>
            <?php
        }
    }

    /**
     * Validate hCaptcha
     * 
     * @since 3.0.0
     */
    public function validate_hcaptcha( $result, $tags ) { 
        if( $this->get_option( 'is_enabled' ) ) {
            $has_tag = false;
            $invalid_message = '';

            foreach ( $tags as $tag ) {
                if ( $tag->type === 'cf7apps_hcaptcha' ) {
                    $has_tag = true;
                    $invalid_message = $this->resolve_tag_invalid_message( $tag );
                    $invalid_message = $invalid_message ?: $this->get_option( 'invalid_message' );
                    break;
                }
            }

            if( ! $has_tag ) {
                // No hCaptcha tag found, skip validation
                return $result;
            }

            $invalid_message = $invalid_message ? $invalid_message : __( 'Invalid Captcha', 'contact-form-7-honeypot' );
            $secret_key = $this->get_option( 'secret_key' );
            $hcaptcha_response = ! empty( $_POST['h-captcha-response'] ) ? $_POST['h-captcha-response'] : false;

            if( $hcaptcha_response ) {
                $response = wp_remote_post( 'https://api.hcaptcha.com/siteverify', array(
                    'body' => array(
                        'secret'    => $secret_key,
                        'response'  => $hcaptcha_response
                    )
                ) );
                $response_code = wp_remote_retrieve_response_code( $response );
                $response_body = json_decode( wp_remote_retrieve_body( $response ), true );
                $invalid_message = ( ! empty( $response_body['error-codes'][0] ) && $response_body['error-codes'][0] == 'sitekey-secret-mismatch' ) ? $response_body['error-codes'][0] : $invalid_message;

                if( ! isset( $response_body['success'] ) || ! $response_body['success'] ) {
                    $result->invalidate(
                        array(
                            'type'  => 'hcaptcha',
                            'name'  => 'cf7apps-hcaptcha'
                        ),
                        $invalid_message
                    );
                }
                
            }
            else {
                $result->invalidate( 
                    array(
                        'type'  => 'hcaptcha',
                        'name'  => 'cf7apps-hcaptcha'
                    ),
                    $invalid_message
                );
            }
        }

        return $result;
    }

    /**
     * Resolve hCaptcha invalid message from tag payload.
     *
     * Order:
     * 1. New quoted value format (`data-tag-part="value"` in generator).
     * 2. Legacy option format (`invalid-message:...`).
     *
     * @since 3.5.0
     *
     * @param WPCF7_FormTag|WPCF7_Shortcode $tag Form tag instance.
     * @return string
     */
    private function resolve_tag_invalid_message( $tag ) {
        $value_message = '';

        if ( isset( $tag->raw_values ) && is_array( $tag->raw_values ) && ! empty( $tag->raw_values ) ) {
            $value_message = trim( (string) $tag->raw_values[0] );
        } elseif ( isset( $tag->values ) && is_array( $tag->values ) && ! empty( $tag->values ) ) {
            $value_message = trim( (string) $tag->values[0] );
        }

        if ( '' !== $value_message ) {
            return $value_message;
        }

        $legacy_message = $tag->get_option( 'invalid-message' );

        if ( is_array( $legacy_message ) ) {
            $legacy_message = implode( ' ', $legacy_message );
        }

        return trim( (string) $legacy_message );
    }

    /**
     * Renders button on form | Action Callback
     * 
     * @since 3.0.0
     */
    public function wpcf7_admin_init(){
        if( $this->get_option( 'is_enabled' ) ) {
            $tag_generator = WPCF7_TagGenerator::get_instance();
            $tag_generator->add( 'cf7apps_hcaptcha', __( 'hCaptcha', 'contact-form-7-honeypot' ), array( $this, 'render_tag_generator' ), array( 'version' => 2 ) );
        }
    }

    /**
     * Render Tag Generator | Callback
     * 
     * @since 3.0.0
     */
    public function render_tag_generator( $contact_form, $args = '' ) {
        $args = wp_parse_args( $args, array() );
        // Get current values if available
        $error_message = $this->get_option( 'invalid_message' );
        $language = $this->get_option( 'language' );
        // Ensure English is used as the default selection in the tag generator as well.
        // if ( empty( $language ) ) {
        //     $language = 'en';
        // }
        $size = isset( $args['size'] ) ? $args['size'] : 'normal';
        $custom_css = isset( $args['custom_css'] ) ? $args['custom_css'] : '';

        ?>
        <header class="description-box">
            <h3><?php echo esc_html( $this->title ); ?></h3>
            <p>
                <?php 
                    printf(
                        '%s <a href="%s" target="_blank">%s</a> %s.',
                        esc_html__( 'Generate a form-tag for adding an hCaptcha verification widget to stop spam bots. Check out', 'contact-form-7-honeypot' ),
                        esc_url( admin_url( 'admin.php?page=cf7apps#/settings/hcaptcha' ) ),
                        esc_html__( 'hCaptcha Settings', 'contact-form-7-honeypot' ),
                        esc_html__( 'for more settings/info', 'contact-form-7-honeypot' )
                    );
                ?>
            </p>
            <div style="border-left: 4px solid #3399ff; background: #e6f4ff; padding: 1px 14px; margin-bottom: 10px; border-radius: 5px;">
                <p style="margin: 7px auto;"><?php 
                    printf( 
                        '%s <a href="%s" target="_blank">%s</a>',
                    esc_html__( 'Need help setting this up? Check out our', 'contact-form-7-honeypot' ),
                        esc_url( $this->documentation_url ),
                        esc_html__( 'Documentation', 'contact-form-7-honeypot' )
                    ) 
                ?></p>
            </div>
        </header>
        <div class="control-box">
            <?php
                if (class_exists('WPCF7_TagGeneratorGenerator')) {
                    $tag = new WPCF7_TagGeneratorGenerator( $args['content'] );
                    $tag->print(
                        'field_type',
                        array(
                            'select_options'    => array(
                                "cf7apps_{$this->id}"   => $this->title
                            )
                        )
                    );
                    $tag->print( 'field_name' );
                }
            ?>
            <fieldset>
                <legend id="<?php echo esc_attr( $args['content'] ); ?>-invalid-message-legend">
                    <?php esc_html_e( 'Error message', 'contact-form-7-honeypot' ); ?>
                </legend>
                <input type="text" value="<?php echo esc_attr( $error_message ); ?>" data-tag-part="value" name="invalid-message" class="invalid-message-value oneline value" id="<?php echo esc_attr( $args['content'] . '-invalid-message' ); ?>" />
                <br />
                <label><?php esc_html_e( 'Enter a custom message to display when CAPTCHA validation fails.', 'contact-form-7-honeypot' ); ?></label>
            </fieldset>
            <fieldset>
                <legend id="<?php echo esc_attr( $args['content'] ); ?>-language-legend">
                    <?php esc_html_e( 'Language', 'contact-form-7-honeypot' ); ?>
                </legend>
                <select name="language" class="widefat" data-tag-option="language:" data-tag-part="option" id="<?php echo esc_attr( $args['content'] . '-language' ); ?>">
                    <?php
                    foreach ( $this->languages as $lang_code => $lang_name ) {
                        printf(
                            '<option value="%s"%s>%s</option>',
                            esc_attr( $lang_code ),
                            selected( $language, $lang_code, false ),
                            esc_html( $lang_name )
                        );
                    }
                    ?>
                </select>
                <br />
                <label><?php esc_html_e( 'Choose a language for your CAPTCHA display.', 'contact-form-7-honeypot' ); ?></label>
            </fieldset>
            <!-- New Size Field -->
            <fieldset>
                <legend id="<?php echo esc_attr( $args['content'] ); ?>-size-legend">
                    <?php esc_html_e( 'Size', 'contact-form-7-honeypot' ); ?>
                </legend>
                <select name="size" class="widefat" data-tag-option="size:" data-tag-part="option" id="<?php echo esc_attr( $args['content'] . '-size' ); ?>">
                    <option value="normal" <?php selected( $size, 'normal' ); ?>><?php esc_html_e( 'Normal', 'contact-form-7-honeypot' ); ?></option>
                    <option value="compact" <?php selected( $size, 'compact' ); ?>><?php esc_html_e( 'Compact', 'contact-form-7-honeypot' ); ?></option>
                </select>
                <br />
                <label><?php esc_html_e( 'Choose the size of the hCaptcha widget.', 'contact-form-7-honeypot' ); ?></label>
            </fieldset>
            <!-- New Custom CSS Field -->
            <fieldset>
                <legend id="<?php echo esc_attr( $args['content'] ); ?>-custom-css-legend">
                    <?php esc_html_e( 'Custom CSS', 'contact-form-7-honeypot' ); ?>
                </legend>
                <input type="text" value="<?php echo esc_attr( $custom_css ); ?>" data-tag-option="custom-css:" data-tag-part="option" name="custom-css" class="custom-css-value oneline option" id="<?php echo esc_attr( $args['content'] . '-custom-css' ); ?>" />
                <br />
                <label><?php esc_html_e( 'Add custom CSS classes to the hCaptcha widget.', 'contact-form-7-honeypot' ); ?></label>
            </fieldset>
            <!-- New Theme Field -->
            <fieldset>
                <legend id="<?php echo esc_attr( $args['content'] ); ?>-theme-legend">
                    <?php esc_html_e( 'Theme', 'contact-form-7-honeypot' ); ?>
                </legend>
                <select name="theme" class="widefat" data-tag-option="theme:" data-tag-part="option" id="<?php echo esc_attr( $args['content'] . '-theme' ); ?>">
                    <option value="light" <?php selected( isset($args['theme']) ? $args['theme'] : 'light', 'light' ); ?>><?php esc_html_e( 'Light', 'contact-form-7-honeypot' ); ?></option>
                    <option value="dark" <?php selected( isset($args['theme']) ? $args['theme'] : 'light', 'dark' ); ?>><?php esc_html_e( 'Dark', 'contact-form-7-honeypot' ); ?></option>
                </select>
                <br />
                <label><?php esc_html_e( 'Choose the theme for the hCaptcha widget.', 'contact-form-7-honeypot' ); ?></label>
            </fieldset>
            <!-- End Theme Field -->
        </div>
        <footer class="insert-box">
            <?php
                if (isset($tag)) {
                    $tag->print( 'insert_box_content' );
                }
            ?>
        </footer>
        <?php
    }
}

/**
 * Register hCpatcha App
 * 
 * @since 3.0.0
 */
if( ! function_exists( 'cf7apps_register_hcaptcha' ) ):
function cf7apps_register_hcaptcha( $apps ) {
    $apps[] = 'CF7Apps_hCaptcha_App';

    return $apps;
}
endif;

add_filter( 'cf7apps_apps', 'cf7apps_register_hcaptcha' );