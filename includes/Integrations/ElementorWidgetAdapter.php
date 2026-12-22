<?php
/**
 * VariaMedia self-contained Elementor Widget adapter.
 *
 * @package VariaMedia\Integrations
 */

declare( strict_types=1 );

namespace VariaMedia\Integrations;

use VariaMedia\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Supports VariaMedia's own Elementor widget & shortcode fallback gallery.
 */
final class ElementorWidgetAdapter implements AdapterInterface {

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
		return 'variamedia-widget';
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_label(): string {
		return __( 'VariaMedia Gallery Widget / Shortcode', 'variamedia' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_support_status(): string {
		return __( 'Built-in fallback — self-contained gallery engine', 'variamedia' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function is_applicable(): bool {
		return true;
	}

	/**
	 * {@inheritDoc}
	 */
	public function enqueue_assets(): void {
		wp_enqueue_script(
			'variamedia-adapter-widget',
			VARIAMEDIA_URL . 'assets/js/adapters/variamedia-widget.js',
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
			'selector'   => '.variamedia-gallery',
			'priority'   => 100,
			'diagnostic' => (bool) $this->settings->get( 'diagnostic_mode', false ),
		);
	}
}
