<?php
/**
 * ACF Field Type: CF7Apps Number
 *
 * @since 3.2.1
 * @package Contact Form 7 Apps
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'ACF_Field_CF7Apps_Number' ) && class_exists( 'acf_field' ) ) {
	class ACF_Field_CF7Apps_Number extends acf_field {

		/**
		 * Initialize field
		 *
		 * @since 3.2.1
		 */
		function initialize() {
			$this->name     = 'cf7apps_number';
			$this->label    = __( 'CF7Apps Number', 'contact-form-7-honeypot' );
			$this->category = 'CF7Apps';
			$this->defaults = array(
				'default_value' => '',
				'placeholder'   => '',
				'min'           => '',
				'max'           => '',
				'step'          => '',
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
					'type'         => 'number',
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

			// Min
			acf_render_field_setting(
				$field,
				array(
					'label'        => __( 'Minimum Value', 'contact-form-7-honeypot' ),
					'instructions' => __( 'Leave blank for no limit', 'contact-form-7-honeypot' ),
					'type'         => 'number',
					'name'         => 'min',
				)
			);

			// Max
			acf_render_field_setting(
				$field,
				array(
					'label'        => __( 'Maximum Value', 'contact-form-7-honeypot' ),
					'instructions' => __( 'Leave blank for no limit', 'contact-form-7-honeypot' ),
					'type'         => 'number',
					'name'         => 'max',
				)
			);

			// Step
			acf_render_field_setting(
				$field,
				array(
					'label'        => __( 'Step Size', 'contact-form-7-honeypot' ),
					'instructions' => __( 'Increment/decrement amount', 'contact-form-7-honeypot' ),
					'type'         => 'number',
					'name'         => 'step',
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
				'type'            => 'number',
				'id'              => $field['id'],
				'class'           => $field['class'] . ' acf-cf7apps-number',
				'name'            => $field['name'],
				'value'           => $field['value'],
				'placeholder'     => $field['placeholder'],
				'data-cf7-field'  => 'true',
				'data-field-type' => 'number',
			);

			if ( $field['min'] !== '' ) {
				$atts['min'] = $field['min'];
			}

			if ( $field['max'] !== '' ) {
				$atts['max'] = $field['max'];
			}

			if ( $field['step'] !== '' ) {
				$atts['step'] = $field['step'];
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
			return is_numeric( $value ) ? $value : '';
		}
	}
}

