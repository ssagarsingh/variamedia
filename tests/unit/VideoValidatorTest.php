<?php
/**
 * Unit tests for VideoValidator URL allowlist & security rules.
 *
 * Runnable via PHPUnit once PHP/Composer test environment is provisioned.
 *
 * @package VariaMedia\Tests\Unit
 */

declare( strict_types=1 );

namespace VariaMedia\Tests\Unit;

use PHPUnit\Framework\TestCase;
use VariaMedia\Media\VideoValidator;

/**
 * Verifies strict external URL validation and malicious input rejection.
 */
final class VideoValidatorTest extends TestCase {

	/**
	 * Validator under test.
	 *
	 * @var VideoValidator
	 */
	private $validator;

	/**
	 * Set up test fixture.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		$this->validator = new VideoValidator();
	}

	/**
	 * Confirm valid YouTube URLs normalize properly.
	 *
	 * @return void
	 */
	public function test_accepts_valid_youtube_urls(): void {
		$parsed = $this->validator->parse_external_url( 'https://youtu.be/dQw4w9WgXcQ' );
		$this->assertIsArray( $parsed );
		$this->assertSame( 'youtube', $parsed['provider'] );
		$this->assertSame( 'dQw4w9WgXcQ', $parsed['video_id'] );
	}

	/**
	 * Confirm valid Vimeo URLs normalize properly.
	 *
	 * @return void
	 */
	public function test_accepts_valid_vimeo_urls(): void {
		$parsed = $this->validator->parse_external_url( 'https://vimeo.com/123456789' );
		$this->assertIsArray( $parsed );
		$this->assertSame( 'vimeo', $parsed['provider'] );
		$this->assertSame( '123456789', $parsed['video_id'] );
	}

	/**
	 * Confirm dangerous schemes, HTML iframes, HTTP, and private IPs are rejected.
	 *
	 * @return void
	 */
	public function test_rejects_malicious_and_unsupported_urls(): void {
		$bad_urls = array(
			'javascript:alert(1)',
			'data:text/html,<script>alert(1)</script>',
			'<iframe src="https://evil.example"></iframe>',
			'http://example.com/video.mp4',
			'https://127.0.0.1/internal.mp4',
			'https://localhost/video.mp4',
			'https://evil.example/video.exe',
		);

		foreach ( $bad_urls as $url ) {
			$result = $this->validator->parse_external_url( $url );
			$this->assertInstanceOf( \WP_Error::class, $result, 'Expected rejection for: ' . $url );
		}
	}
}
