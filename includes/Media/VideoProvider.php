<?php
/**
 * Resolves validated video records into safe frontend playback descriptors.
 *
 * @package VariaMedia\Media
 */

declare( strict_types=1 );

namespace VariaMedia\Media;

use VariaMedia\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Generates canonical embed/source URLs for YouTube, Vimeo, direct MP4, and Media Library videos.
 */
final class VideoProvider {

	/**
	 * Settings service.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Constructor.
	 *
	 * @param Settings $settings Plugin settings.
	 */
	public function __construct( Settings $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Resolve a stored video record into a frontend-safe media item.
	 *
	 * Returns null when the underlying attachment/URL is missing or invalid.
	 *
	 * @param array<string, mixed> $record Stored video record.
	 * @return array<string, mixed>|null
	 */
	public function resolve( array $record ): ?array {
		$provider = isset( $record['provider'] ) ? (string) $record['provider'] : '';
		$id       = isset( $record['id'] ) ? (string) $record['id'] : '';

		if ( '' === $id || '' === $provider ) {
			return null;
		}

		$src       = '';
		$embed_url = '';
		$mime      = '';

		switch ( $provider ) {
			case 'self':
				$attachment_id = isset( $record['attachment_id'] ) ? absint( $record['attachment_id'] ) : 0;
				$url           = $attachment_id > 0 ? wp_get_attachment_url( $attachment_id ) : false;
				$mime          = $attachment_id > 0 ? (string) get_post_mime_type( $attachment_id ) : '';
				if ( ! is_string( $url ) || '' === $url || ! in_array( strtolower( $mime ), VideoValidator::ALLOWED_VIDEO_MIMES, true ) ) {
					return null;
				}
				$src = esc_url_raw( $url );
				break;

			case 'mp4':
				$url = isset( $record['url'] ) && is_string( $record['url'] ) ? esc_url_raw( $record['url'], array( 'https' ) ) : '';
				if ( '' === $url ) {
					return null;
				}
				$src  = $url;
				$mime = 'video/mp4';
				break;

			case 'youtube':
				$video_id = isset( $record['video_id'] ) ? (string) $record['video_id'] : '';
				if ( ! preg_match( '/^[A-Za-z0-9_-]{11}$/', $video_id ) ) {
					return null;
				}
				$host      = $this->settings->get( 'youtube_nocookie', true ) ? 'www.youtube-nocookie.com' : 'www.youtube.com';
				$embed_url = sprintf( 'https://%s/embed/%s', $host, $video_id );
				break;

			case 'vimeo':
				$video_id = isset( $record['video_id'] ) ? (string) $record['video_id'] : '';
				if ( ! preg_match( '/^\d{5,15}$/', $video_id ) ) {
					return null;
				}
				$embed_url = sprintf( 'https://player.vimeo.com/video/%s', $video_id );
				break;

			default:
				return null;
		}

		$poster_id  = isset( $record['poster_id'] ) ? absint( $record['poster_id'] ) : 0;
		$poster     = $this->resolve_poster( $poster_id );
		$track_id   = isset( $record['track_id'] ) ? absint( $record['track_id'] ) : 0;
		$track_url  = '';
		if ( $track_id > 0 ) {
			$raw_track = wp_get_attachment_url( $track_id );
			if ( is_string( $raw_track ) ) {
				$track_url = esc_url_raw( $raw_track );
			}
		}

		$autoplay = ! empty( $record['autoplay'] ) && (bool) $this->settings->get( 'autoplay_muted', false );
		$muted    = $autoplay || ! empty( $record['muted'] );

		return array(
			'type'      => 'video',
			'key'       => 'video:' . $id,
			'id'        => $id,
			'provider'  => $provider,
			'video_id'  => isset( $record['video_id'] ) ? (string) $record['video_id'] : '',
			'src'       => $src,
			'embed_url' => $embed_url,
			'mime'      => $mime,
			'poster'    => $poster,
			'track_url' => $track_url,
			'title'     => isset( $record['title'] ) ? sanitize_text_field( (string) $record['title'] ) : '',
			'alt'       => isset( $record['alt'] ) ? sanitize_text_field( (string) $record['alt'] ) : '',
			'autoplay'  => $autoplay,
			'loop'      => ! empty( $record['loop'] ),
			'muted'     => $muted,
		);
	}

	/**
	 * Resolve poster image metadata if attachment still exists.
	 *
	 * @param int $poster_id Poster attachment ID.
	 * @return array<string, mixed>|null
	 */
	private function resolve_poster( int $poster_id ): ?array {
		if ( $poster_id <= 0 || ! wp_attachment_is_image( $poster_id ) ) {
			return null;
		}

		$full  = wp_get_attachment_image_src( $poster_id, 'woocommerce_single' );
		$thumb = wp_get_attachment_image_src( $poster_id, 'woocommerce_gallery_thumbnail' );
		if ( ! is_array( $full ) ) {
			return null;
		}

		return array(
			'id'        => $poster_id,
			'src'       => esc_url_raw( (string) $full[0] ),
			'width'     => (int) $full[1],
			'height'    => (int) $full[2],
			'thumb_src' => is_array( $thumb ) ? esc_url_raw( (string) $thumb[0] ) : esc_url_raw( (string) $full[0] ),
			'alt'       => sanitize_text_field( (string) get_post_meta( $poster_id, '_wp_attachment_image_alt', true ) ),
		);
	}
}
