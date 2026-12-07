# 09 — Checkout Editor

Visual control over checkout **fields and layout**, built on the native WooCommerce **Checkout block** — never a custom checkout or payment flow. Keeps compatibility with gateways, express payments and extensions.

## Ownership

| Part | Owner | Reason |
| --- | --- | --- |
| Layout presets, styling, distraction-free header | Theme | Presentation |
| Field editor (add / hide / reorder / require / labels), field data | Engine plugin | Order data must survive theme switch |
| Payment processing, validation core, totals | WooCommerce | Never rebuilt |

## Layout presets (theme)

Select a preset in **Appearance → WUB Shop → Cart & checkout**. The theme applies the preset to the Checkout block on the assigned page. The Express first preset emphasizes the express payment area when an active gateway supplies it. The minimal header and footer have a separate toggle and are editable template parts.

| Preset | Description |
| --- | --- |
| Classic two-column | Fields left, sticky order summary right (default) |
| One column | Mobile-like on all screens, summary collapsible on top |
| Multistep | Contact → Shipping → Payment steps with progress bar (engine module, progressive enhancement over single-page block) |
| Express first | Express payment buttons prominent at top, then compact form |

Common to all:
- Distraction-free header (logo + secure-checkout note + help link) and minimal footer.
- Sticky order summary on desktop, collapsible summary on mobile.
- Trust badges and policy links near place-order button.
- Inline validation and error summary with focus management (WCAG).
- Free shipping progress and coupon field placement options.

## Field editor (engine plugin)

Admin screen: `WooCommerce → Checkout Editor`. Drag-and-drop list per section: **Contact**, **Shipping address**, **Billing address**, **Order / additional**.

### Core field controls
Using WooCommerce block checkout APIs and filters (`woocommerce_get_country_locale`, `woocommerce_default_address_fields`, address field settings) — only what the Checkout block supports:
- Hide optional fields (company, address line 2, phone)
- Required / optional toggle (phone, company, address 2)
- Label and placeholder text overrides
- Field order within supported limits
- Per-country rules (e.g. postcode optional for specific countries)

### Custom fields
Built on WooCommerce **Additional Checkout Fields API** (`woocommerce_register_additional_checkout_field`):
- Types: text, select, checkbox, (radio/textarea/date when supported by API; fallback documented)
- Location: contact / address / order
- Required, validation (regex, length), sanitisation callback
- Conditional display rules (by country, shipping method, cart contents, customer role) — where API allows; otherwise server-side validation only
- Saved to order via CRUD (HPOS-safe), shown in admin order screen, customer emails, My Account order view, thank-you page
- Included in REST/Store API responses and privacy export/erase

### Other checkout controls
- Guest checkout / account creation behaviour (link to WC settings, not duplicated)
- Terms & conditions / privacy checkbox text
- Order notes on/off
- Delivery date/time slot field (optional module)
- Phone-first checkout preset (minimal fields: name, phone, address) for COD-heavy markets

## Compatibility

- Works with any gateway that supports Checkout blocks; express payments (Apple Pay / Google Pay) untouched.
- Detect extensions that are not Checkout-block compatible → admin notice with option to fall back to classic shortcode checkout (theme still styles it).
- Field config exported/imported as JSON with theme options.
- No classic-checkout field editor in v1; fallback only styled.

## Acceptance criteria

- All presets pass checkout flow Playwright tests with: COD, bank transfer, a test-mode card gateway.
- Custom field values appear in order admin, emails, My Account, REST API.
- No added JS on checkout beyond enabled module (budget: ≤ 5 KB for multistep).
- axe: zero violations on each preset; keyboard-only checkout succeeds.
- Disabling the editor module restores stock WooCommerce checkout with no leftover fields or errors.
