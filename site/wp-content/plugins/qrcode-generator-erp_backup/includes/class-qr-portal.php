<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class QR_Portal {

    public static function set_customer_cookie( $customer_id ) {
        wp_set_auth_cookie( $customer_id, true );
    }

    public static function get_customer_id() {
        return get_current_user_id();
    }

    public function register_customer() {
        check_ajax_referer( 'qr_portal_nonce', 'security' );

        $name      = isset( $_POST['name'] ) ? trim( $_POST['name'] ) : '';
        $mobile    = isset( $_POST['mobile'] ) ? trim( $_POST['mobile'] ) : '';
        $emergency = isset( $_POST['emergency'] ) ? trim( $_POST['emergency'] ) : '';
        $email     = isset( $_POST['email'] ) ? trim( $_POST['email'] ) : '';
        $password  = isset( $_POST['password'] ) ? trim( $_POST['password'] ) : '';
        $qr_scanned = isset( $_COOKIE['scanned_qr'] ) ? sanitize_text_field( $_COOKIE['scanned_qr'] ) : '';

        // Validation
        if ( empty( $name ) || strlen( $name ) < 3 ) {
            wp_send_json_error( 'Name must be at least 3 characters long.' );
        }
        if ( trim( $name, " ." ) === '' ) {
            wp_send_json_error( 'Name cannot be only spaces or dots.' );
        }
        if ( ! preg_match( '/^[a-zA-Z\s\.]+$/', $name ) ) {
            wp_send_json_error( 'Name can only contain letters, spaces, and dots.' );
        }
        if ( ! is_email( $email ) ) {
            wp_send_json_error( 'Please enter a valid email address.' );
        }
        if ( ! preg_match( '/^[0-9]{10}$/', $mobile ) ) {
            wp_send_json_error( 'Mobile number must be exactly 10 digits.' );
        }
        if ( ! preg_match( '/^[0-9]{10}$/', $emergency ) ) {
            wp_send_json_error( 'Emergency number must be exactly 10 digits.' );
        }
        if ( empty( $password ) ) {
            wp_send_json_error( 'Password is required.' );
        }
        if ( empty( $password ) ) {
            wp_send_json_error( 'Password is required.' );
        }

        global $wpdb;

        $client_id = 0;
        $client_plan_id = null;

        if ( ! empty( $qr_scanned ) ) {
            $qr = $wpdb->get_row( $wpdb->prepare( "SELECT client_id, plan_id FROM wp_qr_codes WHERE unique_id = %s", $qr_scanned ) );
            if ( $qr ) {
                $client_id = $qr->client_id;
                $client_plan_id = $wpdb->get_var( $wpdb->prepare( 
                    "SELECT client_plan_id FROM wp_client_plans WHERE client_id = %d AND plan_id = %d LIMIT 1", 
                    $qr->client_id, $qr->plan_id 
                ) );
            }
        }

        // Check if mobile already exists
        $exists = $wpdb->get_var( $wpdb->prepare( "SELECT user_id FROM $wpdb->usermeta WHERE meta_key = 'qr_primary_mobile' AND meta_value = %s", $mobile ) );
        if ( $exists ) {
            wp_send_json_error( 'A customer with this mobile number is already registered. Please log in.' );
        }

        // Verify OTP
        $otp = isset( $_POST['otp'] ) ? trim( $_POST['otp'] ) : '';
        require_once plugin_dir_path( __FILE__ ) . 'class-qr-otp.php';
        
        $verify = QR_OTP::verify_otp( $mobile, 'register', $otp );
        if ( is_wp_error( $verify ) ) {
            wp_send_json_error( $verify->get_error_message() );
        } elseif ( $verify !== true ) {
            wp_send_json_error( 'Invalid OTP.' );
        }

        $user_data = [
            'user_login' => $mobile, // Mobile as login username
            'user_email' => $email,
            'user_pass'  => $password,
            'display_name' => $name,
            'role'       => 'qr_customer'
        ];

        $user_id = wp_insert_user( $user_data );

        if ( is_wp_error( $user_id ) ) {
            wp_send_json_error( 'Failed to register customer: ' . $user_id->get_error_message() );
        }

        // Add user meta
        update_user_meta( $user_id, 'qr_client_id', $client_id );
        update_user_meta( $user_id, 'qr_customer_status', 'active' );
        update_user_meta( $user_id, 'qr_primary_mobile', $mobile );
        update_user_meta( $user_id, 'qr_emergency_contact_1', $emergency );

        if ( ! empty( $client_plan_id ) ) {
            update_user_meta( $user_id, 'qr_client_plan_id', $client_plan_id );
        }

        self::set_customer_cookie( $user_id );
        wp_send_json_success( [ 'message' => 'Registration successful.', 'customer_id' => $user_id ] );
    }

    public function login_customer() {
        check_ajax_referer( 'qr_portal_nonce', 'security' );

        $username = isset( $_POST['username'] ) ? trim( $_POST['username'] ) : (isset( $_POST['mobile'] ) ? trim( $_POST['mobile'] ) : '');
        $password = isset( $_POST['password'] ) ? trim( $_POST['password'] ) : '';

        if ( empty( $username ) || empty( $password ) ) {
            wp_send_json_error( 'Please enter mobile number or email and password.' );
        }

        global $wpdb;
        $user = null;
        // Check if username is an email or mobile
        if ( is_email( $username ) ) {
            $user = get_user_by( 'email', $username );
        } else {
            // Find user by primary_mobile meta
            $user_id = $wpdb->get_var( $wpdb->prepare( "SELECT user_id FROM $wpdb->usermeta WHERE meta_key = 'qr_primary_mobile' AND meta_value = %s", $username ) );
            if ( $user_id ) {
                $user = get_user_by( 'id', $user_id );
            }
        }

        if ( ! $user || ! wp_check_password( $password, $user->user_pass, $user->ID ) ) {
            wp_send_json_error( 'Invalid credentials.' );
        }

        self::set_customer_cookie( $user->ID );
        wp_send_json_success( [ 'message' => 'Login successful.', 'customer_id' => $user->ID ] );
    }

    public function assign_inventory() {
        check_ajax_referer( 'qr_portal_nonce', 'security' );

        $customer_id  = self::get_customer_id();
        $qr_scanned   = isset( $_COOKIE['scanned_qr'] ) ? sanitize_text_field( $_COOKIE['scanned_qr'] ) : '';
        $inventory_id = isset( $_POST['inventory_id'] ) ? absint( $_POST['inventory_id'] ) : 0;

        if ( ! $customer_id ) wp_send_json_error( 'You are not logged in.' );
        if ( empty( $qr_scanned ) ) wp_send_json_error( 'No QR session found.' );
        if ( ! $inventory_id ) wp_send_json_error( 'Please select an inventory item.' );

        global $wpdb;
        
        // Validate QR is not already assigned
        $qr = $wpdb->get_row( $wpdb->prepare( "SELECT qr_id, status FROM wp_qr_codes WHERE unique_id = %s", $qr_scanned ) );
        if ( ! $qr ) wp_send_json_error( 'Invalid QR.' );
        if ( $qr->status !== 'generated' ) wp_send_json_error( 'This QR code has already been activated.' );

        // Get Inventory details
        $inv = $wpdb->get_row( $wpdb->prepare( "SELECT category, item_name FROM wp_inventory WHERE inventory_id = %d", $inventory_id ) );
        if ( ! $inv ) wp_send_json_error( 'Invalid inventory selected.' );

        // Map to customer
        $wpdb->insert(
            'wp_customer_qr_map',
            [
                'customer_id' => $customer_id,
                'qr_id'       => $qr->qr_id,
                'date_created'=> current_time( 'mysql' )
            ],
            [ '%d', '%d', '%s' ]
        );

        // Update QR Code
        $wpdb->update(
            'wp_qr_codes',
            [
                'customer_id'    => $customer_id,
                'inventory_type' => $inv->category,
                'inventory_model'=> $inv->item_name,
                'status'         => 'activated',
                'date_activated' => current_time( 'mysql' )
            ],
            [ 'qr_id' => $qr->qr_id ],
            [ '%d', '%s', '%s', '%s', '%s' ],
            [ '%d' ]
        );

        // Clear QR session
        setcookie( 'scanned_qr', '', time() - 3600, '/' );

        wp_send_json_success( 'QR Code successfully activated and assigned to ' . $inv->item_name . '!' );
    }

    public function update_customer_profile() {
        check_ajax_referer( 'qr_portal_nonce', 'security' );

        $customer_id = self::get_customer_id();
        if ( ! $customer_id ) {
            wp_send_json_error( 'You are not logged in.' );
        }

        $name = isset( $_POST['name'] ) ? trim( $_POST['name'] ) : '';
        $email = isset( $_POST['email'] ) ? trim( $_POST['email'] ) : '';
        $mobile = isset( $_POST['mobile'] ) ? trim( $_POST['mobile'] ) : '';
        $password = isset( $_POST['password'] ) ? trim( $_POST['password'] ) : '';
        $otp = isset( $_POST['otp'] ) ? trim( $_POST['otp'] ) : '';
        $requires_otp = isset( $_POST['requires_otp'] ) ? $_POST['requires_otp'] === 'true' : false;

        $current_user = get_userdata( $customer_id );
        $current_mobile = get_user_meta( $customer_id, 'qr_primary_mobile', true );

        if ( ! $current_user ) {
            wp_send_json_error( 'Customer not found.' );
        }

        $update_data = [ 'ID' => $customer_id ];

        if ( ! empty( $name ) ) {
            $update_data['display_name'] = $name;
        }

        if ( ! empty( $password ) ) {
            $update_data['user_pass'] = $password;
        }

        if ( $requires_otp ) {
            require_once plugin_dir_path( __FILE__ ) . 'class-qr-otp.php';
            
            $verify = QR_OTP::verify_otp( $customer_id, 'edit_profile', $otp );
            if ( is_wp_error( $verify ) ) {
                wp_send_json_error( $verify->get_error_message() );
            } elseif ( $verify !== true ) {
                wp_send_json_error( 'Invalid OTP.' );
            }
            if ( ! empty( $email ) && $email !== $current_user->user_email ) {
                if ( ! is_email( $email ) ) wp_send_json_error( 'Invalid email address.' );
                $update_data['user_email'] = $email;
            }
            if ( ! empty( $mobile ) && $mobile !== $current_mobile ) {
                if ( ! preg_match( '/^[0-9]{10}$/', $mobile ) ) wp_send_json_error( 'Invalid mobile number.' );
                
                // Check if mobile already exists for another user
                global $wpdb;
                $exists = $wpdb->get_var( $wpdb->prepare( "SELECT user_id FROM $wpdb->usermeta WHERE meta_key = 'qr_primary_mobile' AND meta_value = %s AND user_id != %d", $mobile, $customer_id ) );
                if ( $exists ) {
                    wp_send_json_error( 'Mobile number is already registered to another account.' );
                }
                
                $update_data['user_login'] = $mobile; // In WP, updating user_login via wp_update_user is technically not allowed by default. But it might be ignored. If we want to change it, we have to do it manually in the DB.
                // Let's manually update user_login if needed.
                $wpdb->update( $wpdb->users, [ 'user_login' => $mobile ], [ 'ID' => $customer_id ] );
                
                update_user_meta( $customer_id, 'qr_primary_mobile', $mobile );
            }
        }

        wp_update_user( $update_data );

        wp_send_json_success( 'Profile updated successfully.' );
    }
    public function toggle_qr_suspension() {
        check_ajax_referer( 'qr_portal_nonce', 'security' );

        $customer_id = self::get_customer_id();
        if ( ! $customer_id ) {
            wp_send_json_error( 'You are not logged in.' );
        }

        $qr_unique_id = isset( $_POST['qr_unique_id'] ) ? sanitize_text_field( $_POST['qr_unique_id'] ) : '';
        $action = isset( $_POST['toggle_action'] ) ? sanitize_text_field( $_POST['toggle_action'] ) : '';

        if ( ! $qr_unique_id || ! in_array( $action, ['suspend', 'reactivate'] ) ) {
            wp_send_json_error( 'Invalid request.' );
        }

        global $wpdb;

        // Verify ownership
        $qr = $wpdb->get_row( $wpdb->prepare( "SELECT qr_id, status FROM wp_qr_codes WHERE unique_id = %s AND customer_id = %d", $qr_unique_id, $customer_id ) );
        
        if ( ! $qr ) {
            wp_send_json_error( 'QR code not found or you do not have permission to manage it.' );
        }

        if ( $action === 'suspend' ) {
            if ( $qr->status !== 'activated' ) {
                wp_send_json_error( 'Only activated QR codes can be suspended.' );
            }
            $wpdb->update(
                'wp_qr_codes',
                [ 'status' => 'suspended', 'suspended_by' => 'customer' ],
                [ 'qr_id' => $qr->qr_id ],
                [ '%s', '%s' ],
                [ '%d' ]
            );
            wp_send_json_success( 'QR Code successfully suspended.' );
        } else {
            if ( $qr->status !== 'suspended' ) {
                wp_send_json_error( 'Only suspended QR codes can be reactivated.' );
            }
            $wpdb->update(
                'wp_qr_codes',
                [ 'status' => 'activated', 'suspended_by' => null ],
                [ 'qr_id' => $qr->qr_id ],
                [ '%s', '%s' ],
                [ '%d' ]
            );
            wp_send_json_success( 'QR Code successfully reactivated.' );
        }
    }
}
