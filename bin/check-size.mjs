#!/usr/bin/env node
/**
 * Fails when built initial theme CSS/JS exceed the gzip budgets in
 * benchmarks/budgets.json. Run after `npm run build`.
 */
/* eslint-disable no-console */
import { readFileSync, readdirSync, statSync, existsSync } from 'node:fs';
import { join, extname, relative } from 'node:path';
import { gzipSync } from 'node:zlib';
import { fileURLToPath } from 'node:url';

const root = fileURLToPath( new URL( '..', import.meta.url ) );
const budgets = JSON.parse(
	readFileSync( join( root, 'benchmarks/budgets.json' ), 'utf8' )
);
const buildDirs = [
	join( root, 'assets/build' ),
	join( root, 'assets/css' ),
];

const walk = ( dir ) =>
	existsSync( dir )
		? readdirSync( dir ).flatMap( ( name ) => {
				const path = join( dir, name );
				return statSync( path ).isDirectory() ? walk( path ) : [ path ];
			} )
		: [];

const totals = { css: 0, js: 0 };
for ( const file of buildDirs.flatMap( walk ) ) {
	const ext = extname( file ).slice( 1 );
	if ( ! ( ext in totals ) ) {
		continue;
	}
	const size = gzipSync( readFileSync( file ) ).length;
	totals[ ext ] += size;
	console.log(
		`${ relative( root, file ) }\t${ ( size / 1024 ).toFixed( 2 ) } KB gz`
	);
}

let failed = false;
for ( const [ ext, limitKb ] of Object.entries( budgets.initialGzipKb ) ) {
	const kb = totals[ ext ] / 1024;
	const ok = kb <= limitKb;
	failed ||= ! ok;
	console.log(
		`${ ok ? 'PASS' : 'FAIL' } ${ ext }: ${ kb.toFixed( 2 ) } KB / ${ limitKb } KB`
	);
}
process.exit( failed ? 1 : 0 );
