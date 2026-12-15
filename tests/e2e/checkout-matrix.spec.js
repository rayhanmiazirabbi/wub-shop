// @ts-check
/**
 * Checkout preset x payment gateway matrix.
 *
 * Layout presets: two-column, one-column, express-first (theme option
 * `checkout.layout`) plus multistep (engine module, opt-in via
 * WUB_E2E_MULTISTEP=1 with the module already enabled).
 * Gateways: COD, bank transfer, and a test-mode card gateway
 * (WUB_E2E_CARD_GATEWAY=<gateway id>, needs a matching filler in gateways.js).
 */
const { test, expect } = require( '@playwright/test' );
const { api, fillCustomer } = require( './helpers' );
const { GATEWAYS } = require( './gateways' );

const LAYOUTS = [ 'two-column', 'one-column', 'express-first' ];
const MULTISTEP = process.env.WUB_E2E_MULTISTEP === '1';
const CHECKOUT_PATH = process.env.WUB_E2E_CHECKOUT_PATH || '/checkout/';

/** @type {Awaited<ReturnType<typeof api>>} */
let rest;
let productId = 0;
/** @type {{checkout: Record<string, unknown>, [key: string]: unknown}} */
let originalOptions;
/** @type {Record<string, boolean>} */
const originalGateways = {};

test.beforeAll( async () => {
	rest = await api();
	originalOptions = ( await rest.get( 'wp/v2/settings' ) ).wub_shop_options;

	const product = await rest.post( 'wc/v3/products', {
		name: 'E2E checkout product',
		type: 'simple',
		virtual: true,
		regular_price: '10.00',
		status: 'publish',
		catalog_visibility: 'hidden',
		sku: 'e2e-checkout-' + Date.now(),
	} );
	productId = product.id;

	for ( const g of GATEWAYS ) {
		if ( ! g.id ) {
			continue;
		}
		const current = await rest
			.get( `wc/v3/payment_gateways/${ g.id }` )
			.catch( () => null );
		if ( current ) {
			originalGateways[ g.id ] = current.enabled;
		}
	}
} );

test.afterAll( async () => {
	if ( productId ) {
		await rest.del( `wc/v3/products/${ productId }?force=true` );
	}
	if ( originalOptions ) {
		await rest.put( 'wp/v2/settings', {
			wub_shop_options: originalOptions,
		} );
	}
	for ( const [ id, enabled ] of Object.entries( originalGateways ) ) {
		await rest.put( `wc/v3/payment_gateways/${ id }`, { enabled } );
	}
	await rest.dispose();
} );

const presets = MULTISTEP
	? [ { layout: 'two-column', multistep: true } ]
	: LAYOUTS.map( ( layout ) => ( { layout, multistep: false } ) );

for ( const preset of presets ) {
	const presetName = preset.multistep ? 'multistep' : preset.layout;

	test.describe( `preset: ${ presetName }`, () => {
		for ( const gateway of GATEWAYS ) {
			test( `${ gateway.label } completes an order`, async ( {
				page,
			} ) => {
				test.skip(
					! gateway.id,
					`${ gateway.label }: set its gateway id env var`
				);

				const available = await rest
					.get( `wc/v3/payment_gateways/${ gateway.id }` )
					.catch( () => null );
				test.skip(
					! available,
					`Gateway "${ gateway.id }" is not installed`
				);

				await rest.put( 'wp/v2/settings', {
					wub_shop_options: {
						...originalOptions,
						checkout: {
							...originalOptions.checkout,
							layout: preset.layout,
						},
					},
				} );
				// Only the gateway under test is enabled, so it is the one selected.
				for ( const g of GATEWAYS ) {
					if ( g.id && originalGateways[ g.id ] !== undefined ) {
						await rest.put( `wc/v3/payment_gateways/${ g.id }`, {
							enabled: g.id === gateway.id,
						} );
					}
				}

				await page.goto( `?add-to-cart=${ productId }` );
				await page.goto( CHECKOUT_PATH.replace( /^\//, '' ) );

				await expect( page.locator( 'body' ) ).toHaveClass(
					new RegExp( `wub-checkout--${ preset.layout }` )
				);
				if ( preset.multistep ) {
					await expect(
						page.locator( '.wub-ms-progress' )
					).toBeVisible();
				} else {
					await expect(
						page.locator( '.wub-ms-progress' )
					).toHaveCount( 0 );
				}

				await expect( page.locator( '#email' ) ).toBeVisible( {
					timeout: 15000,
				} );
				await fillCustomer( page );

				if ( preset.multistep ) {
					const next = page.locator( '.wub-ms-next' );
					await next.click();
					await fillCustomer( page );
					await next.click();
				}

				const method = page.locator(
					'#radio-control-wc-payment-method-options-' + gateway.id
				);
				if ( await method.isVisible() ) {
					await method.check();
				}
				if ( gateway.fill ) {
					await gateway.fill( page );
				}

				await page
					.locator(
						'.wc-block-components-checkout-place-order-button'
					)
					.click();
				await page.waitForURL( /order-received/, { timeout: 60_000 } );

				const orderId = Number(
					new URL( page.url() ).pathname.match(
						/order-received\/(\d+)/
					)?.[ 1 ]
				);
				expect( orderId ).toBeGreaterThan( 0 );

				const order = await rest.get( `wc/v3/orders/${ orderId }` );
				expect( order.payment_method ).toBe( gateway.id );
				expect( gateway.statuses ).toContain( order.status );

				await rest.del( `wc/v3/orders/${ orderId }?force=true` );
			} );
		}
	} );
}
