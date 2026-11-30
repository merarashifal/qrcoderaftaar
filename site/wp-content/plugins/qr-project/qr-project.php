<?php
/**
 * Plugin Name: QR Project
 * Plugin URI:  https://example.com/qr-project
 * Description: Client, Subscription Plan, QR Code Generation, and End-Customer Portal System.
 * Version:     1.0.0
 * Author:      QR Project Team
 * Text Domain: qr-project
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

define( 'QR_PROJECT_VERSION', '1.0.0' );
define( 'QR_PROJECT_FILE', __FILE__ );
define( 'QR_PROJECT_DIR', plugin_dir_path( __FILE__ ) );
define( 'QR_PROJECT_URL', plugin_dir_url( __FILE__ ) );

// Include required classes
require_once QR_PROJECT_DIR . 'includes/class-qr-db.php';
require_once QR_PROJECT_DIR . 'includes/class-qr-plans.php';
require_once QR_PROJECT_DIR . 'includes/class-qr-clients.php';
require_once QR_PROJECT_DIR . 'includes/class-qr-generator.php';
require_once QR_PROJECT_DIR . 'includes/class-qr-pilot-numbers.php';
require_once QR_PROJECT_DIR . 'includes/class-qr-call-transactions.php';
require_once QR_PROJECT_DIR . 'includes/class-qr-telephony-api.php';
require_once QR_PROJECT_DIR . 'includes/class-qr-admin-menu.php';

// Customer Auth & Portal Classes
require_once QR_PROJECT_DIR . 'includes/class-qr-customer-auth.php';
require_once QR_PROJECT_DIR . 'includes/class-qr-customer-portal.php';

// Client Auth & Portal Classes
require_once QR_PROJECT_DIR . 'includes/class-qr-client-auth.php';
require_once QR_PROJECT_DIR . 'includes/class-qr-client-portal.php';

// Store Payment & Fulfillment
require_once QR_PROJECT_DIR . 'includes/class-qr-payment.php';

// Activation and Deactivation Hooks
register_activation_hook( __FILE__, array( 'QR_Project_DB', 'activate' ) );

// Flush rewrite rules on activation
register_activation_hook( __FILE__, function() {
    QR_Project_DB::activate();
    flush_rewrite_rules();
} );

// Initialize Plugin
function qr_project_init() {
    // Add custom role for clients & customers
    add_role( 'qr_client', __( 'QR Client', 'qr-project' ), array(
        'read' => true,
    ) );
    add_role( 'qr_customer', __( 'QR Customer', 'qr-project' ), array(
        'read' => true,
    ) );

    // Instantiate Pilot Numbers, Call Transactions & Telephony API
    new QR_Project_Pilot_Numbers();
    new QR_Project_Call_Transactions();
    new QR_Project_Telephony_API();
    new QR_Project_Payment();

    // Initialize Admin Interfaces
    if ( is_admin() ) {
        new QR_Project_Admin_Menu();
    }
}
add_action( 'plugins_loaded', 'qr_project_init' );

/**
 * -------------------------------------------------------------------------
 * WHITE-LABEL SECURITY & ROUTING CONTROLLER
 * - Hides WordPress Admin Bar completely for customers & clients
 * - Hides WordPress Admin Bar on all customer/client frontend templates
 * - Strict block on /wp-admin/ for non-administrators
 * - Intercepts wp-login.php so customers/clients never see native WP login
 * - Sanitizes login_url, logout_redirect, and author archives
 * -------------------------------------------------------------------------
 */
function qr_project_configure_security_and_portal_isolation() {

    // 1. Completely Disable WordPress Admin Toolbar for Customers & Clients & on all custom portal templates
    add_filter( 'show_admin_bar', function( $show ) {
        if ( is_user_logged_in() ) {
            $user  = wp_get_current_user();
            $roles = (array) $user->roles;
            // Never show toolbar to customers or clients
            if ( in_array( 'qr_customer', $roles, true ) || in_array( 'qr_client', $roles, true ) ) {
                return false;
            }
            // If user is not an administrator, hide toolbar
            if ( ! in_array( 'administrator', $roles, true ) ) {
                return false;
            }
        }

        // On any of our custom frontend templates, never show the admin toolbar (even if admin is previewing)
        if ( ! is_admin() ) {
            $uri = isset( $_SERVER['REQUEST_URI'] ) ? $_SERVER['REQUEST_URI'] : '';
            if ( preg_match( '/(customer-portal|client-dashboard|customer-login|client-login|customer-register|buy-now|order-qr|qr-activate|bundle-activate|contact-qr|customer-logout|client-logout)/i', $uri ) ) {
                return false;
            }
        }

        return $show;
    }, 999 );

    // 2. Block WP-Admin for Customers & Clients
    add_action( 'admin_init', function() {
        if ( defined( 'DOING_AJAX' ) && DOING_AJAX ) {
            return;
        }

        if ( is_user_logged_in() ) {
            $user  = wp_get_current_user();
            $roles = (array) $user->roles;

            if ( in_array( 'qr_customer', $roles, true ) && ! in_array( 'administrator', $roles, true ) ) {
                wp_redirect( home_url( '/customer-portal/' ) );
                exit;
            }

            if ( in_array( 'qr_client', $roles, true ) && ! in_array( 'administrator', $roles, true ) ) {
                wp_redirect( home_url( '/client-dashboard/' ) );
                exit;
            }
        }
    }, 1 );

    // 3. Intercept wp-login.php & Route Away from Native WP Screens
    add_action( 'login_init', function() {
        // A. Handle Logout Actions FIRST so logout can execute without being blocked
        $action = isset( $_GET['action'] ) ? sanitize_text_field( $_GET['action'] ) : '';
        if ( $action === 'logout' ) {
            return; // Allow core logout to process; logout_redirect filter below handles destination
        }

        // B. If user arrived from logout (wp-login.php?loggedout=true)
        if ( isset( $_GET['loggedout'] ) && $_GET['loggedout'] === 'true' ) {
            $target = ( isset( $_COOKIE['qr_last_portal'] ) && $_COOKIE['qr_last_portal'] === 'client' )
                ? home_url( '/client-login/' )
                : home_url( '/customer-login/' );
            wp_redirect( $target );
            exit;
        }

        // C. If already logged in, redirect directly to their dashboard
        if ( is_user_logged_in() ) {
            $user  = wp_get_current_user();
            $roles = (array) $user->roles;

            if ( in_array( 'qr_customer', $roles, true ) && ! in_array( 'administrator', $roles, true ) ) {
                wp_redirect( home_url( '/customer-portal/' ) );
                exit;
            }

            if ( in_array( 'qr_client', $roles, true ) && ! in_array( 'administrator', $roles, true ) ) {
                wp_redirect( home_url( '/client-dashboard/' ) );
                exit;
            }
        }

        // D. Intercept Native WP Registration & Lost Password
        if ( $action === 'register' ) {
            wp_redirect( home_url( '/customer-register/' ) );
            exit;
        }

        if ( $action === 'lostpassword' || $action === 'retrievepassword' ) {
            wp_redirect( home_url( '/customer-login/' ) );
            exit;
        }

                // Allow POST form submission (actual login credential processing)
        if ( isset( $_SERVER['REQUEST_METHOD'] ) && $_SERVER['REQUEST_METHOD'] === 'POST' ) {
            return;
        }

        // E. General wp-login.php hits (Allow explicit admin bypass with ?admin=1 or ?wp_admin=1)
        if ( ! isset( $_GET['admin'] ) && ! isset( $_GET['wp_admin'] ) ) {
            $redirect_to = isset( $_REQUEST['redirect_to'] ) ? esc_url_raw( $_REQUEST['redirect_to'] ) : '';

            if ( ! empty( $redirect_to ) && strpos( $redirect_to, 'client-' ) !== false ) {
                wp_redirect( home_url( '/client-login/?redirect_to=' . urlencode( $redirect_to ) ) );
                exit;
            }

            // Default all other unauthenticated visits away from native wp-login.php to customer-login
            if ( empty( $redirect_to ) || ( stripos( $redirect_to, 'wp-admin' ) === false && stripos( $redirect_to, 'admin' ) === false ) ) {
                $dest = ! empty( $redirect_to ) ? home_url( '/customer-login/?redirect_to=' . urlencode( $redirect_to ) ) : home_url( '/customer-login/' );
                wp_redirect( $dest );
                exit;
            }
        }
    }, 1 );

    // 4. Filter login_url so WordPress internally routes to customer/client portal
    add_filter( 'login_url', function( $login_url, $redirect, $force_reauth ) {
        if ( ! empty( $redirect ) && strpos( $redirect, 'client-' ) !== false ) {
            return home_url( '/client-login/?redirect_to=' . urlencode( $redirect ) );
        }
        if ( ! empty( $redirect ) && ( strpos( $redirect, 'customer-' ) !== false || strpos( $redirect, 'buy-now' ) !== false || strpos( $redirect, 'qr-' ) !== false ) ) {
            return home_url( '/customer-login/?redirect_to=' . urlencode( $redirect ) );
        }
        return $login_url;
    }, 10, 3 );

    // 5. Ensure logout redirects to custom login pages (Never native WP login)
    add_filter( 'logout_redirect', function( $redirect_to, $requested_redirect_to, $user ) {
        if ( $user instanceof WP_User ) {
            $roles = (array) $user->roles;
            if ( in_array( 'qr_client', $roles, true ) ) {
                return home_url( '/client-login/' );
            }
            if ( in_array( 'qr_customer', $roles, true ) ) {
                return home_url( '/customer-login/' );
            }
        }

        if ( ! empty( $requested_redirect_to ) && strpos( $requested_redirect_to, 'wp-login' ) === false ) {
            return $requested_redirect_to;
        }

        return home_url( '/customer-login/' );
    }, 999, 3 );

    // 6. Disable Author Archives to prevent WP native user exposure
    add_action( 'template_redirect', function() {
        if ( is_author() ) {
            wp_redirect( home_url( '/' ) );
            exit;
        }
    } );
}
add_action( 'init', 'qr_project_configure_security_and_portal_isolation' );
