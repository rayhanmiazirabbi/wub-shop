# 07 — Roadmap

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
- [ ] Lighthouse CI budgets wired and passing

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
- [x] Login / register / lost-password screens (side by side on desktop; tabbed mobile variant and header login modal still open)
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
- [x] Multistep checkout module (engine module, opt-in; Playwright COD/bank/card flows and axe still open)
- [x] Empty wishlist/compare states with shop link; engine email templates + preview/test-send tool, back-in-stock on it (wishlist and abandoned-cart emails still open; they need consent and genuine cart/wishlist data)
- [x] My Account engine tabs: wishlist, recently viewed, stock alerts (engine modules; account-menu icons and browser verification still open)

## Phase 4 — Store customisation

- [x] Mega menu: `wub-shop/mega-menu` block inside Navigation, panel content from "Mega menu" template parts, shipped Shop part (categories, newest in-stock products, catalogue link); no-JS hover/focus fallback (Site Editor UI check and axe pass still open)
- [x] Header/footer variants as editable template parts (header: default, centered, minimal; footer: default, minimal); separate front page header (Site Editor and axe checks still open)
- [x] Conditional visibility block extension: login state, page type (server-side) and per-device hiding (CSS) on every block (Site Editor UI check still open)
- [x] Style variations (Dark, Sand, Forest; WCAG contrast tested in PHPUnit) + dark mode: off, manual toggle block, or follow system (Global Styles UI check still open)
- [x] Ecommerce block pattern library: hero, category grid, featured products, benefits bar, customer reviews, newsletter (placeholder copy only; no invented claims or reviews)
- [x] Starter sites: fashion, electronics, grocery; creates draft pages from patterns, product categories and options, idempotent (no demo products; use `bin/import-fixtures.sh`)
- [x] Language/currency switcher integrations: Polylang, WPML, TranslatePress; WCML, CURCY, Aelia, FOX (browser check against real plugins still open)
- [x] Content page patterns: contact, FAQ, about, legal, shipping & returns, track order
- [x] Theme options: Blog, Integrations, Tools (export/import/reset, system status, starter sites); header and footer layout, dark mode and login modal options (custom code slots and out-of-date template check deliberately left out)
- [x] Header login modal (`<dialog>`, form fetched on open so no stale nonce; account link without JavaScript)

## Phase 5 — Scale and reliability

- [x] Caching docs + compatibility (Redis, Cloudflare, Nginx FastCGI, LiteSpeed): `docs/caching.md`, plus opt-in trusted-proxy client address for rate limits (not yet run against live Redis, Cloudflare, Nginx or LiteSpeed; use its checklist)
- [x] Performance diagnostics dashboard: engine module, `docs/diagnostics.md` (sampling, assets, REST routes, page-cache check; per-plugin hook timing and image checks not built; screen not yet opened in a running WordPress)
- [ ] Large catalogue fixture + benchmarks (10k products): `bin/generate-large-catalogue.sh` and `bin/benchmark-catalogue.sh` written, `bash -n` checked only; not run (no WP-CLI here), so no numbers yet
- [x] Search adapters (Meilisearch/Typesense/OpenSearch); Bengali search: engine `Search/Adapters`, WP-CLI reindex, text normaliser, `docs/search.md` (request shapes checked against stubbed HTTP only; no live engine run; no Bengali stemming or transliteration)
- [x] Security review (nonces, capabilities, escaping, rate limits): `docs/security-review.md`, static read-through, two engine fixes (engine has no tests yet)
- [ ] Accessibility audit (WCAG 2.2 AA), RTL test pass
- [ ] Multisite test pass
- [ ] Email client render tests (Gmail, Outlook, Apple Mail)
- [ ] Checkout presets Playwright matrix (COD, bank transfer, test card gateway)
- [ ] Screenshot tests for every empty/error state (desktop + mobile)

## Phase 6 — Advanced commerce

- [ ] AI semantic search, recommendations
- [ ] PWA, push notifications
- [ ] A/B testing, webhooks
- [ ] Shoppable video, configurator, AR preview
