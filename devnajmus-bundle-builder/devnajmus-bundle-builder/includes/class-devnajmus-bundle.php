<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class DevNajmus_Bundle {
    /**
     * Singleton instance
     *
     * @var DevNajmus_Bundle
     */
    private static $instance = null;

    /**
     * Get instance
     *
     * @return DevNajmus_Bundle
     */
    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
            self::$instance->init_hooks();
        }
        return self::$instance;
    }

    private function __construct() {
    }

    private function init_hooks() {
        // Initialize settings, admin, frontend
        if ( class_exists( 'DevNajmus_Bundle_Settings' ) ) {
            $this->settings = DevNajmus_Bundle_Settings::instance();
        }
        if ( is_admin() && class_exists( 'DevNajmus_Bundle_Admin' ) ) {
            $this->admin = new DevNajmus_Bundle_Admin();
        }
        if ( class_exists( 'DevNajmus_Bundle_Frontend' ) ) {
            $this->frontend = new DevNajmus_Bundle_Frontend();
        }
    }

}
