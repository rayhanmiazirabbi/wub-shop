# Performance diagnostics

Engine module "Performance diagnostics", off by default. Admin screen: WooCommerce, then Diagnostics. Needs `manage_woocommerce`.

Status: unit-level checks pass (`tests/smoke/diagnostics.php`) and the code passes phpcs and phpstan. The screen has not been opened in a running WordPress yet.

## What it measures

- Sampling about 1% of storefront and REST requests (percent set with the `wub_engine_diagnostics_rate` filter). Admin, cron, AJAX and WP-CLI requests are skipped. A non-sampled request pays one random draw.
- Per sample: response time (from request start to shutdown), peak memory, database query count, path without query string, and printed assets grouped as theme, engine, WooCommerce, core, other plugins and third party. Local files are weighed and gzipped (level 6) as an estimate; third-party files are counted, not sized.
- For REST requests: the matched route and its time.
- Screen: median, 95th percentile, slowest, peak memory, average queries, an hourly median table for 24 hours, assets per page, slowest pages and routes.
- "Run page-cache check": requests home, cart and checkout twice from the server, without cookies, and reads `cf-cache-status`, `x-cache`, `x-litespeed-cache`, `x-fastcgi-cache`, `x-proxy-cache`, `x-cache-status` or `Age`. Flags a cached cart or checkout.
- "Sample every request for 15 minutes" makes a quiet or staging site produce data quickly.

## Storage and privacy

One non-autoloaded option, at most 500 samples from the last 24 hours. No IP addresses, cookies, user ids or query strings. Switching the module off deletes the samples.

## Not measured

Per-plugin hook timing, oversized images, and cache hit rate over time (a real hit rate needs the cache or CDN's own statistics). The page-cache check is a point-in-time test, not a rate.
