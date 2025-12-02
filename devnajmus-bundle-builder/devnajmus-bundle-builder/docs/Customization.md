# Code Snippets & Customization

Quick examples to customize plugin behavior.

1. Change bundle group label programmatically

```php
add_filter( 'devnbb_bundle_group_label', function( $label ) {
    return 'My Special Bundle';
} );
```

2. Adjust price details

```php
add_filter( 'devnbb_price_details', function( $pd, $product_id, $qty, $variation_id ) {
    // $pd contains keys: original_price, active_price, bundle_price, total_savings
    // modify bundle_price
    $pd['bundle_price'] = $pd['bundle_price'] - 1.00; // subtract $1 per product as promo
    return $pd;
}, 10, 4 );
```

3. Prevent coupons on bundle items

```php
add_filter( 'woocommerce_coupon_is_valid_for_product', function( $valid, $product, $coupon ) {
    if ( isset( $product->get_meta( 'devnbb_bundle' ) ) && /*setting control*/ false ) {
        return false; // coupon not valid on bundle products
    }
    return $valid;
}, 10, 3 );
```

4. Add content inside templates without overriding

```php
add_action( 'devnbb_template_before', function( $context ) {
    echo '<div class="my-extra">Extra content</div>';
} );
```

Keep customizations in a child theme or a small plugin to avoid losing changes on updates.
