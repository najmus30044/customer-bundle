<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
/**
 * Bundle Summary template. Frontend JS will populate selected items.
 * $settings is available when passed.
 */
$settings = $settings ?? get_option( 'devnbb_options', array() );
?>
<div class="devnbb-summary-inner">
    <h3><?php esc_html_e( 'Bundle Summary', 'devnajmus-bundle-builder' ); ?></h3>
    <div class="devnbb-selected-items">
        <p class="devnbb-empty"><?php esc_html_e( 'No items selected.', 'devnajmus-bundle-builder' ); ?></p>
        <ul class="devnbb-selected-list"></ul>
    </div>
    <div class="devnbb-breakdown">
        <div class="devnbb-row"><span><?php esc_html_e( 'Sales Total', 'devnajmus-bundle-builder' ); ?></span><span class="devnbb-regular-total"><del>-</del></span></div>
        <div class="devnbb-row"><span><?php esc_html_e( 'Bundle Price', 'devnajmus-bundle-builder' ); ?></span><span class="devnbb-bundle-total" style="font-weight:700;color:var(--devnbb-accent,#007cba);">-</span></div>
        <div class="devnbb-row"><span><?php esc_html_e( 'You Save', 'devnajmus-bundle-builder' ); ?></span><span class="devnbb-savings-total" style="color:var(--devnbb-success,#2ea02e);">-</span></div>
    </div>
    <?php if ( ! empty( $settings['show_progress_bar'] ) ) : ?>
        <div class="devnbb-progress">
            <div class="devnbb-progress-bar"><div class="devnbb-progress-fill" style="width:0%"></div></div>
            <div class="devnbb-progress-text"></div>
        </div>
    <?php endif; ?>
    <div class="devnbb-actions">
        <button class="button button-primary devnbb-add-bundle-to-cart" disabled><?php esc_html_e( 'Add Bundle to Cart', 'devnajmus-bundle-builder' ); ?></button>
    </div>
</div>
