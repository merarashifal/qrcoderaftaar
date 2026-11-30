<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class QR_Project_Client_Auth {

    public function __construct() {
        // Client Authentication AJAX
        add_action( 'wp_ajax_nopriv_qr_client_login', array( $this, 'ajax_client_login' ) );
        add_action( 'wp_ajax_qr_client_login', array( $this, 'ajax_client_login' ) );

        // Client Account Management AJAX
        add_action( 'wp_ajax_qr_client_update_profile', array( $this, 'ajax_client_update_profile' ) );
        add_action( 'wp_ajax_qr_client_change_password', array( $this, 'ajax_client_change_password' ) );

        // Client QR Status Management AJAX
        add_action( 'wp_ajax_qr_client_toggle_qr_status', array( $this, 'ajax_client_toggle_qr_status' ) );

        // Client QR Requests AJAX
        add_action( 'wp_ajax_qr_client_submit_qr_request', array( $this, 'ajax_client_submit_qr_request' ) );

        // Client Customer Items AJAX (for modal)
        add_action( 'wp_ajax_qr_client_get_customer_items', array( $this, 'ajax_client_get_customer_items' ) );

        // Admin Review QR Request AJAX
        add_action( 'wp_ajax_qr_admin_update_qr_request', array( $this, 'ajax_admin_update_qr_request' ) );
    }

    /**
     * AJAX endpoint: Client Login (Username/Email + Password)
     */
    public function ajax_client_login() {
        check_ajax_referer( 'qr_client_nonce', 'security' );

        $username = isset( $_POST['username'] ) ? sanitize_text_field( trim( $_POST['username'] ) ) : '';
        $password = isset( $_POST['password'] ) ? $_POST['password'] : '';

        if ( empty( $username ) || empty( $password ) ) {
            wp_send_json_error( array( 'message' => 'Please enter both Email/Username and Password.' ) );
        }

        // 1. Locate user by email or username
        $user = null;
        if ( is_email( $username ) ) {
            $user = get_user_by( 'email', $username );
        } else {
            $user = get_user_by( 'login', $username );
        }

        // If not found, check if username matches client phone
        if ( ! $user ) {
            global $wpdb;
            $user_id_by_phone = $wpdb->get_var( $wpdb->prepare(
                "SELECT user_id FROM {$wpdb->usermeta} WHERE meta_key = 'qr_phone' AND meta_value = %s LIMIT 1",
                $username
            ) );
            if ( $user_id_by_phone ) {
                $user = get_userdata( $user_id_by_phone );
            }
        }

        if ( ! $user ) {
            wp_send_json_error( array( 'message' => 'No client account found matching these credentials.' ) );
        }

        // 2. Validate Password
        if ( ! wp_check_password( $password, $user->user_pass, $user->ID ) ) {
            wp_send_json_error( array( 'message' => 'Invalid password. Please try again.' ) );
        }

        // 3. Verify Role: Must be qr_client (or administrator)
        $roles = (array) $user->roles;
        if ( ! in_array( 'qr_client', $roles ) && ! in_array( 'administrator', $roles ) ) {
            wp_send_json_error( array( 'message' => 'Access denied. This portal is strictly for registered business clients.' ) );
        }

        // 4. Check Client Account Status
        $status = get_user_meta( $user->ID, 'qr_status', true );
        if ( $status === '0' ) {
            wp_send_json_error( array( 'message' => 'Your client account is currently suspended. Please contact the administrator.' ) );
        }

        // 5. Establish Session
        wp_clear_auth_cookie();
        wp_set_current_user( $user->ID );
        wp_set_auth_cookie( $user->ID, true );

        wp_send_json_success( array(
            'message'      => 'Login successful! Redirecting to your dashboard...',
            'redirect_url' => home_url( '/client-dashboard/' ),
        ) );
    }

    /**
     * AJAX endpoint: Update Client Profile
     */
    public function ajax_client_update_profile() {
        check_ajax_referer( 'qr_client_nonce', 'security' );

        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => 'You must be logged in.' ) );
        }

        $user_id = get_current_user_id();
        $name    = isset( $_POST['name'] ) ? sanitize_text_field( $_POST['name'] ) : '';
        $phone   = isset( $_POST['phone'] ) ? sanitize_text_field( $_POST['phone'] ) : '';
        $address = isset( $_POST['address'] ) ? sanitize_textarea_field( $_POST['address'] ) : '';
        $tax_id  = isset( $_POST['tax_id'] ) ? sanitize_text_field( $_POST['tax_id'] ) : '';

        if ( empty( $name ) ) {
            wp_send_json_error( array( 'message' => 'Business/Client Name is required.' ) );
        }

        // Update display name
        wp_update_user( array(
            'ID'           => $user_id,
            'display_name' => $name,
            'first_name'   => $name,
        ) );

        // Update metadata
        update_user_meta( $user_id, 'qr_phone', $phone );
        update_user_meta( $user_id, 'qr_address', $address );
        update_user_meta( $user_id, 'qr_tax_id', $tax_id );

        wp_send_json_success( array( 'message' => 'Account details updated successfully.' ) );
    }

    /**
     * AJAX endpoint: Change Client Password
     */
    public function ajax_client_change_password() {
        check_ajax_referer( 'qr_client_nonce', 'security' );

        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => 'You must be logged in.' ) );
        }

        $user_id          = get_current_user_id();
        $current_password = isset( $_POST['current_password'] ) ? $_POST['current_password'] : '';
        $new_password     = isset( $_POST['new_password'] ) ? $_POST['new_password'] : '';
        $confirm_password = isset( $_POST['confirm_password'] ) ? $_POST['confirm_password'] : '';

        if ( empty( $current_password ) || empty( $new_password ) ) {
            wp_send_json_error( array( 'message' => 'Please fill in all password fields.' ) );
        }

        if ( strlen( $new_password ) < 6 ) {
            wp_send_json_error( array( 'message' => 'New password must be at least 6 characters.' ) );
        }

        if ( $new_password !== $confirm_password ) {
            wp_send_json_error( array( 'message' => 'New password and confirmation do not match.' ) );
        }

        $user = get_userdata( $user_id );
        if ( ! wp_check_password( $current_password, $user->user_pass, $user_id ) ) {
            wp_send_json_error( array( 'message' => 'Current password entered is incorrect.' ) );
        }

        wp_set_password( $new_password, $user_id );
        wp_set_auth_cookie( $user_id, true );

        wp_send_json_success( array( 'message' => 'Password updated successfully.' ) );
    }

    /**
     * AJAX endpoint: Toggle QR Status by Client (Suspend / Reactivate)
     */
    public function ajax_client_toggle_qr_status() {
        check_ajax_referer( 'qr_client_nonce', 'security' );

        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => 'Unauthorized access.' ) );
        }

        $user_id       = get_current_user_id();
        $qr_id         = isset( $_POST['qr_id'] ) ? intval( $_POST['qr_id'] ) : 0;
        $target_status = isset( $_POST['target_status'] ) ? sanitize_text_field( $_POST['target_status'] ) : '';

        if ( ! in_array( $target_status, array( 'suspended', 'activated' ) ) ) {
            wp_send_json_error( array( 'message' => 'Invalid status change.' ) );
        }

        global $wpdb;
        $table_qrcodes = $wpdb->prefix . 'qrcodes';

        // Verify this QR belongs to the logged-in client (unless administrator)
        $is_admin = current_user_can( 'manage_options' );
        if ( $is_admin ) {
            $qr = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table_qrcodes} WHERE qr_id = %d", $qr_id ) );
        } else {
            $qr = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table_qrcodes} WHERE qr_id = %d AND client_id = %d", $qr_id, $user_id ) );
        }

        if ( ! $qr ) {
            wp_send_json_error( array( 'message' => 'QR Code record not found or does not belong to your client account.' ) );
        }

        $reason = ( $target_status === 'suspended' ) ? 'Suspended by Client via Client Dashboard' : 'Reactivated by Client via Client Dashboard';

        $updated = QR_Project_DB::update_qr_status( $qr->qr_id, $target_status, 'client', $reason, $user_id );

        if ( $updated ) {
            wp_send_json_success( array(
                'message'    => 'QR Code (' . $qr->unique_code . ') successfully ' . ( $target_status === 'suspended' ? 'suspended' : 'reactivated' ) . '.',
                'new_status' => $target_status,
            ) );
        } else {
            wp_send_json_error( array( 'message' => 'Failed to update QR Code status.' ) );
        }
    }

    /**
     * AJAX endpoint: Submit New QR Request by Client
     */
    public function ajax_client_submit_qr_request() {
        check_ajax_referer( 'qr_client_nonce', 'security' );

        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => 'Unauthorized access.' ) );
        }

        $client_id      = get_current_user_id();
        $client_plan_id = isset( $_POST['client_plan_id'] ) ? intval( $_POST['client_plan_id'] ) : 0;
        $quantity       = isset( $_POST['quantity'] ) ? intval( $_POST['quantity'] ) : 0;
        $notes          = isset( $_POST['notes'] ) ? sanitize_textarea_field( $_POST['notes'] ) : '';

        if ( $quantity < 1 || $quantity > 500 ) {
            wp_send_json_error( array( 'message' => 'Please specify a valid quantity between 1 and 500.' ) );
        }

        global $wpdb;
        $table_client_plans = $wpdb->prefix . 'client_plans';
        $table_plans        = $wpdb->prefix . 'plans';
        $table_qr_requests  = $wpdb->prefix . 'qr_requests';

        // Validate plan is assigned to client and not expired
        $cp = $wpdb->get_row( $wpdb->prepare(
            "SELECT cp.*, p.plan_name, p.duration_days, p.bundle_quantity 
             FROM {$table_client_plans} cp 
             INNER JOIN {$table_plans} p ON cp.plan_id = p.plan_id 
             WHERE cp.client_plan_id = %d AND cp.user_id = %d",
            $client_plan_id, $client_id
        ) );

        if ( ! $cp ) {
            wp_send_json_error( array( 'message' => 'Selected subscription plan is invalid or not mapped to your account.' ) );
        }

        if ( strtotime( current_time( 'mysql' ) ) > strtotime( $cp->end_date ) ) {
            wp_send_json_error( array( 'message' => 'Selected plan has expired. Please renew or contact administrator.' ) );
        }

        $inserted = $wpdb->insert(
            $table_qr_requests,
            array(
                'client_id'      => $client_id,
                'plan_id'        => $cp->plan_id,
                'client_plan_id' => $cp->client_plan_id,
                'quantity'       => $quantity,
                'notes'          => $notes,
                'status'         => 'pending',
                'created_at'     => current_time( 'mysql' ),
                'updated_at'     => current_time( 'mysql' ),
            ),
            array( '%d', '%d', '%d', '%d', '%s', '%s', '%s', '%s' )
        );

        if ( $inserted ) {
            wp_send_json_success( array(
                'message' => "✓ QR Code request for {$quantity} pack(s) of '{$cp->plan_name}' submitted successfully. Your request will be fulfilled by the administrator.",
            ) );
        } else {
            wp_send_json_error( array( 'message' => 'Failed to submit QR request. Please try again.' ) );
        }
    }

    /**
     * AJAX endpoint: Get Customer Mapped Items (For Client Drawer / Modal)
     */
    public function ajax_client_get_customer_items() {
        check_ajax_referer( 'qr_client_nonce', 'security' );

        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => 'Unauthorized.' ) );
        }

        $client_id   = get_current_user_id();
        $customer_id = isset( $_POST['customer_id'] ) ? intval( $_POST['customer_id'] ) : 0;

        if ( ! $customer_id ) {
            wp_send_json_error( array( 'message' => 'Invalid customer ID.' ) );
        }

        $customer = get_userdata( $customer_id );
        if ( ! $customer ) {
            wp_send_json_error( array( 'message' => 'Customer not found.' ) );
        }

        global $wpdb;
        $table_qrcodes  = $wpdb->prefix . 'qrcodes';
        $table_plans    = $wpdb->prefix . 'plans';
        $is_admin       = current_user_can( 'manage_options' );

        if ( $is_admin ) {
            $sql = $wpdb->prepare(
                "SELECT q.*, p.plan_name 
                 FROM {$table_qrcodes} q 
                 LEFT JOIN {$table_plans} p ON q.plan_id = p.plan_id 
                 WHERE q.customer_id = %d 
                 ORDER BY q.activation_date DESC",
                $customer_id
            );
        } else {
            $sql = $wpdb->prepare(
                "SELECT q.*, p.plan_name 
                 FROM {$table_qrcodes} q 
                 LEFT JOIN {$table_plans} p ON q.plan_id = p.plan_id 
                 WHERE q.customer_id = %d AND q.client_id = %d 
                 ORDER BY q.activation_date DESC",
                $customer_id, $client_id
            );
        }

        $qrs = $wpdb->get_results( $sql );
        $items = array();

        foreach ( $qrs as $q ) {
            $meta = self::get_inventory_meta( $q->qr_id );
            $photos = array();
            for ( $i = 1; $i <= 4; $i++ ) {
                if ( ! empty( $meta['photo_' . $i] ) ) {
                    $photos[] = $meta['photo_' . $i];
                }
            }

            $items[] = array(
                'qr_id'            => $q->qr_id,
                'unique_code'      => $q->unique_code,
                'bundle_code'      => $q->bundle_code,
                'is_bundle'        => $q->is_bundle,
                'plan_name'        => $q->plan_name,
                'status'           => $q->status,
                'inventory_name'   => $q->inventory_name ? $q->inventory_name : 'Pending Mapping',
                'vehicle_number'   => isset( $meta['vehicle_number'] ) ? $meta['vehicle_number'] : '',
                'model_number'     => isset( $meta['model_number'] ) ? $meta['model_number'] : '',
                'breed'            => isset( $meta['breed'] ) ? $meta['breed'] : '',
                'location_address' => isset( $meta['location_address'] ) ? $meta['location_address'] : '',
                'item_description' => isset( $meta['item_description'] ) ? $meta['item_description'] : '',
                'photos'           => $photos,
                'activation_date'  => $q->activation_date ? date( 'd M Y, h:i A', strtotime( $q->activation_date ) ) : '—',
                'suspension_date'  => $q->suspension_date ? date( 'd M Y', strtotime( $q->suspension_date ) ) : '—',
            );
        }

        $mob     = get_user_meta( $customer_id, 'qr_primary_mobile', true );
        $alt_mob = get_user_meta( $customer_id, 'qr_alternate_mobile', true );

        wp_send_json_success( array(
            'customer' => array(
                'id'       => $customer->ID,
                'name'     => $customer->display_name,
                'email'    => $customer->user_email,
                'mobile'   => $mob ? $mob : '—',
                'alt_mob'  => $alt_mob ? $alt_mob : '—',
            ),
            'items'    => $items,
        ) );
    }

    /**
     * AJAX endpoint: Admin updates QR request status
     */
    public function ajax_admin_update_qr_request() {
        check_ajax_referer( 'qr_admin_nonce', 'security' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized.' ) );
        }

        $request_id = isset( $_POST['request_id'] ) ? intval( $_POST['request_id'] ) : 0;
        $status     = isset( $_POST['status'] ) ? sanitize_text_field( $_POST['status'] ) : '';
        $remarks    = isset( $_POST['remarks'] ) ? sanitize_textarea_field( $_POST['remarks'] ) : '';

        if ( ! in_array( $status, array( 'pending', 'approved', 'rejected', 'completed' ) ) ) {
            wp_send_json_error( array( 'message' => 'Invalid status.' ) );
        }

        global $wpdb;
        $table_qr_requests = $wpdb->prefix . 'qr_requests';

        $updated = $wpdb->update(
            $table_qr_requests,
            array(
                'status'        => $status,
                'admin_remarks' => $remarks,
                'updated_at'    => current_time( 'mysql' ),
            ),
            array( 'request_id' => $request_id ),
            array( '%s', '%s', '%s' ),
            array( '%d' )
        );

        if ( $updated !== false ) {
            wp_send_json_success( array( 'message' => 'Request status updated successfully.' ) );
        } else {
            wp_send_json_error( array( 'message' => 'Failed to update request.' ) );
        }
    }

    /**
     * Retrieve inventory meta for any QR
     */
    public static function get_inventory_meta( $qr_id ) {
        global $wpdb;
        $table_inv_meta = $wpdb->prefix . 'customer_inventory_meta';
        $results = $wpdb->get_results( $wpdb->prepare(
            "SELECT meta_key, meta_value FROM {$table_inv_meta} WHERE qr_id = %d",
            $qr_id
        ) );

        $meta = array();
        foreach ( (array) $results as $row ) {
            $meta[ $row->meta_key ] = $row->meta_value;
        }
        return $meta;
    }

    /**
     * Get KPI Metrics for a specific client
     */
    public static function get_client_metrics( $client_id ) {
        global $wpdb;
        $table_qrcodes     = $wpdb->prefix . 'qrcodes';
        $table_client_plans= $wpdb->prefix . 'client_plans';
        $table_qr_requests = $wpdb->prefix . 'qr_requests';

        // Total QRs
        $total_qrs = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$table_qrcodes} WHERE client_id = %d",
            $client_id
        ) );

        // Activated QRs
        $activated_qrs = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$table_qrcodes} WHERE client_id = %d AND status = 'activated'",
            $client_id
        ) );

        // Suspended QRs
        $suspended_qrs = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$table_qrcodes} WHERE client_id = %d AND status = 'suspended'",
            $client_id
        ) );

        // Generated (Unactivated) QRs
        $generated_qrs = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$table_qrcodes} WHERE client_id = %d AND status = 'generated'",
            $client_id
        ) );

        // Total Unique End Customers
        $total_customers = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(DISTINCT customer_id) FROM {$table_qrcodes} WHERE client_id = %d AND customer_id IS NOT NULL AND customer_id > 0",
            $client_id
        ) );

        // Active Plans Count
        $now = current_time( 'mysql' );
        $active_plans = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$table_client_plans} WHERE user_id = %d AND status = 1 AND end_date >= %s",
            $client_id, $now
        ) );

        // Pending QR Requests Count
        $pending_requests = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$table_qr_requests} WHERE client_id = %d AND status = 'pending'",
            $client_id
        ) );

        return array(
            'total_qrs'        => $total_qrs,
            'activated_qrs'    => $activated_qrs,
            'suspended_qrs'    => $suspended_qrs,
            'generated_qrs'    => $generated_qrs,
            'total_customers'  => $total_customers,
            'active_plans'     => $active_plans,
            'pending_requests' => $pending_requests,
        );
    }

    /**
     * Retrieve all customers linked to this client
     */
    public static function get_client_customers( $client_id, $search = '' ) {
        global $wpdb;
        $table_qrcodes = $wpdb->prefix . 'qrcodes';

        $where = "q.client_id = %d AND q.customer_id IS NOT NULL AND q.customer_id > 0";
        $params = array( $client_id );

        if ( ! empty( $search ) ) {
            $like = '%' . $wpdb->esc_like( $search ) . '%';
            $where .= " AND (u.display_name LIKE %s OR u.user_email LIKE %s OR um.meta_value LIKE %s)";
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $sql = "SELECT DISTINCT q.customer_id, u.display_name, u.user_email, u.user_registered 
                FROM {$table_qrcodes} q 
                INNER JOIN {$wpdb->users} u ON q.customer_id = u.ID 
                LEFT JOIN {$wpdb->usermeta} um ON (u.ID = um.user_id AND um.meta_key = 'qr_primary_mobile')
                WHERE {$where} 
                ORDER BY u.ID DESC";

        $customers_raw = $wpdb->get_results( $wpdb->prepare( $sql, $params ) );
        $customers = array();

        foreach ( (array) $customers_raw as $c ) {
            $total_linked = (int) $wpdb->get_var( $wpdb->prepare(
                "SELECT COUNT(*) FROM {$table_qrcodes} WHERE client_id = %d AND customer_id = %d",
                $client_id, $c->customer_id
            ) );

            $customers[] = array(
                'id'              => $c->customer_id,
                'name'            => $c->display_name,
                'email'           => $c->user_email,
                'primary_mobile'  => get_user_meta( $c->customer_id, 'qr_primary_mobile', true ),
                'alt_mobile'      => get_user_meta( $c->customer_id, 'qr_alternate_mobile', true ),
                'is_verified'     => get_user_meta( $c->customer_id, 'qr_is_mobile_verified', true ),
                'total_qrs'       => $total_linked,
                'registered_date' => date( 'd M Y', strtotime( $c->user_registered ) ),
            );
        }

        return $customers;
    }

    /**
     * Retrieve all QR codes belonging to this client
     */
    public static function get_client_qrcodes( $client_id, $filters = array() ) {
        global $wpdb;
        $table_qrcodes = $wpdb->prefix . 'qrcodes';
        $table_plans   = $wpdb->prefix . 'plans';

        $where = "q.client_id = %d";
        $params = array( $client_id );

        if ( ! empty( $filters['status'] ) ) {
            $where .= " AND q.status = %s";
            $params[] = $filters['status'];
        }

        if ( ! empty( $filters['plan_id'] ) ) {
            $where .= " AND q.plan_id = %d";
            $params[] = intval( $filters['plan_id'] );
        }

        if ( ! empty( $filters['search'] ) ) {
            $like = '%' . $wpdb->esc_like( $filters['search'] ) . '%';
            $where .= " AND (q.unique_code LIKE %s OR q.bundle_code LIKE %s OR q.inventory_name LIKE %s)";
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $sql = "SELECT q.*, p.plan_name, u.display_name AS customer_name 
                FROM {$table_qrcodes} q 
                LEFT JOIN {$table_plans} p ON q.plan_id = p.plan_id 
                LEFT JOIN {$wpdb->users} u ON q.customer_id = u.ID 
                WHERE {$where} 
                ORDER BY q.qr_id DESC";

        return $wpdb->get_results( $wpdb->prepare( $sql, $params ) );
    }

    /**
     * Retrieve QR requests submitted by this client
     */
    public static function get_client_requests( $client_id ) {
        global $wpdb;
        $table_qr_requests = $wpdb->prefix . 'qr_requests';
        $table_plans       = $wpdb->prefix . 'plans';

        $sql = "SELECT r.*, p.plan_name, p.bundle_quantity, p.duration_days 
                FROM {$table_qr_requests} r 
                LEFT JOIN {$table_plans} p ON r.plan_id = p.plan_id 
                WHERE r.client_id = %d 
                ORDER BY r.request_id DESC";

        return $wpdb->get_results( $wpdb->prepare( $sql, $client_id ) );
    }
}

new QR_Project_Client_Auth();
