<?php
/**
 * WooCommerce Classic Product Gallery adapter.
 *
 * @package VariaMedia\Integrations
 */

declare( strict_types=1 );

namespace VariaMedia\Integrations;

use VariaMedia\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Primary adapter for WooCommerce's standard .woocommerce-product-gallery markup.
 */
final class ClassicGalleryAdapter implements AdapterInterface {

	/**
	 * Settings service.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Constructor.
	 *
	 * @param Settings $settings Settings service.
	 */
	public function __construct( Settings $settings ) {
		$this->settings = $settings;
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_id(): string {
		return 'classic';
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_label(): string {
		return __( 'WooCommerce Classic Gallery', 'variamedia' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_support_status(): string {
		return __( 'Prototype — pending live WC 11.1 runtime test', 'variamedia' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function is_applicable(): bool {
		return function_exists( 'is_product' ) && is_product();
	}

	/**
	 * {@inheritDoc}
	 */
	public function enqueue_assets(): void {
		wp_enqueue_script(
			'variamedia-adapter-classic',
			VARIAMEDIA_URL . 'assets/js/adapters/classic.js',
			array( 'jquery', 'variamedia-media-engine' ),
			VARIAMEDIA_VERSION,
			true
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_config(): array {
		return array(
			'selector'   => '.woocommerce-product-gallery',
			'zoom'       => current_theme_supports( 'wc-product-gallery-zoom' ),
			'lightbox'   => current_theme_supports( 'wc-product-gallery-lightbox' ),
			'slider'     => current_theme_supports( 'wc-product-gallery-slider' ),
			'priority'   => 10,
			'diagnostic' => (bool) $this->settings->get( 'diagnostic_mode', false ),
		);
	}
}
