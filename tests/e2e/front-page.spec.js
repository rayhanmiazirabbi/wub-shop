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
