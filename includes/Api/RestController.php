<?php
/**
 * REST API controller for VariaMedia variation media endpoints.
 *
 * @package VariaMedia\Api
 */

declare( strict_types=1 );

namespace VariaMedia\Api;

use VariaMedia\Media\MediaManager;
use VariaMedia\Media\MediaRepository;
use VariaMedia\Media\PayloadBuilder;
use VariaMedia\Media\VideoValidator;

defined( 'ABSPATH' ) || exit;

/**
 * Registers secured variamedia/v1 REST routes.
 */
final class RestController {

	/**
	 * REST namespace.
	 *
	 * @var string
	 */
	public const NAMESPACE = 'variamedia/v1';

	/**
	 * Media manager.
	 *
	 * @var MediaManager
	 */
	private $media_manager;

	/**
	 * Media repository.
	 *
	 * @var MediaRepository
	 */
	private $repository;

	/**
	 * Video validator.
	 *
	 * @var VideoValidator
	 */
	private $validator;

	/**
	 * Payload builder.
	 *
	 * @var PayloadBuilder
	 */
	private $payload_builder;

	/**
	 * Constructor.
	 *
	 * @param MediaManager    $media_manager   Media manager.
	 * @param MediaRepository $repository      Media repository.
	 * @param VideoValidator  $validator       Video validator.
	 * @param PayloadBuilder  $payload_builder Payload builder.
	 */
	public function __construct(
		MediaManager $media_manager,
		MediaRepository $repository,
		VideoValidator $validator,
		PayloadBuilder $payload_builder
	) {
		$this->media_manager   = $media_manager;
		$this->repository      = $repository;
		$this->validator       = $validator;
		$this->payload_builder = $payload_builder;
	}

	/**
	 * Register REST API routes.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register variation media GET and PUT/POST routes.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		register_rest_route(
			self::NAMESPACE,
			'/products/(?P<product_id>\d+)/variations/(?P<variation_id>\d+)/media',
			array(
				array(
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_media' ),
					'permission_callback' => array( $this, 'can_read_media' ),
					'args'                => $this->get_route_args(),
				),
				array(
					'methods'             => \WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'update_media' ),
					'permission_callback' => array( $this, 'can_edit_media' ),
					'args'                => array_merge(
						$this->get_route_args(),
						array(
							'videos' => array(
								'required'          => false,
								'type'              => 'array',
								'validate_callback' => static function ( $value ): bool {
									return is_array( $value );
								},
							),
							'order'  => array(
								'required'          => false,
								'type'              => 'array',
								'validate_callback' => static function ( $value ): bool {
									return is_array( $value );
								},
							),
						)
					),
				),
			)
		);
	}

	/**
	 * Shared path argument schema.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private function get_route_args(): array {
		return array(
			'product_id'   => array(
				'required'          => true,
				'type'              => 'integer',
				'sanitize_callback' => 'absint',
			),
			'variation_id' => array(
				'required'          => true,
				'type'              => 'integer',
				'sanitize_callback' => 'absint',
			),
		);
	}

	/**
	 * Read permission callback: public only for published products; edit permission otherwise.
	 *
	 * @param \WP_REST_Request $request REST request.
	 * @return bool|\WP_Error
	 */
	public function can_read_media( \WP_REST_Request $request ) {
		$resolved = $this->resolve_pair( (int) $request['product_id'], (int) $request['variation_id'] );
		if ( is_wp_error( $resolved ) ) {
			return $resolved;
		}

		$product = $resolved['product'];
		if ( 'publish' === $product->get_status() && ! post_password_required( $product->get_id() ) ) {
			return true;
		}

		return current_user_can( 'read_post', $product->get_id() );
	}

	/**
	 * Write permission callback: requires edit capability on both parent product and variation.
	 *
	 * @param \WP_REST_Request $request REST request.
	 * @return bool|\WP_Error
	 */
	public function can_edit_media( \WP_REST_Request $request ) {
		$resolved = $this->resolve_pair( (int) $request['product_id'], (int) $request['variation_id'] );
		if ( is_wp_error( $resolved ) ) {
			return $resolved;
		}

		$parent_id    = $resolved['product']->get_id();
		$variation_id = $resolved['variation']->get_id();

		if ( ! current_user_can( 'edit_post', $parent_id ) || ! current_user_can( 'edit_post', $variation_id ) ) {
			return new \WP_Error(
				'variamedia_rest_forbidden',
				__( 'You do not have permission to edit media for this variation.', 'variamedia' ),
				array( 'status' => rest_authorization_required_code() )
			);
		}

		return true;
	}

	/**
	 * Return structured variation media payload.
	 *
	 * @param \WP_REST_Request $request REST request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_media( \WP_REST_Request $request ) {
		$resolved = $this->resolve_pair( (int) $request['product_id'], (int) $request['variation_id'] );
		if ( is_wp_error( $resolved ) ) {
			return $resolved;
		}

		$payload = $this->payload_builder->build_for_variation( $resolved['variation'], $resolved['product'] );
		return rest_ensure_response( $payload );
	}

	/**
	 * Validate and update variation videos / order manifest.
	 *
	 * @param \WP_REST_Request $request REST request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function update_media( \WP_REST_Request $request ) {
		$resolved = $this->resolve_pair( (int) $request['product_id'], (int) $request['variation_id'] );
		if ( is_wp_error( $resolved ) ) {
			return $resolved;
		}

		$variation_id = $resolved['variation']->get_id();
		$videos_param = $request->get_param( 'videos' );

		if ( is_array( $videos_param ) ) {
			// Pre-validate every video entry before persisting anything.
			foreach ( $videos_param as $index => $raw_video ) {
				$check = $this->validator->validate_video( $raw_video );
				if ( is_wp_error( $check ) ) {
					return new \WP_Error(
						$check->get_error_code(),
						sprintf(
							/* translators: 1: index, 2: error message */
							__( 'Video entry %1$d invalid: %2$s', 'variamedia' ),
							(int) $index,
							$check->get_error_message()
						),
						array( 'status' => 400 )
					);
				}
			}
			$this->repository->save_videos( $variation_id, $videos_param );
		}

		$order_param = $request->get_param( 'order' );
		if ( is_array( $order_param ) ) {
			$this->repository->save_order( $variation_id, $order_param );
		}

		$this->media_manager->flush_cache();
		$payload = $this->payload_builder->build_for_variation( $resolved['variation'], $resolved['product'] );
		return rest_ensure_response( $payload );
	}

	/**
	 * Resolve and verify parent product + child variation relationship.
	 *
	 * @param int $product_id   Parent product ID.
	 * @param int $variation_id Variation ID.
	 * @return array<string, mixed>|\WP_Error
	 */
	private function resolve_pair( int $product_id, int $variation_id ) {
		$product   = wc_get_product( $product_id );
		$variation = wc_get_product( $variation_id );

		if ( ! $product instanceof \WC_Product || ! $variation instanceof \WC_Product_Variation ) {
			return new \WP_Error(
				'variamedia_not_found',
				__( 'Product or variation not found.', 'variamedia' ),
				array( 'status' => 404 )
			);
		}

		if ( (int) $variation->get_parent_id() !== (int) $product->get_id() ) {
			return new \WP_Error(
				'variamedia_relationship_mismatch',
				__( 'Variation does not belong to the specified product.', 'variamedia' ),
				array( 'status' => 400 )
			);
		}

		return array(
			'product'   => $product,
			'variation' => $variation,
		);
	}
}
