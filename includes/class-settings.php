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
		add_action( 'woocommerce_admin_field_addonly_head', array( __CLASS__, 'field_head' ) );
		add_action( 'woocommerce_admin_field_addonly_switch', array( __CLASS__, 'field_switch' ) );
		add_action( 'woocommerce_admin_field_addonly_end', array( __CLASS__, 'field_end' ) );
		foreach ( array( 'addonly_show_prices_in_cart', 'addonly_delete_data' ) as $id ) {
			add_filter( 'woocommerce_admin_settings_sanitize_option_' . $id, array( __CLASS__, 'sanitize_switch' ), 10, 3 );
		}
	}

	/**
	 * Section start: our own box inside WooCommerce's settings form, with a title and one line.
	 *
	 * @param array $f Field.
	 */
	public static function field_head( $f ) {
		echo '<div class="cb addonly-settings" data-theme="light"><div class="cb-card addonly-settings__card"><h2 class="cb-h2">' . esc_html( $f['title'] ) . '</h2>';
		echo '<p class="cb-muted">' . wp_kses_post( $f['desc'] ) . '</p>';
	}

	/**
	 * On/off setting stored as "yes" or "no", as WooCommerce checkboxes are.
	 *
	 * @param array $f Field.
	 */
	public static function field_switch( $f ) {
		Kit::toggle(
			array(
				'id'      => $f['id'],
				'label'   => $f['title'],
				'hint'    => $f['desc'],
				'checked' => 'yes' === get_option( $f['id'], $f['default'] ),
			)
		);
	}

	/**
	 * Section end.
	 */
	public static function field_end() {
		echo '</div>';
		Kit::support();
		echo '</div>';
	}

	/**
	 * Unticked switches post nothing: store "no", like WooCommerce's own checkboxes.
	 *
	 * @param mixed $value     Cleaned value.
	 * @param array $option    Field.
	 * @param mixed $raw_value Posted value.
	 * @return string
	 */
	public static function sanitize_switch( $value, $option, $raw_value ) {
		return 'yes' === $raw_value ? 'yes' : 'no';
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
				'type'  => 'addonly_head',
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
				'type'    => 'addonly_switch',
				'default' => 'yes',
			),
			array(
				'title'   => __( 'Remove data on delete', 'addonly' ),
				'desc'    => __( 'When the plugin is deleted, also delete option groups and these settings. Orders keep their values.', 'addonly' ),
				'id'      => 'addonly_delete_data',
				'type'    => 'addonly_switch',
				'default' => 'no',
			),
			array(
				'type' => 'addonly_end',
				'id'   => 'addonly_settings_end',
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
