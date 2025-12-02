<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Price calculator for DevNajmus Bundle Builder
 */
class DevNajmus_Bundle_Price_Calculator {
    /**
     * Calculate bundle price for a product (or variation)
     *
     * @param int $product_id Parent product id
     * @param int $quantity Quantity
     * @param int|null $variation_id Variation ID if applicable
     * @return array [ 'regular_price' => float, 'bundle_price' => float, 'savings' => float ]
     */
    public static function calculate_bundle_price( $product_id, $quantity = 1, $variation_id = null ) {
        if ( $variation_id ) {
            return self::calculate_variation_price( $variation_id, $product_id, $quantity );
        }

        $product = wc_get_product( $product_id );
        if ( ! $product ) {
            return array( 'regular_price' => 0, 'bundle_price' => 0, 'savings' => 0 );
        }

        // Use the product's sale price if available as the baseline (user requested sales price totals)
        $base_price = $product->get_sale_price() ? $product->get_sale_price() : $product->get_regular_price();
        // Use WooCommerce display price (respecting tax settings)
        $regular = floatval( wc_get_price_to_display( $product, array( 'price' => $base_price ) ) );
        $regular = round( $regular * $quantity, wc_get_price_decimals() );

        $offer_amount = get_post_meta( $product_id, '_bundle_offer_amount', true );
        $offer_type = get_post_meta( $product_id, '_bundle_offer_type', true );

        $bundle_price_single = $regular / max( 1, $quantity );

        if ( $offer_amount === '' || $offer_amount === null ) {
            $bundle_price = $regular;
        } else {
            if ( 'percentage' === $offer_type ) {
                $pct = floatval( $offer_amount );
                $bundle_price_single = $bundle_price_single * ( 1 - ( $pct / 100 ) );
            } else {
                $bundle_price_single = max( 0, $bundle_price_single - floatval( $offer_amount ) );
            }
            $bundle_price = round( $bundle_price_single * $quantity, wc_get_price_decimals() );
        }

        $savings = round( $regular - $bundle_price, wc_get_price_decimals() );
        if ( $savings < 0 ) {
            $savings = 0;
            $bundle_price = $regular;
        }

        return array( 'regular_price' => $regular, 'bundle_price' => $bundle_price, 'savings' => $savings );
    }

    /**
     * Calculate bundle price for a variation, applying parent product discount if present
     *
     * @param int $variation_id
     * @param int $parent_product_id
     * @param int $quantity
     * @return array
     */
    public static function calculate_variation_price( $variation_id, $parent_product_id, $quantity = 1 ) {
        $variation = wc_get_product( $variation_id );
        if ( ! $variation ) {
            return array( 'regular_price' => 0, 'bundle_price' => 0, 'savings' => 0 );
        }

        // Use variation sale price if present as the baseline
        $base_price = $variation->get_sale_price() ? $variation->get_sale_price() : $variation->get_regular_price();
        // Variation base regular price (using sale price when available)
        $regular = floatval( wc_get_price_to_display( $variation, array( 'price' => $base_price ) ) );
        $regular = round( $regular * $quantity, wc_get_price_decimals() );

        // Check variation-specific bundle settings first
        $offer_amount = get_post_meta( $variation_id, '_bundle_offer_amount', true );
        $offer_type = get_post_meta( $variation_id, '_bundle_offer_type', true );

        // If no variation-specific offer, fallback to parent
        if ( $offer_amount === '' || $offer_amount === null ) {
            $offer_amount = get_post_meta( $parent_product_id, '_bundle_offer_amount', true );
            $offer_type = get_post_meta( $parent_product_id, '_bundle_offer_type', true );
        }

        $bundle_price_single = $regular / max( 1, $quantity );

        if ( $offer_amount === '' || $offer_amount === null ) {
            $bundle_price = $regular;
        } else {
            if ( 'percentage' === $offer_type ) {
                $pct = floatval( $offer_amount );
                $bundle_price_single = $bundle_price_single * ( 1 - ( $pct / 100 ) );
            } else {
                $bundle_price_single = max( 0, $bundle_price_single - floatval( $offer_amount ) );
            }
            $bundle_price = round( $bundle_price_single * $quantity, wc_get_price_decimals() );
        }

        $savings = round( $regular - $bundle_price, wc_get_price_decimals() );
        if ( $savings < 0 ) {
            $savings = 0;
            $bundle_price = $regular;
        }

        return array( 'regular_price' => $regular, 'bundle_price' => $bundle_price, 'savings' => $savings );
    }

    /**
     * Return detailed price breakdown using active price (sale if available) as baseline.
     *
     * @param int $product_id
     * @param int $quantity
     * @param int|null $variation_id
     * @return array ['original_price'=>float, 'active_price'=>float, 'bundle_price'=>float, 'total_savings'=>float]
     */
    public static function price_details( $product_id, $quantity = 1, $variation_id = null ) {
        if ( $variation_id ) {
            $variation = wc_get_product( $variation_id );
            if ( ! $variation ) {
                return array( 'original_price' => 0, 'active_price' => 0, 'bundle_price' => 0, 'total_savings' => 0 );
            }

            $original = floatval( wc_get_price_to_display( $variation, array( 'price' => $variation->get_regular_price() ) ) );
            $active_base = $variation->is_on_sale() && $variation->get_sale_price() ? $variation->get_sale_price() : $variation->get_regular_price();
            $active = floatval( wc_get_price_to_display( $variation, array( 'price' => $active_base ) ) );

            // Determine offer for variation or parent
            $offer_amount = get_post_meta( $variation_id, '_bundle_offer_amount', true );
            $offer_type = get_post_meta( $variation_id, '_bundle_offer_type', true );
            if ( $offer_amount === '' || $offer_amount === null ) {
                $offer_amount = get_post_meta( $product_id, '_bundle_offer_amount', true );
                $offer_type = get_post_meta( $product_id, '_bundle_offer_type', true );
            }

            $bundle_single = $active; // start from active price
            if ( $offer_amount !== '' && $offer_amount !== null ) {
                if ( 'percentage' === $offer_type ) {
                    $pct = floatval( $offer_amount );
                    $bundle_single = $bundle_single * ( 1 - ( $pct / 100 ) );
                } else {
                    $bundle_single = max( 0, $bundle_single - floatval( $offer_amount ) );
                }
            }

            $bundle_price = round( $bundle_single * $quantity, wc_get_price_decimals() );
            $total_savings = round( ( $active * $quantity ) - $bundle_price, wc_get_price_decimals() );

            if ( $total_savings < 0 ) {
                $total_savings = 0;
                $bundle_price = round( $active * $quantity, wc_get_price_decimals() );
            }

            return array( 'original_price' => round( $original * $quantity, wc_get_price_decimals() ), 'active_price' => round( $active * $quantity, wc_get_price_decimals() ), 'bundle_price' => $bundle_price, 'total_savings' => $total_savings );
        }

        $product = wc_get_product( $product_id );
        if ( ! $product ) {
            return array( 'original_price' => 0, 'active_price' => 0, 'bundle_price' => 0, 'total_savings' => 0 );
        }

        $original = floatval( wc_get_price_to_display( $product, array( 'price' => $product->get_regular_price() ) ) );
        $active_base = $product->is_on_sale() && $product->get_sale_price() ? $product->get_sale_price() : $product->get_regular_price();
        $active = floatval( wc_get_price_to_display( $product, array( 'price' => $active_base ) ) );

        $offer_amount = get_post_meta( $product_id, '_bundle_offer_amount', true );
        $offer_type = get_post_meta( $product_id, '_bundle_offer_type', true );

        $bundle_single = $active;
        if ( $offer_amount !== '' && $offer_amount !== null ) {
            if ( 'percentage' === $offer_type ) {
                $pct = floatval( $offer_amount );
                $bundle_single = $bundle_single * ( 1 - ( $pct / 100 ) );
            } else {
                $bundle_single = max( 0, $bundle_single - floatval( $offer_amount ) );
            }
        }

        $bundle_price = round( $bundle_single * $quantity, wc_get_price_decimals() );
        $total_savings = round( ( $active * $quantity ) - $bundle_price, wc_get_price_decimals() );
        if ( $total_savings < 0 ) {
            $total_savings = 0;
            $bundle_price = round( $active * $quantity, wc_get_price_decimals() );
        }

        return array( 'original_price' => round( $original * $quantity, wc_get_price_decimals() ), 'active_price' => round( $active * $quantity, wc_get_price_decimals() ), 'bundle_price' => $bundle_price, 'total_savings' => $total_savings );
    }
}
