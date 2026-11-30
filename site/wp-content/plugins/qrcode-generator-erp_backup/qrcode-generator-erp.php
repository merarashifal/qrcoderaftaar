<?php
/**
 * Plugin Name: QR Code Generator ERP
 * Description: A secure VPAT-compliant shortcode to generate QR codes with specific patterns.
 * Version: 1.0.0
 * Author: Admin
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}

require_once plugin_dir_path( __FILE__ ) . 'vendor/autoload.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-qr-engine.php';

class QRCode_Generator_ERP {

    public function __construct() {
        require_once plugin_dir_path( __FILE__ ) . 'includes/helpers.php';
        
        add_shortcode( 'client_qr_generator', [ $this, 'render_shortcode' ] );
        add_shortcode( 'qr_customer_portal', [ $this, 'render_portal_shortcode' ] );
        add_shortcode( 'qr_erp_dashboard', [ $this, 'render_dashboard_shortcode' ] );
        
        add_action( 'admin_init', [ $this, 'block_wp_admin_for_customers' ] );
        add_filter( 'login_redirect', [ $this, 'redirect_customers_after_login' ], 10, 3 );
        
        add_action( 'wp_ajax_generate_qr_code', [ $this, 'handle_ajax_generate' ] );
        
        // Portal AJAX actions (nopriv for guests)
        add_action( 'wp_ajax_nopriv_qr_customer_register', [ $this, 'handle_ajax_register' ] );
        add_action( 'wp_ajax_qr_customer_register', [ $this, 'handle_ajax_register' ] );
        add_action( 'wp_ajax_nopriv_qr_customer_login', [ $this, 'handle_ajax_login' ] );
        add_action( 'wp_ajax_qr_customer_login', [ $this, 'handle_ajax_login' ] );
        add_action( 'wp_ajax_qr_assign_inventory', [ $this, 'handle_ajax_assign' ] );
        add_action( 'wp_ajax_nopriv_qr_assign_inventory', [ $this, 'handle_ajax_assign' ] ); // Just in case
        add_action( 'wp_ajax_qr_customer_update_profile', [ $this, 'handle_ajax_update_profile' ] );
        add_action( 'wp_ajax_nopriv_qr_customer_update_profile', [ $this, 'handle_ajax_update_profile' ] );
        add_action( 'wp_ajax_qr_customer_toggle_suspend', [ $this, 'handle_ajax_toggle_suspend' ] );
        add_action( 'wp_ajax_qr_customer_logout', [ $this, 'handle_ajax_logout' ] );
        
        // OTP Generation
        add_action( 'wp_ajax_qr_generate_otp', [ $this, 'handle_ajax_generate_otp' ] );
        add_action( 'wp_ajax_nopriv_qr_generate_otp', [ $this, 'handle_ajax_generate_otp' ] );

        // PDF Export
        add_action( 'wp_ajax_qr_export_pdf', [ $this, 'handle_ajax_export_pdf' ] );
        add_action( 'wp_ajax_nopriv_qr_export_pdf', [ $this, 'handle_ajax_export_pdf' ] );

        // CRUD Actions
        require_once plugin_dir_path( __FILE__ ) . 'includes/class-qr-crud-fixed.php';
        $crud = new QR_CRUD();
        add_action( 'wp_ajax_qr_save_client', [ $crud, 'handle_ajax_save_client' ] );
        add_action( 'wp_ajax_qr_toggle_client', [ $crud, 'handle_ajax_toggle_client' ] );
        
        add_action( 'wp_ajax_qr_save_plan', [ $crud, 'handle_ajax_save_plan' ] );
        add_action( 'wp_ajax_qr_toggle_plan', [ $crud, 'handle_ajax_toggle_plan' ] );
        
        add_action( 'wp_ajax_qr_save_client_plan', [ $crud, 'handle_ajax_save_client_plan' ] );

        add_action( 'wp_ajax_qr_save_customer', [ $crud, 'handle_ajax_save_customer' ] );
        add_action( 'wp_ajax_qr_get_client_plan_summary', [ $crud, 'handle_get_client_plan_summary' ] );
        add_action( 'wp_ajax_qr_get_client_plan_summary_export', [ $crud, 'handle_get_client_plan_summary_export' ] );
        add_action( 'wp_ajax_qr_get_client_qr_details', [ $crud, 'handle_get_client_qr_details' ] );
        add_action( 'wp_ajax_qr_get_client_qr_details_export', [ $crud, 'handle_get_client_qr_details_export' ] );
        add_action( 'wp_ajax_qr_bulk_export_clients', [ $crud, 'handle_bulk_export_clients' ] );
        add_action( 'wp_ajax_qr_toggle_customer', [ $crud, 'handle_ajax_toggle_customer' ] );
        
        add_action( 'wp_ajax_qr_get_client_qrs', [ $crud, 'handle_ajax_get_client_qrs' ] );
        add_action( 'wp_ajax_qr_export_modal_csv', [ $crud, 'handle_ajax_export_modal_csv' ] );
        add_action( 'wp_ajax_qr_export_modal_pdf', [ $crud, 'handle_ajax_export_modal_pdf' ] );
        
        // Plan Reports
        add_action( 'wp_ajax_qr_plan_report_clients', [ $crud, 'handle_plan_report_clients' ] );
        add_action( 'wp_ajax_qr_plan_report_details', [ $crud, 'handle_plan_report_details' ] );
        add_action( 'wp_ajax_qr_export_plan_report', [ $crud, 'handle_export_plan_report' ] );
        add_action( 'wp_ajax_qr_get_customer_qr_details', [ $crud, 'handle_get_customer_qr_details' ] );

        add_action( 'init', [ $this, 'add_rewrite_rules' ] );
        add_filter( 'query_vars', [ $this, 'add_query_vars' ] );
        add_action( 'template_redirect', [ $this, 'handle_qr_redirect' ] );

        // Load Admin Dashboard
        if ( is_admin() ) {
            require_once plugin_dir_path( __FILE__ ) . 'admin/class-erp-dashboard.php';
            new ERP_Dashboard();
        }
    }

    public function add_rewrite_rules() {
        if ( ! get_role( 'qr_customer' ) ) {
            add_role( 'qr_customer', 'QR Customer', [ 'read' => true ] );
        }
        if ( ! get_role( 'qr_client' ) ) {
            add_role( 'qr_client', 'QR Client', [ 'read' => true ] );
        }
        add_rewrite_rule( '^qr/([^/]+)/?$', 'index.php?qr_scanned_id=$matches[1]', 'top' );
    }

    public function add_query_vars( $vars ) {
        $vars[] = 'qr_scanned_id';
        return $vars;
    }

    public function handle_qr_redirect() {
        $scanned_id = get_query_var( 'qr_scanned_id' );
        if ( ! empty( $scanned_id ) ) {
            global $wpdb;
            $qr = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM wp_qr_codes WHERE unique_id = %s", $scanned_id ) );
            
            if ( $qr ) {
                // Dynamic Suspension Check
                $client = $wpdb->get_row( $wpdb->prepare("SELECT status FROM wp_clients WHERE client_id = %d", $qr->client_id) );
                $plan = $wpdb->get_row( $wpdb->prepare("SELECT is_active FROM wp_plans WHERE plan_id = %d", $qr->plan_id) );
                
                $customer_suspended = false;
                if ( !empty($qr->customer_id) ) {
                    $customer_status = get_user_meta( $qr->customer_id, 'qr_customer_status', true );
                    if ( $customer_status === 'suspended' ) {
                        $customer_suspended = true;
                    }
                }

                if ( $qr->status === 'suspended' ) {
                    wp_die( 
                        '<div style="text-align:center; padding: 50px; font-family:sans-serif;">
                            <h2 style="color: #e53e3e; font-size: 2em;">Service Suspended</h2>
                            <p style="font-size: 1.2em; color: #4a5568;">Service to this QR is Suspended.</p>
                        </div>', 
                        'Suspended', 
                        ['response' => 403] 
                    );
                }

                if ( 
                    $qr->status === 'deactivated' || 
                    ($client && $client->status === 'inactive') || 
                    ($plan && $plan->is_active == 0) || 
                    $customer_suspended 
                ) {
                    wp_die( 
                        '<div style="text-align:center; padding: 50px; font-family:sans-serif;">
                            <h2 style="color: #e53e3e; font-size: 2em;">QR Code Inactive</h2>
                            <p style="font-size: 1.2em; color: #4a5568;">This QR code is currently inactive or has been disabled. Please contact support.</p>
                        </div>', 
                        'Inactive', 
                        ['response' => 403] 
                    );
                }

                $portal_page = $wpdb->get_var( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'page' AND post_status = 'publish' AND post_content LIKE '%[qr_customer_portal]%' LIMIT 1" );
                $portal_url = $portal_page ? get_permalink( $portal_page ) : home_url( '/' );

                if ( $qr->status === 'activated' ) {
                    // For activated QRs, we just want to show the contact info, no session needed.
                    // Clear the cookie in case it's lingering from a previous scan.
                    setcookie( 'scanned_qr', '', time() - 3600, COOKIEPATH, COOKIE_DOMAIN );
                    $portal_url = add_query_arg( 'contact_qr', $qr->unique_id, $portal_url );
                } else {
                    // Set cookie for 1 hour for the assignment flow
                    setcookie( 'scanned_qr', $qr->unique_id, time() + 3600, COOKIEPATH, COOKIE_DOMAIN );
                }
                
                wp_redirect( $portal_url );
                exit;
            } else {
                wp_die( 'Invalid QR Code' );
            }
        }
    }

    public function render_shortcode() {
        if ( ! is_user_logged_in() || ! current_user_can( 'manage_options' ) ) {
            return '<p>You must be an admin to generate QR codes.</p>';
        }

        wp_enqueue_style( 'qr-erp-style', plugin_dir_url( __FILE__ ) . 'assets/css/style.css', [], time() );
        wp_enqueue_script( 'qr-erp-script', plugin_dir_url( __FILE__ ) . 'assets/js/script.js', [ 'jquery' ], time(), true );
        wp_localize_script( 'qr-erp-script', 'qr_ajax_obj', [
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'qr_generate_nonce' )
        ] );

        ob_start();
        include plugin_dir_path( __FILE__ ) . 'frontend/shortcode-generator.php';
        return ob_get_clean();
    }

    public function render_portal_shortcode() {
        require_once plugin_dir_path( __FILE__ ) . 'includes/class-qr-portal.php';

        wp_enqueue_style( 'qr-erp-style', plugin_dir_url( __FILE__ ) . 'assets/css/style.css', [], time() );
        wp_enqueue_script( 'qr-portal-script', plugin_dir_url( __FILE__ ) . 'assets/js/portal.js', [ 'jquery' ], time(), true );
        wp_localize_script( 'qr-portal-script', 'qr_portal_obj', [
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'qr_portal_nonce' ),
            'customer_id' => QR_Portal::get_customer_id()
        ] );

        ob_start();
        include plugin_dir_path( __FILE__ ) . 'frontend/shortcode-portal.php';
        return ob_get_clean();
    }

    public function render_dashboard_shortcode() {
        wp_enqueue_style( 'qr-erp-style', plugin_dir_url( __FILE__ ) . 'assets/css/style.css', [], time() );
        wp_enqueue_script( 'qr-portal-script', plugin_dir_url( __FILE__ ) . 'assets/js/portal.js', [ 'jquery' ], time(), true );
        wp_localize_script( 'qr-portal-script', 'qr_portal_obj', [
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'qr_portal_nonce' ),
            'customer_id' => class_exists('QR_Portal') ? QR_Portal::get_customer_id() : 0
        ] );

        ob_start();
        include plugin_dir_path( __FILE__ ) . 'frontend/shortcode-dashboard.php';
        return ob_get_clean();
    }

    public function handle_ajax_generate() {
        check_ajax_referer( 'qr_generate_nonce', 'security' );
        if ( ! is_user_logged_in() || ! current_user_can('manage_options') ) {
            wp_send_json_error( 'Unauthorized' );
        }

        $client_id = isset( $_POST['client_id'] ) ? absint( $_POST['client_id'] ) : 0;
        $plan_id   = isset( $_POST['plan_id'] ) ? absint( $_POST['plan_id'] ) : 0;
        $quantity  = isset( $_POST['quantity'] ) ? absint( $_POST['quantity'] ) : 1;

        if ( ! $client_id || ! $plan_id ) {
            wp_send_json_error( 'Invalid client or plan selection.' );
        }

        $engine = new QR_Engine();
        $results = $engine->generate_batch( $client_id, $plan_id, $quantity );

        wp_send_json_success( $results );
    }

    public function handle_ajax_register() {
        require_once plugin_dir_path( __FILE__ ) . 'includes/class-qr-portal.php';
        $portal = new QR_Portal();
        $portal->register_customer();
    }

    public function handle_ajax_login() {
        require_once plugin_dir_path( __FILE__ ) . 'includes/class-qr-portal.php';
        $portal = new QR_Portal();
        $portal->login_customer();
    }

    public function handle_ajax_assign() {
        require_once plugin_dir_path( __FILE__ ) . 'includes/class-qr-portal.php';
        $portal = new QR_Portal();
        $portal->assign_inventory();
    }

    public function handle_ajax_update_profile() {
        require_once plugin_dir_path( __FILE__ ) . 'includes/class-qr-portal.php';
        $portal = new QR_Portal();
        $portal->update_customer_profile();
    }

    public function handle_ajax_toggle_suspend() {
        require_once plugin_dir_path( __FILE__ ) . 'includes/class-qr-portal.php';
        $portal = new QR_Portal();
        $portal->toggle_qr_suspension();
    }

    public function handle_ajax_logout() {
        wp_logout();
        wp_send_json_success();
    }

    public function handle_ajax_generate_otp() {
        require_once plugin_dir_path( __FILE__ ) . 'includes/class-qr-portal.php';
        require_once plugin_dir_path( __FILE__ ) . 'includes/class-qr-otp.php';
        
        check_ajax_referer( 'qr_portal_nonce', 'security' );
        
        $identifier = isset( $_POST['identifier'] ) ? sanitize_text_field( $_POST['identifier'] ) : '';
        $action_context = isset( $_POST['action_context'] ) ? sanitize_text_field( $_POST['action_context'] ) : '';
        $field_name = isset( $_POST['field_name'] ) ? sanitize_text_field( $_POST['field_name'] ) : '';
        $new_value = isset( $_POST['new_value'] ) ? sanitize_text_field( $_POST['new_value'] ) : '';
        
        if ( empty( $identifier ) || empty( $action_context ) ) {
            wp_send_json_error( 'Missing parameters.' );
        }
        
        global $wpdb;
        $dup_key = 'qr_dup_' . md5( $action_context . '_' . $identifier . '_' . $field_name );
        
        function handle_dup_fail( $dup_key, $msg ) {
            $fails = (int) get_transient( $dup_key );
            $fails++;
            if ( $fails > 4 ) {
                wp_send_json_error( [
                    'message' => 'Too many duplicate attempts. This field has been blocked for 30 minutes.',
                    'blocked' => true
                ] );
            }
            set_transient( $dup_key, $fails, 30 * MINUTE_IN_SECONDS );
            wp_send_json_error( $msg );
        }
        
        // 1. Uniqueness check for Registration
        if ( $action_context === 'register' ) {
            $exists = $wpdb->get_var( $wpdb->prepare( "SELECT user_id FROM $wpdb->usermeta WHERE meta_key = 'qr_primary_mobile' AND meta_value = %s", $identifier ) );
            if ( $exists ) {
                handle_dup_fail( $dup_key, 'A customer with this mobile number is already registered. Please log in.' );
            }
        }
        
        // 2. Uniqueness check for Edit Profile
        if ( $action_context === 'edit_profile' && !empty($field_name) && !empty($new_value) ) {
            if ( $field_name === 'email' ) {
                $exists = $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM $wpdb->users WHERE user_email = %s AND ID != %d", $new_value, $identifier ) );
                if ( $exists ) {
                    handle_dup_fail( $dup_key, 'This email address is already in use by another account.' );
                }
            } elseif ( $field_name === 'mobile' ) {
                $exists = $wpdb->get_var( $wpdb->prepare( "SELECT user_id FROM $wpdb->usermeta WHERE meta_key = 'qr_primary_mobile' AND meta_value = %s AND user_id != %d", $new_value, $identifier ) );
                if ( $exists ) {
                    handle_dup_fail( $dup_key, 'This mobile number is already in use by another account.' );
                }
            }
        }

        // Reset duplicate tracker if uniqueness passes
        delete_transient( $dup_key );

        $result = QR_OTP::generate_otp( $identifier, $action_context );
        
        if ( is_wp_error( $result ) ) {
            wp_send_json_error( $result->get_error_message() );
        }
        
        // Return the OTP in the success response for temporary display/testing
        wp_send_json_success( [
            'message'  => 'OTP generated successfully.',
            'otp'      => $result['otp'],
            'attempts' => $result['attempts']
        ] );
    }

    public function handle_ajax_export_pdf() {
        if ( ! isset($_GET['security']) || ! wp_verify_nonce($_GET['security'], 'qr_generate_nonce') ) {
            wp_die('Security check failed.');
        }

        $ids = isset($_GET['ids']) ? sanitize_text_field($_GET['ids']) : '';
        if ( empty($ids) ) wp_die('No IDs provided.');

        $id_array = array_map('intval', explode(',', $ids));

        global $wpdb;
        $in_clause = implode(',', $id_array);
        
        $query = "
            SELECT q.unique_id, q.qr_code_file_url, q.qr_code_value, c.client_name 
            FROM wp_qr_codes q
            LEFT JOIN wp_clients c ON q.client_id = c.client_id
            WHERE q.qr_id IN ($in_clause)
        ";
        $qrs = $wpdb->get_results($query);

        if ( empty($qrs) ) wp_die('No valid QR codes found.');

        // Load Dompdf
        require_once plugin_dir_path( __FILE__ ) . 'vendor/autoload.php';
        
        $options = new \Dompdf\Options();
        $options->set('isRemoteEnabled', true); // Needed for image URLs
        $dompdf = new \Dompdf\Dompdf($options);

        // Build HTML
        $logo_path = plugin_dir_path( __FILE__ ) . 'assets/images/raftaar-logo.png';
        $logo_src = '';
        if ( file_exists($logo_path) ) {
            $logo_src = 'data:image/png;base64,' . base64_encode(file_get_contents($logo_path));
        }

        $html = '<!DOCTYPE html><html><head><style>
            body { font-family: sans-serif; text-align: center; }
            .qr-container { 
                page-break-inside: avoid; 
                margin: 0 auto 30px; 
                padding: 15px; 
                border: 2px dashed #999; 
                width: 300px;
            }
            .header-row {
                text-align: right;
                margin-bottom: 10px;
            }
            .raftaar-logo {
                width: 100px;
                height: auto;
            }
            .qr-image { width: 180px; height: 180px; }
            .qr-info { margin-top: 10px; font-size: 14px; }
            .qr-code { font-weight: bold; font-size: 16px; margin: 5px 0; }
            .qr-client { font-size: 14px; color: #555; }
            .qr-link { font-size: 11px; color: #777; word-break: break-all; margin-top: 5px; }
        </style></head><body>';

        foreach ( $qrs as $qr ) {
            $html .= '<div class="qr-container">';
            if ( $logo_src ) {
                $html .= '<div class="header-row"><img class="raftaar-logo" src="' . $logo_src . '"></div>';
            }
            $html .= '<img class="qr-image" src="' . esc_attr($qr->qr_code_file_url) . '">';
            $html .= '<div class="qr-info">';
            $html .= '<div class="qr-code">' . esc_html($qr->unique_id) . '</div>';
            $html .= '<div class="qr-client">' . esc_html($qr->client_name) . '</div>';
            $html .= '<div class="qr-link">' . esc_html($qr->qr_code_value) . '</div>';
            $html .= '</div></div>';
        }

        $html .= '</body></html>';

        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $dompdf->stream("QRCodes_Export.pdf", ["Attachment" => false]); // false = inline view
        exit;
    }

    public function block_wp_admin_for_customers() {
        if ( defined( 'DOING_AJAX' ) && DOING_AJAX ) {
            return;
        }
        $user = wp_get_current_user();
        if ( isset($user->roles) && is_array($user->roles) && in_array( 'qr_customer', $user->roles ) ) {
            global $wpdb;
            $portal_page_id = $wpdb->get_var( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'page' AND post_status = 'publish' AND post_content LIKE '%[qr_customer_portal]%' LIMIT 1" );
            $redirect_url = $portal_page_id ? get_permalink( $portal_page_id ) : home_url();
            wp_redirect( $redirect_url );
            exit;
        }
    }

    public function redirect_customers_after_login( $redirect_to, $request, $user ) {
        if ( isset( $user->roles ) && is_array( $user->roles ) ) {
            if ( in_array( 'qr_customer', $user->roles ) ) {
                global $wpdb;
                $portal_page_id = $wpdb->get_var( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'page' AND post_status = 'publish' AND post_content LIKE '%[qr_customer_portal]%' LIMIT 1" );
                return $portal_page_id ? get_permalink( $portal_page_id ) : home_url();
            }
        }
        return $redirect_to;
    }
}

new QRCode_Generator_ERP();


