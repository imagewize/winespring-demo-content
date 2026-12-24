#!/usr/bin/env node
// Photos for the interior demo. They are Unsplash photos, so they are never committed
// (see ../.gitignore) and never go into the Winespring theme, which is GPL.
//
//   node photos.mjs search scripts/searches.json   # small candidates to choose from by eye
//   node photos.mjs fetch photos.json              # download the chosen photos, write CREDITS.md
//
// Reads UNSPLASH_ACCESS_KEY from ../.env (gitignored) or the environment. Never prints it.

import { readFileSync, writeFileSync, mkdirSync, existsSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { dirname, resolve } from 'node:path';

const root = resolve( dirname( fileURLToPath( import.meta.url ) ), '..' );
const envFile = resolve( root, '.env' );
const env = existsSync( envFile ) ? readFileSync( envFile, 'utf8' ) : '';
const key = ( env.match( /^UNSPLASH_ACCESS_KEY=(.+)$/m ) || [] )[ 1 ]?.trim() || process.env.UNSPLASH_ACCESS_KEY;
const [ mode, file ] = process.argv.slice( 2 );

if ( ! key || ! mode || ! file ) {
	console.error( 'Usage: photos.mjs search|fetch <file.json>, with UNSPLASH_ACCESS_KEY in .env' );
	process.exit( 1 );
}

const api = async ( url ) => {
	const res = await fetch( url, { headers: { Authorization: `Client-ID ${ key }`, 'Accept-Version': 'v1' } } );
	if ( ! res.ok ) {
		throw new Error( `Unsplash HTTP ${ res.status } for ${ new URL( url ).pathname }` );
	}
	console.log( `  (${ res.headers.get( 'x-ratelimit-remaining' ) } requests left this hour)` );
	return res.json();
};
const save = async ( url, path ) => {
	const res = await fetch( url );
	if ( ! res.ok ) {
		throw new Error( `image HTTP ${ res.status }` );
	}
	writeFileSync( path, Buffer.from( await res.arrayBuffer() ) );
};

const input = JSON.parse( readFileSync( resolve( file ), 'utf8' ) );

if ( mode === 'search' ) {
	const dir = resolve( root, 'candidates' );
	mkdirSync( dir, { recursive: true } );
	const indexFile = resolve( dir, 'index.json' );
	const index = existsSync( indexFile ) ? JSON.parse( readFileSync( indexFile, 'utf8' ) ) : {};
	for ( const s of input ) {
		const q = new URLSearchParams( { query: s.query, per_page: '18', content_filter: 'high' } );
		if ( s.orientation ) {
			q.set( 'orientation', s.orientation );
		}
		const { results } = await api( `https://api.unsplash.com/search/photos?${ q }` );
		// Unsplash+ photos need a paid licence, so skip them.
		const free = results.filter( ( p ) => ! p.premium && ! p.plus );
		await Promise.all( free.map( ( p, i ) => {
			const name = `${ s.use }-${ String( i + 1 ).padStart( 2, '0' ) }`;
			index[ name ] = { id: p.id, by: p.user.name, profile: p.user.links.html, page: p.links.html, download: p.links.download_location, alt: p.alt_description, size: `${ p.width }x${ p.height }` };
			return save( p.urls.small, resolve( dir, `${ name }.jpg` ) );
		} ) );
		console.log( `${ s.use }: ${ free.length }` );
	}
	writeFileSync( indexFile, JSON.stringify( index, null, 1 ) );
} else {
	const dir = resolve( root, 'images' );
	mkdirSync( dir, { recursive: true } );
	for ( const p of input ) {
		const out = resolve( dir, `${ p.name }.jpg` );
		if ( existsSync( out ) ) {
			continue;
		}
		// Unsplash asks API clients to call the download endpoint when a photo is used.
		const { url } = await api( p.download );
		await save( `${ url }${ url.includes( '?' ) ? '&' : '?' }w=${ p.width || 1400 }&q=80&fm=jpg`, out );
		console.log( `ok ${ p.name }` );
	}
	const rows = input.map( ( p ) => `| ${ p.name } | [${ p.by }](${ p.profile }) | ${ p.page } |` );
	writeFileSync( resolve( root, 'CREDITS.md' ), `# Photo credits\n\nPhotos from [Unsplash](https://unsplash.com/) under the Unsplash License. Demo use only: not\nGPL-compatible, not committed here, and never to be bundled with the theme.\n\n| Photo | Photographer | Source |\n|---|---|---|\n${ rows.join( '\n' ) }\n` );
}
