<?php
/**
 * Field groups: a private post type holding fields and the products they apply to.
 *
 * @package Addonly
 */

namespace Addonly;

defined( 'ABSPATH' ) || exit;

/**
 * Field groups.
 */
class Groups {

	const POST_TYPE   = 'addonly_group';
	const META_FIELDS = '_addonly_fields';
	const META_RULES  = '_addonly_rules';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_filter( 'post_updated_messages', array( __CLASS__, 'messages' ) );
		add_filter( 'bulk_post_updated_messages', array( __CLASS__, 'bulk_messages' ), 10, 2 );
	}

	/**
	 * Notices shown after saving a group.
	 *
	 * @param array $messages Messages by post type.
	 * @return array
	 */
	public static function messages( $messages ) {
		$saved                       = __( 'Option group saved.', 'addonly' );
		$messages[ self::POST_TYPE ] = array(
			0  => '',
			1  => __( 'Option group updated.', 'addonly' ),
			2  => $saved,
			3  => $saved,
			4  => __( 'Option group updated.', 'addonly' ),
			5  => __( 'Option group restored from a revision.', 'addonly' ),
			6  => __( 'Option group published.', 'addonly' ),
			7  => $saved,
			8  => $saved,
			9  => __( 'Option group scheduled.', 'addonly' ),
			10 => __( 'Option group draft updated.', 'addonly' ),
		);
		return $messages;
	}

	/**
	 * Notices shown after bulk actions on the group list.
	 *
	 * @param array $messages Messages by post type.
	 * @param array $counts   Counts by action.
	 * @return array
	 */
	public static function bulk_messages( $messages, $counts ) {
		$messages[ self::POST_TYPE ] = array(
			/* translators: %s: number of option groups. */
			'updated'   => _n( '%s option group updated.', '%s option groups updated.', $counts['updated'], 'addonly' ),
			/* translators: %s: number of option groups. */
			'locked'    => _n( '%s option group not updated, somebody is editing it.', '%s option groups not updated, somebody is editing them.', $counts['locked'], 'addonly' ),
			/* translators: %s: number of option groups. */
			'deleted'   => _n( '%s option group permanently deleted.', '%s option groups permanently deleted.', $counts['deleted'], 'addonly' ),
			/* translators: %s: number of option groups. */
			'trashed'   => _n( '%s option group moved to the Trash.', '%s option groups moved to the Trash.', $counts['trashed'], 'addonly' ),
			/* translators: %s: number of option groups. */
			'untrashed' => _n( '%s option group restored from the Trash.', '%s option groups restored from the Trash.', $counts['untrashed'], 'addonly' ),
		);
		return $messages;
	}

	/**
	 * Register the post type.
	 */
	public static function register() {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'          => array(
					'name'               => __( 'Product options', 'addonly' ),
					'singular_name'      => __( 'Option group', 'addonly' ),
					'menu_name'          => __( 'Product options', 'addonly' ),
					'add_new'            => __( 'Add option group', 'addonly' ),
					'add_new_item'       => __( 'Add option group', 'addonly' ),
					'edit_item'          => __( 'Edit option group', 'addonly' ),
					'new_item'           => __( 'New option group', 'addonly' ),
					'search_items'       => __( 'Search option groups', 'addonly' ),
					'not_found'          => __( 'No option groups yet.', 'addonly' ),
					'not_found_in_trash' => __( 'No option groups in the trash.', 'addonly' ),
				),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => 'edit.php?post_type=product',
				'show_in_rest'    => false,
				'supports'        => array( 'title' ),
				'capability_type' => 'product',
				'map_meta_cap'    => true,
				'rewrite'         => false,
				'query_var'       => false,
			)
		);
	}

	/**
	 * Fields of a group.
	 *
	 * @param int $group_id Post id.
	 * @return array
	 */
	public static function fields( $group_id ) {
		$raw = get_post_meta( $group_id, self::META_FIELDS, true );
		$arr = is_string( $raw ) ? json_decode( $raw, true ) : $raw;
		return is_array( $arr ) ? $arr : array();
	}

	/**
	 * Assignment rules of a group.
	 *
	 * @param int $group_id Post id.
	 * @return array
	 */
	public static function rules( $group_id ) {
		$r = get_post_meta( $group_id, self::META_RULES, true );
		return self::sanitize_rules( is_array( $r ) ? $r : array() );
	}

	/**
	 * Clean assignment rules.
	 *
	 * @param array $r Raw.
	 * @return array
	 */
	public static function sanitize_rules( array $r ) {
		$mode = isset( $r['mode'] ) && in_array( $r['mode'], array( 'all', 'products', 'categories', 'none' ), true ) ? $r['mode'] : 'none';
		return array(
			'mode'       => $mode,
			'products'   => isset( $r['products'] ) ? array_values( array_filter( array_map( 'absint', (array) $r['products'] ) ) ) : array(),
			'categories' => isset( $r['categories'] ) ? array_values( array_filter( array_map( 'absint', (array) $r['categories'] ) ) ) : array(),
			'except'     => isset( $r['except'] ) ? array_values( array_filter( array_map( 'absint', (array) $r['except'] ) ) ) : array(),
		);
	}

	/**
	 * Whether a group's rules match a product.
	 *
	 * @param array       $rules   Rules.
	 * @param \WC_Product $product Product.
	 * @return bool
	 */
	public static function matches( array $rules, $product ) {
		$id = $product->get_id();
		if ( in_array( $id, $rules['except'], true ) ) {
			return false;
		}
		switch ( $rules['mode'] ) {
			case 'all':
				return true;
			case 'products':
				return in_array( $id, $rules['products'], true );
			case 'categories':
				return (bool) array_intersect( $rules['categories'], array_map( 'absint', $product->get_category_ids() ) );
			default:
				return false;
		}
	}

	/**
	 * Groups that apply to a product, in menu order, each with its fields.
	 *
	 * @param \WC_Product|int $product Product or id.
	 * @return array List of ['id' => int, 'title' => string, 'fields' => array].
	 */
	public static function for_product( $product ) {
		$product = is_numeric( $product ) ? wc_get_product( $product ) : $product;
		if ( ! $product instanceof \WC_Product ) {
			return array();
		}
		if ( $product->is_type( 'variation' ) ) {
			$product = wc_get_product( $product->get_parent_id() );
			if ( ! $product ) {
				return array();
			}
		}
		$pid = $product->get_id();

		static $cache = array();
		if ( isset( $cache[ $pid ] ) ) {
			return $cache[ $pid ];
		}

		$groups = array();
		if ( 'yes' !== $product->get_meta( '_addonly_disable' ) ) {
			$extra = array_map( 'absint', (array) $product->get_meta( '_addonly_groups' ) );
			$posts = get_posts(
				array(
					'post_type'        => self::POST_TYPE,
					'post_status'      => 'publish',
					'posts_per_page'   => 200, // phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_posts_per_page -- a shop has few option groups; capped at 200.
					'orderby'          => array(
						'menu_order' => 'ASC',
						'ID'         => 'ASC',
					),
					'suppress_filters' => false,
				)
			);
			foreach ( $posts as $post ) {
				$rules = self::rules( $post->ID );
				if ( ! in_array( $post->ID, $extra, true ) && ! self::matches( $rules, $product ) ) {
					continue;
				}
				$fields = self::fields( $post->ID );
				if ( ! $fields ) {
					continue;
				}
				$groups[] = array(
					'id'     => $post->ID,
					'title'  => get_the_title( $post ),
					'fields' => $fields,
				);
			}
		}

		/**
		 * Filters the option groups shown for a product.
		 *
		 * @param array       $groups  Groups with fields.
		 * @param \WC_Product $product Product.
		 */
		$cache[ $pid ] = apply_filters( 'addonly_groups_for_product', $groups, $product );
		return $cache[ $pid ];
	}

	/**
	 * All fields for a product in one flat list, ids made unique per group.
	 *
	 * @param \WC_Product|int $product Product.
	 * @return array
	 */
	public static function fields_for_product( $product ) {
		$out = array();
		foreach ( self::for_product( $product ) as $g ) {
			foreach ( $g['fields'] as $f ) {
				$f['group'] = $g['id'];
				$out[]      = $f;
			}
		}
		return $out;
	}

	/**
	 * Unique input key for a field: group id and field id.
	 *
	 * @param array $field Field with 'group'.
	 * @return string
	 */
	public static function input_key( array $field ) {
		return 'g' . (int) $field['group'] . '_' . $field['id'];
	}
}
