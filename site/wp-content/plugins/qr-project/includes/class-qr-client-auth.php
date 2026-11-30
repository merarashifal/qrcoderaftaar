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
        add_action( 'wp_ajax_qr_client_toggle_customer_status', array( $this, 'ajax_client_toggle_customer_status' ) );
        add_action( 'wp_ajax_qr_client_toggle_plan_status', array( $this, 'ajax_client_toggle_plan_status' ) );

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
        if ( ! empty( $_POST['security'] ) ) {
            wp_verify_nonce( sanitize_text_field( $_POST['security'] ), 'qr_client_nonce' );
        }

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

        // CRITICAL HIERARCHY RULE:
        // If Admin suspended this QR code or Master Bundle, Client CANNOT reactivate it!
        if ( ! $is_admin && $target_status === 'activated' ) {
            if ( $qr->status_updated_by === 'admin' ) {
                wp_send_json_error( array(
                    'message' => 'Cannot reactivate: This QR Code (' . $qr->unique_code . ') was suspended by Administrator. Only an Administrator can reactivate it.'
                ) );
            }

            if ( ! empty( $qr->is_bundle ) && $qr->status_updated_by === 'admin' ) {
                wp_send_json_error( array(
                    'message' => 'Cannot reactivate: This Master Bundle (' . $qr->unique_code . ') was suspended by Administrator. Only an Administrator can reactivate it.'
                ) );
            }
        }

        // Guard: If trying to reactivate an individual child QR whose Master Bundle is suspended
        if ( $target_status === 'activated' && empty( $qr->is_bundle ) && ! empty( $qr->bundle_code ) ) {
            $master = $wpdb->get_row( $wpdb->prepare(
                "SELECT * FROM {$table_qrcodes} WHERE unique_code = %s AND (is_bundle = 1 OR unique_code LIKE 'RCCPLB%')",
                $qr->bundle_code
            ) );
            if ( $master && $master->status === 'suspended' ) {
                if ( ! $is_admin && $master->status_updated_by === 'admin' ) {
                    wp_send_json_error( array(
                        'message' => 'Cannot reactivate: Master Bundle (' . $qr->bundle_code . ') was suspended by Administrator. Only an Administrator can reactivate it.'
                    ) );
                } else {
                    wp_send_json_error( array(
                        'message' => 'Cannot reactivate individual QR Code because its Master Bundle (' . $qr->bundle_code . ') is currently suspended. Please reactivate the Master Bundle first.'
                    ) );
                }
            }
        }

        $is_bundle = ( ! empty( $qr->is_bundle ) || stripos( $qr->unique_code, 'RCCPLB' ) === 0 );
        $client_user = get_userdata( $user_id );
        $client_name = ( $client_user && ! empty( $client_user->display_name ) ) ? $client_user->display_name : ( $client_user ? $client_user->user_login : 'Client' );
        $reason = ( $target_status === 'suspended' ? 'Suspended by ' : 'Reactivated by ' ) . $client_name;

        $updated = QR_Project_DB::update_qr_status( $qr->qr_id, $target_status, 'client', $reason, $user_id );

        if ( $updated ) {
            $msg = $is_bundle
                ? 'Master Bundle (' . $qr->unique_code . ') and all associated item QR codes successfully ' . ( $target_status === 'suspended' ? 'suspended' : 'reactivated' ) . '.'
                : 'QR Code (' . $qr->unique_code . ') successfully ' . ( $target_status === 'suspended' ? 'suspended' : 'reactivated' ) . '.';

            wp_send_json_success( array(
                'message'    => $msg,
                'new_status' => $target_status,
            ) );
        } else {
            wp_send_json_error( array( 'message' => 'Failed to update QR Code status.' ) );
        }
    }

    /**
     * AJAX endpoint: Client Suspend or Reactivate Plan
     * Cascades status across ALL QR codes linked to this client under this plan.
     */
    public function ajax_client_toggle_plan_status() {
        check_ajax_referer( 'qr_client_nonce', 'security' );

        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => 'Please log in to manage your subscription plans.' ) );
        }

        $client_id      = get_current_user_id();
        $client_plan_id = isset( $_POST['client_plan_id'] ) ? intval( $_POST['client_plan_id'] ) : 0;
        $target_status  = isset( $_POST['status'] ) ? intval( $_POST['status'] ) : 0;

        if ( ! $client_plan_id ) {
            wp_send_json_error( array( 'message' => 'Invalid plan record.' ) );
        }

        global $wpdb;
        $table_client_plans = $wpdb->prefix . 'client_plans';
        $cp = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$table_client_plans} WHERE client_plan_id = %d AND user_id = %d",
            $client_plan_id, $client_id
        ) );

        if ( ! $cp ) {
            wp_send_json_error( array( 'message' => 'Plan not found or access denied.' ) );
        }

        $client_user = get_userdata( $client_id );
        $client_name = ( $client_user && ! empty( $client_user->display_name ) ) ? $client_user->display_name : ( $client_user ? $client_user->user_login : 'Client' );

        $updated = $wpdb->update(
            $table_client_plans,
            array( 'status' => $target_status ),
            array( 'client_plan_id' => $client_plan_id )
        );

        if ( $updated !== false ) {
            $reason = ( $target_status == 0 )
                ? 'Plan suspended by ' . $client_name
                : 'Plan reactivated by ' . $client_name;

            QR_Project_DB::cascade_client_plan_status( $client_plan_id, $target_status, 'client', $reason, $client_id );

            $action_word = ( $target_status == 0 ) ? 'suspended' : 'reactivated';
            wp_send_json_success( array(
                'message' => "Subscription Plan has been {$action_word} successfully. All associated QR codes have been {$action_word}."
            ) );
        } else {
            wp_send_json_error( array( 'message' => 'Failed to update plan status.' ) );
        }
    }

    /**
     * AJAX endpoint: Suspend or Reactivate Customer by Client
     * Cascades status across ALL QR codes linked to the customer for this client,
     * and revokes permissions to register/activate new QRs under this client.
     */
    public function ajax_client_toggle_customer_status() {
        check_ajax_referer( 'qr_client_nonce', 'security' );

        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => 'Unauthorized access.' ) );
        }

        $client_id      = get_current_user_id();
        $client_user    = get_userdata( $client_id );
        $client_name    = ( $client_user && ! empty( $client_user->display_name ) ) ? $client_user->display_name : ( $client_user ? $client_user->user_login : 'Client' );
        $customer_id    = isset( $_POST['customer_id'] ) ? intval( $_POST['customer_id'] ) : 0;
        $target_status  = isset( $_POST['target_status'] ) ? sanitize_text_field( $_POST['target_status'] ) : '';

        if ( ! in_array( $target_status, array( 'suspended', 'activated' ), true ) ) {
            wp_send_json_error( array( 'message' => 'Invalid target status.' ) );
        }

        $customer_user = get_userdata( $customer_id );
        if ( ! $customer_user ) {
            wp_send_json_error( array( 'message' => 'Customer account not found.' ) );
        }

        $is_admin = current_user_can( 'manage_options' );

        // HIERARCHY RULE: If customer was suspended by Admin, Client cannot reactivate!
        if ( ! $is_admin && $target_status === 'activated' ) {
            $suspended_by_admin = get_user_meta( $customer_id, 'qr_customer_suspended_by_admin', true );
            $suspended_role     = get_user_meta( $customer_id, 'qr_client_suspended_by_role_' . $client_id, true );
            if ( ! empty( $suspended_by_admin ) || $suspended_role === 'admin' ) {
                wp_send_json_error( array(
                    'message' => 'Cannot reactivate: This customer account was suspended by Administrator. Only an Administrator can reactivate this customer.'
                ) );
            }
        }

        global $wpdb;
        $table_qrcodes = $wpdb->prefix . 'qrcodes';

        // Check if customer has any QR codes under this client
        $cust_qrs = $wpdb->get_results( $wpdb->prepare(
            "SELECT qr_id, unique_code, is_bundle, bundle_code, status, status_updated_by FROM {$table_qrcodes} WHERE customer_id = %d AND client_id = %d",
            $customer_id,
            $client_id
        ) );

        if ( empty( $cust_qrs ) ) {
            wp_send_json_error( array( 'message' => 'This customer has no QR codes linked to your business account.' ) );
        }

        $now = current_time( 'mysql' );
        // The notation required by user: "suspended by [Client Name]" and "reactivated by [Client Name]"
        $notation = ( $target_status === 'suspended' ? 'Suspended by ' : 'Reactivated by ' ) . $client_name;

        if ( $target_status === 'suspended' ) {
            update_user_meta( $customer_id, 'qr_client_suspended_' . $client_id, 1 );
            update_user_meta( $customer_id, 'qr_client_suspended_by_' . $client_id, $client_name );
            update_user_meta( $customer_id, 'qr_client_suspended_by_role_' . $client_id, $is_admin ? 'admin' : 'client' );
            update_user_meta( $customer_id, 'qr_client_suspended_at_' . $client_id, $now );
        } else {
            delete_user_meta( $customer_id, 'qr_client_suspended_' . $client_id );
            delete_user_meta( $customer_id, 'qr_client_suspended_by_' . $client_id );
            delete_user_meta( $customer_id, 'qr_client_suspended_by_role_' . $client_id );
            delete_user_meta( $customer_id, 'qr_client_suspended_at_' . $client_id );
        }

        // Cascade status to all QR codes belonging to this customer under this client
        $updated_count = 0;
        foreach ( $cust_qrs as $q ) {
            // If reactivating: do NOT reactivate any QR codes that were individually suspended by Admin
            if ( ! $is_admin && $target_status === 'activated' && $q->status_updated_by === 'admin' ) {
                continue;
            }

            $updated = QR_Project_DB::update_qr_status( $q->qr_id, $target_status, 'client', $notation, $client_id );
            if ( $updated ) {
                $updated_count++;
            }
        }

        $action_word = ( $target_status === 'suspended' ? 'suspended' : 'reactivated' );
        $customer_display = ! empty( $customer_user->display_name ) ? $customer_user->display_name : $customer_user->user_email;

        wp_send_json_success( array(
            'message'       => 'Customer "' . $customer_display . '" and associated QR code(s) have been successfully ' . $action_word . ' by ' . $client_name . '.',
            'new_status'    => $target_status,
            'customer_id'   => $customer_id,
            'affected_qrs'  => $updated_count,
        ) );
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

            // Check bundle master status if child
            $master_status       = '';
            $master_suspended_by = '';
            if ( empty( $q->is_bundle ) && ! empty( $q->bundle_code ) ) {
                $master = $wpdb->get_row( $wpdb->prepare(
                    "SELECT status, status_updated_by FROM {$table_qrcodes} WHERE unique_code = %s",
                    $q->bundle_code
                ) );
                if ( $master ) {
                    $master_status       = $master->status;
                    $master_suspended_by = $master->status_updated_by;
                }
            }

            // Determine if client can reactivate
            $can_reactivate = true;
            $cannot_reactivate_reason = '';

            if ( $q->status === 'suspended' ) {
                if ( $q->status_updated_by === 'admin' ) {
                    $can_reactivate = false;
                    $cannot_reactivate_reason = 'Suspended by Administrator. Only Admin can reactivate.';
                } elseif ( $master_status === 'suspended' && $master_suspended_by === 'admin' ) {
                    $can_reactivate = false;
                    $cannot_reactivate_reason = 'Master Bundle (' . $q->bundle_code . ') was suspended by Administrator. Only Admin can reactivate.';
                } elseif ( $master_status === 'suspended' ) {
                    $can_reactivate = false;
                    $cannot_reactivate_reason = 'Master Bundle (' . $q->bundle_code . ') is currently suspended. Please reactivate Master Bundle first.';
                }
            }

            // Format actor label
            $status_actor_label = '';
            if ( ! empty( $q->status_updated_by ) ) {
                $status_actor_label = QR_Project_Customer_Auth::format_actor_label( $q->status_updated_by );
            }

            $img_fallback = home_url( '/wp-content/uploads/qr-codes/' . $q->unique_code . '.png' );
            $qr_img = ! empty( $q->qr_image_url ) ? $q->qr_image_url : $img_fallback;

            $set_identifier = ! empty( $q->set_code ) ? $q->set_code : ( ! empty( $q->bundle_code ) ? $q->bundle_code : '' );

            $items[] = array(
                'qr_id'                    => $q->qr_id,
                'unique_code'              => $q->unique_code,
                'set_code'                 => $set_identifier,
                'bundle_code'              => $set_identifier,
                'is_bundle'                => ! empty( $q->is_bundle ),
                'plan_name'                => $q->plan_name,
                'status'                   => $q->status,
                'status_updated_by'        => $q->status_updated_by,
                'status_actor_label'       => $status_actor_label,
                'status_reason'            => $q->status_reason,
                'can_reactivate'           => $can_reactivate,
                'cannot_reactivate_reason' => $cannot_reactivate_reason,
                'qr_image_url'             => $qr_img,
                'is_linked'                => ! empty( $q->inventory_name ),
                'inventory_name'           => $q->inventory_name ? $q->inventory_name : 'Pending Item Details Mapping',
                'vehicle_number'           => isset( $meta['vehicle_number'] ) ? $meta['vehicle_number'] : '',
                'model_number'             => isset( $meta['model_number'] ) ? $meta['model_number'] : '',
                'breed'                    => isset( $meta['breed'] ) ? $meta['breed'] : '',
                'location_address'         => isset( $meta['location_address'] ) ? $meta['location_address'] : '',
                'item_description'         => isset( $meta['item_description'] ) ? $meta['item_description'] : '',
                'photos'                   => $photos,
                'activation_date'          => $q->activation_date ? date( 'd M Y, h:i A', strtotime( $q->activation_date ) ) : '—',
                'suspension_date'          => $q->suspension_date ? date( 'd M Y', strtotime( $q->suspension_date ) ) : '—',
            );
        }

        $mob     = get_user_meta( $customer_id, 'qr_primary_mobile', true );
        $alt_mob = get_user_meta( $customer_id, 'qr_alternate_mobile', true );

        $is_client_suspended = (bool) get_user_meta( $customer_id, 'qr_client_suspended_' . $client_id, true );
        $suspended_by        = get_user_meta( $customer_id, 'qr_client_suspended_by_' . $client_id, true );
        $suspended_role      = get_user_meta( $customer_id, 'qr_client_suspended_by_role_' . $client_id, true );
        $is_admin_suspended  = (bool) get_user_meta( $customer_id, 'qr_customer_suspended_by_admin', true ) || ( $suspended_role === 'admin' );

        wp_send_json_success( array(
            'customer' => array(
                'id'                 => $customer->ID,
                'name'               => $customer->display_name,
                'email'              => $customer->user_email,
                'mobile'             => $mob ? $mob : '—',
                'alt_mob'            => $alt_mob ? $alt_mob : '—',
                'is_suspended'       => $is_client_suspended,
                'is_admin_suspended' => $is_admin_suspended,
                'suspended_by'       => $suspended_by,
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

        $request_id    = isset( $_POST['request_id'] ) ? intval( $_POST['request_id'] ) : 0;
        $status        = isset( $_POST['status'] ) ? sanitize_text_field( $_POST['status'] ) : '';
        $remarks       = isset( $_POST['remarks'] ) ? sanitize_textarea_field( $_POST['remarks'] ) : '';
        $auto_generate = isset( $_POST['auto_generate'] ) ? intval( $_POST['auto_generate'] ) : 0;

        if ( ! in_array( $status, array( 'pending', 'approved', 'rejected', 'completed' ) ) ) {
            wp_send_json_error( array( 'message' => 'Invalid status.' ) );
        }

        global $wpdb;
        $table_qr_requests = $wpdb->prefix . 'qr_requests';

        // Check if auto-generation is requested on approval/completion
        if ( $auto_generate === 1 && in_array( $status, array( 'approved', 'completed' ) ) ) {
            $existing_qrs = $wpdb->get_var( $wpdb->prepare( "SELECT total_qrs_generated FROM {$table_qr_requests} WHERE request_id = %d", $request_id ) );
            if ( empty( $existing_qrs ) || intval( $existing_qrs ) === 0 ) {
                $gen_res = QR_Project_Generator::generate_qrcodes_for_request( $request_id, $remarks );
                if ( is_wp_error( $gen_res ) ) {
                    wp_send_json_error( array( 'message' => 'Status saved, but auto-generation failed: ' . $gen_res->get_error_message() ) );
                }

                wp_send_json_success( array(
                    'message'          => "Request #REQ-{$request_id} approved and {$gen_res['total_qrs_generated']} digital QR codes generated successfully!",
                    'batch_number'     => $gen_res['batch_number'],
                    'total_qrs'        => $gen_res['total_qrs_generated'],
                    'zip_download_url' => $gen_res['zip_download_url'],
                ) );
            }
        }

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

            $is_suspended       = (bool) get_user_meta( $c->customer_id, 'qr_client_suspended_' . $client_id, true );
            $suspended_by       = get_user_meta( $c->customer_id, 'qr_client_suspended_by_' . $client_id, true );
            $suspended_at       = get_user_meta( $c->customer_id, 'qr_client_suspended_at_' . $client_id, true );
            $suspended_role     = get_user_meta( $c->customer_id, 'qr_client_suspended_by_role_' . $client_id, true );
            $is_admin_suspended = (bool) get_user_meta( $c->customer_id, 'qr_customer_suspended_by_admin', true ) || ( $suspended_role === 'admin' );

            $active_qrs = (int) $wpdb->get_var( $wpdb->prepare(
                "SELECT COUNT(*) FROM {$table_qrcodes} WHERE client_id = %d AND customer_id = %d AND status = 'activated'",
                $client_id, $c->customer_id
            ) );

            $suspended_qrs = (int) $wpdb->get_var( $wpdb->prepare(
                "SELECT COUNT(*) FROM {$table_qrcodes} WHERE client_id = %d AND customer_id = %d AND status = 'suspended'",
                $client_id, $c->customer_id
            ) );

            $customers[] = array(
                'id'                  => $c->customer_id,
                'name'                => $c->display_name,
                'email'               => $c->user_email,
                'primary_mobile'      => get_user_meta( $c->customer_id, 'qr_primary_mobile', true ),
                'alt_mobile'          => get_user_meta( $c->customer_id, 'qr_alternate_mobile', true ),
                'is_verified'         => get_user_meta( $c->customer_id, 'qr_is_mobile_verified', true ),
                'total_qrs'           => $total_linked,
                'active_qrs'          => $active_qrs,
                'suspended_qrs'       => $suspended_qrs,
                'is_client_suspended' => $is_suspended,
                'is_admin_suspended'  => $is_admin_suspended,
                'suspended_role'      => $suspended_role,
                'suspended_by'        => $suspended_by,
                'suspended_at'        => $suspended_at,
                'registered_date'     => date( 'd M Y', strtotime( $c->user_registered ) ),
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

        if ( ! empty( $filters['request_id'] ) ) {
            $where .= " AND q.request_id = %d";
            $params[] = intval( $filters['request_id'] );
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
