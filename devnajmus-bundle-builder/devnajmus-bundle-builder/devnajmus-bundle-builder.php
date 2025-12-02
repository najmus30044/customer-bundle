<?php
/**
 * Plugin Name: DevNajmus Bundle Builder
 * Plugin URI:  https://example.com/devnajmus-bundle-builder
 * Description: Foundational plugin scaffold for building WooCommerce product bundles.
 * Version:     0.1.0
 * Author:      DevNajmus
 * Text Domain: devnajmus-bundle-builder
 * Domain Path: /languages
 * Requires at least: 5.0
 * Tested up to: 6.5
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Plugin constants
if ( ! defined( 'DEVNBB_PLUGIN_FILE' ) ) {
    define( 'DEVNBB_PLUGIN_FILE', __FILE__ );
}
if ( ! defined( 'DEVNBB_PLUGIN_DIR' ) ) {
    define( 'DEVNBB_PLUGIN_DIR', plugin_dir_path( DEVNBB_PLUGIN_FILE ) );
}
if ( ! defined( 'DEVNBB_PLUGIN_URL' ) ) {
    define( 'DEVNBB_PLUGIN_URL', plugin_dir_url( DEVNBB_PLUGIN_FILE ) );
}
if ( ! defined( 'DEVNBB_VERSION' ) ) {
    define( 'DEVNBB_VERSION', '0.1.0' );
}

/*
 * Basic autoloader for classes prefixed with `DevNajmus_Bundle_`
 * Converts class name to file name: DevNajmus_Bundle_Admin -> includes/class-devnajmus-bundle-admin.php
 */
spl_autoload_register( 'devnbb_autoload' );
function devnbb_autoload( $class ) {
    $prefix = 'DevNajmus_Bundle_';
    if ( 0 !== strpos( $class, $prefix ) ) {
        return;
    }
    // Map class to includes/class-devnajmus-bundle-<lowercase-suffix>.php
    $suffix = substr( $class, strlen( $prefix ) );
    $file   = 'class-devnajmus-bundle-' . strtolower( str_replace( '_', '-', $suffix ) ) . '.php';
    $path   = DEVNBB_PLUGIN_DIR . 'includes/' . $file;
    if ( file_exists( $path ) ) {
        require_once $path;
    }
}

// Activation/deactivation handlers
register_activation_hook( __FILE__, 'devnbb_activate' );
register_deactivation_hook( __FILE__, 'devnbb_deactivate' );

function devnbb_activate() {
    if ( ! class_exists( 'WooCommerce' ) ) {
        // Prevent activation if WooCommerce is not present
        deactivate_plugins( plugin_basename( __FILE__ ) );
        wp_die( esc_html__( 'DevNajmus Bundle Builder requires WooCommerce to be installed and active.', 'devnajmus-bundle-builder' ) );
    }
    // Activation tasks could go here (option defaults, DB setup)
}

function devnbb_deactivate() {
    // Cleanup tasks if required
}

// Initialize plugin (only if WooCommerce is active)
add_action( 'plugins_loaded', 'devnbb_init' );
function devnbb_init() {
    load_plugin_textdomain( 'devnajmus-bundle-builder', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );

    if ( ! class_exists( 'WooCommerce' ) ) {
        // Show admin notice that WooCommerce is required
        add_action( 'admin_notices', 'devnbb_woocommerce_missing_notice' );
        return;
    }

    // Include core classes (autoloader will also attempt to load them)
    $includes = array(
        'includes/class-devnajmus-bundle.php',
        'includes/class-devnajmus-bundle-admin.php',
        'includes/class-devnajmus-bundle-frontend.php',
        'includes/class-devnajmus-bundle-settings.php',
    );
    foreach ( $includes as $file ) {
        $path = DEVNBB_PLUGIN_DIR . $file;
        if ( file_exists( $path ) ) {
            require_once $path;
        }
    }

    // Boot the plugin
    if ( class_exists( 'DevNajmus_Bundle' ) ) {
        DevNajmus_Bundle::instance();
    }
}

function devnbb_woocommerce_missing_notice() {
    if ( ! current_user_can( 'activate_plugins' ) ) {
        return;
    }
    echo '<div class="notice notice-error"><p>' . esc_html__( 'DevNajmus Bundle Builder requires WooCommerce. Please install and activate WooCommerce.', 'devnajmus-bundle-builder' ) . '</p></div>';
}

// Backwards-compatible global accessor
function DevNajmus_Bundle() {
    if ( class_exists( 'DevNajmus_Bundle' ) ) {
        return DevNajmus_Bundle::instance();
    }
    return null;
}
