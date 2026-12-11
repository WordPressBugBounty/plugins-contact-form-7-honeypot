<?php

defined( 'ABSPATH' ) || exit;

class CF7Apps_Honeypot_App extends CF7Apps_App {

    /**
     * Constructor
     * 
     * @since 3.0.0
     */
    public function __construct() {
        $this->id = 'honeypot';
        $this->priority = 1;
        $this->title = __( 'Honeypot', 'contact-form-7-honeypot' );
        $this->description = __( 'Add invisible honeypot fields to your forms to trap spambots, ensuring spam-free form submission.', 'contact-form-7-honeypot' );
        $this->icon = plugin_dir_url( __FILE__ ) . 'assets/images/logo.png';
        $this->has_admin_settings = true;
        $this->is_pro = false;
        $this->by_default_enabled = true;
        $this->documentation_url = 'https://cf7apps.com/docs/spam-protection/contact-form-7-honeypot/';
        $this->parent_menu = 'spam-protection';
        $this->setting_tabs = array(
            'general'   => __( 'General', 'contact-form-7-honeypot' ),
            'forms'     => __( 'Forms', 'contact-form-7-honeypot' ),
        );
    }
    
    /**
     * Register Admin Settings
     * 
     * @since 3.0.0
     */
    public function admin_settings() {
        return array(
            'general'   => array(
                'fields'        => array(
                    'general'       =>  array(
                        'title'         => __( 'Honeypot Settings', 'contact-form-7-honeypot' ),
                        'description'   => __( 'Below are global settings for the Honeypot plugin. Many of these settings can be overridden when inserting the Honeypot field shortcode when creating your CF7 contact form.', 'contact-form-7-honeypot' ),
                        'is_enabled'    => array(
                            'title'         => __( 'Enable Honeypot App', 'contact-form-7-honeypot' ),
                            'type'          => 'checkbox',
                            'default'       => false,
                        ),
                        'enable_dynamic_honeypot' => array(
                            'title'       => __( 'Enable Dynamic Honeypot', 'contact-form-7-honeypot' ),
                            'type'        => 'checkbox',
                            'default'     => false,
                            'description' => __( 'Uses randomized field names and server-side tokens for stronger bot protection. Recommended for cached sites. When disabled, the classic static honeypot is used.', 'contact-form-7-honeypot' ),
                        ),
                        'store_value'  => array(
                            'title'         => __( 'Store Honeypot Value', 'contact-form-7-honeypot' ),
                            'type'          => 'checkbox',
                            'default'       => true,
                            'help'          => __( '(Recommended) By default the Honeypot field is not stored with other fields in form-saving plugins like Flamingo. However, saving the field can be useful to see what spam bots are leaving behind to help you improve your spam stopping superpowers. If you\'d like to store the value of the field, simply check this box (and install Flamingo).', 'contact-form-7-honeypot' )
                        ),
                        'global_placeholder'   => array(
                            'title'         => __( 'Global Placeholder', 'contact-form-7-honeypot' ),
                            'type'          => 'text',
                            'description'   => __( 'If using placeholders on other fields, this can help honeypot mimic a "real" field. This can be overridden in the contact form. If you\'re unsure, leave blank.', 'contact-form-7-honeypot' ),
                            'class'         => 'xl'
                        ), 
                        'accessibility_msg'    => array(
                            'title'         => __( 'Accessibility Message', 'contact-form-7-honeypot' ),
                            'type'          => 'text',
                            'description'   => __( 'You can customize the (hidden) accessibility message, or just leave it the default value: Please leave this field empty.', 'contact-form-7-honeypot' ),
                            'class'         => 'xl'
                        ),
                        'standard_auto_complete'   => array(
                            'title'         => __( 'Use Standard Autocomplete Value', 'contact-form-7-honeypot' ),
                            'description'   => __( 'To assure the honeypot isn\'t auto-completed by a browser, we add an atypical "autocomplete" attribute value. If you have any problems with this, you can switch it to the more standard (but less effective) "off" value. If you\'re unsure, leave this unchecked.', 'contact-form-7-honeypot' ),
                            'type'          => 'checkbox',
                            'default'       => false,
                            'help'          => __( 'To assure the honeypot isn\'t auto-completed by a browser, we add an atypical "autocomplete" .', 'contact-form-7-honeypot' )
                        ),
                        'inline_css'   => array(
                            'title'         => __( 'Move Inline CSS', 'contact-form-7-honeypot' ),
                            'description'   => __( 'By default Honeypot uses inline CSS on the honeypot field to hide it. Checking this box moves that CSS to the footer of the page. It may help confuse bots.', 'contact-form-7-honeypot' ),
                            'type'          => 'checkbox',
                            'default'       => false,
                            'help'          => __( 'By default Honeypot uses inline CSS on the honeypot field to hide it. Checking this box moves.', 'contact-form-7-honeypot' )
                        ),
                        'accessibility_label'    => array(
                            'title'         => __( 'Disable Accessibility Label', 'contact-form-7-honeypot' ),
                            'description'   => __( 'If checked, the accessibility label will not be generated. This is not recommended, but may improve spam blocking. If you\'re unsure, leave this unchecked.', 'contact-form-7-honeypot' ),
                            'type'          => 'checkbox',
                            'default'       => false,
                            'help'          => __( 'If checked, the accessibility label will not be generated. This is not recommended, but may improve.', 'contact-form-7-honeypot' )
                        ),
                        'enable_time_check'   => array(
                            'title'         => __( 'Enable Time Check', 'contact-form-7-honeypot' ),
                            'description'   => __( 'If enabled, this will perform an additional check for spam bots using the time it takes to submit the form under the idea that bots submit forms faster than people. The value is set to 4 seconds by default, but adjust based on your needs. If you\'re not sure, leave this unchecked.', 'contact-form-7-honeypot' ),
                            'type'          => 'checkbox',
                            'default'       => false
                        ),
                        'time_check'   => array(
                            'title'         => __( 'Time Check Value (Seconds)', 'contact-form-7-honeypot' ),
                            'description'   => __( 'If enabled, this will perform an additional check for spam bots using the time it takes to submit the form under the idea that bots submit forms faster than people. The value is set to 4 seconds by default, but adjust based on your needs. If you\'re not sure, leave this unchecked.', 'contact-form-7-honeypot' ),
                            'type'          => 'number',
                            'default'       => 0,
                            'class'         => 'xs',
                            'min'           => 1,
                        ),
                        'silent_spam_response' => array(
                            'title'         => __( 'Silent Success for Blocked Bots', 'contact-form-7-honeypot' ),
                            'description'   => __( 'When enabled, submissions blocked by the honeypot will receive a normal success response instead of a spam error. No email is sent, but bots are less likely to detect the honeypot.', 'contact-form-7-honeypot' ),
                            'type'          => 'checkbox',
                            'default'       => false,
                            'help'          => __( 'Recommended for high-spam sites. Real users incorrectly blocked will also see a success message.', 'contact-form-7-honeypot' ),
                        ),
                        'save_settings'  => array(
                            'type'          => 'save_button',
                            'text'          => __( 'Save Settings', 'contact-form-7-honeypot' ),
                            'class'         => 'button-primary'
                        )
                    ),
                    'forms'     => array(
                        'template'      => 'HoneypotForms',
                    )
                )
            )
        );
    }

}

/**
 * Register Honeypot App
 * 
 * @since 3.0.0
 */
if( ! function_exists( 'cf7apps_register_honeypot' ) ):
function cf7apps_register_honeypot( $apps ) {
    $apps[] = 'CF7Apps_Honeypot_App';

    return $apps;
}
endif;

add_filter( 'cf7apps_apps', 'cf7apps_register_honeypot' );