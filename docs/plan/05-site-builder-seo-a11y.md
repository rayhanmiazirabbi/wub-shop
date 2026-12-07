# 05 — Site Builder, SEO and Accessibility

## Visual builder (native Site Editor — no Elementor/WPBakery)

| Feature | Implementation |
| --- | --- |
| Full Site Editing | Block templates in `templates/` |
| Header / footer builder | Template parts + header/footer pattern variants |
| Product template builder | `single-product.html` + WC product blocks |
| Archive builder | `archive-product.html`, `taxonomy-product_cat.html`, etc. |
| Global design tokens | `theme.json` settings |
| Global typography | Fluid type scale (`clamp()` / `fluid` in `theme.json`) |
| Global colour palette | `theme.json` palette + duotones |
| Container layouts | Group/Row/Stack/Grid blocks (flex + CSS grid) |
| Responsive controls | Container queries + block supports; per-device visibility block extension |
| Conditional visibility | Block extension: show/hide by device, login state, page type (server-side) |
| Reusable components | Synced patterns |
| Design presets | Style variations in `styles/` |
| Starter websites | Importable demo content + patterns (fashion, electronics, grocery…) |
| Dark mode | Style variation + optional `prefers-color-scheme` auto / manual toggle |
| Custom CSS | Core Additional CSS / per-block custom CSS |
| Block patterns | Ecommerce patterns: hero, category grid, featured products, USP bar, testimonials, newsletter |

## SEO

| Feature | Implementation |
| --- | --- |
| Semantic HTML | Landmarks (`header`, `nav`, `main`, `footer`), proper lists/buttons/links |
| Product schema | Defer to WooCommerce / SEO plugin; never duplicate |
| Breadcrumb schema | Use WC/SEO plugin breadcrumbs; output own only if none present |
| Open Graph | Defer to SEO plugin; minimal fallback only when no SEO plugin active |
| Canonical URLs | Compatible with core/SEO plugins; filter URLs with params canonicalised |
| Pagination | Crawlable `<a href>` pagination even with load more / infinite scroll |
| Heading hierarchy | One `h1` per page, logical order in all templates/patterns |

**Schema rule:** detect Yoast, Rank Math, SEOPress, AIOSEO; if present, theme outputs no schema/OG.

## Accessibility (target WCAG 2.2 AA)

- Keyboard navigation for menus, mega menu, drawers, dialogs, swatches, galleries.
- Visible focus styles (`:focus-visible`), focus not obscured by sticky header (`scroll-padding-top`).
- Screen reader labels and live-region announcements (cart updated, filters applied, results count).
- Colour contrast ≥ 4.5:1 text, 3:1 UI; checked for every style variation.
- Target size ≥ 24×24 px (aim 44×44 on mobile).
- `prefers-reduced-motion` respected everywhere.
- Skip link to main content.
- Automated checks: axe in Playwright on every key template.

## Internationalisation

- All strings translatable (`wub-shop` text domain), `.pot` generated in build.
- RTL support via logical CSS properties; test with Arabic.
- Bengali typography tested (font fallback, line-height).
