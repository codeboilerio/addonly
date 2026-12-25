<?php
/**
 * Codeboiler UI kit inside WordPress and WooCommerce screens: loads the kit only where Addonly draws something, and
 * gives the page header, support line and on/off switch markup. Addonly Pro reuses these for its own pages and boxes.
 *
 * @package Addonly
 */

namespace Addonly;

defined( 'ABSPATH' ) || exit;

/**
 * Kit helpers.
 */
class Kit {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	/**
	 * Kit stylesheet and our box styles. Pro calls this for its own pages.
	 */
	public static function enqueue() {
		wp_enqueue_style( 'addonly-cb-ui', ADDONLY_URL . 'assets/codeboiler-ui/codeboiler-ui.css', array(), ADDONLY_VERSION );
		wp_enqueue_style( 'addonly-boxes', ADDONLY_URL . 'assets/admin/boxes.css', array( 'addonly-cb-ui' ), ADDONLY_VERSION );
	}

	/**
	 * Product edit, order edit and our settings section: the kit, nothing else.
	 */
	public static function assets() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen ) {
			return;
		}
		$order_screen = function_exists( 'wc_get_page_screen_id' ) ? wc_get_page_screen_id( 'shop-order' ) : 'shop_order';
		$settings     = 'woocommerce_page_wc-settings' === $screen->id
			&& isset( $_GET['tab'], $_GET['section'] ) && 'products' === $_GET['tab'] && 'addonly' === $_GET['section']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- screen check only.
		if ( 'product' === $screen->id || in_array( $screen->id, array( $order_screen, 'shop_order' ), true ) || $settings ) {
			self::enqueue();
		}
	}

	/**
	 * Page header for a screen we own.
	 *
	 * @param string $eyebrow Product name.
	 * @param string $title   Title.
	 * @param string $desc    One line saying what the screen is for.
	 * @param string $action  Main action markup (already escaped), or empty.
	 */
	public static function header( $eyebrow, $title, $desc, $action = '' ) {
		echo '<header class="cb-pagehead addonly-head"><div><span class="cb-eyebrow">' . esc_html( $eyebrow ) . '</span><h1 class="cb-h1">' . esc_html( $title ) . '</h1><p>' . esc_html( $desc ) . '</p></div>';
		if ( '' !== $action ) {
			echo '<div class="cb-row">' . wp_kses_post( $action ) . '</div>';
		}
		echo '</header>';
	}

	/**
	 * Support line at the foot of a page.
	 */
	public static function support() {
		echo '<p class="cb-muted addonly-support">' . esc_html__( 'Questions or a problem?', 'addonly' ) . ' <a href="mailto:support@codeboiler.io">' . esc_html__( 'Email Codeboiler support', 'addonly' ) . '</a></p>';
	}

	/**
	 * On/off switch that posts "yes" when on.
	 *
	 * @param array $a id, label, checked, hint, name.
	 */
	public static function toggle( array $a ) {
		$a = wp_parse_args(
			$a,
			array(
				'checked' => false,
				'hint'    => '',
				'name'    => $a['id'],
			)
		);
		echo '<div class="addonly-kit-field ' . esc_attr( $a['id'] . '_field' ) . '"><label class="cb-switch"><input type="checkbox" role="switch" id="' . esc_attr( $a['id'] ) . '" name="' . esc_attr( $a['name'] ) . '" value="yes"' . checked( $a['checked'], true, false ) . '><span>' . esc_html( $a['label'] );
		if ( '' !== $a['hint'] ) {
			echo '<small>' . esc_html( $a['hint'] ) . '</small>';
		}
		echo '</span></label></div>';
	}
}
