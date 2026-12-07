# 06 — Engine Plugin: Modules, Diagnostics, Scale

Companion plugin `wub-commerce-engine` (separate repo).

## Plugin structure

```
wub-commerce-engine/
├── wub-commerce-engine.php
├── src/                      # namespace WubEngine\
│   ├── Core/                 # bootstrap, module registry, settings
│   ├── Admin/                # module manager UI, settings pages
│   ├── API/                  # REST routes (nonce + capability + rate limit)
│   ├── Search/               # indexer, query, adapters (Meilisearch/Typesense/OpenSearch)
│   ├── Modules/
│   │   ├── Wishlist/
│   │   ├── Compare/
│   │   ├── Swatches/
│   │   ├── QuickView/
│   │   ├── Promotions/
│   │   └── Analytics/
│   └── Integrations/
├── blocks/                   # block.json + Interactivity API view modules
├── assets/
└── tests/
```

## Module manager

Admin screen listing every module with description, estimated JS weight, and toggle. Presets: **Disable all**, **Enable all**, **Optimised**.

Contract for every module (`ModuleInterface`):

```php
interface ModuleInterface {
    public function id(): string;
    public function is_enabled(): bool;
    public function register(): void;        // hooks only — called only when enabled
    public function should_load_assets(): bool; // per-request context check
    public function activate(): void;        // create tables/options/schedules
    public function deactivate(): void;      // unschedule jobs
}
```

When disabled: no hooks, no queries, no cron/Action Scheduler jobs, no assets, no REST routes.
When enabled: assets load only on relevant pages (e.g. compare JS only where a compare button renders).

Planned modules (illustrative JS estimates, to be measured):

| Module | Est. JS |
| --- | --- |
| Instant search | 6 KB |
| Quick view | 5 KB |
| Wishlist | 4 KB |
| Comparison | 5 KB |
| Variation swatches | 4 KB |
| Cart drawer enhancements | 6 KB |
| Mega menu (theme) | 3 KB |
| Sticky add to cart | 2 KB |
| Recently viewed | 2 KB |
| Promotional popups | 4 KB |
| Countdown | 2 KB |
| 360° viewer | 12 KB |

Settings stored in one autoloaded option (small); large module data in custom tables or non-autoloaded options.

## Performance diagnostics (optional, admin-only, off by default)

Dashboard showing:
- Server response time (sampled, 24 h chart), peak memory, cache hit rate.
- Asset weight breakdown: theme CSS, theme JS, WooCommerce assets, third-party scripts.
- Excessive DB queries per request, slow plugins (hook timing), slow REST/API calls.
- Unused theme assets, oversized images, cache misconfiguration (e.g. cart page cached).

Sampling only (e.g. 1 % of admin-flagged requests); no overhead when disabled.

## Large-store support (thousands of products)

| Feature | Benefit |
| --- | --- |
| HPOS compatibility | Declared via `FeaturesUtil::declare_compatibility` |
| Indexed product search | Fast catalogue search |
| Server pagination | Never load full catalogue |
| Batched queries / primed caches | No N+1 in loops (`update_meta_cache`, `_prime_post_caches`) |
| Object caching | Lower DB load |
| Async background tasks | Heavy jobs outside requests |
| Action Scheduler | Reliable scheduled processing |
| Cache invalidation events | Accurate catalogue |
| Request cancellation | AbortController client-side |
| Rate limiting | Protect expensive endpoints |
| Product lookup tables | Efficient filtering (`wc_product_meta_lookup`, attribute lookup) |
| Multisite | Support multiple storefronts |

Test fixture: 10k products, 50k variations, 100k orders (HPOS).

## Next-generation modules (premium / later)

Separate optional modules — may need external services and cost.

| Feature | Notes |
| --- | --- |
| AI semantic search | Embeddings; meaning-based search |
| Visual product search | Image similarity |
| AI shopping assistant | Answers from catalogue data |
| Personalised recommendations | Behaviour-based |
| PWA | Installable storefront, offline shell |
| Push notifications | Stock/order alerts |
| A/B testing | Layout and purchase-flow experiments |
| Shoppable video | Buy from video |
| Product configurator | Interactive customisation |
| AR preview | 3D/AR models |
| Smart collections | Rule-based dynamic collections |
| Webhooks | ERP / automation integration |
