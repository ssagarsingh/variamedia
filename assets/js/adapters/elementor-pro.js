/**
 * Elementor Pro Product Images Widget Adapter (Experimental).
 *
 * Delegates DOM rendering to the Classic WooCommerce Gallery adapter after
 * matching Elementor Pro's widget wrapper specifically.
 */
( function ( global ) {
	'use strict';

	var engine = global.variamediaEngine;
	if ( ! engine ) {
		return;
	}

	function getClassic() {
		for ( var i = 0; i < engine.adapters.length; i++ ) {
			if ( engine.adapters[ i ].id === 'classic' ) {
				return engine.adapters[ i ];
			}
		}
		return null;
	}

	engine.registerAdapter( {
		id: 'elementor-pro',
		priority: 30,
		selector: '.elementor-widget-woocommerce-product-images .woocommerce-product-gallery',

		detect: function ( container ) {
			return Boolean( container && container.closest && container.closest( '.elementor-widget-woocommerce-product-images' ) );
		},

		render: function ( container, media, context ) {
			var classic = getClassic();
			if ( ! classic ) {
				return;
			}
			return classic.render( container, media, context );
		},

		reset: function ( container, context ) {
			var classic = getClassic();
			if ( ! classic ) {
				return;
			}
			return classic.reset( container, context );
		},

		destroy: function ( container ) {
			var classic = getClassic();
			if ( classic ) {
				classic.destroy( container );
			}
		},
	} );
}( window ) );
