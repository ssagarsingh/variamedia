<?php
/**
 * Conditional frontend asset loader.
 *
 * @package VariaMedia\Frontend
 */

declare( strict_types=1 );

namespace VariaMedia\Frontend;

use VariaMedia\Core\Settings;
use VariaMedia\Integrations\AdapterRegistry;
use VariaMedia\Media\MediaManager;

defined( 'ABSPATH' ) || exit;

/**
 * Enqueues VariaMedia scripts, styles, and only applicable adapters.
 */
final class Assets {

	/**
	 * Settings service.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Adapter registry.
	 *
	 * @var AdapterRegistry
	 */
	private $registry;

	/**
	 * Media manager.
	 *
	 * @var MediaManager
	 */
	private $media_manager;

	/**
	 * Whether assets have been enqueued in this request.
	 *
	 * @var bool
	 */
	private $enqueued = false;

	/**
	 * Constructor.
	 *
	 * @param Settings        $settings      Settings service.
	 * @param AdapterRegistry $registry      Adapter registry.
	 * @param MediaManager    $media_manager Media manager.
	 */
	public function __construct( Settings $settings, AdapterRegistry $registry, MediaManager $media_manager ) {
		$this->settings      = $settings;
		$this->registry      = $registry;
		$this->media_manager = $media_manager;
	}

	/**
	 * Register frontend hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'wp_enqueue_scripts', array( $this, 'maybe_enqueue' ), 30 );
	}

	/**
	 * Conditionally enqueue assets on product pages.
	 *
	 * @return void
	 */
	public function maybe_enqueue(): void {
		if ( ! is_product() ) {
			return;
		}

		global $post;
		$product = $post instanceof \WP_Post ? wc_get_product( $post->ID ) : null;
		$this->enqueue( $product instanceof \WC_Product ? $product : null );
	}

	/**
	 * Enqueue core frontend engine and applicable adapter scripts.
	 *
	 * @param \WC_Product|null $product Optional current product.
	 * @return void
	 */
	public function enqueue( ?\WC_Product $product = null ): void {
		if ( $this->enqueued ) {
			return;
		}
		$this->enqueued = true;

		wp_enqueue_style(
			'variamedia-frontend',
			VARIAMEDIA_URL . 'assets/css/frontend.css',
			array(),
			VARIAMEDIA_VERSION
		);

		wp_enqueue_script(
			'variamedia-media-engine',
			VARIAMEDIA_URL . 'assets/js/media-engine.js',
			array( 'jquery' ),
			VARIAMEDIA_VERSION,
			true
		);

		$adapter_configs = array();
		$applicable      = $this->registry->get_applicable();

		foreach ( $applicable as $adapter ) {
			$adapter->enqueue_assets();
			$adapter_configs[ $adapter->get_id() ] = $adapter->get_config();
		}

		$default_media = null !== $product ? $this->media_manager->get_product_default_media( $product ) : array();

		$config = array(
			'version'              => VARIAMEDIA_VERSION,
			'productId'            => null !== $product ? $product->get_id() : 0,
			'defaultMedia'         => $default_media,
			'autoplayMuted'        => (bool) $this->settings->get( 'autoplay_muted', false ),
			'respectReducedMotion' => (bool) $this->settings->get( 'respect_reduced_motion', true ),
			'youtubeNoCookie'      => (bool) $this->settings->get( 'youtube_nocookie', true ),
			'diagnosticMode'       => (bool) $this->settings->get( 'diagnostic_mode', false ) && current_user_can( 'manage_woocommerce' ),
			'adapters'             => $adapter_configs,
			'i18n'                 => array(
				'playVideo'      => __( 'Play video', 'variamedia' ),
				'closeLightbox'  => __( 'Close gallery viewer', 'variamedia' ),
				'prevSlide'      => __( 'Previous item', 'variamedia' ),
				'nextSlide'      => __( 'Next item', 'variamedia' ),
				'videoError'     => __( 'Unable to load this video right now.', 'variamedia' ),
				'galleryUpdated' => __( 'Product gallery updated.', 'variamedia' ),
				'galleryReset'   => __( 'Product gallery reset to default.', 'variamedia' ),
			),
		);

		wp_add_inline_script(
			'variamedia-media-engine',
			'window.variamediaConfig = ' . wp_json_encode( $config ) . ';',
			'before'
		);
	}
}
