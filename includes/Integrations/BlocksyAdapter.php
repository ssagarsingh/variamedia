<?php
/**
 * Blocksy theme Flexy gallery adapter.
 *
 * @package VariaMedia\Integrations
 */

declare( strict_types=1 );

namespace VariaMedia\Integrations;

use VariaMedia\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Integrates with Blocksy's .ct-product-gallery-container / Flexy gallery.
 */
final class BlocksyAdapter implements AdapterInterface {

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
		return 'blocksy';
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_label(): string {
		return __( 'Blocksy Theme (Flexy Gallery)', 'variamedia' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_support_status(): string {
		return __( 'Experimental — awaiting live Blocksy Flexy source verification', 'variamedia' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function is_applicable(): bool {
		$theme = wp_get_theme();
		return 'blocksy' === strtolower( (string) $theme->get_template() ) || 'blocksy' === strtolower( (string) $theme->get_stylesheet() );
	}

	/**
	 * {@inheritDoc}
	 */
	public function enqueue_assets(): void {
		wp_enqueue_script(
			'variamedia-adapter-blocksy',
			VARIAMEDIA_URL . 'assets/js/adapters/blocksy.js',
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
			'selector'   => '.ct-product-gallery-container',
			'priority'   => 35,
			'diagnostic' => (bool) $this->settings->get( 'diagnostic_mode', false ),
		);
	}
}
