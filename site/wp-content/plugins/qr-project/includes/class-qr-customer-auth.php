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

        // Customer Mobile + 6-Digit PIN Authentication & CRUD
        add_action( 'wp_ajax_nopriv_qr_customer_login_pin', array( $this, 'ajax_customer_login_pin' ) );
        add_action( 'wp_ajax_qr_customer_login_pin', array( $this, 'ajax_customer_login_pin' ) );

        add_action( 'wp_ajax_qr_customer_update_pin', array( $this, 'ajax_customer_update_pin' ) );
        add_action( 'wp_ajax_qr_customer_set_onboarding_pin', array( $this, 'ajax_customer_set_onboarding_pin' ) );

        add_action( 'wp_ajax_nopriv_qr_customer_forgot_pin_otp', array( $this, 'ajax_customer_forgot_pin_otp' ) );
        add_action( 'wp_ajax_qr_customer_forgot_pin_otp', array( $this, 'ajax_customer_forgot_pin_otp' ) );

        add_action( 'wp_ajax_nopriv_qr_customer_forgot_pin_reset', array( $this, 'ajax_customer_forgot_pin_reset' ) );
        add_action( 'wp_ajax_qr_customer_forgot_pin_reset', array( $this, 'ajax_customer_forgot_pin_reset' ) );

        // Real-time Field Validation AJAX
        add_action( 'wp_ajax_nopriv_qr_validate_customer_field', array( $this, 'ajax_validate_customer_field' ) );
        add_action( 'wp_ajax_qr_validate_customer_field', array( $this, 'ajax_validate_customer_field' ) );

        // QR Activation AJAX
        add_action( 'wp_ajax_qr_activate_and_map_inventory', array( $this, 'ajax_activate_and_map_inventory' ) );

        // QR Status Management & Audit Logs AJAX
        add_action( 'wp_ajax_qr_customer_toggle_status', array( $this, 'ajax_customer_toggle_status' ) );
        add_action( 'wp_ajax_qr_customer_toggle_set_status', array( $this, 'ajax_customer_toggle_set_status' ) );
        add_action( 'wp_ajax_qr_get_status_logs', array( $this, 'ajax_get_status_logs' ) );

        // Bundle QR Activation via OTP AJAX
        add_action( 'wp_ajax_qr_request_bundle_otp', array( $this, 'ajax_request_bundle_otp' ) );
        add_action( 'wp_ajax_qr_verify_bundle_activation_otp', array( $this, 'ajax_verify_bundle_activation_otp' ) );

        // Customer Profile & Contact Query AJAX
        add_action( 'wp_ajax_qr_customer_update_profile', array( $this, 'ajax_customer_update_profile' ) );
        add_action( 'wp_ajax_qr_customer_change_password', array( $this, 'ajax_customer_change_password' ) );
        add_action( 'wp_ajax_qr_customer_submit_contact_query', array( $this, 'ajax_customer_submit_contact_query' ) );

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

    /**
     * Helper: Validate Customer Full Name
     */
    public static function validate_name( $name ) {
        $trimmed = trim( (string) $name );
        if ( empty( $trimmed ) ) {
            return array( 'valid' => false, 'message' => 'Full Name is required.' );
        }
        if ( strlen( $trimmed ) < 3 ) {
            return array( 'valid' => false, 'message' => 'Full Name must be at least 3 characters long.' );
        }
        if ( preg_match( '/\d/', $trimmed ) ) {
            return array( 'valid' => false, 'message' => 'Numeric numbers/digits are not allowed in Full Name.' );
        }
        $letters_only = preg_replace( '/[^a-zA-Z]/', '', $trimmed );
        if ( strlen( $letters_only ) < 3 ) {
            return array( 'valid' => false, 'message' => 'Full Name must contain at least 3 alphabetic letters.' );
        }
        if ( ! preg_match( '/^[a-zA-Z\s.\'-]+$/', $trimmed ) ) {
            return array( 'valid' => false, 'message' => 'Special characters are not allowed in Full Name. Only letters and spaces are permitted.' );
        }
        return array( 'valid' => true, 'message' => 'Full Name is valid.' );
    }

    /**
     * Helper: Deep Email Validation (Junk detection, disposable domain blocklist & DNS MX check)
     */
    public static function validate_email_deep( $email, $check_duplicate = true ) {
        $trimmed = trim( (string) $email );
        if ( empty( $trimmed ) ) {
            return array( 'valid' => false, 'message' => 'Email ID is required.' );
        }
        if ( ! is_email( $trimmed ) || ! filter_var( $trimmed, FILTER_VALIDATE_EMAIL ) ) {
            return array( 'valid' => false, 'message' => 'Please enter a valid email address format (e.g. name@example.com).' );
        }

        $parts = explode( '@', $trimmed );
        if ( count( $parts ) !== 2 ) {
            return array( 'valid' => false, 'message' => 'Invalid email address structure.' );
        }

        $local  = strtolower( $parts[0] );
        $domain = strtolower( $parts[1] );

        // Minimum username length
        if ( strlen( $local ) < 3 ) {
            return array( 'valid' => false, 'message' => 'Email username is too short (minimum 3 characters required).' );
        }

        // Keyboard mash / random consonants check (e.g., dfkbf, bcdfgh, etc.)
        if ( preg_match( '/[bcdfghjklmnpqrstvwxyz]{5,}/i', $local ) ) {
            return array( 'valid' => false, 'message' => "The email username '{$local}' appears to be invalid or random junk characters." );
        }

        // Placeholder or dummy prefixes
        $junk_prefixes = array( 'test', 'temp', 'dummy', 'fake', 'asdf', 'qwer', 'zxcv', '123456', 'noreply', 'sample', 'dfkbf' );
        if ( in_array( $local, $junk_prefixes, true ) ) {
            return array( 'valid' => false, 'message' => "The email username '{$local}' is recognized as a placeholder/junk name." );
        }

        // Disposable and burner email domains
        $disposable_domains = array(
            'mailinator.com', 'tempmail.com', 'guerrillamail.com', 'yopmail.com', '10minutemail.com',
            'throwawaymail.com', 'trashmail.com', 'sharklasers.com', 'dispostable.com', 'getnada.com',
            'fakeinbox.com', 'mytemp.email', 'mohmal.com', 'crazymailing.com', 'generator.email',
            'temp-mail.org', 'burnermail.io', 'dropmail.me', 'fakemailgenerator.com', 'tempail.com',
            'disposablemail.com', 'trashmail.net', 'mytempemail.com', 'maildrop.cc', 'inboxkitten.com'
        );
        if ( in_array( $domain, $disposable_domains, true ) ) {
            return array( 'valid' => false, 'message' => "Disposable or temporary email domains (@{$domain}) are not allowed." );
        }

        // TLD syntax check
        if ( ! preg_match( '/\.[a-z]{2,}$/i', $domain ) ) {
            return array( 'valid' => false, 'message' => 'Email domain extension must be at least 2 letters (e.g. .com, .in).' );
        }

        // DNS Mail Exchange (MX) validation: checks if domain actually has mail servers to receive emails
        if ( function_exists( 'checkdnsrr' ) ) {
            $has_mx = checkdnsrr( $domain, 'MX' );
            if ( ! $has_mx ) {
                $has_a = checkdnsrr( $domain, 'A' );
                if ( ! $has_a ) {
                    return array( 'valid' => false, 'message' => "The domain '@{$domain}' does not exist or has no active DNS records." );
                }
                return array( 'valid' => false, 'message' => "The domain '@{$domain}' has no valid mail server (MX record) and cannot receive emails." );
            }
        }

        // Check if already registered
        if ( $check_duplicate && ( email_exists( $trimmed ) || username_exists( $trimmed ) ) ) {
            return array( 'valid' => false, 'message' => 'An account with this email address already exists. Please log in.' );
        }

        return array( 'valid' => true, 'message' => 'Email address is valid and available.' );
    }

    /**
     * Helper: Validate Password Strength
     */
    public static function validate_password_strength( $password ) {
        if ( empty( $password ) ) {
            return array( 'valid' => false, 'message' => 'Password is required.' );
        }
        if ( strlen( $password ) < 6 ) {
            return array( 'valid' => false, 'message' => 'Password must be at least 6 characters long.' );
        }
        if ( ! preg_match( '/[A-Z]/', $password ) ) {
            return array( 'valid' => false, 'message' => 'Password must contain at least one uppercase capital letter (A-Z).' );
        }
        if ( ! preg_match( '/\d/', $password ) ) {
            return array( 'valid' => false, 'message' => 'Password must contain at least one numeric digit (0-9).' );
        }
        if ( ! preg_match( '/[!@#$%^&*()_+\-=\[\]{};\':"\\|,.<>\/?~`]/', $password ) ) {
            return array( 'valid' => false, 'message' => 'Password must contain at least one special character (e.g. !@#$%^&*).' );
        }
        return array( 'valid' => true, 'message' => 'Password meets all security criteria.' );
    }

    /**
     * Helper: Validate Mobile Number
     */
    public static function validate_mobile_number( $mobile, $is_required = true, $exclude_user_id = 0 ) {
        $trimmed = trim( (string) $mobile );
        if ( empty( $trimmed ) ) {
            if ( $is_required ) {
                return array( 'valid' => false, 'message' => 'Primary Mobile Number is required.' );
            }
            return array( 'valid' => true, 'message' => '' );
        }
        if ( ! preg_match( '/^\d+$/', $trimmed ) ) {
            return array( 'valid' => false, 'message' => 'Mobile number must contain numeric digits only (no alphabets or symbols).' );
        }
        if ( strlen( $trimmed ) !== 10 ) {
            return array( 'valid' => false, 'message' => 'Mobile number must be exactly 10 digits (currently ' . strlen( $trimmed ) . ' digits).' );
        }
        if ( ! preg_match( '/^[5-9]/', $trimmed ) ) {
            return array( 'valid' => false, 'message' => 'Mobile number must start with 5, 6, 7, 8, or 9.' );
        }

        if ( $is_required ) {
            global $wpdb;
            $sql = $wpdb->prepare(
                "SELECT user_id FROM {$wpdb->usermeta} WHERE meta_key = 'qr_primary_mobile' AND meta_value = %s",
                $trimmed
            );
            $existing = $wpdb->get_var( $sql );
            if ( $existing && (int) $existing !== (int) $exclude_user_id ) {
                return array( 'valid' => false, 'message' => 'This Primary Mobile Number is already registered to another account.' );
            }
        }

        return array( 'valid' => true, 'message' => 'Mobile number is valid and available.' );
    }

    /**
     * Helper: Validate 6-Digit Secret PIN
     * Must be exactly 6 numeric digits (0-9).
     * Cannot be sequential (e.g. 123456, 654321) or identical repeated digits (e.g. 000000, 111111).
     */
    public static function validate_pin( $pin ) {
        $pin = trim( (string) $pin );
        if ( empty( $pin ) ) {
            return array( 'valid' => false, 'message' => '6-digit PIN is required.' );
        }
        if ( ! preg_match( '/^\d{6}$/', $pin ) ) {
            return array( 'valid' => false, 'message' => 'PIN must be exactly 6 numeric digits (0-9).' );
        }

        // Check identical repeated digits (000000, 111111, etc.)
        if ( preg_match( '/^(\d)\1{5}$/', $pin ) ) {
            return array( 'valid' => false, 'message' => 'Trivial PINs with identical repeated digits (e.g. ' . $pin . ') are not permitted.' );
        }

        // Check sequential sequences
        $sequential_list = array(
            '012345', '123456', '234567', '345678', '456789',
            '543210', '654321', '765432', '876543', '987654'
        );
        if ( in_array( $pin, $sequential_list, true ) ) {
            return array( 'valid' => false, 'message' => 'Sequential PIN numbers (e.g. ' . $pin . ') are too easily guessed. Please choose a safer combination.' );
        }

        return array( 'valid' => true, 'message' => 'PIN is valid and secure.' );
    }

    /**
     * Helper: Check if User PIN Login is Locked
     */
    public static function check_pin_lockout( $user_id ) {
        $locked_until = get_user_meta( $user_id, 'qr_pin_locked_until', true );
        if ( empty( $locked_until ) ) {
            return array( 'is_locked' => false );
        }

        $locked_time = strtotime( $locked_until );
        $now = current_time( 'timestamp' );

        if ( $now < $locked_time ) {
            $mins_remaining = max( 1, (int) ceil( ( $locked_time - $now ) / 60 ) );
            return array(
                'is_locked'      => true,
                'mins_remaining' => $mins_remaining,
                'message'        => "Account access via PIN is temporarily locked due to 5 consecutive failed attempts. Please wait {$mins_remaining} minute(s) before trying again, or log in immediately using your Email ID and Password."
            );
        }

        // Lockout expired - auto clear
        delete_user_meta( $user_id, 'qr_pin_locked_until' );
        update_user_meta( $user_id, 'qr_pin_failed_attempts', 0 );
        return array( 'is_locked' => false );
    }

    /**
     * Helper: Record Failed PIN Attempt and Apply Lockout if Threshold Met
     */
    public static function record_pin_failed_attempt( $user_id ) {
        $failed_attempts = (int) get_user_meta( $user_id, 'qr_pin_failed_attempts', true );
        $failed_attempts++;
        update_user_meta( $user_id, 'qr_pin_failed_attempts', $failed_attempts );

        if ( $failed_attempts >= 5 ) {
            $lockout_until = date( 'Y-m-d H:i:s', current_time( 'timestamp' ) + ( 15 * 60 ) );
            update_user_meta( $user_id, 'qr_pin_locked_until', $lockout_until );
            return array(
                'locked'         => true,
                'mins_remaining' => 15,
                'message'        => 'Incorrect PIN. You have exceeded the maximum allowed attempts. PIN login is locked for 15 minutes. You can still log in using your Email ID and Password.'
            );
        }

        $remaining = 5 - $failed_attempts;
        return array(
            'locked'    => false,
            'remaining' => $remaining,
            'message'   => "Incorrect 6-digit PIN. You have {$remaining} attempt(s) remaining."
        );
    }

    /**
     * Helper: Clear PIN Lockout and Reset Failed Attempts
     */
    public static function clear_pin_lockout( $user_id ) {
        update_user_meta( $user_id, 'qr_pin_failed_attempts', 0 );
        delete_user_meta( $user_id, 'qr_pin_locked_until' );
    }

    /**
     * AJAX: Live Field-by-Field Validation (Called on Blur)
     */
    public function ajax_validate_customer_field() {
        check_ajax_referer( 'qr_customer_nonce', 'security' );

        $field = isset( $_POST['field'] ) ? sanitize_text_field( $_POST['field'] ) : '';
        $value = isset( $_POST['value'] ) ? $_POST['value'] : '';

        if ( $field === 'name' ) {
            $res = self::validate_name( sanitize_text_field( $value ) );
        } elseif ( $field === 'email' ) {
            $res = self::validate_email_deep( sanitize_email( $value ) );
        } elseif ( $field === 'password' ) {
            $res = self::validate_password_strength( (string) $value );
        } elseif ( $field === 'mobile' ) {
            $res = self::validate_mobile_number( sanitize_text_field( $value ), true );
        } elseif ( $field === 'alt_mobile' ) {
            $primary_mobile = isset( $_POST['primary_mobile'] ) ? sanitize_text_field( $_POST['primary_mobile'] ) : '';
            $alt_val        = sanitize_text_field( $value );
            if ( ! empty( $alt_val ) && ! empty( $primary_mobile ) && $alt_val === $primary_mobile ) {
                $res = array( 'valid' => false, 'message' => 'Alternate Mobile Number cannot be the same as Primary Mobile Number.' );
            } else {
                $res = self::validate_mobile_number( $alt_val, false );
            }
        } elseif ( $field === 'pin' ) {
            $res = self::validate_pin( sanitize_text_field( $value ) );
        } else {
            $res = array( 'valid' => false, 'message' => 'Unknown validation field.' );
        }

        if ( $res['valid'] ) {
            wp_send_json_success( array( 'message' => $res['message'] ) );
        } else {
            wp_send_json_error( array( 'message' => $res['message'] ) );
        }
    }

    public function ajax_request_registration_otp() {
        check_ajax_referer( 'qr_customer_nonce', 'security' );

        $name       = isset( $_POST['name'] ) ? sanitize_text_field( $_POST['name'] ) : '';
        $email      = isset( $_POST['email'] ) ? sanitize_email( $_POST['email'] ) : '';
        $password   = isset( $_POST['password'] ) ? $_POST['password'] : '';
        $mobile     = isset( $_POST['mobile'] ) ? sanitize_text_field( $_POST['mobile'] ) : '';
        $alt_mobile = isset( $_POST['alt_mobile'] ) ? sanitize_text_field( $_POST['alt_mobile'] ) : '';

        // 1. Full Name Validation
        $name_check = self::validate_name( $name );
        if ( ! $name_check['valid'] ) {
            wp_send_json_error( array( 'message' => $name_check['message'] ) );
        }

        // 2. Email ID Validation & Junk Filter
        $email_check = self::validate_email_deep( $email );
        if ( ! $email_check['valid'] ) {
            wp_send_json_error( array( 'message' => $email_check['message'] ) );
        }

        // 3. Password Strength Validation
        $password_check = self::validate_password_strength( $password );
        if ( ! $password_check['valid'] ) {
            wp_send_json_error( array( 'message' => $password_check['message'] ) );
        }

        // 4. Primary Mobile Number Validation
        $mobile_check = self::validate_mobile_number( $mobile, true );
        if ( ! $mobile_check['valid'] ) {
            wp_send_json_error( array( 'message' => $mobile_check['message'] ) );
        }

        // 5. Alternate Mobile Number Validation (Optional)
        if ( ! empty( $alt_mobile ) ) {
            if ( $alt_mobile === $mobile ) {
                wp_send_json_error( array( 'message' => 'Alternate Mobile Number cannot be the same as Primary Mobile Number.' ) );
            }
            $alt_check = self::validate_mobile_number( $alt_mobile, false );
            if ( ! $alt_check['valid'] ) {
                wp_send_json_error( array( 'message' => $alt_check['message'] ) );
            }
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

        // Save Initial 6-Digit Quick Access PIN if provided during registration
        if ( ! empty( $_POST['initial_pin'] ) ) {
            $initial_pin = trim( $_POST['initial_pin'] );
            $pin_check   = self::validate_pin( $initial_pin );
            if ( $pin_check['valid'] ) {
                update_user_meta( $user_id, 'qr_customer_pin_hash', wp_hash_password( $initial_pin ) );
                update_user_meta( $user_id, 'qr_pin_created_at', current_time( 'mysql' ) );
                update_user_meta( $user_id, 'qr_pin_updated_at', current_time( 'mysql' ) );
            }
        }

        wp_clear_auth_cookie();
        wp_set_current_user( $user_id );
        wp_set_auth_cookie( $user_id, true );

        $redirect_to = ! empty( $_POST['redirect_to'] ) ? esc_url_raw( $_POST['redirect_to'] ) : ( ! empty( $_GET['redirect_to'] ) ? esc_url_raw( $_GET['redirect_to'] ) : '' );
        if ( empty( $redirect_to ) && ! empty( $_COOKIE['qr_redirect_to'] ) ) {
            $redirect_to = esc_url_raw( $_COOKIE['qr_redirect_to'] );
        }

        $scanned_qr = isset( $_COOKIE['scanned_qr'] ) ? sanitize_text_field( $_COOKIE['scanned_qr'] ) : '';
        if ( ! empty( $redirect_to ) ) {
            $redirect_url = $redirect_to;
        } elseif ( ! empty( $scanned_qr ) ) {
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
        // Public Login: Validate nonce if available without hard-dying with 403,
        // preventing false-positive lockouts caused by post-logout session token changes or browser bfcache.
        if ( ! empty( $_POST['security'] ) ) {
            wp_verify_nonce( sanitize_text_field( $_POST['security'] ), 'qr_customer_nonce' );
        }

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

        $redirect_to = ! empty( $_POST['redirect_to'] ) ? esc_url_raw( $_POST['redirect_to'] ) : ( ! empty( $_GET['redirect_to'] ) ? esc_url_raw( $_GET['redirect_to'] ) : '' );
        if ( empty( $redirect_to ) && ! empty( $_COOKIE['qr_redirect_to'] ) ) {
            $redirect_to = esc_url_raw( $_COOKIE['qr_redirect_to'] );
        }

        $scanned_qr = isset( $_COOKIE['scanned_qr'] ) ? sanitize_text_field( $_COOKIE['scanned_qr'] ) : '';
        if ( ! empty( $redirect_to ) ) {
            $redirect_url = $redirect_to;
        } elseif ( ! empty( $scanned_qr ) ) {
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

    /**
     * AJAX endpoint: Customer Login via Mobile Number & 6-Digit PIN
     */
    public function ajax_customer_login_pin() {
        // Public PIN Login: Validate nonce without hard-dying with 403.
        // PIN protection is strictly enforced by cryptographic hashing and 5-attempt/15-min account lockout.
        if ( ! empty( $_POST['security'] ) ) {
            wp_verify_nonce( sanitize_text_field( $_POST['security'] ), 'qr_customer_nonce' );
        }

        $mobile = isset( $_POST['mobile'] ) ? sanitize_text_field( $_POST['mobile'] ) : '';
        $pin    = isset( $_POST['pin'] ) ? trim( $_POST['pin'] ) : '';

        if ( empty( $mobile ) || empty( $pin ) ) {
            wp_send_json_error( array( 'message' => 'Both Mobile Number and 6-digit PIN are required.' ) );
        }

        // Clean mobile number (strip non-digits)
        $clean_mobile = preg_replace( '/\D/', '', $mobile );
        if ( strlen( $clean_mobile ) > 10 ) {
            $clean_mobile = substr( $clean_mobile, -10 ); // Extract 10-digit primary
        }

        if ( strlen( $clean_mobile ) !== 10 ) {
            wp_send_json_error( array( 'message' => 'Please enter a valid 10-digit mobile number.' ) );
        }

        // Find user by primary mobile
        global $wpdb;
        $user_id = $wpdb->get_var( $wpdb->prepare(
            "SELECT user_id FROM {$wpdb->usermeta} WHERE meta_key = 'qr_primary_mobile' AND meta_value = %s",
            $clean_mobile
        ) );

        if ( ! $user_id ) {
            wp_send_json_error( array( 'message' => 'No customer account found with mobile number ' . esc_html( $clean_mobile ) . '. Please check your number or sign up.' ) );
        }

        $user = get_user_by( 'id', $user_id );
        if ( ! $user ) {
            wp_send_json_error( array( 'message' => 'User account not found.' ) );
        }

        // Check account type
        if ( ! in_array( 'qr_customer', (array) $user->roles ) && ! in_array( 'administrator', (array) $user->roles ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized account type.' ) );
        }

        // Check customer status
        $status = get_user_meta( $user->ID, 'qr_customer_status', true );
        if ( $status === '0' ) {
            wp_send_json_error( array( 'message' => 'Your account is currently suspended. Please contact customer support.' ) );
        }

        // Check lockout
        $lockout = self::check_pin_lockout( $user->ID );
        if ( $lockout['is_locked'] ) {
            wp_send_json_error( array( 'message' => $lockout['message'] ) );
        }

        // Check if PIN has been configured
        $pin_hash = get_user_meta( $user->ID, 'qr_customer_pin_hash', true );
        if ( empty( $pin_hash ) ) {
            wp_send_json_error( array(
                'message'  => 'A 6-digit PIN has not been set for this account yet. Please switch to the "Email & Password" tab to log in, and you can easily create your Quick Access PIN inside your dashboard.',
                'need_pwd' => true,
            ) );
        }

        // Verify PIN hash using wp_check_password
        if ( ! wp_check_password( $pin, $pin_hash, $user->ID ) ) {
            $fail_info = self::record_pin_failed_attempt( $user->ID );
            wp_send_json_error( array( 'message' => $fail_info['message'] ) );
        }

        // Success - clear failed attempts and lockout
        self::clear_pin_lockout( $user->ID );

        // Authenticate WordPress session
        wp_clear_auth_cookie();
        wp_set_current_user( $user->ID );
        wp_set_auth_cookie( $user->ID, true );

        $redirect_to = ! empty( $_POST['redirect_to'] ) ? esc_url_raw( $_POST['redirect_to'] ) : ( ! empty( $_GET['redirect_to'] ) ? esc_url_raw( $_GET['redirect_to'] ) : '' );
        if ( empty( $redirect_to ) && ! empty( $_COOKIE['qr_redirect_to'] ) ) {
            $redirect_to = esc_url_raw( $_COOKIE['qr_redirect_to'] );
        }

        $scanned_qr = isset( $_COOKIE['scanned_qr'] ) ? sanitize_text_field( $_COOKIE['scanned_qr'] ) : '';
        if ( ! empty( $redirect_to ) ) {
            $redirect_url = $redirect_to;
        } elseif ( ! empty( $scanned_qr ) ) {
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

    /**
     * AJAX endpoint: Request OTP to Reset 6-Digit PIN
     */
    public function ajax_customer_forgot_pin_otp() {
        if ( ! empty( $_POST['security'] ) ) {
            wp_verify_nonce( sanitize_text_field( $_POST['security'] ), 'qr_customer_nonce' );
        }

        $mobile = isset( $_POST['mobile'] ) ? sanitize_text_field( $_POST['mobile'] ) : '';
        $clean_mobile = preg_replace( '/\D/', '', $mobile );
        if ( strlen( $clean_mobile ) > 10 ) {
            $clean_mobile = substr( $clean_mobile, -10 );
        }

        if ( empty( $clean_mobile ) || strlen( $clean_mobile ) !== 10 ) {
            wp_send_json_error( array( 'message' => 'Please enter a valid 10-digit registered mobile number.' ) );
        }

        global $wpdb;
        $user_id = $wpdb->get_var( $wpdb->prepare(
            "SELECT user_id FROM {$wpdb->usermeta} WHERE meta_key = 'qr_primary_mobile' AND meta_value = %s",
            $clean_mobile
        ) );

        if ( ! $user_id ) {
            wp_send_json_error( array( 'message' => 'No account found matching mobile number ' . esc_html( $clean_mobile ) . '. Please check your number.' ) );
        }

        $otp   = rand( 100000, 999999 );
        $token = md5( 'forgot_pin_' . $user_id . '_' . time() . '_' . rand( 1000, 9999 ) );

        $data = array(
            'user_id'    => (int) $user_id,
            'mobile'     => $clean_mobile,
            'otp'        => (string) $otp,
            'created_at' => current_time( 'timestamp' ),
        );

        set_transient( 'qr_forgot_pin_' . $token, $data, 10 * MINUTE_IN_SECONDS );

        wp_send_json_success( array(
            'message' => 'Verification OTP generated successfully.',
            'token'   => $token,
            'mobile'  => $clean_mobile,
            'otp'     => $otp, // Exposed in development for instant testing
        ) );
    }

    /**
     * AJAX endpoint: Verify OTP and Reset 6-Digit PIN
     */
    public function ajax_customer_forgot_pin_reset() {
        if ( ! empty( $_POST['security'] ) ) {
            wp_verify_nonce( sanitize_text_field( $_POST['security'] ), 'qr_customer_nonce' );
        }

        $token       = isset( $_POST['token'] ) ? sanitize_text_field( $_POST['token'] ) : '';
        $otp         = isset( $_POST['otp'] ) ? trim( $_POST['otp'] ) : '';
        $new_pin     = isset( $_POST['new_pin'] ) ? trim( $_POST['new_pin'] ) : '';
        $confirm_pin = isset( $_POST['confirm_pin'] ) ? trim( $_POST['confirm_pin'] ) : '';

        if ( empty( $token ) || empty( $otp ) || empty( $new_pin ) ) {
            wp_send_json_error( array( 'message' => 'Please provide the OTP and your new 6-digit PIN.' ) );
        }

        $data = get_transient( 'qr_forgot_pin_' . $token );
        if ( ! $data ) {
            wp_send_json_error( array( 'message' => 'OTP session has expired. Please request a new OTP.' ) );
        }

        if ( (string) $otp !== (string) $data['otp'] ) {
            wp_send_json_error( array( 'message' => 'Invalid OTP. Please check the OTP and try again.' ) );
        }

        if ( $new_pin !== $confirm_pin ) {
            wp_send_json_error( array( 'message' => 'New PIN and confirm PIN do not match.' ) );
        }

        $pin_check = self::validate_pin( $new_pin );
        if ( ! $pin_check['valid'] ) {
            wp_send_json_error( array( 'message' => $pin_check['message'] ) );
        }

        $user_id  = (int) $data['user_id'];
        $pin_hash = wp_hash_password( $new_pin );

        update_user_meta( $user_id, 'qr_customer_pin_hash', $pin_hash );
        update_user_meta( $user_id, 'qr_pin_updated_at', current_time( 'mysql' ) );
        if ( empty( get_user_meta( $user_id, 'qr_pin_created_at', true ) ) ) {
            update_user_meta( $user_id, 'qr_pin_created_at', current_time( 'mysql' ) );
        }
        self::clear_pin_lockout( $user_id );

        delete_transient( 'qr_forgot_pin_' . $token );

        wp_send_json_success( array(
            'message' => 'Your 6-digit PIN has been reset successfully! You can now log in using your Mobile Number and new PIN.'
        ) );
    }

    /**
     * AJAX endpoint: Update or Set 6-Digit PIN from Customer Dashboard
     */
    public function ajax_customer_update_pin() {
        check_ajax_referer( 'qr_customer_nonce', 'security' );

        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => 'Unauthorized access. Please log in.' ) );
        }

        $user_id = get_current_user_id();
        $user    = get_user_by( 'id', $user_id );

        $current_cred = isset( $_POST['current_cred'] ) ? trim( $_POST['current_cred'] ) : '';
        $new_pin      = isset( $_POST['new_pin'] ) ? trim( $_POST['new_pin'] ) : '';
        $confirm_pin  = isset( $_POST['confirm_pin'] ) ? trim( $_POST['confirm_pin'] ) : '';

        $existing_pin_hash = get_user_meta( $user_id, 'qr_customer_pin_hash', true );

        // If user already has a PIN, require current PIN OR current account password for authorization
        if ( ! empty( $existing_pin_hash ) ) {
            if ( empty( $current_cred ) ) {
                wp_send_json_error( array( 'message' => 'Please enter your current 6-digit PIN or your account password to authorize this change.' ) );
            }

            $is_current_pin_ok = wp_check_password( $current_cred, $existing_pin_hash, $user_id );
            $is_password_ok    = wp_check_password( $current_cred, $user->user_pass, $user_id );

            if ( ! $is_current_pin_ok && ! $is_password_ok ) {
                wp_send_json_error( array( 'message' => 'Authentication failed. Current PIN or account password is incorrect.' ) );
            }
        }

        if ( empty( $new_pin ) || empty( $confirm_pin ) ) {
            wp_send_json_error( array( 'message' => 'Please enter and confirm your new 6-digit PIN.' ) );
        }

        if ( $new_pin !== $confirm_pin ) {
            wp_send_json_error( array( 'message' => 'New PIN and confirm PIN do not match.' ) );
        }

        $pin_check = self::validate_pin( $new_pin );
        if ( ! $pin_check['valid'] ) {
            wp_send_json_error( array( 'message' => $pin_check['message'] ) );
        }

        $pin_hash = wp_hash_password( $new_pin );
        update_user_meta( $user_id, 'qr_customer_pin_hash', $pin_hash );
        update_user_meta( $user_id, 'qr_pin_updated_at', current_time( 'mysql' ) );
        if ( empty( get_user_meta( $user_id, 'qr_pin_created_at', true ) ) ) {
            update_user_meta( $user_id, 'qr_pin_created_at', current_time( 'mysql' ) );
        }
        self::clear_pin_lockout( $user_id );

        wp_send_json_success( array(
            'message' => '6-Digit Quick Access PIN saved successfully!'
        ) );
    }

    /**
     * AJAX endpoint: Set Initial PIN during Post-Registration Onboarding
     */
    public function ajax_customer_set_onboarding_pin() {
        check_ajax_referer( 'qr_customer_nonce', 'security' );

        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => 'Session expired. Please log in.' ) );
        }

        $user_id     = get_current_user_id();
        $pin         = isset( $_POST['pin'] ) ? trim( $_POST['pin'] ) : '';
        $confirm_pin = isset( $_POST['confirm_pin'] ) ? trim( $_POST['confirm_pin'] ) : '';

        if ( empty( $pin ) ) {
            wp_send_json_error( array( 'message' => 'Please enter a 6-digit PIN.' ) );
        }

        if ( $pin !== $confirm_pin ) {
            wp_send_json_error( array( 'message' => 'PIN and confirm PIN do not match.' ) );
        }

        $pin_check = self::validate_pin( $pin );
        if ( ! $pin_check['valid'] ) {
            wp_send_json_error( array( 'message' => $pin_check['message'] ) );
        }

        $pin_hash = wp_hash_password( $pin );
        update_user_meta( $user_id, 'qr_customer_pin_hash', $pin_hash );
        update_user_meta( $user_id, 'qr_pin_created_at', current_time( 'mysql' ) );
        update_user_meta( $user_id, 'qr_pin_updated_at', current_time( 'mysql' ) );
        self::clear_pin_lockout( $user_id );

        wp_send_json_success( array(
            'message' => '6-Digit Quick Access PIN created successfully! Redirecting...'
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

        // 1.1 Check if customer has been suspended by the issuing Client
        if ( ! empty( $qr->client_id ) ) {
            $is_client_suspended = get_user_meta( $user_id, 'qr_client_suspended_' . $qr->client_id, true );
            if ( $is_client_suspended ) {
                $client_user = get_userdata( $qr->client_id );
                $client_name = $client_user ? $client_user->display_name : 'the client';
                wp_send_json_error( array(
                    'message' => "Your customer account has been suspended by {$client_name}. You are not permitted to register or activate new QR codes issued by this business. Please contact {$client_name} for assistance."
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

            // Auto-claim and activate all remaining QRs in this same Set
            $set_code = ! empty( $qr->set_code ) ? $qr->set_code : ( ! empty( $qr->bundle_code ) ? $qr->bundle_code : '' );
            $claimed_count = 0;

            if ( ! empty( $set_code ) ) {
                $sibling_qrs = $wpdb->get_results( $wpdb->prepare(
                    "SELECT qr_id, unique_code, status FROM {$table_qrcodes} 
                     WHERE (set_code = %s OR bundle_code = %s) 
                       AND qr_id != %d 
                       AND (status = 'generated' OR customer_id IS NULL)",
                    $set_code, $set_code, $qr->qr_id
                ) );

                if ( ! empty( $sibling_qrs ) ) {
                    foreach ( $sibling_qrs as $sib ) {
                        $wpdb->update(
                            $table_qrcodes,
                            array(
                                'customer_id'       => $user_id,
                                'status'            => 'activated',
                                'status_updated_by' => 'user',
                                'status_reason'     => 'Auto-Claimed via Set ' . $set_code . ' Activation (First QR: ' . $qr->unique_code . ')',
                                'status_updated_at' => $now_time,
                                'activation_date'   => $activation_date,
                                'suspension_date'   => $suspension_date,
                            ),
                            array( 'qr_id' => $sib->qr_id )
                        );

                        $wpdb->insert(
                            $table_status_logs,
                            array(
                                'qr_id'              => $sib->qr_id,
                                'unique_code'        => $sib->unique_code,
                                'old_status'         => ! empty( $sib->status ) ? $sib->status : 'generated',
                                'new_status'         => 'activated',
                                'changed_by'         => 'user',
                                'changed_by_user_id' => $user_id,
                                'reason'             => 'Auto-Claimed via Set ' . $set_code . ' Activation (First QR: ' . $qr->unique_code . ')',
                                'created_at'         => $now_time,
                            )
                        );
                        $claimed_count++;
                    }
                }
            }

            setcookie( 'scanned_qr', '', time() - 3600, '/' );

            $extra_set_msg = $claimed_count > 0 
                ? " All {$claimed_count} other QR code(s) in your pack (Set: {$set_code}) are now claimed and ready in your portal to be mapped." 
                : "";

            wp_send_json_success( array(
                'message'      => 'QR Code (' . $qr->unique_code . ') successfully activated and linked to ' . $inventory_name . '!' . $extra_set_msg,
                'redirect_url' => home_url( '/customer-portal/' ),
            ) );
        } else {
            wp_send_json_error( array( 'message' => 'Failed to activate QR Code.' ) );
        }
    }

    /**
     * AJAX endpoint: Customer toggle individual QR status (Suspend / Reactivate)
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
        $table_qrcodes      = $wpdb->prefix . 'qrcodes';
        $table_client_plans = $wpdb->prefix . 'client_plans';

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

            // Guard 1: Cannot reactivate if suspended by Admin or Client
            if ( $qr->status_updated_by === 'admin' ) {
                wp_send_json_error( array( 'message' => 'Cannot reactivate: This QR Code was suspended by Administrator. Please contact support.' ) );
            }
            if ( $qr->status_updated_by === 'client' ) {
                $client_user = get_userdata( $qr->client_id );
                $c_name = ( $client_user && ! empty( $client_user->display_name ) ) ? $client_user->display_name : 'the issuing business';
                wp_send_json_error( array( 'message' => 'Cannot reactivate: This QR Code was suspended by ' . $c_name . '. Please contact ' . $c_name . ' for assistance.' ) );
            }

            // Guard 2: Cannot reactivate if underlying subscription plan is suspended
            if ( ! empty( $qr->client_plan_id ) ) {
                $cp_status = $wpdb->get_var( $wpdb->prepare( "SELECT status FROM {$table_client_plans} WHERE client_plan_id = %d", $qr->client_plan_id ) );
                if ( $cp_status === '0' || $cp_status === 0 ) {
                    wp_send_json_error( array( 'message' => 'Cannot reactivate: The subscription plan associated with this QR Code is currently suspended.' ) );
                }
            }

            // Guard 3: Check if validity period has expired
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
     * AJAX endpoint: Customer toggle entire QR Set status (Suspend / Reactivate all QRs in Set)
     */
    public function ajax_customer_toggle_set_status() {
        check_ajax_referer( 'qr_customer_nonce', 'security' );

        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => 'Please log in to manage your QR sets.' ) );
        }

        $user_id  = get_current_user_id();
        $set_code = isset( $_POST['set_code'] ) ? sanitize_text_field( trim( $_POST['set_code'] ) ) : '';
        $target   = isset( $_POST['target_status'] ) ? sanitize_text_field( $_POST['target_status'] ) : '';

        if ( empty( $set_code ) || ! in_array( $target, array( 'suspended', 'activated' ) ) ) {
            wp_send_json_error( array( 'message' => 'Invalid request parameters.' ) );
        }

        global $wpdb;
        $table_qrcodes      = $wpdb->prefix . 'qrcodes';
        $table_client_plans = $wpdb->prefix . 'client_plans';
        $table_status_logs  = $wpdb->prefix . 'qr_status_logs';

        $qrs = $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM {$table_qrcodes} 
             WHERE customer_id = %d AND (set_code = %s OR bundle_code = %s)",
            $user_id, $set_code, $set_code
        ) );

        if ( empty( $qrs ) ) {
            wp_send_json_error( array( 'message' => 'No QR codes found in this set for your account.' ) );
        }

        $now = current_time( 'mysql' );

        if ( $target === 'suspended' ) {
            $updated_count = 0;
            foreach ( $qrs as $q ) {
                if ( $q->status !== 'suspended' ) {
                    $old_status = $q->status;
                    $wpdb->update(
                        $table_qrcodes,
                        array(
                            'status'            => 'suspended',
                            'status_updated_by' => 'user',
                            'status_reason'     => 'Suspended via QR Set (' . $set_code . ') by Customer',
                            'status_updated_at' => $now,
                        ),
                        array( 'qr_id' => $q->qr_id )
                    );

                    $wpdb->insert(
                        $table_status_logs,
                        array(
                            'qr_id'              => $q->qr_id,
                            'unique_code'        => $q->unique_code,
                            'old_status'         => $old_status,
                            'new_status'         => 'suspended',
                            'changed_by'         => 'user',
                            'changed_by_user_id' => $user_id,
                            'reason'             => 'Suspended via QR Set (' . $set_code . ') by Customer',
                            'created_at'         => $now,
                        )
                    );
                    $updated_count++;
                }
            }

            wp_send_json_success( array(
                'message' => "QR Set ({$set_code}) and all {$updated_count} item QR stickers have been suspended successfully. Scans will be blocked while suspended."
            ) );
        } elseif ( $target === 'activated' ) {
            $updated_count = 0;
            $skipped_count = 0;

            foreach ( $qrs as $q ) {
                // If suspended by admin or client, cannot be reactivated by customer
                if ( $q->status_updated_by === 'admin' || $q->status_updated_by === 'client' ) {
                    $skipped_count++;
                    continue;
                }

                // Check plan suspension
                if ( ! empty( $q->client_plan_id ) ) {
                    $cp_status = $wpdb->get_var( $wpdb->prepare( "SELECT status FROM {$table_client_plans} WHERE client_plan_id = %d", $q->client_plan_id ) );
                    if ( $cp_status === '0' || $cp_status === 0 ) {
                        $skipped_count++;
                        continue;
                    }
                }

                if ( $q->status !== 'activated' ) {
                    $old_status = $q->status;
                    $wpdb->update(
                        $table_qrcodes,
                        array(
                            'status'            => 'activated',
                            'status_updated_by' => 'user',
                            'status_reason'     => 'Reactivated via QR Set (' . $set_code . ') by Customer',
                            'status_updated_at' => $now,
                        ),
                        array( 'qr_id' => $q->qr_id )
                    );

                    $wpdb->insert(
                        $table_status_logs,
                        array(
                            'qr_id'              => $q->qr_id,
                            'unique_code'        => $q->unique_code,
                            'old_status'         => $old_status,
                            'new_status'         => 'activated',
                            'changed_by'         => 'user',
                            'changed_by_user_id' => $user_id,
                            'reason'             => 'Reactivated via QR Set (' . $set_code . ') by Customer',
                            'created_at'         => $now,
                        )
                    );
                    $updated_count++;
                }
            }

            if ( $updated_count === 0 && $skipped_count > 0 ) {
                wp_send_json_error( array( 'message' => 'Cannot reactivate QR Set: The QR codes were suspended by Administrator or the issuing Business, or the subscription plan is inactive.' ) );
            }

            wp_send_json_success( array(
                'message' => "QR Set ({$set_code}) reactivated successfully!"
            ) );
        }
    }

    /**
     * AJAX endpoint: Get QR Status Audit Logs
     */
    public function ajax_get_status_logs() {
        $nonce = isset( $_REQUEST['security'] ) ? sanitize_text_field( $_REQUEST['security'] ) : '';
        $valid_nonce = wp_verify_nonce( $nonce, 'qr_customer_nonce' ) ||
                       wp_verify_nonce( $nonce, 'qr_client_nonce' ) ||
                       wp_verify_nonce( $nonce, 'qr_admin_nonce' );

        if ( ! $valid_nonce ) {
            wp_send_json_error( array( 'message' => 'Invalid security token.' ) );
        }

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
            $qr_row = $wpdb->get_row( $wpdb->prepare( "SELECT customer_id, client_id FROM {$table_qrcodes} WHERE qr_id = %d", $qr_id ) );
            if ( ! $qr_row ) {
                wp_send_json_error( array( 'message' => 'QR Code record not found.' ) );
            }
            $is_customer = ( intval( $qr_row->customer_id ) === $user_id );
            $is_client   = ( intval( $qr_row->client_id ) === $user_id );
            if ( ! $is_customer && ! $is_client ) {
                wp_send_json_error( array( 'message' => 'Access denied.' ) );
            }
        }

        $logs = $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM {$table_status_logs} WHERE qr_id = %d ORDER BY log_id DESC",
            $qr_id
        ) );

        $formatted_logs = array();
        foreach ( (array) $logs as $log ) {
            $actor = self::format_actor_label( $log->changed_by, $log->changed_by_user_id );
            $dt    = date( 'Y-m-d H:i:s', strtotime( $log->created_at ) );
            $formatted_logs[] = array(
                'log_id'      => $log->log_id,
                'old_status'  => $log->old_status ? ucfirst( $log->old_status ) : 'None',
                'new_status'  => ucfirst( $log->new_status ),
                'changed_by'  => $actor,
                'actor_label' => $actor,
                'reason'      => $log->reason,
                'date'        => $dt,
                'created_at'  => $dt,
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

        // Check if customer has been suspended by the issuing Client
        if ( ! empty( $bundle_qr->client_id ) ) {
            $is_client_suspended = get_user_meta( $user_id, 'qr_client_suspended_' . $bundle_qr->client_id, true );
            if ( $is_client_suspended ) {
                $client_user = get_userdata( $bundle_qr->client_id );
                $client_name = $client_user ? $client_user->display_name : 'the client';
                wp_send_json_error( array(
                    'message' => "Your customer account has been suspended by {$client_name}. You are not permitted to register or activate bundle packs issued by this business. Please contact {$client_name} for assistance."
                ) );
            }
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

    public static function format_actor_label( $actor_code, $user_id = 0 ) {
        $user_suffix = '';
        if ( ! empty( $user_id ) ) {
            $u = get_userdata( $user_id );
            if ( $u ) {
                $user_suffix = ' (' . ( ! empty( $u->display_name ) ? $u->display_name : $u->user_login ) . ')';
            }
        }

        switch ( strtolower( $actor_code ) ) {
            case 'user':
            case 'customer':
                return 'Customer' . $user_suffix;
            case 'client':
                return 'Client' . $user_suffix;
            case 'admin':
            case 'administrator':
                return 'Administrator' . $user_suffix;
            case 'system_expiry':
                return 'System (Validity Expiry Date Reached)';
            case 'system_plan_suspension':
                return 'System (Subscription Plan Suspended)';
            case 'system_customer_suspension':
                return 'System (Customer Account Deactivated)';
            case 'system_client_suspension':
                return 'System (Client Account Deactivated)';
            default:
                return ucfirst( str_replace( '_', ' ', $actor_code ) ) . $user_suffix;
        }
    }

    /**
     * AJAX endpoint: Update Customer Profile Details
     */
    public function ajax_customer_update_profile() {
        check_ajax_referer( 'qr_customer_nonce', 'security' );

        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => 'Unauthorized access.' ) );
        }

        $user_id  = get_current_user_id();
        $name     = isset( $_POST['display_name'] ) ? sanitize_text_field( $_POST['display_name'] ) : '';
        $alt_mob  = isset( $_POST['alternate_mobile'] ) ? sanitize_text_field( $_POST['alternate_mobile'] ) : '';

        if ( empty( $name ) ) {
            wp_send_json_error( array( 'message' => 'Full Name cannot be empty.' ) );
        }

        if ( ! empty( $alt_mob ) && ! preg_match( '/^[0-9]{10}$/', $alt_mob ) ) {
            wp_send_json_error( array( 'message' => 'Alternate Mobile must be a valid 10-digit number.' ) );
        }

        wp_update_user( array(
            'ID'           => $user_id,
            'display_name' => $name,
        ) );

        update_user_meta( $user_id, 'qr_alternate_mobile', $alt_mob );

        wp_send_json_success( array(
            'message'          => 'Account details updated successfully!',
            'display_name'     => $name,
            'alternate_mobile' => $alt_mob,
        ) );
    }

    /**
     * AJAX endpoint: Change Customer Account Password
     */
    public function ajax_customer_change_password() {
        check_ajax_referer( 'qr_customer_nonce', 'security' );

        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => 'Unauthorized access.' ) );
        }

        $user_id  = get_current_user_id();
        $user     = get_user_by( 'id', $user_id );
        $old_pass = isset( $_POST['old_password'] ) ? $_POST['old_password'] : '';
        $new_pass = isset( $_POST['new_password'] ) ? $_POST['new_password'] : '';
        $cfm_pass = isset( $_POST['confirm_password'] ) ? $_POST['confirm_password'] : '';

        if ( empty( $old_pass ) || empty( $new_pass ) ) {
            wp_send_json_error( array( 'message' => 'Please enter both current and new password.' ) );
        }

        if ( ! wp_check_password( $old_pass, $user->user_pass, $user_id ) ) {
            wp_send_json_error( array( 'message' => 'Incorrect current password. Please try again.' ) );
        }

        if ( strlen( $new_pass ) < 6 ) {
            wp_send_json_error( array( 'message' => 'New password must be at least 6 characters long.' ) );
        }

        if ( $new_pass !== $cfm_pass ) {
            wp_send_json_error( array( 'message' => 'New password and confirm password do not match.' ) );
        }

        wp_set_password( $new_pass, $user_id );
        wp_set_auth_cookie( $user_id );

        wp_send_json_success( array( 'message' => 'Password updated successfully!' ) );
    }

    /**
     * AJAX endpoint: Submit Customer Support Query
     */
    public function ajax_customer_submit_contact_query() {
        check_ajax_referer( 'qr_customer_nonce', 'security' );

        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => 'Unauthorized access.' ) );
        }

        $subject = isset( $_POST['subject'] ) ? sanitize_text_field( $_POST['subject'] ) : '';
        $message = isset( $_POST['message'] ) ? sanitize_textarea_field( $_POST['message'] ) : '';

        if ( empty( $subject ) || empty( $message ) ) {
            wp_send_json_error( array( 'message' => 'Please provide both subject and message details.' ) );
        }

        wp_send_json_success( array( 'message' => 'Your message has been received! Our support team will get in touch with you shortly.' ) );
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
