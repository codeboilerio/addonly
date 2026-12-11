<?php
/**
 * Plugin Name:       Addonly – Product Options & Add-Ons for WooCommerce
 * Plugin URI:        https://codeboiler.io/wordpress/addonly/
 * Description:       Extra product fields with add-on prices: text, select, radio, checkbox, number, date, file upload and swatches, with conditional logic. Shown in the cart, checkout, orders and emails.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            Codeboiler
 * Author URI:        https://codeboiler.io
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       addonly
 * Domain Path:       /languages
 * WC requires at least: 9.0
 * WC tested up to:   11.3
 *
 * @package Addonly
 */

defined( 'ABSPATH' ) || exit;

define( 'ADDONLY_VERSION', '0.1.0' );
define( 'ADDONLY_FILE', __FILE__ );
define( 'ADDONLY_DIR', plugin_dir_path( __FILE__ ) );
define( 'ADDONLY_URL', plugin_dir_url( __FILE__ ) );

require_once ADDONLY_DIR . 'includes/class-field-types.php';
require_once ADDONLY_DIR . 'includes/class-schema.php';
require_once ADDONLY_DIR . 'includes/class-conditions.php';
require_once ADDONLY_DIR . 'includes/class-pricing.php';
require_once ADDONLY_DIR . 'includes/class-groups.php';
require_once ADDONLY_DIR . 'includes/class-uploads.php';
require_once ADDONLY_DIR . 'includes/class-frontend.php';
require_once ADDONLY_DIR . 'includes/class-cart.php';
require_once ADDONLY_DIR . 'includes/class-admin.php';
require_once ADDONLY_DIR . 'includes/class-product-tab.php';
require_once ADDONLY_DIR . 'includes/class-settings.php';
require_once ADDONLY_DIR . 'includes/class-plugin.php';

// Declare compatibility with HPOS and the cart and checkout blocks.
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
);

add_action( 'plugins_loaded', array( \Addonly\Plugin::class, 'instance' ) );
