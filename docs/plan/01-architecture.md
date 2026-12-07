# 01 — Architecture

## Technology stack

| Layer | Choice |
| --- | --- |
| Theme architecture | Native WordPress block theme (FSE) |
| Backend | PHP 8.2+ (local), tested on 8.4 in CI |
| Frontend | TypeScript + native JavaScript (ES modules) |
| Interactive blocks | WordPress Interactivity API (`@wordpress/interactivity`) |
| Styling | Native CSS + PostCSS (nesting, minify), CSS custom properties |
| Build | `@wordpress/scripts` (block/module builds) or Vite — decide in Phase 1 spike |
| Design system | `theme.json` tokens + CSS variables |
| Commerce API | WooCommerce Store API |
| Database | MariaDB / MySQL |
| Order storage | WooCommerce HPOS (CRUD APIs only, never direct `wp_posts` order queries) |
| Object cache | Redis (optional, supported) |
| Page cache | Nginx FastCGI / LiteSpeed / plugin caches (compatible) |
| CDN | Cloudflare (compatible) |
| Browser tests | Playwright |
| Performance tests | Lighthouse CI |
| PHP tests | PHPUnit (+ WP test suite) |
| Code quality | PHPStan, PHPCS (WordPress Coding Standards), ESLint, Stylelint |
| CI/CD | GitHub Actions |

**Build decision rule:** prefer `@wordpress/scripts` if Interactivity API module builds (`--experimental-modules`) cover our needs; use Vite only if it gives clearly smaller output or better DX. Record the decision in `docs/adr/`.

## Two packages

Business functionality and stored data must survive a theme switch, so features are split.

### Theme — `wub-shop` (this repo)

- Templates and template parts (header, footer, product, archive, cart, checkout, account)
- Block patterns and style variations (design presets)
- Design system (`theme.json`, tokens, typography, colour palettes)
- Responsive styling, native CSS animations
- Asset manager (conditional loading, preloading, critical CSS)
- Performance layer (head cleanup, resource hints, speculation rules)
- WooCommerce presentation integration (minimal overrides)
- Presentation-only interactive pieces: mobile nav, sticky header, gallery styling, cart drawer UI
- Theme options page (`Appearance → WUB Shop`) for behaviour toggles — see [08-theme-options.md](08-theme-options.md)
- Checkout layout presets, email styling, My Account / empty / error state design — see [09](09-checkout-editor.md), [10](10-pages-and-states.md)

### Plugin — `wub-commerce-engine` (separate repo, `wp-content/plugins/`)

- Module manager (enable/disable, per-module asset & hook registration)
- Wishlist (data), product comparison, recently viewed
- Advanced search (indexing, synonyms, external engine adapters)
- Variation swatches (attribute meta), quick view, sticky add to cart
- Promotions, countdowns, popups, bundles, gift with purchase
- Size guides, product Q&A, back-in-stock notifications, personalisation
- Checkout editor: field editor + custom fields (via Additional Checkout Fields API), multistep module
- Performance diagnostics dashboard
- Analytics/marketing integrations, webhooks

The theme must work fully (browse, add to cart, checkout) **without** the plugin. The plugin must work with other block themes, with graceful styling fallbacks.

## Theme folder structure

```
wub-shop/
├── style.css               # theme header only
├── functions.php           # bootstrap: autoloader + Theme::boot()
├── theme.json              # design tokens, layout, block settings
├── templates/              # *.html block templates (incl. WooCommerce templates)
├── parts/                  # header/footer/etc. template parts
├── patterns/               # *.php block patterns
├── styles/                 # style variations (design presets, dark)
├── blocks/                 # theme-owned custom blocks (block.json + view module)
├── src/                    # TS / CSS sources (built into assets/)
│   ├── js/
│   └── css/
├── assets/                 # build output + static assets
│   ├── css/
│   ├── js/
│   ├── fonts/              # WOFF2, variable fonts, self-hosted
│   └── icons/              # SVG sprite / individual SVGs
├── inc/                    # PHP, PSR-4 namespace WubShop\
│   ├── Core/               # Theme bootstrap, service container, hooks registry, Options
│   ├── Admin/              # Theme options page (React app, loaded only on its screen)
│   ├── Assets/             # Asset manager, manifest, conditional loader
│   ├── Performance/        # head cleanup, preloads, speculation rules, critical CSS
│   ├── Integrations/       # multilingual, currency, SEO plugin, cache plugins
│   └── WooCommerce/        # WC support, template tweaks, Store API hooks
├── languages/              # .pot / translations
├── tests/                  # PHPUnit + Playwright
├── benchmarks/             # Lighthouse CI config, budgets, fixtures
├── docs/                   # plans, ADRs, developer docs
├── composer.json
└── package.json
```

## Conventions

- **Text domain:** `wub-shop`. **PHP namespace:** `WubShop\`. **Prefix** for functions/options/hooks/handles: `wub_` / `wub-`.
- **CSS:** custom properties from `theme.json` (`--wp--preset--*`) plus `--wub-*` for theme-specific tokens. Logical properties (`margin-inline`, etc.) for RTL. Container queries for components.
- **JS:** ES modules, no jQuery, no globals; register via `wp_register_script_module()` where possible. Feature detection for every modern API.
- **PHP:** strict types, typed properties, small single-purpose classes, hooks registered in one place per feature so a disabled feature registers nothing.
- **WooCommerce overrides:** block templates first; PHP template overrides only when unavoidable, each documented with the reason and WC version.
- **Escaping/sanitising:** every output escaped, every input sanitised, nonces + capability checks on all write endpoints.
- **Decisions:** architectural decisions recorded as short ADRs in `docs/adr/NNNN-title.md`.
- **Commits:** Conventional Commits (`feat:`, `fix:`, `perf:`, `docs:`, `chore:`…).
