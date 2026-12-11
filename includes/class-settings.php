<?php
/**
 * Settings: a section under WooCommerce → Settings → Products → Product options.
 *
 * @package Addonly
 */

namespace Addonly;

defined( 'ABSPATH' ) || exit;

/**
 * Settings.
 */
class Settings {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_filter( 'woocommerce_get_sections_products', array( __CLASS__, 'section' ) );
		add_filter( 'woocommerce_get_settings_products', array( __CLASS__, 'settings' ), 10, 2 );
		add_filter( 'plugin_action_links_' . plugin_basename( ADDONLY_FILE ), array( __CLASS__, 'link' ), 20 );
	}

	/**
	 * Add the section.
	 *
	 * @param array $sections Sections.
	 * @return array
	 */
	public static function section( $sections ) {
		$sections['addonly'] = __( 'Product options', 'addonly' );
		return $sections;
	}

	/**
	 * Section settings.
	 *
	 * @param array  $settings Settings.
	 * @param string $current  Current section.
	 * @return array
	 */
	public static function settings( $settings, $current ) {
		if ( 'addonly' !== $current ) {
			return $settings;
		}
		return array(
			array(
				'title' => __( 'Product options', 'addonly' ),
				'type'  => 'title',
				'desc'  => sprintf(
					/* translators: %s: link to the option groups screen. */
					__( 'Build option groups under %s.', 'addonly' ),
					'<a href="' . esc_url( admin_url( 'edit.php?post_type=' . Groups::POST_TYPE ) ) . '">' . esc_html__( 'Products → Product options', 'addonly' ) . '</a>'
				),
				'id'    => 'addonly_settings',
			),
			array(
				'title'   => __( 'Prices in the cart', 'addonly' ),
				'desc'    => __( 'Show each option\'s price next to it in the cart, checkout and order.', 'addonly' ),
				'id'      => 'addonly_show_prices_in_cart',
				'type'    => 'checkbox',
				'default' => 'yes',
			),
			array(
				'title'   => __( 'Remove data on delete', 'addonly' ),
				'desc'    => __( 'When the plugin is deleted, also delete option groups and these settings. Orders keep their values.', 'addonly' ),
				'id'      => 'addonly_delete_data',
				'type'    => 'checkbox',
				'default' => 'no',
			),
			array(
				'type' => 'sectionend',
				'id'   => 'addonly_settings',
			),
		);
	}

	/**
	 * Settings link on the Plugins screen.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function link( $links ) {
		$links[] = sprintf( '<a href="%1$s">%2$s</a>', esc_url( admin_url( 'admin.php?page=wc-settings&tab=products&section=addonly' ) ), esc_html__( 'Settings', 'addonly' ) );
		return $links;
	}
}
