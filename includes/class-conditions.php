<?php
/**
 * Conditional logic: which fields are visible for a set of values. The same rules run in the browser
 * (assets/front/addonly.js); the server result is the one that counts.
 *
 * @package Addonly
 */

namespace Addonly;

defined( 'ABSPATH' ) || exit;

/**
 * Condition evaluator.
 */
class Conditions {

	/**
	 * What is being checked: 'product_id' and 'variation_id' while an add to cart is read.
	 *
	 * @var array
	 */
	public static $context = array();

	/**
	 * Ids of visible fields.
	 *
	 * A field whose rules point at a hidden field sees that field as empty. Rules can point forwards or
	 * backwards, so we repeat until nothing changes.
	 *
	 * @param array $fields Cleaned fields.
	 * @param array $values Field id => value (string or list of option ids).
	 * @return array Field id => true.
	 */
	public static function visible( array $fields, array $values ) {
		$visible = array();
		foreach ( $fields as $f ) {
			$visible[ $f['id'] ] = true;
		}
		$passes = count( $fields ) + 1;
		for ( $i = 0; $i < $passes; $i++ ) {
			$changed = false;
			foreach ( $fields as $f ) {
				$now = self::field_visible( $f, $values, $visible );
				if ( $now !== $visible[ $f['id'] ] ) {
					$visible[ $f['id'] ] = $now;
					$changed             = true;
				}
			}
			if ( ! $changed ) {
				break;
			}
		}
		return array_filter( $visible );
	}

	/**
	 * Whether one field is visible.
	 *
	 * @param array $field   Field.
	 * @param array $values  Values.
	 * @param array $visible Current visibility map.
	 * @return bool
	 */
	public static function field_visible( array $field, array $values, array $visible ) {
		$c = isset( $field['conditions'] ) ? $field['conditions'] : array();
		if ( empty( $c['enabled'] ) || empty( $c['rules'] ) ) {
			return true;
		}
		$results = array();
		foreach ( $c['rules'] as $rule ) {
			$target = $rule['field'];
			if ( 0 === strpos( $target, '@' ) ) {
				/**
				 * Value of a rule target outside the group's fields (targets start with "@"), such as a
				 * product attribute. Add-ons supply these; without one the value is empty.
				 *
				 * @param string|array $value   Value.
				 * @param string       $target  Target, e.g. "@attr:pa_size".
				 * @param array        $context Conditions::$context.
				 */
				$value = apply_filters( 'addonly_condition_value', '', $target, self::$context );
			} else {
				$value = ( ! empty( $visible[ $target ] ) && isset( $values[ $target ] ) ) ? $values[ $target ] : '';
			}
			$results[] = self::test( $rule['op'], $value, $rule['value'] );
		}
		$met = 'any' === $c['match'] ? in_array( true, $results, true ) : ! in_array( false, $results, true );

		/**
		 * Filters whether a field's conditions are met.
		 *
		 * @param bool  $met    Result.
		 * @param array $field  Field.
		 * @param array $values Submitted values.
		 */
		$met = (bool) apply_filters( 'addonly_conditions_met', $met, $field, $values );

		return 'hide' === $c['action'] ? ! $met : $met;
	}

	/**
	 * Test one rule.
	 *
	 * @param string       $op       Operator.
	 * @param string|array $value    Submitted value (list for checkboxes).
	 * @param string       $expected Rule value.
	 * @return bool
	 */
	public static function test( $op, $value, $expected ) {
		$list  = is_array( $value ) ? array_map( 'strval', $value ) : ( '' === (string) $value ? array() : array( (string) $value ) );
		$empty = empty( $list );
		switch ( $op ) {
			case 'empty':
				return $empty;
			case 'not_empty':
				return ! $empty;
			case 'is_not':
				return ! in_array( (string) $expected, $list, true );
			case 'contains':
				foreach ( $list as $v ) {
					if ( '' !== (string) $expected && false !== stripos( $v, (string) $expected ) ) {
						return true;
					}
				}
				return false;
			case 'gt':
				return ! $empty && is_numeric( $list[0] ) && is_numeric( $expected ) && (float) $list[0] > (float) $expected;
			case 'lt':
				return ! $empty && is_numeric( $list[0] ) && is_numeric( $expected ) && (float) $list[0] < (float) $expected;
			case 'is':
			default:
				return in_array( (string) $expected, $list, true );
		}
	}
}
