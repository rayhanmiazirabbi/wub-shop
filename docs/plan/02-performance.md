# 02 — Performance Engine

The foundation of the whole project. Every feature is reviewed against this document.

## Engine features

| Feature | Implementation |
| --- | --- |
| Conditional asset loading | Asset manager registers everything, enqueues only when the page context needs it (block present, template type, module enabled) |
| Critical CSS | Small inline base/above-the-fold CSS; rest loaded per block (`should_load_separate_core_block_assets`) |
| Modular JavaScript | One ES module per feature, loaded on demand (Interactivity API / dynamic `import()`) |
| Zero jQuery | Theme code is native JS; do not dequeue jQuery WooCommerce/plugins still need, but never depend on it |
| Server rendering | Meaningful HTML before JS; interactive blocks server-render initial state |
| Native lazy loading | `loading="lazy"` for off-screen images/iframes; never on LCP image |
| Smart image preloading | `fetchpriority="high"` + preload for product main image / hero |
| Responsive images | Correct `srcset`/`sizes`; register only needed image sizes |
| WebP / AVIF | Support WP core modern formats; serve via `<picture>`/core output where available |
| SVG icon system | Inline SVG / sprite; no icon fonts |
| Local fonts | Self-hosted WOFF2 via `theme.json` `fontFace`; `font-display: swap`; preload primary font only |
| Variable fonts | One variable file per family instead of many weights |
| Intelligent prefetching | Speculation Rules API (`prefetch`, conservative/moderate eagerness); exclude cart, checkout, account, add-to-cart URLs |
| Partial navigation | Interactivity API router for product filters/pagination; View Transitions for page changes |
| Cache compatibility | No per-user output on cacheable pages; personal bits (cart count) via Store API after load |
| Minimal DOM | No wrapper divs without purpose; audit DOM size per template |
| Native CSS animations | CSS transitions/keyframes; respect `prefers-reduced-motion` |
| Asset versioning | Content-hash filenames or manifest versions for long-lived `Cache-Control` |

## Performance targets (budgets)

| Metric | Target | Ideal |
| --- | --- | --- |
| Mobile Lighthouse performance | ≥ 95 | — |
| Desktop Lighthouse performance | ≥ 98 | — |
| Theme CSS (initial, compressed) | ≤ 25 KB | — |
| Theme JS (initial, compressed) | ≤ 30 KB | — |
| LCP (p75) | ≤ 2.5 s | 1.5 s |
| INP (p75) | ≤ 200 ms | 100 ms |
| CLS (p75) | ≤ 0.1 | 0.02 |

Google evaluates Core Web Vitals at the 75th percentile of real users. Lab scores are proxies.

**Enforcement:**
- `benchmarks/lighthouserc.json` with assertions per template: home, shop, category, product (simple + variable), cart, checkout.
- Bundle-size check in CI (fail PR if theme CSS/JS initial budget exceeded).
- Benchmarks run on a fixed fixture store (demo products, standard plugins only).

## Advanced browser technologies

All behind feature detection; older browsers still complete purchases.

| Technology | Use |
| --- | --- |
| View Transitions API | Smooth page/state transitions (cross-document via CSS `@view-transition`) |
| Speculation Rules API | Selective navigation prefetch |
| Intersection Observer | Lazy init of below-fold widgets, infinite scroll, recently viewed |
| Resize Observer | Component-level behaviour (galleries, sticky bars) |
| CSS Container Queries | Component-based responsive design (product cards) |
| CSS Subgrid | Aligned product card rows |
| CSS Scroll Snap | Lightweight carousels (no slider library) |
| `<dialog>` | Modals: quick view, search overlay, drawers |
| Popover API | Dropdowns, account menu, mini tooltips |
| Web Share API | Native product sharing with copy-link fallback |
| ES Modules | Modular JS delivery |
| CSS custom properties | Runtime theming, dark mode |
| AbortController | Cancel outdated search/filter requests |

## Caching strategy

| Content | Strategy |
| --- | --- |
| Homepage | Public page cache |
| Product pages | Public cache unless pricing/content personalised |
| Category / shop pages | Public page cache (filter URLs cacheable) |
| Static assets | Long CDN/browser cache (`immutable`, versioned) |
| Product search | Short-TTL cache where safe |
| Product attributes / expensive lookups | Object cache (Redis) with transient fallback |
| Stock availability | Event-based invalidation (stock change hooks) |
| Cart | Private, never shared-cached |
| Checkout | No shared page cache |
| Customer account | No shared page cache |
| Personalised pricing | Customer-specific or uncached |

Rules:
- Theme never prints user-specific data into cacheable HTML (cart count, name, wishlist state hydrate client-side from Store API / plugin REST).
- Avoid WooCommerce legacy `wc-cart-fragments` on pages that don't need it; use Store API cart for the mini cart.
- Document required cache-exclusion rules (cookies `woocommerce_items_in_cart`, `wp_woocommerce_session_*`, cart/checkout/my-account paths) in `docs/caching.md`.
