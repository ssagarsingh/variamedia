<?php
/**
 * Builds compact, re-entrancy-safe frontend media payloads.
 *
 * @package VariaMedia\Media
 */

declare( strict_types=1 );

namespace VariaMedia\Media;

use VariaMedia\Core\ReentrancyGuard;
use VariaMedia\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Attaches structured VariaMedia payload data to WooCommerce variation objects.
 */
final class PayloadBuilder {

	/**
	 * Media manager.
	 *
	 * @var MediaManager
	 */
	private $media_manager;

	/**
	 * Settings service.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Constructor.
	 *
	 * @param MediaManager $media_manager Media manager.
	 * @param Settings     $settings      Settings service.
	 */
	public function __construct( MediaManager $media_manager, Settings $settings ) {
		$this->media_manager = $media_manager;
		$this->settings      = $settings;
	}

	/**
	 * Build payload array for a variation safely (guarded against WC #68399 recursion).
	 *
	 * @param \WC_Product_Variation $variation Variation instance.
	 * @param \WC_Product|null      $parent    Optional parent product.
	 * @return array<string, mixed>
	 */
	public function build_for_variation( \WC_Product_Variation $variation, ?\WC_Product $parent = null ): array {
		$variation_id = $variation->get_id();

		return (array) ReentrancyGuard::run(
			'payload_variation_' . $variation_id,
			function () use ( $variation, $parent, $variation_id ): array {
				$media      = $this->media_manager->get_variation_media( $variation, $parent );
				$has_videos = false;

				foreach ( $media as $item ) {
					if ( isset( $item['type'] ) && 'video' === $item['type'] ) {
						$has_videos = true;
						break;
					}
				}

				return array(
					'version'      => 1,
					'variation_id' => $variation_id,
					'has_videos'   => $has_videos,
					'media'        => $media,
					'autoplay'     => (bool) $this->settings->get( 'autoplay_muted', false ),
				);
			},
			array(
				'version'      => 1,
				'variation_id' => $variation_id,
				'has_videos'   => false,
				'media'        => array(),
				'autoplay'     => false,
			)
		);
	}
}
