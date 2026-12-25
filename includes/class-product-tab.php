<?php
/**
 * Product edit screen: a "Product options" tab to add groups to this product or turn them off.
 *
 * @package Addonly
 */

namespace Addonly;

defined( 'ABSPATH' ) || exit;

/**
 * Product data tab.
 */
class Product_Tab {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_filter( 'woocommerce_product_data_tabs', array( __CLASS__, 'tab' ) );
		add_action( 'woocommerce_product_data_panels', array( __CLASS__, 'panel' ) );
		add_action( 'woocommerce_admin_process_product_object', array( __CLASS__, 'save' ) );
	}

	/**
	 * Add the tab.
	 *
	 * @param array $tabs Tabs.
	 * @return array
	 */
	public static function tab( $tabs ) {
		$tabs['addonly'] = array(
			'label'    => __( 'Product options', 'addonly' ),
			'target'   => 'addonly_product_data',
			'class'    => array( 'hide_if_grouped', 'hide_if_external' ),
			'priority' => 65,
		);
		return $tabs;
	}

	/**
	 * Tab panel (native WooCommerce markup).
	 */
	public static function panel() {
		global $post;
		$product = wc_get_product( $post->ID );
		if ( ! $product ) {
			return;
		}
		$chosen = array_values( array_filter( array_map( 'absint', (array) $product->get_meta( '_addonly_groups' ) ) ) );
		$groups = get_posts(
			array(
				'post_type'      => Groups::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => 200, // phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_posts_per_page -- a shop has few option groups; capped at 200.
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);
		echo '<div id="addonly_product_data" class="panel woocommerce_options_panel hidden"><div class="cb addonly-box" data-theme="light">';
		wp_nonce_field( 'addonly_product', 'addonly_product_nonce' );
		Kit::toggle(
			array(
				'id'      => '_addonly_disable',
				'label'   => __( 'Turn off options', 'addonly' ),
				'hint'    => __( 'Show no Addonly fields on this product.', 'addonly' ),
				'checked' => 'yes' === $product->get_meta( '_addonly_disable' ),
			)
		);
		echo '<div class="cb-field addonly-kit-field"><label class="cb-label" for="addonly_groups">' . esc_html__( 'Also show these groups', 'addonly' ) . '</label>';
		echo '<select id="addonly_groups" name="_addonly_groups[]" class="wc-enhanced-select" multiple="multiple" aria-describedby="addonly_groups-hint" data-placeholder="' . esc_attr__( 'Choose option groups…', 'addonly' ) . '">';
		foreach ( $groups as $g ) {
			printf( '<option value="%1$d"%2$s>%3$s</option>', (int) $g->ID, selected( in_array( (int) $g->ID, $chosen, true ), true, false ), esc_html( get_the_title( $g ) ) );
		}
		echo '</select><p class="cb-hint" id="addonly_groups-hint">' . esc_html__( 'Groups set to show on all products or on this product\'s categories appear anyway; add others here.', 'addonly' ) . '</p></div>';
		printf(
			'<p class="addonly-box__link"><a href="%1$s">%2$s</a></p>',
			esc_url( admin_url( 'edit.php?post_type=' . Groups::POST_TYPE ) ),
			esc_html__( 'Manage option groups', 'addonly' )
		);
		echo '</div></div>';
	}

	/**
	 * Save.
	 *
	 * @param \WC_Product $product Product.
	 */
	public static function save( $product ) {
		if ( ! isset( $_POST['addonly_product_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['addonly_product_nonce'] ) ), 'addonly_product' ) ) {
			return;
		}
		$product->update_meta_data( '_addonly_disable', isset( $_POST['_addonly_disable'] ) ? 'yes' : 'no' );
		$ids = isset( $_POST['_addonly_groups'] ) ? array_values( array_filter( array_map( 'absint', (array) wp_unslash( $_POST['_addonly_groups'] ) ) ) ) : array();
		$product->update_meta_data( '_addonly_groups', $ids );
	}
}
