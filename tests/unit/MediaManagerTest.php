<?php
/**
 * Unit tests for MediaManager ordering reconciliation.
 *
 * @package VariaMedia\Tests\Unit
 */

declare( strict_types=1 );

namespace VariaMedia\Tests\Unit;

use PHPUnit\Framework\TestCase;
use VariaMedia\Core\Settings;
use VariaMedia\Media\MediaManager;
use VariaMedia\Media\MediaRepository;
use VariaMedia\Media\VideoProvider;
use VariaMedia\Media\VideoValidator;

/**
 * Verifies unified media ordering preserves order, drops stale items, and appends new items.
 */
final class MediaManagerTest extends TestCase {

	/**
	 * Confirm reconcile_order handles deleted and newly added items cleanly.
	 *
	 * @return void
	 */
	public function test_reconcile_order(): void {
		$settings = new Settings();
		$manager  = new MediaManager(
			new MediaRepository( new VideoValidator() ),
			new VideoProvider( $settings ),
			$settings
		);

		$items = array(
			'image:10'     => array( 'key' => 'image:10', 'type' => 'image' ),
			'image:20'     => array( 'key' => 'image:20', 'type' => 'image' ),
			'video:vm-one' => array( 'key' => 'video:vm-one', 'type' => 'video' ),
		);

		$result = $manager->reconcile_order(
			$items,
			array( 'image:10', 'image:20', 'video:vm-one' ),
			array( 'video:vm-one', 'image:999', 'image:10' )
		);

		$keys = array_column( $result, 'key' );
		$this->assertSame( array( 'video:vm-one', 'image:10', 'image:20' ), $keys );
	}
}
