# 03 — Storefront Experience

Column **Owner** = where it is built: **T** theme, **E** engine plugin, **WC** native WooCommerce block/feature (theme styles it).

## Commerce theme foundation

- WooCommerce serves the catalogue, product search, product detail, cart, checkout, account and order confirmation through editable block templates. Product taxonomies share the catalogue template. The Cart, Checkout and My Account templates render the page content assigned in WooCommerce settings, including existing shortcode content.
- Product Collection supplies pagination and product results. Native Product Filters handles price, category, availability and active filters. The Grid and List links update the layout and preserve the current URL's search and filter parameters.
- Add-to-cart controls in Product Collections, homepage category tabs and classic loops use WooCommerce's Store API in place. Variable product buttons open the same Quick View as the eye icon and reuse the matching card preview. Cards without a preview use the Quick View endpoint. The standalone option picker remains available when Quick Buy is disabled. Grouped products show quantities for directly purchasable items. A successful add updates the cart and animates the product image toward the visible cart control when reduced motion is off.
- Product cards reserve one line for the title and show an ellipsis when the name overflows. Quick View opens from a server-rendered preview on each card. Skeletons cover pending images and the fallback REST request for older cards. Variable products show their choices immediately. WooCommerce checks price and availability once all options are selected. Eligible simple products and matched variations support quantity selection. Quick View uses a round eye button that scales with the wishlist and cart actions in grids. The thumbnail buttons and sale and sold-out badges use the glass preset under Appearance → WUB Shop → Shop.
- The header uses WooCommerce's Mini-Cart and a product-only search form. The mobile shortcuts link to the store's configured Shop, My Account and Cart pages. The theme hides commerce controls when WooCommerce is inactive.
- WooCommerce processes all orders, including with HPOS enabled. The theme has no order persistence code. The HPOS compatibility API accepts plugins and belongs in the companion plugin when it is implemented.

## 1. Header

| Feature | Capability | Owner |
| --- | --- | --- |
| Header builder | Configurable rows/components via template parts + patterns | T |
| Sticky header | Always visible or reveal on scroll-up | T |
| Transparent header | Overlay homepage hero | T |
| Mega menu | Categories, products, images, promo banners | T (nav block extension) |
| Instant search | Product suggestions while typing | E |
| Search overlay | Fullscreen or dropdown (`<dialog>`) | T |
| Mobile navigation | Drawer + bottom navigation bar | T |
| Cart indicator | Live quantity + subtotal (Mini-Cart block) | WC/T |
| Account dropdown | Login, registration, orders (Popover API) | T |
| Announcement bar | Promotions, shipping info | T |
| Language switcher | Polylang / WPML / TranslatePress integration | T |
| Currency switcher | Multi-currency plugin integration | T |
| Conditional headers | Different header part per page type | T |

## 2. Shop and catalogue

Foundation: WooCommerce **Product Collection** and **Product Filters** blocks (Interactivity API, no full reload).

| Feature | Capability | Owner |
| --- | --- | --- |
| AJAX filtering | Filter without page reload | WC |
| Faceted navigation | Category, price, brand, rating, size, colour | WC |
| Active filter chips | Remove individual filters | WC/T |
| Shareable filter URLs | Filters preserved in URL | WC |
| Mobile filter drawer | Bottom-sheet filters | T |
| Dynamic sorting | Price, popularity, rating, newest | WC |
| Grid / list views | User-selectable layout | T |
| Load more | Accessible default | T |
| Infinite scroll | Optional | T |
| Product image hover | Secondary gallery image on hover | T |
| Product badges | New, sale, featured, sold out, custom | T (+E for custom) |
| Category navigation | Category cards and scroll-snap carousels | T |
| Variation swatches | Colour, image, text | E |
| Quick view | Product modal | E |
| Quick add to cart | Add from card, with an option picker for variable products | T/WC |
| Recently viewed | Previously browsed | E |
| Wishlist | Save for later | E |
| Product comparison | Compare attributes/prices | E |

## 3. Product page

| Feature | Capability | Owner |
| --- | --- | --- |
| Gallery layouts | Grid, carousel, vertical/horizontal thumbs | T (WC Product Gallery block) |
| Image zoom | High-res detail | T |
| Fullscreen lightbox | Swipe-enabled | T |
| Variation gallery | Multiple images per variation | E |
| Product videos | Facade; load player on click | T |
| 360° viewer | Optional | E |
| Sticky add to cart | Desktop + mobile, above mobile navigation. Both buttons use the Store API for simple and selected variable products. Grouped and custom forms retain native submission. | E |
| Buy now | Straight to checkout | E |
| Size guide | Product/category specific | E |
| Dynamic stock status | Real availability | WC/T |
| Delivery estimation | From shipping config | E |
| Free shipping progress | Remaining threshold | E |
| Bundles / frequently bought together | — | E |
| Quantity discounts | Tiered pricing integration | E |
| Specifications | Structured attribute table | T |
| Accordion | Description, shipping, returns, specs (`<details>`) | T |
| Advanced reviews | Rating breakdown, photo reviews | E |
| Product Q&A | Customer questions | E |
| Back-in-stock alerts | Notify when available | E |
| Personalisation | Custom text/images/options | E |
| Social sharing | Web Share API | T |
| Related products | Recommendations | WC/T |

## 4. Cart and checkout

Use native **Cart** and **Checkout** blocks — never rebuild payment processing. Keeps gateway/extension compatibility.

| Feature | Capability | Owner |
| --- | --- | --- |
| AJAX cart | Add without refresh (Store API) | WC |
| Side cart drawer | Right-aligned quantity and remove controls below item totals. Close cart and Checkout share the footer. | WC/T |
| Instant quantity updates | Recalculate totals | WC |
| Undo removal | Restore removed item | E |
| Free shipping progress | Threshold bar | E |
| Cart recommendations | Cross-sells | WC/E |
| Express checkout | Apple Pay / Google Pay via gateways | WC |
| Single-page checkout | Default | WC/T |
| Multistep checkout | Optional layout | E |
| Guest checkout | No registration required | WC |
| Address autocomplete | WC address autocomplete / provider integration | WC/E |
| Inline validation | Immediate feedback | WC |
| Coupons | Apply/remove instantly | WC |
| Sticky order summary | Totals visible | T |
| Order tracking | Customer status page | E |
| Checkout fields | Via Additional Checkout Fields API | E |
| Abandoned cart recovery | Optional integration | E |
| Thank-you page builder | Custom confirmation template | T |

## 5. Mobile-first

Mobile is a dedicated shopping experience, not a shrunken desktop.

- Bottom navigation bar (home, categories, search, wishlist, cart).
- Bottom-sheet filters and drawers; swipe galleries (scroll snap).
- Sticky purchase button on product pages.
- Safe-area support (`env(safe-area-inset-*)`).
- Touch targets ≥ 44×44 px (WCAG 2.2 target size ≥ 24 px minimum).
- Mobile-specific layouts via container queries.
- Reduced animations on slow devices / `prefers-reduced-motion`.

## 6. Smart search (engine plugin)

- Instant search with thumbnails and prices; debounced, cancellable (`AbortController`).
- Typo tolerance / fuzzy match; SKU, brand, attribute search.
- Search history (local) and popular searches (aggregated).
- Synonyms; category suggestions; result highlighting.
- Bengali and multilingual search (Unicode-aware tokenising).
- Default backend: WooCommerce product search / lookup tables. Optional adapters: Meilisearch, Typesense, OpenSearch for large catalogues.
- Rate-limited endpoint; short-TTL cache.
