// @ts-check
const { test, expect } = require( '@playwright/test' );

const { fillCustomer } = require( './helpers' );

const states = {
	'empty-recent': [ 'product/daily-wash/', /Daily wash/i ],
	'coming-soon': [ process.env.WUB_E2E_MAINTENANCE || '', /coming soon/i ],
	offline: [ './', /you are offline/i ],
	'payment-failure': [
		'?add-to-cart=' + process.env.WUB_E2E_SIMPLE_ID,
		/test payment declined/i,
	],
	'empty-cart': [ 'cart/', /cart is (currently )?empty/i ],
	'empty-drawer': [ 'shop/', /cart is (currently )?empty/i ],
	'no-search': [ '?s=wubnomatch987&post_type=product', /no products found/i ],
	'no-filter': [ 'shop/?min_price=999999', /clear all filters/i ],
	'empty-category': [ 'product-category/test-empty/', /no products found/i ],
	'empty-wishlist': [ 'wishlist/', /wishlist is empty/i ],
	'empty-compare': [ 'compare/', /nothing to compare/i ],
	'no-orders': [ 'my-account/', /no order/i ],
	'missing-page': [ 'missing-wub-404/', /page not found/i ],
	'sold-out': [ 'product/test-sold-out/', /out of stock/i ],
	'sold-out-card': [ 'shop/', /out of stock/i ],
	'low-stock': [ 'product/test-low/', /1 (left )?in stock/i ],
	backorder: [ 'product/test-backorder/', /backorder/i ],
	variation: [ 'product/test-variable/', /out of stock|unavailable/i ],
	'add-error': [
		'product/test-sold-out/?add-to-cart=' + process.env.WUB_E2E_OUT_ID,
		/cannot add|not enough|cannot be added/i,
	],
	'checkout-error': [
		'?add-to-cart=' + process.env.WUB_E2E_SIMPLE_ID,
		/enter a valid|please enter|please fix/i,
	],
	'store-notice': [
		'product/daily-wash/?add-to-cart=' + process.env.WUB_E2E_SIMPLE_ID,
		/added to your cart|added to cart/i,
	],
};

test.skip(
	process.env.WUB_E2E_STATES !== '1',
	'Requires the isolated state fixtures'
);
for ( const width of [ 375, 1280 ] ) {
	test.describe( 'Without JavaScript', () => {
		test.use( { javaScriptEnabled: false } );
		test( 'search ' + width, async ( { page }, info ) => {
			await page.setViewportSize( { width, height: 860 } );
			await page.goto( '?s=wubnomatch987&post_type=product' );
			await expect( page.locator( 'main' ) ).toContainText(
				/No products found/i
			);
			await capture( page, info, 'search-no-js-' + width + '.png' );
		} );
	} );
	for ( const [ name, [ path, message ] ] of Object.entries( states ) ) {
		test( name + ' ' + width, async ( { page }, info ) => {
			await page.setViewportSize( { width, height: 860 } );
			test.skip( ! path, 'Requires a coming-soon fixture URL' );
			await page.goto( String( path ) );
			if ( name === 'empty-recent' ) {
				await expect( page.locator( '.wub-rv' ) ).toHaveCount( 1 );
				await expect( page.locator( '.wub-rv' ) ).toBeHidden();
			}
			if ( name === 'offline' ) {
				await expect(
					page.locator( 'link[rel=manifest]' )
				).toBeAttached();
				await page.evaluate( async () => {
					await navigator.serviceWorker.ready;
				} );
				await page.reload();
				await page.context().setOffline( true );
				await page.goto( 'shop/' );
			}
			if ( name === 'payment-failure' ) {
				await page.goto( 'checkout/' );
				await expect( page.locator( '#email' ) ).toBeVisible();
				await fillCustomer( page );
				await page.route( '**/wc/store/v1/checkout**', ( route ) =>
					route.fulfill( {
						status: 400,
						json: {
							code: 'woocommerce_rest_payment_error',
							message: 'Test payment declined',
							data: { status: 400 },
						},
					} )
				);
				await page
					.locator(
						'.wc-block-components-checkout-place-order-button'
					)
					.click();
			}
			if ( name === 'empty-drawer' ) {
				await page
					.locator( '.wc-block-mini-cart__button' )
					.first()
					.click( { timeout: 5000 } );
			}
			if ( name === 'no-orders' ) {
				await page
					.locator( '#username' )
					.fill( process.env.WUB_E2E_SHOPPER || '' );
				await page
					.locator( '#password' )
					.fill( process.env.WUB_E2E_SHOPPER_PASSWORD || '' );
				await page.locator( 'button[name=login]' ).click();
				await page.goto( 'my-account/orders/' );
			}
			if ( name === 'variation' ) {
				await page
					.locator( 'select[name=attribute_size]' )
					.selectOption( 'L', { timeout: 5000 } );
			}
			if ( name === 'checkout-error' ) {
				await page.goto( 'checkout/' );
				await page
					.locator(
						'.wc-block-components-checkout-place-order-button'
					)
					.click( { timeout: 10000 } );
			}
			await expect( page.locator( 'body' ) ).toContainText( message, {
				useInnerText: true,
			} );
			const file = name + '-' + width + '.png';
			await capture( page, info, file );
		} );
	}
}

/**
 * Save a reviewable image, optionally checking a local baseline.
 *
 * @param {import('@playwright/test').Page}     page Browser page.
 * @param {import('@playwright/test').TestInfo} info Current test.
 * @param {string}                              file Image name.
 */
async function capture( page, info, file ) {
	const screenshot = await page.screenshot( {
		fullPage: true,
		animations: 'disabled',
		path: info.outputPath( file ),
	} );
	await info.attach( file, {
		body: screenshot,
		contentType: 'image/png',
	} );
	if ( process.env.WUB_E2E_COMPARE === '1' ) {
		expect( screenshot ).toMatchSnapshot( file );
	}
}
