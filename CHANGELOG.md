# Changelog

All notable changes to the WUB Shop theme. Format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/); versions follow
[SemVer](https://semver.org/).

Each release tag `vX.Y.Z` needs a `## [X.Y.Z]` section here: its body becomes
the GitHub release notes and the "View details" changelog in WordPress.

## [Unreleased]

## [0.1.2] - 2026-12-19

### Fixed
- Mobile header: the logo or site title is now centred on the bar itself, and the
  menu, search and right-hand icons no longer shift when the icon counts differ.
- The header search magnifier is centred in its button again (it sat off to
  the left).
- Variable product pages: the option selector sits under its label, and Add to
  cart and Buy now lay out like simple products (WooCommerce's grid rules for
  the variable form no longer win).
- The single product short description is no longer cut off at 60 words; it is
  clamped to a few lines with an inline "See more" / "See less" toggle.
- The WhatsApp button icon on product pages was squeezed to a speck; it is now
  26px (28px on the floating button).
- The side cart no longer shows a tinted strip beside the panel on desktop, and
  "Return to shop" in the empty cart closes the drawer instead of navigating.
- With LiteSpeed Cache active, pages showing Product tabs or Product showcase
  (the homepage) were never page-cached. The in-process Store API read that
  renders their first products tripped LiteSpeed's Store API no-cache rule;
  that rule is now skipped for this read only, so browser cart calls stay
  uncached.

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
