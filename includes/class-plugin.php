<?php
/**
 * Boots the plugin once WooCommerce is loaded.
 *
 * @package Addonly
 */

namespace Addonly;

defined( 'ABSPATH' ) || exit;

/**
 * Plugin.
 */
final class Plugin {

	/**
	 * Instance.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Boot.
	 *
	 * @return Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', array( $this, 'needs_woocommerce' ) );
			return;
		}
		Groups::init();
		Uploads::init();
		Frontend::init();
		Cart::init();
		if ( is_admin() ) {
			Kit::init();
			Admin::init();
			Product_Tab::init();
			Settings::init();
		}

		/**
		 * Fires when Addonly has loaded. Add-ons hook in here.
		 */
		do_action( 'addonly_loaded' );
	}

	/**
	 * Notice when WooCommerce is missing.
	 */
	public function needs_woocommerce() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-error"><p>' . esc_html__( 'Addonly needs WooCommerce. Install and activate WooCommerce to use it.', 'addonly' ) . '</p></div>';
	}
}
