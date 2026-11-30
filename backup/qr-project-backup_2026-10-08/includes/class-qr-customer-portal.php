<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class QR_Project_Customer_Portal {

    public function __construct() {
        add_action( 'init', array( $this, 'register_rewrite_rules' ) );
        add_filter( 'query_vars', array( $this, 'register_query_vars' ) );
        add_action( 'template_redirect', array( $this, 'handle_virtual_template_routing' ) );
        add_action( 'login_init', array( $this, 'intercept_wp_login_qr_scans' ) );

        // Shortcodes
        add_shortcode( 'qr_customer_login', array( $this, 'render_login_shortcode' ) );
        add_shortcode( 'qr_customer_register', array( $this, 'render_register_shortcode' ) );
        add_shortcode( 'qr_customer_portal', array( $this, 'render_portal_shortcode' ) );
        add_shortcode( 'qr_activate_code', array( $this, 'render_activate_shortcode' ) );
    }

    public function register_rewrite_rules() {
        add_rewrite_rule( '^customer-login/?$', 'index.php?qr_customer_page=login', 'top' );
        add_rewrite_rule( '^customer-register/?$', 'index.php?qr_customer_page=register', 'top' );
        add_rewrite_rule( '^customer-portal/?$', 'index.php?qr_customer_page=portal', 'top' );
        add_rewrite_rule( '^qr-activate/?$', 'index.php?qr_customer_page=activate', 'top' );
        add_rewrite_rule( '^Login/?$', 'index.php?qr_customer_page=login', 'top' );
    }

    public function register_query_vars( $vars ) {
        $vars[] = 'qr_customer_page';
        return $vars;
    }

    public function intercept_wp_login_qr_scans() {
        // Intercept any legacy wp-login.php?qr_id=... hits and redirect away from wp-login
        if ( isset( $_GET['qr_id'] ) && ! empty( $_GET['qr_id'] ) ) {
            $qr_code = sanitize_text_field( $_GET['qr_id'] );
            setcookie( 'scanned_qr', $qr_code, time() + 3600, '/' );

            if ( is_user_logged_in() ) {
                wp_redirect( home_url( '/qr-activate/?qr_id=' . $qr_code ) );
            } else {
                wp_redirect( home_url( '/customer-login/?qr_id=' . $qr_code ) );
            }
            exit;
        }
    }

    public function handle_virtual_template_routing() {
        // Handle Direct QR Scan via ?qr_id=...
        if ( isset( $_GET['qr_id'] ) && ! empty( $_GET['qr_id'] ) ) {
            $qr_code = sanitize_text_field( $_GET['qr_id'] );
            setcookie( 'scanned_qr', $qr_code, time() + 3600, '/' );

            if ( is_user_logged_in() ) {
                $user = wp_get_current_user();
                if ( in_array( 'qr_customer', (array) $user->roles ) || in_array( 'administrator', (array) $user->roles ) ) {
                    self::load_template( 'qr-activate.php' );
                    exit;
                }
            } else {
                // Not logged in -> Take user to custom customer login page
                self::load_template( 'customer-login.php' );
                exit;
            }
        }

        $page = get_query_var( 'qr_customer_page' );

        if ( ! $page ) {
            $request_uri = trim( $_SERVER['REQUEST_URI'], '/' );
            if ( preg_match( '/^customer-login|^login$/i', $request_uri ) ) {
                $page = 'login';
            } elseif ( preg_match( '/^customer-register$/i', $request_uri ) ) {
                $page = 'register';
            } elseif ( preg_match( '/^customer-portal$/i', $request_uri ) ) {
                $page = 'portal';
            } elseif ( preg_match( '/^qr-activate$/i', $request_uri ) ) {
                $page = 'activate';
            }
        }

        if ( $page === 'login' ) {
            self::load_template( 'customer-login.php' );
            exit;
        } elseif ( $page === 'register' ) {
            self::load_template( 'customer-register.php' );
            exit;
        } elseif ( $page === 'portal' ) {
            self::load_template( 'customer-portal.php' );
            exit;
        } elseif ( $page === 'activate' ) {
            self::load_template( 'qr-activate.php' );
            exit;
        }
    }

    public static function load_template( $file_name ) {
        $file_path = QR_PROJECT_DIR . 'templates/' . $file_name;
        if ( file_exists( $file_path ) ) {
            include $file_path;
        } else {
            wp_die( 'Template file not found.' );
        }
    }

    public function render_login_shortcode() {
        ob_start();
        include QR_PROJECT_DIR . 'templates/customer-login.php';
        return ob_get_clean();
    }

    public function render_register_shortcode() {
        ob_start();
        include QR_PROJECT_DIR . 'templates/customer-register.php';
        return ob_get_clean();
    }

    public function render_portal_shortcode() {
        ob_start();
        include QR_PROJECT_DIR . 'templates/customer-portal.php';
        return ob_get_clean();
    }

    public function render_activate_shortcode() {
        ob_start();
        include QR_PROJECT_DIR . 'templates/qr-activate.php';
        return ob_get_clean();
    }
}

new QR_Project_Customer_Portal();
