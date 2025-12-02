# Frequently Asked Questions

Q: Can I set different offers per variation?
A: Yes — variation-level `_bundle_offer_amount` and `_bundle_offer_type` override product-level settings.

Q: How are bundle prices calculated?
A: The plugin uses the active price (sale price when available) as baseline and applies the configured offer to compute bundle price. See `includes/class-devnajmus-bundle-price-calculator.php`.

Q: Can I exclude bundle items from coupons?
A: There's a setting to control coupon behavior; advanced control can be achieved via the `woocommerce_coupon_is_valid_for_product` filter.

Q: How do I override templates?
A: Copy the template file from the plugin's `templates/` directory into your theme under `devnajmus-bundle-builder/` and edit it. See `docs/Template-Override.md`.
