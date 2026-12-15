#!/usr/bin/env node
/**
 * Static email-client compatibility check for generated WooCommerce emails.
 *
 * Usage: node bin/lint-email.mjs <dir-or-html-file> [...]
 * Input: files written by tests/integration/email-preview.php.
 *
 * This flags constructs known to break in Gmail, Outlook (Word engine) and
 * Apple Mail. It does NOT replace rendering in the real clients.
 */
/* eslint-disable no-console */
import { readFileSync, readdirSync, statSync } from 'node:fs';
import { join, extname } from 'node:path';

const GMAIL_CLIP_BYTES = 102 * 1024;

const rules = [
	{
		id: 'css-var',
		level: 'error',
		re: /var\(\s*--/i,
		msg: 'CSS custom properties are not supported (Gmail, Outlook).',
	},
	{
		id: 'flex-grid',
		level: 'error',
		re: /display\s*:\s*(inline-)?(flex|grid)/i,
		msg: 'flex/grid unsupported in Outlook; use tables.',
	},
	{
		id: 'position',
		level: 'error',
		re: /position\s*:\s*(absolute|fixed|sticky)/i,
		msg: 'Positioning is stripped or ignored by several clients.',
	},
	{
		id: 'script',
		level: 'error',
		re: /<script\b/i,
		msg: 'Scripts are always stripped.',
	},
	{
		id: 'external-css',
		level: 'error',
		re: /<link[^>]+rel=["']?stylesheet/i,
		msg: 'External stylesheets are stripped by Gmail.',
	},
	{
		id: 'bg-image',
		level: 'warn',
		re: /background(-image)?\s*:[^;"']*url\(/i,
		msg: 'CSS background images need a VML fallback for Outlook.',
	},
	{
		id: 'calc',
		level: 'warn',
		re: /calc\(|clamp\(|min\(|max\(/i,
		msg: 'CSS math functions are unsupported in Outlook.',
	},
	{
		id: 'rem-vh',
		level: 'warn',
		re: /:\s*[\d.]+(rem|vh|vw)\b/i,
		msg: 'rem/vh/vw units are unreliable; use px.',
	},
	{
		id: 'webfont',
		level: 'warn',
		re: /@font-face|@import/i,
		msg: 'Web fonts and @import need a system font fallback.',
	},
	{
		id: 'svg',
		level: 'warn',
		re: /<svg\b|\.svg["')]/i,
		msg: 'SVG is unsupported in Gmail and Outlook; use PNG.',
	},
	{
		id: 'form',
		level: 'warn',
		re: /<(form|input|button)\b/i,
		msg: 'Form controls are stripped by most clients.',
	},
];

function files( target ) {
	const st = statSync( target );
	if ( st.isFile() ) {
		return [ target ];
	}
	return readdirSync( target )
		.filter( ( f ) => [ '.html', '.htm' ].includes( extname( f ) ) )
		.map( ( f ) => join( target, f ) );
}

function check( file ) {
	const html = readFileSync( file, 'utf8' );
	const out = [];
	const bytes = Buffer.byteLength( html );
	if ( bytes > GMAIL_CLIP_BYTES ) {
		out.push( [
			'error',
			`Size ${ bytes } B exceeds Gmail clip limit (${ GMAIL_CLIP_BYTES } B).`,
		] );
	}
	if ( ! /<meta[^>]+viewport/i.test( html ) ) {
		out.push( [
			'warn',
			'No viewport meta; mobile Apple Mail and Gmail app may not scale.',
		] );
	}
	if ( ! /<html[^>]*\blang=/i.test( html ) ) {
		out.push( [ 'warn', 'No lang attribute on <html>.' ] );
	}
	for ( const img of html.matchAll( /<img\b[^>]*>/gi ) ) {
		if ( ! /\balt=/i.test( img[ 0 ] ) ) {
			out.push( [
				'warn',
				`Image without alt: ${ img[ 0 ].slice( 0, 80 ) }`,
			] );
		}
		if ( /\bsrc=["']?(data:|\/\/)/i.test( img[ 0 ] ) ) {
			out.push( [
				'error',
				'Image uses data: URI or protocol-relative URL; Gmail/Outlook block these.',
			] );
		}
	}
	for ( const a of html.matchAll(
		/<a\b[^>]*href=["']?(http:\/\/|javascript:)/gi
	) ) {
		out.push( [
			'warn',
			`Insecure or script link: ${ a[ 0 ].slice( 0, 80 ) }`,
		] );
	}
	if ( ! /style=["']/i.test( html ) ) {
		out.push( [
			'error',
			'No inline styles found; Gmail may drop <style> blocks. Was style_inline() applied?',
		] );
	}
	for ( const r of rules ) {
		if ( r.re.test( html ) ) {
			out.push( [ r.level, `${ r.id }: ${ r.msg }` ] );
		}
	}
	return out;
}

const targets = process.argv.slice( 2 );
if ( ! targets.length ) {
	console.error( 'Usage: node bin/lint-email.mjs <dir-or-html-file> [...]' );
	process.exit( 2 );
}

let errors = 0;
let warns = 0;
for ( const t of targets ) {
	for ( const f of files( t ) ) {
		const issues = check( f );
		console.log( `${ f }: ${ issues.length ? '' : 'ok' }` );
		for ( const [ level, msg ] of issues ) {
			console.log( `  ${ level.toUpperCase() } ${ msg }` );
			if ( level === 'error' ) {
				errors++;
			} else {
				warns++;
			}
		}
	}
}
console.log(
	`\n${ errors } error(s), ${ warns } warning(s). Real-client rendering still required.`
);
process.exit( errors ? 1 : 0 );
