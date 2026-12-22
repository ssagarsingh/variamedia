<?php
/**
 * Crocoblock JetProductGallery adapter.
 *
 * @package VariaMedia\Integrations
 */

declare( strict_types=1 );

namespace VariaMedia\Integrations;

use VariaMedia\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Integrates with JetProductGallery layouts (Slider, Grid, Modern, Anchor Navigation).
 */
final class JetProductGalleryAdapter implements AdapterInterface {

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
		return 'jet-product-gallery';
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_label(): string {
		return __( 'JetProductGallery (Crocoblock)', 'variamedia' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_support_status(): string {
		return __( 'Experimental — awaiting live 4-layout source verification', 'variamedia' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function is_applicable(): bool {
		return class_exists( 'Jet_Gallery' ) || defined( 'JET_GALLERY_VERSION' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function enqueue_assets(): void {
		wp_enqueue_script(
			'variamedia-adapter-jet',
			VARIAMEDIA_URL . 'assets/js/adapters/jet-product-gallery.js',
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
			'selector'   => '.jet-woo-product-gallery, .jet-product-gallery',
			'priority'   => 40,
			'diagnostic' => (bool) $this->settings->get( 'diagnostic_mode', false ),
		);
	}
}
