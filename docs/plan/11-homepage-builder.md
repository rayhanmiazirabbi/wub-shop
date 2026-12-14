# 11 — Homepage Builder

Goal: let a store owner build a long-scroll, section-based storefront homepage
(reference structure: auroveil.com — slider, concern cards, skin-type tabs,
product carousels, countdown, video reels, reviews, brands, gallery, journal,
trust bar) using only the native Site Editor. No page builder plugin.

Take only the section *structure* from the reference. No copied text, images or
branding.

## Section map

| # | Section | Existing | Work |
| --- | --- | --- | --- |
| 1 | Header: search, quick-link chips, scrolling menu | header parts, mega menu | Quick-link chips pattern, horizontal-scroll nav style |
| 2 | Banner slider | `hero` pattern (single) | New block `wub-shop/slider` |
| 3 | Category cards with product counts | `category-grid` pattern | New block `wub-shop/category-cards` (real `product_cat` counts) |
| 4 | Tabs by attribute/term (e.g. skin type) | — | New block `wub-shop/product-tabs` |
| 5 | Product carousels with savings badge | `featured-products`, Product Collection | Carousel block style; savings badge from real regular/sale price |
| 6 | Single promo banner | cover/hero | Pattern variant |
| 7 | Offer countdown | engine Promotions countdown | Placement; end date from real coupon/sale expiry, honest "ended" state |
| 8 | Customer video reel | `video-facade.mjs` | New block `wub-shop/video-reel` |
| 9 | Reviews with average rating | `testimonials` (placeholder) | New block `wub-shop/review-highlights` (approved WC reviews, real average/count) |
| 10 | Brand logos | — | Dynamic from WC `product_brand`; static fallback pattern |
| 11 | Social gallery | — | Pattern with core Gallery (no API) |
| 12 | Journal / blog posts | Query Loop | Pattern |
| 13 | Trust bar | `usp-bar` | Done |
| 14 | Sale popup | engine coupon popup | Placement |
| 15 | Newsletter, mobile bottom nav | `newsletter`, `mobile-shop-nav` | Done |
| 16 | Floating chat button | — | Block `wub-shop/chat-button` + option |

AI photo / natural-language search is Phase 6, out of scope.

## Phases

### A. Shared section system
- `WubShop\Layout\SectionHeader` builds eyebrow + `h2` + subtitle + "View all" link markup; `wub-shop/section-header` pattern.
- Block style variations (partials in `styles/sections/`, `styles/blocks/`): `section-soft`, `section-dark` for Group/Columns/Cover; `eyebrow` for Paragraph.
- Existing library patterns use the shared header.

### B. Slider block
- `blocks/slider/`: Cover/Image slides, CSS `scroll-snap` base (works without JS).
- Plain script module `src/js/slider.mjs` (same pattern as the other theme modules, not the Interactivity API): dots, arrows, optional autoplay, pause on hover/focus, `prefers-reduced-motion`.
- First image of the first prioritised slider gets `fetchpriority="high"` and no `loading`; later slides `loading="lazy"`; `<picture>` desktop/mobile sources. The first prioritised slide registers responsive preload resources for desktop and mobile during block rendering.
- A11y: `aria-roledescription="carousel"`, labelled slide groups, controls ≥ 24×24 px.

### C. Commerce blocks (server-rendered, WC APIs only)
- `category-cards`: chosen categories, image, name, real count; grid or scroll.
- `product-tabs`: tabs per term; first panel server-rendered, others via Store API on activation; ARIA tablist.
- Product carousel style on Product Collection; savings badge only when `is_on_sale()`.
- `review-highlights`: approved reviews (min rating, optional photo); summary computed; block hidden when no reviews.

### D. Media and social
- `video-reel`: 9:16 cards, poster + facade, video loads on click, optional product link.
- Brand logos grid/marquee (marquee off under reduced motion).
- Social gallery and Journal patterns.
- `chat-button`: WhatsApp link from theme option, no third-party script.
  The single product template uses `productInquiry` to prefill the product name, optional SKU and permalink beside Compare. Customers send the message in WhatsApp.

### E. Promotions placement
- Patterns wrapping engine countdown and popup, with fallback when engine inactive.

### F. Template and starter
- `templates/front-page.html` from the new patterns.
- `starters/beauty.json` in the section order above, placeholder copy only.

### G. Verification
- Playwright + axe on front page (desktop, mobile); Lighthouse budget with slider LCP.
- PHPUnit for count/rating/savings helpers.

## Rules
- Counts, ratings, countdowns from genuine data only; no fake viewers, resetting timers or invented scarcity.
- WooCommerce CRUD / Store API only.
- PHP 8.2 compatible.
- Lazy-load everything off-screen; never the LCP slide.

## Using the Beauty starter

Import Beauty under Theme Options → Tools. Enable the engine Promotions module before import to include the countdown and coupon blocks. If enabled later, insert those patterns manually. Choose a published product with an active scheduled sale and a usable coupon in the respective block controls. Unconfigured promotions stay hidden.

Edit the draft home page before publishing. Add a page heading, choose both banner images and optional mobile crops, populate the gallery, and replace placeholder copy and links. Quick links use populated top-level categories at insertion time. The Video Reel accepts up to twelve video links (YouTube, Vimeo, TikTok, Instagram, Facebook, Dailymotion, Loom, Streamable or direct .mp4/.webm files) with optional local posters and product IDs. Visible simple products that are purchasable and in stock also get an add-to-cart action. Use a local poster to avoid a thumbnail request to YouTube.

Brand Logos uses WooCommerce brand thumbnails. Brand logos (manual) and Social gallery use native Gallery blocks. Set the international WhatsApp number in Theme Options → Integrations to enable the chat link.

Select the published homepage under Settings → Reading. The Front Page template renders that page's content. With latest posts selected, the default storefront uses dynamic sections and the journal. It omits starter marketing copy.
