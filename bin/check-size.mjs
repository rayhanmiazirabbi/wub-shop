#!/usr/bin/env node
/**
 * Fails when built theme CSS/JS exceed the gzip budgets in
 * benchmarks/budgets.json. Run after `npm run build`.
 *
 * - Storefront: every CSS/JS file in assets/build and assets/css, except
 *   admin/editor-only build entries and per-block stylesheets, summed.
 * - Per-block CSS (assets/css/blocks): each file capped on its own, since a
 *   block's stylesheet loads only on pages that render it.
 */
/* eslint-disable no-console */
import { readFileSync, readdirSync, statSync, existsSync } from 'node:fs';
import { join, extname, relative, sep, basename } from 'node:path';
import { gzipSync } from 'node:zlib';
import { fileURLToPath } from 'node:url';

const root = fileURLToPath( new URL( '..', import.meta.url ) );
const budgets = JSON.parse(
	readFileSync( join( root, 'benchmarks/budgets.json' ), 'utf8' )
);
const buildDirs = [ join( root, 'assets/build' ), join( root, 'assets/css' ) ];
const adminOnly = new Set( budgets.adminOnlyEntries ?? [] );

const walk = ( dir ) =>
	existsSync( dir )
		? readdirSync( dir ).flatMap( ( name ) => {
				const path = join( dir, name );
				return statSync( path ).isDirectory() ? walk( path ) : [ path ];
			} )
		: [];

/**
 * Build entry a file belongs to: `admin-options.js` and
 * `style-admin-options-rtl.css` both map to `admin-options`.
 *
 * @param {string} file Path.
 * @return {string} Entry name.
 */
const entryOf = ( file ) =>
	basename( file )
		.replace( /\.(js|css)$/, '' )
		.replace( /^style-/, '' )
		.replace( /-rtl$/, '' );

const kb = ( bytes ) => ( bytes / 1024 ).toFixed( 2 );
const totals = { css: 0, js: 0 };
const oversizedBlocks = [];
let blockTotal = 0;
let adminTotal = 0;

for ( const file of buildDirs.flatMap( walk ) ) {
	const ext = extname( file ).slice( 1 );
	if ( ! ( ext in totals ) ) {
		continue;
	}
	const rel = relative( root, file ).split( sep ).join( '/' );
	const size = gzipSync( readFileSync( file ) ).length;

	let group = 'storefront';
	if (
		rel.startsWith( 'assets/build/' ) &&
		adminOnly.has( entryOf( file ) )
	) {
		group = 'admin';
		adminTotal += size;
	} else if ( rel.startsWith( 'assets/css/blocks/' ) ) {
		group = 'block';
		blockTotal += size;
		if ( size / 1024 > budgets.blockCssMaxGzipKb ) {
			oversizedBlocks.push( `${ rel } (${ kb( size ) } KB)` );
		}
	} else {
		totals[ ext ] += size;
	}
	console.log( `${ rel }\t${ kb( size ) } KB gz\t${ group }` );
}

let failed = false;
for ( const [ ext, limitKb ] of Object.entries( budgets.storefrontGzipKb ) ) {
	const ok = totals[ ext ] / 1024 <= limitKb;
	failed ||= ! ok;
	console.log(
		`${ ok ? 'PASS' : 'FAIL' } storefront ${ ext }: ${ kb(
			totals[ ext ]
		) } KB / ${ limitKb } KB`
	);
}

failed ||= oversizedBlocks.length > 0;
console.log(
	oversizedBlocks.length
		? `FAIL block css over ${
				budgets.blockCssMaxGzipKb
			} KB each: ${ oversizedBlocks.join( ', ' ) }`
		: `PASS block css: every file <= ${
				budgets.blockCssMaxGzipKb
			} KB (${ kb( blockTotal ) } KB across all blocks)`
);
console.log(
	`INFO admin/editor only (not budgeted): ${ kb( adminTotal ) } KB`
);
process.exit( failed ? 1 : 0 );
