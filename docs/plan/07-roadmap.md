# 07 — Roadmap

See the [verification report](../roadmap-verification.md) for measurements, test scope and remaining checks.

Each phase ends with: budgets passing in Lighthouse CI, Playwright + axe green, PHPCS/PHPStan/ESLint clean.

## Phase 0 — Project setup

- [x] Initialise git repo
- [x] Write plan documents
- [x] `style.css` header, `functions.php` bootstrap, minimal `theme.json`, `templates/index.html`
- [x] `composer.json` (PSR-4 `WubShop\`, PHPCS WPCS, PHPStan, PHPUnit)
- [x] `package.json` (build, lint, test scripts); ADR 0001: build tool choice
- [x] `.editorconfig`, ESLint, Stylelint, PHPCS configs
- [x] GitHub Actions: lint + test + size budget
- [x] Fixture store: demo products import script

## Phase 1 — Core performance engine

- [x] Asset manager: registration, manifest versioning, conditional enqueue
- [x] Head cleanup (emoji, oEmbed discovery, unneeded core output) — configurable
- [x] Design system in `theme.json`: palette, fluid type, spacing, layout widths, shadows, radii
- [x] Self-hosted variable font(s) + preload
- [x] SVG icon system (sprite + `wub_shop_icon()` helper)
- [x] Critical/base CSS strategy; per-block CSS
- [x] LCP image preload / `fetchpriority`; lazy-load rules
- [x] Speculation Rules with WooCommerce exclusions
- [x] Cross-document View Transitions (progressive)
- [x] Base templates: index, home, page, single, archive, search, 404
- [x] Theme options page foundation: `Options` class, `register_setting` schema, React admin shell, General/Header/Performance groups
- [x] 404 page, store notice styling
- [x] Blog templates: home, single, archive (also category/tag), author, search
- [x] Header/footer parts; mobile drawer; sticky header; announcement bar
- [ ] Lighthouse CI wired for both devices. Full-page payload and mobile performance targets still failing.

## Phase 2 — Commerce essentials

- [x] WooCommerce theme support with native checkout and HPOS order handling
- [x] Templates: single-product, archive-product (also used for taxonomies), product-search-results, cart, checkout, order-confirmation, my-account
- [x] Product cards with container queries, subgrid, a gallery hover image when available, and WooCommerce sale and stock information
- [x] Product Collection and Product Filters styling, mobile filter sheet, grid/list switch and numbered pagination
- [x] Load more for the product catalogue (theme option, progressive enhancement over crawlable page links)
- [x] Native product gallery with thumbnails, zoom, and lightbox
- [x] Additional product gallery layouts (thumbnails below or beside) and YouTube/Vimeo video facade (carousel and grid layouts still open)
- [x] Mini-Cart drawer styling; cart indicator; Store API-driven counts
- [x] Cart/Checkout block styling; sticky order summary
- [x] Mobile bottom navigation
- [x] Search overlay (native WC search)
- [x] Engine plugin scaffold + module manager + swatches + instant search (browser verification still open)
- [x] Theme options: Shop, Product page, Cart & checkout groups
- [x] Checkout layout presets: two-column, one-column, express-first; minimal header and footer
- [x] My Account orders, single order, addresses, account details styling (dashboard recent-order cards, reorder and status timeline still open)
- [x] Login / register / lost-password screens (side by side on desktop; tabs below 783 px via `@wub-shop/account-tabs`, loaded only for guests with registration on; checked in browser at 375 px with injected markup, WooCommerce registration form not exercised; header modal in Phase 4)
- [x] Empty states: cart (page + drawer), search, filters, category, no orders
- [x] Stock/error states: out of stock, variation unavailable, backorder, low stock, add-to-cart failure, checkout errors (styling of WooCommerce data)
- [x] WooCommerce email styling (legacy + block email editor; client render matrix tracked in Phase 5)

## Phase 3 — Premium functionality (engine)

- [x] Wishlist, comparison, recently viewed (engine modules; theme template placement and browser verification still open)
- [x] Quick view, quick add, sticky add to cart, buy now (engine module; theme template placement and browser verification still open)
- [x] Promotions: countdown, announcement ticker, coupon popup (engine module; flash sale listing, theme template placement and browser verification still open)
- [x] Free shipping progress, cart recommendations, undo removal (engine module; theme template placement and browser verification still open)
- [x] Size guide, specifications, accordion, back-in-stock, Q&A, advanced reviews (engine modules + core Details styling; theme placement and browser verification still open)
- [x] Checkout editor: core field controls, custom fields (Additional Checkout Fields API), phone-first preset (engine module; per-field ordering, conditional rules and browser verification still open)
- [x] Multistep checkout module (engine module, opt-in; COD, bank and simulated card passed, dedicated multistep axe check still open)
- [x] Empty wishlist/compare states with shop link; engine email templates + preview/test-send tool, back-in-stock on it (wishlist and abandoned-cart emails still open; they need consent and genuine cart/wishlist data)
- [x] My Account engine tabs: wishlist, recently viewed, stock alerts (engine modules; account-menu icons and browser verification still open)

## Phase 4 — Store customisation

- [x] Mega menu: `wub-shop/mega-menu` block inside Navigation, panel content from "Mega menu" template parts, shipped Shop part (categories, newest in-stock products, catalogue link); no-JS hover/focus fallback (fixture axe passed, Site Editor UI check still open)
- [x] Header/footer variants as editable template parts (header: default, centered, minimal; footer: default, minimal); separate front page header (Site Editor and axe checks still open)
- [x] Conditional visibility block extension: login state, page type (server-side) and per-device hiding (CSS) on every block (Site Editor UI check still open)
- [x] Style variations (Dark, Sand, Forest; WCAG contrast tested in PHPUnit) + dark mode: off, manual toggle block, or follow system (Global Styles UI check still open)
- [x] Ecommerce block pattern library: hero, category grid, featured products, benefits bar, customer reviews, newsletter (placeholder copy only; no invented claims or reviews)
- [x] Starter sites: fashion, electronics, grocery; creates draft pages from patterns, product categories and options, idempotent (no demo products; use `bin/import-fixtures.sh`)
- [x] Language/currency switcher integrations: Polylang, WPML, TranslatePress; WCML, CURCY, Aelia, FOX (browser check against real plugins still open)
- [x] Content page patterns: contact, FAQ, about, legal, shipping & returns, track order
- [x] Theme options: Blog, Integrations, Tools (export/import/reset, system status, starter sites); header and footer layout, dark mode and login modal options (custom code slots and out-of-date template check deliberately left out)
- [x] Header login modal (`<dialog>`, form fetched on open so no stale nonce; account link without JavaScript)

## Phase 4b — Homepage builder ([11-homepage-builder.md](11-homepage-builder.md))

- [x] A. Shared section system: `SectionHeader` markup + `wub-shop/section-header` pattern; block style variations `eyebrow` (Paragraph), `section-soft`, `section-inverted` (Group/Columns/Cover); category grid, featured products and reviews patterns use the shared header (CSS output checked in WordPress; fixture axe passed, Site Editor load checked 13 Dec 2026: front page template opens with no invalid blocks, theme blocks render and block styles register; inspector and drag/drop not exercised)
- [x] B. Slider block: `wub-shop/slider` + `wub-shop/slide` (desktop/mobile `<picture>`, whole-slide link or solid text panel), scroll-snap without JS, `@wub-shop/slider` module (arrows, dots, `inert`, autoplay with pause, reduced motion), first image of first slider `fetchpriority=high`, rest lazy; page template now lets wide/full blocks break out (checked in browser at 529px and 1280px; responsive preloads added and axe passed, Site Editor load checked 13 Dec 2026: front page template opens with no invalid blocks, theme blocks render and block styles register; inspector and drag/drop not exercised)
- [x] C. Commerce blocks: `wub-shop/category-cards` (real `product_cat` counts, grid or scroll row), `wub-shop/product-tabs` (category/tag/`pa_*` tabs; first panel from an in-process Store API request, others fetched from the same Store API URL; links without JS, ARIA tablist with it), Product Collection `carousel` style + savings badge ("Save N%" / "Up to N% off" from real regular/sale prices, rounded down), `wub-shop/review-highlights` (approved reviews, min rating / verified / engine photos filters; average from every approved review, cached and flushed on moderation; hidden when none match); shared `@wub-shop/scroller` row; `wub-hide-if-empty` drops a pattern section whose block rendered nothing; patterns `product-tabs`, `product-carousel`, `review-highlights`, category grid now uses category cards (checked in browser with fixture data at 1024px and 375px, axe WCAG 2.2 AA clean; Site Editor load checked 13 Dec 2026: front page template opens with no invalid blocks, theme blocks render and block styles register; inspector and drag/drop not exercised)
- [x] D. Media and social: video reel, brand logos, social gallery, journal, chat button
- [x] E. Promotions placement patterns (engine countdown, popup)
- [x] F. `front-page.html` template + beauty starter
- [ ] G. Front page Playwright and axe passed at 375 and 1280 px in LTR and RTL. Lighthouse budget still failing.

## Phase 5 — Scale and reliability

- [x] Caching docs + compatibility (Redis, Cloudflare, Nginx FastCGI, LiteSpeed): `docs/caching.md`, plus opt-in trusted-proxy client address for rate limits (not yet run against live Redis, Cloudflare, Nginx or LiteSpeed; use its checklist)
- [x] Performance diagnostics dashboard: engine module, `docs/diagnostics.md` (sampling, assets, REST routes, page-cache check; per-plugin hook timing and image checks not built; screen not yet opened in a running WordPress)
- [x] Generated and benchmarked 10,000 products on a disposable MariaDB store. [Eight query benchmarks](../../benchmarks/catalogue-10000.json)
- [x] Search adapters (Meilisearch/Typesense/OpenSearch); Bengali search: engine `Search/Adapters`, WP-CLI reindex, text normaliser, `docs/search.md` (request shapes checked against stubbed HTTP only; no live engine run; no Bengali stemming or transliteration)
- [x] Security review (nonces, capabilities, escaping, rate limits): `docs/security-review.md`, static read-through, two engine fixes (see engine smoke tests)
- [x] Automated WCAG 2.2 AA audit and RTL checks on six storefront routes at 375 and 1280 px. Manual assistive technology review remains open.
- [x] Two-site multisite smoke test. Fixed options leaking across blog switches and verified from both sites.
- [ ] Email client render tests in Gmail, Outlook and Apple Mail. Five WooCommerce emails generated locally in HTML and plain text.
- [x] Checkout Playwright matrix passed for three presets and opt-in multistep with COD, bank transfer and a simulated card gateway (12 orders).
- [x] 44 screenshot tests covering empty, error, stock and fallback states at two widths. Pixel comparison requires approved baselines.

## Phase 6 — Advanced commerce

- [x] Meilisearch hybrid semantic search and similar-product cart recommendations. HTTP contract tested, live embedding service unverified.
- [x] Store app with manifest, offline shell and opt-in account push notifications. Offline test passed. Browser push delivery still unverified.
- [x] Checkout A/B test with session assignment, order metadata and WooCommerce webhook events. Local events tested, external delivery unverified.
- [x] Shoppable video reel, text personalisation and USDZ AR Quick Look links. Cart and AR markup tested, physical device preview unverified.
