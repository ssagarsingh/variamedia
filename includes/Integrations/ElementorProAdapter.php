<?php
/**
 * Elementor Pro Product Images widget adapter.
 *
 * @package VariaMedia\Integrations
 */

declare( strict_types=1 );

namespace VariaMedia\Integrations;

use VariaMedia\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Integrates with Elementor Pro's Product Images Theme Builder widget.
 */
final class ElementorProAdapter implements AdapterInterface {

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
		return 'elementor-pro';
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_label(): string {
		return __( 'Elementor Pro Product Images', 'variamedia' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_support_status(): string {
		return __( 'Experimental — awaiting live Elementor Pro source verification', 'variamedia' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function is_applicable(): bool {
		return defined( 'ELEMENTOR_PRO_VERSION' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function enqueue_assets(): void {
		wp_enqueue_script(
			'variamedia-adapter-elementor-pro',
			VARIAMEDIA_URL . 'assets/js/adapters/elementor-pro.js',
			array( 'jquery', 'variamedia-media-engine', 'variamedia-adapter-classic' ),
			VARIAMEDIA_VERSION,
			true
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_config(): array {
		return array(
			'selector'   => '.elementor-widget-woocommerce-product-images .woocommerce-product-gallery',
			'priority'   => 30,
			'diagnostic' => (bool) $this->settings->get( 'diagnostic_mode', false ),
		);
	}
}
