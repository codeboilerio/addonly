<?php
/**
 * Add-on prices for submitted values.
 *
 * @package Addonly
 */

namespace Addonly;

defined( 'ABSPATH' ) || exit;

/**
 * Price calculator.
 */
class Pricing {

	/**
	 * Price of one price rule.
	 *
	 * @param string $type  none|flat|percent|per_char|per_unit.
	 * @param float  $price Amount (or percentage).
	 * @param float  $base  Product price.
	 * @param mixed  $value Submitted value (used for per_char and per_unit).
	 * @return float
	 */
	public static function rule( $type, $price, $base, $value = '' ) {
		$price = (float) $price;
		switch ( $type ) {
			case 'flat':
				return $price;
			case 'percent':
				return (float) $base * $price / 100;
			case 'per_char':
				$text = preg_replace( '/\s+/u', '', (string) $value );
				return $price * ( function_exists( 'mb_strlen' ) ? mb_strlen( $text ) : strlen( $text ) );
			case 'per_unit':
				return is_numeric( $value ) ? $price * max( 0, (float) $value ) : 0.0;
			default:
				return 0.0;
		}
	}

	/**
	 * Add-on price of one field for a value.
	 *
	 * @param array $field Cleaned field.
	 * @param mixed $value Submitted value (option id, list of option ids, text, number).
	 * @param float $base    Product price.
	 * @param array $context Optional: 'entries' (every entry on the same cart line), for prices that depend on other fields.
	 * @return float
	 */
	public static function field( array $field, $value, $base, array $context = array() ) {
		$amount = 0.0;
		if ( Field_Types::is_choice( $field['type'] ) ) {
			$chosen = is_array( $value ) ? $value : ( '' === (string) $value ? array() : array( (string) $value ) );
			foreach ( $field['options'] as $o ) {
				if ( in_array( $o['id'], $chosen, true ) ) {
					$amount += self::rule( $o['price_type'], $o['price'], $base );
				}
			}
		} elseif ( ! self::is_empty( $value ) ) {
			$amount = self::rule( $field['price_type'], $field['price'], $base, $value );
		}

		/**
		 * Filters the add-on price of one field. Add-ons use it for formula pricing.
		 *
		 * @param float $amount Price.
		 * @param array $field  Field.
		 * @param mixed $value  Submitted value.
		 * @param float $base    Product price.
		 * @param array $context Context, see above.
		 */
		return (float) apply_filters( 'addonly_field_price', $amount, $field, $value, $base, $context );
	}

	/**
	 * Totals for a cleaned set of entries.
	 *
	 * @param array $entries List of ['price' => float, 'once' => bool].
	 * @return array ['each' => float, 'once' => float]
	 */
	public static function totals( array $entries ) {
		$each = 0.0;
		$once = 0.0;
		foreach ( $entries as $e ) {
			if ( ! empty( $e['once'] ) ) {
				$once += (float) $e['price'];
			} else {
				$each += (float) $e['price'];
			}
		}
		return array(
			'each' => round( $each, 4 ),
			'once' => round( $once, 4 ),
		);
	}

	/**
	 * Whether a value counts as empty.
	 *
	 * @param mixed $value Value.
	 * @return bool
	 */
	public static function is_empty( $value ) {
		if ( is_array( $value ) ) {
			return empty( $value );
		}
		return '' === trim( (string) $value );
	}
}
