<?php
/**
 * WooCommerce Block Product Gallery adapter.
 *
 * @package VariaMedia\Integrations
 */

declare( strict_types=1 );

namespace VariaMedia\Integrations;

use VariaMedia\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Progressive integration for WooCommerce's Product Gallery block (FSE themes).
 */
final class BlockGalleryAdapter implements AdapterInterface {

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
		return 'block-gallery';
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_label(): string {
		return __( 'WooCommerce Product Gallery Block', 'variamedia' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_support_status(): string {
		return __( 'Experimental — awaiting live WC 11.1 block Interactivity API verification', 'variamedia' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function is_applicable(): bool {
		return function_exists( 'wp_is_block_theme' ) && wp_is_block_theme();
	}

	/**
	 * {@inheritDoc}
	 */
	public function enqueue_assets(): void {
		wp_enqueue_script(
			'variamedia-adapter-block-gallery',
			VARIAMEDIA_URL . 'assets/js/adapters/block-gallery.js',
			array( 'variamedia-media-engine' ),
			VARIAMEDIA_VERSION,
			true
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_config(): array {
		return array(
			'selector'   => '.wc-block-product-gallery',
			'priority'   => 25,
			'diagnostic' => (bool) $this->settings->get( 'diagnostic_mode', false ),
		);
	}
}
