<?php
/**
 * Strict video URL, MIME, and attachment validator.
 *
 * Zero server-side HTTP requests are performed (SSRF-free by design).
 * Raw iframe HTML is never accepted or stored.
 *
 * @package VariaMedia\Media
 */

declare( strict_types=1 );

namespace VariaMedia\Media;

defined( 'ABSPATH' ) || exit;

/**
 * Validates self-hosted and external video entries against explicit allowlists.
 */
final class VideoValidator {

	/**
	 * Allowed self-hosted video MIME types.
	 *
	 * @var array<int, string>
	 */
	public const ALLOWED_VIDEO_MIMES = array( 'video/mp4', 'video/webm' );

	/**
	 * Allowed self-hosted video file extensions.
	 *
	 * @var array<int, string>
	 */
	public const ALLOWED_VIDEO_EXTS = array( 'mp4', 'webm' );

	/**
	 * Allowed YouTube hostnames.
	 *
	 * @var array<int, string>
	 */
	public const YOUTUBE_HOSTS = array(
		'youtube.com',
		'www.youtube.com',
		'm.youtube.com',
		'youtu.be',
		'www.youtu.be',
		'youtube-nocookie.com',
		'www.youtube-nocookie.com',
	);

	/**
	 * Allowed Vimeo hostnames.
	 *
	 * @var array<int, string>
	 */
	public const VIMEO_HOSTS = array(
		'vimeo.com',
		'www.vimeo.com',
		'player.vimeo.com',
	);

	/**
	 * Allowed subtitle/caption MIME types.
	 *
	 * @var array<int, string>
	 */
	public const ALLOWED_TRACK_MIMES = array( 'text/vtt', 'text/plain' );

	/**
	 * Validate and normalize a single raw video submission array.
	 *
	 * @param mixed $raw Raw video input array.
	 * @return array<string, mixed>|\WP_Error Validated video record or WP_Error.
	 */
	public function validate_video( $raw ) {
		if ( ! is_array( $raw ) ) {
			return new \WP_Error( 'variamedia_invalid_video', __( 'Invalid video entry payload.', 'variamedia' ) );
		}

		$uuid = isset( $raw['id'] ) && is_string( $raw['id'] ) ? sanitize_key( $raw['id'] ) : '';
		if ( '' === $uuid ) {
			$uuid = 'vm-' . wp_generate_uuid4();
		}

		$source_type = isset( $raw['source_type'] ) && is_string( $raw['source_type'] )
			? sanitize_key( $raw['source_type'] )
			: 'url';

		$poster_id = isset( $raw['poster_id'] ) ? absint( $raw['poster_id'] ) : 0;
		if ( $poster_id > 0 && ! $this->is_valid_image_attachment( $poster_id ) ) {
			$poster_id = 0;
		}

		$track_id = isset( $raw['track_id'] ) ? absint( $raw['track_id'] ) : 0;
		if ( $track_id > 0 && ! $this->is_valid_track_attachment( $track_id ) ) {
			$track_id = 0;
		}

		$title = isset( $raw['title'] ) && is_string( $raw['title'] )
			? sanitize_text_field( $raw['title'] )
			: '';

		$alt = isset( $raw['alt'] ) && is_string( $raw['alt'] )
			? sanitize_text_field( $raw['alt'] )
			: '';

		$record = array(
			'id'            => $uuid,
			'source_type'   => 'self' === $source_type ? 'self' : 'url',
			'provider'      => '',
			'video_id'      => '',
			'attachment_id' => 0,
			'url'           => '',
			'poster_id'     => $poster_id,
			'track_id'      => $track_id,
			'title'         => $title,
			'alt'           => $alt,
			'autoplay'      => ! empty( $raw['autoplay'] ),
			'loop'          => ! empty( $raw['loop'] ),
			'muted'         => ! empty( $raw['autoplay'] ) || ! empty( $raw['muted'] ),
		);

		if ( 'self' === $record['source_type'] ) {
			$attachment_id = isset( $raw['attachment_id'] ) ? absint( $raw['attachment_id'] ) : 0;
			if ( ! $this->is_valid_video_attachment( $attachment_id ) ) {
				return new \WP_Error(
					'variamedia_invalid_video_attachment',
					__( 'Selected video must be a valid MP4 or WebM file in the Media Library.', 'variamedia' )
				);
			}

			$record['provider']      = 'self';
			$record['attachment_id'] = $attachment_id;
			return $record;
		}

		$raw_url = isset( $raw['url'] ) && is_string( $raw['url'] ) ? trim( $raw['url'] ) : '';
		$parsed  = $this->parse_external_url( $raw_url );
		if ( is_wp_error( $parsed ) ) {
			return $parsed;
		}

		$record['provider'] = $parsed['provider'];
		$record['video_id'] = $parsed['video_id'];
		$record['url']      = $parsed['url'];

		return $record;
	}

	/**
	 * Parse and validate an external video URL against explicit allowlists.
	 *
	 * @param string $raw_url Raw submitted URL.
	 * @return array<string, string>|\WP_Error Parsed provider/video_id/url or WP_Error.
	 */
	public function parse_external_url( string $raw_url ) {
		if ( '' === $raw_url ) {
			return new \WP_Error( 'variamedia_empty_url', __( 'Video URL is required.', 'variamedia' ) );
		}

		// Explicitly reject raw HTML / iframe markup.
		if ( false !== strpos( $raw_url, '<' ) || false !== strpos( $raw_url, '>' ) ) {
			return new \WP_Error( 'variamedia_html_rejected', __( 'Raw HTML or iframe embed codes are not allowed. Enter a video URL instead.', 'variamedia' ) );
		}

		// Reject dangerous schemes explicitly before parsing.
		if ( preg_match( '/^\s*(javascript|data|vbscript|file|blob)\s*:/i', $raw_url ) ) {
			return new \WP_Error( 'variamedia_unsafe_scheme', __( 'Unsupported or unsafe URL scheme.', 'variamedia' ) );
		}

		$parts = wp_parse_url( $raw_url );
		if ( ! is_array( $parts ) || empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
			return new \WP_Error( 'variamedia_malformed_url', __( 'Please enter a valid HTTPS video URL.', 'variamedia' ) );
		}

		$scheme = strtolower( (string) $parts['scheme'] );
		if ( 'https' !== $scheme ) {
			return new \WP_Error( 'variamedia_https_required', __( 'Only HTTPS video URLs are allowed.', 'variamedia' ) );
		}

		$host = strtolower( (string) $parts['host'] );
		$path = isset( $parts['path'] ) ? (string) $parts['path'] : '';

		// YouTube.
		if ( in_array( $host, self::YOUTUBE_HOSTS, true ) ) {
			$video_id = $this->extract_youtube_id( $host, $path, isset( $parts['query'] ) ? (string) $parts['query'] : '' );
			if ( '' === $video_id ) {
				return new \WP_Error( 'variamedia_invalid_youtube', __( 'Could not extract a valid YouTube video ID from this URL.', 'variamedia' ) );
			}

			return array(
				'provider' => 'youtube',
				'video_id' => $video_id,
				'url'      => 'https://www.youtube.com/watch?v=' . $video_id,
			);
		}

		// Vimeo.
		if ( in_array( $host, self::VIMEO_HOSTS, true ) ) {
			$video_id = $this->extract_vimeo_id( $path );
			if ( '' === $video_id ) {
				return new \WP_Error( 'variamedia_invalid_vimeo', __( 'Could not extract a valid Vimeo video ID from this URL.', 'variamedia' ) );
			}

			return array(
				'provider' => 'vimeo',
				'video_id' => $video_id,
				'url'      => 'https://vimeo.com/' . $video_id,
			);
		}

		// Direct HTTPS MP4 URL.
		if ( $this->is_public_hostname( $host ) && preg_match( '/\.mp4$/i', $path ) ) {
			$clean_url = esc_url_raw( $raw_url, array( 'https' ) );
			if ( '' === $clean_url ) {
				return new \WP_Error( 'variamedia_invalid_mp4_url', __( 'Invalid direct MP4 URL.', 'variamedia' ) );
			}

			return array(
				'provider' => 'mp4',
				'video_id' => '',
				'url'      => $clean_url,
			);
		}

		return new \WP_Error(
			'variamedia_unsupported_provider',
			__( 'Unsupported video URL. Use YouTube, Vimeo, or a direct HTTPS .mp4 URL.', 'variamedia' )
		);
	}

	/**
	 * Extract a validated 11-character YouTube video ID.
	 *
	 * @param string $host  Lowercase host.
	 * @param string $path  URL path.
	 * @param string $query URL query string.
	 * @return string
	 */
	private function extract_youtube_id( string $host, string $path, string $query ): string {
		$candidate = '';

		if ( 'youtu.be' === $host || 'www.youtu.be' === $host ) {
			$candidate = trim( $path, '/' );
			$segments  = explode( '/', $candidate );
			$candidate = $segments[0] ?? '';
		} elseif ( 0 === strpos( $path, '/embed/' ) || 0 === strpos( $path, '/shorts/' ) || 0 === strpos( $path, '/live/' ) ) {
			$segments  = explode( '/', trim( $path, '/' ) );
			$candidate = $segments[1] ?? '';
		} elseif ( '' !== $query ) {
			parse_str( $query, $query_vars );
			if ( isset( $query_vars['v'] ) && is_string( $query_vars['v'] ) ) {
				$candidate = $query_vars['v'];
			}
		}

		return preg_match( '/^[A-Za-z0-9_-]{11}$/', $candidate ) ? $candidate : '';
	}

	/**
	 * Extract a validated numeric Vimeo video ID.
	 *
	 * @param string $path URL path.
	 * @return string
	 */
	private function extract_vimeo_id( string $path ): string {
		if ( preg_match( '#/(?:video/|channels/[^/]+/|groups/[^/]+/videos/)?(\d{5,15})(?:/|$)#', $path, $matches ) ) {
			return $matches[1];
		}

		return '';
	}

	/**
	 * Guard against internal/localhost/IP literal hostnames for direct MP4 URLs.
	 *
	 * @param string $host Lowercase hostname.
	 * @return bool
	 */
	private function is_public_hostname( string $host ): bool {
		if ( 'localhost' === $host || preg_match( '/\.(local|internal|localhost)$/', $host ) ) {
			return false;
		}

		if ( false !== filter_var( $host, FILTER_VALIDATE_IP ) ) {
			return false !== filter_var(
				$host,
				FILTER_VALIDATE_IP,
				FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
			);
		}

		return false !== strpos( $host, '.' );
	}

	/**
	 * Verify an attachment ID is a valid self-hosted MP4 or WebM video.
	 *
	 * @param int $attachment_id WordPress attachment ID.
	 * @return bool
	 */
	public function is_valid_video_attachment( int $attachment_id ): bool {
		if ( $attachment_id <= 0 ) {
			return false;
		}

		$post = get_post( $attachment_id );
		if ( ! $post instanceof \WP_Post || 'attachment' !== $post->post_type ) {
			return false;
		}

		$mime = get_post_mime_type( $attachment_id );
		if ( ! is_string( $mime ) || ! in_array( strtolower( $mime ), self::ALLOWED_VIDEO_MIMES, true ) ) {
			return false;
		}

		$file = get_attached_file( $attachment_id );
		if ( is_string( $file ) && '' !== $file ) {
			$checked = wp_check_filetype_and_ext( $file, wp_basename( $file ) );
			$ext     = isset( $checked['ext'] ) && is_string( $checked['ext'] ) ? strtolower( $checked['ext'] ) : '';
			$type    = isset( $checked['type'] ) && is_string( $checked['type'] ) ? strtolower( $checked['type'] ) : '';

			if ( '' !== $ext && ! in_array( $ext, self::ALLOWED_VIDEO_EXTS, true ) ) {
				return false;
			}
			if ( '' !== $type && ! in_array( $type, self::ALLOWED_VIDEO_MIMES, true ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Verify an attachment ID is a valid image attachment (for posters).
	 *
	 * @param int $attachment_id WordPress attachment ID.
	 * @return bool
	 */
	public function is_valid_image_attachment( int $attachment_id ): bool {
		if ( $attachment_id <= 0 ) {
			return false;
		}

		return wp_attachment_is_image( $attachment_id );
	}

	/**
	 * Verify an attachment ID is a valid VTT caption track file.
	 *
	 * @param int $attachment_id WordPress attachment ID.
	 * @return bool
	 */
	public function is_valid_track_attachment( int $attachment_id ): bool {
		if ( $attachment_id <= 0 ) {
			return false;
		}

		$post = get_post( $attachment_id );
		if ( ! $post instanceof \WP_Post || 'attachment' !== $post->post_type ) {
			return false;
		}

		$mime = get_post_mime_type( $attachment_id );
		$file = get_attached_file( $attachment_id );
		$ext  = is_string( $file ) ? strtolower( pathinfo( $file, PATHINFO_EXTENSION ) ) : '';

		return ( 'vtt' === $ext ) || ( is_string( $mime ) && in_array( strtolower( $mime ), self::ALLOWED_TRACK_MIMES, true ) && 'vtt' === $ext );
	}
}
