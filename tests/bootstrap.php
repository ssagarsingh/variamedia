<?php
/**
 * PHPUnit bootstrap placeholder (requires WordPress test suite / Composer dev dependencies).
 *
 * @package VariaMedia\Tests
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', dirname( __DIR__ ) . '/' );
}

require_once dirname( __DIR__ ) . '/includes/Core/Autoloader.php';
\VariaMedia\Core\Autoloader::register( 'VariaMedia\\', dirname( __DIR__ ) . '/includes/' );
