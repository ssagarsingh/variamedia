/**
 * WooCommerce Classic Product Gallery Adapter.
 *
 * Replaces .woocommerce-product-gallery slides cleanly on variation switch,
 * destroys/re-initializes FlexSlider safely, preserves PhotoSwipe/Zoom on
 * image slides, and renders click-to-load video facades on video slides.
 */
( function ( global, doc ) {
	'use strict';

	var engine = global.variamediaEngine;
	if ( ! engine ) {
		return;
	}

	var snapshots = new WeakMap();

	function saveSnapshot( container ) {
		if ( ! snapshots.has( container ) ) {
			snapshots.set( container, container.cloneNode( true ) );
		}
	}

	function destroyFlexslider( container ) {
		var $ = global.jQuery;
		if ( ! $ ) {
			return;
		}
		var $gallery = $( container );
		try {
			if ( $gallery.data( 'flexslider' ) && typeof $gallery.flexslider === 'function' ) {
				$gallery.flexslider( 'destroy' );
			}
			$gallery.removeData( 'flexslider' );
			$gallery.removeData( 'product_gallery' );
		} catch ( err ) {
			engine.log( 'FlexSlider destroy skipped:', err );
		}

		// Clean leftover FlexSlider wrappers to prevent layout corruption.
		var navs = container.querySelectorAll( '.flex-control-nav, .flex-direction-nav' );
		for ( var i = 0; i < navs.length; i++ ) {
			if ( navs[ i ].parentNode ) {
				navs[ i ].parentNode.removeChild( navs[ i ] );
			}
		}

		var viewport = container.querySelector( '.flex-viewport' );
		if ( viewport && viewport.parentNode ) {
			while ( viewport.firstChild ) {
				viewport.parentNode.insertBefore( viewport.firstChild, viewport );
			}
			viewport.parentNode.removeChild( viewport );
		}
	}

	function buildSlide( item, index, config ) {
		var slide = doc.createElement( 'div' );
		slide.className = 'woocommerce-product-gallery__image variamedia-slide';
		slide.setAttribute( 'data-variamedia-key', item.key || '' );

		if ( item.type === 'video' ) {
			var thumbSrc = ( item.poster && item.poster.thumb_src ) || ( item.poster && item.poster.src ) || '';
			if ( thumbSrc ) {
				slide.setAttribute( 'data-thumb', thumbSrc );
			}
			slide.setAttribute( 'data-thumb-alt', item.title || item.alt || 'Video' );
			slide.classList.add( 'variamedia-slide--video' );
			slide.appendChild( engine.helpers.createVideoFacade( item, config ) );
			return slide;
		}

		slide.setAttribute( 'data-thumb', item.thumb_src || item.src );
		slide.setAttribute( 'data-thumb-alt', item.alt || '' );

		var link = doc.createElement( 'a' );
		link.setAttribute( 'href', item.full_src || item.src );

		var img = doc.createElement( 'img' );
		img.setAttribute( 'src', item.src );
		img.setAttribute( 'alt', item.alt || '' );
		img.setAttribute( 'title', item.title || '' );
		img.setAttribute( 'data-large_image', item.full_src || item.src );
		if ( item.full_width ) {
			img.setAttribute( 'data-large_image_width', String( item.full_width ) );
		}
		if ( item.full_height ) {
			img.setAttribute( 'data-large_image_height', String( item.full_height ) );
		}
		if ( item.width ) {
			img.setAttribute( 'width', String( item.width ) );
		}
		if ( item.height ) {
			img.setAttribute( 'height', String( item.height ) );
		}
		if ( item.srcset ) {
			img.setAttribute( 'srcset', item.srcset );
		}
		if ( item.sizes ) {
			img.setAttribute( 'sizes', item.sizes );
		}
		if ( index === 0 ) {
			img.className = 'wp-post-image';
			img.setAttribute( 'fetchpriority', 'high' );
		} else {
			img.setAttribute( 'loading', 'lazy' );
		}

		link.appendChild( img );
		slide.appendChild( link );
		return slide;
	}

	function reinitWooGallery( container, adapterConfig ) {
		var $ = global.jQuery;
		if ( ! $ ) {
			return;
		}
		var $gallery = $( container );
		if ( typeof $gallery.wc_product_gallery === 'function' ) {
			try {
				$gallery.wc_product_gallery( {
					zoom_enabled: Boolean( adapterConfig && adapterConfig.zoom ),
					photoswipe_enabled: Boolean( adapterConfig && adapterConfig.lightbox ),
					flexslider_enabled: Boolean( adapterConfig && adapterConfig.slider ),
				} );
			} catch ( err ) {
				engine.log( 'wc_product_gallery re-init error:', err );
			}
		}

		// Pause videos when switching slides via FlexSlider thumbnails/arrows.
		var slider = $gallery.data( 'flexslider' );
		if ( slider && slider.vars ) {
			var prevBefore = slider.vars.before;
			slider.vars.before = function () {
				engine.helpers.stopAllVideos( container );
				if ( typeof prevBefore === 'function' ) {
					prevBefore.apply( this, arguments );
				}
			};
		}
	}

	var classicAdapter = {
		id: 'classic',
		priority: 10,
		selector: '.woocommerce-product-gallery',

		detect: function ( container ) {
			return Boolean( container && container.classList && container.classList.contains( 'woocommerce-product-gallery' ) );
		},

		render: function ( container, media, context ) {
			saveSnapshot( container );
			engine.helpers.stopAllVideos( container );
			destroyFlexslider( container );

			var wrapper = container.querySelector( '.woocommerce-product-gallery__wrapper' );
			if ( ! wrapper ) {
				wrapper = doc.createElement( 'div' );
				wrapper.className = 'woocommerce-product-gallery__wrapper';
				container.appendChild( wrapper );
			}

			while ( wrapper.firstChild ) {
				wrapper.removeChild( wrapper.firstChild );
			}

			for ( var i = 0; i < media.length; i++ ) {
				wrapper.appendChild( buildSlide( media[ i ], i, context.config ) );
			}

			container.style.opacity = '1';
			container.setAttribute( 'data-variamedia-active', 'classic' );
			reinitWooGallery( container, context.adapterConfig );
		},

		reset: function ( container, context ) {
			engine.helpers.stopAllVideos( container );
			var snapshot = snapshots.get( container );
			if ( ! snapshot ) {
				return;
			}
			destroyFlexslider( container );

			while ( container.firstChild ) {
				container.removeChild( container.firstChild );
			}
			var cloned = snapshot.cloneNode( true );
			while ( cloned.firstChild ) {
				container.appendChild( cloned.firstChild );
			}
			container.removeAttribute( 'data-variamedia-active' );
			reinitWooGallery( container, context && context.adapterConfig );
		},

		destroy: function ( container ) {
			engine.helpers.stopAllVideos( container );
			destroyFlexslider( container );
		},
	};

	engine.registerAdapter( classicAdapter );
}( window, document ) );
