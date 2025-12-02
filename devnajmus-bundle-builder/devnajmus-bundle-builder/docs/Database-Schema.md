# Database Schema Notes

The plugin stores bundle data in a combination of post meta and cart/order item meta.

Key storage locations:

- Product meta (postmeta):
  - `_bundle_offer_enabled` — `1` or `0` flag for product
  - `_bundle_offer_type` — `percentage` or `fixed`
  - `_bundle_offer_amount` — numeric amount

- Variation meta (postmeta): same keys at variation post level

- Cart item data (stored in `wp_woocommerce_cart_item_data` serialized inside `wp_options` cart session):
  - `devnbb_bundle` — boolean flag
  - `_bundle_id` — UUID identifying the bundle group in cart
  - `_bundle_discount_type`, `_bundle_discount_amount`, `_bundle_group_label`

- Order items (tables):
  - `wp_woocommerce_order_items` and `wp_woocommerce_order_itemmeta` store bundle-related meta copied from cart during checkout:
    - `_bundle_id`, `_bundle_discount_type`, `_bundle_discount_amount`, `_bundle_group_label`

Notes:
- The plugin relies on WooCommerce's cart and order tables and does not create custom tables.
- Reports query order item meta to find bundle-related items (`_bundle_id` meta key).
