# How to Enable Bundle Offers on Products

You can enable bundle offers at the product or variation level.

## Product-level offer
1. Edit a product in WooCommerce.
2. Find the meta box titled **Bundle Offer** (added by the plugin).
3. Toggle **Enable**.
4. Set **Offer Type**: `percentage` or `fixed`.
5. Set **Offer Amount**: the discount value.
6. Save the product.

## Variation-level offer
1. When editing a variable product, open the **Variations** tab.
2. For each variation, set the variation's `_bundle_offer_amount` and `_bundle_offer_type` meta (the plugin exposes fields in the variation editor).
3. Save changes.

Notes:
- Variation-level settings override product-level settings.
- Bundle prices are calculated based on the variation's active (sale) price when available.
