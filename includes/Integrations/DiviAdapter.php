<?php
/**
 * Divi 4 (and guarded Divi 5 detection) Woo Product Images adapter.
 *
 * @package VariaMedia\Integrations
 */

declare( strict_types=1 );

namespace VariaMedia\Integrations;

use VariaMedia\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Integrates safely with Divi 4 .et_pb_wc_images while leaving unknown Divi 5 markup untouched.
 */
final class DiviAdapter implements AdapterInterface {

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
		return 'divi';
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_label(): string {
		return __( 'Divi 4 / Divi 5 Woo Product Images', 'variamedia' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_support_status(): string {
		return __( 'Experimental — Divi 4 FlexSlider guarded; Divi 5 awaits live source verification', 'variamedia' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function is_applicable(): bool {
		$theme = wp_get_theme();
		return 'divi' === strtolower( (string) $theme->get_template() ) || defined( 'ET_BUILDER_VERSION' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function enqueue_assets(): void {
		wp_enqueue_script(
			'variamedia-adapter-divi',
			VARIAMEDIA_URL . 'assets/js/adapters/divi.js',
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
			'selector'   => '.et_pb_wc_images .woocommerce-product-gallery',
			'priority'   => 32,
			'diagnostic' => (bool) $this->settings->get( 'diagnostic_mode', false ),
		);
	}
}
