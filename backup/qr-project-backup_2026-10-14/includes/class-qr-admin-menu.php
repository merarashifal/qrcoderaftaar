<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class QR_Project_Admin_Menu {

    public function __construct() {
        add_action( 'admin_menu', array( $this, 'register_menu_pages' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
    }

    public function register_menu_pages() {
        // Top-level menu: QR Project
        add_menu_page(
            __( 'QR Project', 'qr-project' ),
            __( 'QR Project', 'qr-project' ),
            'manage_options',
            'qr-project-clients',
            array( $this, 'render_clients_page' ),
            'dashicons-qr',
            25
        );

        // Submenu: Clients (default view)
        add_submenu_page(
            'qr-project-clients',
            __( 'Clients Management', 'qr-project' ),
            __( 'Clients', 'qr-project' ),
            'manage_options',
            'qr-project-clients',
            array( $this, 'render_clients_page' )
        );

        // Submenu: Plans
        add_submenu_page(
            'qr-project-clients',
            __( 'Plans Management', 'qr-project' ),
            __( 'Plans', 'qr-project' ),
            'manage_options',
            'qr-project-plans',
            array( $this, 'render_plans_page' )
        );

        // Submenu: Generate QR Codes
        add_submenu_page(
            'qr-project-clients',
            __( 'Generate QR Codes', 'qr-project' ),
            __( 'Generate QR Codes', 'qr-project' ),
            'manage_options',
            'qr-project-generator',
            array( $this, 'render_generator_page' )
        );

        // Submenu: All QR Codes
        add_submenu_page(
            'qr-project-clients',
            __( 'All QR Codes', 'qr-project' ),
            __( 'All QR Codes', 'qr-project' ),
            'manage_options',
            'qr-project-all-qrcodes',
            array( $this, 'render_all_qrcodes_page' )
        );

        // Submenu: Client QR Requests
        add_submenu_page(
            'qr-project-clients',
            __( 'Client QR Requests', 'qr-project' ),
            __( 'QR Requests', 'qr-project' ),
            'manage_options',
            'qr-project-requests',
            array( $this, 'render_requests_page' )
        );
    }

    public function enqueue_admin_assets( $hook ) {
        if ( strpos( $hook, 'qr-project' ) === false ) {
            return;
        }

        wp_enqueue_style( 'qr-project-admin-css', QR_PROJECT_URL . 'admin/css/qr-admin.css', array(), QR_PROJECT_VERSION );
        wp_enqueue_script( 'qr-project-admin-js', QR_PROJECT_URL . 'assets/js/qr-admin.js', array( 'jquery' ), QR_PROJECT_VERSION, true );

        wp_localize_script( 'qr-project-admin-js', 'qrAdmin', array(
            'ajaxurl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'qr_admin_nonce' ),
        ) );
    }

    public function render_clients_page() {
        $action = isset( $_GET['action'] ) ? sanitize_text_field( $_GET['action'] ) : 'list';
        if ( in_array( $action, array( 'add', 'edit' ) ) ) {
            require_once QR_PROJECT_DIR . 'admin/views/client-form.php';
        } else {
            require_once QR_PROJECT_DIR . 'admin/views/clients-list.php';
        }
    }

    public function render_plans_page() {
        $action = isset( $_GET['action'] ) ? sanitize_text_field( $_GET['action'] ) : 'list';
        if ( in_array( $action, array( 'add', 'edit' ) ) ) {
            require_once QR_PROJECT_DIR . 'admin/views/plan-form.php';
        } else {
            require_once QR_PROJECT_DIR . 'admin/views/plans-list.php';
        }
    }

    public function render_generator_page() {
        require_once QR_PROJECT_DIR . 'admin/views/qr-generator-view.php';
    }

    public function render_all_qrcodes_page() {
        require_once QR_PROJECT_DIR . 'admin/views/all-qrcodes-view.php';
    }

    public function render_requests_page() {
        require_once QR_PROJECT_DIR . 'admin/views/qr-requests-view.php';
    }
}
