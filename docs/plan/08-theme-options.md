# 08 — Theme Options Page

The Site Editor handles **visual design** (colours, typography, spacing, templates). It cannot handle **behaviour toggles** like "sticky header on/off" or "load more vs infinite scroll". Those go in a dedicated options page.

## Where settings live (decision)

| Kind of setting | Location | Why |
| --- | --- | --- |
| Colours, fonts, spacing, layout widths | Site Editor → Global Styles (`theme.json`) | Native, live preview, style variations |
| Template/part layout (header rows, product layout) | Site Editor templates/parts/patterns | Visual building |
| Theme behaviour (sticky header, load more, gallery mode, performance switches) | **Appearance → WUB Shop** (theme options page) | Not expressible in Global Styles |
| Business features + stored data (wishlist, compare, swatches, checkout fields, promotions) | Engine plugin settings | Survive theme switch |
| Per-block options | Block inspector controls | Context-specific |

No Customizer usage (classic-theme pattern, heavy, duplicates Site Editor).

With WooCommerce active, the Shop tab controls the starting grid or list layout. **Thumbnail overlay glass** sets the finish for product thumbnail buttons and badges. Choose **Off** for solid surfaces, **Subtle** for light blur, or **Frosted** (the default) for more blur and translucency. The Product page tab toggles native gallery zoom. Cart & checkout controls the header cart drawer, checkout layout and minimal checkout header/footer. Shoppers can change the catalogue view for their current URL.

## Technical design

- Menu: `Appearance → WUB Shop` (`add_theme_page`, capability `edit_theme_options`).
- UI: React app with `@wordpress/components` + `@wordpress/data`, loaded **only** on this admin screen.
- Storage: one option `wub_shop_options` (array), `register_setting()` with full JSON schema + `show_in_rest`, saved via core `/wp/v2/settings`. Schema = validation + sanitisation + defaults in one place.
- Read path: `WubShop\Core\Options::get( 'header.sticky' )` — cached per request, defaults merged from schema.
- Frontend cost: zero extra requests. Options become body classes, CSS custom properties or conditional asset loading at render time.
- Changing an option that affects output purges known page caches (hook for cache plugins: `wub_shop_options_updated`).
- Export / import options as JSON; reset section to defaults.
- When engine plugin active: options page shows a "Modules" tab linking to plugin module manager (no duplicated settings).
- Search box across all settings; each setting has help text and links to docs.
- Accessible (keyboard, labels), translatable, RTL.

## Option groups

### General
- Site layout: full width / boxed; content max width override
- Back-to-top button
- Breadcrumbs on/off (defer to SEO plugin when present)
- Dark mode: off / manual toggle / follow system

### Header
- Sticky: off / always / reveal on scroll-up
- Transparent header on front page (+ per-page override meta)
- Announcement bar: on/off, text, link, dismissible, schedule start/end
- Search style: dropdown / fullscreen overlay
- Mobile: drawer side (left/right), bottom navigation bar on/off + item selection
- Cart icon behaviour: open drawer / go to cart page

### Shop / catalogue
- Products per page, columns (desktop/tablet/mobile)
- Catalogue pagination offers Numbered pages (default), Load more button and Scroll to load. Scroll to load fetches the next page near the end of the grid and keeps the button available for manual loading.
- Default view: grid / list; show view switcher
- Product card: hover image, quick add, rating, short description, badges
- Badges: new (days threshold), sale (percent / amount / text), sold out, featured
- Filter placement: sidebar / top bar / off-canvas; mobile bottom sheet

### Product page
- Gallery layout: grid / carousel / vertical thumbs / horizontal thumbs
- Zoom: off / hover / click; lightbox on/off
- Sticky add to cart: off / desktop / mobile / both
- Tabs vs accordion for description/specs/reviews
- Show: SKU, categories, tags, share buttons, stock status text
- Related products: count, columns

### Cart & checkout (presentation only — fields live in checkout editor)
- Mini-cart drawer: on/off, show free-shipping progress (if engine active)
- Checkout layout preset (see [09-checkout-editor.md](09-checkout-editor.md))
- Distraction-free checkout header/footer
- Trust badges below place-order button

### Blog
- Archive layout: grid / list; columns; excerpt length
- Post meta: author, date, reading time, categories
- Related posts on/off

### Performance
- Speculation rules: off / conservative / moderate
- View transitions on/off
- Remove emoji scripts, oEmbed discovery, jQuery Migrate (where safe)
- Disable WooCommerce cart fragments on non-shop pages
- Preload primary font on/off
- Local Google Fonts only (block remote font requests)

### Integrations
- Language switcher position (WPML / Polylang / TranslatePress detected)
- Currency switcher position (supported plugins detected)
- Header/footer custom code slots (with warning about performance)

### Tools
- Export / import / reset
- System status: theme version, WP/WC/PHP versions, active integrations, template overrides out of date

## Phase 4 additions

- **Header / Footer**: layout variants (template parts `header-centered`, `header-minimal`, `footer-minimal`), a separate front page header, and the header sign-in dialog toggle.
- **General**: dark mode `off` / `manual` (toggle block) / `system`.
- **Blog**: list or grid, excerpt length, and show/hide excerpt, date, author, categories (a hidden detail removes its markup). Reading time is not implemented.
- **Integrations**: language and currency switcher position (header, footer, hidden) for supported plugins.
- **Tools** (REST `wub-shop/v1`, capability `manage_options`): export/import/reset options (imports pass through `Options::sanitize()`), system status, and starter site import.
- Not built: header/footer custom code slots (needs a capability-gated raw code field; revisit with the security review) and the out-of-date template override check.

## Acceptance criteria

- Disabling any behaviour removes its assets and markup from frontend output.
- Options page JS/CSS never loads outside its own screen.
- Every option has default, schema validation and a PHPUnit test for sanitisation.
- Changing options never requires re-saving templates.
