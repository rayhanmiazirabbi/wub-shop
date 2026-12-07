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
- [ ] LCP image preload / `fetchpriority`; lazy-load rules
- [ ] Speculation Rules with WooCommerce exclusions
- [ ] Cross-document View Transitions (progressive)
- [ ] Base templates: index, home, page, single, archive, search, 404
- [ ] Theme options page foundation: `Options` class, `register_setting` schema, React admin shell, General/Header/Performance groups
- [ ] 404 page, store notice styling
- [ ] Blog templates: home, single, archive, category/tag/author, search
- [ ] Header/footer parts; mobile drawer; sticky header; announcement bar
- [ ] Lighthouse CI budgets wired and passing

## Phase 2 — Commerce essentials

- [ ] WooCommerce support + HPOS compatibility declaration
- [ ] Templates: single-product, archive-product, taxonomy, cart, checkout, order-confirmation, my-account
- [ ] Product card design (container queries, subgrid, hover image, badges)
- [ ] Product Collection + Product Filters styling; mobile filter bottom sheet; grid/list; load more
- [ ] Product gallery layouts, zoom, lightbox, video facade
- [ ] Mini-Cart drawer styling; cart indicator; Store API-driven counts (no cart fragments)
- [ ] Cart/Checkout block styling; sticky order summary
- [ ] Mobile bottom navigation
- [ ] Search overlay (native WC search)
- [ ] Engine plugin scaffold + module manager + swatches + instant search
- [ ] Theme options: Shop, Product page, Cart & checkout groups
- [ ] Checkout layout presets: two-column, one-column, express-first; distraction-free header
- [ ] My Account dashboard, orders, single order, addresses, account details
- [ ] Login / register / lost-password screens
- [ ] Empty states: cart (page + drawer), search, filters, category, no orders
- [ ] Stock/error states: out of stock, variation unavailable, backorder, low stock, add-to-cart failure, checkout errors
- [ ] WooCommerce email styling (legacy + block email editor)

## Phase 3 — Premium functionality (engine)

- [ ] Wishlist, comparison, recently viewed
- [ ] Quick view, quick add, sticky add to cart, buy now
- [ ] Promotions: countdown, flash sale, announcement ticker, popups
- [ ] Free shipping progress, cart recommendations, undo removal
- [ ] Size guide, specifications, accordion, Q&A, advanced reviews, back-in-stock
- [ ] Checkout editor: core field controls, custom fields (Additional Checkout Fields API), phone-first preset
- [ ] Multistep checkout module
- [ ] Empty wishlist/compare states; engine emails (back-in-stock, wishlist, abandoned cart) + email preview/test tool
- [ ] My Account engine tabs (wishlist, recently viewed, stock subscriptions)

## Phase 4 — Store customisation

- [ ] Mega menu
- [ ] Header/footer pattern variants; conditional headers
- [ ] Conditional visibility block extension
- [ ] Style variations (design presets) + dark mode
- [ ] Ecommerce block pattern library
- [ ] Starter sites (demo content import)
- [ ] Language/currency switcher integrations
- [ ] Content page patterns: contact, FAQ, about, legal, shipping & returns, track order
- [ ] Theme options: Blog, Integrations, Tools (export/import/reset, system status)
- [ ] Header login modal (`<dialog>`)

## Phase 5 — Scale and reliability

- [ ] Caching docs + compatibility (Redis, Cloudflare, Nginx FastCGI, LiteSpeed)
- [ ] Performance diagnostics dashboard
- [ ] Large catalogue fixture + benchmarks (10k products)
- [ ] Search adapters (Meilisearch/Typesense/OpenSearch); Bengali search
- [ ] Security review (nonces, capabilities, escaping, rate limits)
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
