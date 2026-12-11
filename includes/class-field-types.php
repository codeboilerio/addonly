<?php
/**
 * The field types Addonly knows. Add-ons can add more with the `addonly_field_types` filter.
 *
 * @package Addonly
 */

namespace Addonly;

defined( 'ABSPATH' ) || exit;

/**
 * Field type registry.
 */
class Field_Types {

	/**
	 * Cached list.
	 *
	 * @var array|null
	 */
	private static $types = null;

	/**
	 * All field types, keyed by slug.
	 *
	 * Each type: label, group (input|choice|display), pricing (allowed price types), options (bool).
	 *
	 * @return array
	 */
	public static function all() {
		if ( null !== self::$types ) {
			return self::$types;
		}
		$types = array(
			'text'         => array(
				'label'   => __( 'Text', 'addonly' ),
				'kind'    => 'input',
				'pricing' => array( 'none', 'flat', 'percent', 'per_char' ),
			),
			'textarea'     => array(
				'label'   => __( 'Text area', 'addonly' ),
				'kind'    => 'input',
				'pricing' => array( 'none', 'flat', 'percent', 'per_char' ),
			),
			'number'       => array(
				'label'   => __( 'Number', 'addonly' ),
				'kind'    => 'input',
				'pricing' => array( 'none', 'flat', 'percent', 'per_unit' ),
			),
			'date'         => array(
				'label'   => __( 'Date', 'addonly' ),
				'kind'    => 'input',
				'pricing' => array( 'none', 'flat', 'percent' ),
			),
			'file'         => array(
				'label'   => __( 'File upload', 'addonly' ),
				'kind'    => 'input',
				'pricing' => array( 'none', 'flat', 'percent' ),
			),
			'select'       => array(
				'label'   => __( 'Dropdown', 'addonly' ),
				'kind'    => 'choice',
				'pricing' => array( 'none', 'flat', 'percent' ),
			),
			'radio'        => array(
				'label'   => __( 'Radio buttons', 'addonly' ),
				'kind'    => 'choice',
				'pricing' => array( 'none', 'flat', 'percent' ),
			),
			'checkbox'     => array(
				'label'   => __( 'Checkboxes', 'addonly' ),
				'kind'    => 'choice',
				'multi'   => true,
				'pricing' => array( 'none', 'flat', 'percent' ),
			),
			'color_swatch' => array(
				'label'   => __( 'Colour swatches', 'addonly' ),
				'kind'    => 'choice',
				'pricing' => array( 'none', 'flat', 'percent' ),
			),
			'image_swatch' => array(
				'label'   => __( 'Image swatches', 'addonly' ),
				'kind'    => 'choice',
				'pricing' => array( 'none', 'flat', 'percent' ),
			),
			'heading'      => array(
				'label'   => __( 'Heading and text', 'addonly' ),
				'kind'    => 'display',
				'pricing' => array( 'none' ),
			),
		);

		/**
		 * Filters the available field types.
		 *
		 * @param array $types Field types keyed by slug.
		 */
		self::$types = apply_filters( 'addonly_field_types', $types );
		return self::$types;
	}

	/**
	 * One type, or null.
	 *
	 * @param string $type Slug.
	 * @return array|null
	 */
	public static function get( $type ) {
		$all = self::all();
		return isset( $all[ $type ] ) ? $all[ $type ] : null;
	}

	/**
	 * Whether a type has options to choose from.
	 *
	 * @param string $type Slug.
	 * @return bool
	 */
	public static function is_choice( $type ) {
		$t = self::get( $type );
		return $t && 'choice' === $t['kind'];
	}

	/**
	 * Whether a type allows several options at once.
	 *
	 * @param string $type Slug.
	 * @return bool
	 */
	public static function is_multi( $type ) {
		$t = self::get( $type );
		return $t && ! empty( $t['multi'] );
	}

	/**
	 * Reset the cache (tests).
	 */
	public static function reset() {
		self::$types = null;
	}
}
