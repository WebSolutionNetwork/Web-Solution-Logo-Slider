<?php
defined( 'ABSPATH' ) || exit;

class WSLS {

    /**
     * Run the plugin: load admin & public classes, hooks, shortcode.
     */
    public function run() {

        // Load admin & public code.
        require_once WSLS_PLUGIN_DIR . 'admin/class-logo-slider-admin.php';
        require_once WSLS_PLUGIN_DIR . 'public/class-logo-slider-public.php';

        $admin  = new WSLS_Admin();
        $public = new WSLS_Public();

        // Admin hooks.
        add_action( 'admin_menu', [ $admin, 'add_menu' ] );
        add_action( 'admin_init', [ $admin, 'register_settings' ] );
        add_action( 'admin_enqueue_scripts', [ $admin, 'enqueue_scripts' ] );

        // Frontend hooks.
        add_action( 'wp_enqueue_scripts', [ $public, 'enqueue_assets' ] );

        // Shortcodes: documented shortcode plus prefixed alias for compatibility.
        add_shortcode( 'logo_slider', [ $public, 'render_slider' ] );
        add_shortcode( 'wsls_slider', [ $public, 'render_slider' ] );
    }
}
