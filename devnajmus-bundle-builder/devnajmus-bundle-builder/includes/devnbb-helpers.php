<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! function_exists( 'devnbb_format_bundle_price' ) ) {
    function devnbb_format_bundle_price( $price ) {
        return wc_price( $price );
    }
}

if ( ! function_exists( 'devnbb_calculate_savings_percentage' ) ) {
    function devnbb_calculate_savings_percentage( $regular, $bundle ) {
        $regular = floatval( $regular );
        $bundle = floatval( $bundle );
        if ( $regular <= 0 ) {
            return 0;
        }
        return round( ( ( $regular - $bundle ) / $regular ) * 100, 2 );
    }
}

if ( ! function_exists( 'devnbb_get_savings_text' ) ) {
    function devnbb_get_savings_text( $regular, $bundle ) {
        $savings = round( floatval( $regular ) - floatval( $bundle ), wc_get_price_decimals() );
        if ( $savings <= 0 ) {
            return '';
        }
        $pct = devnbb_calculate_savings_percentage( $regular, $bundle );
        return sprintf( /* translators: %1$s = amount, %2$s = percent */ __( '%1$s (%2$s%%)', 'devnajmus-bundle-builder' ), wc_price( $savings ), number_format_i18n( $pct, 2 ) );
    }
}
