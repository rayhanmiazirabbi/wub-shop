// @ts-check
const { test, expect } = require( '@playwright/test' );

test.skip(
	process.env.WUB_E2E_ADVANCED !== '1',
	'Needs Store app, Configurator and Checkout experiment'
);

test( 'Installable store has a network-only offline fallback', async ( {
	page,
	context,
} ) => {
	await page.goto( './' );
	const url = await page
		.locator( 'link[rel=manifest]' )
		.getAttribute( 'href' );
	/** @type {{display:string, icons: {sizes:string}[]}} */
	const manifest = await ( await page.request.get( url || '' ) ).json();
	expect( manifest.display ).toBe( 'standalone' );
	expect( manifest.icons.map( ( icon ) => icon.sizes ) ).toEqual( [
		'192x192',
		'512x512',
	] );
	await page.evaluate( async () => {
		await navigator.serviceWorker.ready;
	} );
	await page.reload();
	await context.setOffline( true );
	const response = await page.goto( 'my-account/' );
	expect( response?.status() ).toBe( 503 );
	await expect( page.getByRole( 'heading' ) ).toContainText( 'offline' );
} );

test( 'Customised product and stable checkout layout', async ( { page } ) => {
	await page.goto( 'product/daily-wash/' );
	await expect( page.locator( 'a[rel=ar]' ) ).toHaveAttribute(
		'href',
		/\.usdz$/
	);
	await page.locator( '[name=wub_personalisation]' ).fill( 'Studio sample' );
	await page.locator( '.single_add_to_cart_button' ).first().click();
	await page.goto( 'cart/' );
	await expect( page.locator( 'main' ) ).toContainText( 'Studio sample' );
	await page.goto( 'checkout/' );
	const layout = () =>
		page
			.locator( 'body' )
			.evaluate( ( el ) =>
				Array.from( el.classList ).find( ( c ) =>
					/^wub-checkout--(one|two)-column$/.test( c )
				)
			);
	const first = await layout();
	expect( first ).toBeTruthy();
	await page.reload();
	expect( await layout() ).toBe( first );
} );
