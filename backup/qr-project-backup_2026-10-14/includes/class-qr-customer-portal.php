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
        add_shortcode( 'qr_contact', array( $this, 'render_contact_shortcode' ) );
    }

    public function register_rewrite_rules() {
        add_rewrite_rule( '^customer-login/?$', 'index.php?qr_customer_page=login', 'top' );
        add_rewrite_rule( '^customer-register/?$', 'index.php?qr_customer_page=register', 'top' );
        add_rewrite_rule( '^customer-portal/?$', 'index.php?qr_customer_page=portal', 'top' );
        add_rewrite_rule( '^qr-activate/?$', 'index.php?qr_customer_page=activate', 'top' );
        add_rewrite_rule( '^bundle-activate/?$', 'index.php?qr_customer_page=bundle_activate', 'top' );
        add_rewrite_rule( '^contact-qr/?$', 'index.php?qr_customer_page=contact_qr', 'top' );
        add_rewrite_rule( '^Login/?$', 'index.php?qr_customer_page=login', 'top' );
    }

    public function register_query_vars( $vars ) {
        $vars[] = 'qr_customer_page';
        return $vars;
    }

    public function intercept_wp_login_qr_scans() {
        // Intercept any legacy wp-login.php?qr_id=... hits and forward to uniform scanner router
        if ( isset( $_GET['qr_id'] ) && ! empty( $_GET['qr_id'] ) ) {
            $qr_code = sanitize_text_field( $_GET['qr_id'] );
            setcookie( 'scanned_qr', $qr_code, time() + 3600, '/' );
            wp_redirect( home_url( '/?qr_id=' . $qr_code ) );
            exit;
        }
    }

    public function handle_virtual_template_routing() {
        // Handle Direct QR Scan via ?qr_id=...
        if ( isset( $_GET['qr_id'] ) && ! empty( $_GET['qr_id'] ) ) {
            $qr_code = sanitize_text_field( $_GET['qr_id'] );
            setcookie( 'scanned_qr', $qr_code, time() + 3600, '/' );

            $is_bundle = ( stripos( $qr_code, 'RCCPLB' ) === 0 );

            global $wpdb;
            $table_qrcodes = $wpdb->prefix . 'qrcodes';
            $qr = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table_qrcodes} WHERE unique_code = %s", $qr_code ) );

            $current_user_id = get_current_user_id();
            $is_logged_in    = is_user_logged_in();
            $is_owner        = ( $is_logged_in && $qr && ! empty( $qr->customer_id ) && intval( $qr->customer_id ) === $current_user_id );

            // 1. Master Bundle QR handling
            if ( $is_bundle ) {
                if ( $qr && $qr->status === 'activated' ) {
                    if ( $is_owner ) {
                        wp_redirect( home_url( '/customer-portal/' ) );
                        exit;
                    }
                }
                if ( $is_logged_in ) {
                    self::load_template( 'bundle-activate.php' );
                } else {
                    self::load_template( 'customer-login.php' );
                }
                exit;
            }

            // 2. Individual Item QR handling
            if ( $qr ) {
                // If the QR code is active
                if ( $qr->status === 'activated' ) {
                    if ( ! $is_owner ) {
                        // Logged-out user, or logged-in user other than the owner -> Contact QR Page!
                        self::load_template( 'contact-qr.php' );
                        exit;
                    } else {
                        // Owner scanned their own active QR
                        if ( empty( $qr->inventory_name ) ) {
                            // Pending item & photographs mapping
                            self::load_template( 'qr-activate.php' );
                            exit;
                        } else {
                            // Already mapped: redirect owner to customer portal
                            wp_redirect( home_url( '/customer-portal/' ) );
                            exit;
                        }
                    }
                }

                // If the QR code is suspended
                if ( $qr->status === 'suspended' ) {
                    if ( ! $is_owner ) {
                        // Non-owners see suspended contact notice
                        self::load_template( 'contact-qr.php' );
                        exit;
                    } else {
                        // Owner goes to portal to manage/reactivate
                        wp_redirect( home_url( '/customer-portal/' ) );
                        exit;
                    }
                }
            }

            // 2.5 Bundle Pack Guard: Child QRs cannot be activated until the Master Bundle is activated!
            if ( $qr && ! empty( $qr->bundle_code ) && empty( $qr->is_bundle ) ) {
                $master_bundle = $wpdb->get_row( $wpdb->prepare(
                    "SELECT * FROM {$table_qrcodes} WHERE unique_code = %s AND is_bundle = 1",
                    $qr->bundle_code
                ) );

                // If master bundle is NOT activated or has no customer, lock child QR and route to Master Bundle activation
                if ( ! $master_bundle || $master_bundle->status !== 'activated' || empty( $master_bundle->customer_id ) ) {
                    setcookie( 'scanned_qr', $qr->bundle_code, time() + 3600, '/' );
                    if ( $is_logged_in ) {
                        wp_redirect( home_url( '/bundle-activate/?bundle_id=' . $qr->bundle_code ) );
                    } else {
                        wp_redirect( home_url( '/customer-login/?qr_id=' . $qr->bundle_code ) );
                    }
                    exit;
                }
            }

            // 3. New / Unactivated Standalone QR (status = 'generated')
            if ( $is_logged_in ) {
                self::load_template( 'qr-activate.php' );
            } else {
                self::load_template( 'customer-login.php' );
            }
            exit;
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
            } elseif ( preg_match( '/^bundle-activate$/i', $request_uri ) ) {
                $page = 'bundle_activate';
            } elseif ( preg_match( '/^contact-qr$/i', $request_uri ) ) {
                $page = 'contact_qr';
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
        } elseif ( $page === 'bundle_activate' ) {
            self::load_template( 'bundle-activate.php' );
            exit;
        } elseif ( $page === 'contact_qr' ) {
            self::load_template( 'contact-qr.php' );
            exit;
        }
    }

    public static function load_template( $file_name ) {
        $file_path = QR_PROJECT_DIR . 'templates/' . $file_name;
        if ( file_exists( $file_path ) ) {
            include $file_path;
        } else {
            wp_die( 'Template file not found: ' . esc_html( $file_name ) );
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

    public function render_contact_shortcode() {
        ob_start();
        include QR_PROJECT_DIR . 'templates/contact-qr.php';
        return ob_get_clean();
    }
}

new QR_Project_Customer_Portal();
