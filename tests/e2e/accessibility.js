// @ts-check
const { expect } = require( '@playwright/test' );
const { AxeBuilder } = require( '@axe-core/playwright' );

/** @param {import('@playwright/test').Page} page Browser page. */
async function audit( page ) {
	const results = await new AxeBuilder( { page } )
		.withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] )
		.analyze();
	expect(
		results.violations.map( ( v ) => [
			v.id,
			v.nodes.map( ( n ) => n.target ),
		] )
	).toEqual( [] );
}
module.exports = { audit };
