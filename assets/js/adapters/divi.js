/**
 * Divi 4 / Divi 5 Woo Product Images Adapter (Experimental).
 *
 * Delegates Divi 4 (.et_pb_wc_images .woocommerce-product-gallery) to the
 * Classic adapter; leaves unknown Divi 5 modules untouched safely.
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
		id: 'divi',
		priority: 32,
		selector: '.et_pb_wc_images .woocommerce-product-gallery',

		detect: function ( container ) {
			return Boolean( container && container.closest && container.closest( '.et_pb_wc_images' ) );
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
