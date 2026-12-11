<?php
/**
 * Admin: the option group editor (Products → Product options), built on the Codeboiler UI kit inside
 * native WordPress meta boxes.
 *
 * @package Addonly
 */

namespace Addonly;

defined( 'ABSPATH' ) || exit;

/**
 * Admin screens.
 */
class Admin {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'add_meta_boxes_' . Groups::POST_TYPE, array( __CLASS__, 'meta_boxes' ) );
		add_action( 'save_post_' . Groups::POST_TYPE, array( __CLASS__, 'save' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_filter( 'manage_' . Groups::POST_TYPE . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . Groups::POST_TYPE . '_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
		add_filter( 'plugin_action_links_' . plugin_basename( ADDONLY_FILE ), array( __CLASS__, 'action_links' ) );
		add_filter( 'enter_title_here', array( __CLASS__, 'title_placeholder' ), 10, 2 );
		add_filter( 'woocommerce_screen_ids', array( __CLASS__, 'screen_ids' ) );
	}

	/**
	 * Let WooCommerce load its admin styles and product search on our screens.
	 *
	 * @param array $ids Screen ids.
	 * @return array
	 */
	public static function screen_ids( $ids ) {
		$ids[] = Groups::POST_TYPE;
		$ids[] = 'edit-' . Groups::POST_TYPE;
		return $ids;
	}

	/**
	 * Whether the current screen is ours.
	 *
	 * @return bool
	 */
	private static function is_our_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $screen && Groups::POST_TYPE === $screen->post_type && 'post' === $screen->base;
	}

	/**
	 * Load the UI kit and the editor only on the group editor.
	 */
	public static function enqueue() {
		if ( ! self::is_our_screen() ) {
			return;
		}
		$kit = ADDONLY_URL . 'assets/codeboiler-ui/';
		wp_enqueue_style( 'addonly-cb-ui', $kit . 'codeboiler-ui.css', array(), '0.1.0' );
		wp_enqueue_style( 'addonly-editor', ADDONLY_URL . 'assets/admin/editor.css', array( 'addonly-cb-ui' ), ADDONLY_VERSION );
		wp_enqueue_media();
		wp_enqueue_script( 'wc-enhanced-select' );
		wp_enqueue_script( 'addonly-editor', ADDONLY_URL . 'assets/admin/editor.js', array( 'wc-enhanced-select' ), ADDONLY_VERSION, true );

		$types = array();
		foreach ( Field_Types::all() as $slug => $t ) {
			$types[ $slug ] = array(
				'label'   => $t['label'],
				'kind'    => $t['kind'],
				'pricing' => $t['pricing'],
				'multi'   => ! empty( $t['multi'] ),
			);
		}
		$editor = array(
			'types'    => $types,
			'icons'    => $kit . 'icons.svg',
			'currency' => html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES ),
			'decimals' => wc_get_price_decimals(),
			'i18n'     => array(
				'addField'       => __( 'Add field', 'addonly' ),
				'noFields'       => __( 'No fields yet. Pick a field type and add your first field.', 'addonly' ),
				'untitled'       => __( '(no label)', 'addonly' ),
				'label'          => __( 'Label', 'addonly' ),
				'description'    => __( 'Help text', 'addonly' ),
				'descriptionTip' => __( 'Shown under the label. Basic HTML allowed.', 'addonly' ),
				'required'       => __( 'Required', 'addonly' ),
				'placeholder'    => __( 'Placeholder', 'addonly' ),
				'default'        => __( 'Default value', 'addonly' ),
				'min'            => __( 'Minimum', 'addonly' ),
				'max'            => __( 'Maximum', 'addonly' ),
				'step'           => __( 'Step', 'addonly' ),
				'maxlength'      => __( 'Character limit', 'addonly' ),
				'fileTypes'      => __( 'Allowed file types', 'addonly' ),
				'fileTypesTip'   => __( 'Comma separated, for example: jpg, png, pdf', 'addonly' ),
				'fileMax'        => __( 'Largest file (MB)', 'addonly' ),
				'price'          => __( 'Price', 'addonly' ),
				'priceType'      => __( 'Price type', 'addonly' ),
				'priceOnce'      => __( 'Charge once per order line, not per item', 'addonly' ),
				'oncePerLine'    => __( 'once per line', 'addonly' ),
				'priceTypes'     => array(
					'none'     => __( 'No charge', 'addonly' ),
					'flat'     => __( 'Flat amount', 'addonly' ),
					'percent'  => __( 'Percent of product price', 'addonly' ),
					'per_char' => __( 'Per character', 'addonly' ),
					'per_unit' => __( 'Per unit entered', 'addonly' ),
				),
				'options'        => __( 'Choices', 'addonly' ),
				'option'         => __( 'Choice', 'addonly' ),
				'addOption'      => __( 'Add choice', 'addonly' ),
				'color'          => __( 'Colour', 'addonly' ),
				'image'          => __( 'Image', 'addonly' ),
				'chooseImage'    => __( 'Choose image', 'addonly' ),
				'preselected'    => __( 'Pre-selected', 'addonly' ),
				'conditions'     => __( 'Conditions', 'addonly' ),
				'useConditions'  => __( 'Only show this field in some cases', 'addonly' ),
				'show'           => __( 'Show', 'addonly' ),
				'hide'           => __( 'Hide', 'addonly' ),
				'thisFieldIf'    => __( 'this field if', 'addonly' ),
				'all'            => __( 'all', 'addonly' ),
				'any'            => __( 'any', 'addonly' ),
				'ofTheseMatch'   => __( 'of these match:', 'addonly' ),
				'addRule'        => __( 'Add rule', 'addonly' ),
				'noOtherFields'  => __( 'Add another field to this group first; rules compare against other fields.', 'addonly' ),
				'ops'            => array(
					'is'        => __( 'is', 'addonly' ),
					'is_not'    => __( 'is not', 'addonly' ),
					'empty'     => __( 'is empty', 'addonly' ),
					'not_empty' => __( 'is not empty', 'addonly' ),
					'contains'  => __( 'contains', 'addonly' ),
					'gt'        => __( 'is greater than', 'addonly' ),
					'lt'        => __( 'is less than', 'addonly' ),
				),
				'value'          => __( 'Value', 'addonly' ),
				'edit'           => __( 'Edit', 'addonly' ),
				'settings'       => __( 'Settings', 'addonly' ),
				'close'          => __( 'Done', 'addonly' ),
				'duplicate'      => __( 'Duplicate', 'addonly' ),
				'delete'         => __( 'Delete', 'addonly' ),
				'moveUp'         => __( 'Move up', 'addonly' ),
				'moveDown'       => __( 'Move down', 'addonly' ),
				'remove'         => __( 'Remove', 'addonly' ),
				'confirmDelete'  => __( 'Delete this field? Orders already placed keep their values.', 'addonly' ),
				'copy'           => __( 'copy', 'addonly' ),
				/* translators: %d: number of choices that carry a price. */
				'pricedChoice'   => __( '%d priced choice', 'addonly' ),
				/* translators: %d: number of choices that carry a price. */
				'pricedChoices'  => __( '%d priced choices', 'addonly' ),
				'perChoice'      => __( 'Prices are set on each choice below.', 'addonly' ),
				'choiceLabelReq' => __( 'Choices without a label are not saved.', 'addonly' ),
			),
		);

		/**
		 * Filters the group editor's settings (field types, labels). Add-ons add their own labels here and
		 * register browser-side panels through window.addonlyEditorAddons.
		 *
		 * @param array $editor Settings passed to the editor script.
		 */
		wp_localize_script( 'addonly-editor', 'addonlyEditor', apply_filters( 'addonly_editor_config', $editor ) );
	}

	/**
	 * Meta boxes.
	 */
	public static function meta_boxes() {
		add_meta_box( 'addonly-fields', __( 'Fields', 'addonly' ), array( __CLASS__, 'box_fields' ), Groups::POST_TYPE, 'normal', 'high' );
		add_meta_box( 'addonly-rules', __( 'Show on', 'addonly' ), array( __CLASS__, 'box_rules' ), Groups::POST_TYPE, 'normal', 'default' );
		add_meta_box( 'addonly-pro', __( 'Addonly Pro', 'addonly' ), array( __CLASS__, 'box_pro' ), Groups::POST_TYPE, 'side', 'low' );
	}

	/**
	 * Fields meta box: the builder mounts on the hidden input's sibling.
	 *
	 * @param \WP_Post $post Post.
	 */
	public static function box_fields( $post ) {
		wp_nonce_field( 'addonly_save_group', 'addonly_nonce' );
		$fields = Groups::fields( $post->ID );
		foreach ( $fields as &$f ) {
			foreach ( $f['options'] as &$o ) {
				$o['image_url'] = ! empty( $o['image_id'] ) ? (string) wp_get_attachment_image_url( $o['image_id'], 'thumbnail' ) : '';
			}
			unset( $o );
		}
		unset( $f );
		echo '<div class="cb" data-theme="light">';
		echo '<input type="hidden" name="addonly_fields" id="addonly-fields-json" value="' . esc_attr( wp_json_encode( $fields ) ) . '">';
		echo '<div id="addonly-builder" class="addonly-builder"><p class="cb-muted">' . esc_html__( 'Loading the field editor…', 'addonly' ) . '</p></div>';
		echo '<noscript><p>' . esc_html__( 'The field editor needs JavaScript.', 'addonly' ) . '</p></noscript>';
		echo '</div>';
	}

	/**
	 * Assignment meta box.
	 *
	 * @param \WP_Post $post Post.
	 */
	public static function box_rules( $post ) {
		$rules = Groups::rules( $post->ID );
		if ( 'auto-draft' === $post->post_status && 'none' === $rules['mode'] ) {
			$rules['mode'] = 'all';
		}
		$modes = array(
			'all'        => __( 'All products', 'addonly' ),
			'products'   => __( 'Chosen products', 'addonly' ),
			'categories' => __( 'Products in chosen categories', 'addonly' ),
			'none'       => __( 'Only products that pick this group', 'addonly' ),
		);
		echo '<div class="cb addonly-rules" data-theme="light"><div class="cb-stack">';
		echo '<fieldset class="cb-field"><legend class="cb-label">' . esc_html__( 'Show these fields on', 'addonly' ) . '</legend><div class="cb-stack cb-stack--sm">';
		foreach ( $modes as $value => $label ) {
			printf(
				'<label class="cb-check"><input type="radio" name="addonly_rules[mode]" value="%1$s"%2$s><span>%3$s</span></label>',
				esc_attr( $value ),
				checked( $rules['mode'], $value, false ),
				esc_html( $label )
			);
		}
		echo '</div><span class="cb-hint">' . esc_html__( 'Any product can also add or hide groups from its own Product options tab.', 'addonly' ) . '</span></fieldset>';

		echo '<div class="cb-field addonly-rule-products" data-mode="products"><label class="cb-label" for="addonly-rule-products">' . esc_html__( 'Products', 'addonly' ) . '</label>';
		echo '<select id="addonly-rule-products" class="wc-product-search" multiple="multiple" style="width:100%" name="addonly_rules[products][]" data-placeholder="' . esc_attr__( 'Search for a product…', 'addonly' ) . '" data-action="woocommerce_json_search_products">';
		self::product_options( $rules['products'] );
		echo '</select></div>';

		echo '<div class="cb-field addonly-rule-categories" data-mode="categories"><label class="cb-label" for="addonly-rule-categories">' . esc_html__( 'Categories', 'addonly' ) . '</label>';
		echo '<select id="addonly-rule-categories" class="wc-enhanced-select" multiple="multiple" style="width:100%" name="addonly_rules[categories][]" data-placeholder="' . esc_attr__( 'Choose categories…', 'addonly' ) . '">';
		$terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
			)
		);
		if ( ! is_wp_error( $terms ) ) {
			foreach ( $terms as $term ) {
				printf( '<option value="%1$d"%2$s>%3$s</option>', (int) $term->term_id, selected( in_array( (int) $term->term_id, $rules['categories'], true ), true, false ), esc_html( $term->name ) );
			}
		}
		echo '</select></div>';

		echo '<div class="cb-field"><label class="cb-label" for="addonly-rule-exclude">' . esc_html__( 'Never show on', 'addonly' ) . ' <span class="cb-opt">' . esc_html__( '(optional)', 'addonly' ) . '</span></label>';
		echo '<select id="addonly-rule-exclude" class="wc-product-search" multiple="multiple" style="width:100%" name="addonly_rules[except][]" data-placeholder="' . esc_attr__( 'Search for a product…', 'addonly' ) . '" data-action="woocommerce_json_search_products">';
		self::product_options( $rules['except'] );
		echo '</select></div>';
		echo '</div></div>';
	}

	/**
	 * Selected product <option>s for a product search select.
	 *
	 * @param int[] $ids Product ids.
	 */
	private static function product_options( array $ids ) {
		foreach ( $ids as $id ) {
			$p = wc_get_product( $id );
			if ( $p ) {
				printf( '<option value="%1$d" selected="selected">%2$s</option>', (int) $id, esc_html( wp_strip_all_tags( $p->get_formatted_name() ) ) );
			}
		}
	}

	/**
	 * Pro box: a quiet pointer, nothing locked.
	 */
	public static function box_pro() {
		echo '<div class="cb" data-theme="light"><p class="cb-sm">' . esc_html__( 'Formula prices, rules across groups and product attributes, more field types, global groups and import and export are in Addonly Pro.', 'addonly' ) . '</p>';
		printf(
			'<p class="cb-sm"><a class="cb-link" href="%1$s" target="_blank" rel="noopener">%2$s<span class="screen-reader-text"> %3$s</span></a></p></div>',
			esc_url( 'https://codeboiler.io/wordpress/addonly/' ),
			esc_html__( 'See Addonly Pro', 'addonly' ),
			esc_html__( '(opens in a new tab)', 'addonly' )
		);
	}

	/**
	 * Save fields and rules.
	 *
	 * @param int      $post_id Post id.
	 * @param \WP_Post $post    Post.
	 */
	public static function save( $post_id, $post ) {
		if ( ! isset( $_POST['addonly_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['addonly_nonce'] ) ), 'addonly_save_group' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		if ( isset( $_POST['addonly_fields'] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON, every value cleaned by Schema::sanitize_fields().
			$raw    = json_decode( wp_unslash( $_POST['addonly_fields'] ), true );
			$fields = Schema::sanitize_fields( $raw );
			update_post_meta( $post_id, Groups::META_FIELDS, wp_slash( wp_json_encode( $fields ) ) );
		}
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cleaned by Groups::sanitize_rules().
		$rules = isset( $_POST['addonly_rules'] ) && is_array( $_POST['addonly_rules'] ) ? wp_unslash( $_POST['addonly_rules'] ) : array();
		update_post_meta( $post_id, Groups::META_RULES, Groups::sanitize_rules( $rules ) );
	}

	/**
	 * List table columns.
	 *
	 * @param array $cols Columns.
	 * @return array
	 */
	public static function columns( $cols ) {
		$date = isset( $cols['date'] ) ? $cols['date'] : null;
		unset( $cols['date'] );
		$cols['addonly_fields'] = __( 'Fields', 'addonly' );
		$cols['addonly_rules']  = __( 'Shows on', 'addonly' );
		if ( $date ) {
			$cols['date'] = $date;
		}
		return $cols;
	}

	/**
	 * List table cells.
	 *
	 * @param string $col     Column.
	 * @param int    $post_id Post id.
	 */
	public static function column( $col, $post_id ) {
		if ( 'addonly_fields' === $col ) {
			$labels = array_filter( wp_list_pluck( Groups::fields( $post_id ), 'label' ) );
			echo esc_html( $labels ? implode( ', ', array_slice( $labels, 0, 5 ) ) . ( count( $labels ) > 5 ? '…' : '' ) : '—' );
		} elseif ( 'addonly_rules' === $col ) {
			$r = Groups::rules( $post_id );
			switch ( $r['mode'] ) {
				case 'all':
					esc_html_e( 'All products', 'addonly' );
					break;
				case 'products':
					/* translators: %d: number of products. */
					echo esc_html( sprintf( _n( '%d product', '%d products', count( $r['products'] ), 'addonly' ), count( $r['products'] ) ) );
					break;
				case 'categories':
					/* translators: %d: number of categories. */
					echo esc_html( sprintf( _n( '%d category', '%d categories', count( $r['categories'] ), 'addonly' ), count( $r['categories'] ) ) );
					break;
				default:
					esc_html_e( 'Products that pick it', 'addonly' );
			}
		}
	}

	/**
	 * Plugins screen links.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function action_links( $links ) {
		array_unshift(
			$links,
			sprintf( '<a href="%1$s">%2$s</a>', esc_url( admin_url( 'edit.php?post_type=' . Groups::POST_TYPE ) ), esc_html__( 'Product options', 'addonly' ) )
		);
		return $links;
	}

	/**
	 * Title placeholder on the group editor.
	 *
	 * @param string   $text Placeholder.
	 * @param \WP_Post $post Post.
	 * @return string
	 */
	public static function title_placeholder( $text, $post ) {
		return Groups::POST_TYPE === $post->post_type ? __( 'Group name, for example "Gift options"', 'addonly' ) : $text;
	}
}
