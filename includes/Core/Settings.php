<?php
/**
 * Plugin settings manager.
 *
 * @package VariaMedia\Core
 */

declare( strict_types=1 );

namespace VariaMedia\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Manages validated plugin settings stored in wp_options.
 */
final class Settings {

	/**
	 * Option name.
	 *
	 * @var string
	 */
	public const OPTION_KEY = 'variamedia_settings';

	/**
	 * Return default setting values.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults(): array {
		return array(
			'enable_frontend'          => true,
			'empty_variation_fallback' => 'parent', // 'parent' or 'keep'.
			'autoplay_muted'           => false,
			'respect_reduced_motion'   => true,
			'youtube_nocookie'         => true,
			'enable_rest_api'          => true,
			'diagnostic_mode'          => false,
			'disable_third_party_adapters' => false,
			'delete_data_on_uninstall' => false,
			'enabled_adapters'         => array(
				'classic'             => true,
				'elementor-pro'       => true,
				'variamedia-widget'   => true,
				'block-gallery'       => true,
				'jet-product-gallery' => true,
				'blocksy'             => true,
				'divi'                => true,
			),
		);
	}

	/**
	 * Retrieve all settings merged with defaults.
	 *
	 * @return array<string, mixed>
	 */
	public function all(): array {
		$stored = get_option( self::OPTION_KEY, array() );
		if ( ! is_array( $stored ) ) {
			$stored = array();
		}

		$defaults = self::defaults();
		$merged   = wp_parse_args( $stored, $defaults );

		$merged['enabled_adapters'] = wp_parse_args(
			isset( $stored['enabled_adapters'] ) && is_array( $stored['enabled_adapters'] ) ? $stored['enabled_adapters'] : array(),
			$defaults['enabled_adapters']
		);

		return $merged;
	}

	/**
	 * Retrieve a single setting value.
	 *
	 * @param string $key     Setting key.
	 * @param mixed  $default Fallback if key is missing.
	 * @return mixed
	 */
	public function get( string $key, $default = null ) {
		$all = $this->all();
		return array_key_exists( $key, $all ) ? $all[ $key ] : $default;
	}

	/**
	 * Check whether an adapter ID is enabled in settings.
	 *
	 * @param string $adapter_id Adapter identifier.
	 * @return bool
	 */
	public function is_adapter_enabled( string $adapter_id ): bool {
		if ( 'classic' !== $adapter_id && 'variamedia-widget' !== $adapter_id && $this->get( 'disable_third_party_adapters', false ) ) {
			return false;
		}

		$adapters = $this->get( 'enabled_adapters', array() );
		if ( ! is_array( $adapters ) || ! array_key_exists( $adapter_id, $adapters ) ) {
			return true;
		}

		return (bool) $adapters[ $adapter_id ];
	}

	/**
	 * Sanitize incoming settings payload.
	 *
	 * @param mixed $input Raw option value.
	 * @return array<string, mixed>
	 */
	public static function sanitize( $input ): array {
		$defaults = self::defaults();
		if ( ! is_array( $input ) ) {
			return $defaults;
		}

		$fallback = isset( $input['empty_variation_fallback'] ) && is_string( $input['empty_variation_fallback'] )
			? sanitize_key( $input['empty_variation_fallback'] )
			: 'parent';

		if ( ! in_array( $fallback, array( 'parent', 'keep' ), true ) ) {
			$fallback = 'parent';
		}

		$adapters = array();
		$raw_map  = isset( $input['enabled_adapters'] ) && is_array( $input['enabled_adapters'] )
			? $input['enabled_adapters']
			: array();

		foreach ( $defaults['enabled_adapters'] as $id => $default_enabled ) {
			$adapters[ $id ] = ! empty( $raw_map[ $id ] );
		}

		return array(
			'enable_frontend'              => ! empty( $input['enable_frontend'] ),
			'empty_variation_fallback'     => $fallback,
			'autoplay_muted'               => ! empty( $input['autoplay_muted'] ),
			'respect_reduced_motion'       => ! empty( $input['respect_reduced_motion'] ),
			'youtube_nocookie'             => ! empty( $input['youtube_nocookie'] ),
			'enable_rest_api'              => ! empty( $input['enable_rest_api'] ),
			'diagnostic_mode'              => ! empty( $input['diagnostic_mode'] ),
			'disable_third_party_adapters' => ! empty( $input['disable_third_party_adapters'] ),
			'delete_data_on_uninstall'     => ! empty( $input['delete_data_on_uninstall'] ),
			'enabled_adapters'             => $adapters,
		);
	}
}
