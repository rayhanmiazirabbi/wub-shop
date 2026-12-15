# WUB Shop — Master Plan

A high-performance WooCommerce block theme that combines the shopping experience of Shopify, the flexibility of WordPress and the speed of a lightweight modern web app.

**Goal:** not just a lightweight theme, but a **modular ecommerce engine where every feature is available and nothing unnecessary is loaded.**

**Approach:** native WordPress (block theme + Site Editor + `theme.json`), WooCommerce blocks and Store API, WordPress Interactivity API, minimal JavaScript, server rendering, smart caching, configurable modules.

## Environment (local dev)

| Item | Value |
| --- | --- |
| Theme path | `wp-content/themes/wub-shop` (this repo) |
| Companion plugin path | `wp-content/plugins/wub-commerce-engine` (separate repo) |
| WordPress | 7.1.x |
| WooCommerce | 10.4.x |
| PHP (local XAMPP) | 8.2 — code must stay 8.2-compatible; CI also tests 8.4 |
| Node | 24.x |

## Plan documents

| File | Covers |
| --- | --- |
| [docs/plan/01-architecture.md](docs/plan/01-architecture.md) | Stack, theme/plugin split, folder structure, conventions |
| [docs/plan/02-performance.md](docs/plan/02-performance.md) | Performance engine, budgets, Core Web Vitals, browser APIs, caching |
| [docs/plan/03-storefront.md](docs/plan/03-storefront.md) | Header, shop/catalogue, product page, cart/checkout, mobile, search |
| [docs/plan/04-conversion.md](docs/plan/04-conversion.md) | Conversion modules (genuine data only) |
| [docs/plan/05-site-builder-seo-a11y.md](docs/plan/05-site-builder-seo-a11y.md) | Site Editor, design system, SEO, accessibility |
| [docs/plan/06-engine-modules.md](docs/plan/06-engine-modules.md) | Module manager, diagnostics, large-store support, next-gen modules |
| [docs/plan/07-roadmap.md](docs/plan/07-roadmap.md) | Phased roadmap with task checklists |
| [docs/plan/08-theme-options.md](docs/plan/08-theme-options.md) | Theme options page, where each kind of setting lives |
| [docs/plan/09-checkout-editor.md](docs/plan/09-checkout-editor.md) | Checkout layout presets and field editor (Checkout block based) |
| [docs/plan/10-pages-and-states.md](docs/plan/10-pages-and-states.md) | Emails, My Account, login, empty/error/stock states, 404, blog, content patterns |
| [docs/plan/11-homepage-builder.md](docs/plan/11-homepage-builder.md) | Storefront sections, Beauty starter and homepage setup |
| [docs/roadmap-verification.md](docs/roadmap-verification.md) | Measured results, limitations and advanced module setup |

## Core principles

1. **Native first.** Use WordPress and WooCommerce primitives (blocks, Interactivity API, Store API, `theme.json`) before building custom replacements.
2. **Nothing loads unless used.** A disabled module runs no PHP hooks, no queries, no scripts, no styles. An enabled module loads only on pages that need it.
3. **Server-rendered HTML first.** Pages are meaningful and purchasable before JavaScript runs. JS is progressive enhancement.
4. **Budgets set up front.** Performance targets are enforced in CI from day one, not tuned at the end.
5. **Theme presents, plugin owns data.** Anything storing business data lives in the companion plugin so switching themes loses nothing.
6. **Genuine data only.** Stock, countdowns and social proof reflect real data — no fabricated urgency.
7. **Accessible by default.** WCAG 2.2 AA is a development target, not an afterthought.

## What we avoid

- Mandatory Elementor/WPBakery or any page builder dependency.
- Bootstrap or any large CSS/JS framework; multiple JS frameworks; jQuery in theme code.
- Heavy animation libraries.
- Loading all feature scripts globally.
- Excessive WooCommerce template overrides.
- AJAX requests on every page (e.g. legacy cart fragments) without need.
- Custom payment processing — always use WooCommerce Cart/Checkout blocks and gateways.
- Direct DB queries inside product display loops.
- Mandatory external APIs or tracking scripts.
- Disabling WooCommerce security checks (nonces, capability checks) for speed.
- Next.js / headless React storefront / custom headless backend.

## Inspiration

| Theme | Strength to adopt |
| --- | --- |
| Astra | Lightweight architecture |
| Blocksy | Modular functionality and customisation |
| GeneratePress | Performance and clean code |
| WoodMart | Extensive ecommerce features |
| Flatsome | Visual storefront building |
| Shoptimizer | Conversion optimisation |
| Kadence | Design flexibility |

**Differentiator:** native WordPress architecture + comprehensive modular commerce engine + minimal initial payload + no mandatory page builder.

> Performance budgets, module sizes and dashboard values in these docs are design targets, not measured results. Real performance depends on hosting, plugins, images and third-party scripts and must be validated against real stores, gateways and large catalogues.
