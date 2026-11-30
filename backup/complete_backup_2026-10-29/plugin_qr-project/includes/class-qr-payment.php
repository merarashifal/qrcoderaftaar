<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! defined( 'QR_STORE_CLIENT_ID' ) ) {
    define( 'QR_STORE_CLIENT_ID', intval( get_option( 'qr_store_client_id', 14 ) ) );
}

class QR_Project_Payment {

    public function __construct() {
        // Order and Simulated PG AJAX
        add_action( 'wp_ajax_qr_create_store_order', array( $this, 'ajax_create_store_order' ) );
        add_action( 'wp_ajax_nopriv_qr_create_store_order', array( $this, 'ajax_create_store_order' ) );

        add_action( 'wp_ajax_qr_simulate_process_payment', array( $this, 'ajax_simulate_process_payment' ) );
        add_action( 'wp_ajax_nopriv_qr_simulate_process_payment', array( $this, 'ajax_simulate_process_payment' ) );

        // Store Checkout Quick Auth AJAX
        add_action( 'wp_ajax_nopriv_qr_store_quick_login', array( $this, 'ajax_store_quick_login' ) );
        add_action( 'wp_ajax_qr_store_quick_login', array( $this, 'ajax_store_quick_login' ) );

        add_action( 'wp_ajax_nopriv_qr_store_quick_register_otp', array( $this, 'ajax_store_quick_register_otp' ) );
        add_action( 'wp_ajax_qr_store_quick_register_otp', array( $this, 'ajax_store_quick_register_otp' ) );

        add_action( 'wp_ajax_nopriv_qr_store_quick_register_verify', array( $this, 'ajax_store_quick_register_verify' ) );
        add_action( 'wp_ajax_qr_store_quick_register_verify', array( $this, 'ajax_store_quick_register_verify' ) );

        add_action( 'wp_ajax_qr_store_auth_check', array( $this, 'ajax_store_auth_check' ) );
        add_action( 'wp_ajax_nopriv_qr_store_auth_check', array( $this, 'ajax_store_auth_check' ) );
    }

    /**
     * Get Store Client ID (Always ID 14 for Raftaar Creatives)
     */
    public static function get_store_client_id() {
        return intval( get_option( 'qr_store_client_id', QR_STORE_CLIENT_ID ) );
    }

    /**
     * Retrieve all active plans mapped to the Store Client (ID 14)
     */
    public static function get_store_offerings() {
        global $wpdb;
        $client_id          = self::get_store_client_id();
        $table_client_plans = $wpdb->prefix . 'client_plans';
        $table_plans        = $wpdb->prefix . 'plans';

        $sql = $wpdb->prepare(
            "SELECT cp.client_plan_id, cp.user_id as client_id, cp.plan_id, cp.start_date, cp.end_date, cp.status as mapping_status,
                    p.plan_name, p.plan_code, p.price_inr, p.duration_days, p.bundle_quantity, p.is_active
             FROM {$table_client_plans} cp
             INNER JOIN {$table_plans} p ON cp.plan_id = p.plan_id
             WHERE cp.user_id = %d AND cp.status = 1 AND p.is_active = 1
             ORDER BY p.price_inr ASC",
            $client_id
        );

        $plans = $wpdb->get_results( $sql );
        $now   = current_time( 'mysql' );

        $valid_offerings = array();
        if ( ! empty( $plans ) ) {
            foreach ( $plans as $plan ) {
                if ( strtotime( $now ) <= strtotime( $plan->end_date ) ) {
                    $valid_offerings[] = $plan;
                }
            }
        }

        return $valid_offerings;
    }

    /**
     * Check if user is currently logged in as a customer
     */
    public function ajax_store_auth_check() {
        if ( is_user_logged_in() ) {
            $user = wp_get_current_user();
            wp_send_json_success( array(
                'is_logged_in' => true,
                'user' => array(
                    'id'    => $user->ID,
                    'name'  => $user->display_name,
                    'email' => $user->user_email,
                    'phone' => get_user_meta( $user->ID, 'qr_primary_mobile', true ),
                ),
            ) );
        } else {
            wp_send_json_success( array(
                'is_logged_in' => false,
            ) );
        }
    }

    /**
     * Store Checkout: Quick Login
     */
    public function ajax_store_quick_login() {
        check_ajax_referer( 'qr_store_nonce', 'security' );

        $username = isset( $_POST['username'] ) ? sanitize_text_field( $_POST['username'] ) : '';
        $password = isset( $_POST['password'] ) ? $_POST['password'] : '';

        if ( empty( $username ) || empty( $password ) ) {
            wp_send_json_error( array( 'message' => 'Email ID / Mobile Number and Password are required.' ) );
        }

        $user = get_user_by( 'email', $username );
        if ( ! $user ) {
            global $wpdb;
            $user_id = $wpdb->get_var( $wpdb->prepare(
                "SELECT user_id FROM {$wpdb->usermeta} WHERE meta_key = 'qr_primary_mobile' AND meta_value = %s",
                $username
            ) );
            if ( $user_id ) {
                $user = get_user_by( 'id', $user_id );
            }
        }

        if ( ! $user || ! wp_check_password( $password, $user->user_pass, $user->ID ) ) {
            wp_send_json_error( array( 'message' => 'Invalid credentials. Please check your details and try again.' ) );
        }

        if ( ! in_array( 'qr_customer', (array) $user->roles ) && ! in_array( 'administrator', (array) $user->roles ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized account type.' ) );
        }

        wp_clear_auth_cookie();
        wp_set_current_user( $user->ID );
        wp_set_auth_cookie( $user->ID, true );

        wp_send_json_success( array(
            'message' => 'Login successful!',
            'user'    => array(
                'id'    => $user->ID,
                'name'  => $user->display_name,
                'email' => $user->user_email,
                'phone' => get_user_meta( $user->ID, 'qr_primary_mobile', true ),
            ),
        ) );
    }

    /**
     * Store Checkout: Request Registration OTP
     */
    public function ajax_store_quick_register_otp() {
        check_ajax_referer( 'qr_store_nonce', 'security' );

        $name       = isset( $_POST['name'] ) ? sanitize_text_field( $_POST['name'] ) : '';
        $email      = isset( $_POST['email'] ) ? sanitize_email( $_POST['email'] ) : '';
        $mobile     = isset( $_POST['mobile'] ) ? sanitize_text_field( $_POST['mobile'] ) : '';
        $password   = isset( $_POST['password'] ) ? $_POST['password'] : '';

        if ( empty( $name ) || strlen( $name ) < 2 ) {
            wp_send_json_error( array( 'message' => 'Please enter your full name.' ) );
        }

        if ( empty( $email ) || ! is_email( $email ) ) {
            wp_send_json_error( array( 'message' => 'Please enter a valid email address.' ) );
        }

        if ( email_exists( $email ) ) {
            wp_send_json_error( array( 'message' => 'This email is already registered. Please log in instead.' ) );
        }

        $clean_mob = preg_replace( '/[^0-9]/', '', $mobile );
        if ( strlen( $clean_mob ) === 12 && substr( $clean_mob, 0, 2 ) === '91' ) {
            $clean_mob = substr( $clean_mob, 2 );
        }
        if ( strlen( $clean_mob ) !== 10 || ! in_array( substr( $clean_mob, 0, 1 ), array( '6', '7', '8', '9' ) ) ) {
            wp_send_json_error( array( 'message' => 'Please enter a valid 10-digit Indian mobile number.' ) );
        }

        global $wpdb;
        $existing_mob = $wpdb->get_var( $wpdb->prepare(
            "SELECT user_id FROM {$wpdb->usermeta} WHERE meta_key = 'qr_primary_mobile' AND meta_value = %s",
            $clean_mob
        ) );
        if ( $existing_mob ) {
            wp_send_json_error( array( 'message' => 'This mobile number is already registered. Please log in instead.' ) );
        }

        if ( empty( $password ) || strlen( $password ) < 6 ) {
            wp_send_json_error( array( 'message' => 'Password must be at least 6 characters.' ) );
        }

        // Generate OTPs
        $email_otp  = rand( 100000, 999999 );
        $mobile_otp = rand( 100000, 999999 );
        $token      = wp_generate_password( 24, false );

        $otp_data = array(
            'name'       => $name,
            'email'      => $email,
            'mobile'     => $clean_mob,
            'password'   => $password,
            'email_otp'  => (string) $email_otp,
            'mobile_otp' => (string) $mobile_otp,
            'created_at' => time(),
        );

        set_transient( 'qr_store_reg_otp_' . $token, $otp_data, 15 * MINUTE_IN_SECONDS );

        wp_send_json_success( array(
            'message'    => 'Verification OTP generated.',
            'otp_token'  => $token,
            'email_otp'  => $email_otp,
            'mobile_otp' => $mobile_otp,
        ) );
    }

    /**
     * Store Checkout: Verify OTP & Create Customer Account
     */
    public function ajax_store_quick_register_verify() {
        check_ajax_referer( 'qr_store_nonce', 'security' );

        $token      = isset( $_POST['otp_token'] ) ? sanitize_text_field( $_POST['otp_token'] ) : '';
        $email_otp  = isset( $_POST['email_otp'] ) ? trim( $_POST['email_otp'] ) : '';
        $mobile_otp = isset( $_POST['mobile_otp'] ) ? trim( $_POST['mobile_otp'] ) : '';

        if ( empty( $token ) || empty( $email_otp ) || empty( $mobile_otp ) ) {
            wp_send_json_error( array( 'message' => 'Please enter both Email and Mobile OTPs.' ) );
        }

        $otp_data = get_transient( 'qr_store_reg_otp_' . $token );
        if ( ! $otp_data ) {
            wp_send_json_error( array( 'message' => 'OTP session expired. Please try again.' ) );
        }

        if ( (string) $email_otp !== (string) $otp_data['email_otp'] ) {
            wp_send_json_error( array( 'message' => 'Invalid Email OTP.' ) );
        }

        if ( (string) $mobile_otp !== (string) $otp_data['mobile_otp'] ) {
            wp_send_json_error( array( 'message' => 'Invalid Mobile OTP.' ) );
        }

        delete_transient( 'qr_store_reg_otp_' . $token );

        $userdata = array(
            'user_login'   => $otp_data['email'],
            'user_email'   => $otp_data['email'],
            'user_pass'    => $otp_data['password'],
            'display_name' => $otp_data['name'],
            'first_name'   => $otp_data['name'],
            'role'         => 'qr_customer',
        );

        $user_id = wp_insert_user( $userdata );
        if ( is_wp_error( $user_id ) ) {
            wp_send_json_error( array( 'message' => $user_id->get_error_message() ) );
        }

        update_user_meta( $user_id, 'qr_primary_mobile', $otp_data['mobile'] );
        update_user_meta( $user_id, 'qr_is_email_verified', '1' );
        update_user_meta( $user_id, 'qr_is_mobile_verified', '1' );
        update_user_meta( $user_id, 'qr_customer_status', '1' );

        wp_clear_auth_cookie();
        wp_set_current_user( $user_id );
        wp_set_auth_cookie( $user_id, true );

        wp_send_json_success( array(
            'message' => 'Registration successful! Proceeding to checkout.',
            'user'    => array(
                'id'    => $user_id,
                'name'  => $otp_data['name'],
                'email' => $otp_data['email'],
                'phone' => $otp_data['mobile'],
            ),
        ) );
    }

    /**
     * Create Store Order in Pending Status
     */
    public function ajax_create_store_order() {
        check_ajax_referer( 'qr_store_nonce', 'security' );

        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array(
                'require_auth' => true,
                'message'      => 'Please log in or register to place your order.',
            ) );
        }

        $user_id   = get_current_user_id();
        $plan_id   = isset( $_POST['plan_id'] ) ? intval( $_POST['plan_id'] ) : 0;
        $client_id = self::get_store_client_id();

        if ( ! $plan_id ) {
            wp_send_json_error( array( 'message' => 'Invalid plan selected.' ) );
        }

        global $wpdb;
        $table_client_plans = $wpdb->prefix . 'client_plans';
        $table_plans        = $wpdb->prefix . 'plans';
        $table_qr_orders    = $wpdb->prefix . 'qr_orders';

        // Verify that the plan belongs to Client ID 14 and is active
        $cp = $wpdb->get_row( $wpdb->prepare(
            "SELECT cp.*, p.plan_name, p.plan_code, p.price_inr, p.duration_days, p.bundle_quantity
             FROM {$table_client_plans} cp
             INNER JOIN {$table_plans} p ON cp.plan_id = p.plan_id
             WHERE cp.user_id = %d AND cp.plan_id = %d AND cp.status = 1 AND p.is_active = 1
             LIMIT 1",
            $client_id,
            $plan_id
        ) );

        if ( ! $cp ) {
            wp_send_json_error( array( 'message' => 'Selected offering is not currently available for purchase.' ) );
        }

        $user       = wp_get_current_user();
        $user_mob   = get_user_meta( $user_id, 'qr_primary_mobile', true );
        $user_name  = ! empty( $user->display_name ) ? $user->display_name : $user->user_login;
        $user_email = $user->user_email;

        $order_number = 'ORD-' . date( 'Ymd' ) . '-' . strtoupper( wp_generate_password( 6, false ) );
        $total_amount = floatval( $cp->price_inr );
        $bundle_qty   = intval( $cp->bundle_quantity > 0 ? $cp->bundle_quantity : 1 );

        $inserted = $wpdb->insert(
            $table_qr_orders,
            array(
                'order_number'    => $order_number,
                'customer_id'     => $user_id,
                'client_id'       => $client_id,
                'plan_id'         => $plan_id,
                'client_plan_id'  => $cp->client_plan_id,
                'bundle_quantity' => $bundle_qty,
                'unit_price'      => $total_amount,
                'tax_amount'      => 0.00,
                'total_amount'    => $total_amount,
                'currency'        => 'INR',
                'payment_gateway' => 'simulated',
                'payment_status'  => 'pending',
                'billing_name'    => $user_name,
                'billing_email'   => $user_email,
                'billing_phone'   => $user_mob,
                'created_at'      => current_time( 'mysql' ),
            )
        );

        if ( ! $inserted ) {
            wp_send_json_error( array( 'message' => 'Failed to initialize order record.' ) );
        }

        $order_id = $wpdb->insert_id;

        wp_send_json_success( array(
            'order_id'       => $order_id,
            'order_number'   => $order_number,
            'plan_id'        => $plan_id,
            'plan_name'      => $cp->plan_name,
            'bundle_qty'     => $bundle_qty,
            'duration_days'  => $cp->duration_days,
            'total_amount'   => number_format( $total_amount, 2, '.', '' ),
            'currency'       => 'INR',
            'customer_name'  => $user_name,
            'customer_email' => $user_email,
            'customer_phone' => $user_mob,
        ) );
    }

    /**
     * Simulate Payment Processing & Auto-Activate QR codes
     */
    public function ajax_simulate_process_payment() {
        check_ajax_referer( 'qr_store_nonce', 'security' );

        $order_number   = isset( $_POST['order_number'] ) ? sanitize_text_field( $_POST['order_number'] ) : '';
        $action_type    = isset( $_POST['action_type'] ) ? sanitize_text_field( $_POST['action_type'] ) : 'success';
        $payment_method = isset( $_POST['payment_method'] ) ? sanitize_text_field( $_POST['payment_method'] ) : 'UPI QR';

        if ( empty( $order_number ) ) {
            wp_send_json_error( array( 'message' => 'Order number is required.' ) );
        }

        global $wpdb;
        $table_qr_orders    = $wpdb->prefix . 'qr_orders';
        $table_qrcodes      = $wpdb->prefix . 'qrcodes';
        $table_plans        = $wpdb->prefix . 'plans';
        $table_status_logs  = $wpdb->prefix . 'qr_status_logs';

        $order = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$table_qr_orders} WHERE order_number = %s",
            $order_number
        ) );

        if ( ! $order ) {
            wp_send_json_error( array( 'message' => 'Order not found.' ) );
        }

        if ( $order->payment_status === 'paid' ) {
            wp_send_json_success( array(
                'message'      => 'Order already paid and activated.',
                'redirect_url' => home_url( '/customer-portal/?purchase_success=1&order=' . $order_number ),
            ) );
        }

        $now = current_time( 'mysql' );

        // If user simulated a failed payment
        if ( $action_type === 'failed' ) {
            $wpdb->update(
                $table_qr_orders,
                array(
                    'payment_status' => 'failed',
                    'updated_at'     => $now,
                ),
                array( 'order_id' => $order->order_id )
            );

            wp_send_json_error( array(
                'message' => 'Payment simulation failed or was cancelled by user. You can retry anytime.',
            ) );
        }

        // --- SUCCESSFUL PAYMENT: INSTANT GENERATION & ACTIVATION ---
        $plan = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$table_plans} WHERE plan_id = %d",
            $order->plan_id
        ) );

        $bundle_qty    = intval( $order->bundle_quantity > 0 ? $order->bundle_quantity : 1 );
        $duration_days = intval( ( $plan && $plan->duration_days > 0 ) ? $plan->duration_days : 365 );
        $suspension    = date( 'Y-m-d H:i:s', strtotime( "+{$duration_days} days", strtotime( $now ) ) );

        // 1. Generate unique Set Code
        $set_code = QR_Project_Generator::generate_unique_set_code();

        $generated_ids   = array();
        $generated_codes = array();

        // 2. Generate and auto-activate each QR code in the pack
        for ( $k = 1; $k <= $bundle_qty; $k++ ) {
            $item_code       = QR_Project_Generator::generate_unique_code( $order->client_id, $order->plan_id, $set_code );
            $item_target_url = home_url( '/?qr_id=' . $item_code );
            $item_file_info  = QR_Project_Generator::save_qr_code_image_file( $item_code, $item_target_url );

            $wpdb->insert(
                $table_qrcodes,
                array(
                    'unique_code'       => $item_code,
                    'set_code'          => $set_code,
                    'bundle_code'       => $set_code,
                    'is_bundle'         => 0,
                    'client_id'         => $order->client_id,
                    'plan_id'           => $order->plan_id,
                    'client_plan_id'    => $order->client_plan_id,
                    'order_id'          => $order->order_id,
                    'customer_id'       => $order->customer_id,
                    'qr_url'            => $item_target_url,
                    'qr_image_url'      => $item_file_info['file_url'],
                    'status'            => 'activated',
                    'status_updated_by' => 'system_purchase',
                    'status_reason'     => 'Direct Online Purchase — Order #' . $order->order_number,
                    'status_updated_at' => $now,
                    'activation_date'   => $now,
                    'suspension_date'   => $suspension,
                    'created_at'        => $now,
                )
            );

            $inserted_id = $wpdb->insert_id;
            $generated_ids[] = $inserted_id;
            $generated_codes[] = $item_code;

            // Log status history
            $wpdb->insert(
                $table_status_logs,
                array(
                    'qr_id'              => $inserted_id,
                    'unique_code'        => $item_code,
                    'old_status'         => 'generated',
                    'new_status'         => 'activated',
                    'changed_by'         => 'user',
                    'changed_by_user_id' => $order->customer_id,
                    'reason'             => 'Direct Online Purchase & Auto-Activation — Order #' . $order->order_number,
                    'created_at'         => $now,
                )
            );
        }

        // 3. Update Order to Paid
        $simulated_txn_id = 'SIM-TXN-' . strtoupper( wp_generate_password( 10, false ) );

        $wpdb->update(
            $table_qr_orders,
            array(
                'set_code'           => $set_code,
                'qr_ids'             => json_encode( $generated_ids ),
                'payment_status'     => 'paid',
                'payment_method'     => $payment_method,
                'gateway_order_id'   => 'SIM-ORD-' . $order->order_id,
                'gateway_payment_id' => $simulated_txn_id,
                'updated_at'         => $now,
            ),
            array( 'order_id' => $order->order_id )
        );

        wp_send_json_success( array(
            'message'        => 'Payment successful! Your QR code pack is activated and available on your dashboard.',
            'order_number'   => $order->order_number,
            'set_code'       => $set_code,
            'transaction_id' => $simulated_txn_id,
            'qr_count'       => count( $generated_ids ),
            'redirect_url'   => home_url( '/customer-portal/?purchase_success=1&order=' . $order->order_number ),
        ) );
    }
}
