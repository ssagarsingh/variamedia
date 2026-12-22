<?php
/**
 * Hooks WooCommerce's variation payload filter safely.
 *
 * @package VariaMedia\Frontend
 */

declare( strict_types=1 );

namespace VariaMedia\Frontend;

use VariaMedia\Media\PayloadBuilder;

defined( 'ABSPATH' ) || exit;

/**
 * Adds structured VariaMedia media payloads to woocommerce_available_variation.
 */
final class VariationPayloadFilter {

	/**
	 * Payload builder.
	 *
	 * @var PayloadBuilder
	 */
	private $payload_builder;

	/**
	 * Constructor.
	 *
	 * @param PayloadBuilder $payload_builder Payload builder.
	 */
	public function __construct( PayloadBuilder $payload_builder ) {
		$this->payload_builder = $payload_builder;
	}

	/**
	 * Register WooCommerce filter.
	 *
	 * @return void
	 */
	public function register(): void {
		add_filter( 'woocommerce_available_variation', array( $this, 'inject_payload' ), 20, 3 );
	}

	/**
	 * Attach structured `variamedia` key without altering native WooCommerce fields.
	 *
	 * @param array<string, mixed>  $data      Variation data array.
	 * @param \WC_Product           $product   Parent variable product.
	 * @param \WC_Product_Variation $variation Variation instance.
	 * @return array<string, mixed>
	 */
	public function inject_payload( array $data, \WC_Product $product, \WC_Product_Variation $variation ): array {
		$data['variamedia'] = $this->payload_builder->build_for_variation( $variation, $product );
		return $data;
	}
}
