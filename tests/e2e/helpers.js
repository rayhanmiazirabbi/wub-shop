// @ts-check
const { request: pwRequest, expect } = require( '@playwright/test' );

const BASE = (
	process.env.WUB_E2E_BASE_URL || 'http://localhost/wordpress'
).replace( /\/$/, '' );

/**
 * Authenticated REST client (application password, basic auth).
 * Orders, products and gateway settings are read and written only through the
 * WooCommerce REST API, which uses the CRUD layer.
 *
 * @return {Promise<{
 *   get: (path: string) => ReturnType<import('@playwright/test').APIResponse['json']>,
 *   post: (path: string, data: Record<string, unknown>) => ReturnType<import('@playwright/test').APIResponse['json']>,
 *   put: (path: string, data: Record<string, unknown>) => ReturnType<import('@playwright/test').APIResponse['json']>,
 *   del: (path: string) => ReturnType<import('@playwright/test').APIResponse['json']>,
 *   dispose: () => Promise<void>
 * }>} REST operations.
 */
async function api() {
	const user = process.env.WUB_E2E_USER;
	const pass = process.env.WUB_E2E_APP_PASSWORD;
	if ( ! user || ! pass ) {
		throw new Error(
			'Set WUB_E2E_USER and WUB_E2E_APP_PASSWORD (a WordPress application password).'
		);
	}
	const ctx = await pwRequest.newContext( {
		baseURL: BASE + '/wp-json/',
		extraHTTPHeaders: {
			Authorization:
				'Basic ' +
				Buffer.from( `${ user }:${ pass }` ).toString( 'base64' ),
		},
	} );
	/** @param {import('@playwright/test').APIResponse} res */
	const ok = async ( res ) => {
		expect(
			res.ok(),
			`${ res.url() } -> ${ res.status() } ${ await res.text() }`
		).toBeTruthy();
		return res.json();
	};
	return {
		get: async ( path ) => ok( await ctx.get( path ) ),
		post: async ( path, data ) => ok( await ctx.post( path, { data } ) ),
		put: async ( path, data ) => ok( await ctx.put( path, { data } ) ),
		del: async ( path ) => ok( await ctx.delete( path ) ),
		dispose: () => ctx.dispose(),
	};
}

const CUSTOMER = {
	email: 'e2e-shopper@example.test',
	first_name: 'Ada',
	last_name: 'Tester',
	address_1: '1 Test Street',
	city: 'Dhaka',
	postcode: '1207',
	phone: '01700000000',
};

/**
 * Fill whichever Checkout block fields are present. Field set varies with
 * store settings, so absent fields are skipped, not failed.
 * @param {import('@playwright/test').Page} page
 */
async function fillCustomer( page ) {
	const values = {
		'#email': CUSTOMER.email,
		'#shipping-first_name': CUSTOMER.first_name,
		'#shipping-last_name': CUSTOMER.last_name,
		'#shipping-address_1': CUSTOMER.address_1,
		'#shipping-city': CUSTOMER.city,
		'#shipping-postcode': CUSTOMER.postcode,
		'#shipping-phone': CUSTOMER.phone,
		'#billing-first_name': CUSTOMER.first_name,
		'#billing-last_name': CUSTOMER.last_name,
		'#billing-address_1': CUSTOMER.address_1,
		'#billing-city': CUSTOMER.city,
		'#billing-postcode': CUSTOMER.postcode,
		'#billing-phone': CUSTOMER.phone,
	};
	for ( const [ selector, value ] of Object.entries( values ) ) {
		const field = page.locator( selector );
		if ( ( await field.count() ) && ( await field.first().isVisible() ) ) {
			await field.first().fill( value );
		}
	}
}

module.exports = { api, fillCustomer, BASE, CUSTOMER };
