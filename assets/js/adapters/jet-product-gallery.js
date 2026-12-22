/**
 * JetProductGallery Adapter (Experimental).
 *
 * Safely detects JetProductGallery containers (Slider, Grid, Modern, Anchor)
 * and prepares Swiper update hooks without fighting native video/PhotoSwipe
 * until all 4 layouts are inspected locally.
 */
( function ( global ) {
	'use strict';

	var engine = global.variamediaEngine;
	if ( ! engine ) {
		return;
	}

	engine.registerAdapter( {
		id: 'jet-product-gallery',
		priority: 40,
		selector: '.jet-woo-product-gallery, .jet-product-gallery',

		detect: function ( container ) {
			return Boolean( container && ( container.classList.contains( 'jet-woo-product-gallery' ) || container.classList.contains( 'jet-product-gallery' ) ) );
		},

		render: function ( container ) {
			var swiperEl = container.querySelector( '.swiper, .swiper-container' );
			if ( swiperEl && swiperEl.swiper && typeof swiperEl.swiper.update === 'function' ) {
				swiperEl.swiper.update();
				if ( typeof swiperEl.swiper.slideTo === 'function' ) {
					swiperEl.swiper.slideTo( 0 );
				}
			}
			engine.log( 'JetProductGallery adapter is experimental: full 4-layout media replacement awaits live source verification.' );
		},

		reset: function ( container ) {
			engine.helpers.stopAllVideos( container );
		},

		destroy: function ( container ) {
			engine.helpers.stopAllVideos( container );
		},
	} );
}( window ) );
