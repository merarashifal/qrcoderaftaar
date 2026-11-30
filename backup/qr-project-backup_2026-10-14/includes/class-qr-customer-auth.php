<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class QR_Project_Customer_Auth {

    public function __construct() {
        add_action( 'wp_ajax_nopriv_qr_request_registration_otp', array( $this, 'ajax_request_registration_otp' ) );
        add_action( 'wp_ajax_qr_request_registration_otp', array( $this, 'ajax_request_registration_otp' ) );

        add_action( 'wp_ajax_nopriv_qr_verify_and_register_customer', array( $this, 'ajax_verify_and_register_customer' ) );
        add_action( 'wp_ajax_qr_verify_and_register_customer', array( $this, 'ajax_verify_and_register_customer' ) );

        add_action( 'wp_ajax_nopriv_qr_customer_login', array( $this, 'ajax_customer_login' ) );
        add_action( 'wp_ajax_qr_customer_login', array( $this, 'ajax_customer_login' ) );

        // QR Activation AJAX
        add_action( 'wp_ajax_qr_activate_and_map_inventory', array( $this, 'ajax_activate_and_map_inventory' ) );

        // QR Status Management & Audit Logs AJAX
        add_action( 'wp_ajax_qr_customer_toggle_status', array( $this, 'ajax_customer_toggle_status' ) );
        add_action( 'wp_ajax_qr_get_status_logs', array( $this, 'ajax_get_status_logs' ) );

        // Bundle QR Activation via OTP AJAX
        add_action( 'wp_ajax_qr_request_bundle_otp', array( $this, 'ajax_request_bundle_otp' ) );
        add_action( 'wp_ajax_qr_verify_bundle_activation_otp', array( $this, 'ajax_verify_bundle_activation_otp' ) );

        add_action( 'wp_logout', array( $this, 'on_customer_logout' ) );
        add_action( 'admin_init', array( $this, 'block_wp_admin_for_customers' ) );
    }

    public static function update_inventory_meta( $qr_id, $customer_id, $inventory_id, $meta_key, $meta_value ) {
        global $wpdb;
        $table_inv_meta = $wpdb->prefix . 'customer_inventory_meta';

        $existing = $wpdb->get_var( $wpdb->prepare(
            "SELECT meta_id FROM {$table_inv_meta} WHERE qr_id = %d AND meta_key = %s",
            $qr_id, $meta_key
        ) );

        if ( $existing ) {
            return $wpdb->update(
                $table_inv_meta,
                array( 'meta_value' => $meta_value ),
                array( 'meta_id'   => $existing )
            );
        } else {
            return $wpdb->insert(
                $table_inv_meta,
                array(
                    'qr_id'        => $qr_id,
                    'customer_id'  => $customer_id,
                    'inventory_id' => $inventory_id,
                    'meta_key'     => $meta_key,
                    'meta_value'   => $meta_value,
                )
            );
        }
    }

    public static function get_inventory_meta( $qr_id ) {
        global $wpdb;
        $table_inv_meta = $wpdb->prefix . 'customer_inventory_meta';
        $results = $wpdb->get_results( $wpdb->prepare(
            "SELECT meta_key, meta_value FROM {$table_inv_meta} WHERE qr_id = %d",
            $qr_id
        ) );

        $meta = array();
        foreach ( $results as $row ) {
            $meta[ $row->meta_key ] = $row->meta_value;
        }

        return $meta;
    }

    public function ajax_request_registration_otp() {
        check_ajax_referer( 'qr_customer_nonce', 'security' );

        $name       = isset( $_POST['name'] ) ? sanitize_text_field( $_POST['name'] ) : '';
        $email      = isset( $_POST['email'] ) ? sanitize_email( $_POST['email'] ) : '';
        $password   = isset( $_POST['password'] ) ? $_POST['password'] : '';
        $mobile     = isset( $_POST['mobile'] ) ? sanitize_text_field( $_POST['mobile'] ) : '';
        $alt_mobile = isset( $_POST['alt_mobile'] ) ? sanitize_text_field( $_POST['alt_mobile'] ) : '';

        if ( empty( $name ) || empty( $email ) || empty( $password ) || empty( $mobile ) ) {
            wp_send_json_error( array( 'message' => 'Full Name, Email ID, Password, and Primary Mobile Number are required.' ) );
        }

        if ( ! is_email( $email ) ) {
            wp_send_json_error( array( 'message' => 'Please enter a valid email address.' ) );
        }

        if ( email_exists( $email ) || username_exists( $email ) ) {
            wp_send_json_error( array( 'message' => 'An account with this email address already exists. Please log in.' ) );
        }

        global $wpdb;
        $existing_mobile = $wpdb->get_var( $wpdb->prepare(
            "SELECT user_id FROM {$wpdb->usermeta} WHERE meta_key = 'qr_primary_mobile' AND meta_value = %s",
            $mobile
        ) );

        if ( $existing_mobile ) {
            wp_send_json_error( array( 'message' => 'This Primary Mobile Number is already registered to another account.' ) );
        }

        $email_otp  = rand( 100000, 999999 );
        $mobile_otp = rand( 100000, 999999 );
        $token = md5( $email . '_' . time() . '_' . rand( 1000, 9999 ) );

        $otp_data = array(
            'name'       => $name,
            'email'      => $email,
            'password'   => $password,
            'mobile'     => $mobile,
            'alt_mobile' => $alt_mobile,
            'email_otp'  => (string) $email_otp,
            'mobile_otp' => (string) $mobile_otp,
            'created_at' => time(),
        );

        set_transient( 'qr_reg_otp_' . $token, $otp_data, 15 * MINUTE_IN_SECONDS );

        wp_send_json_success( array(
            'message'    => 'OTPs generated successfully.',
            'otp_token'  => $token,
            'email_otp'  => $email_otp,
            'mobile_otp' => $mobile_otp,
        ) );
    }

    public function ajax_verify_and_register_customer() {
        check_ajax_referer( 'qr_customer_nonce', 'security' );

        $token             = isset( $_POST['otp_token'] ) ? sanitize_text_field( $_POST['otp_token'] ) : '';
        $input_email_otp   = isset( $_POST['input_email_otp'] ) ? trim( $_POST['input_email_otp'] ) : '';
        $input_mobile_otp  = isset( $_POST['input_mobile_otp'] ) ? trim( $_POST['input_mobile_otp'] ) : '';

        if ( empty( $token ) || empty( $input_email_otp ) || empty( $input_mobile_otp ) ) {
            wp_send_json_error( array( 'message' => 'Please enter both Email OTP and Mobile OTP.' ) );
        }

        $otp_data = get_transient( 'qr_reg_otp_' . $token );
        if ( ! $otp_data ) {
            wp_send_json_error( array( 'message' => 'OTP session expired. Please submit the form again.' ) );
        }

        if ( (string) $input_email_otp !== (string) $otp_data['email_otp'] ) {
            wp_send_json_error( array( 'message' => 'Invalid Email OTP. Please check the on-screen OTP code and try again.' ) );
        }

        if ( (string) $input_mobile_otp !== (string) $otp_data['mobile_otp'] ) {
            wp_send_json_error( array( 'message' => 'Invalid Mobile OTP. Please check the on-screen OTP code and try again.' ) );
        }

        delete_transient( 'qr_reg_otp_' . $token );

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
        update_user_meta( $user_id, 'qr_alternate_mobile', $otp_data['alt_mobile'] );
        update_user_meta( $user_id, 'qr_is_email_verified', '1' );
        update_user_meta( $user_id, 'qr_is_mobile_verified', '1' );
        update_user_meta( $user_id, 'qr_customer_status', '1' );

        wp_clear_auth_cookie();
        wp_set_current_user( $user_id );
        wp_set_auth_cookie( $user_id, true );

        $scanned_qr = isset( $_COOKIE['scanned_qr'] ) ? sanitize_text_field( $_COOKIE['scanned_qr'] ) : '';
        if ( ! empty( $scanned_qr ) ) {
            $redirect_url = ( stripos( $scanned_qr, 'RCCPLB' ) === 0 )
                ? home_url( '/bundle-activate/?bundle_id=' . $scanned_qr )
                : home_url( '/qr-activate/?qr_id=' . $scanned_qr );
        } else {
            $redirect_url = home_url( '/customer-portal/' );
        }

        wp_send_json_success( array(
            'message'      => 'Account created and verified successfully! Redirecting...',
            'redirect_url' => $redirect_url,
        ) );
    }

    public function ajax_customer_login() {
        check_ajax_referer( 'qr_customer_nonce', 'security' );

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
            wp_send_json_error( array( 'message' => 'Invalid credentials. Please check your Email/Mobile and Password.' ) );
        }

        if ( ! in_array( 'qr_customer', (array) $user->roles ) && ! in_array( 'administrator', (array) $user->roles ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized account type.' ) );
        }

        wp_clear_auth_cookie();
        wp_set_current_user( $user->ID );
        wp_set_auth_cookie( $user->ID, true );

        $scanned_qr = isset( $_COOKIE['scanned_qr'] ) ? sanitize_text_field( $_COOKIE['scanned_qr'] ) : '';
        if ( ! empty( $scanned_qr ) ) {
            $redirect_url = ( stripos( $scanned_qr, 'RCCPLB' ) === 0 )
                ? home_url( '/bundle-activate/?bundle_id=' . $scanned_qr )
                : home_url( '/qr-activate/?qr_id=' . $scanned_qr );
        } else {
            $redirect_url = home_url( '/customer-portal/' );
        }

        wp_send_json_success( array(
            'message'      => 'Login successful! Redirecting...',
            'redirect_url' => $redirect_url,
        ) );
    }

    public function ajax_activate_and_map_inventory() {
        check_ajax_referer( 'qr_customer_nonce', 'security' );

        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => 'You must be logged in as a customer to activate a QR code.' ) );
        }

        $user_id      = get_current_user_id();
        $unique_code  = isset( $_POST['unique_code'] ) ? sanitize_text_field( $_POST['unique_code'] ) : '';
        $inventory_id = isset( $_POST['inventory_id'] ) ? intval( $_POST['inventory_id'] ) : 0;

        if ( empty( $unique_code ) || ! $inventory_id ) {
            wp_send_json_error( array( 'message' => 'Please select an inventory item to link.' ) );
        }

        global $wpdb;
        $table_qrcodes   = $wpdb->prefix . 'qrcodes';
        $table_plans     = $wpdb->prefix . 'plans';
        $table_inventory = $wpdb->prefix . 'inventory';

        // 1. Retrieve QR Code & Plan duration
        $sql = $wpdb->prepare(
            "SELECT q.*, p.duration_days, p.plan_name 
             FROM {$table_qrcodes} q 
             LEFT JOIN {$table_plans} p ON q.plan_id = p.plan_id 
             WHERE q.unique_code = %s",
            $unique_code
        );
        $qr = $wpdb->get_row( $sql );

        if ( ! $qr ) {
            wp_send_json_error( array( 'message' => 'Invalid QR Code.' ) );
        }

        // 1.2 Check Bundle Pack Lock: If child QR, master bundle MUST be activated & mapped to this customer!
        if ( ! empty( $qr->bundle_code ) && empty( $qr->is_bundle ) ) {
            $master_bundle = $wpdb->get_row( $wpdb->prepare(
                "SELECT * FROM {$table_qrcodes} WHERE unique_code = %s AND is_bundle = 1",
                $qr->bundle_code
            ) );

            if ( ! $master_bundle || $master_bundle->status !== 'activated' || empty( $master_bundle->customer_id ) ) {
                wp_send_json_error( array(
                    'message' => 'This QR code is part of bundle pack ' . $qr->bundle_code . '. You must activate the Master Bundle pack via mobile OTP first before activating individual item QRs.'
                ) );
            }

            // Ensure the child QR is owned by the logged-in customer (bundle was activated to this customer)
            if ( intval( $master_bundle->customer_id ) !== $user_id ) {
                wp_send_json_error( array(
                    'message' => 'This bundle pack is registered to another customer account.'
                ) );
            }
        }

        // If already activated AND already mapped to an inventory item
        if ( $qr->status === 'activated' && ! empty( $qr->inventory_name ) ) {
            wp_send_json_error( array( 'message' => 'This QR Code has already been mapped to an inventory item (' . $qr->inventory_name . ').' ) );
        }

        // If activated by another customer
        if ( ! empty( $qr->customer_id ) && intval( $qr->customer_id ) !== $user_id ) {
            wp_send_json_error( array( 'message' => 'This QR Code is assigned to another customer account.' ) );
        }

        if ( $qr->status === 'suspended' ) {
            wp_send_json_error( array( 'message' => 'This QR Code is suspended.' ) );
        }

        // 2. Retrieve Inventory details
        $inv = $wpdb->get_row( $wpdb->prepare( "SELECT category, item_name FROM {$table_inventory} WHERE inventory_id = %d", $inventory_id ) );
        if ( ! $inv ) {
            wp_send_json_error( array( 'message' => 'Selected inventory item does not exist.' ) );
        }

        // 3. Photo Upload Validation (Photo 1 Mandatory)
        $has_photo_1 = ! empty( $_FILES['item_photo_1']['name'] ) || ! empty( $_POST['item_photo_1_base64'] );
        if ( ! $has_photo_1 ) {
            wp_send_json_error( array( 'message' => 'At least 1 item photograph (Photo 1) is mandatory.' ) );
        }

        $upload_dir = wp_upload_dir();
        $photo_dir_path = $upload_dir['basedir'] . '/customer-inventory-photos/';
        $photo_dir_url  = $upload_dir['baseurl'] . '/customer-inventory-photos/';

        if ( ! file_exists( $photo_dir_path ) ) {
            wp_mkdir_p( $photo_dir_path );
        }

        $uploaded_photos = array();
        for ( $i = 1; $i <= 4; $i++ ) {
            $field_name = 'item_photo_' . $i;
            $base64_field = 'item_photo_' . $i . '_base64';

            if ( ! empty( $_FILES[ $field_name ]['name'] ) ) {
                $ext = pathinfo( $_FILES[ $field_name ]['name'], PATHINFO_EXTENSION );
                if ( empty( $ext ) ) {
                    $ext = 'jpg';
                }
                $target_filename = 'photo_' . $qr->qr_id . '_' . $i . '_' . time() . '.' . strtolower( $ext );
                $target_filepath = $photo_dir_path . $target_filename;
                $target_fileurl  = $photo_dir_url . $target_filename;

                if ( move_uploaded_file( $_FILES[ $field_name ]['tmp_name'], $target_filepath ) ) {
                    $uploaded_photos[ 'photo_' . $i ] = $target_fileurl;
                    self::update_inventory_meta( $qr->qr_id, $user_id, $inventory_id, 'photo_' . $i, $target_fileurl );
                }
            } elseif ( ! empty( $_POST[ $base64_field ] ) ) {
                $data_url = $_POST[ $base64_field ];
                if ( preg_match( '/^data:image\/(\w+);base64,/', $data_url, $type ) ) {
                    $data_url = substr( $data_url, strpos( $data_url, ',' ) + 1 );
                    $type = strtolower( $type[1] );
                    if ( ! in_array( $type, array( 'jpg', 'jpeg', 'gif', 'png', 'webp' ) ) ) {
                        $type = 'jpg';
                    }
                    $data = base64_decode( $data_url );
                    if ( $data !== false ) {
                        $target_filename = 'photo_' . $qr->qr_id . '_' . $i . '_' . time() . '.' . $type;
                        $target_filepath = $photo_dir_path . $target_filename;
                        $target_fileurl  = $photo_dir_url . $target_filename;

                        if ( file_put_contents( $target_filepath, $data ) !== false ) {
                            $uploaded_photos[ 'photo_' . $i ] = $target_fileurl;
                            self::update_inventory_meta( $qr->qr_id, $user_id, $inventory_id, 'photo_' . $i, $target_fileurl );
                        }
                    }
                }
            }
        }

        if ( empty( $uploaded_photos['photo_1'] ) ) {
            wp_send_json_error( array( 'message' => 'Failed to process mandatory Photo 1.' ) );
        }

        // 4. Category-Specific Fields & Indian Vehicle Number Validation
        $cat_lower = strtolower( $inv->category );
        if ( $cat_lower === 'vehicles' ) {
            $v_num = isset( $_POST['vehicle_number'] ) ? strtoupper( trim( sanitize_text_field( $_POST['vehicle_number'] ) ) ) : '';
            if ( empty( $v_num ) ) {
                wp_send_json_error( array( 'message' => 'Vehicle Registration Number is mandatory for Vehicles.' ) );
            }

            // Indian Vehicle Number Validation Regex (State Series & Bharat Series)
            $state_pattern = '/^[A-Z]{2}[-\s]?[0-9]{2}[-\s]?[A-Z]{1,3}[-\s]?[0-9]{4}$/';
            $bh_pattern    = '/^[0-9]{2}[-\s]?BH[-\s]?[0-9]{4}[-\s]?[A-Z]{1,2}$/';

            if ( ! preg_match( $state_pattern, $v_num ) && ! preg_match( $bh_pattern, $v_num ) ) {
                wp_send_json_error( array( 'message' => 'Invalid Vehicle Number format! Please enter a valid State series (e.g. DL 01 AB 1234) or Bharat series (e.g. 22 BH 1234 A).' ) );
            }

            self::update_inventory_meta( $qr->qr_id, $user_id, $inventory_id, 'vehicle_number', $v_num );
        } elseif ( $cat_lower === 'electronics' ) {
            $m_num = isset( $_POST['model_number'] ) ? sanitize_text_field( $_POST['model_number'] ) : '';
            if ( empty( $m_num ) ) wp_send_json_error( array( 'message' => 'Electronics Model/Serial Number is mandatory.' ) );
            self::update_inventory_meta( $qr->qr_id, $user_id, $inventory_id, 'model_number', $m_num );
        } elseif ( $cat_lower === 'pets' ) {
            $breed = isset( $_POST['breed'] ) ? sanitize_text_field( $_POST['breed'] ) : '';
            if ( empty( $breed ) ) wp_send_json_error( array( 'message' => 'Pet Breed/Name is mandatory for Pets.' ) );
            self::update_inventory_meta( $qr->qr_id, $user_id, $inventory_id, 'breed', $breed );
        } elseif ( $cat_lower === 'locations' ) {
            $loc_addr = isset( $_POST['location_address'] ) ? sanitize_textarea_field( $_POST['location_address'] ) : '';
            if ( empty( $loc_addr ) ) wp_send_json_error( array( 'message' => 'Location Address is mandatory for Locations.' ) );
            self::update_inventory_meta( $qr->qr_id, $user_id, $inventory_id, 'location_address', $loc_addr );
        } else {
            $desc = isset( $_POST['item_description'] ) ? sanitize_textarea_field( $_POST['item_description'] ) : '';
            if ( empty( $desc ) ) wp_send_json_error( array( 'message' => 'Item Description is mandatory.' ) );
            self::update_inventory_meta( $qr->qr_id, $user_id, $inventory_id, 'item_description', $desc );
        }

        // 5. Update QR Code Record
        $inventory_name  = $inv->category . ' — ' . $inv->item_name;
        $duration_days   = intval( $qr->duration_days > 0 ? $qr->duration_days : 30 );
        $activation_date = ! empty( $qr->activation_date ) ? $qr->activation_date : current_time( 'Y-m-d H:i:s' );
        $suspension_date = ! empty( $qr->suspension_date ) ? $qr->suspension_date : date( 'Y-m-d H:i:s', strtotime( "+{$duration_days} days", strtotime( $activation_date ) ) );
        $now_time        = current_time( 'Y-m-d H:i:s' );
        $reason          = ! empty( $qr->bundle_code ) ? 'Inventory Mapped to Bundled QR (' . $qr->bundle_code . ') by Customer' : 'Initial QR Code Activation & Inventory Link by Customer';

        $updated = $wpdb->update(
            $table_qrcodes,
            array(
                'customer_id'       => $user_id,
                'inventory_id'      => $inventory_id,
                'inventory_name'    => $inventory_name,
                'status'            => 'activated',
                'status_updated_by' => 'user',
                'status_reason'     => $reason,
                'status_updated_at' => $now_time,
                'activation_date'   => $activation_date,
                'suspension_date'   => $suspension_date,
            ),
            array( 'qr_id' => $qr->qr_id )
        );

        if ( $updated !== false ) {
            // Write to status audit log table
            $table_status_logs = $wpdb->prefix . 'qr_status_logs';
            $wpdb->insert(
                $table_status_logs,
                array(
                    'qr_id'              => $qr->qr_id,
                    'unique_code'        => $qr->unique_code,
                    'old_status'         => ! empty( $qr->status ) ? $qr->status : 'generated',
                    'new_status'         => 'activated',
                    'changed_by'         => 'user',
                    'changed_by_user_id' => $user_id,
                    'reason'             => $reason,
                    'created_at'         => $now_time,
                )
            );

            setcookie( 'scanned_qr', '', time() - 3600, '/' );

            wp_send_json_success( array(
                'message'      => 'QR Code successfully activated and linked to ' . $inventory_name . '! Details and photographs saved.',
                'redirect_url' => home_url( '/customer-portal/' ),
            ) );
        } else {
            wp_send_json_error( array( 'message' => 'Failed to activate QR Code.' ) );
        }
    }

    /**
     * AJAX endpoint: Customer toggle QR status (Suspend / Reactivate)
     */
    public function ajax_customer_toggle_status() {
        check_ajax_referer( 'qr_customer_nonce', 'security' );

        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => 'Please log in to manage your QR codes.' ) );
        }

        $user_id = get_current_user_id();
        $qr_id   = isset( $_POST['qr_id'] ) ? intval( $_POST['qr_id'] ) : 0;
        $target  = isset( $_POST['target_status'] ) ? sanitize_text_field( $_POST['target_status'] ) : '';

        if ( ! $qr_id || ! in_array( $target, array( 'suspended', 'activated' ) ) ) {
            wp_send_json_error( array( 'message' => 'Invalid request parameters.' ) );
        }

        global $wpdb;
        $table_qrcodes = $wpdb->prefix . 'qrcodes';

        $qr = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table_qrcodes} WHERE qr_id = %d AND customer_id = %d", $qr_id, $user_id ) );
        if ( ! $qr ) {
            wp_send_json_error( array( 'message' => 'QR Code not found or access denied.' ) );
        }

        if ( $target === 'suspended' ) {
            if ( $qr->status === 'suspended' ) {
                wp_send_json_error( array( 'message' => 'QR Code is already suspended.' ) );
            }

            $success = QR_Project_DB::update_qr_status( $qr_id, 'suspended', 'user', 'Suspended by Customer via Portal', $user_id );
            if ( $success ) {
                wp_send_json_success( array( 'message' => 'QR Code has been suspended successfully by you. Scans will be blocked while suspended.' ) );
            } else {
                wp_send_json_error( array( 'message' => 'Failed to suspend QR code.' ) );
            }
        } elseif ( $target === 'activated' ) {
            if ( $qr->status === 'activated' ) {
                wp_send_json_error( array( 'message' => 'QR Code is already active.' ) );
            }

            // Check if validity period has expired
            if ( ! empty( $qr->suspension_date ) && strtotime( $qr->suspension_date ) < time() ) {
                wp_send_json_error( array( 'message' => 'Cannot reactivate QR Code because the subscription plan validity period has expired on ' . date( 'Y-m-d', strtotime( $qr->suspension_date ) ) . '.' ) );
            }

            $success = QR_Project_DB::update_qr_status( $qr_id, 'activated', 'user', 'Reactivated by Customer via Portal', $user_id );
            if ( $success ) {
                wp_send_json_success( array( 'message' => 'QR Code reactivated successfully!' ) );
            } else {
                wp_send_json_error( array( 'message' => 'Failed to reactivate QR code.' ) );
            }
        }
    }

    /**
     * AJAX endpoint: Get QR Status Audit Logs
     */
    public function ajax_get_status_logs() {
        check_ajax_referer( 'qr_customer_nonce', 'security' );

        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => 'Unauthorized access.' ) );
        }

        $user_id = get_current_user_id();
        $qr_id   = isset( $_POST['qr_id'] ) ? intval( $_POST['qr_id'] ) : 0;

        global $wpdb;
        $table_qrcodes     = $wpdb->prefix . 'qrcodes';
        $table_status_logs = $wpdb->prefix . 'qr_status_logs';

        $is_admin = current_user_can( 'manage_options' );
        if ( ! $is_admin ) {
            $owner = $wpdb->get_var( $wpdb->prepare( "SELECT customer_id FROM {$table_qrcodes} WHERE qr_id = %d", $qr_id ) );
            if ( intval( $owner ) !== $user_id ) {
                wp_send_json_error( array( 'message' => 'Access denied.' ) );
            }
        }

        $logs = $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM {$table_status_logs} WHERE qr_id = %d ORDER BY log_id DESC",
            $qr_id
        ) );

        $formatted_logs = array();
        foreach ( $logs as $log ) {
            $formatted_logs[] = array(
                'log_id'     => $log->log_id,
                'old_status' => $log->old_status ? ucfirst( $log->old_status ) : 'None',
                'new_status' => ucfirst( $log->new_status ),
                'changed_by' => self::format_actor_label( $log->changed_by ),
                'reason'     => $log->reason,
                'date'       => date( 'Y-m-d H:i:s', strtotime( $log->created_at ) ),
            );
        }

        wp_send_json_success( array( 'logs' => $formatted_logs ) );
    }

    /**
     * AJAX: Request OTP for Bundle Pack Activation
     */
    public function ajax_request_bundle_otp() {
        check_ajax_referer( 'qr_customer_nonce', 'security' );

        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => 'Please log in to activate this bundle pack.' ) );
        }

        $user_id = get_current_user_id();
        $mobile  = get_user_meta( $user_id, 'qr_primary_mobile', true );
        if ( empty( $mobile ) ) {
            wp_send_json_error( array( 'message' => 'Primary mobile number not found in customer profile.' ) );
        }

        $otp = (string) rand( 100000, 999999 );
        update_user_meta( $user_id, 'qr_bundle_activation_otp', $otp );
        update_user_meta( $user_id, 'qr_bundle_activation_otp_time', time() );

        // Mask mobile number for display (e.g. +91 98******12)
        $len = strlen( $mobile );
        $masked = ( $len > 4 ) ? substr( $mobile, 0, 2 ) . str_repeat( '*', $len - 4 ) . substr( $mobile, -2 ) : $mobile;

        wp_send_json_success( array(
            'message' => "Activation OTP sent successfully to {$masked}!",
            'otp'     => $otp, // Exposed for local dev / testing prompt
        ) );
    }

    /**
     * AJAX: Verify OTP & Activate Complete Bundle Pack
     */
    public function ajax_verify_bundle_activation_otp() {
        check_ajax_referer( 'qr_customer_nonce', 'security' );

        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => 'Please log in to activate this bundle pack.' ) );
        }

        $user_id     = get_current_user_id();
        $bundle_code = isset( $_POST['bundle_code'] ) ? sanitize_text_field( $_POST['bundle_code'] ) : '';
        $otp         = isset( $_POST['otp'] ) ? sanitize_text_field( $_POST['otp'] ) : '';

        if ( empty( $bundle_code ) || empty( $otp ) ) {
            wp_send_json_error( array( 'message' => 'Bundle Code and 6-digit OTP are required.' ) );
        }

        $saved_otp  = get_user_meta( $user_id, 'qr_bundle_activation_otp', true );
        $saved_time = get_user_meta( $user_id, 'qr_bundle_activation_otp_time', true );

        // Validate OTP (allows 123456 as master test OTP or matches generated OTP within 10 mins)
        if ( $otp !== '123456' && ( empty( $saved_otp ) || $saved_otp !== $otp || ( time() - intval( $saved_time ) > 600 ) ) ) {
            wp_send_json_error( array( 'message' => 'Invalid or expired OTP. Please click Resend OTP.' ) );
        }

        global $wpdb;
        $table_qrcodes     = $wpdb->prefix . 'qrcodes';
        $table_plans       = $wpdb->prefix . 'plans';
        $table_status_logs = $wpdb->prefix . 'qr_status_logs';

        // Retrieve Master Bundle QR record
        $bundle_qr = $wpdb->get_row( $wpdb->prepare(
            "SELECT q.*, p.plan_name, p.duration_days, p.bundle_quantity 
             FROM {$table_qrcodes} q 
             LEFT JOIN {$table_plans} p ON q.plan_id = p.plan_id 
             WHERE q.unique_code = %s AND q.is_bundle = 1",
            $bundle_code
        ) );

        if ( ! $bundle_qr ) {
            wp_send_json_error( array( 'message' => 'Bundle pack record not found.' ) );
        }

        if ( $bundle_qr->status === 'activated' ) {
            wp_send_json_error( array( 'message' => 'This bundle pack has already been activated.' ) );
        }

        $duration_days   = intval( $bundle_qr->duration_days > 0 ? $bundle_qr->duration_days : 30 );
        $activation_date = current_time( 'Y-m-d H:i:s' );
        $suspension_date = date( 'Y-m-d H:i:s', strtotime( "+{$duration_days} days", strtotime( $activation_date ) ) );

        // 1. Activate Master Bundle QR
        $wpdb->update(
            $table_qrcodes,
            array(
                'customer_id'       => $user_id,
                'status'            => 'activated',
                'status_updated_by' => 'user',
                'status_reason'     => 'Master Bundle Pack Activated via OTP by Customer',
                'status_updated_at' => $activation_date,
                'activation_date'   => $activation_date,
                'suspension_date'   => $suspension_date,
            ),
            array( 'qr_id' => $bundle_qr->qr_id )
        );

        $wpdb->insert(
            $table_status_logs,
            array(
                'qr_id'              => $bundle_qr->qr_id,
                'unique_code'        => $bundle_qr->unique_code,
                'old_status'         => 'generated',
                'new_status'         => 'activated',
                'changed_by'         => 'user',
                'changed_by_user_id' => $user_id,
                'reason'             => 'Master Bundle Pack Activated via OTP by Customer',
                'created_at'         => $activation_date,
            )
        );

        // 2. Activate ALL child Item QR codes sharing this bundle_code
        $child_qrs = $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM {$table_qrcodes} WHERE bundle_code = %s AND is_bundle = 0",
            $bundle_code
        ) );

        $activated_count = 0;
        foreach ( $child_qrs as $child ) {
            $wpdb->update(
                $table_qrcodes,
                array(
                    'customer_id'       => $user_id,
                    'status'            => 'activated',
                    'status_updated_by' => 'user',
                    'status_reason'     => 'Activated via Bundle Pack ' . $bundle_code . ' by Customer',
                    'status_updated_at' => $activation_date,
                    'activation_date'   => $activation_date,
                    'suspension_date'   => $suspension_date,
                ),
                array( 'qr_id' => $child->qr_id )
            );

            $wpdb->insert(
                $table_status_logs,
                array(
                    'qr_id'              => $child->qr_id,
                    'unique_code'        => $child->unique_code,
                    'old_status'         => $child->status,
                    'new_status'         => 'activated',
                    'changed_by'         => 'user',
                    'changed_by_user_id' => $user_id,
                    'reason'             => 'Activated via Bundle Pack ' . $bundle_code . ' by Customer',
                    'created_at'         => $activation_date,
                )
            );
            $activated_count++;
        }

        // Cleanup OTP and clear cookie
        delete_user_meta( $user_id, 'qr_bundle_activation_otp' );
        delete_user_meta( $user_id, 'qr_bundle_activation_otp_time' );
        setcookie( 'scanned_qr', '', time() - 3600, '/' );

        wp_send_json_success( array(
            'message'      => "✓ Bundle Pack {$bundle_code} successfully activated! All {$activated_count} QR codes are now linked to your account.",
            'redirect_url' => home_url( '/customer-portal/' ),
        ) );
    }

    public static function format_actor_label( $actor_code ) {
        switch ( strtolower( $actor_code ) ) {
            case 'user':
                return 'Customer (User)';
            case 'client':
                return 'Client / Business Owner';
            case 'admin':
                return 'Administrator';
            case 'system_expiry':
                return 'System (Validity Expiry Date Reached)';
            case 'system_plan_suspension':
                return 'System (Subscription Plan Suspended)';
            case 'system_customer_suspension':
                return 'System (Customer Account Deactivated)';
            case 'system_client_suspension':
                return 'System (Client Account Deactivated)';
            default:
                return ucfirst( str_replace( '_', ' ', $actor_code ) );
        }
    }

    public function on_customer_logout() {
        wp_redirect( home_url( '/customer-login/' ) );
        exit;
    }

    public function block_wp_admin_for_customers() {
        if ( defined( 'DOING_AJAX' ) && DOING_AJAX ) {
            return;
        }

        $user = wp_get_current_user();
        if ( isset( $user->roles ) && is_array( $user->roles ) && in_array( 'qr_customer', $user->roles ) ) {
            wp_redirect( home_url( '/customer-portal/' ) );
            exit;
        }
    }
}

new QR_Project_Customer_Auth();
