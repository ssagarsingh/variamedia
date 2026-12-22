<?php
/**
 * Storage repository for VariaMedia variation metadata.
 *
 * Strictly stores video metadata and ordering manifests only.
 * Never writes or duplicates WooCommerce's _product_image_gallery meta.
 *
 * @package VariaMedia\Media
 */

declare( strict_types=1 );

namespace VariaMedia\Media;

defined( 'ABSPATH' ) || exit;

/**
 * Persists and retrieves versioned variation video & order metadata.
 */
final class MediaRepository {

	/**
	 * Video meta key on product_variation posts.
	 *
	 * @var string
	 */
	public const META_VIDEOS = '_variamedia_videos';

	/**
	 * Unified media order manifest meta key.
	 *
	 * @var string
	 */
	public const META_ORDER = '_variamedia_media_order';

	/**
	 * Schema version meta key.
	 *
	 * @var string
	 */
	public const META_SCHEMA_VERSION = '_variamedia_schema_version';

	/**
	 * Current metadata schema version.
	 *
	 * @var int
	 */
	public const SCHEMA_VERSION = 1;

	/**
	 * Video validator.
	 *
	 * @var VideoValidator
	 */
	private $validator;

	/**
	 * Constructor.
	 *
	 * @param VideoValidator $validator Video validator service.
	 */
	public function __construct( VideoValidator $validator ) {
		$this->validator = $validator;
	}

	/**
	 * Retrieve stored video records for a variation.
	 *
	 * @param int $variation_id Variation post ID.
	 * @return array<int, array<string, mixed>>
	 */
	public function get_videos( int $variation_id ): array {
		if ( $variation_id <= 0 ) {
			return array();
		}

		$raw = get_post_meta( $variation_id, self::META_VIDEOS, true );
		if ( ! is_array( $raw ) ) {
			return array();
		}

		$videos = array();
		foreach ( $raw as $entry ) {
			if ( is_array( $entry ) && ! empty( $entry['id'] ) && ! empty( $entry['provider'] ) ) {
				$videos[] = $entry;
			}
		}

		return $videos;
	}

	/**
	 * Save validated video records for a variation.
	 *
	 * @param int                         $variation_id Variation post ID.
	 * @param array<int, mixed>           $raw_videos   Raw video records.
	 * @return array<string, mixed>       Array with 'saved' records and 'errors' WP_Error list.
	 */
	public function save_videos( int $variation_id, array $raw_videos ): array {
		$saved  = array();
		$errors = array();

		foreach ( $raw_videos as $index => $raw ) {
			$validated = $this->validator->validate_video( $raw );
			if ( is_wp_error( $validated ) ) {
				$errors[ $index ] = $validated;
				continue;
			}
			$saved[] = $validated;
		}

		if ( empty( $saved ) && empty( $errors ) ) {
			delete_post_meta( $variation_id, self::META_VIDEOS );
			delete_post_meta( $variation_id, self::META_SCHEMA_VERSION );
		} elseif ( ! empty( $saved ) ) {
			update_post_meta( $variation_id, self::META_VIDEOS, array_values( $saved ) );
			update_post_meta( $variation_id, self::META_SCHEMA_VERSION, self::SCHEMA_VERSION );
		}

		return array(
			'saved'  => $saved,
			'errors' => $errors,
		);
	}

	/**
	 * Retrieve stored media order manifest keys (e.g. ["image:123", "video:vm-abc"]).
	 *
	 * @param int $variation_id Variation post ID.
	 * @return array<int, string>
	 */
	public function get_order( int $variation_id ): array {
		if ( $variation_id <= 0 ) {
			return array();
		}

		$raw = get_post_meta( $variation_id, self::META_ORDER, true );
		if ( ! is_array( $raw ) ) {
			return array();
		}

		$order = array();
		foreach ( $raw as $token ) {
			if ( is_string( $token ) && preg_match( '/^(image:\d+|video:[a-z0-9_-]+)$/', $token ) ) {
				$order[] = $token;
			}
		}

		return array_values( array_unique( $order ) );
	}

	/**
	 * Persist sanitized media order manifest keys.
	 *
	 * @param int                $variation_id Variation post ID.
	 * @param array<int, string> $tokens       Raw order token strings.
	 * @return void
	 */
	public function save_order( int $variation_id, array $tokens ): void {
		$clean = array();
		foreach ( $tokens as $token ) {
			if ( is_string( $token ) && preg_match( '/^(image:\d+|video:[a-z0-9_-]+)$/', $token ) ) {
				$clean[] = $token;
			}
		}

		$clean = array_values( array_unique( $clean ) );
		if ( empty( $clean ) ) {
			delete_post_meta( $variation_id, self::META_ORDER );
			return;
		}

		update_post_meta( $variation_id, self::META_ORDER, $clean );
	}
}
