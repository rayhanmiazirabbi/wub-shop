# Caching guide

Status: written from how the theme and engine behave. Nothing here has been run against a live Redis, Cloudflare, Nginx or LiteSpeed stack yet; verify with the checklist at the end before relying on it.

## What may be cached

| Request | Page cache | Why |
| --- | --- | --- |
| Home, catalogue, category, product, content pages (guests) | Yes | Same HTML for every guest. |
| Cart, Checkout, My Account (and every endpoint under it) | **No** | Per-customer and carry nonces. WooCommerce marks these `DONOTCACHEPAGE`; most plugins honour it, a reverse proxy does not. |
| `?wc-ajax=*`, `/wp-json/wc/store/*` | **No** | Cart state. The mini-cart and cart counts read the Store API. |
| `/wp-json/wub-engine/v1/search` | Yes, 60 s | Public catalogue rows; sends `Cache-Control: public, max-age=60`. |
| Other `/wp-json/wub-engine/v1/*` | **No** | Send `private, no-store`. |
| Logged-in users, or any request with a `wordpress_logged_in_*` cookie | **No** | Bypass. |
| Requests carrying `woocommerce_items_in_cart`, `wp_woocommerce_session_*` or `woocommerce_cart_hash` | **No** | Visitor has a cart. Bypass so mini-cart markup is not shared. |

The theme avoids stale-nonce problems on cached pages: the header login form is fetched when the modal opens, and counts come from the Store API rather than being printed into HTML.

## Object cache (Redis or Memcached)

- Use a persistent object cache drop-in (`wp-content/object-cache.php`). Engine search results use transients; with an object cache they live in Redis and expire on their own (60 s).
- Product writes bump WooCommerce's `product` transient version, which retires cached search results at once. No manual flush is needed.
- Give Redis a per-site key prefix (`WP_REDIS_PREFIX` or the plugin's equivalent), and a distinct database or prefix per environment.
- Set a memory cap with `allkeys-lru` eviction so a full cache evicts rather than fails.
- Rate limiting counts requests in transients, so with an object cache the counters are in Redis too.

## Real client address behind a proxy or CDN

The engine rate limiter counts per `REMOTE_ADDR`. Behind Cloudflare or any reverse proxy that is the proxy's address, so every visitor would share one bucket and a handful of searches would lock everyone out. Tell the engine which header your proxy sets, and which proxy addresses to believe, in a small must-use plugin:

```php
add_filter( 'wub_engine_client_ip_header', fn() => 'HTTP_CF_CONNECTING_IP' );
add_filter( 'wub_engine_trusted_proxies', fn() => array( '203.0.113.10' ) ); // Exact proxy addresses.
```

The header is read only when `REMOTE_ADDR` is in that list, so someone hitting the origin directly cannot choose their own bucket. Cloudflare publishes its ranges at `https://www.cloudflare.com/ips/`; list the addresses you actually see in `REMOTE_ADDR`. With Nginx behind a load balancer you can instead set the real IP at the web server (`set_real_ip_from` plus `real_ip_header`) and leave the filters unset.

## Cloudflare

Cloudflare does not cache HTML by default. If you add "Cache Everything" for HTML:

1. Add a Cache Rule that bypasses the cache when the path matches `/cart`, `/checkout`, `/my-account`, `/wp-admin`, `/wp-login.php`, `/wp-json/`, or the URI query contains `wc-ajax`.
2. Bypass when the request cookie contains `wordpress_logged_in_`, `woocommerce_items_in_cart`, `wp_woocommerce_session_` or `woocommerce_cart_hash`.
3. Exception: you may cache `/wp-json/wub-engine/v1/search` for 60 s; it already sends its own headers.
4. Purge on content change with a purge plugin, or keep the edge TTL short.

Do not enable Rocket Loader or "Auto Minify" for scripts without testing; the theme ships modules and the Interactivity API, and rewriting them can break hydration.

## Nginx FastCGI cache

Skip rules, in the server block that handles PHP:

```nginx
set $skip_cache 0;
if ($request_method = POST) { set $skip_cache 1; }
if ($query_string != "") { set $skip_cache 1; }
if ($request_uri ~* "^/(cart|checkout|my-account|wp-admin|wp-json)/?|/wp-login\.php|/wp-cron\.php") { set $skip_cache 1; }
if ($http_cookie ~* "wordpress_logged_in_|woocommerce_items_in_cart|wp_woocommerce_session_|woocommerce_cart_hash|comment_author") { set $skip_cache 1; }

fastcgi_cache_bypass $skip_cache;
fastcgi_no_cache $skip_cache;
```

Adjust the path prefixes if your cart, checkout and account pages use other slugs (Settings, WooCommerce, Advanced). Skipping every request with a query string also skips `?wc-ajax=`. A purge on product save needs a purge helper (for example the Nginx Helper plugin); without one use a short `fastcgi_cache_valid` (for example 10 minutes), because stock indicators must stay genuine and a long TTL can show a product as in stock after it sold out.

## LiteSpeed

LiteSpeed Cache for WordPress detects WooCommerce and by default excludes cart, checkout and account pages and sets the vary cookie for carts. Check these settings:

- Cache: Do Not Cache URIs include `/cart`, `/checkout`, `/my-account` (the WooCommerce defaults); Do Not Cache Query Strings include `wc-ajax`.
- Cache: Cache Logged-in Users off; Cache REST API off (or exclude `/wp-json/wc/store`).
- ESI is not needed by the theme; leave it off unless you place your own cart widget.
- Page Optimization: do not combine or defer the theme's script modules (`type="module"`), and exclude the Interactivity API from JS minify.

## Plugin page caches (WP Rocket, W3 Total Cache, WP Super Cache)

These honour WooCommerce's `DONOTCACHEPAGE` and skip the cart, checkout and account pages. Confirm that "cache for logged-in users" is off, that mobile cache is on only if you serve different HTML (the theme does not), and that lazy-load and "delay JavaScript" settings leave the first (LCP) image alone: the theme omits `loading="lazy"` on the LCP image on purpose.

## Verification checklist

Run after any cache change, logged out, with an empty cart:

1. Load a product page twice; confirm the second response is a cache hit (`X-Cache`, `cf-cache-status` or `x-litespeed-cache` header).
2. Add to cart. Reload the catalogue; the header count must show the cart, and the response must not be a cache hit.
3. Open `/cart`, `/checkout`, `/my-account`; none may be served from cache (look for a `no-store`/`MISS`/`BYPASS`-style header).
4. In a second private window, confirm the cart count is **not** the first window's count.
5. Log in; the page must show your account state, not the guest copy.
6. Edit a product price or stock; confirm the catalogue and instant search show it within the TTL you chose.
7. Fire 25 instant searches within 10 seconds from one address (the limit is 20 per 10 s); that address gets 429. A second address, on another network, must still get results.
