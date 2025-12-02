# DevNajmus Bundle Builder

A lightweight WooCommerce plugin that lets store owners create on-page product bundles (mix-and-match) with per-product/variation offers, a live bundle builder UI, and server-side cart integration.

## Features
- Product-level bundle offers (fixed or percentage per product/variation)
- Front-end bundle builder with drag/add, per-variation quantities and summary
- Server-side price application, cart meta and order persistence
- Admin settings: global min/max, variation multi-select, availability options
- Cart grouping, bundle savings display, and order item meta for easy admin tracking
- Template-based theme overrides and extensible hooks & filters

## Installation
1. Upload the `devnajmus-bundle-builder` folder to `/wp-content/plugins/`.
2. Activate the plugin from the WordPress `Plugins` screen.
3. Configure global settings under **WooCommerce → Bundle Builder** (or **Bundle Builder** menu).

## Quick Start
- Enable bundle offers for products by editing a product and setting bundle offer meta.
- Add the bundle builder page using the shortcode: `[devnajmus_bundle_page]`.
- On the bundle page, add products to the summary and click **Add Bundle to Cart** when your bundle meets the configured limits.

## Shortcodes
- `[devnbb_bundle id="123"]` — render a single bundled product placeholder.
- `[devnajmus_bundle_page layout="grid" columns="3"]` — render the bundle grid page.

See `docs/Shortcodes.md` for more examples.

## Where to find templates
- Templates are in `templates/` inside the plugin. Copy files into your theme under `devnajmus-bundle-builder/` to override.

## Changelog
- 1.0.0 — Initial implementation (features: frontend builder, server-side pricing, variation modal, cart meta)

## Support
Open an issue on the plugin GitHub repository or email support@example.com.

---

For full documentation, see the `docs/` folder included with the plugin.