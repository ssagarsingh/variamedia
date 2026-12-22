<?php
/**
 * Uninstall routine for VariaMedia.
 *
 * Data is retained by default unless the administrator explicitly enabled
 * "Delete all plugin data on uninstall" in VariaMedia settings.
 *
 * @package VariaMedia
 */

declare( strict_types=1 );

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$variamedia_settings = get_option( 'variamedia_settings', array() );
$variamedia_purge    = is_array( $variamedia_settings ) && ! empty( $variamedia_settings['delete_data_on_uninstall'] );

if ( ! $variamedia_purge ) {
	return;
}

global $wpdb;

// Delete plugin options.
delete_option( 'variamedia_settings' );
delete_option( 'variamedia_db_version' );

// Delete VariaMedia variation metadata only (never touch WooCommerce _product_image_gallery).
$variamedia_meta_keys = array(
	'_variamedia_videos',
	'_variamedia_media_order',
	'_variamedia_schema_version',
);

foreach ( $variamedia_meta_keys as $variamedia_meta_key ) {
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall cleanup of plugin-owned postmeta keys.
	$wpdb->delete(
		$wpdb->postmeta,
		array( 'meta_key' => $variamedia_meta_key ),
		array( '%s' )
	);
}
