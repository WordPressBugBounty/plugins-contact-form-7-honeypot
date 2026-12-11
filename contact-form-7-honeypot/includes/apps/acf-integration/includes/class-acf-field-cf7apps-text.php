<?php
/**
 * ACF Field Type: CF7Apps Text
 *
 * @since 3.2.1
 * @package Contact Form 7 Apps
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'ACF_Field_CF7Apps_Text' ) && class_exists( 'acf_field' ) ) {
	class ACF_Field_CF7Apps_Text extends acf_field {

		/**
		 * Initialize field
		 *
		 * @since 3.2.1
		 */
		function initialize() {
			$this->name     = 'cf7apps_text';
			$this->label    = __( 'CF7Apps Text', 'contact-form-7-honeypot' );
			$this->category = 'CF7Apps';
			$this->defaults = array(
				'default_value' => '',
				'placeholder'   => '',
				'maxlength'     => '',
				'prepend'       => '',
				'append'        => '',
			);
		}

		/**
		 * Render field settings
		 *
		 * @since 3.2.1
		 * @param array $field Field array.
		 */
		function render_field_settings( $field ) {
			// Default value
			acf_render_field_setting(
				$field,
				array(
					'label'        => __( 'Default Value', 'contact-form-7-honeypot' ),
					'instructions' => __( 'Appears when creating a new post', 'contact-form-7-honeypot' ),
					'type'         => 'text',
					'name'         => 'default_value',
				)
			);

			// Placeholder
			acf_render_field_setting(
				$field,
				array(
					'label'        => __( 'Placeholder Text', 'contact-form-7-honeypot' ),
					'instructions' => __( 'Appears within the input', 'contact-form-7-honeypot' ),
					'type'         => 'text',
					'name'         => 'placeholder',
				)
			);

			// Max length
			acf_render_field_setting(
				$field,
				array(
					'label'        => __( 'Character Limit', 'contact-form-7-honeypot' ),
					'instructions' => __( 'Leave blank for no limit', 'contact-form-7-honeypot' ),
					'type'         => 'number',
					'name'         => 'maxlength',
				)
			);

			// Prepend
			acf_render_field_setting(
				$field,
				array(
					'label'        => __( 'Prepend', 'contact-form-7-honeypot' ),
					'instructions' => __( 'Appears before the input', 'contact-form-7-honeypot' ),
					'type'         => 'text',
					'name'         => 'prepend',
				)
			);

			// Append
			acf_render_field_setting(
				$field,
				array(
					'label'        => __( 'Append', 'contact-form-7-honeypot' ),
					'instructions' => __( 'Appears after the input', 'contact-form-7-honeypot' ),
					'type'         => 'text',
					'name'         => 'append',
				)
			);
		}

		/**
		 * Render field
		 *
		 * @since 3.2.1
		 * @param array $field Field array.
		 */
		function render_field( $field ) {
			$atts = array(
				'type'            => 'text',
				'id'              => $field['id'],
				'class'           => $field['class'] . ' acf-cf7apps-text',
				'name'            => $field['name'],
				'value'           => $field['value'],
				'placeholder'     => $field['placeholder'],
				'data-cf7-field'  => 'true',
				'data-field-type' => 'text',
			);

			if ( $field['maxlength'] ) {
				$atts['maxlength'] = $field['maxlength'];
			}

			?>
			<div class="acf-input-wrap">
				<?php if ( ! empty( $field['prepend'] ) ) : ?>
					<div class="acf-input-prepend"><?php echo esc_html( $field['prepend'] ); ?></div>
				<?php endif; ?>
				<input <?php echo acf_esc_attrs( $atts ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by acf_esc_attrs(). ?> />
				<?php if ( ! empty( $field['append'] ) ) : ?>
					<div class="acf-input-append"><?php echo esc_html( $field['append'] ); ?></div>
				<?php endif; ?>
			</div>
			<?php
		}

		/**
		 * Format value for display
		 *
		 * @since 3.2.1
		 * @param mixed  $value   Field value.
		 * @param int    $post_id Post ID.
		 * @param array  $field   Field array.
		 * @return string
		 */
		function format_value( $value, $post_id, $field ) {
			return esc_html( $value );
		}
	}
}

