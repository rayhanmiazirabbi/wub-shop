# 12 — Auto-Updates from GitHub

Goal: ship the `wub-shop` theme and the `wub-commerce-engine` plugin from GitHub
so client sites see updates in Dashboard → Updates like any wp.org package, with
one-click and (policy-controlled) automatic installs.

No third-party updater plugin on client sites. No GitHub token shipped in any zip.

## Current state

| Item | State |
| --- | --- |
| Theme version | `style.css` `Version: 0.1.0`, `package.json` `0.1.0` |
| Plugin version | `wub-commerce-engine.php` header + `WUB_ENGINE_VERSION` `0.1.0` |
| Git remote | Theme and plugin already public at `github.com/rayhanmiazirabbi/…`; `wub-updater` not created yet |
| CI | `ci.yml`, `lighthouse.yml`; no release workflow |
| Updater code | None; no `Update URI` header |
| Build | `npm run build` → `assets/build`; Composer autoload `WubShop\` → `inc/` |

## Architecture

```
tag v1.2.3 ──► release.yml ──► build + test ──► wub-shop-1.2.3.zip
                                                info.json (manifest)
                                                     │
                                         GitHub Release assets (public)
                                                     │
                       releases/latest/download/info.json (no API, no token)
                                                     │
client site: Updater ── wp_remote_get(info.json, cached 12h) ──► update_themes_github.com
                                                                  update_plugins_github.com
```

## Phases

### A. Repository and versioning
- **Decided: separate repos**, one per package, each with its own releases and
  plain `v*` tags:
  - `wub-shop` (theme)
  - `wub-commerce-engine` (plugin)
  - `wub-updater` (shared Composer library, see C)
- Each repo carries its own `release.yml` and `.distignore`; shared workflow steps
  can live as a reusable workflow in one repo (`workflow_call`) to avoid drift.
- SemVer. Single source of truth per package is the WordPress header; `package.json`
  and `WUB_ENGINE_VERSION` must match it.
- `bin/bump-version` script updates every version string in one go.
- `CHANGELOG.md` per package (Keep a Changelog format); release notes are cut from it.

### B. Release build (`.github/workflows/release.yml`)
Trigger: push of a `v*` tag.

1. Guard: tag version equals header `Version`; fail otherwise.
2. Run the existing CI matrix (PHP 8.2 + 8.4, PHPUnit, PHPStan, PHPCS, JS lint).
3. `npm ci && npm run build`.
4. `composer install --no-dev --optimize-autoloader --classmap-authoritative`.
5. Copy files honoring `.distignore` (exclude `tests`, `src`, `node_modules`,
   `benchmarks`, `playwright-report`, `test-results`, `docs`, `bin`, dotfiles,
   lint/test configs, `PLAN.md`, `CLAUDE.md`).
6. Zip with the slug as root folder: `wub-shop/…` and `wub-commerce-engine/…`.
   Never rely on GitHub's auto zipball (`owner-repo-sha/` root breaks the install path).
7. Generate `info.json` and a SHA-256 of the zip.
8. Create the GitHub Release, attach zip + `info.json` + checksum.
9. Smoke test: install the zip into a throwaway WP (wp-env) and activate it.

`info.json` shape:

```json
{
  "slug": "wub-shop",
  "version": "1.2.3",
  "requires": "6.8",
  "tested": "7.1",
  "requires_php": "8.2",
  "wc_requires": "10.0",
  "wc_tested": "10.4",
  "package": "https://…/wub-shop-1.2.3.zip",
  "sha256": "…",
  "released": "2026-12-14",
  "changelog_html": "<h4>1.2.3</h4><ul>…</ul>"
}
```

### C. Updater client (shared code)
- Small Composer package `wub/updater` in its own `wub-updater` repo, pulled into
  theme and plugin via a Composer `vcs` repository entry and pinned to a tag
  (`^1.0`), so logic and tests live once. Vendored into each release zip by
  `composer install --no-dev`; client sites never run Composer.
- Namespace per consumer via Composer autoload to avoid class clashes when both
  ship different versions (or guard with a version-negotiated loader).
- Headers:
  - Theme `style.css`: `Update URI: https://github.com/rayhanmiazirabbi/wub-shop`
  - Plugin: `Update URI: https://github.com/rayhanmiazirabbi/wub-commerce-engine`
  - This also stops wp.org from ever offering a same-slug package over ours.
- Hooks (core, no library):
  - `update_themes_github.com` / `update_plugins_github.com` → return
    `version`, `package`, `url`, `requires`, `requires_php`, `tested`.
    Other plugins may hook the same `github.com` filter, so each callback acts
    only when the passed `$update_uri` equals its own header and otherwise
    returns `$update` untouched.
  - `themes_api` / `plugins_api` → "View details" modal with changelog.
  - `upgrader_pre_download` → verify SHA-256 of the downloaded zip; abort on mismatch.
- Fetch: `wp_remote_get` with a short timeout (5s), `If-None-Match` ETag,
  result cached in a site transient for 12h; failures cached for 1h and never
  surface as admin errors.
- Skip offer when `requires_php` / `requires` / `wc_requires` is not met
  (WordPress shows the incompatibility notice instead).
- Loaded only in admin and cron contexts (`is_admin() || wp_doing_cron()`),
  matching the theme's "load nothing unnecessary" rule.
- "Check again" action on the theme options page clears the transient.

### D. Manifest hosting
- **Decided: public repos.** No update server, no token anywhere.
- Manifest: `https://github.com/rayhanmiazirabbi/<repo>/releases/latest/download/info.json`
  (stable). Beta channel: `info-beta.json` attached to the newest pre-release,
  fetched by tag (`releases/download/<tag>/info-beta.json`) — `latest` skips
  pre-releases.
- Release download URLs avoid the GitHub REST API rate limit (60 req/h per IP
  unauthenticated), which shared hosts hit quickly. The updater never calls
  `api.github.com`.
- `package` URLs are version-pinned release assets
  (`releases/download/v1.2.3/wub-shop-1.2.3.zip`), never `latest`, so the
  checksum always matches the zip WordPress downloads.
- Public-repo hygiene before first push: secret scan of history (gitleaks or
  GitHub secret scanning), no `.env`, credentials, client data or production
  dumps; `docs/`, `PLAN.md`, `CLAUDE.md` are visible to anyone. GPL license file
  in each repo.
- Branch protection on `main`; only CI creates releases (tag push by
  maintainers); release assets are immutable once published.
- Escape hatch: if licensing or private code is needed later, an update proxy can
  serve the same `info.json` shape. Moving off GitHub then needs one client
  release that changes the `Update URI` host.

### E. Update policy and safety
- `auto_update_theme` / `auto_update_plugin` filters: auto-apply patch and minor
  releases; majors require a manual click. Overridable from theme options
  (`off` / `patch` / `minor`), default `patch`.
- Release channels: `stable` (default) and `beta` (reads `info-beta.json`;
  pre-release tags `v1.3.0-beta.1`). Channel is a theme option.
- Staging first: staging sites on `beta`, production on `stable`.
- Theme and plugin compatibility: `info.json` carries a `requires_engine` /
  `requires_theme` minimum; updater withholds the offer if the partner package is
  too old, and the admin notice names which one to update first.
- Rollback: keep the previous release zip attached; document manual rollback
  (upload older zip, "Replace current with uploaded"). Core auto-rollback covers
  fatal errors on plugin auto-updates.

### F. Data migrations
- Store `wub_shop_db_version` and `wub_engine_db_version` options.
- On `admin_init` (and on WP-CLI), compare to the code version and run pending
  ordered upgrade steps (`inc/Core/Migrations/` → `Migration_1_2_0`, …). Each step
  idempotent; lock with a transient to prevent concurrent runs.
- Options schema changes in `inc/Core/Options.php` always ship with a migration.
- Orders data is touched only through WooCommerce CRUD APIs, never direct
  `wp_posts` queries (HPOS-safe).

### G. Tests
- PHPUnit (8.2 + 8.4): version compare, manifest parsing (valid, missing keys,
  malformed JSON), requirement gating, transient caching, checksum mismatch abort,
  auto-update policy decisions, migration ordering/idempotence.
- CI job: build the zip and assert its root folder and absence of dev files.
- Manual E2E on staging: install `v0.1.1`, publish `v0.1.2`, confirm offer,
  "View details", one-click update, auto-update run.

## Order of work

1. Secret-scan history, add GPL license, create the three public repos, add
   remotes (A, D).
2. `.distignore` + `release.yml`; install the built zip by hand to verify (B).
3. `wub/updater` package with tests (C, G).
4. `Update URI` headers; wire updater into theme and plugin (C).
5. Tag `v0.1.1` on both; verify the update on staging (G).
6. Auto-update policy, channels, compatibility gating (E).
7. Migration runner (F).

## Open decisions

- ~~One repo per package vs monorepo~~ — decided 2026-12-14: separate repos.
- ~~Public vs private repos~~ — decided 2026-12-14: public; no update proxy.
- ~~GitHub owner~~ — decided 2026-12-14: personal account `rayhanmiazirabbi`.
- Licensing / per-site keys: deferred; would need an update proxy (see D).
