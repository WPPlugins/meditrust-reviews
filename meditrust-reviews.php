<?php
/**
 * Plugin Name:       Meditrust Reviews
 * Plugin URI:        https://meditrust.io/
 * Description:       Send a satisfaction survey after each WooCommerce order and show your Google reviews on your site with Meditrust.
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Meditrust
 * Author URI:        https://meditrust.io/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       meditrust-reviews
 * Domain Path:       /languages
 * WC requires at least: 6.0
 * WC tested up to:   11.3
 *
 * @package Meditrust
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MEDITRUST_VERSION', '1.0.0' );
define( 'MEDITRUST_PLUGIN_FILE', __FILE__ );
define( 'MEDITRUST_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'MEDITRUST_API_BASE', 'https://meditrust.io/app/' );

require_once plugin_dir_path( __FILE__ ) . 'includes/class-meditrust-helper.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-meditrust-admin.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-meditrust-capture.php';

register_activation_hook( __FILE__, 'meditrust_activate' );

/**
 * Ensure persistent options exist on activation.
 *
 * @return void
 */
function meditrust_activate() {
	add_option( 'meditrust_private_key', '' );
	add_option( 'meditrust_user_id', 0 );
	add_option( 'meditrust_order_status', '' );
}

/**
 * Declare compatibility with WooCommerce High-Performance Order Storage.
 *
 * @return void
 */
function meditrust_declare_wc_compatibility() {
	if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
	}
}
add_action( 'before_woocommerce_init', 'meditrust_declare_wc_compatibility' );

/**
 * Load the plugin translations bundled in /languages.
 *
 * @return void
 */
function meditrust_load_textdomain() {
	load_plugin_textdomain( 'meditrust-reviews', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}
add_action( 'init', 'meditrust_load_textdomain' );

/**
 * Start the plugin once all plugins are loaded.
 *
 * @return void
 */
function meditrust_plugin_init() {
	if ( is_admin() ) {
		new Meditrust_Admin();
	}
	new Meditrust_Capture();
}
add_action( 'plugins_loaded', 'meditrust_plugin_init' );
