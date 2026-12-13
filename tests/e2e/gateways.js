// @ts-check
/**
 * Gateways under test. `statuses` lists accepted resulting order statuses.
 * The card gateway id comes from WUB_E2E_CARD_GATEWAY; its test card is
 * filled by `fillCard`, which handles Stripe-style iframes. Adapt it for
 * other gateways.
 */

/** @param {import('@playwright/test').Page} page */
async function fillCard( page ) {
	if ( process.env.WUB_E2E_CARD_SELECTOR ) {
		await page
			.locator( process.env.WUB_E2E_CARD_SELECTOR )
			.fill( '4242424242424242' );
		return;
	}
	const frame = page
		.frameLocator( 'iframe[name^="__privateStripeFrame"]' )
		.first();
	await frame.locator( '[name="number"]' ).fill( '4242424242424242' );
	await frame.locator( '[name="expiry"]' ).fill( '1230' );
	await frame.locator( '[name="cvc"]' ).fill( '123' );
}

const GATEWAYS = [
	{
		id: 'cod',
		label: 'COD',
		statuses: [ 'processing', 'on-hold', 'completed' ],
	},
	{ id: 'bacs', label: 'Bank transfer', statuses: [ 'on-hold' ] },
	{
		id: process.env.WUB_E2E_CARD_GATEWAY || '',
		label: 'Test card',
		statuses: [ 'processing', 'completed' ],
		fill: fillCard,
	},
];

module.exports = { GATEWAYS };
