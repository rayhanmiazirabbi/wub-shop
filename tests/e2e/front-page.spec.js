// @ts-check
const { test, expect } = require( '@playwright/test' );
const { audit } = require( './accessibility' );

for ( const width of [ 375, 1280 ] ) {
	for ( const rtl of [ false, true ] ) {
		test(
			'Homepage ' + width + ( rtl ? ' RTL' : ' LTR' ),
			async ( { page } ) => {
				test.skip(
					rtl && ! process.env.WUB_E2E_RTL_PATH,
					'Provide a localized RTL URL'
				);
				await page.setViewportSize( { width, height: 850 } );
				await page.goto(
					rtl ? process.env.WUB_E2E_RTL_PATH || './' : './'
				);
				await expect( page.locator( 'main' ) ).toBeVisible();
				await expect( page.locator( 'html' ) ).toHaveCSS(
					'direction',
					rtl ? 'rtl' : 'ltr'
				);
				expect(
					await page.evaluate(
						() => document.documentElement.scrollWidth
					)
				).toBeLessThanOrEqual( width );
				const slides = page.locator( '.wub-slide__image' );
				await expect( slides.first() ).toHaveAttribute(
					'fetchpriority',
					'high'
				);
				await expect( slides.first() ).not.toHaveAttribute(
					'loading',
					'lazy'
				);
				await expect(
					page
						.locator(
							'head link[rel="preload"][as="image"][fetchpriority="high"]'
						)
						.first()
				).toBeAttached();
				await expect( slides.nth( 1 ) ).toHaveAttribute(
					'loading',
					'lazy'
				);
				await page.locator( '.wub-slider__dot' ).nth( 1 ).click();
				await expect(
					page.locator( '.wub-slide' ).nth( 1 )
				).toBeInViewport( { ratio: 0.8 } );
				await audit( page );
				const reel = page
					.locator( '.wp-block-wub-shop-video-reel' )
					.first();
				if ( await reel.count() ) {
					await expect( reel.locator( 'iframe' ) ).toHaveCount( 0 );
					await page.route(
						/^https:\/\/(player\.vimeo\.com|www\.youtube-nocookie\.com)\//,
						( route ) => route.fulfill( { body: '' } )
					);
					await reel
						.locator( 'button.wub-video__play' )
						.first()
						.click();
					await expect( reel.locator( 'iframe' ) ).toHaveCount( 1 );
				}
			}
		);
	}
}

test( 'Product cards add in place before and after a tab loads', async ( {
	page,
} ) => {
	await page.setViewportSize( { width: 1280, height: 850 } );
	await page.goto( './' );
	const url = page.url();
	const tabCard = page
		.locator(
			'.wub-product-tabs__panel:visible [data-wub-card-cart="simple"]'
		)
		.first();
	const collectionCard = page
		.locator( '.wc-block-product [data-wub-card-cart="simple"]' )
		.first();
	const miniCartCount = page.locator(
		'.wub-header-cart .wc-block-mini-cart__badge'
	);
	const mobileCartCount = page.locator( '[data-wub-nav-cart-count]' );
	const live = page.locator( '.wub-card-cart-status [role="status"]' );

	// Record the flight when it starts, before its short-lived element is removed.
	await page.evaluate( () => {
		const observer = new window.MutationObserver( ( records ) => {
			for ( const record of records ) {
				for ( const node of record.addedNodes ) {
					if (
						node instanceof window.Element &&
						node.matches( '.wub-card-cart-flight' )
					) {
						const root = document.documentElement;
						root.dataset.testCartFlights = String(
							Number( root.dataset.testCartFlights || 0 ) + 1
						);
					}
				}
			}
		} );
		observer.observe( document.body, { childList: true } );
	} );

	let itemCount = 0;
	for ( const button of [ tabCard, collectionCard ] ) {
		const response = page.waitForResponse(
			( request ) =>
				request.url().includes( '/cart/add-item' ) &&
				request.request().method() === 'POST'
		);
		await button.click();
		const result = await response;
		expect( result.ok() ).toBe( true );
		expect( ( await result.json() ).items_count ).toBe( ++itemCount );
		await expect( live ).toHaveText( 'Added to cart.' );
		await expect( miniCartCount ).toHaveText( String( itemCount ) );
		await expect( page.locator( 'html' ) ).toHaveAttribute(
			'data-test-cart-flights',
			String( itemCount )
		);
		await expect( page ).toHaveURL( url );
	}

	await page.setViewportSize( { width: 375, height: 812 } );
	await page.emulateMedia( { reducedMotion: 'reduce' } );
	const tab = page.locator( '.wub-product-tabs__tab' ).nth( 1 );
	await tab.click();
	const response = page.waitForResponse( ( request ) =>
		request.url().includes( '/cart/add-item' )
	);
	await tabCard.click();
	expect( ( await ( await response ).json() ).items_count ).toBe( 3 );
	await expect( mobileCartCount ).toHaveText( '3' );
	await expect( page.locator( 'html' ) ).toHaveAttribute(
		'data-test-cart-flights',
		'2'
	);
	await expect( page ).toHaveURL( url );
} );
