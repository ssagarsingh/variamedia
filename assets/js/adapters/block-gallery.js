/**
 * WooCommerce Product Gallery Block Adapter (Experimental).
 *
 * Safe progressive stub awaiting live WooCommerce 11.1 Interactivity API
 * source inspection. Leaves unknown block internals untouched rather than
 * breaking block state.
 */
( function ( global ) {
	'use strict';

	var engine = global.variamediaEngine;
	if ( ! engine ) {
		return;
	}

	engine.registerAdapter( {
		id: 'block-gallery',
		priority: 25,
		selector: '.wc-block-product-gallery',

		detect: function ( container ) {
			return Boolean( container && container.classList && container.classList.contains( 'wc-block-product-gallery' ) );
		},

		render: function ( container, media ) {
			var hasVideo = media.some( function ( item ) {
				return item.type === 'video';
			} );
			if ( hasVideo ) {
				engine.log( 'Block Gallery adapter is experimental: native image switching preserved; video injection awaits live WC 11.1 Interactivity API inspection.' );
			}
		},

		reset: function () {
			// Native WooCommerce Block handles reset state safely.
		},

		destroy: function ( container ) {
			engine.helpers.stopAllVideos( container );
		},
	} );
}( window ) );
