#!/usr/bin/env node
/**
 * Copies the self-hosted Inter variable font subsets from the pinned
 * `@fontsource-variable/inter` devDependency into assets/fonts/inter.
 * Re-run after bumping the package version.
 */
/* eslint-disable no-console */
import { copyFileSync, mkdirSync } from 'node:fs';
import { join } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = fileURLToPath( new URL( '..', import.meta.url ) );
const pkg = join( root, 'node_modules/@fontsource-variable/inter' );
const dest = join( root, 'assets/fonts/inter' );

const files = [
	[ 'files/inter-latin-wght-normal.woff2', 'inter-latin-wght-normal.woff2' ],
	[
		'files/inter-latin-ext-wght-normal.woff2',
		'inter-latin-ext-wght-normal.woff2',
	],
	[ 'files/inter-latin-wght-italic.woff2', 'inter-latin-wght-italic.woff2' ],
	[ 'LICENSE', 'LICENSE.txt' ],
];

mkdirSync( dest, { recursive: true } );
for ( const [ from, to ] of files ) {
	copyFileSync( join( pkg, from ), join( dest, to ) );
	console.log( `copied ${ to }` );
}
