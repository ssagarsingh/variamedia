<?php
/**
 * WooCommerce HPOS compatibility declaration.
 *
 * @package VariaMedia\Core
 */

declare( strict_types=1 );

namespace VariaMedia\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Declares compatibility with WooCommerce High-Performance Order Storage.
 */
final class HposCompatibility {

	/**
	 * Declare custom_order_tables compatibility.
	 *
	 * @return void
	 */
	public static function declare(): void {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
				'custom_order_tables',
				VARIAMEDIA_FILE,
				true
			);
		}
	}
}
