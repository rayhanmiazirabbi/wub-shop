// @ts-check
const { test, expect } = require( '@playwright/test' );
const { audit } = require( './accessibility' );

test.skip(
	process.env.WUB_E2E_STATES !== '1',
	'Requires the isolated state fixtures'
);
for ( const width of [ 375, 1280 ] ) {
	for ( const rtl of [ false, true ] ) {
		test(
			'Commerce accessibility ' + width + ( rtl ? ' RTL' : ' LTR' ),
			async ( { page } ) => {
				const suffix = rtl ? process.env.WUB_E2E_RTL_QUERY : '';
				test.skip(
					rtl && ! suffix,
					'Requires a query string selecting an RTL locale'
				);
				await page.setViewportSize( { width, height: 840 } );
				for ( const path of [
					'shop/',
					'product/daily-wash/',
					'cart/',
					'my-account/',
					'checkout/',
				] ) {
					await test.step( path, async () => {
						if ( path === 'checkout/' ) {
							await page.goto(
								'?add-to-cart=' + process.env.WUB_E2E_SIMPLE_ID
							);
						}
						await page.goto( path + suffix );
						await expect( page.locator( 'html' ) ).toHaveCSS(
							'direction',
							rtl ? 'rtl' : 'ltr'
						);
						await expect( page.locator( 'main' ) ).toBeVisible();
						if ( path === 'checkout/' ) {
							await expect(
								page.locator(
									'.wc-block-components-skeleton--checkout-payment'
								)
							).toHaveCount( 0, { timeout: 15000 } );
							await expect(
								page.locator(
									'.wc-block-components-checkout-place-order-button'
								)
							).toBeEnabled();
						}
						expect(
							await page.evaluate(
								() => document.documentElement.scrollWidth
							)
						).toBeLessThanOrEqual( width );
						await audit( page );
					} );
				}
			}
		);
	}
}
