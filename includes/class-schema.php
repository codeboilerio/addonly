<?php
/**
 * Cleans field definitions saved from the group editor, so everything stored is known and typed.
 *
 * @package Addonly
 */

namespace Addonly;

defined( 'ABSPATH' ) || exit;

/**
 * Field schema.
 */
class Schema {

	const PRICE_TYPES = array( 'none', 'flat', 'percent', 'per_char', 'per_unit' );
	const OPERATORS   = array( 'is', 'is_not', 'empty', 'not_empty', 'contains', 'gt', 'lt' );

	/**
	 * Clean a list of fields.
	 *
	 * @param mixed $fields Raw decoded JSON.
	 * @return array
	 */
	public static function sanitize_fields( $fields ) {
		if ( ! is_array( $fields ) ) {
			return array();
		}
		$clean = array();
		$seen  = array();
		foreach ( $fields as $field ) {
			$f = self::sanitize_field( $field );
			if ( null === $f || isset( $seen[ $f['id'] ] ) ) {
				continue;
			}
			$seen[ $f['id'] ] = true;
			$clean[]          = $f;
		}
		// Conditions may only point at fields that exist in this group.
		foreach ( $clean as &$f ) {
			$f['conditions']['rules'] = array_values(
				array_filter(
					$f['conditions']['rules'],
					static function ( $r ) use ( $seen, $f ) {
						return ( isset( $seen[ $r['field'] ] ) && $r['field'] !== $f['id'] ) || 0 === strpos( $r['field'], '@' );
					}
				)
			);
			if ( empty( $f['conditions']['rules'] ) ) {
				$f['conditions']['enabled'] = false;
			}
		}
		unset( $f );
		return $clean;
	}

	/**
	 * Clean one field, or null when it is unusable.
	 *
	 * @param mixed $field Raw field.
	 * @return array|null
	 */
	public static function sanitize_field( $field ) {
		if ( ! is_array( $field ) ) {
			return null;
		}
		$type = isset( $field['type'] ) ? self::key( $field['type'] ) : '';
		$def  = Field_Types::get( $type );
		if ( ! $def ) {
			return null;
		}
		$id = isset( $field['id'] ) ? self::key( $field['id'] ) : '';
		if ( '' === $id ) {
			$id = 'f' . substr( md5( wp_json_encode( $field ) ), 0, 8 );
		}

		$price_type = isset( $field['price_type'] ) ? self::key( $field['price_type'] ) : 'none';
		// Choice fields carry their price on each option, not on the field.
		if ( Field_Types::is_choice( $type ) || ! in_array( $price_type, $def['pricing'], true ) ) {
			$price_type = 'none';
		}

		$f = array(
			'id'          => $id,
			'type'        => $type,
			'label'       => self::text( $field, 'label' ),
			'description' => self::rich( $field, 'description' ),
			'required'    => ! empty( $field['required'] ) && 'display' !== $def['kind'],
			'placeholder' => self::text( $field, 'placeholder' ),
			'default'     => self::text( $field, 'default' ),
			'min'         => self::num_or_empty( $field, 'min' ),
			'max'         => self::num_or_empty( $field, 'max' ),
			'step'        => self::num_or_empty( $field, 'step' ),
			'maxlength'   => isset( $field['maxlength'] ) && '' !== $field['maxlength'] ? max( 0, absint( $field['maxlength'] ) ) : '',
			'price_type'  => $price_type,
			'price'       => self::money( $field, 'price' ),
			'price_once'  => ! empty( $field['price_once'] ),
			'file_types'  => self::file_types( isset( $field['file_types'] ) ? $field['file_types'] : '' ),
			'file_max_mb' => isset( $field['file_max_mb'] ) && is_numeric( $field['file_max_mb'] ) ? (float) max( 0.1, min( 512.0, (float) $field['file_max_mb'] ) ) : 5,
			'options'     => array(),
			'conditions'  => self::conditions( isset( $field['conditions'] ) ? $field['conditions'] : array() ),
		);

		if ( Field_Types::is_choice( $type ) ) {
			$opts = isset( $field['options'] ) && is_array( $field['options'] ) ? $field['options'] : array();
			foreach ( $opts as $i => $o ) {
				if ( ! is_array( $o ) ) {
					continue;
				}
				$label = self::text( $o, 'label' );
				if ( '' === $label ) {
					continue;
				}
				$oid            = isset( $o['id'] ) ? self::key( $o['id'] ) : '';
				$ptyp           = isset( $o['price_type'] ) ? self::key( $o['price_type'] ) : 'none';
				$f['options'][] = array(
					'id'         => '' !== $oid ? $oid : 'o' . $i,
					'label'      => $label,
					'price_type' => in_array( $ptyp, array( 'none', 'flat', 'percent' ), true ) ? $ptyp : 'none',
					'price'      => self::money( $o, 'price' ),
					'color'      => isset( $o['color'] ) ? (string) sanitize_hex_color( $o['color'] ) : '',
					'image_id'   => isset( $o['image_id'] ) ? absint( $o['image_id'] ) : 0,
					'default'    => ! empty( $o['default'] ),
				);
			}
			if ( empty( $f['options'] ) ) {
				return null;
			}
		}

		/**
		 * Filters a cleaned field definition. Add-ons use this to keep their own settings.
		 *
		 * @param array $f     Cleaned field.
		 * @param array $field Raw field.
		 */
		return apply_filters( 'addonly_sanitize_field', $f, $field );
	}

	/**
	 * Clean a conditions block.
	 *
	 * @param mixed $c Raw.
	 * @return array
	 */
	public static function conditions( $c ) {
		$c     = is_array( $c ) ? $c : array();
		$rules = array();
		if ( isset( $c['rules'] ) && is_array( $c['rules'] ) ) {
			foreach ( $c['rules'] as $r ) {
				if ( ! is_array( $r ) || empty( $r['field'] ) ) {
					continue;
				}
				$op      = isset( $r['op'] ) ? self::key( $r['op'] ) : 'is';
				$rules[] = array(
					'field' => self::target( $r['field'] ),
					'op'    => in_array( $op, self::OPERATORS, true ) ? $op : 'is',
					'value' => isset( $r['value'] ) ? sanitize_text_field( (string) $r['value'] ) : '',
				);
			}
		}
		return array(
			'enabled' => ! empty( $c['enabled'] ) && ! empty( $rules ),
			'action'  => isset( $c['action'] ) && 'hide' === $c['action'] ? 'hide' : 'show',
			'match'   => isset( $c['match'] ) && 'any' === $c['match'] ? 'any' : 'all',
			'rules'   => $rules,
		);
	}

	/**
	 * A condition target: a field key, or "@..." for a target outside the group (add-ons).
	 *
	 * @param mixed $v Value.
	 * @return string
	 */
	public static function target( $v ) {
		$v = (string) $v;
		if ( 0 === strpos( $v, '@' ) ) {
			return '@' . substr( preg_replace( '/[^a-z0-9_\-:]/', '', strtolower( substr( $v, 1 ) ) ), 0, 60 );
		}
		return self::key( $v );
	}

	/**
	 * A safe key: lowercase letters, digits, underscores and dashes.
	 *
	 * @param mixed $v Value.
	 * @return string
	 */
	public static function key( $v ) {
		return substr( preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $v ) ), 0, 40 );
	}

	/**
	 * Plain text from an array key.
	 *
	 * @param array  $a Array.
	 * @param string $k Key.
	 * @return string
	 */
	private static function text( $a, $k ) {
		return isset( $a[ $k ] ) && is_scalar( $a[ $k ] ) ? sanitize_text_field( (string) $a[ $k ] ) : '';
	}

	/**
	 * Limited HTML from an array key.
	 *
	 * @param array  $a Array.
	 * @param string $k Key.
	 * @return string
	 */
	private static function rich( $a, $k ) {
		return isset( $a[ $k ] ) && is_scalar( $a[ $k ] ) ? wp_kses_post( (string) $a[ $k ] ) : '';
	}

	/**
	 * A number or an empty string.
	 *
	 * @param array  $a Array.
	 * @param string $k Key.
	 * @return float|string
	 */
	private static function num_or_empty( $a, $k ) {
		return isset( $a[ $k ] ) && is_numeric( $a[ $k ] ) ? (float) $a[ $k ] : '';
	}

	/**
	 * A price, never negative, rounded to 4 places.
	 *
	 * @param array  $a Array.
	 * @param string $k Key.
	 * @return float
	 */
	private static function money( $a, $k ) {
		return isset( $a[ $k ] ) && is_numeric( $a[ $k ] ) ? round( max( 0, (float) $a[ $k ] ), 4 ) : 0.0;
	}

	/**
	 * Allowed upload extensions, limited to what WordPress itself allows.
	 *
	 * @param mixed $v Comma-separated list.
	 * @return string
	 */
	public static function file_types( $v ) {
		$allowed = array();
		foreach ( array_keys( get_allowed_mime_types() ) as $exts ) {
			foreach ( explode( '|', $exts ) as $e ) {
				$allowed[ $e ] = true;
			}
		}
		$out = array();
		foreach ( explode( ',', strtolower( (string) $v ) ) as $e ) {
			$e = trim( $e, " .\t\n" );
			if ( '' !== $e && isset( $allowed[ $e ] ) ) {
				$out[] = $e;
			}
		}
		return $out ? implode( ',', array_unique( $out ) ) : 'jpg,jpeg,png,pdf';
	}
}
