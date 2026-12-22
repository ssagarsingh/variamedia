<?php
/**
 * Static re-entrancy guard helper.
 *
 * Protects against WooCommerce 11.1 issue #68399 where template hooks inside
 * wc_get_product_gallery_html() / product-image.php recursively call
 * get_available_variations().
 *
 * @package VariaMedia\Core
 */

declare( strict_types=1 );

namespace VariaMedia\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Prevents recursive execution of keyed callbacks.
 */
final class ReentrancyGuard {

	/**
	 * Currently active execution keys.
	 *
	 * @var array<string, bool>
	 */
	private static $active = array();

	/**
	 * Run a callback only if the key is not already executing.
	 *
	 * @param string   $key      Unique guard key.
	 * @param callable $callback Callback to invoke.
	 * @param mixed    $fallback Value returned when recursion is detected.
	 * @return mixed
	 */
	public static function run( string $key, callable $callback, $fallback = null ) {
		if ( isset( self::$active[ $key ] ) ) {
			return $fallback;
		}

		self::$active[ $key ] = true;
		try {
			return $callback();
		} finally {
			unset( self::$active[ $key ] );
		}
	}

	/**
	 * Check whether a guard key is currently active.
	 *
	 * @param string $key Guard key.
	 * @return bool
	 */
	public static function is_active( string $key ): bool {
		return isset( self::$active[ $key ] );
	}
}
