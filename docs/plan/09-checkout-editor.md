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
| Classic two-column | Single page with fields left and sticky summary right in equal columns from 960px (default) |
| One column | Mobile-like on all screens, summary collapsible on top |
| Express first | Same single-page split with express payment buttons at the top |

The theme skips the engine's step navigation script while retaining its field adjustments. To restore step navigation with the engine module enabled, use `add_filter( 'wub_shop_multistep_checkout', '__return_true' );`.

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

## Implementation status (field editor)

Built in the engine plugin, module `checkout-editor` (`src/Modules/CheckoutEditor/`), screen **WooCommerce → Checkout Editor**:

- Core fields: every field, email included, can be hidden, optional or required (country: hidden or required). Address fields reorder by drag or arrows and take label and placeholder overrides. Applied through the country locale for every country the store sells or ships to, plus the block's `defaultFields`, so the Checkout block and server validation agree.
  - Email hidden or optional: WooCommerce always requires an email, so a reserved `no-email@checkout.invalid` placeholder passes validation and is removed before payment; the order stores no email and sends no customer emails. Signed-in shoppers use their account email. Not with account creation at checkout.
  - Country hidden: the block always renders the country select, so it is hidden with one inline style line on checkout, and the cart, checkout and order are forced to the store base country.
- Country rules: per-country hidden / optional / required for any field that allows it (replaces the old postcode-optional list; old settings migrate automatically).
- Custom fields (up to 20) via the Additional Checkout Fields API: text, dropdown, checkbox, date. Text pattern, min/max length and custom error message (checked again on the server), checkbox error message, date earliest/latest as days from today, show-on-confirmation toggle.
- Conditions: show or require a field only when the country, shipping method, payment method, cart products, needs-shipping, local pickup or minimum total match. They become WooCommerce JSON-schema rules, checked live in the browser and again when the order is placed.
- Order notes on/off, terms text with `[terms]` / `[privacy]` links, terms checkbox on/off (block and classic).
- Presets (phone first, minimal, B2B) applied as drafts, JSON export/import, reset, live preview, unsaved-change guard, compatibility notices (classic checkout page, plugins not declared Checkout-block compatible).
- Not built: radio and textarea types (WooCommerce's API has no such types yet), conditions by customer role (not in the checkout document object), delivery time slots.
