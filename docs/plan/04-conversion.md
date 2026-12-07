# 04 — Conversion Optimisation

All modules live in the engine plugin, are **individually toggleable**, and load nothing when off.

**Rule:** stock indicators, countdowns and social proof use **genuine data only**. No fake "X people viewing", no resetting timers, no invented scarcity.

| Module | Purpose | Data source |
| --- | --- | --- |
| Countdown timer | Genuine time-limited promotions | Sale schedule dates |
| Stock indicator | Remaining inventory | WC stock quantity |
| Flash sale | Scheduled promotions | Action Scheduler + sale dates |
| Exit-intent popup | Optional retention | Admin-configured offer |
| Announcement ticker | Communicate offers | Admin content |
| Coupon popup | Acquisition | Real WC coupon |
| Frequently bought together | Raise AOV | Order co-occurrence / manual |
| Product bundles | Multiple purchases | Bundle config |
| Smart cross-selling | Complementary products | Cross-sells + order data |
| Gift with purchase | Incentive | Cart rules |
| Free shipping threshold | Raise cart value | WC shipping zone min amount |
| Floating purchase button | Mobile conversions | — |
| Trust badges | Payment/returns policy | Admin content |
| Testimonials | Confidence | Real reviews/content |
| Video reviews | Real product experience | Uploaded media |
| Recently viewed | Recover intent | Local storage / user meta |

Popups: frequency capping, respect dismissals, never block checkout, accessible (`<dialog>`, focus trap, Esc to close), no CLS.
