# Troubleshooting

Common issues and solutions.

1. "Add Bundle to Cart" does nothing
   - Ensure your bundle meets the global `min_items` limit. The Add button is disabled when not valid.
   - Check browser console for JS errors; plugin scripts rely on jQuery.
   - Ensure the AJAX `nonce` matches — try clearing caches and reloading the page.

2. "No items selected" still shows after adding items
   - Verify `assets/js/bundle.js` is loaded and not blocked by your theme.
   - Ensure the product card templates output `data-product-id` and `.devnbb-selected-list` exists in the summary template.

3. Prices differ between front-end and cart
   - The server uses `DevNajmus_Bundle_Price_Calculator::price_details()` to compute bundle prices. Ensure that class is present and not overridden.

4. Stock not updating or oversells
   - Server-side check prevents bundle addition if requested quantity exceeds stock.
   - WooCommerce reduces stock on order completion; ensure orders are completing.

5. Variation modal shows no options
   - Confirm the product template emits `data-variations` JSON for variable products.

If you cannot resolve an issue, enable WP_DEBUG and check `wp-content/debug.log` and open an issue with plugin debug output.
