/**
 * Blocksy Flexy Gallery Adapter (Experimental).
 *
 * Leaves Blocksy's native Flexy slider intact until live Blocksy source
 * inspection confirms safe slide replacement APIs.
 */
( function ( global ) {
	'use strict';

	var engine = global.variamediaEngine;
	if ( ! engine ) {
		return;
	}

	engine.registerAdapter( {
		id: 'blocksy',
		priority: 35,
		selector: '.ct-product-gallery-container',

		detect: function ( container ) {
			return Boolean( container && container.classList && container.classList.contains( 'ct-product-gallery-container' ) );
		},

		render: function () {
			engine.log( 'Blocksy Flexy adapter is experimental: native Flexy gallery preserved pending live flexy.js inspection.' );
		},

		reset: function ( container ) {
			engine.helpers.stopAllVideos( container );
		},

		destroy: function ( container ) {
			engine.helpers.stopAllVideos( container );
		},
	} );
}( window ) );
