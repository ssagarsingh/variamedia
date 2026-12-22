<?php
/**
 * Click-to-load video facade template (no third-party iframe before user interaction).
 *
 * @var array<string, mixed> $variamedia_video
 *
 * @package VariaMedia
 */

defined( 'ABSPATH' ) || exit;

$variamedia_poster = isset( $variamedia_video['poster'] ) && is_array( $variamedia_video['poster'] ) ? $variamedia_video['poster'] : null;
$variamedia_ratio  = ( $variamedia_poster && ! empty( $variamedia_poster['width'] ) && ! empty( $variamedia_poster['height'] ) )
	? sprintf( '%d / %d', (int) $variamedia_poster['width'], (int) $variamedia_poster['height'] )
	: '16 / 9';
?>
<div
	class="variamedia-video-facade"
	data-video-id="<?php echo esc_attr( (string) ( $variamedia_video['id'] ?? '' ) ); ?>"
	data-provider="<?php echo esc_attr( (string) ( $variamedia_video['provider'] ?? '' ) ); ?>"
	style="aspect-ratio: <?php echo esc_attr( $variamedia_ratio ); ?>;"
>
	<?php if ( $variamedia_poster && ! empty( $variamedia_poster['src'] ) ) : ?>
		<img
			class="variamedia-video-poster"
			src="<?php echo esc_url( (string) $variamedia_poster['src'] ); ?>"
			alt="<?php echo esc_attr( (string) ( $variamedia_poster['alt'] ?? $variamedia_video['alt'] ?? $variamedia_video['title'] ?? '' ) ); ?>"
			<?php if ( ! empty( $variamedia_poster['width'] ) ) : ?>
				width="<?php echo esc_attr( (string) (int) $variamedia_poster['width'] ); ?>"
			<?php endif; ?>
			<?php if ( ! empty( $variamedia_poster['height'] ) ) : ?>
				height="<?php echo esc_attr( (string) (int) $variamedia_poster['height'] ); ?>"
			<?php endif; ?>
			loading="lazy"
		/>
	<?php endif; ?>
	<button
		type="button"
		class="variamedia-play-button"
		aria-label="<?php echo esc_attr( ! empty( $variamedia_video['title'] ) ? sprintf( /* translators: %s: video title */ __( 'Play video: %s', 'variamedia' ), (string) $variamedia_video['title'] ) : __( 'Play video', 'variamedia' ) ); ?>"
	>
		<span class="variamedia-play-icon" aria-hidden="true"></span>
	</button>
</div>
