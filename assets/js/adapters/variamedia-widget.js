/**
 * VariaMedia Self-Contained Gallery Widget Adapter.
 *
 * Powers [variamedia_gallery] shortcode and the Elementor widget fallback with
 * keyboard navigation, thumbnails, click-to-load video facades, and lightbox.
 */
( function ( global, doc ) {
	'use strict';

	var engine = global.variamediaEngine;
	if ( ! engine ) {
		return;
	}

	var snapshots = new WeakMap();

	function renderWidget( container, media, config ) {
		var i18n = ( config && config.i18n ) || {};
		var activeIndex = 0;

		while ( container.firstChild ) {
			container.removeChild( container.firstChild );
		}

		var stage = doc.createElement( 'div' );
		stage.className = 'variamedia-gallery__stage';

		var thumbs = doc.createElement( 'div' );
		thumbs.className = 'variamedia-gallery__thumbs';
		thumbs.setAttribute( 'role', 'tablist' );

		function showSlide( idx ) {
			if ( idx < 0 || idx >= media.length ) {
				return;
			}
			engine.helpers.stopAllVideos( stage );
			activeIndex = idx;
			var item = media[ idx ];

			while ( stage.firstChild ) {
				stage.removeChild( stage.firstChild );
			}

			if ( item.type === 'video' ) {
				stage.appendChild( engine.helpers.createVideoFacade( item, config ) );
			} else {
				var img = doc.createElement( 'img' );
				img.className = 'variamedia-gallery__image';
				img.setAttribute( 'src', item.src );
				img.setAttribute( 'alt', item.alt || '' );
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
				stage.appendChild( img );
			}

			var buttons = thumbs.querySelectorAll( 'button' );
			for ( var b = 0; b < buttons.length; b++ ) {
				var isCurrent = b === idx;
				buttons[ b ].setAttribute( 'aria-selected', isCurrent ? 'true' : 'false' );
				buttons[ b ].classList.toggle( 'is-active', isCurrent );
			}
		}

		if ( media.length > 1 ) {
			var prevBtn = doc.createElement( 'button' );
			prevBtn.type = 'button';
			prevBtn.className = 'variamedia-gallery__nav variamedia-gallery__nav--prev';
			prevBtn.setAttribute( 'aria-label', i18n.prevSlide || 'Previous item' );
			prevBtn.textContent = '\u2039';
			prevBtn.addEventListener( 'click', function () {
				showSlide( ( activeIndex - 1 + media.length ) % media.length );
			} );

			var nextBtn = doc.createElement( 'button' );
			nextBtn.type = 'button';
			nextBtn.className = 'variamedia-gallery__nav variamedia-gallery__nav--next';
			nextBtn.setAttribute( 'aria-label', i18n.nextSlide || 'Next item' );
			nextBtn.textContent = '\u203a';
			nextBtn.addEventListener( 'click', function () {
				showSlide( ( activeIndex + 1 ) % media.length );
			} );

			container.appendChild( prevBtn );
			container.appendChild( nextBtn );
		}

		container.appendChild( stage );

		if ( media.length > 1 ) {
			for ( var i = 0; i < media.length; i++ ) {
				( function ( index, item ) {
					var btn = doc.createElement( 'button' );
					btn.type = 'button';
					btn.className = 'variamedia-gallery__thumb' + ( item.type === 'video' ? ' is-video' : '' );
					btn.setAttribute( 'role', 'tab' );
					btn.setAttribute( 'aria-selected', index === 0 ? 'true' : 'false' );
					btn.setAttribute( 'aria-label', item.title || item.alt || ( item.type === 'video' ? 'Video ' + ( index + 1 ) : 'Image ' + ( index + 1 ) ) );

					var tSrc = item.type === 'video'
						? ( ( item.poster && ( item.poster.thumb_src || item.poster.src ) ) || '' )
						: ( item.thumb_src || item.src );

					if ( tSrc && engine.helpers.isSafeUrl( tSrc, false ) ) {
						var tImg = doc.createElement( 'img' );
						tImg.setAttribute( 'src', tSrc );
						tImg.setAttribute( 'alt', '' );
						btn.appendChild( tImg );
					} else {
						btn.textContent = item.type === 'video' ? '\u25B6' : String( index + 1 );
					}

					btn.addEventListener( 'click', function () {
						showSlide( index );
					} );
					thumbs.appendChild( btn );
				}( i, media[ i ] ) );
			}
			container.appendChild( thumbs );
		}

		showSlide( 0 );
	}

	engine.registerAdapter( {
		id: 'variamedia-widget',
		priority: 100,
		selector: '.variamedia-gallery',

		detect: function ( container ) {
			return Boolean( container && container.classList && container.classList.contains( 'variamedia-gallery' ) );
		},

		render: function ( container, media, context ) {
			if ( ! snapshots.has( container ) ) {
				snapshots.set( container, container.cloneNode( true ) );
			}
			renderWidget( container, media, context.config );
		},

		reset: function ( container ) {
			engine.helpers.stopAllVideos( container );
			var snapshot = snapshots.get( container );
			if ( ! snapshot ) {
				return;
			}
			while ( container.firstChild ) {
				container.removeChild( container.firstChild );
			}
			var cloned = snapshot.cloneNode( true );
			while ( cloned.firstChild ) {
				container.appendChild( cloned.firstChild );
			}
		},

		destroy: function ( container ) {
			engine.helpers.stopAllVideos( container );
		},
	} );
}( window, document ) );
