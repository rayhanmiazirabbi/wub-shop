// @ts-check
const { defineConfig } = require( '@playwright/test' );

/**
 * Checkout preset matrix. Runs against a live local site, not a throwaway
 * environment, so tests run serially and restore the settings they change.
 * See tests/e2e/README.md for the required environment variables.
 */
module.exports = defineConfig( {
	testDir: 'tests/e2e',
	testMatch: '*.spec.js',
	fullyParallel: false,
	workers: 1,
	retries: 0,
	timeout: 90_000,
	reporter: [ [ 'list' ], [ 'html', { open: 'never' } ] ],
	use: {
		baseURL: (
			process.env.WUB_E2E_BASE_URL || 'http://localhost/wordpress'
		).replace( /\/?$/, '/' ),
		trace: 'retain-on-failure',
		screenshot: 'only-on-failure',
	},
} );
