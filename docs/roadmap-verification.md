# Roadmap 07 verification

Run on 13 December 2026 with WordPress 7.2, WooCommerce 11.3.2, PHP 8.2.12, MariaDB 10.4.32, WP-CLI 3.0.1, Node 24.12 and Playwright Chromium. The stores were disposable local installations. The browser fixture used placeholder media and blocked outbound mail. See the [browser test setup](../tests/e2e/README.md).

## Storefront and checkout

- Beauty created eight draft pages and skipped all eight on reimport. Tested the default front page and a published static page with two slides. The scheduled sale and coupon rendered for valid fixture data and stayed hidden for invalid data.
- Axe checked the home, shop, product, empty cart, signed-out account and populated checkout in both directions at 375 and 1280 px. All 24 loaded page checks passed. RTL used a forced RTL locale. These checks do not establish full WCAG conformance, keyboard coverage, translation quality or screen reader compatibility. A separate scan during WooCommerce checkout hydration reported four labelled generic loading elements without a role. The warnings disappeared when payment controls loaded.
- Playwright created orders through COD, bank transfer and an isolated simulated card gateway with a test token for two-column, one-column, express-first and multistep. The tests checked each order's status and method through the REST API. No payment provider was contacted. The product was virtual, so shipping rates and delivery options need separate checks.
- Captured 22 states at both widths, including checkout validation, simulated payment decline, maintenance, offline navigation and search without JavaScript. Each case asserts the state before capturing it. No approved pixel baselines were available.
- The two-site test caught cross-site option reuse. Clearing the cache on blog switches fixed it. Both directions passed registration and option isolation. Run `wp eval-file tests/integration/multisite.php` on each site of a disposable local network.
- Generated HTML and plain text for new, on-hold, processing, completed and invoice emails. Run `wp eval-file tests/integration/email-preview.php ORDER_ID PRIVATE_OUTPUT_DIRECTORY` with a local fixture order using an `@example.test` customer. Run `npm run lint:email -- PRIVATE_OUTPUT_DIRECTORY` on the output to flag constructs that break in Gmail, Outlook and Apple Mail (CSS variables, flex/grid, positioning, SVG, missing inline styles, Gmail's 102 KB clip, missing alt text). It is a static check only. Check the files with real clients before release. Gmail, Outlook and Apple Mail remain untested.

## Performance

[Catalogue results](../benchmarks/catalogue-10000.json) contain five-run median WP-CLI timings with the object cache cleared before each sample. The isolated 10,000-product store had no persistent object cache. These timings exclude HTTP and full page rendering. Run `bash bin/generate-large-catalogue.sh` and `bash bin/benchmark-catalogue.sh --json` on an empty local WooCommerce store.

The theme size script passed at 11.29 KB CSS and 16.25 KB JS gzipped. It sums assets/build and assets/css. Lighthouse measures the full loaded page, including WordPress and plugins. The manual Lighthouse workflow runs both profiles against supplied fixture paths and retains reports as Actions artifacts. Use a seeded cart for the cart and checkout URLs and verify the final URLs before interpreting results.

| Homepage metric | Mobile | Desktop | Target |
| --- | ---: | ---: | ---: |
| Performance, three runs | 51, 58, 70 | 99, 100, 100 | 95 mobile, 98 desktop |
| Median LCP | 4.55 s | 0.71 s | ≤ 2.5 s |
| Median total blocking time | 304 ms | 0 ms | ≤ 200 ms |
| CLS | 0 | < 0.001 | ≤ 0.1 |
| Stylesheet transfer | 51,611 B | 51,611 B | ≤ 25,600 B |
| Script transfer | 94,426 B | 94,426 B | ≤ 30,720 B |

Lighthouse CI failed on both profiles. Runs used a gzip-enabled PHP development server during local development, with a WooCommerce placeholder for the slider. Only the homepage was measured. Repeat with production-like hosting, representative imagery and an idle runner. Keep the full-page limits in place while reviewing the asset waterfall.

## Advanced commerce

New engine modules are off by default. Deploy the companion plugin changes alongside the theme. No module was switched on in the original store.

- [Semantic search](search.md#semantic-matching) uses a merchant-configured Meilisearch embedder. Stubbed requests passed. Live ranking and latency remain unverified.
- **Checkout layout experiment** assigns a one-column or two-column layout once per WooCommerce session and stores it as `_wub_checkout_layout_v1` on orders. Return false from `wub_engine_experiment_eligible` to exclude a session. Keep checkout out of shared caches. Use WooCommerce Action webhooks for `woocommerce_wub_layout_exposure` and `woocommerce_wub_layout_conversion`. The action argument is the variant. Count exposures per session and first paid transitions per order separately. Local hooks, topic validity and duplicate prevention passed. No remote webhook was sent.
- **Product configurator and AR** adds a personalisation label and HTTPS USDZ URL to the product General panel. Optional text is limited to 80 characters and saved on the order line. The cart display and AR link were checked. Test the model on a device with AR Quick Look. See [video shopping](plan/11-homepage-builder.md#using-the-beauty-starter).
- **Store app** needs HTTPS or a secure loopback context and a 512 px site icon. The worker uses the site home scope and leaves existing workers alone. Navigation is network-first with an inline offline response. No cart, account or order pages are cached. Manifest and offline navigation passed.
- **Account push** additionally requires `composer install --no-dev` in the engine and a `WUB_ENGINE_VAPID` array in wp-config.php containing `subject`, `publicKey` and `privateKey`. Keep private credentials outside version control. Signed-in customers opt in on the account dashboard. One subscription is stored per site and account. The latest subscription replaces the previous device. Order status changes and successfully emailed signed-in stock subscriptions can queue generic account updates through Action Scheduler. Disable notifications on the dashboard to remove the subscription. Live push delivery was not exercised.
