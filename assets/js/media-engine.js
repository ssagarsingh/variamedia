/**
 * VariaMedia Shared Frontend Media Engine.
 *
 * Manages adapter registration, WooCommerce variation event listening,
 * rapid-switch race safety, click-to-load video facades, accessibility
 * announcements, and safe DOM fallback.
 *
 * Zero eval() or unsafe innerHTML injection.
 */
( function ( global, doc ) {
	'use strict';

	var ALLOWED_EMBED_HOSTS = [
		'www.youtube-nocookie.com',
		'www.youtube.com',
		'player.vimeo.com',
	];

	function isSafeUrl( raw, requireHttps ) {
		if ( typeof raw !== 'string' || ! raw.trim() ) {
			return false;
		}
		var trimmed = raw.trim();
		if ( /^\s*(javascript|data|vbscript|file|blob)\s*:/i.test( trimmed ) ) {
			return false;
		}
		try {
			var parsed = new URL( trimmed, global.location ? global.location.href : 'https://example.com' );
			if ( requireHttps ) {
				return parsed.protocol === 'https:';
			}
			return parsed.protocol === 'https:' || parsed.protocol === 'http:';
		} catch ( err ) {
			return false;
		}
	}

	function isSafeEmbedUrl( raw ) {
		if ( ! isSafeUrl( raw, true ) ) {
			return false;
		}
		try {
			var parsed = new URL( raw );
			return ALLOWED_EMBED_HOSTS.indexOf( parsed.hostname.toLowerCase() ) !== -1;
		} catch ( err ) {
			return false;
		}
	}

	function validateMediaList( media ) {
		if ( ! Array.isArray( media ) ) {
			return [];
		}
		return media.filter( function ( item ) {
			if ( ! item || typeof item !== 'object' ) {
				return false;
			}
			if ( item.type === 'image' ) {
				return isSafeUrl( item.src, false );
			}
			if ( item.type === 'video' ) {
				if ( item.provider === 'youtube' || item.provider === 'vimeo' ) {
					return isSafeEmbedUrl( item.embed_url );
				}
				if ( item.provider === 'self' || item.provider === 'mp4' ) {
					return isSafeUrl( item.src, item.provider === 'mp4' );
				}
			}
			return false;
		} );
	}

	function stopAllVideos( container ) {
		if ( ! container || typeof container.querySelectorAll !== 'function' ) {
			return;
		}
		var videos = container.querySelectorAll( 'video' );
		for ( var i = 0; i < videos.length; i++ ) {
			try {
				videos[ i ].pause();
				videos[ i ].removeAttribute( 'src' );
				videos[ i ].load();
			} catch ( err ) {
				// Ignore teardown errors on detached nodes.
			}
		}
		var iframes = container.querySelectorAll( 'iframe[data-variamedia-player]' );
		for ( var j = 0; j < iframes.length; j++ ) {
			if ( iframes[ j ].parentNode ) {
				iframes[ j ].parentNode.removeChild( iframes[ j ] );
			}
		}
	}

	function shouldAutoplay( item, config ) {
		if ( ! item || ! item.autoplay || ! config || ! config.autoplayMuted ) {
			return false;
		}
		if ( config.respectReducedMotion && global.matchMedia ) {
			if ( global.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ) {
				return false;
			}
		}
		return true;
	}

	function buildActivePlayer( item, config ) {
		var i18n = ( config && config.i18n ) || {};

		if ( item.provider === 'youtube' || item.provider === 'vimeo' ) {
			if ( ! isSafeEmbedUrl( item.embed_url ) ) {
				return buildErrorNode( i18n.videoError || 'Unable to load this video.' );
			}
			var embedUrl = new URL( item.embed_url );
			embedUrl.searchParams.set( 'autoplay', '1' );
			if ( item.muted ) {
				embedUrl.searchParams.set( 'mute', '1' );
				embedUrl.searchParams.set( 'muted', '1' );
			}
			if ( item.loop ) {
				embedUrl.searchParams.set( 'loop', '1' );
				if ( item.provider === 'youtube' && item.video_id ) {
					embedUrl.searchParams.set( 'playlist', item.video_id );
				}
			}
			embedUrl.searchParams.set( 'playsinline', '1' );

			var iframe = doc.createElement( 'iframe' );
			iframe.setAttribute( 'data-variamedia-player', item.provider );
			iframe.setAttribute( 'src', embedUrl.toString() );
			iframe.setAttribute( 'title', item.title || item.alt || 'Product video' );
			iframe.setAttribute( 'frameborder', '0' );
			iframe.setAttribute( 'allow', 'autoplay; encrypted-media; picture-in-picture; fullscreen' );
			iframe.setAttribute( 'allowfullscreen', 'true' );
			iframe.setAttribute( 'referrerpolicy', 'strict-origin-when-cross-origin' );
			iframe.setAttribute( 'loading', 'lazy' );
			iframe.className = 'variamedia-player-frame';
			return iframe;
		}

		if ( ! isSafeUrl( item.src, item.provider === 'mp4' ) ) {
			return buildErrorNode( i18n.videoError || 'Unable to load this video.' );
		}

		var video = doc.createElement( 'video' );
		video.setAttribute( 'data-variamedia-player', item.provider );
		video.className = 'variamedia-player-video';
		video.controls = true;
		video.playsInline = true;
		video.setAttribute( 'playsinline', '' );
		video.preload = 'metadata';

		if ( item.muted ) {
			video.muted = true;
			video.setAttribute( 'muted', '' );
		}
		if ( item.loop ) {
			video.loop = true;
			video.setAttribute( 'loop', '' );
		}
		if ( item.title || item.alt ) {
			video.setAttribute( 'aria-label', item.title || item.alt );
		}
		if ( item.poster && isSafeUrl( item.poster.src, false ) ) {
			video.setAttribute( 'poster', item.poster.src );
		}

		var source = doc.createElement( 'source' );
		source.setAttribute( 'src', item.src );
		source.setAttribute( 'type', item.mime || 'video/mp4' );
		video.appendChild( source );

		if ( item.track_url && isSafeUrl( item.track_url, false ) ) {
			var track = doc.createElement( 'track' );
			track.setAttribute( 'kind', 'captions' );
			track.setAttribute( 'src', item.track_url );
			track.setAttribute( 'label', 'Captions' );
			video.appendChild( track );
		}

		video.autoplay = true;
		try {
			var playPromise = video.play();
			if ( playPromise && typeof playPromise.catch === 'function' ) {
				playPromise.catch( function () {
					// Mobile browsers may block autoplay; user controls remain visible.
				} );
			}
		} catch ( err ) {
			// Ignore autoplay denial errors.
		}

		return video;
	}

	function buildErrorNode( message ) {
		var div = doc.createElement( 'div' );
		div.className = 'variamedia-video-error';
		div.setAttribute( 'role', 'alert' );
		div.textContent = message;
		return div;
	}

	function createVideoFacade( item, config ) {
		var i18n = ( config && config.i18n ) || {};
		var wrapper = doc.createElement( 'div' );
		wrapper.className = 'variamedia-video-facade';
		wrapper.setAttribute( 'data-video-id', item.id || '' );
		wrapper.setAttribute( 'data-provider', item.provider || '' );

		if ( item.poster && item.poster.width && item.poster.height ) {
			wrapper.style.aspectRatio = item.poster.width + ' / ' + item.poster.height;
		} else {
			wrapper.style.aspectRatio = '16 / 9';
		}

		function activate() {
			if ( wrapper.getAttribute( 'data-playing' ) === 'true' ) {
				return;
			}
			wrapper.setAttribute( 'data-playing', 'true' );
			while ( wrapper.firstChild ) {
				wrapper.removeChild( wrapper.firstChild );
			}
			wrapper.appendChild( buildActivePlayer( item, config ) );
		}

		if ( shouldAutoplay( item, config ) ) {
			activate();
			return wrapper;
		}

		if ( item.poster && isSafeUrl( item.poster.src, false ) ) {
			var img = doc.createElement( 'img' );
			img.className = 'variamedia-video-poster';
			img.setAttribute( 'src', item.poster.src );
			img.setAttribute( 'alt', item.poster.alt || item.alt || item.title || '' );
			if ( item.poster.width ) {
				img.setAttribute( 'width', String( item.poster.width ) );
			}
			if ( item.poster.height ) {
				img.setAttribute( 'height', String( item.poster.height ) );
			}
			img.setAttribute( 'loading', 'lazy' );
			wrapper.appendChild( img );
		}

		var playBtn = doc.createElement( 'button' );
		playBtn.type = 'button';
		playBtn.className = 'variamedia-play-button';
		playBtn.setAttribute( 'aria-label', ( item.title ? i18n.playVideo + ': ' + item.title : ( i18n.playVideo || 'Play video' ) ) );

		var icon = doc.createElement( 'span' );
		icon.className = 'variamedia-play-icon';
		icon.setAttribute( 'aria-hidden', 'true' );
		playBtn.appendChild( icon );

		playBtn.addEventListener( 'click', function ( event ) {
			event.preventDefault();
			event.stopPropagation();
			activate();
		} );

		wrapper.appendChild( playBtn );
		wrapper.variamediaActivate = activate;
		return wrapper;
	}

	function VariaMediaEngine( config ) {
		this.config = config || {};
		this.adapters = [];
		this.activeBindings = [];
		this.liveRegion = null;
		this.switchToken = 0;
		this.boundForms = [];
	}

	VariaMediaEngine.prototype.log = function () {
		if ( this.config.diagnosticMode && global.console && typeof global.console.info === 'function' ) {
			var args = Array.prototype.slice.call( arguments );
			args.unshift( '[VariaMedia]' );
			global.console.info.apply( global.console, args );
		}
	};

	VariaMediaEngine.prototype.registerAdapter = function ( adapter ) {
		if (
			! adapter ||
			typeof adapter.id !== 'string' ||
			typeof adapter.detect !== 'function' ||
			typeof adapter.render !== 'function' ||
			typeof adapter.reset !== 'function' ||
			typeof adapter.destroy !== 'function'
		) {
			this.log( 'Rejected invalid adapter registration:', adapter );
			return;
		}
		// Replace existing adapter with same ID cleanly.
		this.adapters = this.adapters.filter( function ( existing ) {
			return existing.id !== adapter.id;
		} );
		this.adapters.push( adapter );
		this.adapters.sort( function ( a, b ) {
			return ( b.priority || 0 ) - ( a.priority || 0 );
		} );
		this.log( 'Registered adapter:', adapter.id );
	};

	VariaMediaEngine.prototype.ensureLiveRegion = function () {
		if ( this.liveRegion || ! doc || ! doc.body ) {
			return this.liveRegion;
		}
		var region = doc.createElement( 'div' );
		region.className = 'screen-reader-text variamedia-live-region';
		region.setAttribute( 'aria-live', 'polite' );
		region.setAttribute( 'aria-atomic', 'true' );
		doc.body.appendChild( region );
		this.liveRegion = region;
		return region;
	};

	VariaMediaEngine.prototype.announce = function ( message ) {
		var region = this.ensureLiveRegion();
		if ( ! region || ! message ) {
			return;
		}
		region.textContent = '';
		global.setTimeout( function () {
			region.textContent = message;
		}, 30 );
	};

	VariaMediaEngine.prototype.resolveTargets = function ( root ) {
		var scope = root || doc;
		var matched = [];
		var seenContainers = [];

		for ( var i = 0; i < this.adapters.length; i++ ) {
			var adapter = this.adapters[ i ];
			var adapterCfg = ( this.config.adapters && this.config.adapters[ adapter.id ] ) || {};
			var selector = adapterCfg.selector || adapter.selector;
			if ( ! selector || ! scope.querySelectorAll ) {
				continue;
			}
			var nodes = scope.querySelectorAll( selector );
			for ( var j = 0; j < nodes.length; j++ ) {
				var el = nodes[ j ];
				if ( seenContainers.indexOf( el ) !== -1 ) {
					continue;
				}
				if ( adapter.detect( el, adapterCfg ) ) {
					seenContainers.push( el );
					matched.push( { adapter: adapter, container: el, adapterConfig: adapterCfg } );
				}
			}
		}

		return matched;
	};

	VariaMediaEngine.prototype.applyVariation = function ( variation, root ) {
		var self = this;
		var token = ++this.switchToken;
		var payload = variation && variation.variamedia;
		var media = payload && Array.isArray( payload.media ) ? validateMediaList( payload.media ) : [];

		if ( ! media.length ) {
			return Promise.resolve( { applied: 0, token: token } );
		}

		var targets = this.resolveTargets( root );
		var applied = 0;

		var tasks = targets.map( function ( target ) {
			stopAllVideos( target.container );
			return Promise.resolve()
				.then( function () {
					if ( token !== self.switchToken ) {
						return;
					}
					return target.adapter.render( target.container, media, {
						engine: self,
						config: self.config,
						adapterConfig: target.adapterConfig,
						variation: variation,
						token: token,
					} );
				} )
				.then( function () {
					if ( token === self.switchToken ) {
						applied += 1;
					}
				} )
				.catch( function ( err ) {
					self.log( 'Adapter render error; attempting safe reset:', target.adapter.id, err );
					try {
						target.adapter.reset( target.container );
					} catch ( resetErr ) {
						self.log( 'Adapter reset error:', target.adapter.id, resetErr );
					}
				} );
		} );

		return Promise.all( tasks ).then( function () {
			if ( token === self.switchToken && applied > 0 ) {
				self.announce( ( self.config.i18n && self.config.i18n.galleryUpdated ) || 'Product gallery updated.' );
			}
			return { applied: applied, token: token };
		} );
	};

	VariaMediaEngine.prototype.resetAll = function ( root ) {
		var self = this;
		var token = ++this.switchToken;
		var targets = this.resolveTargets( root );

		var tasks = targets.map( function ( target ) {
			stopAllVideos( target.container );
			return Promise.resolve()
				.then( function () {
					return target.adapter.reset( target.container, {
						engine: self,
						config: self.config,
						adapterConfig: target.adapterConfig,
						token: token,
					} );
				} )
				.catch( function ( err ) {
					self.log( 'Adapter reset error:', target.adapter.id, err );
				} );
		} );

		return Promise.all( tasks ).then( function () {
			if ( token === self.switchToken && targets.length > 0 ) {
				self.announce( ( self.config.i18n && self.config.i18n.galleryReset ) || 'Product gallery reset to default.' );
			}
			return { reset: targets.length, token: token };
		} );
	};

	VariaMediaEngine.prototype.bindVariationForm = function ( form ) {
		var self = this;
		if ( ! form || this.boundForms.indexOf( form ) !== -1 ) {
			return;
		}
		this.boundForms.push( form );

		var $ = global.jQuery;
		if ( $ ) {
			$( form )
				.on( 'found_variation.variamedia', function ( event, variation ) {
					self.applyVariation( variation, doc );
				} )
				.on( 'reset_data.variamedia', function () {
					self.resetAll( doc );
				} );
		}
	};

	VariaMediaEngine.prototype.init = function () {
		var self = this;
		var forms = doc.querySelectorAll( 'form.variations_form' );
		for ( var i = 0; i < forms.length; i++ ) {
			this.bindVariationForm( forms[ i ] );
		}

		// Support dynamically injected forms (quick-view popups / AJAX modals).
		if ( global.MutationObserver && doc.body ) {
			var observer = new global.MutationObserver( function ( mutations ) {
				for ( var m = 0; m < mutations.length; m++ ) {
					var added = mutations[ m ].addedNodes;
					for ( var n = 0; n < added.length; n++ ) {
						var node = added[ n ];
						if ( node && node.nodeType === 1 ) {
							if ( node.matches && node.matches( 'form.variations_form' ) ) {
								self.bindVariationForm( node );
							} else if ( node.querySelectorAll ) {
								var innerForms = node.querySelectorAll( 'form.variations_form' );
								for ( var k = 0; k < innerForms.length; k++ ) {
									self.bindVariationForm( innerForms[ k ] );
								}
							}
						}
					}
				}
			} );
			observer.observe( doc.body, { childList: true, subtree: true } );
			this.observer = observer;
		}

		// Stop active videos when PhotoSwipe lightbox closes.
		doc.addEventListener( 'click', function ( event ) {
			if ( event.target && event.target.closest && event.target.closest( '.pswp__button--close, .variamedia-lightbox-close' ) ) {
				stopAllVideos( doc );
			}
		} );
		doc.addEventListener( 'keydown', function ( event ) {
			if ( event.key === 'Escape' ) {
				stopAllVideos( doc.querySelector( '.pswp--open, .variamedia-lightbox' ) );
			}
		} );

		this.log( 'Initialized with', this.adapters.length, 'adapter(s).' );
	};

	VariaMediaEngine.prototype.destroy = function () {
		var $ = global.jQuery;
		for ( var i = 0; i < this.boundForms.length; i++ ) {
			if ( $ ) {
				$( this.boundForms[ i ] ).off( '.variamedia' );
			}
		}
		this.boundForms = [];
		if ( this.observer ) {
			this.observer.disconnect();
			this.observer = null;
		}
		var targets = this.resolveTargets( doc );
		for ( var j = 0; j < targets.length; j++ ) {
			stopAllVideos( targets[ j ].container );
			try {
				targets[ j ].adapter.destroy( targets[ j ].container );
			} catch ( err ) {
				this.log( 'Destroy error:', targets[ j ].adapter.id, err );
			}
		}
	};

	var sharedHelpers = {
		isSafeUrl: isSafeUrl,
		isSafeEmbedUrl: isSafeEmbedUrl,
		validateMediaList: validateMediaList,
		stopAllVideos: stopAllVideos,
		createVideoFacade: createVideoFacade,
	};

	// Export for browser & Node.js unit testing.
	if ( typeof module !== 'undefined' && module.exports ) {
		module.exports = {
			VariaMediaEngine: VariaMediaEngine,
			helpers: sharedHelpers,
		};
	}

	var engine = new VariaMediaEngine( global.variamediaConfig || {} );
	engine.helpers = sharedHelpers;
	global.variamediaEngine = engine;

	if ( doc && doc.readyState ) {
		if ( doc.readyState === 'loading' ) {
			doc.addEventListener( 'DOMContentLoaded', function () {
				engine.init();
			} );
		} else {
			engine.init();
		}
	}
}( typeof window !== 'undefined' ? window : globalThis, typeof document !== 'undefined' ? document : null ) );
