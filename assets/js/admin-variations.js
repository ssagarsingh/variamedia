/**
 * VariaMedia Admin Variation Panel UI.
 *
 * Handles:
 * - Adding external video URLs (YouTube, Vimeo, HTTPS MP4)
 * - Adding self-hosted Media Library videos (MP4, WebM)
 * - Selecting poster images and optional .vtt caption tracks
 * - Accessible drag-and-drop + keyboard move up/down ordering across WC images & videos
 * - Client-side validation mirroring server-side VideoValidator rules
 *
 * Zero innerHTML injection; all DOM created safely via createElement / textContent.
 */
( function ( global, doc, $ ) {
	'use strict';

	if ( ! $ ) {
		return;
	}

	var config = global.variamediaAdmin || { i18n: {} };
	var i18n = config.i18n || {};

	function makeId() {
		return 'vm-' + Date.now().toString( 36 ) + '-' + Math.random().toString( 36 ).slice( 2, 10 );
	}

	function parseJsonSafe( raw, fallback ) {
		try {
			var parsed = JSON.parse( raw );
			return Array.isArray( parsed ) ? parsed : fallback;
		} catch ( err ) {
			return fallback;
		}
	}

	function isAllowedExternalUrl( raw ) {
		if ( typeof raw !== 'string' || ! raw.trim() ) {
			return false;
		}
		var trimmed = raw.trim();
		if ( trimmed.indexOf( '<' ) !== -1 || trimmed.indexOf( '>' ) !== -1 ) {
			return false;
		}
		if ( /^\s*(javascript|data|vbscript|file|blob)\s*:/i.test( trimmed ) ) {
			return false;
		}
		try {
			var parsed = new URL( trimmed );
			if ( parsed.protocol !== 'https:' ) {
				return false;
			}
			var host = parsed.hostname.toLowerCase();
			var ytHosts = [ 'youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be', 'www.youtu.be', 'youtube-nocookie.com', 'www.youtube-nocookie.com' ];
			var vimeoHosts = [ 'vimeo.com', 'www.vimeo.com', 'player.vimeo.com' ];
			if ( ytHosts.indexOf( host ) !== -1 || vimeoHosts.indexOf( host ) !== -1 ) {
				return true;
			}
			return host.indexOf( '.' ) !== -1 && /\.mp4$/i.test( parsed.pathname );
		} catch ( err ) {
			return false;
		}
	}

	function markVariationChanged( panel ) {
		$( panel ).closest( '.woocommerce_variation' ).addClass( 'variation-needs-update' );
		$( 'button.cancel-variation-changes, button.save-variation-changes' ).prop( 'disabled', false );
		$( '#variable_product_options' ).trigger( 'woocommerce_variations_input_changed' );
	}

	function initPanel( panel ) {
		if ( panel.getAttribute( 'data-variamedia-bound' ) === 'true' ) {
			return;
		}
		panel.setAttribute( 'data-variamedia-bound', 'true' );

		var videosInput = panel.querySelector( '.variamedia-videos-input' );
		var orderInput = panel.querySelector( '.variamedia-order-input' );
		var imagesSnapshot = panel.querySelector( '.variamedia-images-snapshot' );
		var orderList = panel.querySelector( '.variamedia-order-list' );
		var videosList = panel.querySelector( '.variamedia-videos-list' );
		var errorBox = panel.querySelector( '.variamedia-inline-errors' );

		var videos = parseJsonSafe( videosInput.value, [] );
		var order = parseJsonSafe( orderInput.value, [] );
		var images = parseJsonSafe( imagesSnapshot.value, [] );

		function syncInputs( dirty ) {
			var sanitizedVideos = videos.map( function ( v ) {
				return {
					id: v.id,
					source_type: v.source_type,
					provider: v.provider || '',
					attachment_id: v.attachment_id || 0,
					url: v.url || '',
					poster_id: v.poster_id || 0,
					track_id: v.track_id || 0,
					title: v.title || '',
					alt: v.alt || '',
					autoplay: Boolean( v.autoplay ),
					loop: Boolean( v.loop ),
					muted: Boolean( v.muted ),
				};
			} );

			videosInput.value = JSON.stringify( sanitizedVideos );
			orderInput.value = JSON.stringify( order );
			if ( dirty ) {
				markVariationChanged( panel );
			}
		}

		function reconcileOrder() {
			var validKeys = [];
			var map = {};

			images.forEach( function ( img ) {
				map[ img.key ] = { key: img.key, type: 'image', label: img.label, thumb: img.thumb || '' };
				validKeys.push( img.key );
			} );

			videos.forEach( function ( vid, idx ) {
				var key = 'video:' + vid.id;
				map[ key ] = {
					key: key,
					type: 'video',
					label: vid.title || ( ( i18n.videoLabel || 'Video' ) + ' #' + ( idx + 1 ) ),
					thumb: vid.poster_url || '',
				};
				validKeys.push( key );
			} );

			var next = [];
			var seen = {};
			order.forEach( function ( key ) {
				if ( map[ key ] && ! seen[ key ] ) {
					next.push( key );
					seen[ key ] = true;
				}
			} );
			validKeys.forEach( function ( key ) {
				if ( ! seen[ key ] ) {
					next.push( key );
					seen[ key ] = true;
				}
			} );
			order = next;
			return map;
		}

		function showError( msg ) {
			errorBox.textContent = msg || '';
		}

		function moveOrderItem( fromIndex, toIndex ) {
			if ( toIndex < 0 || toIndex >= order.length || fromIndex === toIndex ) {
				return;
			}
			var moved = order.splice( fromIndex, 1 )[ 0 ];
			order.splice( toIndex, 0, moved );
			renderOrder();
			syncInputs( true );
		}

		function renderOrder() {
			var map = reconcileOrder();
			while ( orderList.firstChild ) {
				orderList.removeChild( orderList.firstChild );
			}

			if ( ! order.length ) {
				var empty = doc.createElement( 'li' );
				empty.className = 'variamedia-order-empty';
				empty.textContent = i18n.noMediaHint || 'Add variation images or videos.';
				orderList.appendChild( empty );
				return;
			}

			var dragIndex = -1;
			order.forEach( function ( key, index ) {
				var meta = map[ key ];
				var li = doc.createElement( 'li' );
				li.className = 'variamedia-order-item variamedia-order-item--' + meta.type;
				li.setAttribute( 'draggable', 'true' );
				li.setAttribute( 'data-key', key );

				li.addEventListener( 'dragstart', function ( e ) {
					dragIndex = index;
					if ( e.dataTransfer ) {
						e.dataTransfer.effectAllowed = 'move';
						e.dataTransfer.setData( 'text/plain', key );
					}
					li.classList.add( 'is-dragging' );
				} );
				li.addEventListener( 'dragend', function () {
					li.classList.remove( 'is-dragging' );
				} );
				li.addEventListener( 'dragover', function ( e ) {
					e.preventDefault();
				} );
				li.addEventListener( 'drop', function ( e ) {
					e.preventDefault();
					if ( dragIndex !== -1 && dragIndex !== index ) {
						moveOrderItem( dragIndex, index );
					}
					dragIndex = -1;
				} );

				if ( meta.thumb ) {
					var thumb = doc.createElement( 'img' );
					thumb.src = meta.thumb;
					thumb.alt = '';
					thumb.className = 'variamedia-order-thumb';
					li.appendChild( thumb );
				} else {
					var badge = doc.createElement( 'span' );
					badge.className = 'variamedia-order-badge';
					badge.textContent = meta.type === 'video' ? '\u25B6' : 'IMG';
					li.appendChild( badge );
				}

				var label = doc.createElement( 'span' );
				label.className = 'variamedia-order-label';
				label.textContent = meta.label;
				li.appendChild( label );

				var controls = doc.createElement( 'span' );
				controls.className = 'variamedia-order-controls';

				var upBtn = doc.createElement( 'button' );
				upBtn.type = 'button';
				upBtn.className = 'button button-small';
				upBtn.setAttribute( 'aria-label', i18n.moveUp || 'Move up' );
				upBtn.textContent = '\u2191';
				upBtn.disabled = index === 0;
				upBtn.addEventListener( 'click', function () {
					moveOrderItem( index, index - 1 );
				} );

				var downBtn = doc.createElement( 'button' );
				downBtn.type = 'button';
				downBtn.className = 'button button-small';
				downBtn.setAttribute( 'aria-label', i18n.moveDown || 'Move down' );
				downBtn.textContent = '\u2193';
				downBtn.disabled = index === order.length - 1;
				downBtn.addEventListener( 'click', function () {
					moveOrderItem( index, index + 1 );
				} );

				controls.appendChild( upBtn );
				controls.appendChild( downBtn );
				li.appendChild( controls );
				orderList.appendChild( li );
			} );
		}

		function openMediaFrame( options, onSelect ) {
			if ( ! global.wp || ! global.wp.media ) {
				return;
			}
			var frame = global.wp.media( {
				title: options.title,
				button: { text: options.buttonText },
				library: options.library || {},
				multiple: false,
			} );
			frame.on( 'select', function () {
				var attachment = frame.state().get( 'selection' ).first().toJSON();
				onSelect( attachment );
			} );
			frame.open();
		}

		function renderVideos() {
			while ( videosList.firstChild ) {
				videosList.removeChild( videosList.firstChild );
			}

			videos.forEach( function ( video, idx ) {
				var card = doc.createElement( 'div' );
				card.className = 'variamedia-video-card';

				var header = doc.createElement( 'div' );
				header.className = 'variamedia-video-card__header';

				var heading = doc.createElement( 'strong' );
				heading.textContent = ( i18n.videoLabel || 'Video' ) + ' #' + ( idx + 1 ) + ' — ' +
					( video.source_type === 'self' ? ( i18n.sourceSelf || 'Media Library' ) : ( i18n.sourceUrl || 'External URL' ) );

				var removeBtn = doc.createElement( 'button' );
				removeBtn.type = 'button';
				removeBtn.className = 'button-link-delete variamedia-remove-video';
				removeBtn.textContent = i18n.remove || 'Remove';
				removeBtn.addEventListener( 'click', function () {
					videos.splice( idx, 1 );
					renderVideos();
					renderOrder();
					syncInputs( true );
					showError( '' );
				} );

				header.appendChild( heading );
				header.appendChild( removeBtn );
				card.appendChild( header );

				var body = doc.createElement( 'div' );
				body.className = 'variamedia-video-card__body';

				if ( video.source_type === 'self' ) {
					var pickVideoBtn = doc.createElement( 'button' );
					pickVideoBtn.type = 'button';
					pickVideoBtn.className = 'button';
					pickVideoBtn.textContent = video.attachment_id ? ( 'Video #' + video.attachment_id ) : ( i18n.chooseVideo || 'Choose Video' );
					pickVideoBtn.addEventListener( 'click', function () {
						openMediaFrame(
							{
								title: i18n.selectVideoTitle || 'Select Video',
								buttonText: i18n.selectVideoBtn || 'Use video',
								library: { type: config.allowedMimes || [ 'video/mp4', 'video/webm' ] },
							},
							function ( att ) {
								video.attachment_id = att.id;
								video.attachment_url = att.url;
								video.provider = 'self';
								renderVideos();
								renderOrder();
								syncInputs( true );
							}
						);
					} );
					body.appendChild( pickVideoBtn );
				} else {
					var urlInput = doc.createElement( 'input' );
					urlInput.type = 'url';
					urlInput.className = 'widefat variamedia-url-input';
					urlInput.placeholder = i18n.urlPlaceholder || 'https://www.youtube.com/watch?v=...';
					urlInput.value = video.url || '';
					urlInput.addEventListener( 'input', function () {
						video.url = urlInput.value.trim();
						if ( video.url && ! isAllowedExternalUrl( video.url ) ) {
							showError( i18n.invalidUrl || 'Invalid video URL.' );
							urlInput.classList.add( 'variamedia-invalid' );
						} else {
							showError( '' );
							urlInput.classList.remove( 'variamedia-invalid' );
						}
						syncInputs( true );
					} );
					body.appendChild( urlInput );
				}

				var titleInput = doc.createElement( 'input' );
				titleInput.type = 'text';
				titleInput.className = 'widefat';
				titleInput.placeholder = i18n.titlePlaceholder || 'Video title / accessible label';
				titleInput.value = video.title || '';
				titleInput.addEventListener( 'input', function () {
					video.title = titleInput.value;
					renderOrder();
					syncInputs( true );
				} );
				body.appendChild( titleInput );

				var mediaRow = doc.createElement( 'div' );
				mediaRow.className = 'variamedia-video-card__media-row';

				var posterBtn = doc.createElement( 'button' );
				posterBtn.type = 'button';
				posterBtn.className = 'button';
				posterBtn.textContent = video.poster_id ? ( 'Poster #' + video.poster_id ) : ( i18n.choosePoster || 'Choose Poster' );
				posterBtn.addEventListener( 'click', function () {
					openMediaFrame(
						{
							title: i18n.selectPosterTitle || 'Select Poster',
							buttonText: i18n.selectPosterBtn || 'Use poster',
							library: { type: 'image' },
						},
						function ( att ) {
							video.poster_id = att.id;
							video.poster_url = ( att.sizes && att.sizes.thumbnail && att.sizes.thumbnail.url ) || att.url;
							renderVideos();
							renderOrder();
							syncInputs( true );
						}
					);
				} );
				mediaRow.appendChild( posterBtn );

				if ( video.source_type === 'self' ) {
					var trackBtn = doc.createElement( 'button' );
					trackBtn.type = 'button';
					trackBtn.className = 'button';
					trackBtn.textContent = video.track_id ? ( 'Track #' + video.track_id ) : ( i18n.chooseTrack || 'Choose .vtt Track' );
					trackBtn.addEventListener( 'click', function () {
						openMediaFrame(
							{
								title: i18n.selectTrackTitle || 'Select .vtt Track',
								buttonText: i18n.selectTrackBtn || 'Use track',
								library: { type: [ 'text/vtt', 'text/plain' ] },
							},
							function ( att ) {
								video.track_id = att.id;
								video.track_url = att.url;
								renderVideos();
								syncInputs( true );
							}
						);
					} );
					mediaRow.appendChild( trackBtn );
				}

				body.appendChild( mediaRow );

				var toggles = doc.createElement( 'div' );
				toggles.className = 'variamedia-video-card__toggles';

				[
					{ key: 'autoplay', label: i18n.autoplayMuted || 'Autoplay (muted)' },
					{ key: 'muted', label: i18n.muted || 'Muted' },
					{ key: 'loop', label: i18n.loop || 'Loop' },
				].forEach( function ( opt ) {
					var lbl = doc.createElement( 'label' );
					var cb = doc.createElement( 'input' );
					cb.type = 'checkbox';
					cb.checked = Boolean( video[ opt.key ] );
					cb.addEventListener( 'change', function () {
						video[ opt.key ] = cb.checked;
						if ( opt.key === 'autoplay' && cb.checked ) {
							video.muted = true;
						}
						syncInputs( true );
					} );
					lbl.appendChild( cb );
					lbl.appendChild( doc.createTextNode( ' ' + opt.label ) );
					toggles.appendChild( lbl );
				} );

				body.appendChild( toggles );
				card.appendChild( body );
				videosList.appendChild( card );
			} );
		}

		var addBtns = panel.querySelectorAll( '.variamedia-add-video-btn' );
		for ( var i = 0; i < addBtns.length; i++ ) {
			addBtns[ i ].addEventListener( 'click', function () {
				var type = this.getAttribute( 'data-source-type' ) === 'self' ? 'self' : 'url';
				videos.push( {
					id: makeId(),
					source_type: type,
					provider: type === 'self' ? 'self' : '',
					attachment_id: 0,
					url: '',
					poster_id: 0,
					poster_url: '',
					track_id: 0,
					title: '',
					alt: '',
					autoplay: false,
					loop: false,
					muted: true,
				} );
				renderVideos();
				renderOrder();
				syncInputs( true );
			} );
		}

		renderVideos();
		renderOrder();
		syncInputs( false );
	}

	function scanPanels() {
		var panels = doc.querySelectorAll( '.variamedia-variation-panel' );
		for ( var i = 0; i < panels.length; i++ ) {
			initPanel( panels[ i ] );
		}
	}

	$( doc ).ready( scanPanels );
	$( '#woocommerce-product-data' ).on( 'woocommerce_variations_loaded woocommerce_variations_added', scanPanels );
}( window, document, window.jQuery ) );
