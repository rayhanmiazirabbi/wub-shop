#!/usr/bin/env node
/**
 * Copies the self-hosted variable font subsets and their licenses.
 */
/* eslint-disable no-console */
import { copyFileSync, mkdirSync } from 'node:fs';
import { join } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = fileURLToPath( new URL( '..', import.meta.url ) );
for ( const family of [ 'inter', 'work-sans' ] ) {
	const pkg = join( root, 'node_modules/@fontsource-variable', family );
	const dest = join( root, 'assets/fonts', family );
	const subsets = [ 'latin-wght-normal' ];
	if ( family === 'inter' ) {
		subsets.push( 'latin-ext-wght-normal', 'latin-wght-italic' );
	}

	mkdirSync( dest, { recursive: true } );
	copyFileSync( join( pkg, 'LICENSE' ), join( dest, 'LICENSE.txt' ) );
	for ( const subset of subsets ) {
		const file = `${ family }-${ subset }.woff2`;
		copyFileSync( join( pkg, 'files', file ), join( dest, file ) );
		console.log( `copied ${ file }` );
	}
}
