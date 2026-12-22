<?php
/**
 * PHP-side gallery adapter interface.
 *
 * Frontend DOM lifecycle methods (detect, render, reset, destroy) live in the
 * matching JavaScript GalleryAdapter module registered on window.variamediaEngine.
 *
 * @package VariaMedia\Integrations
 */

declare( strict_types=1 );

namespace VariaMedia\Integrations;

defined( 'ABSPATH' ) || exit;

/**
 * Contract implemented by every server-side theme/builder integration adapter.
 */
interface AdapterInterface {

	/**
	 * Unique adapter identifier matching its JS module ID.
	 *
	 * @return string
	 */
	public function get_id(): string;

	/**
	 * Human-readable adapter label for admin settings & diagnostics.
	 *
	 * @return string
	 */
	public function get_label(): string;

	/**
	 * Honest verification/support status displayed in admin settings.
	 *
	 * @return string
	 */
	public function get_support_status(): string;

	/**
	 * Whether this adapter may apply on the current request.
	 *
	 * @return bool
	 */
	public function is_applicable(): bool;

	/**
	 * Conditionally enqueue only the scripts/styles needed by this adapter.
	 *
	 * @return void
	 */
	public function enqueue_assets(): void;

	/**
	 * Return selector/behavior configuration consumed by the JS adapter.
	 *
	 * @return array<string, mixed>
	 */
	public function get_config(): array;
}
