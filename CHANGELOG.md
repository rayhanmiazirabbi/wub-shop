# Changelog

All notable changes to the WUB Shop theme. Format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/); versions follow
[SemVer](https://semver.org/).

Each release tag `vX.Y.Z` needs a `## [X.Y.Z]` section here: its body becomes
the GitHub release notes and the "View details" changelog in WordPress.

## [Unreleased]

## [0.1.1] - 2026-12-15

### Fixed
- Add to cart on a variable product page failed with "Missing variation data"
  when the product uses a custom (non-taxonomy) attribute. The Store API
  request now sends the attribute label it expects instead of the field slug.

## [0.1.0] - 2026-12-15

### Added
- Release pipeline: `bin/build-dist.mjs` packages the theme zip, update
  manifest and checksum; `release.yml` tests, smoke-installs and publishes it
  on version tags.
- Updates from GitHub releases in Dashboard → Updates via `wub/updater`
  (`Update URI` header, SHA-256 verified downloads). Release zips now ship
  `vendor/` from `composer install --no-dev`.
- Block theme foundation: `theme.json` design tokens, base templates, header
  and footer parts, sticky header and mobile drawer.
- Performance engine: inline base CSS, per-block stylesheets on demand, LCP
  image preload, Speculation Rules, View Transitions, self-hosted Inter font.
- Theme options with a React admin shell.
- WooCommerce storefront, product showcase blocks and checkout enhancements.
