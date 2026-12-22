<?php
/**
 * Independent Media Engine.
 *
 * Reconciles WooCommerce's native variation gallery images with VariaMedia
 * video records and ordering manifests without duplicating image ownership.
 *
 * @package VariaMedia\Media
 */

declare( strict_types=1 );

namespace VariaMedia\Media;

use VariaMedia\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Resolves ordered media arrays for variations and parent products.
 */
final class MediaManager {

	/**
	 * Media repository.
	 *
	 * @var MediaRepository
	 */
	private $repository;

	/**
	 * Video provider.
	 *
	 * @var VideoProvider
	 */
	private $video_provider;

	/**
	 * Settings service.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Per-request in-memory cache keyed by product/variation ID.
	 *
	 * @var array<string, array<int, array<string, mixed>>>
	 */
	private $cache = array();

	/**
	 * Constructor.
	 *
	 * @param MediaRepository $repository     Media repository.
	 * @param VideoProvider   $video_provider Video provider.
	 * @param Settings        $settings       Plugin settings.
	 */
	public function __construct( MediaRepository $repository, VideoProvider $video_provider, Settings $settings ) {
		$this->repository     = $repository;
		$this->video_provider = $video_provider;
		$this->settings       = $settings;
	}

	/**
	 * Retrieve resolved, ordered media items for a variation.
	 *
	 * @param \WC_Product_Variation|int $variation Variation object or ID.
	 * @param \WC_Product|null          $parent    Optional parent product object.
	 * @return array<int, array<string, mixed>>
	 */
	public function get_variation_media( $variation, ?\WC_Product $parent = null ): array {
		if ( is_numeric( $variation ) ) {
			$variation = wc_get_product( (int) $variation );
		}

		if ( ! $variation instanceof \WC_Product_Variation ) {
			return array();
		}

		$variation_id = $variation->get_id();
		$cache_key    = 'variation:' . $variation_id;
		if ( isset( $this->cache[ $cache_key ] ) ) {
			return $this->cache[ $cache_key ];
		}

		$image_ids = $this->get_native_variation_image_ids( $variation );
		$videos    = $this->repository->get_videos( $variation_id );
		$order     = $this->repository->get_order( $variation_id );

		$items_by_key = array();
		$default_keys = array();

		foreach ( $image_ids as $image_id ) {
			$item = $this->resolve_image( $image_id );
			if ( null !== $item ) {
				$items_by_key[ $item['key'] ] = $item;
				$default_keys[]                = $item['key'];
			}
		}

		foreach ( $videos as $record ) {
			$item = $this->video_provider->resolve( $record );
			if ( null !== $item ) {
				$items_by_key[ $item['key'] ] = $item;
				$default_keys[]                = $item['key'];
			}
		}

		// Handle empty variation fallback policy.
		if ( empty( $items_by_key ) ) {
			$fallback_mode = (string) $this->settings->get( 'empty_variation_fallback', 'parent' );
			if ( 'parent' === $fallback_mode ) {
				if ( null === $parent ) {
					$parent_obj = wc_get_product( $variation->get_parent_id() );
					$parent     = $parent_obj instanceof \WC_Product ? $parent_obj : null;
				}
				$resolved                  = null !== $parent ? $this->get_product_default_media( $parent ) : array();
				$this->cache[ $cache_key ] = $resolved;
				return $resolved;
			}

			$this->cache[ $cache_key ] = array();
			return array();
		}

		$ordered = $this->reconcile_order( $items_by_key, $default_keys, $order );

		/**
		 * Filter resolved media items for a product variation.
		 *
		 * @param array<int, array<string, mixed>> $ordered   Ordered media items.
		 * @param \WC_Product_Variation            $variation Variation instance.
		 * @param \WC_Product|null                 $parent    Parent product instance.
		 */
		$ordered = apply_filters( 'variamedia_variation_media', $ordered, $variation, $parent );
		if ( ! is_array( $ordered ) ) {
			$ordered = array();
		}

		$this->cache[ $cache_key ] = array_values( $ordered );
		return $this->cache[ $cache_key ];
	}

	/**
	 * Retrieve default gallery media items for a parent product.
	 *
	 * @param \WC_Product|int $product Product object or ID.
	 * @return array<int, array<string, mixed>>
	 */
	public function get_product_default_media( $product ): array {
		if ( is_numeric( $product ) ) {
			$product = wc_get_product( (int) $product );
		}

		if ( ! $product instanceof \WC_Product ) {
			return array();
		}

		$cache_key = 'product:' . $product->get_id();
		if ( isset( $this->cache[ $cache_key ] ) ) {
			return $this->cache[ $cache_key ];
		}

		$image_ids = array();
		$featured  = (int) $product->get_image_id();
		if ( $featured > 0 ) {
			$image_ids[] = $featured;
		}

		foreach ( $product->get_gallery_image_ids() as $gid ) {
			$gid = (int) $gid;
			if ( $gid > 0 && ! in_array( $gid, $image_ids, true ) ) {
				$image_ids[] = $gid;
			}
		}

		$items = array();
		foreach ( $image_ids as $image_id ) {
			$item = $this->resolve_image( $image_id );
			if ( null !== $item ) {
				$items[] = $item;
			}
		}

		/**
		 * Filter resolved default media items for a parent product.
		 *
		 * @param array<int, array<string, mixed>> $items   Media items.
		 * @param \WC_Product                      $product Product instance.
		 */
		$items = apply_filters( 'variamedia_product_default_media', $items, $product );
		if ( ! is_array( $items ) ) {
			$items = array();
		}

		$this->cache[ $cache_key ] = array_values( $items );
		return $this->cache[ $cache_key ];
	}

	/**
	 * Retrieve ordered native WooCommerce image IDs for a variation (featured + gallery).
	 *
	 * @param \WC_Product_Variation $variation Variation object.
	 * @return array<int, int>
	 */
	public function get_native_variation_image_ids( \WC_Product_Variation $variation ): array {
		$ids = array();

		// Use 'edit' context? Default 'view' falls back to parent featured image in WC,
		// so check raw variation thumbnail ID first to detect truly empty variations cleanly.
		$raw_thumb = (int) get_post_meta( $variation->get_id(), '_thumbnail_id', true );
		if ( $raw_thumb > 0 ) {
			$ids[] = $raw_thumb;
		}

		// WooCommerce 11.1 native variation gallery API (safe feature check for older versions).
		$gallery_ids = array();
		if ( method_exists( $variation, 'get_gallery_image_ids' ) ) {
			$gallery_ids = $variation->get_gallery_image_ids( 'edit' );
		} else {
			$meta = get_post_meta( $variation->get_id(), '_product_image_gallery', true );
			if ( is_string( $meta ) && '' !== $meta ) {
				$gallery_ids = array_filter( array_map( 'absint', explode( ',', $meta ) ) );
			}
		}

		if ( is_array( $gallery_ids ) ) {
			foreach ( $gallery_ids as $gid ) {
				$gid = (int) $gid;
				if ( $gid > 0 && ! in_array( $gid, $ids, true ) ) {
					$ids[] = $gid;
				}
			}
		}

		return $ids;
	}

	/**
	 * Reconcile a stored ordering manifest against live WC images and videos.
	 *
	 * - Removes stale keys (deleted images or videos).
	 * - Preserves user-chosen order for all existing keys.
	 * - Appends newly added WC images/videos so none are ever silently hidden.
	 *
	 * @param array<string, array<string, mixed>> $items_by_key Live items keyed by token.
	 * @param array<int, string>                  $default_keys Default natural order.
	 * @param array<int, string>                  $stored_order Stored manifest tokens.
	 * @return array<int, array<string, mixed>>
	 */
	public function reconcile_order( array $items_by_key, array $default_keys, array $stored_order ): array {
		$ordered = array();
		$seen    = array();

		foreach ( $stored_order as $key ) {
			if ( isset( $items_by_key[ $key ] ) && ! isset( $seen[ $key ] ) ) {
				$ordered[]    = $items_by_key[ $key ];
				$seen[ $key ] = true;
			}
		}

		foreach ( $default_keys as $key ) {
			if ( isset( $items_by_key[ $key ] ) && ! isset( $seen[ $key ] ) ) {
				$ordered[]    = $items_by_key[ $key ];
				$seen[ $key ] = true;
			}
		}

		return $ordered;
	}

	/**
	 * Resolve a WordPress image attachment into a frontend media descriptor.
	 *
	 * @param int $attachment_id Image attachment ID.
	 * @return array<string, mixed>|null
	 */
	public function resolve_image( int $attachment_id ): ?array {
		if ( $attachment_id <= 0 || ! wp_attachment_is_image( $attachment_id ) ) {
			return null;
		}

		$full   = wp_get_attachment_image_src( $attachment_id, 'full' );
		$single = wp_get_attachment_image_src( $attachment_id, 'woocommerce_single' );
		$thumb  = wp_get_attachment_image_src( $attachment_id, 'woocommerce_gallery_thumbnail' );

		if ( ! is_array( $single ) || ! is_array( $full ) ) {
			return null;
		}

		$srcset = wp_get_attachment_image_srcset( $attachment_id, 'woocommerce_single' );
		$sizes  = wp_get_attachment_image_sizes( $attachment_id, 'woocommerce_single' );
		$alt    = (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true );
		$title  = (string) get_the_title( $attachment_id );

		return array(
			'type'         => 'image',
			'key'          => 'image:' . $attachment_id,
			'id'           => $attachment_id,
			'src'          => esc_url_raw( (string) $single[0] ),
			'width'        => (int) $single[1],
			'height'       => (int) $single[2],
			'full_src'     => esc_url_raw( (string) $full[0] ),
			'full_width'   => (int) $full[1],
			'full_height'  => (int) $full[2],
			'thumb_src'    => is_array( $thumb ) ? esc_url_raw( (string) $thumb[0] ) : esc_url_raw( (string) $single[0] ),
			'thumb_width'  => is_array( $thumb ) ? (int) $thumb[1] : (int) $single[1],
			'thumb_height' => is_array( $thumb ) ? (int) $thumb[2] : (int) $single[2],
			'srcset'       => is_string( $srcset ) ? $srcset : '',
			'sizes'        => is_string( $sizes ) ? $sizes : '',
			'alt'          => sanitize_text_field( $alt ),
			'title'        => sanitize_text_field( $title ),
		);
	}

	/**
	 * Check whether a variation has any VariaMedia videos stored.
	 *
	 * @param int $variation_id Variation ID.
	 * @return bool
	 */
	public function variation_has_videos( int $variation_id ): bool {
		return ! empty( $this->repository->get_videos( $variation_id ) );
	}

	/**
	 * Flush per-request cache (e.g. after saving variation meta).
	 *
	 * @return void
	 */
	public function flush_cache(): void {
		$this->cache = array();
	}
}
