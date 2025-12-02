<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class DevNajmus_Bundle_Frontend {
    public function __construct() {
        add_shortcode( 'devnbb_bundle', array( $this, 'render_bundle_shortcode' ) );
        add_shortcode( 'devnajmus_bundle_page', array( $this, 'render_bundle_page_shortcode' ) );
        add_action( 'wp_enqueue_scripts', array( $this, 'maybe_enqueue_assets' ) );
        add_action( 'wp_ajax_devnbb_add_bundle', array( $this, 'ajax_add_bundle_to_cart' ) );
        add_action( 'wp_ajax_nopriv_devnbb_add_bundle', array( $this, 'ajax_add_bundle_to_cart' ) );
        add_action( 'wp_ajax_add_bundle_to_cart', array( $this, 'ajax_add_bundle_to_cart' ) );
        add_action( 'wp_ajax_nopriv_add_bundle_to_cart', array( $this, 'ajax_add_bundle_to_cart' ) );
        add_action( 'woocommerce_before_calculate_totals', array( $this, 'apply_bundle_prices' ), 20, 1 );
        add_filter( 'woocommerce_get_item_data', array( $this, 'display_bundle_item_data' ), 10, 2 );
        add_filter( 'woocommerce_add_cart_item_data', array( $this, 'maybe_attach_bundle_cart_item_data' ), 10, 3 );
        // Group bundle items visually in cart
        add_filter( 'woocommerce_cart_item_name', array( $this, 'maybe_group_bundle_cart_item_name' ), 10, 3 );
        // Show total bundle savings in cart totals (display only)
        add_action( 'woocommerce_cart_totals_before_order_total', array( $this, 'display_bundle_savings_total' ) );
        // Persist bundle meta into order items during checkout
        add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'save_bundle_meta_to_order' ), 10, 4 );
        // Pretty up order item meta labels for bundle fields
        add_filter( 'woocommerce_order_item_display_meta_key', array( $this, 'format_order_item_meta_key' ), 10, 3 );
    }

    public function render_bundle_shortcode( $atts = array(), $content = '' ) {
        $this->enqueue_frontend_assets();
        $atts = shortcode_atts( array( 'id' => '' ), $atts, 'devnbb_bundle' );
        ob_start();
        echo '<div class="devnbb-bundle devnbb-bundle--inline" data-bundle-id="' . esc_attr( $atts['id'] ) . '">';
        echo esc_html__( 'Bundle placeholder output.', 'devnajmus-bundle-builder' );
        echo '</div>';
        return ob_get_clean();
    }

    public function render_bundle_page_shortcode( $atts = array() ) {
        $this->enqueue_frontend_assets();

        $settings = get_option( 'devnbb_options', array() );
        $defaults = array(
            'layout' => $settings['layout_style'] ?? 'grid',
            'columns' => $settings['grid_columns'] ?? 3,
            'per_page' => 12,
            'page' => 1,
        );

        $atts = shortcode_atts( $defaults, $atts, 'devnajmus_bundle_page' );

        $paged = intval( get_query_var( 'paged' ) ?: ( isset( $atts['page'] ) ? intval( $atts['page'] ) : 1 ) );
        $per_page = max( 1, intval( $atts['per_page'] ) );

        $query = $this->get_bundle_products( array( 'paged' => $paged, 'posts_per_page' => $per_page ) );

        ob_start();
        echo '<div class="devnbb-bundle-page devnbb-layout--' . esc_attr( $atts['layout'] ) . ' devnbb-columns--' . esc_attr( $atts['columns'] ) . '">';

        echo '<div class="devnbb-products">';
        if ( $query->have_posts() ) {
            echo '<div class="devnbb-grid">';
            while ( $query->have_posts() ) {
                $query->the_post();
                $product = wc_get_product( get_the_ID() );
                $this->render_product_card( $product );
            }
            echo '</div>';

            $big = 999999999;
            $pagination = paginate_links( array(
                'base' => str_replace( $big, '%#%', esc_url( get_pagenum_link( $big ) ) ),
                'format' => '?paged=%#%',
                'current' => max( 1, $paged ),
                'total' => $query->max_num_pages,
                'type' => 'list',
            ) );
            if ( $pagination ) {
                echo '<nav class="devnbb-pagination">' . $pagination . '</nav>';
            }
        } else {
            echo '<p class="devnbb-no-products">' . esc_html__( 'No bundle products found.', 'devnajmus-bundle-builder' ) . '</p>';
        }
        wp_reset_postdata();
        echo '</div>';

        echo '<aside class="devnbb-summary">';
        $this->render_template( 'template-bundle-summary.php', array( 'settings' => $settings ) );
        echo '</aside>';

        echo '</div>';
        return ob_get_clean();
    }

    public function get_bundle_products( $args = array() ) {
        $defaults = array(
            'post_type' => 'product',
            'post_status' => 'publish',
            'paged' => 1,
            'posts_per_page' => 12,
        );
        $args = wp_parse_args( $args, $defaults );

        $args['meta_query'] = array(
            array(
                'key' => '_bundle_offer_enabled',
                'value' => array( '1', 'yes', 'on' ),
                'compare' => 'IN',
            ),
        );

        $opts = get_option( 'devnbb_options', array() );
        if ( empty( $opts['allow_oos_items'] ) ) {
            $args['meta_query'][] = array(
                'key' => '_stock_status',
                'value' => 'instock',
                'compare' => '=',
            );
        }

        $args['meta_query'][] = array(
            'relation' => 'OR',
            array( 'key' => '_visibility', 'compare' => 'NOT EXISTS' ),
            array( 'key' => '_visibility', 'value' => 'hidden', 'compare' => '!=' ),
        );

        $query = new WP_Query( $args );
        return $query;
    }

    public function render_product_card( $product ) {
        if ( ! $product ) {
            return;
        }
        $data = array( 'product' => $product );
        $this->render_template( 'template-product-card.php', $data );
    }

    public function render_template( $template_name, $vars = array() ) {
        $theme_path = 'devnajmus-bundle-builder/' . $template_name;
        $located = locate_template( $theme_path );
        if ( ! $located ) {
            $located = DEVNBB_PLUGIN_DIR . 'templates/' . $template_name;
        }
        if ( ! file_exists( $located ) ) {
            return;
        }
        extract( $vars );
        include $located;
    }

    public function ajax_add_bundle_to_cart() {
        $nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
        if ( ! wp_verify_nonce( $nonce, 'devnbb' ) ) {
            wp_send_json_error( array( 'message' => __( 'Invalid nonce', 'devnajmus-bundle-builder' ) ) );
        }

        if ( ! isset( $_POST['bundle'] ) ) {
            wp_send_json_error( array( 'message' => __( 'No bundle data provided', 'devnajmus-bundle-builder' ) ) );
        }

        $bundle_json = wp_unslash( $_POST['bundle'] );
        $bundle = json_decode( $bundle_json, true );
        if ( ! is_array( $bundle ) || empty( $bundle ) ) {
            wp_send_json_error( array( 'message' => __( 'Invalid bundle payload', 'devnajmus-bundle-builder' ) ) );
        }

        if ( ! function_exists( 'WC' ) ) {
            wp_send_json_error( array( 'message' => __( 'WooCommerce not available', 'devnajmus-bundle-builder' ) ) );
        }

        $bundle_id = isset( $_POST['bundle_id'] ) ? sanitize_text_field( wp_unslash( $_POST['bundle_id'] ) ) : wp_generate_uuid4();
        $bundle_label = isset( $_POST['bundle_label'] ) ? sanitize_text_field( wp_unslash( $_POST['bundle_label'] ) ) : __( 'Bundle Deal', 'devnajmus-bundle-builder' );

        // Get global settings - FIX: Use correct keys
        $opts = get_option( 'devnbb_options', array() );
        $min_items = isset( $opts['global_min_items'] ) ? absint( $opts['global_min_items'] ) : 0;
        $max_items = isset( $opts['global_max_items'] ) ? absint( $opts['global_max_items'] ) : 0;
        
        // Count unique products selected
        $selected_count = count( $bundle );
        
        // Validate minimum items
        if ( $min_items > 0 && $selected_count < $min_items ) {
            $message = isset( $opts['min_message'] ) && ! empty( $opts['min_message'] ) 
                ? $opts['min_message'] 
                : sprintf( __( 'Please select at least %d products to apply the bundle offer.', 'devnajmus-bundle-builder' ), $min_items );
            wp_send_json_error( array( 'message' => $message ) );
        }
        
        // Validate maximum items
        if ( $max_items > 0 && $selected_count > $max_items ) {
            $message = isset( $opts['max_message'] ) && ! empty( $opts['max_message'] ) 
                ? $opts['max_message'] 
                : sprintf( __( 'You can add a maximum of %d products to this bundle.', 'devnajmus-bundle-builder' ), $max_items );
            wp_send_json_error( array( 'message' => $message ) );
        }

        $added = array();
        $errors = array();

        foreach ( $bundle as $item ) {
            $product_id = isset( $item['id'] ) ? absint( $item['id'] ) : 0;
            $qty = isset( $item['quantity'] ) ? absint( $item['quantity'] ) : 1;
            $variation_id = isset( $item['variation_id'] ) ? absint( $item['variation_id'] ) : 0;

            if ( ! $product_id ) {
                $errors[] = __( 'Invalid product ID in bundle', 'devnajmus-bundle-builder' );
                continue;
            }

            $product = wc_get_product( $variation_id ? $variation_id : $product_id );
            if ( ! $product ) {
                $errors[] = sprintf( __( 'Product %d not found', 'devnajmus-bundle-builder' ), $product_id );
                continue;
            }

            // check stock using helper
            $stock_check = $this->check_product_stock( $product_id, $qty, $variation_id ?: null );
            if ( ! $stock_check['available'] ) {
                $errors[] = sprintf( __( '%s: not enough stock (requested %d, available %d)', 'devnajmus-bundle-builder' ), $product->get_name(), $qty, $stock_check['stock'] );
                continue;
            }

            $discount_type = '';
            $discount_amount = '';
            if ( $variation_id ) {
                $discount_amount = get_post_meta( $variation_id, '_bundle_offer_amount', true );
                $discount_type = get_post_meta( $variation_id, '_bundle_offer_type', true );
            }
            if ( $discount_amount === '' || $discount_amount === null ) {
                $discount_amount = get_post_meta( $product_id, '_bundle_offer_amount', true );
                $discount_type = get_post_meta( $product_id, '_bundle_offer_type', true );
            }

            $cart_item_data = array(
                'devnbb_bundle' => true,
                '_bundle_id' => $bundle_id,
                '_bundle_discount_type' => $discount_type,
                '_bundle_discount_amount' => $discount_amount,
                '_bundle_group_label' => $bundle_label,
            );

            $added_to_cart = WC()->cart->add_to_cart( $product_id, $qty, $variation_id, array(), $cart_item_data );
            if ( $added_to_cart ) {
                $added[] = array( 'product_id' => $product_id, 'variation_id' => $variation_id, 'quantity' => $qty );
            } else {
                $errors[] = sprintf( __( 'Could not add product %d to cart', 'devnajmus-bundle-builder' ), $product_id );
            }
        }

        if ( empty( $added ) ) {
            wp_send_json_error( array( 'message' => __( 'No items were added to the cart', 'devnajmus-bundle-builder' ), 'errors' => $errors ) );
        }

        $cart_url = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/cart/' );

        wp_send_json_success( array( 'added' => $added, 'errors' => $errors, 'redirect_to' => $cart_url ) );
    }

    public function maybe_attach_bundle_cart_item_data( $cart_item_data, $product_id, $variation_id ) {
        if ( isset( $cart_item_data['devnbb_bundle'] ) && $cart_item_data['devnbb_bundle'] ) {
            $cart_item_data['_bundle_id'] = isset( $cart_item_data['_bundle_id'] ) ? sanitize_text_field( $cart_item_data['_bundle_id'] ) : wp_generate_uuid4();
            $cart_item_data['_bundle_discount_type'] = isset( $cart_item_data['_bundle_discount_type'] ) ? sanitize_text_field( $cart_item_data['_bundle_discount_type'] ) : '';
            $cart_item_data['_bundle_discount_amount'] = isset( $cart_item_data['_bundle_discount_amount'] ) ? sanitize_text_field( $cart_item_data['_bundle_discount_amount'] ) : '';
            $cart_item_data['_bundle_group_label'] = isset( $cart_item_data['_bundle_group_label'] ) ? sanitize_text_field( $cart_item_data['_bundle_group_label'] ) : __( 'Bundle Deal', 'devnajmus-bundle-builder' );
        }
        return $cart_item_data;
    }

    public function apply_bundle_prices( $cart ) {
        if ( is_admin() && ! defined( 'DOING_AJAX' ) ) {
            return;
        }

        foreach ( $cart->get_cart() as $cart_item_key => $cart_item ) {
            if ( empty( $cart_item['devnbb_bundle'] ) ) {
                continue;
            }

            $product_id = isset( $cart_item['product_id'] ) ? intval( $cart_item['product_id'] ) : 0;
            $variation_id = isset( $cart_item['variation_id'] ) ? intval( $cart_item['variation_id'] ) : 0;
            $qty = isset( $cart_item['quantity'] ) ? intval( $cart_item['quantity'] ) : 1;

            if ( class_exists( 'DevNajmus_Bundle_Price_Calculator' ) ) {
                $pd = DevNajmus_Bundle_Price_Calculator::price_details( $product_id, $qty, $variation_id ?: null );
                if ( is_array( $pd ) && isset( $pd['bundle_price'] ) ) {
                    $per_item_price = 0;
                    if ( $qty > 0 ) {
                        $per_item_price = round( (float) $pd['bundle_price'] / $qty, wc_get_price_decimals() );
                    }
                    $per_item_price = max( 0, $per_item_price );
                    if ( isset( $cart_item['data'] ) && is_object( $cart_item['data'] ) ) {
                        $cart_item['data']->set_price( $per_item_price );
                    }
                }
            }
        }
    }

    public function display_bundle_item_data( $item_data, $cart_item ) {
        if ( empty( $cart_item['devnbb_bundle'] ) ) {
            return $item_data;
        }

        $label = isset( $cart_item['_bundle_group_label'] ) ? $cart_item['_bundle_group_label'] : __( 'Bundle Deal', 'devnajmus-bundle-builder' );
        $value = '';
        if ( isset( $cart_item['_bundle_discount_amount'] ) && $cart_item['_bundle_discount_amount'] !== '' ) {
            $value = (string) $cart_item['_bundle_discount_amount'];
            if ( isset( $cart_item['_bundle_discount_type'] ) && $cart_item['_bundle_discount_type'] === 'percentage' ) {
                $value .= ' %';
            } else {
                $value = wc_price( floatval( $cart_item['_bundle_discount_amount'] ) );
            }
        }

        $item_data[] = array(
            'key'   => $label,
            'value' => $value ?: __( 'Bundle item', 'devnajmus-bundle-builder' ),
        );

        return $item_data;
    }

    /**
     * Group bundle items in cart table by bundle id and add a header for the first item in the group.
     */
    public function maybe_group_bundle_cart_item_name( $product_name, $cart_item, $cart_item_key ) {
        if ( empty( $cart_item['devnbb_bundle'] ) ) {
            return $product_name;
        }

        $bundle_id = isset( $cart_item['_bundle_id'] ) ? sanitize_text_field( $cart_item['_bundle_id'] ) : '';
        $bundle_label = isset( $cart_item['_bundle_group_label'] ) ? $cart_item['_bundle_group_label'] : __( 'Bundle Deal', 'devnajmus-bundle-builder' );

        static $seen = array();
        $out = '';

        if ( $bundle_id && ! in_array( $bundle_id, $seen, true ) ) {
            // first item for this bundle - output a header
            $seen[] = $bundle_id;
            $out .= '<div class="devnbb-bundle-group-header">' . esc_html( $bundle_label ) . '</div>';
        }

        // wrap item name for visual grouping/indent
        $out .= '<div class="devnbb-bundle-item">' . $product_name . '</div>';
        return $out;
    }

    /**
     * Compute and display total savings from bundle items in the cart totals area (display only).
     */
    public function display_bundle_savings_total() {
        if ( ! function_exists( 'WC' ) ) {
            return;
        }
        $cart = WC()->cart;
        if ( ! $cart ) {
            return;
        }

        $total_savings = 0;
        foreach ( $cart->get_cart() as $cart_item_key => $cart_item ) {
            if ( empty( $cart_item['devnbb_bundle'] ) ) {
                continue;
            }
            $product_id = isset( $cart_item['product_id'] ) ? intval( $cart_item['product_id'] ) : 0;
            $variation_id = isset( $cart_item['variation_id'] ) ? intval( $cart_item['variation_id'] ) : 0;
            $qty = isset( $cart_item['quantity'] ) ? intval( $cart_item['quantity'] ) : 1;

            if ( class_exists( 'DevNajmus_Bundle_Price_Calculator' ) ) {
                $pd = DevNajmus_Bundle_Price_Calculator::price_details( $product_id, $qty, $variation_id ?: null );
                if ( is_array( $pd ) && isset( $pd['original_price'] ) && isset( $pd['bundle_price'] ) ) {
                    $total_savings += max( 0, floatval( $pd['original_price'] ) - floatval( $pd['bundle_price'] ) );
                }
            } else {
                // fallback: attempt to compute from discount meta
                $orig = 0;
                if ( isset( $cart_item['data'] ) && is_object( $cart_item['data'] ) ) {
                    $orig = floatval( wc_get_price_to_display( $cart_item['data'], array( 'price' => $cart_item['data']->get_regular_price() ) ) ) * $qty;
                }
                $current = floatval( $cart_item['line_total'] ?? 0 );
                $total_savings += max( 0, $orig - $current );
            }
        }

        if ( $total_savings > 0 ) {
            echo '<tr class="order-total devnbb-bundle-savings"><th>' . esc_html__( 'Bundle Savings', 'devnajmus-bundle-builder' ) . '</th><td><span class="amount" style="color:#2ea02e;">-' . wc_price( $total_savings ) . '</span></td></tr>';
        }
    }

    /**
     * Persist bundle metadata from cart item into order line items during checkout.
     */
    public function save_bundle_meta_to_order( $item, $cart_item_key, $values, $order ) {
        if ( empty( $values['devnbb_bundle'] ) ) {
            return;
        }

        // transfer core bundle meta
        if ( isset( $values['_bundle_id'] ) ) {
            $item->add_meta_data( '_bundle_id', sanitize_text_field( $values['_bundle_id'] ), true );
        }
        if ( isset( $values['_bundle_discount_type'] ) ) {
            $item->add_meta_data( '_bundle_discount_type', sanitize_text_field( $values['_bundle_discount_type'] ), true );
        }
        if ( isset( $values['_bundle_discount_amount'] ) ) {
            $item->add_meta_data( '_bundle_discount_amount', sanitize_text_field( $values['_bundle_discount_amount'] ), true );
        }
        if ( isset( $values['_bundle_group_label'] ) ) {
            $item->add_meta_data( '_bundle_group_label', sanitize_text_field( $values['_bundle_group_label'] ), true );
            // also add a friendly meta key for admins/customers
            $item->add_meta_data( __( 'Bundle Group', 'devnajmus-bundle-builder' ), sanitize_text_field( $values['_bundle_group_label'] ), true );
        }
    }

    /**
     * Format order item meta keys for display in orders (make _bundle_* friendlier).
     */
    public function format_order_item_meta_key( $display_key, $meta, $item ) {
        if ( is_string( $display_key ) ) {
            if ( '_bundle_group_label' === $display_key ) {
                return __( 'Bundle Group', 'devnajmus-bundle-builder' );
            }
            if ( '_bundle_discount_amount' === $display_key ) {
                return __( 'Bundle Discount', 'devnajmus-bundle-builder' );
            }
            if ( '_bundle_discount_type' === $display_key ) {
                return __( 'Bundle Discount Type', 'devnajmus-bundle-builder' );
            }
        }
        return $display_key;
    }

    public function maybe_enqueue_assets() {
        global $post;
        if ( is_a( $post, 'WP_Post' ) && has_shortcode( $post->post_content, 'devnbb_bundle' ) ) {
            $this->enqueue_frontend_assets();
        }
    }

    public function enqueue_frontend_assets() {
        $suffix = ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) ? '' : '.min';
        $ver = DEVNBB_VERSION;

        wp_enqueue_style( 'devnbb-frontend', DEVNBB_PLUGIN_URL . 'assets/css/frontend' . $suffix . '.css', array(), $ver );
        wp_enqueue_script( 'devnbb-frontend', DEVNBB_PLUGIN_URL . 'assets/js/frontend' . $suffix . '.js', array( 'jquery' ), $ver, true );

        wp_enqueue_style( 'devnbb-bundle', DEVNBB_PLUGIN_URL . 'assets/css/bundle' . $suffix . '.css', array(), $ver );
        // enqueue comprehensive bundle stylesheet
        wp_enqueue_style( 'devnbb-builder', DEVNBB_PLUGIN_URL . 'assets/css/devnajmus-bundle-builder' . $suffix . '.css', array(), $ver );
        wp_enqueue_script( 'devnbb-bundle', DEVNBB_PLUGIN_URL . 'assets/js/bundle' . $suffix . '.js', array( 'jquery' ), $ver, true );

        // FIX: Use correct option keys
        $opts = get_option( 'devnbb_options', array() );
        wp_localize_script( 'devnbb-bundle', 'devnbb', array(
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'devnbb' ),
            'version'  => $ver,
            'animation_enabled' => isset( $opts['animation_enabled'] ) ? (bool) $opts['animation_enabled'] : true,
            'animation_type'    => isset( $opts['animation_type'] ) ? $opts['animation_type'] : 'fly',
            'animation_duration'=> isset( $opts['animation_duration'] ) ? intval( $opts['animation_duration'] ) : 700,
            'variation_multi'   => isset( $opts['variation_multi'] ) ? (bool) $opts['variation_multi'] : true,
            // FIX: Pass correct global limits to JavaScript
            'min_items'         => isset( $opts['global_min_items'] ) ? absint( $opts['global_min_items'] ) : 0,
            'max_items'         => isset( $opts['global_max_items'] ) ? absint( $opts['global_max_items'] ) : 0,
            'min_message'       => isset( $opts['min_message'] ) ? wp_kses_post( $opts['min_message'] ) : '',
            'max_message'       => isset( $opts['max_message'] ) ? wp_kses_post( $opts['max_message'] ) : '',
            'stock_message'     => isset( $opts['stock_message'] ) ? wp_kses_post( $opts['stock_message'] ) : '',
            // availability settings
            'allow_oos_items'   => ! empty( $opts['allow_oos_items'] ) ? true : false,
            'allow_backorders'  => ! empty( $opts['allow_backorders'] ) ? true : false,
            'cart_url' => function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/cart/' ),
        ) );

        // Inject CSS variables and settings-driven styles inline (sanitized)
        $primary = sanitize_hex_color( $opts['primary_color'] ?? '#007cba' ) ?: '#007cba';
        $accent = sanitize_hex_color( $opts['accent_color'] ?? '#222222' ) ?: '#222222';
        $button = sanitize_hex_color( $opts['button_color'] ?? $primary ) ?: $primary;
        $offer = sanitize_hex_color( $opts['offer_price_color'] ?? '#d54e21' ) ?: '#d54e21';
        $savings = sanitize_hex_color( $opts['savings_text_color'] ?? '#008000' ) ?: '#008000';
        $radius = isset( $opts['card_radius'] ) ? intval( $opts['card_radius'] ) . 'px' : '6px';

        $inline_css = ':root{ --devnbb-primary:' . esc_attr( $primary ) . '; --devnbb-accent:' . esc_attr( $accent ) . '; --devnbb-button:' . esc_attr( $button ) . '; --devnbb-offer:' . esc_attr( $offer ) . '; --devnbb-savings:' . esc_attr( $savings ) . '; --devnbb-radius:' . esc_attr( $radius ) . '; }';
        wp_add_inline_style( 'devnbb-builder', $inline_css );
    }

    /**
     * Helper: check product stock and return availability info
     * @param int $product_id
     * @param int $quantity
     * @param int|null $variation_id
     * @return array { available:bool, stock:int|null, backorders:bool }
     */
    public function check_product_stock( $product_id, $quantity = 1, $variation_id = null ) {
        $pid = $variation_id ? absint( $variation_id ) : absint( $product_id );
        $product = wc_get_product( $pid );
        if ( ! $product ) {
            return array( 'available' => false, 'stock' => null, 'backorders' => false );
        }

        $managing = $product->managing_stock();
        $stock_qty = $managing ? $product->get_stock_quantity() : null;
        $backorders = method_exists( $product, 'get_backorders' ) && $product->get_backorders() !== 'no';

        if ( $managing ) {
            if ( $stock_qty === null ) {
                // unknown stock treated as available
                return array( 'available' => true, 'stock' => null, 'backorders' => $backorders );
            }
            if ( $quantity > $stock_qty && ! $backorders ) {
                return array( 'available' => false, 'stock' => intval( $stock_qty ), 'backorders' => $backorders );
            }
        }

        return array( 'available' => true, 'stock' => $stock_qty, 'backorders' => $backorders );
    }
}