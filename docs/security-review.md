# Security review (Phase 5)

Scope: a read-through of every REST route, `admin-post` handler and `$_POST`/`$_SERVER` read in the theme (`inc/`, `blocks/`) and the engine plugin (`src/`). Static review only: no dynamic scanning, no fuzzing, no third-party audit. Re-run after adding routes or handlers.

## Results

| Area | Check | Result |
| --- | --- | --- |
| Theme REST (`wub-shop/v1/tools/*`, `starters/*`) | Capability | All six routes use `permission_callback` = `manage_options`. Pass. |
| Theme product video field | Nonce, capability, sanitising | Runs inside WooCommerce's product save (WooCommerce verifies); value goes through `esc_url_raw` and the YouTube/Vimeo parser, saved with `update_meta_data()`. Pass. |
| Engine public REST routes (search, compare, quick view, recently viewed, wishlist read) | Exposure | Return only published, visible products; each rate limited. Pass. |
| Engine public write routes (stock subscribe, questions, review helpful) | Abuse | Rate limited (5 per 10 min, 5 per 10 min, 20 per 10 min), honeypot on the forms, product/review state re-checked server side, replies identical for duplicates. Pass. |
| Wishlist writes | Auth | `is_user_logged_in()` required; core enforces the REST nonce for cookie auth. Pass. |
| Admin screens (module manager, checkout editor, Q&A, email preview) | Capability + nonce | Every handler calls `current_user_can()` and `check_admin_referer()`. Pass. |
| Swatch term save | Capability + nonce | `manage_product_terms` and `wp_verify_nonce`. Pass. |
| Stock-alert removal | Nonce per row, ownership | Nonce includes the row id; the delete is scoped to the signed-in user. Pass. |
| Escaping | Unescaped `echo` | Seven `phpcs:ignore` echoes in the theme, each of pre-escaped or sanitised markup (icon sprite, switcher plugins' output, rendered blocks, LCP tag). Pass. |
| Orders | Direct SQL | No order queries. The only `$wpdb` use is the back-in-stock subscriptions table (own table, `prepare()` used). Pass. |

## Findings fixed

1. **Rate limiter shared one bucket behind a CDN or proxy** (engine, `RateLimiter`). It counted `REMOTE_ADDR`, which behind Cloudflare or a load balancer is the proxy, so a few visitors could exhaust the limit for everyone (a self-inflicted denial of service on search, wishlist and the forms). Fix: opt-in filters `wub_engine_client_ip_header` and `wub_engine_trusted_proxies`; the forwarded header is honoured only when `REMOTE_ADDR` is a listed proxy, and only if it is a valid IP. Default behaviour is unchanged. See `docs/caching.md`.
2. **Question author name had no length cap** (engine, `QuestionRoute`). The question text was capped at 1000 characters; the name was not, so a bot could store very large names in the comments table. Fix: 100-character cap with a 400 reply.

## Known limits, not changed

- The limiter uses transients (read, then write), so under heavy concurrency a few extra requests can slip through a window. Acceptable for abuse control; it is not a hard quota. With a persistent object cache the counters are cheap.
- Guest review votes are keyed on a hash of address and user agent, so people behind one shared address with the same browser count as one voter.
- Rate limits are per endpoint and per address. A distributed bot net is for the CDN's bot protection, not for this code.
- No automated tests exist for the engine plugin's routes yet (the theme has PHPUnit; the engine has none). The two fixes above were checked for syntax only.
