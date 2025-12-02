# Hooks & Filters Reference

This file documents the main hooks and filters exposed by the plugin for developers.

- `devnbb_bundle_before_render` (action)
  - Fired before rendering a bundle template. Receives `$args` array.

- `devnbb_bundle_after_render` (action)
  - Fired after rendering a bundle template.

- `devnbb_price_details` (filter)
  - Filter price details returned by `DevNajmus_Bundle_Price_Calculator::price_details( $product_id, $qty, $variation_id )`.
  - Use to modify computed bundle price or provide custom pricing logic.

- `devnbb_before_add_bundle_to_cart` (action)
  - Fired before items are added to the cart via AJAX. Receives `$bundle_payload, $bundle_id, $user`.

- `devnbb_after_add_bundle_to_cart` (action)
  - Fired after successful addition.

- `devnbb_cart_item_data` (filter)
  - Filter cart item data before it is saved. Receives `$cart_item_data, $product_id, $variation_id`.

- `devnbb_apply_bundle_price` (filter)
  - Filter per-item price before `woocommerce_before_calculate_totals` applies it.

Tip: Use these hooks to integrate third-party systems or alter pricing workflows.
