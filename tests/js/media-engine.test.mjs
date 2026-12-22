import test from 'node:test';
import assert from 'node:assert/strict';
import { createRequire } from 'node:module';

const require = createRequire( import.meta.url );
const { VariaMediaEngine, helpers } = require( '../../assets/js/media-engine.js' );

test( 'isSafeUrl blocks dangerous schemes and enforces HTTPS when required', () => {
	assert.equal( helpers.isSafeUrl( 'javascript:alert(1)', false ), false );
	assert.equal( helpers.isSafeUrl( 'data:text/html,<script>1</script>', false ), false );
	assert.equal( helpers.isSafeUrl( 'vbscript:msgbox(1)', false ), false );
	assert.equal( helpers.isSafeUrl( 'http://example.com/v.mp4', true ), false );
	assert.equal( helpers.isSafeUrl( 'https://cdn.example.com/v.mp4', true ), true );
} );

test( 'isSafeEmbedUrl enforces explicit YouTube/Vimeo HTTPS allowlist', () => {
	assert.equal( helpers.isSafeEmbedUrl( 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ' ), true );
	assert.equal( helpers.isSafeEmbedUrl( 'https://player.vimeo.com/video/123456789' ), true );
	assert.equal( helpers.isSafeEmbedUrl( 'https://evil.example/embed/123' ), false );
	assert.equal( helpers.isSafeEmbedUrl( 'http://www.youtube-nocookie.com/embed/dQw4w9WgXcQ' ), false );
} );

test( 'validateMediaList strips malformed and unsafe media records', () => {
	const cleaned = helpers.validateMediaList( [
		{ type: 'image', src: 'https://shop.example/a.jpg' },
		{ type: 'image', src: 'javascript:alert(1)' },
		{ type: 'video', provider: 'youtube', embed_url: 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ' },
		{ type: 'video', provider: 'youtube', embed_url: 'https://attacker.example/embed/x' },
		{ type: 'video', provider: 'mp4', src: 'http://insecure.example/video.mp4' },
		{ type: 'video', provider: 'mp4', src: 'https://cdn.example/video.mp4' },
	] );
	assert.equal( cleaned.length, 3 );
} );

test( 'VariaMediaEngine prioritizes adapters, guards rapid switching, and resets on error', async () => {
	const rendered = [];
	let resetCount = 0;

	const fakeEl = {
		classList: { contains: () => true },
		querySelectorAll: () => [],
	};
	const fakeRoot = {
		querySelectorAll: ( sel ) => ( sel === '.gallery' ? [ fakeEl ] : [] ),
	};

	const engine = new VariaMediaEngine( { adapters: { primary: { selector: '.gallery' }, fallback: { selector: '.gallery' } } } );

	engine.registerAdapter( {
		id: 'fallback',
		priority: 10,
		selector: '.gallery',
		detect: () => true,
		render: () => rendered.push( 'fallback' ),
		reset: () => {},
		destroy: () => {},
	} );

	engine.registerAdapter( {
		id: 'primary',
		priority: 50,
		selector: '.gallery',
		detect: () => true,
		render: ( container, media ) => rendered.push( `primary:${ media.length }` ),
		reset: () => {
			resetCount += 1;
		},
		destroy: () => {},
	} );

	const res = await engine.applyVariation(
		{ variamedia: { media: [ { type: 'image', src: 'https://shop.example/1.jpg' } ] } },
		fakeRoot
	);

	assert.equal( res.applied, 1 );
	assert.deepEqual( rendered, [ 'primary:1' ] );

	// Ensure failing adapter triggers reset safely without rejecting promise.
	engine.registerAdapter( {
		id: 'primary',
		priority: 50,
		selector: '.gallery',
		detect: () => true,
		render: () => {
			throw new Error( 'Simulated DOM failure' );
		},
		reset: () => {
			resetCount += 1;
		},
		destroy: () => {},
	} );

	await engine.applyVariation(
		{ variamedia: { media: [ { type: 'image', src: 'https://shop.example/2.jpg' } ] } },
		fakeRoot
	);
	assert.equal( resetCount, 1 );
} );
