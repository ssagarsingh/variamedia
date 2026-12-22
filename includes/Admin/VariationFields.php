<?php
/**
 * Admin variation video & unified ordering fields.
 *
 * Keeps WooCommerce's native variation image gallery intact and manages only
 * VariaMedia video records and the reconciled ordering manifest.
 *
 * @package VariaMedia\Admin
 */

declare( strict_types=1 );

namespace VariaMedia\Admin;

use VariaMedia\Media\MediaManager;
use VariaMedia\Media\MediaRepository;
use VariaMedia\Media\VideoValidator;

defined( 'ABSPATH' ) || exit;

/**
 * Renders and securely persists variation video fields in WooCommerce admin.
 */
final class VariationFields {

	/**
	 * Nonce action prefix.
	 *
	 * @var string
	 */
	private const NONCE_ACTION = 'variamedia_save_variation_';

	/**
	 * Media repository.
	 *
	 * @var MediaRepository
	 */
	private $repository;

	/**
	 * Media manager.
	 *
	 * @var MediaManager
	 */
	private $media_manager;

	/**
	 * Video validator.
	 *
	 * @var VideoValidator
	 */
	private $validator;

	/**
	 * Constructor.
	 *
	 * @param MediaRepository $repository    Media repository.
	 * @param MediaManager    $media_manager Media manager.
	 * @param VideoValidator  $validator     Video validator.
	 */
	public function __construct( MediaRepository $repository, MediaManager $media_manager, VideoValidator $validator ) {
		$this->repository    = $repository;
		$this->media_manager = $media_manager;
		$this->validator     = $validator;
	}

	/**
	 * Register WooCommerce variation admin hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'woocommerce_product_after_variable_attributes', array( $this, 'render_fields' ), 20, 3 );
		add_action( 'woocommerce_save_product_variation', array( $this, 'save_fields' ), 20, 2 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Conditionally enqueue admin assets on product edit screens only.
	 *
	 * @param string $hook_suffix Current admin screen hook.
	 * @return void
	 */
	public function enqueue_assets( string $hook_suffix ): void {
		if ( ! in_array( $hook_suffix, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}

		$screen = get_current_screen();
		if ( ! $screen || 'product' !== $screen->post_type ) {
			return;
		}

		wp_enqueue_media();

		wp_enqueue_style(
			'variamedia-admin',
			VARIAMEDIA_URL . 'assets/css/admin.css',
			array(),
			VARIAMEDIA_VERSION
		);

		wp_enqueue_script(
			'variamedia-admin-variations',
			VARIAMEDIA_URL . 'assets/js/admin-variations.js',
			array( 'jquery' ),
			VARIAMEDIA_VERSION,
			true
		);

		wp_localize_script(
			'variamedia-admin-variations',
			'variamediaAdmin',
			array(
				'allowedMimes' => VideoValidator::ALLOWED_VIDEO_MIMES,
				'i18n'         => array(
					'selectVideoTitle'  => __( 'Select Variation Video (MP4 or WebM)', 'variamedia' ),
					'selectVideoBtn'    => __( 'Use this video', 'variamedia' ),
					'selectPosterTitle' => __( 'Select Video Poster Image', 'variamedia' ),
					'selectPosterBtn'   => __( 'Use this poster', 'variamedia' ),
					'selectTrackTitle'  => __( 'Select Caption / Subtitle Track (.vtt)', 'variamedia' ),
					'selectTrackBtn'    => __( 'Use this track', 'variamedia' ),
					'videoLabel'        => __( 'Video', 'variamedia' ),
					'imageLabel'        => __( 'Image', 'variamedia' ),
					'sourceSelf'        => __( 'Media Library (MP4/WebM)', 'variamedia' ),
					'sourceUrl'         => __( 'External URL (YouTube, Vimeo, HTTPS MP4)', 'variamedia' ),
					'chooseVideo'       => __( 'Choose Video', 'variamedia' ),
					'choosePoster'      => __( 'Choose Poster', 'variamedia' ),
					'chooseTrack'       => __( 'Choose .vtt Track', 'variamedia' ),
					'remove'            => __( 'Remove', 'variamedia' ),
					'moveUp'            => __( 'Move up', 'variamedia' ),
					'moveDown'          => __( 'Move down', 'variamedia' ),
					'autoplayMuted'     => __( 'Autoplay (muted)', 'variamedia' ),
					'loop'              => __( 'Loop', 'variamedia' ),
					'muted'             => __( 'Muted', 'variamedia' ),
					'urlPlaceholder'    => 'https://www.youtube.com/watch?v=...',
					'titlePlaceholder'  => __( 'Video title / accessible label', 'variamedia' ),
					'invalidUrl'        => __( 'Enter a valid HTTPS YouTube, Vimeo, or direct .mp4 URL (no HTML/iframes).', 'variamedia' ),
					'noMediaHint'       => __( 'Add variation images using WooCommerce above or add a video below.', 'variamedia' ),
				),
			)
		);
	}

	/**
	 * Render VariaMedia video & ordering UI inside each WooCommerce variation panel.
	 *
	 * @param int      $loop           Variation loop index.
	 * @param array    $variation_data Variation meta array.
	 * @param \WP_Post $variation      Variation post object.
	 * @return void
	 */
	public function render_fields( int $loop, array $variation_data, \WP_Post $variation ): void {
		$variation_id = (int) $variation->ID;
		$videos       = $this->repository->get_videos( $variation_id );
		$order        = $this->repository->get_order( $variation_id );

		$wc_variation = wc_get_product( $variation_id );
		$image_items  = array();
		if ( $wc_variation instanceof \WC_Product_Variation ) {
			foreach ( $this->media_manager->get_native_variation_image_ids( $wc_variation ) as $img_id ) {
				$thumb = wp_get_attachment_image_url( $img_id, 'thumbnail' );
				$image_items[] = array(
					'key'   => 'image:' . $img_id,
					'id'    => $img_id,
					'thumb' => $thumb ? $thumb : '',
					'label' => sprintf(
						/* translators: %d: WordPress attachment ID */
						__( 'WC Image #%d', 'variamedia' ),
						$img_id
					),
				);
			}
		}

		$nonce_value = wp_create_nonce( self::NONCE_ACTION . $variation_id );
		$json_videos = wp_json_encode( $this->decorate_videos_for_admin( $videos ) );
		$json_images = wp_json_encode( $image_items );
		$json_order  = wp_json_encode( $order );
		?>
		<div
			class="variamedia-variation-panel form-row form-row-full"
			data-loop="<?php echo esc_attr( (string) $loop ); ?>"
			data-variation-id="<?php echo esc_attr( (string) $variation_id ); ?>"
		>
			<div class="variamedia-panel-header">
				<strong><?php esc_html_e( 'VariaMedia: Variation Videos & Media Order', 'variamedia' ); ?></strong>
				<span class="variamedia-panel-note">
					<?php esc_html_e( 'Variation images remain managed by WooCommerce natively. Add videos below and drag to reorder images and videos together.', 'variamedia' ); ?>
				</span>
			</div>

			<input
				type="hidden"
				name="variamedia_nonce[<?php echo esc_attr( (string) $variation_id ); ?>]"
				value="<?php echo esc_attr( $nonce_value ); ?>"
			/>
			<input
				type="hidden"
				class="variamedia-videos-input"
				name="variamedia_videos[<?php echo esc_attr( (string) $variation_id ); ?>]"
				value="<?php echo esc_attr( false !== $json_videos ? $json_videos : '[]' ); ?>"
			/>
			<input
				type="hidden"
				class="variamedia-order-input"
				name="variamedia_order[<?php echo esc_attr( (string) $variation_id ); ?>]"
				value="<?php echo esc_attr( false !== $json_order ? $json_order : '[]' ); ?>"
			/>
			<input
				type="hidden"
				class="variamedia-images-snapshot"
				value="<?php echo esc_attr( false !== $json_images ? $json_images : '[]' ); ?>"
			/>

			<div class="variamedia-order-section">
				<span class="variamedia-section-label"><?php esc_html_e( 'Gallery Order (drag or use buttons):', 'variamedia' ); ?></span>
				<ul class="variamedia-order-list" aria-label="<?php esc_attr_e( 'Variation gallery media order', 'variamedia' ); ?>"></ul>
			</div>

			<div class="variamedia-videos-list"></div>

			<div class="variamedia-panel-actions">
				<button type="button" class="button variamedia-add-video-btn" data-source-type="url">
					<?php esc_html_e( '+ Add Video URL (YouTube / Vimeo / MP4)', 'variamedia' ); ?>
				</button>
				<button type="button" class="button variamedia-add-video-btn" data-source-type="self">
					<?php esc_html_e( '+ Add Media Library Video (MP4 / WebM)', 'variamedia' ); ?>
				</button>
			</div>

			<div class="variamedia-inline-errors" role="alert" aria-live="polite"></div>
		</div>
		<?php
	}

	/**
	 * Enrich stored video entries with preview URLs for admin display only.
	 *
	 * @param array<int, array<string, mixed>> $videos Stored video entries.
	 * @return array<int, array<string, mixed>>
	 */
	private function decorate_videos_for_admin( array $videos ): array {
		$decorated = array();
		foreach ( $videos as $video ) {
			$item = $video;
			$item['attachment_url'] = '';
			$item['poster_url']     = '';
			$item['track_url']      = '';

			if ( ! empty( $video['attachment_id'] ) ) {
				$url = wp_get_attachment_url( (int) $video['attachment_id'] );
				$item['attachment_url'] = is_string( $url ) ? esc_url_raw( $url ) : '';
			}
			if ( ! empty( $video['poster_id'] ) ) {
				$purl = wp_get_attachment_image_url( (int) $video['poster_id'], 'thumbnail' );
				$item['poster_url'] = is_string( $purl ) ? esc_url_raw( $purl ) : '';
			}
			if ( ! empty( $video['track_id'] ) ) {
				$turl = wp_get_attachment_url( (int) $video['track_id'] );
				$item['track_url'] = is_string( $turl ) ? esc_url_raw( $turl ) : '';
			}

			$decorated[] = $item;
		}

		return $decorated;
	}

	/**
	 * Save variation video metadata and ordering manifest securely.
	 *
	 * @param int $variation_id Variation post ID.
	 * @param int $loop         Variation loop index.
	 * @return void
	 */
	public function save_fields( int $variation_id, int $loop ): void {
		unset( $loop );

		if ( $variation_id <= 0 ) {
			return;
		}

		// Require valid per-variation nonce.
		$nonce_raw = isset( $_POST['variamedia_nonce'][ $variation_id ] ) && is_string( $_POST['variamedia_nonce'][ $variation_id ] )
			? sanitize_text_field( wp_unslash( $_POST['variamedia_nonce'][ $variation_id ] ) )
			: '';

		if ( '' === $nonce_raw || ! wp_verify_nonce( $nonce_raw, self::NONCE_ACTION . $variation_id ) ) {
			return;
		}

		// Enforce variation object existence and parent-child relationship.
		$variation = wc_get_product( $variation_id );
		if ( ! $variation instanceof \WC_Product_Variation ) {
			return;
		}

		$parent_id = (int) $variation->get_parent_id();
		if ( $parent_id <= 0 ) {
			return;
		}

		// Dual capability check on BOTH parent product and variation post.
		if ( ! current_user_can( 'edit_post', $variation_id ) || ! current_user_can( 'edit_post', $parent_id ) ) {
			return;
		}

		// If caller sent product post_ID, assert it matches variation's real parent.
		if ( isset( $_POST['product_id'] ) ) {
			$submitted_parent = absint( wp_unslash( $_POST['product_id'] ) );
			if ( $submitted_parent > 0 && $submitted_parent !== $parent_id ) {
				return;
			}
		}

		// Parse and validate videos JSON array.
		$raw_videos_json = isset( $_POST['variamedia_videos'][ $variation_id ] ) && is_string( $_POST['variamedia_videos'][ $variation_id ] )
			? wp_unslash( $_POST['variamedia_videos'][ $variation_id ] )
			: '';

		if ( '' !== $raw_videos_json ) {
			$decoded = json_decode( $raw_videos_json, true );
			if ( is_array( $decoded ) ) {
				$result = $this->repository->save_videos( $variation_id, $decoded );
				if ( ! empty( $result['errors'] ) ) {
					$messages = array();
					foreach ( $result['errors'] as $err ) {
						if ( is_wp_error( $err ) ) {
							$messages[] = $err->get_error_message();
						}
					}
					if ( ! empty( $messages ) && class_exists( '\WC_Admin_Meta_Boxes' ) ) {
						\WC_Admin_Meta_Boxes::add_error(
							sprintf(
								/* translators: 1: variation ID, 2: error messages */
								__( 'VariaMedia skipped invalid video entry on variation #%1$d: %2$s', 'variamedia' ),
								$variation_id,
								implode( ' ', $messages )
							)
						);
					}
				}
			}
		}

		// Parse and save order manifest JSON array.
		$raw_order_json = isset( $_POST['variamedia_order'][ $variation_id ] ) && is_string( $_POST['variamedia_order'][ $variation_id ] )
			? wp_unslash( $_POST['variamedia_order'][ $variation_id ] )
			: '';

		if ( '' !== $raw_order_json ) {
			$decoded_order = json_decode( $raw_order_json, true );
			if ( is_array( $decoded_order ) ) {
				$this->repository->save_order( $variation_id, $decoded_order );
			}
		}

		$this->media_manager->flush_cache();
	}
}
