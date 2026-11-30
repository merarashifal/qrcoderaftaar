<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class ERP_Dashboard {

    public function __construct() {
        add_action( 'admin_menu', [ $this, 'register_menus' ] );
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_admin_styles' ] );
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_admin_scripts' ] );
    }

    public function enqueue_admin_styles($hook) {
        if ( strpos($hook, 'qr-erp') !== false ) {
            // Include basic styles for our dashboard tables
            echo '<style>
                .qr-erp-wrap { padding: 20px 20px 20px 0; }
                .qr-erp-card { background: #fff; padding: 20px; border: 1px solid #ccd0d4; box-shadow: 0 1px 1px rgba(0,0,0,.04); border-radius: 4px; margin-bottom: 20px; }
                .qr-erp-stat-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 20px; }
                .qr-erp-stat-box { background: #fff; padding: 20px; text-align: center; border: 1px solid #ccd0d4; border-radius: 4px; border-top: 4px solid #2271b1; box-shadow: 0 1px 1px rgba(0,0,0,.04); }
                .qr-erp-stat-box h3 { margin: 0; font-size: 14px; color: #646970; }
                .qr-erp-stat-box p { margin: 10px 0 0; font-size: 32px; font-weight: 600; color: #1d2327; }
                .qr-erp-table { width: 100%; border-collapse: collapse; margin-top: 15px; }
                .qr-erp-table th, .qr-erp-table td { padding: 12px; border-bottom: 1px solid #e2e8f0; text-align: left; }
                .qr-erp-table th { background: #f8fafc; font-weight: 600; color: #1e293b; }
                .qr-erp-badge { display: inline-block; padding: 4px 8px; border-radius: 12px; font-size: 12px; font-weight: 600; }
                .badge-generated { background: #fef3c7; color: #92400e; }
                .badge-activated { background: #d1fae5; color: #065f46; }
                .badge-active { background: #dbeafe; color: #1e40af; }
                .badge-inactive { background: #f1f5f9; color: #475569; }
            </style>';
        }
    }

    public function register_menus() {
        add_menu_page(
            'QR ERP System',
            'QR ERP System',
            'manage_options',
            'qr-erp-dashboard',
            [ $this, 'view_dashboard' ],
            'dashicons-chart-pie',
            30
        );

        add_submenu_page(
            'qr-erp-dashboard',
            'QR Codes',
            'QR Codes',
            'manage_options',
            'qr-erp-codes',
            [ $this, 'view_qr_codes' ]
        );

        add_submenu_page(
            'qr-erp-dashboard',
            'Generate QRs',
            'Generate QRs',
            'manage_options',
            'qr-erp-generate',
            [ $this, 'view_generate_qrs' ]
        );

        add_submenu_page(
            'qr-erp-dashboard',
            'Subscription Plans',
            'Plans',
            'manage_options',
            'qr-erp-plans',
            [ $this, 'view_plans' ]
        );

        add_submenu_page(
            'qr-erp-dashboard',
            'Customers',
            'Customers',
            'manage_options',
            'qr-erp-customers',
            [ $this, 'view_customers' ]
        );

        add_submenu_page(
            'qr-erp-dashboard',
            'Clients',
            'Clients',
            'manage_options',
            'qr-erp-clients',
            [ $this, 'view_clients' ]
        );
    }

    public function enqueue_admin_scripts($hook) {
        // Enqueue styles for all QR ERP pages
        if ( strpos($hook, 'qr-erp') !== false ) {
            wp_enqueue_style( 'qr-erp-style', plugin_dir_url( dirname(__FILE__) ) . 'assets/css/style.css', [], '1.2' );
            wp_enqueue_script( 'qr-erp-script', plugin_dir_url( dirname(__FILE__) ) . 'assets/js/script.js', [ 'jquery' ], time(), true );
            wp_localize_script( 'qr-erp-script', 'qr_ajax_obj', [
                'ajax_url' => admin_url( 'admin-ajax.php' ),
                'nonce'    => wp_create_nonce( 'qr_generate_nonce' )
            ] );
        }
    }

    public function view_dashboard() {
        include plugin_dir_path( __FILE__ ) . 'views/dashboard.php';
    }

    public function view_qr_codes() {
        include plugin_dir_path( __FILE__ ) . 'views/qr-codes.php';
    }

    public function view_generate_qrs() {
        // We can reuse the shortcode logic directly here
        include plugin_dir_path( dirname(__FILE__) ) . 'frontend/shortcode-generator.php';
    }

    public function view_plans() {
        if ( isset($_GET['action']) && in_array($_GET['action'], ['add', 'edit']) ) {
            include plugin_dir_path( __FILE__ ) . 'views/plan-form.php';
        } elseif ( isset($_GET['action']) && $_GET['action'] === 'report' ) {
            include plugin_dir_path( __FILE__ ) . 'views/plan-report.php';
        } else {
            include plugin_dir_path( __FILE__ ) . 'views/plans.php';
        }
    }

    public function view_customers() {
        if ( isset($_GET['action']) && in_array($_GET['action'], ['add', 'edit']) ) {
            include plugin_dir_path( __FILE__ ) . 'views/customer-form.php';
        } elseif ( isset($_GET['action']) && $_GET['action'] === 'view' ) {
            include plugin_dir_path( __FILE__ ) . 'views/customer-details.php';
        } else {
            include plugin_dir_path( __FILE__ ) . 'views/customers.php';
        }
    }

    public function view_clients() {
        $action = isset($_GET['action']) ? $_GET['action'] : '';
        if ( in_array($action, ['add', 'edit']) ) {
            include plugin_dir_path( __FILE__ ) . 'views/client-form.php';
        } elseif ( $action === 'view' ) {
            include plugin_dir_path( __FILE__ ) . 'views/client-details.php';
        } else {
            include plugin_dir_path( __FILE__ ) . 'views/clients.php';
        }
    }
}


