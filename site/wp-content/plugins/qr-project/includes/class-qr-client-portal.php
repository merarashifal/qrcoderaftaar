<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class QR_Project_Client_Portal {

    public function __construct() {
        add_action( 'init', array( $this, 'register_rewrite_rules' ) );
        add_filter( 'query_vars', array( $this, 'register_query_vars' ) );
        add_action( 'template_redirect', array( $this, 'handle_virtual_template_routing' ) );
        add_action( 'login_init', array( $this, 'intercept_wp_login_for_clients' ) );
        add_action( 'admin_init', array( $this, 'block_wp_admin_for_clients' ) );

        // Shortcodes
        add_shortcode( 'qr_client_login', array( $this, 'render_login_shortcode' ) );
        add_shortcode( 'qr_client_dashboard', array( $this, 'render_dashboard_shortcode' ) );
    }

    public function register_rewrite_rules() {
        add_rewrite_rule( '^client-login/?$', 'index.php?qr_client_page=login', 'top' );
        add_rewrite_rule( '^client-dashboard/?$', 'index.php?qr_client_page=dashboard', 'top' );
        add_rewrite_rule( '^client-logout/?$', 'index.php?qr_client_page=logout', 'top' );
    }

    public function register_query_vars( $vars ) {
        $vars[] = 'qr_client_page';
        return $vars;
    }

    public function intercept_wp_login_for_clients() {
        if ( is_user_logged_in() ) {
            $user = wp_get_current_user();
            if ( in_array( 'qr_client', (array) $user->roles ) && ! in_array( 'administrator', (array) $user->roles ) ) {
                wp_redirect( home_url( '/client-dashboard/' ) );
                exit;
            }
        }
    }

    public function block_wp_admin_for_clients() {
        if ( defined( 'DOING_AJAX' ) && DOING_AJAX ) {
            return;
        }

        $user = wp_get_current_user();
        if ( isset( $user->roles ) && is_array( $user->roles ) ) {
            if ( in_array( 'qr_client', $user->roles ) && ! in_array( 'administrator', $user->roles ) ) {
                wp_redirect( home_url( '/client-dashboard/' ) );
                exit;
            }
        }
    }

    public function handle_virtual_template_routing() {
        $page = get_query_var( 'qr_client_page' );

        if ( ! $page ) {
            $request_uri = trim( $_SERVER['REQUEST_URI'], '/' );
            if ( preg_match( '/(^|\/)client-login($|\/|\?)/i', $request_uri ) ) {
                $page = 'login';
            } elseif ( preg_match( '/(^|\/)client-dashboard($|\/|\?)/i', $request_uri ) ) {
                $page = 'dashboard';
            } elseif ( preg_match( '/(^|\/)client-logout($|\/|\?)/i', $request_uri ) ) {
                $page = 'logout';
            }
        }

        if ( $page === 'login' ) {
            if ( is_user_logged_in() ) {
                $user = wp_get_current_user();
                if ( in_array( 'qr_client', (array) $user->roles ) || in_array( 'administrator', (array) $user->roles ) ) {
                    wp_redirect( home_url( '/client-dashboard/' ) );
                    exit;
                }
            }
            self::load_template( 'client-login.php' );
            exit;
        } elseif ( $page === 'dashboard' ) {
            if ( ! is_user_logged_in() ) {
                wp_redirect( home_url( '/client-login/' ) );
                exit;
            }
            $user = wp_get_current_user();
            if ( ! in_array( 'qr_client', (array) $user->roles ) && ! in_array( 'administrator', (array) $user->roles ) ) {
                wp_die( 'Access denied. Your account does not have client permissions.', 'Access Denied', array( 'response' => 403 ) );
            }
            self::load_template( 'client-dashboard.php' );
            exit;
        } elseif ( $page === 'logout' ) {
            // Virtual Client Logout: Immediately destroy session, clear cookies, redirect to custom client login
            wp_destroy_current_session();
            wp_clear_auth_cookie();
            wp_set_current_user( 0 );
            wp_redirect( home_url( '/client-login/' ) );
            exit;
        }
    }

    public static function load_template( $file_name ) {
        $file_path = QR_PROJECT_DIR . 'templates/' . $file_name;
        if ( file_exists( $file_path ) ) {
            include $file_path;
        } else {
            wp_die( 'Client Template file not found: ' . esc_html( $file_name ) );
        }
    }

    public function render_login_shortcode() {
        ob_start();
        include QR_PROJECT_DIR . 'templates/client-login.php';
        return ob_get_clean();
    }

    public function render_dashboard_shortcode() {
        ob_start();
        include QR_PROJECT_DIR . 'templates/client-dashboard.php';
        return ob_get_clean();
    }
}

new QR_Project_Client_Portal();
