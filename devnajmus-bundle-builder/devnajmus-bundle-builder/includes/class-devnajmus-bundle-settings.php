<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class DevNajmus_Bundle_Settings {
    private static $instance = null;
    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
            self::$instance->init();
        }
        return self::$instance;
    }

    private $option_name = 'devnbb_options';

    private function init() {
        add_action( 'admin_menu', array( $this, 'register_settings_page' ) );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
        // Admin enhancements
        add_action( 'wp_dashboard_setup', array( $this, 'register_dashboard_widget' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
        // WooCommerce reports integration
        add_filter( 'woocommerce_admin_reports', array( $this, 'register_woocommerce_reports' ) );
        // Product list quick edit & bulk actions
        add_filter( 'manage_edit-product_columns', array( $this, 'add_product_columns' ) );
        add_action( 'manage_product_posts_custom_column', array( $this, 'render_product_columns' ), 10, 2 );
        add_action( 'quick_edit_custom_box', array( $this, 'quick_edit_custom_box' ), 10, 2 );
        add_filter( 'bulk_actions-edit-product', array( $this, 'register_bulk_actions' ) );
        add_filter( 'handle_bulk_actions-edit-product', array( $this, 'handle_bulk_actions' ), 10, 3 );
        add_action( 'save_post', array( $this, 'save_quick_edit' ), 10, 3 );
    }

    /**
     * Register settings page under WooCommerce menu if available, otherwise under our plugin menu
     */
    public function register_settings_page() {
        $parent = 'woocommerce';
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            $parent = null;
        }

        if ( $parent && is_admin() && menu_page_url( 'woocommerce', false ) ) {
            add_submenu_page(
                'woocommerce',
                __( 'Bundle Builder Settings', 'devnajmus-bundle-builder' ),
                __( 'Bundle Builder', 'devnajmus-bundle-builder' ),
                'manage_woocommerce',
                'devnbb_settings',
                array( $this, 'render_settings_page' )
            );
        } else {
            // fallback to plugin menu
            add_menu_page(
                __( 'Bundle Builder Settings', 'devnajmus-bundle-builder' ),
                __( 'Bundle Builder', 'devnajmus-bundle-builder' ),
                'manage_options',
                'devnbb_settings',
                array( $this, 'render_settings_page' ),
                'dashicons-products'
            );
        }
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_settings_assets' ) );
    }

    /**
     * Register all settings, sections and fields
     */
    public function register_settings() {
        register_setting( $this->option_name, $this->option_name, array( $this, 'sanitize_options' ) );

        // Sections
        add_settings_section( 'devnbb_section_limits', __( 'Global Bundle Limits', 'devnajmus-bundle-builder' ), array( $this, 'section_limits_cb' ), 'devnbb_settings' );
        add_settings_section( 'devnbb_section_appearance', __( 'Layout & Styling', 'devnajmus-bundle-builder' ), array( $this, 'section_appearance_cb' ), 'devnbb_settings' );
        add_settings_section( 'devnbb_section_variation', __( 'Variation Popup', 'devnajmus-bundle-builder' ), array( $this, 'section_variation_cb' ), 'devnbb_settings' );
        add_settings_section( 'devnbb_section_summary', __( 'Bundle Summary', 'devnajmus-bundle-builder' ), array( $this, 'section_summary_cb' ), 'devnbb_settings' );
        add_settings_section( 'devnbb_section_cart', __( 'Cart & Checkout Behavior', 'devnajmus-bundle-builder' ), array( $this, 'section_cart_cb' ), 'devnbb_settings' );
        add_settings_section( 'devnbb_section_availability', __( 'Product Availability', 'devnajmus-bundle-builder' ), array( $this, 'section_availability_cb' ), 'devnbb_settings' );

        // Fields - Global Limits
        add_settings_field( 'global_min_items', __( 'Minimum Items Required', 'devnajmus-bundle-builder' ), array( $this, 'field_number_cb' ), 'devnbb_settings', 'devnbb_section_limits', array( 'label_for' => 'global_min_items', 'option_key' => 'global_min_items', 'desc' => __( 'Global minimum number of items required to apply bundle. Product-level override available.', 'devnajmus-bundle-builder' ) ) );
        add_settings_field( 'global_max_items', __( 'Maximum Items Allowed', 'devnajmus-bundle-builder' ), array( $this, 'field_number_cb' ), 'devnbb_settings', 'devnbb_section_limits', array( 'label_for' => 'global_max_items', 'option_key' => 'global_max_items', 'desc' => __( 'Global maximum items allowed in a bundle. Product-level override available.', 'devnajmus-bundle-builder' ) ) );

        // Appearance fields
        add_settings_field( 'layout_style', __( 'Default Layout Style', 'devnajmus-bundle-builder' ), array( $this, 'field_select_cb' ), 'devnbb_settings', 'devnbb_section_appearance', array( 'label_for' => 'layout_style', 'option_key' => 'layout_style', 'options' => array( 'grid' => 'Grid', 'list' => 'List' ) ) );
        add_settings_field( 'grid_columns', __( 'Grid Columns', 'devnajmus-bundle-builder' ), array( $this, 'field_select_cb' ), 'devnbb_settings', 'devnbb_section_appearance', array( 'label_for' => 'grid_columns', 'option_key' => 'grid_columns', 'options' => array( '2' => '2', '3' => '3', '4' => '4' ) ) );
        add_settings_field( 'card_radius', __( 'Card Border Radius (px)', 'devnajmus-bundle-builder' ), array( $this, 'field_number_cb' ), 'devnbb_settings', 'devnbb_section_appearance', array( 'label_for' => 'card_radius', 'option_key' => 'card_radius', 'desc' => '', 'min' => 0, 'max' => 50 ) );
        add_settings_field( 'button_color', __( 'Button Color', 'devnajmus-bundle-builder' ), array( $this, 'field_color_cb' ), 'devnbb_settings', 'devnbb_section_appearance', array( 'label_for' => 'button_color', 'option_key' => 'button_color' ) );
        add_settings_field( 'badge_style', __( 'Badge Style', 'devnajmus-bundle-builder' ), array( $this, 'field_select_cb' ), 'devnbb_settings', 'devnbb_section_appearance', array( 'label_for' => 'badge_style', 'option_key' => 'badge_style', 'options' => array( 'style-1' => 'Style 1', 'style-2' => 'Style 2', 'style-3' => 'Style 3' ) ) );
        add_settings_field( 'primary_color', __( 'Primary Color', 'devnajmus-bundle-builder' ), array( $this, 'field_color_cb' ), 'devnbb_settings', 'devnbb_section_appearance', array( 'label_for' => 'primary_color', 'option_key' => 'primary_color' ) );
        add_settings_field( 'accent_color', __( 'Accent Color', 'devnajmus-bundle-builder' ), array( $this, 'field_color_cb' ), 'devnbb_settings', 'devnbb_section_appearance', array( 'label_for' => 'accent_color', 'option_key' => 'accent_color' ) );
        add_settings_field( 'offer_price_color', __( 'Offer Price Color', 'devnajmus-bundle-builder' ), array( $this, 'field_color_cb' ), 'devnbb_settings', 'devnbb_section_appearance', array( 'label_for' => 'offer_price_color', 'option_key' => 'offer_price_color' ) );
        add_settings_field( 'savings_text_color', __( 'Savings Text Color', 'devnajmus-bundle-builder' ), array( $this, 'field_color_cb' ), 'devnbb_settings', 'devnbb_section_appearance', array( 'label_for' => 'savings_text_color', 'option_key' => 'savings_text_color' ) );
        add_settings_field( 'min_message', __( 'Minimum Items Message', 'devnajmus-bundle-builder' ), array( $this, 'field_text_cb' ), 'devnbb_settings', 'devnbb_section_limits', array( 'label_for' => 'min_message', 'option_key' => 'min_message', 'desc' => __( 'Custom message when minimum items not met (leave empty for default)', 'devnajmus-bundle-builder' ) ) );

add_settings_field( 'max_message', __( 'Maximum Items Message', 'devnajmus-bundle-builder' ), array( $this, 'field_text_cb' ), 'devnbb_settings', 'devnbb_section_limits', array( 'label_for' => 'max_message', 'option_key' => 'max_message', 'desc' => __( 'Custom message when maximum items exceeded (leave empty for default)', 'devnajmus-bundle-builder' ) ) );

        // Variation popup
        add_settings_field( 'enable_variation_popup', __( 'Enable Variation Popup', 'devnajmus-bundle-builder' ), array( $this, 'field_checkbox_cb' ), 'devnbb_settings', 'devnbb_section_variation', array( 'label_for' => 'enable_variation_popup', 'option_key' => 'enable_variation_popup', 'desc' => __( 'Show a popup for choosing bundle options on variable products.', 'devnajmus-bundle-builder' ) ) );
        add_settings_field( 'variation_popup_animation', __( 'Popup Animation', 'devnajmus-bundle-builder' ), array( $this, 'field_select_cb' ), 'devnbb_settings', 'devnbb_section_variation', array( 'label_for' => 'variation_popup_animation', 'option_key' => 'variation_popup_animation', 'options' => array( 'fade' => 'Fade', 'zoom' => 'Zoom', 'slide' => 'Slide' ) ) );
        add_settings_field( 'variation_popup_theme', __( 'Popup Theme', 'devnajmus-bundle-builder' ), array( $this, 'field_radio_cb' ), 'devnbb_settings', 'devnbb_section_variation', array( 'label_for' => 'variation_popup_theme', 'option_key' => 'variation_popup_theme', 'options' => array( 'light' => 'Light', 'dark' => 'Dark' ) ) );
        add_settings_field( 'variation_multi', __( 'Allow Multi-Select Variations', 'devnajmus-bundle-builder' ), array( $this, 'field_checkbox_cb' ), 'devnbb_settings', 'devnbb_section_variation', array( 'label_for' => 'variation_multi', 'option_key' => 'variation_multi', 'desc' => __( 'When enabled, users can select multiple variations in the modal to add to the bundle. When disabled, only one variation can be selected at a time.', 'devnajmus-bundle-builder' ) ) );

        // Summary display
        $summary_fields = array(
            'show_total_regular' => __( 'Show Total Regular Price', 'devnajmus-bundle-builder' ),
            'show_bundle_offer' => __( 'Show Bundle Offer Price', 'devnajmus-bundle-builder' ),
            'show_total_savings' => __( 'Show Total Savings', 'devnajmus-bundle-builder' ),
            'show_per_product_savings' => __( 'Show Per-Product Savings', 'devnajmus-bundle-builder' ),
            'show_progress_bar' => __( 'Progress Bar for Item Count', 'devnajmus-bundle-builder' ),
        );
        foreach ( $summary_fields as $k => $label ) {
            add_settings_field( $k, $label, array( $this, 'field_checkbox_cb' ), 'devnbb_settings', 'devnbb_section_summary', array( 'label_for' => $k, 'option_key' => $k ) );
        }

        // Cart integration
        add_settings_field( 'bundle_group_label', __( 'Bundle Group Label in Cart', 'devnajmus-bundle-builder' ), array( $this, 'field_text_cb' ), 'devnbb_settings', 'devnbb_section_cart', array( 'label_for' => 'bundle_group_label', 'option_key' => 'bundle_group_label' ) );
        add_settings_field( 'group_items_in_cart', __( 'Group Items in Cart', 'devnajmus-bundle-builder' ), array( $this, 'field_checkbox_cb' ), 'devnbb_settings', 'devnbb_section_cart', array( 'label_for' => 'group_items_in_cart', 'option_key' => 'group_items_in_cart' ) );
        add_settings_field( 'custom_bundle_cart_meta', __( 'Custom Bundle Cart Meta', 'devnajmus-bundle-builder' ), array( $this, 'field_textarea_cb' ), 'devnbb_settings', 'devnbb_section_cart', array( 'label_for' => 'custom_bundle_cart_meta', 'option_key' => 'custom_bundle_cart_meta' ) );

        // Availability
        add_settings_field( 'allow_oos_items', __( 'Allow Out-of-Stock Items', 'devnajmus-bundle-builder' ), array( $this, 'field_checkbox_cb' ), 'devnbb_settings', 'devnbb_section_availability', array( 'label_for' => 'allow_oos_items', 'option_key' => 'allow_oos_items', 'desc' => __( 'If enabled, out-of-stock items can be used in bundles.', 'devnajmus-bundle-builder' ) ) );
        add_settings_field( 'allow_backorders', __( 'Allow Backorders', 'devnajmus-bundle-builder' ), array( $this, 'field_checkbox_cb' ), 'devnbb_settings', 'devnbb_section_availability', array( 'label_for' => 'allow_backorders', 'option_key' => 'allow_backorders', 'desc' => __( 'Allow backorders for bundle items when stock is insufficient.', 'devnajmus-bundle-builder' ) ) );
    }

    public function enqueue_settings_assets( $hook ) {
        $screen = get_current_screen();
        if ( ! $screen ) {
            return;
        }
        if ( $screen->id !== 'woocommerce_page_devnbb_settings' && $screen->id !== 'toplevel_page_devnbb_settings' ) {
            return;
        }

        $suffix = ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) ? '' : '.min';
        $ver = DEVNBB_VERSION;

        wp_enqueue_style( 'devnbb-settings', DEVNBB_PLUGIN_URL . 'assets/css/settings' . $suffix . '.css', array(), $ver );
        wp_enqueue_script( 'devnbb-settings', DEVNBB_PLUGIN_URL . 'assets/js/settings' . $suffix . '.js', array( 'jquery', 'wp-color-picker' ), $ver, true );
        wp_enqueue_style( 'wp-color-picker' );
        wp_localize_script( 'devnbb-settings', 'devnbb_settings', array( 'nonce' => wp_create_nonce( 'devnbb_settings_nonce' ) ) );
    }

    /**
     * Enqueue admin assets for dashboard widget and quick edit support
     */
    public function enqueue_admin_assets( $hook ) {
        // only on dashboard and edit.php screens
        if ( 'index.php' === $hook || 'edit.php' === $hook ) {
            $ver = DEVNBB_VERSION;
            wp_enqueue_script( 'devnbb-admin', DEVNBB_PLUGIN_URL . 'assets/js/admin-bundle.js', array( 'jquery' ), $ver, true );
            wp_enqueue_style( 'devnbb-admin', DEVNBB_PLUGIN_URL . 'assets/css/admin-bundle.css', array(), $ver );
        }
    }

    /* Section callbacks */
    public function section_limits_cb() { echo '<p>' . esc_html__( 'Configure global defaults for bundle item counts. Product-level settings override these values.', 'devnajmus-bundle-builder' ) . '</p>'; }
    public function section_appearance_cb() { echo '<p>' . esc_html__( 'Customize bundle layout and appearance.', 'devnajmus-bundle-builder' ) . '</p>'; }
    public function section_variation_cb() { echo '<p>' . esc_html__( 'Settings for variation popup behavior on variable products.', 'devnajmus-bundle-builder' ) . '</p>'; }
    public function section_summary_cb() { echo '<p>' . esc_html__( 'Choose what to show in the bundle summary.', 'devnajmus-bundle-builder' ) . '</p>'; }
    public function section_cart_cb() { echo '<p>' . esc_html__( 'Controls how bundles appear in the cart and checkout.', 'devnajmus-bundle-builder' ) . '</p>'; }
    public function section_availability_cb() { echo '<p>' . esc_html__( 'Stock and availability behavior for bundles.', 'devnajmus-bundle-builder' ) . '</p>'; }

    /* Field renderers */
    public function field_number_cb( $args ) {
        $opts = get_option( $this->option_name, array() );
        $key = $args['option_key'];
        $val = isset( $opts[ $key ] ) ? $opts[ $key ] : '';
        $min = isset( $args['min'] ) ? ' min="' . intval( $args['min'] ) . '"' : '';
        $max = isset( $args['max'] ) ? ' max="' . intval( $args['max'] ) . '"' : '';
        printf( '<input name="%1$s[%2$s]" id="%2$s" type="number" value="%3$s"%4$s%5$s class="regular-text" />', esc_attr( $this->option_name ), esc_attr( $key ), esc_attr( $val ), $min, $max );
        if ( ! empty( $args['desc'] ) ) {
            printf( '<p class="description">%s</p>', esc_html( $args['desc'] ) );
        }
    }

    public function field_select_cb( $args ) {
        $opts = get_option( $this->option_name, array() );
        $key = $args['option_key'];
        $val = isset( $opts[ $key ] ) ? $opts[ $key ] : '';
        echo '<select name="' . esc_attr( $this->option_name ) . '[' . esc_attr( $key ) . ']" id="' . esc_attr( $key ) . '">';
        foreach ( $args['options'] as $k => $label ) {
            printf( '<option value="%s" %s>%s</option>', esc_attr( $k ), selected( $val, $k, false ), esc_html( $label ) );
        }
        echo '</select>';
        if ( ! empty( $args['desc'] ) ) {
            printf( '<p class="description">%s</p>', esc_html( $args['desc'] ) );
        }
    }

    public function field_radio_cb( $args ) {
        $opts = get_option( $this->option_name, array() );
        $key = $args['option_key'];
        $val = isset( $opts[ $key ] ) ? $opts[ $key ] : '';
        foreach ( $args['options'] as $k => $label ) {
            printf( '<label><input type="radio" name="%1$s[%2$s]" value="%3$s" %4$s /> %5$s</label><br/>', esc_attr( $this->option_name ), esc_attr( $key ), esc_attr( $k ), checked( $val, $k, false ), esc_html( $label ) );
        }
        if ( ! empty( $args['desc'] ) ) {
            printf( '<p class="description">%s</p>', esc_html( $args['desc'] ) );
        }
    }

    public function field_checkbox_cb( $args ) {
        $opts = get_option( $this->option_name, array() );
        $key = $args['option_key'];
        $val = isset( $opts[ $key ] ) ? $opts[ $key ] : '';
        // render checkbox input and place any description below (so WP styling applies correctly)
        printf( '<label><input type="checkbox" name="%1$s[%2$s]" value="1" %3$s /> </label>', esc_attr( $this->option_name ), esc_attr( $key ), checked( $val, '1', false ) );
        if ( ! empty( $args['desc'] ) ) {
            printf( '<p class="description">%s</p>', esc_html( $args['desc'] ) );
        }
    }

    public function field_text_cb( $args ) {
        $opts = get_option( $this->option_name, array() );
        $key = $args['option_key'];
        $val = isset( $opts[ $key ] ) ? $opts[ $key ] : '';
        printf( '<input name="%1$s[%2$s]" id="%2$s" type="text" value="%3$s" class="regular-text" />', esc_attr( $this->option_name ), esc_attr( $key ), esc_attr( $val ) );
        if ( ! empty( $args['desc'] ) ) {
            printf( '<p class="description">%s</p>', esc_html( $args['desc'] ) );
        }
    }

    public function field_textarea_cb( $args ) {
        $opts = get_option( $this->option_name, array() );
        $key = $args['option_key'];
        $val = isset( $opts[ $key ] ) ? $opts[ $key ] : '';
        printf( '<textarea name="%1$s[%2$s]" id="%2$s" class="large-text" rows="5">%3$s</textarea>', esc_attr( $this->option_name ), esc_attr( $key ), esc_textarea( $val ) );
        if ( ! empty( $args['desc'] ) ) {
            printf( '<p class="description">%s</p>', esc_html( $args['desc'] ) );
        }
    }

    public function field_color_cb( $args ) {
        $opts = get_option( $this->option_name, array() );
        $key = $args['option_key'];
        $val = isset( $opts[ $key ] ) ? $opts[ $key ] : '';
        printf( '<input name="%1$s[%2$s]" id="%2$s" type="text" value="%3$s" class="devnbb-color-field" data-default-color="#000000" />', esc_attr( $this->option_name ), esc_attr( $key ), esc_attr( $val ) );
        if ( ! empty( $args['desc'] ) ) {
            printf( '<p class="description">%s</p>', esc_html( $args['desc'] ) );
        }
    }

    

    /**
     * Register a dashboard widget showing bundle order stats
     */
    public function register_dashboard_widget() {
        wp_add_dashboard_widget( 'devnbb_dashboard_widget', __( 'Bundle Sales', 'devnajmus-bundle-builder' ), array( $this, 'render_dashboard_widget' ) );
    }

    public function render_dashboard_widget() {
        global $wpdb;
        $oi_table = $wpdb->prefix . 'woocommerce_order_items';
        $oim_table = $wpdb->prefix . 'woocommerce_order_itemmeta';

        $sql = "SELECT COUNT(DISTINCT oi.order_id) FROM {$oi_table} oi JOIN {$oim_table} im ON oi.order_item_id = im.order_item_id WHERE im.meta_key = %s";
        $total_orders = intval( $wpdb->get_var( $wpdb->prepare( $sql, '_bundle_id' ) ) );

        $sql2 = "SELECT SUM( CAST(im2.meta_value AS DECIMAL(12,2)) ) FROM {$oi_table} oi JOIN {$oim_table} im ON oi.order_item_id = im.order_item_id JOIN {$oim_table} im2 ON oi.order_item_id = im2.order_item_id WHERE im.meta_key = %s AND im2.meta_key = %s";
        $revenue = floatval( $wpdb->get_var( $wpdb->prepare( $sql2, '_bundle_id', '_line_total' ) ) );

        $sql3 = "SELECT im2.meta_value as product_id, COUNT(*) as cnt FROM {$oi_table} oi JOIN {$oim_table} im ON oi.order_item_id = im.order_item_id JOIN {$oim_table} im2 ON oi.order_item_id = im2.order_item_id WHERE im.meta_key = %s AND im2.meta_key = %s GROUP BY im2.meta_value ORDER BY cnt DESC LIMIT 10";
        $rows = $wpdb->get_results( $wpdb->prepare( $sql3, '_bundle_id', '_product_id' ) );

        echo '<div class="devnbb-dashboard">';
        echo '<p><strong>' . esc_html__( 'Bundle Orders', 'devnajmus-bundle-builder' ) . ':</strong> ' . intval( $total_orders ) . '</p>';
        echo '<p><strong>' . esc_html__( 'Revenue from Bundles', 'devnajmus-bundle-builder' ) . ':</strong> ' . wc_price( $revenue ) . '</p>';
        echo '<h4>' . esc_html__( 'Popular Bundled Products', 'devnajmus-bundle-builder' ) . '</h4>';
        if ( ! empty( $rows ) ) {
            echo '<ul>';
            foreach ( $rows as $r ) {
                $pid = absint( $r->product_id );
                $p = wc_get_product( $pid );
                $label = $p ? $p->get_name() : sprintf( __( 'Product #%d', 'devnajmus-bundle-builder' ), $pid );
                echo '<li>' . esc_html( $label ) . ' &ndash; ' . intval( $r->cnt ) . '</li>';
            }
            echo '</ul>';
        } else {
            echo '<p>' . esc_html__( 'No bundled products yet.', 'devnajmus-bundle-builder' ) . '</p>';
        }
        echo '</div>';
    }

    /**
     * Register a simple WooCommerce report tab for bundle performance
     */
    public function register_woocommerce_reports( $reports ) {
        if ( ! is_array( $reports ) ) {
            return $reports;
        }
        $reports['devnbb'] = array(
            'title' => __( 'Bundles', 'devnajmus-bundle-builder' ),
            'reports' => array(
                'bundle_performance' => array(
                    'title' => __( 'Bundle Performance', 'devnajmus-bundle-builder' ),
                    'description' => '',
                    'hide_title' => true,
                    'callback' => array( $this, 'render_bundle_report' ),
                ),
            ),
        );
        return $reports;
    }

    public function render_bundle_report() {
        echo '<div class="wrap"><h2>' . esc_html__( 'Bundle Performance', 'devnajmus-bundle-builder' ) . '</h2>';
        echo '<p>' . esc_html__( 'Basic bundle sales and popular items. For advanced charts, integrate with analytics or export data.', 'devnajmus-bundle-builder' ) . '</p>';
        $this->render_dashboard_widget();
        echo '</div>';
    }

    /**
     * Add product list column for bundle offer
     */
    public function add_product_columns( $columns ) {
        $columns['devnbb_bundle_offer'] = __( 'Bundle Offer', 'devnajmus-bundle-builder' );
        return $columns;
    }

    public function render_product_columns( $column, $post_id ) {
        if ( 'devnbb_bundle_offer' === $column ) {
            $enabled = get_post_meta( $post_id, '_bundle_offer_enabled', true );
            $flag = $enabled ? '1' : '0';
            echo '<span class="devnbb-bundle-flag" data-enabled="' . esc_attr( $flag ) . '">' . ( $enabled ? __( 'Enabled', 'devnajmus-bundle-builder' ) : __( 'No', 'devnajmus-bundle-builder' ) ) . '</span>';
        }
    }

    public function quick_edit_custom_box( $column_name, $post_type ) {
        if ( $post_type !== 'product' ) return;
        if ( $column_name !== 'devnbb_bundle_offer' ) return;
        echo '<fieldset class="inline-edit-col-right"><div class="inline-edit-col"><label><input type="checkbox" name="devnbb_quick_bundle_offer" id="devnbb_quick_bundle_offer" value="1" /> ' . esc_html__( 'Enable bundle offer', 'devnajmus-bundle-builder' ) . '</label></div></fieldset>';
    }

    public function register_bulk_actions( $bulk_actions ) {
        $bulk_actions['devnbb_enable_bundle'] = __( 'Enable Bundle Offer', 'devnajmus-bundle-builder' );
        $bulk_actions['devnbb_disable_bundle'] = __( 'Disable Bundle Offer', 'devnajmus-bundle-builder' );
        return $bulk_actions;
    }

    public function handle_bulk_actions( $redirect_to, $doaction, $post_ids ) {
        if ( $doaction === 'devnbb_enable_bundle' || $doaction === 'devnbb_disable_bundle' ) {
            $enable = ( $doaction === 'devnbb_enable_bundle' ) ? '1' : '0';
            foreach ( $post_ids as $pid ) {
                update_post_meta( $pid, '_bundle_offer_enabled', $enable );
            }
            $redirect_to = add_query_arg( 'devnbb_bulk_done', count( $post_ids ), $redirect_to );
        }
        return $redirect_to;
    }

    public function save_quick_edit( $post_id, $post, $update ) {
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
        if ( ! current_user_can( 'edit_post', $post_id ) ) return;
        if ( isset( $_POST['devnbb_quick_bundle_offer'] ) ) {
            update_post_meta( $post_id, '_bundle_offer_enabled', '1' );
        } else {
            if ( isset( $_POST['action'] ) && $_POST['action'] === 'inline-save' ) {
                update_post_meta( $post_id, '_bundle_offer_enabled', '0' );
            }
        }
    }

    /**
     * Sanitize and validate the entire options array
     */
    public function sanitize_options( $input ) {
        $defaults = $this->get_defaults();
        // Start from currently saved options so tabs that submit only a subset
        // of fields don't unintentionally reset other settings to defaults.
        $saved = get_option( $this->option_name, array() );
        $saved = wp_parse_args( $saved, $defaults );
        $output = $saved;

        // Numeric positive integers
        if ( isset( $input['global_min_items'] ) ) {
            $output['global_min_items'] = absint( $input['global_min_items'] );
        }
        if ( isset( $input['global_max_items'] ) ) {
            $output['global_max_items'] = absint( $input['global_max_items'] );
        }

        // Custom messages
        if ( isset( $input['min_message'] ) ) {
            $output['min_message'] = sanitize_text_field( $input['min_message'] );
        }
        if ( isset( $input['max_message'] ) ) {
            $output['max_message'] = sanitize_text_field( $input['max_message'] );
        }

        // Appearance
        if ( isset( $input['layout_style'] ) && in_array( $input['layout_style'], array( 'grid', 'list' ), true ) ) {
            $output['layout_style'] = $input['layout_style'];
        }
        if ( isset( $input['grid_columns'] ) ) {
            $output['grid_columns'] = intval( $input['grid_columns'] );
        }
        if ( isset( $input['card_radius'] ) ) {
            $output['card_radius'] = max( 0, intval( $input['card_radius'] ) );
        }

        // Colors
        $color_keys = array( 'button_color', 'primary_color', 'accent_color', 'offer_price_color', 'savings_text_color' );
        foreach ( $color_keys as $ck ) {
            if ( isset( $input[ $ck ] ) ) {
                $val = sanitize_hex_color( $input[ $ck ] );
                $output[ $ck ] = ( $val === null ) ? $saved[ $ck ] : $val;
            }
        }

        if ( isset( $input['badge_style'] ) && in_array( $input['badge_style'], array( 'style-1', 'style-2', 'style-3' ), true ) ) {
            $output['badge_style'] = $input['badge_style'];
        }

        // Variation popup
        if ( isset( $input['enable_variation_popup'] ) ) {
            $output['enable_variation_popup'] = ! empty( $input['enable_variation_popup'] ) ? '1' : '0';
        }
        if ( isset( $input['variation_popup_animation'] ) && in_array( $input['variation_popup_animation'], array( 'fade', 'zoom', 'slide' ), true ) ) {
            $output['variation_popup_animation'] = $input['variation_popup_animation'];
        }
        if ( isset( $input['variation_popup_theme'] ) && in_array( $input['variation_popup_theme'], array( 'light', 'dark' ), true ) ) {
            $output['variation_popup_theme'] = $input['variation_popup_theme'];
        }
        if ( isset( $input['variation_multi'] ) ) {
            $output['variation_multi'] = ! empty( $input['variation_multi'] ) ? '1' : '0';
        }

        // Summary booleans
        $summary_keys = array( 'show_total_regular','show_bundle_offer','show_total_savings','show_per_product_savings','show_progress_bar' );
        foreach ( $summary_keys as $sk ) {
            if ( isset( $input[ $sk ] ) ) {
                $output[ $sk ] = ! empty( $input[ $sk ] ) ? '1' : '0';
            }
        }

        // Cart
        if ( isset( $input['bundle_group_label'] ) ) {
            $output['bundle_group_label'] = sanitize_text_field( $input['bundle_group_label'] );
        }
        if ( isset( $input['group_items_in_cart'] ) ) {
            $output['group_items_in_cart'] = ! empty( $input['group_items_in_cart'] ) ? '1' : '0';
        }
        if ( isset( $input['custom_bundle_cart_meta'] ) ) {
            $output['custom_bundle_cart_meta'] = sanitize_textarea_field( $input['custom_bundle_cart_meta'] );
        }

        // Availability
        if ( isset( $input['allow_oos_items'] ) ) {
            $output['allow_oos_items'] = ! empty( $input['allow_oos_items'] ) ? '1' : '0';
        }
        if ( isset( $input['allow_backorders'] ) ) {
            $output['allow_backorders'] = ! empty( $input['allow_backorders'] ) ? '1' : '0';
        }

        return $output;
    }

    public function get_defaults() {
        return array(
            'global_min_items' => 1,
            'global_max_items' => 0,
            'min_message' => '',
            'max_message' => '',
            'layout_style' => 'grid',
            'grid_columns' => 3,
            'card_radius' => 4,
            'button_color' => '#007cba',
            'badge_style' => 'style-1',
            'primary_color' => '#007cba',
            'accent_color' => '#222222',
            'offer_price_color' => '#d54e21',
            'savings_text_color' => '#008000',
            'enable_variation_popup' => '1',
            'variation_popup_animation' => 'fade',
            'variation_popup_theme' => 'light',
            'variation_multi' => '1',
            'show_total_regular' => '1',
            'show_bundle_offer' => '1',
            'show_total_savings' => '1',
            'show_per_product_savings' => '0',
            'show_progress_bar' => '0',
            'bundle_group_label' => 'Bundle',
            'group_items_in_cart' => '1',
            'custom_bundle_cart_meta' => '',
            'allow_oos_items' => '0',
            'allow_backorders' => '0',
        );
    }

    /**
     * Render the settings page with tabs
     */
public function render_settings_page() {
    $active_tab = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : 'limits';
    
    // Handle reset
    if ( isset( $_POST['devnbb_reset'] ) && check_admin_referer( $this->option_name . '-options' ) ) {
        update_option( $this->option_name, $this->get_defaults() );
        echo '<div class="updated notice is-dismissible"><p>' . esc_html__( 'Settings reset to defaults.', 'devnajmus-bundle-builder' ) . '</p></div>';
    }
    ?>
    <div class="wrap devnbb-settings-wrap">
        
        <!-- Modern Header Section -->
        <div class="devnbb-settings-header">
            <h1><?php esc_html_e( 'Bundle Builder Settings', 'devnajmus-bundle-builder' ); ?></h1>
            <p><?php esc_html_e( 'Configure your bundle builder with powerful customization options', 'devnajmus-bundle-builder' ); ?></p>
        </div>

        <!-- Modern Tab Navigation -->
        <h2 class="nav-tab-wrapper">
            <a href="?page=devnbb_settings&tab=limits" class="nav-tab <?php echo $active_tab === 'limits' ? 'nav-tab-active' : ''; ?>">
                <span class="dashicons dashicons-admin-settings"></span>
                <?php esc_html_e( 'Bundle Limits', 'devnajmus-bundle-builder' ); ?>
            </a>
            <a href="?page=devnbb_settings&tab=appearance" class="nav-tab <?php echo $active_tab === 'appearance' ? 'nav-tab-active' : ''; ?>">
                <span class="dashicons dashicons-admin-appearance"></span>
                <?php esc_html_e( 'Appearance', 'devnajmus-bundle-builder' ); ?>
            </a>
            <a href="?page=devnbb_settings&tab=variation" class="nav-tab <?php echo $active_tab === 'variation' ? 'nav-tab-active' : ''; ?>">
                <span class="dashicons dashicons-welcome-widgets-menus"></span>
                <?php esc_html_e( 'Variation Popup', 'devnajmus-bundle-builder' ); ?>
            </a>
            <a href="?page=devnbb_settings&tab=summary" class="nav-tab <?php echo $active_tab === 'summary' ? 'nav-tab-active' : ''; ?>">
                <span class="dashicons dashicons-media-spreadsheet"></span>
                <?php esc_html_e( 'Summary', 'devnajmus-bundle-builder' ); ?>
            </a>
            <a href="?page=devnbb_settings&tab=cart" class="nav-tab <?php echo $active_tab === 'cart' ? 'nav-tab-active' : ''; ?>">
                <span class="dashicons dashicons-cart"></span>
                <?php esc_html_e( 'Cart & Checkout', 'devnajmus-bundle-builder' ); ?>
            </a>
            <a href="?page=devnbb_settings&tab=availability" class="nav-tab <?php echo $active_tab === 'availability' ? 'nav-tab-active' : ''; ?>">
                <span class="dashicons dashicons-products"></span>
                <?php esc_html_e( 'Availability', 'devnajmus-bundle-builder' ); ?>
            </a>
        </h2>

        <!-- Settings Form -->
        <form method="post" action="options.php">
            <?php settings_fields( $this->option_name ); ?>

            <div class="devnbb-settings">
                <?php
                switch ( $active_tab ) {
                    case 'limits':
                        $this->section_limits_cb();
                        echo '<table class="form-table" role="presentation"><tbody>';
                        do_settings_fields( 'devnbb_settings', 'devnbb_section_limits' );
                        echo '</tbody></table>';
                        break;
                    case 'appearance':
                        $this->section_appearance_cb();
                        echo '<table class="form-table" role="presentation"><tbody>';
                        do_settings_fields( 'devnbb_settings', 'devnbb_section_appearance' );
                        echo '</tbody></table>';
                        break;
                    case 'variation':
                        $this->section_variation_cb();
                        echo '<table class="form-table" role="presentation"><tbody>';
                        do_settings_fields( 'devnbb_settings', 'devnbb_section_variation' );
                        echo '</tbody></table>';
                        break;
                    case 'summary':
                        $this->section_summary_cb();
                        echo '<table class="form-table" role="presentation"><tbody>';
                        do_settings_fields( 'devnbb_settings', 'devnbb_section_summary' );
                        echo '</tbody></table>';
                        break;
                    case 'cart':
                        $this->section_cart_cb();
                        echo '<table class="form-table" role="presentation"><tbody>';
                        do_settings_fields( 'devnbb_settings', 'devnbb_section_cart' );
                        echo '</tbody></table>';
                        break;
                    case 'availability':
                        $this->section_availability_cb();
                        echo '<table class="form-table" role="presentation"><tbody>';
                        do_settings_fields( 'devnbb_settings', 'devnbb_section_availability' );
                        echo '</tbody></table>';
                        break;
                    default:
                        do_settings_sections( 'devnbb_settings' );
                        break;
                }
                ?>

                <p class="submit">
                    <?php submit_button( __( 'Save Changes', 'devnajmus-bundle-builder' ), 'primary', 'submit', false ); ?>
                    <?php submit_button( __( 'Reset to Defaults', 'devnajmus-bundle-builder' ), 'secondary', 'devnbb_reset', false ); ?>
                </p>
            </div>
        </form>

        <!-- Optional: Quick Tips Section -->
        <div style="margin-top: 30px;">
            <div style="background: white; padding: 24px; border-radius: 12px; box-shadow: 0 2px 4px rgba(0, 0, 0, 0.04);">
                <h3 style="margin-top: 0; color: #1e1e1e;"><?php esc_html_e( '💡 Quick Tips', 'devnajmus-bundle-builder' ); ?></h3>
                <ul style="color: #6b7280; line-height: 1.8;">
                    <li><?php esc_html_e( 'Global limits can be overridden at the product level for more flexibility', 'devnajmus-bundle-builder' ); ?></li>
                    <li><?php esc_html_e( 'Use custom colors to match your brand identity', 'devnajmus-bundle-builder' ); ?></li>
                    <li><?php esc_html_e( 'Enable variation popup for better user experience with variable products', 'devnajmus-bundle-builder' ); ?></li>
                    <li><?php esc_html_e( 'Group items in cart to keep bundle products organized', 'devnajmus-bundle-builder' ); ?></li>
                </ul>
            </div>
        </div>
    </div>
    <?php
}
}
