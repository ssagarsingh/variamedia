<?php
/**
 * Plugin Name:       VariaMedia – Variation Gallery and Video for WooCommerce
 * Plugin URI:        https://example.com/variamedia
 * Description:       Lightweight, secure variation gallery video support and cross-builder compatibility extending WooCommerce's native variation galleries.
 * Version:           1.0.0-alpha.1
 * Requires at least: 7.0
 * Requires PHP:      7.4
 * WC requires at least: 11.1
 * Author:            VariaMedia
 * Text Domain:       variamedia
 * Domain Path:       /languages
 *
 * @package VariaMedia
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'VARIAMEDIA_VERSION', '1.0.0-alpha.1' );
define( 'VARIAMEDIA_DB_VERSION', '1.0.0' );
define( 'VARIAMEDIA_FILE', __FILE__ );
define( 'VARIAMEDIA_PATH', plugin_dir_path( __FILE__ ) );
define( 'VARIAMEDIA_URL', plugin_dir_url( __FILE__ ) );
define( 'VARIAMEDIA_BASENAME', plugin_basename( __FILE__ ) );

require_once VARIAMEDIA_PATH . 'includes/Core/Autoloader.php';
\VariaMedia\Core\Autoloader::register( 'VariaMedia\\', VARIAMEDIA_PATH . 'includes/' );

// Declare WooCommerce High-Performance Order Storage (HPOS) compatibility early.
add_action( 'before_woocommerce_init', array( \VariaMedia\Core\HposCompatibility::class, 'declare' ) );

register_activation_hook( __FILE__, array( \VariaMedia\Core\Migration::class, 'activate' ) );
register_deactivation_hook( __FILE__, array( \VariaMedia\Core\Migration::class, 'deactivate' ) );

/**
 * Retrieve the shared VariaMedia plugin instance.
 *
 * @return \VariaMedia\Core\Plugin
 */
function variamedia(): \VariaMedia\Core\Plugin {
	return \VariaMedia\Core\Plugin::instance();
}

/**
 * Bootstrap VariaMedia once plugins are loaded.
 *
 * @return void
 */
function variamedia_bootstrap(): void {
	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action(
			'admin_notices',
			static function (): void {
				if ( ! current_user_can( 'activate_plugins' ) ) {
					return;
				}
				echo '<div class="notice notice-error"><p>'
					. esc_html__( 'VariaMedia requires WooCommerce to be installed and active.', 'variamedia' )
					. '</p></div>';
			}
		);
		return;
	}

	variamedia()->init();
}
add_action( 'plugins_loaded', 'variamedia_bootstrap', 20 );
