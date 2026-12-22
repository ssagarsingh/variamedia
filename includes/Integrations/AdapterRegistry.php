<?php
/**
 * Registry managing PHP gallery integration adapters.
 *
 * @package VariaMedia\Integrations
 */

declare( strict_types=1 );

namespace VariaMedia\Integrations;

use VariaMedia\Core\Settings;
use VariaMedia\Integrations\Elementor\VariaMediaGalleryWidget;

defined( 'ABSPATH' ) || exit;

/**
 * Registers, filters, and resolves applicable gallery adapters.
 */
final class AdapterRegistry {

	/**
	 * Settings service.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Registered adapters keyed by ID.
	 *
	 * @var array<string, AdapterInterface>
	 */
	private $adapters = array();

	/**
	 * Constructor.
	 *
	 * @param Settings $settings Settings service.
	 */
	public function __construct( Settings $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Register an adapter instance.
	 *
	 * @param AdapterInterface $adapter Adapter instance.
	 * @return void
	 */
	public function register( AdapterInterface $adapter ): void {
		$this->adapters[ $adapter->get_id() ] = $adapter;
	}

	/**
	 * Return all registered adapters.
	 *
	 * @return array<string, AdapterInterface>
	 */
	public function all(): array {
		return $this->adapters;
	}

	/**
	 * Return enabled adapters applicable to the current request.
	 *
	 * @return array<string, AdapterInterface>
	 */
	public function get_applicable(): array {
		$applicable = array();
		foreach ( $this->adapters as $id => $adapter ) {
			if ( ! $this->settings->is_adapter_enabled( $id ) ) {
				continue;
			}
			if ( $adapter->is_applicable() ) {
				$applicable[ $id ] = $adapter;
			}
		}

		return $applicable;
	}

	/**
	 * Register VariaMedia's Elementor widget when Elementor is active.
	 *
	 * @param object $widgets_manager Elementor widgets manager instance.
	 * @return void
	 */
	public function register_elementor_widget( $widgets_manager ): void {
		if ( ! $this->settings->is_adapter_enabled( 'variamedia-widget' ) ) {
			return;
		}
		if ( ! class_exists( '\Elementor\Widget_Base' ) || ! is_object( $widgets_manager ) || ! method_exists( $widgets_manager, 'register' ) ) {
			return;
		}

		$widgets_manager->register( new VariaMediaGalleryWidget() );
	}
}
