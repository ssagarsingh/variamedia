<?php
/**
 * Activation, deactivation, and schema migration routines.
 *
 * @package VariaMedia\Core
 */

declare( strict_types=1 );

namespace VariaMedia\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Handles idempotent plugin setup and versioned migrations.
 */
final class Migration {

	/**
	 * DB schema option key.
	 *
	 * @var string
	 */
	public const DB_VERSION_OPTION = 'variamedia_db_version';

	/**
	 * Run on plugin activation.
	 *
	 * @return void
	 */
	public static function activate(): void {
		if ( false === get_option( Settings::OPTION_KEY, false ) ) {
			add_option( Settings::OPTION_KEY, Settings::defaults(), '', false );
		}

		self::maybe_migrate();
	}

	/**
	 * Run on plugin deactivation (never deletes plugin data).
	 *
	 * @return void
	 */
	public static function deactivate(): void {
		// Intentionally retain all settings and metadata on deactivation.
	}

	/**
	 * Run versioned idempotent migrations when needed.
	 *
	 * @return void
	 */
	public static function maybe_migrate(): void {
		$installed = (string) get_option( self::DB_VERSION_OPTION, '' );
		if ( $installed === VARIAMEDIA_DB_VERSION ) {
			return;
		}

		// Future version-to-version migration steps run here idempotently.
		update_option( self::DB_VERSION_OPTION, VARIAMEDIA_DB_VERSION, false );
	}
}
