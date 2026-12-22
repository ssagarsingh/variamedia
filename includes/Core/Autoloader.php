<?php
/**
 * Simple PSR-4 autoloader for VariaMedia.
 *
 * @package VariaMedia\Core
 */

declare( strict_types=1 );

namespace VariaMedia\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Maps VariaMedia\* namespaces to includes/*.php files.
 */
final class Autoloader {

	/**
	 * Namespace prefix.
	 *
	 * @var string
	 */
	private static $prefix = '';

	/**
	 * Base directory for classes.
	 *
	 * @var string
	 */
	private static $base_dir = '';

	/**
	 * Whether autoloader is already registered.
	 *
	 * @var bool
	 */
	private static $registered = false;

	/**
	 * Register the PSR-4 autoloader.
	 *
	 * @param string $prefix   Namespace prefix ending with backslash.
	 * @param string $base_dir Absolute path ending with trailing slash.
	 * @return void
	 */
	public static function register( string $prefix, string $base_dir ): void {
		if ( self::$registered ) {
			return;
		}

		self::$prefix     = $prefix;
		self::$base_dir   = rtrim( $base_dir, '/\\' ) . DIRECTORY_SEPARATOR;
		self::$registered = true;

		spl_autoload_register( array( __CLASS__, 'load' ) );
	}

	/**
	 * Load a class file when it belongs to VariaMedia's namespace.
	 *
	 * @param string $class Fully qualified class name.
	 * @return void
	 */
	public static function load( string $class ): void {
		$prefix_len = strlen( self::$prefix );
		if ( 0 !== strncmp( self::$prefix, $class, $prefix_len ) ) {
			return;
		}

		$relative = substr( $class, $prefix_len );
		if ( false === $relative || '' === $relative ) {
			return;
		}

		// Block path traversal characters defensively.
		if ( false !== strpos( $relative, '..' ) ) {
			return;
		}

		$file = self::$base_dir . str_replace( '\\', DIRECTORY_SEPARATOR, $relative ) . '.php';
		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
}
