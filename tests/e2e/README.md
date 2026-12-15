# Checkout preset matrix (Playwright)

Layout presets x gateways (COD, bank transfer, test-mode card). Use a disposable local store with mail intercepted, guest checkout, Bangladesh as the default billing country and COD enabled for virtual products. Disable the checkout experiment for preset tests.
Creates a hidden product, enables one gateway at a time, restores theme options and gateway state afterwards, and deletes test orders.

```
WUB_E2E_BASE_URL=http://localhost/wordpress   # default
WUB_E2E_USER=<admin username>
WUB_E2E_APP_PASSWORD=<application password>   # Users > Profile > Application Passwords
WUB_E2E_CARD_GATEWAY=<gateway id>             # optional; card tests skip without it
WUB_E2E_MULTISTEP=1                           # run just multistep with the matching module enabled
WUB_E2E_CHECKOUT_PATH=/checkout/              # optional
npx playwright test checkout-matrix
```

Application passwords over plain HTTP need `WP_ENVIRONMENT_TYPE=local`.
Browsers: `npx playwright install chromium` if none installed.

The card case expects a test provider with Stripe-style fields. For a local simulated gateway with a single test-number field set `WUB_E2E_CARD_SELECTOR` to its selector. The fixture gateway used for the verification report is local test infrastructure and is not distributed in the theme. Run the standard matrix with the multistep module disabled first.

## Storefront fixtures

Run `npm run typecheck:e2e` and `npx playwright test front-page` with a static Beauty homepage containing two configured slides. Set `WUB_E2E_RTL_PATH` to the RTL version of the home route. When a reel is present, player requests are intercepted during the click test.

The card-cart test needs an in-stock simple product in each of the first two homepage product tabs and in a homepage Product Collection. It uses a fresh guest cart and checks both the header Mini-Cart and the mobile cart shortcut.

For the state and accessibility suites, enable `WUB_E2E_STATES=1`. Use English fixture copy and the following paths and variables.

- Publish products at `product/daily-wash/`, `product/test-sold-out/`, `product/test-low/` (one unit), `product/test-backorder/` and `product/test-variable/` (Size L out of stock). Set `WUB_E2E_SIMPLE_ID` and `WUB_E2E_OUT_ID` to the daily wash and sold-out IDs. The checkout fixture needs a default district and a valid shipping method for physical products.
- Create an empty `product-category/test-empty/` and pages `wishlist/` and `compare/` with the respective engine blocks. Enable those modules, Recently viewed and Store app. Provide `WUB_E2E_MAINTENANCE` for a coming-soon fixture, `WUB_E2E_RTL_QUERY` for a query selecting an RTL locale, and `WUB_E2E_SHOPPER` plus `WUB_E2E_SHOPPER_PASSWORD` for a customer with no orders.
- Run `npx playwright test states commerce-a11y`. State assertions save PNG attachments. Set `WUB_E2E_COMPARE=1` to compare against reviewed snapshots. Create those on the same OS and browser using `--update-snapshots`.
- Set `WUB_E2E_ADVANCED=1` for `npx playwright test advanced`. Enable Store app, Configurator and Checkout experiment, select a site icon, and set a personalisation label and a USDZ URL on Daily wash.

Run the checkout and advanced suites separately because they exercise different module settings. Keep credentials out of source control and test artifacts private.
