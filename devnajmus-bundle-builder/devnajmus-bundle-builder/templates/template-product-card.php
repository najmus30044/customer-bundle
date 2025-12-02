<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
/**
 * Template: Product Card
 * Variables available: $product (WC_Product)
 */
if ( empty( $product ) ) {
    return;
}
$prod_id = $product->get_id();
$regular = $product->get_regular_price();
$price = $product->get_price();
// Get bundle offer data
$enabled = get_post_meta( $prod_id, '_bundle_offer_enabled', true );
$offer_amount = get_post_meta( $prod_id, '_bundle_offer_amount', true );
$offer_type = get_post_meta( $prod_id, '_bundle_offer_type', true );
$show_savings = get_post_meta( $prod_id, '_bundle_offer_show_savings', true );
$badge_text = get_post_meta( $prod_id, '_bundle_offer_badge_text', true );
$badge_color = get_post_meta( $prod_id, '_bundle_offer_badge_color', true );
$ribbon_style = get_post_meta( $prod_id, '_bundle_offer_ribbon_style', true );

$has_offer = $enabled && ( '' !== $offer_amount );

// Price breakdown using calculator (uses sale price as active baseline)
$details = array( 'original_price' => $product->get_regular_price(), 'active_price' => $product->get_price(), 'bundle_price' => '', 'total_savings' => 0 );
if ( class_exists( 'DevNajmus_Bundle_Price_Calculator' ) ) {
    $pd = DevNajmus_Bundle_Price_Calculator::price_details( $prod_id, 1, null );
    if ( is_array( $pd ) ) {
        $details = array_merge( $details, $pd );
    }
}

// Fallback ensure numeric
$details['original_price'] = floatval( $details['original_price'] );
$details['active_price'] = floatval( $details['active_price'] );
$details['bundle_price'] = floatval( $details['bundle_price'] );
$details['total_savings'] = floatval( $details['total_savings'] );
?>
<?php
// Prepare data attributes for client-side JS
$data_attrs = array(
    'data-product-id' => $prod_id,
    'data-product-regular' => $product->get_regular_price(),
    'data-product-sale' => $product->get_sale_price(),
    'data-active-price' => isset( $details['active_price'] ) ? $details['active_price'] : $product->get_price(),
    'data-bundle-offer-type' => $offer_type,
    'data-bundle-offer-amount' => $offer_amount,
);
// Stock info for simple/parent product
$data_attrs['data-in-stock'] = $product->is_in_stock() ? '1' : '0';
$stock_qty = null;
if ( $product->managing_stock() ) {
    $stock_qty = $product->get_stock_quantity();
}
$data_attrs['data-stock-quantity'] = ( $stock_qty === null ) ? '' : $stock_qty;
$data_attrs['data-backorders-allowed'] = ( method_exists( $product, 'get_backorders' ) && $product->get_backorders() !== 'no' ) ? '1' : '0';
if ( $product->is_type( 'variable' ) ) {
    $data_attrs['data-is-variable'] = '1';
}
if ( $product->is_type( 'variable' ) ) {
    $vars = array();
    $children = $product->get_children();
    if ( is_array( $children ) ) {
        foreach ( $children as $var_id ) {
            $v = wc_get_product( $var_id );
            if ( ! $v ) continue;
            $vars[] = array(
                'id' => $v->get_id(),
                'attributes' => $v->get_attributes(),
                'price' => floatval( wc_get_price_to_display( $v, array( 'price' => $v->get_price() ) ) ),
                'regular_price' => floatval( wc_get_price_to_display( $v, array( 'price' => $v->get_regular_price() ) ) ),
                'sale_price' => $v->get_sale_price() ? floatval( wc_get_price_to_display( $v, array( 'price' => $v->get_sale_price() ) ) ) : '',
                'is_in_stock' => $v->is_in_stock(),
                'stock_status' => $v->get_stock_status(),
                'stock_quantity' => $v->get_stock_quantity(),
                'backorders_allowed' => ( method_exists( $v, 'get_backorders' ) && $v->get_backorders() !== 'no' ) ? true : false,
                'image' => wp_get_attachment_image_url( $v->get_image_id(), 'thumbnail' ),
                'bundle_offer_amount' => get_post_meta( $v->get_id(), '_bundle_offer_amount', true ),
                'bundle_offer_type' => get_post_meta( $v->get_id(), '_bundle_offer_type', true ),
            );
        }
    }
    if ( ! empty( $vars ) ) {
        $data_attrs['data-variations'] = wp_json_encode( $vars );
    }
}
?>
<article class="devnbb-card" <?php foreach ( $data_attrs as $k => $v ) { echo esc_attr( $k ) . '="' . esc_attr( $v ) . '" '; } ?>>
    <div class="devnbb-card-inner">
        <a href="<?php echo esc_url( get_permalink( $prod_id ) ); ?>" class="devnbb-image-link">
            <?php echo $product->get_image( 'woocommerce_thumbnail' ); ?>
        </a>
        <div class="devnbb-info">
            <h3 class="devnbb-title"><a href="<?php echo esc_url( get_permalink( $prod_id ) ); ?>"><?php echo esc_html( $product->get_name() ); ?></a></h3>
            <div class="devnbb-pricing">
                <?php if ( $product->is_on_sale() && $regular ) : ?>
                    <span class="devnbb-regular"><del><?php echo wc_price( $product->get_regular_price() ); ?></del></span>
                    <span class="devnbb-sale"><ins><?php echo wc_price( $product->get_sale_price() ); ?></ins></span>
                <?php else: ?>
                    <span class="devnbb-price"><?php echo $product->get_price_html(); ?></span>
                <?php endif; ?>

                <?php if ( $has_offer ) : ?>
                    <span class="devnbb-bundle-price" style="font-weight:700;color:var(--devnbb-accent,#007cba);"><?php echo wc_price( $details['bundle_price'] ); ?></span>
                <?php endif; ?>
            </div>
            <?php if ( $has_offer && $show_savings ) : ?>
                <div class="devnbb-savings">
                    <span class="devnbb-savings-amount"><?php echo wc_price( $details['total_savings'] ); ?></span>
                </div>
            <?php endif; ?>

            <div class="devnbb-actions">
                <button class="button devnbb-add" data-product-id="<?php echo esc_attr( $prod_id ); ?>"><?php esc_html_e( 'Add to Bundle', 'devnajmus-bundle-builder' ); ?></button>
                <?php if ( $product->is_type( 'variable' ) ) : ?>
                    <span class="devnbb-variable-indicator"><?php esc_html_e( 'Variable', 'devnajmus-bundle-builder' ); ?></span>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php if ( $has_offer && $badge_text ) : ?>
        <div class="devnbb-badge" style="background:<?php echo esc_attr( $badge_color ? $badge_color : '#ff0000' ); ?>;">
            <?php echo esc_html( $badge_text ); ?>
        </div>
    <?php endif; ?>
</article>
