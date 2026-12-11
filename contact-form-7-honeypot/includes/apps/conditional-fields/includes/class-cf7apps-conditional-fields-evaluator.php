<?php
/**
 * Conditional fields rule evaluation.
 *
 * @package CF7Apps
 * @since   3.9.0
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'CF7Apps_Conditional_Fields_Evaluator' ) ) :

	/**
	 * Evaluates conditional field rules.
	 */
	class CF7Apps_Conditional_Fields_Evaluator {

		/**
		 * Operators that do not require a value.
		 *
		 * @var string[]
		 */
		const VALUELESS_OPERATORS = array( 'is_empty', 'is_not_empty' );

		/**
		 * Allowed operators.
		 *
		 * @var string[]
		 */
		const ALLOWED_OPERATORS = array(
			'equals',
			'not_equals',
			'contains',
			'not_contains',
			'is_empty',
			'is_not_empty',
		);

		/**
		 * Get operators for a field type.
		 *
		 * @param string $field_type CF7 field basetype.
		 * @return string[]
		 */
		public static function get_operators_for_field_type( $field_type ) {
			$field_type = self::normalize_field_type( $field_type );

			$text_operators = array( 'equals', 'not_equals', 'contains', 'not_contains', 'is_empty', 'is_not_empty' );
			$choice_operators = array( 'equals', 'not_equals', 'is_empty', 'is_not_empty' );

			if ( in_array( $field_type, array( 'text', 'email', 'url', 'tel', 'textarea' ), true ) ) {
				return $text_operators;
			}

			if ( in_array( $field_type, array( 'select', 'radio', 'checkbox', 'number', 'date' ), true ) ) {
				return $choice_operators;
			}

			return $text_operators;
		}

		/**
		 * Normalize field basetype.
		 *
		 * @param string $field_type Field type.
		 * @return string
		 */
		public static function normalize_field_type( $field_type ) {
			$field_type = strtolower( trim( (string) $field_type ) );
			$field_type = preg_replace( '/\*$/', '', $field_type );

			return $field_type;
		}

		/**
		 * Whether an operator needs a value.
		 *
		 * @param string $operator Operator key.
		 * @return bool
		 */
		public static function operator_requires_value( $operator ) {
			return ! in_array( $operator, self::VALUELESS_OPERATORS, true );
		}

		/**
		 * Evaluate a single condition.
		 *
		 * @param array $condition  Condition config.
		 * @param mixed $field_value Submitted/current field value.
		 * @return bool
		 */
		public static function evaluate_condition( $condition, $field_value ) {
			if ( ! is_array( $condition ) ) {
				return false;
			}

			$operator = isset( $condition['operator'] ) ? sanitize_key( $condition['operator'] ) : '';
			if ( ! in_array( $operator, self::ALLOWED_OPERATORS, true ) ) {
				return false;
			}

			$values = self::normalize_field_values( $field_value );
			$expected = isset( $condition['value'] ) ? (string) $condition['value'] : '';

			switch ( $operator ) {
				case 'is_empty':
					return empty( $values );
				case 'is_not_empty':
					return ! empty( $values );
				case 'equals':
					return in_array( strtolower( $expected ), array_map( 'strtolower', $values ), true );
				case 'not_equals':
					return ! in_array( strtolower( $expected ), array_map( 'strtolower', $values ), true );
				case 'contains':
					foreach ( $values as $value ) {
						if ( false !== stripos( (string) $value, $expected ) ) {
							return true;
						}
					}
					return false;
				case 'not_contains':
					foreach ( $values as $value ) {
						if ( false !== stripos( (string) $value, $expected ) ) {
							return false;
						}
					}
					return true;
			}

			return false;
		}

		/**
		 * Evaluate a rule against posted/current values.
		 *
		 * @param array $rule   Rule config.
		 * @param array $values Field values keyed by field name.
		 * @return bool
		 */
		public static function evaluate_rule( $rule, $values ) {
			if ( ! is_array( $rule ) || empty( $rule['conditions'] ) || ! is_array( $rule['conditions'] ) ) {
				return false;
			}

			$logic = isset( $rule['logic'] ) && 'any' === $rule['logic'] ? 'any' : 'all';
			$results = array();

			foreach ( $rule['conditions'] as $condition ) {
				if ( ! is_array( $condition ) || empty( $condition['field'] ) ) {
					$results[] = false;
					continue;
				}

				$field_name = (string) $condition['field'];
				$field_value = isset( $values[ $field_name ] ) ? $values[ $field_name ] : '';
				$results[] = self::evaluate_condition( $condition, $field_value );
			}

			if ( empty( $results ) ) {
				return false;
			}

			if ( 'any' === $logic ) {
				return in_array( true, $results, true );
			}

			return ! in_array( false, $results, true );
		}

		/**
		 * Whether a rule's conditional group should be visible.
		 *
		 * @param array $rule Rule config.
		 * @param array $values Field values.
		 * @return bool
		 */
		public static function is_group_visible( $rule, $values ) {
			$matched = self::evaluate_rule( $rule, $values );
			$action  = isset( $rule['action'] ) && 'hide' === $rule['action'] ? 'hide' : 'show';

			if ( 'hide' === $action ) {
				return ! $matched;
			}

			return $matched;
		}

		/**
		 * Normalize field value to array of strings.
		 *
		 * @param mixed $field_value Raw value.
		 * @return string[]
		 */
		public static function normalize_field_values( $field_value ) {
			if ( is_array( $field_value ) ) {
				$values = array();
				foreach ( $field_value as $value ) {
					$value = trim( (string) $value );
					if ( '' !== $value ) {
						$values[] = $value;
					}
				}
				return $values;
			}

			$value = trim( (string) $field_value );
			return '' === $value ? array() : array( $value );
		}
	}

endif;
