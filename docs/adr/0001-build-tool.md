# ADR 0001 — Build tool: `@wordpress/scripts`

- Status: accepted
- Date: 2026-12-07

## Context

The theme ships ES modules for the Interactivity API (`@wordpress/interactivity`) plus plain CSS. [01-architecture](../plan/01-architecture.md) asks us to choose between `@wordpress/scripts` and Vite, preferring `@wordpress/scripts` if its module build covers our needs.

## Decision

Use `@wordpress/scripts` with `--experimental-modules`.

- Produces `*.asset.php` files with dependencies and a content hash, which the asset manager uses for `wp_register_script_module()` versioning.
- Externalises `@wordpress/interactivity` to the core script module, so it is never bundled twice.
- Ships the WordPress ESLint, Stylelint and Prettier configs, so lint setup is one dependency.

## Consequences

- Sources live in `src/js` (modules) and `src/css`; output goes to `assets/build/` (gitignored, built in CI and for release zips).
- Revisit Vite only if a measured comparison shows clearly smaller output or the WordPress build blocks a needed feature.
