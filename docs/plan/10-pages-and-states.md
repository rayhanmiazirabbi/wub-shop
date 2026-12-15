# 10 — Pages, Emails and States

Every page and state a shopper can reach must be designed — not left as WooCommerce/WordPress defaults.

## 1. WooCommerce transactional emails

The theme adds email-safe type and line spacing to legacy WooCommerce emails. The block email editor uses WooCommerce's site style sync for the theme palette and styles. The mail-client rendering matrix remains a separate roadmap item.

| System | Approach |
| --- | --- |
| Block email editor (newer WC) | Provide default email template styles derived from `theme.json` tokens; patterns for header/footer blocks |
| Legacy PHP emails | `woocommerce_email_styles` filter + WC email settings (logo, colours, footer text); no full template overrides unless required |

Emails covered: new order (admin), processing, completed, on-hold, cancelled, failed, refunded, customer note, customer invoice, new account, password reset; plus engine emails (back-in-stock, wishlist reminder, abandoned cart).

Design rules:
- Brand logo, colours, typography synced from theme design tokens (email-safe fallback fonts).
- Table-based, inline CSS, ≤ 600 px wide; dark-mode friendly colours.
- Clear order summary with product thumbnails, totals, addresses, custom checkout fields.
- Primary CTA (view order / track order).
- RTL and Bengali-capable fonts tested.
- Preview + send-test-email in admin (engine plugin tool).

Testing: render check in Gmail, Outlook, Apple Mail (Litmus/Email on Acid or manual), plain-text version readable.

## 2. My Account

Templates: `page-my-account` via WC My Account block/shortcode, styled + light-touch overrides only where needed.

| Area | Design |
| --- | --- |
| Dashboard | Greeting, recent order card(s), quick links (orders, addresses, wishlist, details), reorder button |
| Navigation | Scrollable horizontal tabs load account sections in place with browser history. Forms, logout and extension actions retain native navigation. |
| Orders list | Cards on mobile, table on desktop; status badges; view / pay / cancel / reorder |
| Single order | Timeline of status, items, totals, addresses, tracking info (if courier integration), invoice download link (if plugin) |
| Addresses | Card layout, edit inline |
| Account details | Grouped form, password strength meter, inline validation |
| Downloads | Clear list with expiry info |
| Engine tabs | Wishlist, recently viewed, back-in-stock subscriptions (when modules enabled) |

### Login / register / lost password
- Login and registration share one tabbed form area at all widths. Without JavaScript both forms stack.
- Lost/reset password pages styled consistently.
- Optional modal/drawer login from header account icon (`<dialog>`), falls back to page link.
- Social login / OTP plugin compatibility (style hooks, no built-in auth).
- Never cached; correct `autocomplete` attributes; visible password toggle.

## 3. Empty states

Each has: icon/illustration (SVG, small), clear message, primary action, optional secondary content. All built as editable block patterns.

| State | Content |
| --- | --- |
| Empty cart (page + drawer) | "Your cart is empty", CTA to shop, popular categories or best sellers |
| No search results | Query echoed, spelling hint, suggested categories, popular searches, best sellers |
| No filter matches | Explain active filters, "Clear all filters" button, remove-single chips |
| Empty wishlist | Explain wishlist, CTA to shop; login prompt for guests if wishlist is account-based |
| Empty compare | CTA to browse, how-to hint |
| No orders (My Account) | CTA to shop |
| Empty category | Message + sibling categories |
| No recently viewed | Hidden entirely (no empty block) |

## 4. Error and stock states

| State | Design |
| --- | --- |
| 404 page | Search box, popular categories, best sellers, link home; template `404.html` |
| Out of stock (product page) | Clear badge, disabled add-to-cart with reason, back-in-stock signup (engine), similar in-stock products |
| Out of stock (card) | "Sold out" badge, muted image; option to hide or move to end of listing (WC setting) |
| Variation unavailable | Swatch crossed-out/disabled state; announce via live region |
| Backorder | Badge + expected-date text |
| Low stock | Genuine quantity message (threshold from WC setting) |
| Add-to-cart failure | Inline notice near button, not just top-of-page |
| Store notices (WC) | Restyled notices: success / info / error with icons and `role="alert"` / `status` |
| Checkout errors | Error summary at top with links to fields; payment failure retry message |
| Network/offline (JS actions) | Toast + retry; actions fail safe to full-page request |
| Maintenance / coming soon | Pattern for WC coming-soon mode |
| Search with JS disabled | Normal form submit to results page |

## 5. Blog

| Template | Notes |
| --- | --- |
| `home.html` / `archive.html` | Grid or list (theme option), featured first post option, pagination |
| `single.html` | Readable width, reading time, TOC option, author box, related posts, shoppable product blocks inside content |
| `category.html` / `tag.html` / `author.html` | Header with description |
| `search.html` | Mixed results: products first, then posts (when on shop context) |

Patterns: blog hero, post grid, newsletter signup, "shop the post".

## 6. Content page patterns

| Pattern | Content |
| --- | --- |
| Contact | Contact details, map embed facade (click to load), opening hours, form placeholder (works with Contact Form 7 / WPForms / Fluent Forms styling) |
| FAQ | Accordion using `<details>`; FAQ schema only if no SEO plugin provides it |
| About | Story, team, values, stats |
| Legal (privacy, terms, refund/returns, shipping) | Readable long-form layout, auto TOC, last-updated date |
| Shipping & returns info | Reusable synced pattern also usable in product accordion |
| Track order | Order number + email form (engine order tracking) |
| Store locator / size guide page | Simple patterns |

## Acceptance criteria

- Every state above has a Playwright screenshot test (desktop + mobile).
- All empty/error states reachable without JS and readable by screen readers.
- Emails render correctly in the listed clients; no broken layout in Outlook.
- Patterns editable in Site Editor without code.
