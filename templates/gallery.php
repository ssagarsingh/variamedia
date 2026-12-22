<?php
/**
 * Self-contained VariaMedia gallery template.
 *
 * Used by [variamedia_gallery] shortcode and the Elementor widget fallback.
 *
 * @var \WC_Product                      $variamedia_product
 * @var array<int, array<string, mixed>> $variamedia_media
 *
 * @package VariaMedia
 */

defined( 'ABSPATH' ) || exit;

$variamedia_product_id = isset( $variamedia_product ) && $variamedia_product instanceof \WC_Product ? $variamedia_product->get_id() : 0;
$variamedia_items      = isset( $variamedia_media ) && is_array( $variamedia_media ) ? $variamedia_media : array();
$variamedia_first      = ! empty( $variamedia_items ) ? $variamedia_items[0] : null;
?>
<div
	class="variamedia-gallery"
	data-product-id="<?php echo esc_attr( (string) $variamedia_product_id ); ?>"
	role="region"
	aria-label="<?php esc_attr_e( 'Product gallery', 'variamedia' ); ?>"
>
	<div class="variamedia-gallery__stage">
		<?php if ( is_array( $variamedia_first ) && 'video' === ( $variamedia_first['type'] ?? '' ) ) : ?>
			<?php
			$variamedia_video = $variamedia_first;
			include VARIAMEDIA_PATH . 'templates/video-facade.php';
			?>
		<?php elseif ( is_array( $variamedia_first ) && ! empty( $variamedia_first['src'] ) ) : ?>
			<img
				class="variamedia-gallery__image"
				src="<?php echo esc_url( (string) $variamedia_first['src'] ); ?>"
				alt="<?php echo esc_attr( (string) ( $variamedia_first['alt'] ?? '' ) ); ?>"
				<?php if ( ! empty( $variamedia_first['width'] ) ) : ?>
					width="<?php echo esc_attr( (string) (int) $variamedia_first['width'] ); ?>"
				<?php endif; ?>
				<?php if ( ! empty( $variamedia_first['height'] ) ) : ?>
					height="<?php echo esc_attr( (string) (int) $variamedia_first['height'] ); ?>"
				<?php endif; ?>
				fetchpriority="high"
			/>
		<?php endif; ?>
	</div>

	<?php if ( count( $variamedia_items ) > 1 ) : ?>
		<div class="variamedia-gallery__thumbs" role="tablist">
			<?php foreach ( $variamedia_items as $variamedia_idx => $variamedia_item ) : ?>
				<?php
				$variamedia_is_video = 'video' === ( $variamedia_item['type'] ?? '' );
				$variamedia_thumb    = $variamedia_is_video
					? (string) ( $variamedia_item['poster']['thumb_src'] ?? $variamedia_item['poster']['src'] ?? '' )
					: (string) ( $variamedia_item['thumb_src'] ?? $variamedia_item['src'] ?? '' );
				?>
				<button
					type="button"
					class="variamedia-gallery__thumb<?php echo 0 === $variamedia_idx ? ' is-active' : ''; ?><?php echo $variamedia_is_video ? ' is-video' : ''; ?>"
					role="tab"
					aria-selected="<?php echo 0 === $variamedia_idx ? 'true' : 'false'; ?>"
					aria-label="<?php echo esc_attr( (string) ( $variamedia_item['title'] ?? $variamedia_item['alt'] ?? sprintf( /* translators: %d: item number */ __( 'Gallery item %d', 'variamedia' ), $variamedia_idx + 1 ) ) ); ?>"
				>
					<?php if ( '' !== $variamedia_thumb ) : ?>
						<img src="<?php echo esc_url( $variamedia_thumb ); ?>" alt="" />
					<?php else : ?>
						<span><?php echo esc_html( $variamedia_is_video ? '▶' : (string) ( $variamedia_idx + 1 ) ); ?></span>
					<?php endif; ?>
				</button>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</div>
