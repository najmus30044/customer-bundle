# Getting Started with DevNajmus Bundle Builder

This guide walks you through enabling the plugin and creating your first bundle-building page.

1. Install and Activate
   - Upload `devnajmus-bundle-builder` to `/wp-content/plugins/` and activate.
   - Open **WooCommerce → Bundle Builder** (or **Bundle Builder**) to configure settings.

2. Enable bundle offers on products
   - Edit a product in the admin and find the "Bundle Offer" box (meta added by the plugin).
   - Enable the offer and choose `Offer Type` (percentage or fixed) and `Amount`.
   - For variable products, you can set variation-level bundle_offer meta on each variation.

3. Create a bundle page
   - Create a new page and add the shortcode `[devnajmus_bundle_page]`.
   - Optionally set attributes: `layout="grid" columns="3"`.

4. Build bundles on the front-end
   - On the bundle page, click **Add to Bundle** to add an item to the summary.
   - For variable products, the variation popup will let you choose variations and per-variation quantity.
   - Ensure the bundle meets the configured global limits (`min_items`, `max_items`) to enable **Add Bundle to Cart**.

5. View Cart & Checkout
   - Bundle items are added as individual cart items with bundle meta attached.
   - Bundle prices are applied server-side during cart calculation.

If anything doesn't work, check `docs/Troubleshooting.md`.