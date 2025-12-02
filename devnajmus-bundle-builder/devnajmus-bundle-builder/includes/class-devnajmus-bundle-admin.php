<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class DevNajmus_Bundle_Admin {
    /**
     * The admin page hook suffix
     *
     * @var string
     */
    private $page_hook = '';

    public function __construct() {
        add_action( 'admin_menu', array( $this, 'register_menu' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'admin_enqueue' ) );
        // Product meta box hooks
        add_action( 'add_meta_boxes', array( $this, 'register_meta_box' ) );
        add_action( 'save_post_product', array( $this, 'save_meta_box' ), 10, 2 );
        // Variation fields
        add_action( 'woocommerce_product_after_variable_attributes', array( $this, 'render_variation_fields' ), 10, 3 );
        add_action( 'woocommerce_save_product_variation', array( $this, 'save_variation_fields' ), 10, 2 );
        add_filter( 'redirect_post_location', array( $this, 'maybe_add_admin_notice_query_var' ), 10, 2 );
        add_action( 'admin_notices', array( $this, 'display_admin_notices' ) );
    }

    public function register_menu() {
        $capability = 'manage_woocommerce';
        $this->page_hook = add_menu_page(
            __( 'Bundle Builder', 'devnajmus-bundle-builder' ),
            __( 'Bundle Builder', 'devnajmus-bundle-builder' ),
            $capability,
            'devnbb_bundle_builder',
            array( $this, 'render_admin_page' ),
            'dashicons-products'
        );
    }

    public function render_admin_page() {
        // Show a short notice and provide a quick toggle for the variation_multi setting
        $opts = get_option( 'devnbb_options', array() );
        $variation_multi = isset( $opts['variation_multi'] ) ? $opts['variation_multi'] : '1';

        echo '<div class="wrap"><h1>' . esc_html__( 'DevNajmus Bundle Builder', 'devnajmus-bundle-builder' ) . '</h1>';
        echo '<div class="notice notice-info"><p>';
        printf(
            esc_html__( 'Main settings are available at %s.', 'devnajmus-bundle-builder' ),
            '<a href="' . esc_url( admin_url( 'admin.php?page=devnbb_settings' ) ) . '">' . esc_html__( 'Bundle Builder Settings', 'devnajmus-bundle-builder' ) . '</a>'
        );
        echo '</p></div>';

        // Quick toggle form that uses the Settings API so it updates the same option array
        echo '<form method="post" action="options.php">';
        // settings_fields() will output the proper nonce and option_group so WP saves via register_setting
        settings_fields( 'devnbb_options' );

        echo '<h2>' . esc_html__( 'Quick Settings', 'devnajmus-bundle-builder' ) . '</h2>';
        echo '<table class="form-table"><tbody>';
        echo '<tr><th scope="row"><label for="variation_multi">' . esc_html__( 'Allow multi-select variations', 'devnajmus-bundle-builder' ) . '</label></th><td>';
        printf( '<input type="checkbox" id="variation_multi" name="devnbb_options[variation_multi]" value="1" %s />', checked( $variation_multi, '1', false ) );
        echo '<p class="description">' . esc_html__( 'When enabled, users can select multiple variations in the modal to add to the bundle.', 'devnajmus-bundle-builder' ) . '</p>';
        echo '</td></tr>';
        echo '</tbody></table>';

        submit_button( __( 'Save Changes', 'devnajmus-bundle-builder' ) );
        echo '</form>';
        echo '</div>';
    }

    public function admin_enqueue( $hook ) {
        // Only enqueue on our plugin page
        if ( $hook !== $this->page_hook ) {
            return;
        }

        $suffix = ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) ? '' : '.min';
        $ver = DEVNBB_VERSION;

        wp_enqueue_style( 'devnbb-admin', DEVNBB_PLUGIN_URL . 'assets/css/admin' . $suffix . '.css', array(), $ver );
        wp_enqueue_script( 'devnbb-admin', DEVNBB_PLUGIN_URL . 'assets/js/admin' . $suffix . '.js', array( 'jquery' ), $ver, true );

        wp_localize_script( 'devnbb-admin', 'devnbb_admin', array(
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'devnbb_admin' ),
            'version'  => $ver,
        ) );
    }

    /**
     * Enqueue assets for product edit screen (meta box)
     */
    public function enqueue_meta_box_assets( $hook ) {
        if ( 'post.php' !== $hook && 'post-new.php' !== $hook ) {
            return;
        }
        $screen = get_current_screen();
        if ( ! $screen || 'product' !== $screen->post_type ) {
            return;
        }

        $suffix = ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) ? '' : '.min';
        $ver = DEVNBB_VERSION;

        // WP color picker
        wp_enqueue_style( 'wp-color-picker' );
        wp_enqueue_script( 'wp-color-picker' );

        wp_enqueue_style( 'devnbb-meta-box', DEVNBB_PLUGIN_URL . 'assets/css/meta-box' . $suffix . '.css', array(), $ver );
        wp_enqueue_script( 'devnbb-meta-box', DEVNBB_PLUGIN_URL . 'assets/js/meta-box' . $suffix . '.js', array( 'jquery', 'wp-color-picker' ), $ver, true );

        wp_localize_script( 'devnbb-meta-box', 'devnbb_meta', array(
            'nonce' => wp_create_nonce( 'devnbb_meta_nonce' ),
        ) );
    }

    /**
     * Register the meta box on product edit screen
     */
    public function register_meta_box() {
        add_meta_box(
            'devnbb_bundle_offer',
            __( 'Bundle Offer', 'devnajmus-bundle-builder' ),
            array( $this, 'render_meta_box' ),
            'product',
            'normal',
            'high'
        );
        // Ensure meta box assets are enqueued on product edit screens
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_meta_box_assets' ) );
    }

    /**
     * Render the meta box HTML
     */
    public function render_meta_box( $post ) {
        wp_nonce_field( 'devnbb_meta_action', 'devnbb_meta_nonce' );

        $enabled = get_post_meta( $post->ID, '_bundle_offer_enabled', true );
        $enabled = $enabled ? '1' : '0';

        $offer_type = get_post_meta( $post->ID, '_bundle_offer_type', true );
        if ( ! in_array( $offer_type, array( 'flat', 'percentage' ), true ) ) {
            $offer_type = 'flat';
        }

        $offer_amount = get_post_meta( $post->ID, '_bundle_offer_amount', true );
        $offer_amount = $offer_amount !== '' ? $offer_amount : '';

        $min_items = get_post_meta( $post->ID, '_bundle_offer_min_items', true );
        $max_items = get_post_meta( $post->ID, '_bundle_offer_max_items', true );

        $show_savings = get_post_meta( $post->ID, '_bundle_offer_show_savings', true ) ? '1' : '0';
        $badge_text = get_post_meta( $post->ID, '_bundle_offer_badge_text', true );
        $badge_color = get_post_meta( $post->ID, '_bundle_offer_badge_color', true );
        $ribbon_style = get_post_meta( $post->ID, '_bundle_offer_ribbon_style', true );

        ?>
        <div class="devnbb-meta-box">
            <p>
                <label for="devnbb_enabled">
                    <input type="checkbox" id="devnbb_enabled" name="devnbb_enabled" value="1" <?php checked( $enabled, '1' ); ?> />
                    <?php esc_html_e( 'Enable Bundle Offer', 'devnajmus-bundle-builder' ); ?>
                </label>
                <span class="description"><?php esc_html_e( 'Toggle to enable bundle pricing for this product.', 'devnajmus-bundle-builder' ); ?></span>
            </p>

            <div class="devnbb-fields" <?php if ( '1' !== $enabled ) echo 'style="display:none;"'; ?>>
                <p>
                    <label for="devnbb_offer_type"><?php esc_html_e( 'Offer Type', 'devnajmus-bundle-builder' ); ?></label><br />
                    <select id="devnbb_offer_type" name="devnbb_offer_type">
                        <option value="flat" <?php selected( $offer_type, 'flat' ); ?>><?php esc_html_e( 'Flat', 'devnajmus-bundle-builder' ); ?></option>
                        <option value="percentage" <?php selected( $offer_type, 'percentage' ); ?>><?php esc_html_e( 'Percentage', 'devnajmus-bundle-builder' ); ?></option>
                    </select>
                    <span class="description"><?php esc_html_e( 'Choose flat amount or percentage off.', 'devnajmus-bundle-builder' ); ?></span>
                </p>

                <p>
                    <label for="devnbb_offer_amount"><?php esc_html_e( 'Offer Amount', 'devnajmus-bundle-builder' ); ?></label><br />
                    <input type="number" step="0.01" min="0" id="devnbb_offer_amount" name="devnbb_offer_amount" value="<?php echo esc_attr( $offer_amount ); ?>" placeholder="0.00" />
                    <span class="description"><?php esc_html_e( 'Enter amount (decimal allowed). For percentage, enter 0-100.', 'devnajmus-bundle-builder' ); ?></span>
                </p>

                <p>
                    <label for="devnbb_min_items"><?php esc_html_e( 'Minimum Items Required', 'devnajmus-bundle-builder' ); ?></label><br />
                    <input type="number" min="0" id="devnbb_min_items" name="devnbb_min_items" value="<?php echo esc_attr( $min_items ); ?>" placeholder="Optional override" />
                    <span class="description"><?php esc_html_e( 'Optional: minimum number of items required to apply the bundle offer.', 'devnajmus-bundle-builder' ); ?></span>
                </p>

                <p>
                    <label for="devnbb_max_items"><?php esc_html_e( 'Maximum Items Allowed', 'devnajmus-bundle-builder' ); ?></label><br />
                    <input type="number" min="0" id="devnbb_max_items" name="devnbb_max_items" value="<?php echo esc_attr( $max_items ); ?>" placeholder="Optional override" />
                    <span class="description"><?php esc_html_e( 'Optional: maximum number of items allowed in the bundle.', 'devnajmus-bundle-builder' ); ?></span>
                </p>

                <p>
                    <label for="devnbb_show_savings">
                        <input type="checkbox" id="devnbb_show_savings" name="devnbb_show_savings" value="1" <?php checked( $show_savings, '1' ); ?> />
                        <?php esc_html_e( 'Show Savings', 'devnajmus-bundle-builder' ); ?>
                    </label>
                    <span class="description"><?php esc_html_e( 'Display savings information on the product page.', 'devnajmus-bundle-builder' ); ?></span>
                </p>

                <p>
                    <label for="devnbb_badge_text"><?php esc_html_e( 'Custom Badge Text', 'devnajmus-bundle-builder' ); ?></label><br />
                    <input type="text" id="devnbb_badge_text" name="devnbb_badge_text" value="<?php echo esc_attr( $badge_text ); ?>" placeholder="e.g. Save 20%" />
                </p>

                <p>
                    <label for="devnbb_badge_color"><?php esc_html_e( 'Badge Color', 'devnajmus-bundle-builder' ); ?></label><br />
                    <input type="text" id="devnbb_badge_color" name="devnbb_badge_color" value="<?php echo esc_attr( $badge_color ); ?>" class="devnbb-color-field" data-default-color="#ff0000" />
                </p>

                <p>
                    <label for="devnbb_ribbon_style"><?php esc_html_e( 'Offer Ribbon Style', 'devnajmus-bundle-builder' ); ?></label><br />
                    <select id="devnbb_ribbon_style" name="devnbb_ribbon_style">
                        <option value="style-1" <?php selected( $ribbon_style, 'style-1' ); ?>><?php esc_html_e( 'Style 1', 'devnajmus-bundle-builder' ); ?></option>
                        <option value="style-2" <?php selected( $ribbon_style, 'style-2' ); ?>><?php esc_html_e( 'Style 2', 'devnajmus-bundle-builder' ); ?></option>
                        <option value="style-3" <?php selected( $ribbon_style, 'style-3' ); ?>><?php esc_html_e( 'Style 3', 'devnajmus-bundle-builder' ); ?></option>
                    </select>
                </p>
            </div>
        </div>
        <style>
            .devnbb-meta-box .description{display:block;color:#666;margin-top:4px}
            .devnbb-meta-box input[type="number"], .devnbb-meta-box input[type="text"], .devnbb-meta-box select{max-width:320px}
            @media(max-width:600px){.devnbb-meta-box input[type="number"], .devnbb-meta-box input[type="text"], .devnbb-meta-box select{width:100%;}}
        </style>
        <?php
    }

    /**
     * Save meta box data for products
     */
    public function save_meta_box( $post_id, $post ) {
        // Verify nonce
        if ( ! isset( $_POST['devnbb_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['devnbb_meta_nonce'] ) ), 'devnbb_meta_action' ) ) {
            return;
        }

        // Check autosave
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }

        // Check permissions
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }

        $errors = array();

        // Enabled
        $enabled = isset( $_POST['devnbb_enabled'] ) ? '1' : '0';
        update_post_meta( $post_id, '_bundle_offer_enabled', $enabled );

        // Offer type
        $offer_type = isset( $_POST['devnbb_offer_type'] ) ? sanitize_text_field( wp_unslash( $_POST['devnbb_offer_type'] ) ) : 'flat';
        if ( ! in_array( $offer_type, array( 'flat', 'percentage' ), true ) ) {
            $offer_type = 'flat';
        }
        update_post_meta( $post_id, '_bundle_offer_type', $offer_type );

        // Amount
        $offer_amount = isset( $_POST['devnbb_offer_amount'] ) ? floatval( wp_unslash( $_POST['devnbb_offer_amount'] ) ) : 0;
        if ( 'percentage' === $offer_type ) {
            if ( $offer_amount < 0 || $offer_amount > 100 ) {
                $errors[] = __( 'Percentage offer must be between 0 and 100.', 'devnajmus-bundle-builder' );
            }
        } else {
            if ( $offer_amount < 0 ) {
                $errors[] = __( 'Offer amount must be 0 or greater.', 'devnajmus-bundle-builder' );
            }
        }
        update_post_meta( $post_id, '_bundle_offer_amount', $offer_amount );

        // Min items
        $min_items = isset( $_POST['devnbb_min_items'] ) ? absint( wp_unslash( $_POST['devnbb_min_items'] ) ) : '';
        update_post_meta( $post_id, '_bundle_offer_min_items', $min_items );

        // Max items
        $max_items = isset( $_POST['devnbb_max_items'] ) ? absint( wp_unslash( $_POST['devnbb_max_items'] ) ) : '';
        update_post_meta( $post_id, '_bundle_offer_max_items', $max_items );

        // Show savings
        $show_savings = isset( $_POST['devnbb_show_savings'] ) ? '1' : '0';
        update_post_meta( $post_id, '_bundle_offer_show_savings', $show_savings );

        // Badge text
        $badge_text = isset( $_POST['devnbb_badge_text'] ) ? sanitize_text_field( wp_unslash( $_POST['devnbb_badge_text'] ) ) : '';
        update_post_meta( $post_id, '_bundle_offer_badge_text', $badge_text );

        // Badge color
        $badge_color = isset( $_POST['devnbb_badge_color'] ) ? sanitize_hex_color( wp_unslash( $_POST['devnbb_badge_color'] ) ) : '';
        if ( $badge_color === null ) {
            $badge_color = '';
        }
        update_post_meta( $post_id, '_bundle_offer_badge_color', $badge_color );

        // Ribbon style
        $ribbon_style = isset( $_POST['devnbb_ribbon_style'] ) ? sanitize_text_field( wp_unslash( $_POST['devnbb_ribbon_style'] ) ) : 'style-1';
        update_post_meta( $post_id, '_bundle_offer_ribbon_style', $ribbon_style );

        // Attach errors to redirect
        if ( ! empty( $errors ) ) {
            // Store errors in transient keyed by post and user
            $key = 'devnbb_errors_' . get_current_user_id() . '_' . $post_id;
            set_transient( $key, $errors, 30 );
            // Add query var via redirect_post_location filter (handled separately)
            add_filter( 'redirect_post_location', function( $location ) use ( $post_id ) {
                return add_query_arg( 'devnbb_meta_error', '1', $location );
            } );
        } else {
            add_filter( 'redirect_post_location', function( $location ) use ( $post_id ) {
                return add_query_arg( 'devnbb_meta_saved', '1', $location );
            } );
        }
    }

    /**
     * Add query var for later admin notice retrieval
     */
    public function maybe_add_admin_notice_query_var( $location, $post_id ) {
        return $location;
    }

    /**
     * Display admin notices based on transient errors or success flag
     */
    public function display_admin_notices() {
        if ( isset( $_GET['devnbb_meta_error'] ) ) {
            $post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
            $key = 'devnbb_errors_' . get_current_user_id() . '_' . $post_id;
            $errors = get_transient( $key );
            if ( $errors ) {
                echo '<div class="notice notice-error"><p>' . esc_html__( 'There were problems saving the Bundle Offer settings:', 'devnajmus-bundle-builder' ) . '</p><ul>';
                foreach ( $errors as $err ) {
                    echo '<li>' . esc_html( $err ) . '</li>';
                }
                echo '</ul></div>';
                delete_transient( $key );
            }
        }

        if ( isset( $_GET['devnbb_meta_saved'] ) ) {
            echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Bundle Offer settings saved.', 'devnajmus-bundle-builder' ) . '</p></div>';
        }
    }

    /**
     * Render fields for each variation in the variations panel
     *
     * @param int $loop
     * @param array $variation_data
     * @param WP_Post $variation
     */
    public function render_variation_fields( $loop, $variation_data, $variation ) {
        $variation_id = $variation->ID;

        $enabled = get_post_meta( $variation_id, '_bundle_offer_enabled', true ) ? '1' : '0';
        $offer_type = get_post_meta( $variation_id, '_bundle_offer_type', true );
        if ( ! in_array( $offer_type, array( 'flat', 'percentage' ), true ) ) {
            $offer_type = 'flat';
        }
        $offer_amount = get_post_meta( $variation_id, '_bundle_offer_amount', true );
        $min_items = get_post_meta( $variation_id, '_bundle_offer_min_items', true );
        $max_items = get_post_meta( $variation_id, '_bundle_offer_max_items', true );
        $show_savings = get_post_meta( $variation_id, '_bundle_offer_show_savings', true ) ? '1' : '0';
        $badge_text = get_post_meta( $variation_id, '_bundle_offer_badge_text', true );
        $badge_color = get_post_meta( $variation_id, '_bundle_offer_badge_color', true );
        $ribbon_style = get_post_meta( $variation_id, '_bundle_offer_ribbon_style', true );

        // output variation fields using table rows consistent with WooCommerce variation layout
        ?>
        <div class="devnbb-variation-fields" style="margin-top:8px;">
            <p class="form-row form-row-full">
                <label>
                    <input type="checkbox" class="variable_devnbb_enabled" name="variable_bundle_offer_enabled[<?php echo esc_attr( $loop ); ?>]" value="1" <?php checked( $enabled, '1' ); ?> />
                    <?php esc_html_e( 'Enable Bundle Offer', 'devnajmus-bundle-builder' ); ?>
                </label>
            </p>
            <div class="variable_devnbb_fields" <?php if ( '1' !== $enabled ) echo 'style="display:none;"'; ?>>
                <p class="form-row form-row-first">
                    <label><?php esc_html_e( 'Offer Type', 'devnajmus-bundle-builder' ); ?></label>
                    <select name="variable_bundle_offer_type[<?php echo esc_attr( $loop ); ?>]">
                        <option value="flat" <?php selected( $offer_type, 'flat' ); ?>><?php esc_html_e( 'Flat', 'devnajmus-bundle-builder' ); ?></option>
                        <option value="percentage" <?php selected( $offer_type, 'percentage' ); ?>><?php esc_html_e( 'Percentage', 'devnajmus-bundle-builder' ); ?></option>
                    </select>
                </p>
                <p class="form-row form-row-last">
                    <label><?php esc_html_e( 'Offer Amount', 'devnajmus-bundle-builder' ); ?></label>
                    <input type="number" step="0.01" min="0" name="variable_bundle_offer_amount[<?php echo esc_attr( $loop ); ?>]" value="<?php echo esc_attr( $offer_amount ); ?>" placeholder="0.00" />
                </p>
                <p class="form-row form-row-first">
                    <label><?php esc_html_e( 'Min Items', 'devnajmus-bundle-builder' ); ?></label>
                    <input type="number" min="0" name="variable_bundle_min_items[<?php echo esc_attr( $loop ); ?>]" value="<?php echo esc_attr( $min_items ); ?>" />
                </p>
                <p class="form-row form-row-last">
                    <label><?php esc_html_e( 'Max Items', 'devnajmus-bundle-builder' ); ?></label>
                    <input type="number" min="0" name="variable_bundle_max_items[<?php echo esc_attr( $loop ); ?>]" value="<?php echo esc_attr( $max_items ); ?>" />
                </p>
                <p class="form-row form-row-first">
                    <label>
                        <input type="checkbox" name="variable_bundle_show_savings[<?php echo esc_attr( $loop ); ?>]" value="1" <?php checked( $show_savings, '1' ); ?> /> <?php esc_html_e( 'Show Savings', 'devnajmus-bundle-builder' ); ?>
                    </label>
                </p>
                <p class="form-row form-row-last">
                    <label><?php esc_html_e( 'Badge Text', 'devnajmus-bundle-builder' ); ?></label>
                    <input type="text" name="variable_bundle_badge_text[<?php echo esc_attr( $loop ); ?>]" value="<?php echo esc_attr( $badge_text ); ?>" />
                </p>
                <p class="form-row form-row-first">
                    <label><?php esc_html_e( 'Badge Color', 'devnajmus-bundle-builder' ); ?></label>
                    <input type="text" class="devnbb-color-field variable_devnbb_color" name="variable_bundle_badge_color[<?php echo esc_attr( $loop ); ?>]" value="<?php echo esc_attr( $badge_color ); ?>" />
                </p>
                <p class="form-row form-row-last">
                    <label><?php esc_html_e( 'Ribbon Style', 'devnajmus-bundle-builder' ); ?></label>
                    <select name="variable_bundle_ribbon_style[<?php echo esc_attr( $loop ); ?>]">
                        <option value="style-1" <?php selected( $ribbon_style, 'style-1' ); ?>><?php esc_html_e( 'Style 1', 'devnajmus-bundle-builder' ); ?></option>
                        <option value="style-2" <?php selected( $ribbon_style, 'style-2' ); ?>><?php esc_html_e( 'Style 2', 'devnajmus-bundle-builder' ); ?></option>
                        <option value="style-3" <?php selected( $ribbon_style, 'style-3' ); ?>><?php esc_html_e( 'Style 3', 'devnajmus-bundle-builder' ); ?></option>
                    </select>
                </p>
            </div>
        </div>
        <?php
    }

    /**
     * Save variation fields
     *
     * @param int $variation_id
     * @param int $i
     */
    public function save_variation_fields( $variation_id, $i ) {
        // Enabled
        $enabled = isset( $_POST['variable_bundle_offer_enabled'][ $i ] ) ? '1' : '0';
        update_post_meta( $variation_id, '_bundle_offer_enabled', $enabled );

        $offer_type = isset( $_POST['variable_bundle_offer_type'][ $i ] ) ? sanitize_text_field( wp_unslash( $_POST['variable_bundle_offer_type'][ $i ] ) ) : 'flat';
        if ( ! in_array( $offer_type, array( 'flat', 'percentage' ), true ) ) {
            $offer_type = 'flat';
        }
        update_post_meta( $variation_id, '_bundle_offer_type', $offer_type );

        $offer_amount = isset( $_POST['variable_bundle_offer_amount'][ $i ] ) ? floatval( wp_unslash( $_POST['variable_bundle_offer_amount'][ $i ] ) ) : 0;
        if ( 'percentage' === $offer_type ) {
            if ( $offer_amount < 0 || $offer_amount > 100 ) {
                // store but do not block save
                $offer_amount = max( 0, min( 100, $offer_amount ) );
            }
        } else {
            if ( $offer_amount < 0 ) {
                $offer_amount = 0;
            }
        }
        update_post_meta( $variation_id, '_bundle_offer_amount', $offer_amount );

        $min_items = isset( $_POST['variable_bundle_min_items'][ $i ] ) ? absint( wp_unslash( $_POST['variable_bundle_min_items'][ $i ] ) ) : '';
        update_post_meta( $variation_id, '_bundle_offer_min_items', $min_items );

        $max_items = isset( $_POST['variable_bundle_max_items'][ $i ] ) ? absint( wp_unslash( $_POST['variable_bundle_max_items'][ $i ] ) ) : '';
        update_post_meta( $variation_id, '_bundle_offer_max_items', $max_items );

        $show_savings = isset( $_POST['variable_bundle_show_savings'][ $i ] ) ? '1' : '0';
        update_post_meta( $variation_id, '_bundle_offer_show_savings', $show_savings );

        $badge_text = isset( $_POST['variable_bundle_badge_text'][ $i ] ) ? sanitize_text_field( wp_unslash( $_POST['variable_bundle_badge_text'][ $i ] ) ) : '';
        update_post_meta( $variation_id, '_bundle_offer_badge_text', $badge_text );

        $badge_color = isset( $_POST['variable_bundle_badge_color'][ $i ] ) ? sanitize_hex_color( wp_unslash( $_POST['variable_bundle_badge_color'][ $i ] ) ) : '';
        if ( $badge_color === null ) {
            $badge_color = '';
        }
        update_post_meta( $variation_id, '_bundle_offer_badge_color', $badge_color );

        $ribbon_style = isset( $_POST['variable_bundle_ribbon_style'][ $i ] ) ? sanitize_text_field( wp_unslash( $_POST['variable_bundle_ribbon_style'][ $i ] ) ) : 'style-1';
        update_post_meta( $variation_id, '_bundle_offer_ribbon_style', $ribbon_style );
    }
}
