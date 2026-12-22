<?php
/**
 * Shortcode rendering VariaMedia's self-contained fallback gallery.
 *
 * Usage: [variamedia_gallery product_id="123"]
 *
 * @package VariaMedia\Frontend
 */

declare( strict_types=1 );

namespace VariaMedia\Frontend;

use VariaMedia\Integrations\AdapterRegistry;
use VariaMedia\Media\MediaManager;

defined( 'ABSPATH' ) || exit;

/**
 * Provides the [variamedia_gallery] shortcode fallback.
 */
final class Shortcode {

	/**
	 * Media manager.
	 *
	 * @var MediaManager
	 */
	private $media_manager;

	/**
	 * Adapter registry.
	 *
	 * @var AdapterRegistry
	 */
	private $registry;

	/**
	 * Constructor.
	 *
	 * @param MediaManager    $media_manager Media manager.
	 * @param AdapterRegistry $registry      Adapter registry.
	 */
	public function __construct( MediaManager $media_manager, AdapterRegistry $registry ) {
		$this->media_manager = $media_manager;
		$this->registry      = $registry;
	}

	/**
	 * Register shortcode.
	 *
	 * @return void
	 */
	public function register(): void {
		add_shortcode( 'variamedia_gallery', array( $this, 'render' ) );
	}

	/**
	 * Render self-contained gallery markup.
	 *
	 * @param array<string, mixed>|string $atts Shortcode attributes.
	 * @return string
	 */
	public function render( $atts ): string {
		$atts = shortcode_atts(
			array(
				'product_id' => 0,
			),
			is_array( $atts ) ? $atts : array(),
			'variamedia_gallery'
		);

		$product_id = absint( $atts['product_id'] );
		if ( 0 === $product_id ) {
			global $product;
			if ( $product instanceof \WC_Product ) {
				$product_id = $product->get_id();
			} else {
				$product_id = (int) get_the_ID();
			}
		}

		$wc_product = $product_id > 0 ? wc_get_product( $product_id ) : null;
		if ( ! $wc_product instanceof \WC_Product ) {
			return '';
		}

		// Ensure core and widget adapter assets are loaded even outside single product pages.
		wp_enqueue_style( 'variamedia-frontend', VARIAMEDIA_URL . 'assets/css/frontend.css', array(), VARIAMEDIA_VERSION );
		wp_enqueue_script( 'variamedia-media-engine', VARIAMEDIA_URL . 'assets/js/media-engine.js', array( 'jquery' ), VARIAMEDIA_VERSION, true );
		wp_enqueue_script( 'variamedia-adapter-widget', VARIAMEDIA_URL . 'assets/js/adapters/variamedia-widget.js', array( 'variamedia-media-engine' ), VARIAMEDIA_VERSION, true );

		$media = $this->media_manager->get_product_default_media( $wc_product );

		ob_start();
		$template = VARIAMEDIA_PATH . 'templates/gallery.php';
		if ( is_readable( $template ) ) {
			$variamedia_product = $wc_product;
			$variamedia_media   = $media;
			include $template;
		}
		return (string) ob_get_clean();
	}
}
