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
