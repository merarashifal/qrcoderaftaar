<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class QR_Project_Call_Transactions {

    public function __construct() {
        // Public and logged-in AJAX endpoints for initiating call session
        add_action( 'wp_ajax_qr_initiate_call_session', array( $this, 'ajax_initiate_call_session' ) );
        add_action( 'wp_ajax_nopriv_qr_initiate_call_session', array( $this, 'ajax_initiate_call_session' ) );

        // AJAX endpoint for updating call transaction (IVR webhook or admin)
        add_action( 'wp_ajax_qr_update_call_transaction', array( $this, 'ajax_update_call_transaction' ) );
    }

    /**
     * Generate unique, high-entropy transaction ID
     * Format: TXN-YYYYMMDDHHIISS-XXXXXX (e.g. TXN-20261026143522-9A8B7C)
     */
    public static function generate_transaction_id() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'call_transactions';

        for ( $i = 0; $i < 5; $i++ ) {
            $txn_id = 'TXN-' . gmdate( 'YmdHis' ) . '-' . strtoupper( wp_generate_password( 6, false, false ) );
            $exists = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table_name} WHERE transaction_id = %s LIMIT 1", $txn_id ) );
            if ( ! $exists ) {
                return $txn_id;
            }
        }

        return 'TXN-' . gmdate( 'YmdHis' ) . '-' . strtoupper( wp_generate_password( 8, false, false ) );
    }

    /**
     * Dynamically assign a random 5 numeric digit extension (10000 - 99999)
     * Avoids recently active collisions on the same pilot number
     */
    public static function generate_extension( $pilot_number = '' ) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'call_transactions';

        // Attempt up to 10 times to pick an unused 5-digit number
        for ( $attempt = 0; $attempt < 10; $attempt++ ) {
            $ext = (string) wp_rand( 10000, 99999 );

            if ( empty( $pilot_number ) ) {
                return $ext;
            }

            // Check if this extension was assigned to an active/initiated call in the last 15 minutes
            $cutoff = date( 'Y-m-d H:i:s', strtotime( current_time( 'mysql' ) ) - ( 15 * MINUTE_IN_SECONDS ) );
            $recent_collision = $wpdb->get_var( $wpdb->prepare(
                "SELECT id FROM {$table_name} 
                 WHERE pilot_number = %s 
                   AND extension = %s 
                   AND status IN ('initiated', 'ringing', 'connected') 
                   AND created_at >= %s 
                 LIMIT 1",
                $pilot_number,
                $ext,
                $cutoff
            ) );

            if ( ! $recent_collision ) {
                return $ext;
            }
        }

        // Fallback: 5-digit random
        return (string) wp_rand( 10000, 99999 );
    }

    /**
     * Normalize phone numbers to clean international format (+91...)
     */
    public static function clean_phone_number( $phone ) {
        $cleaned = preg_replace( '/[^0-9+]/', '', (string) $phone );
        if ( empty( $cleaned ) ) {
            return '';
        }
        if ( strlen( $cleaned ) === 10 && substr( $cleaned, 0, 1 ) !== '+' ) {
            return '+91' . $cleaned;
        }
        return $cleaned;
    }

    /**
     * Initiate a call session, log transaction, and construct dynamic dial string
     *
     * @param string $qr_code Unique QR code string
     * @param string $contact_type 'primary' or 'alternate'
     * @param string|null $calling_party Optional calling party phone number
     * @return array|WP_Error
     */
    public static function initiate_call( $qr_code, $contact_type = 'primary', $calling_party = null ) {
        global $wpdb;
        $table_qrcodes      = $wpdb->prefix . 'qrcodes';
        $table_transactions = $wpdb->prefix . 'call_transactions';

        $qr_code = sanitize_text_field( trim( $qr_code ) );
        if ( empty( $qr_code ) ) {
            return new WP_Error( 'invalid_qr', __( 'No QR code provided.', 'qr-project' ) );
        }

        // 1. Fetch QR Code record
        $qr = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$table_qrcodes} WHERE unique_code = %s LIMIT 1",
            $qr_code
        ) );

        if ( ! $qr ) {
            return new WP_Error( 'not_found', __( 'QR code not found in system.', 'qr-project' ) );
        }

        if ( $qr->status !== 'activated' ) {
            return new WP_Error( 'not_activated', sprintf( __( 'This QR code is currently %s and cannot receive calls.', 'qr-project' ), esc_html( $qr->status ) ) );
        }

        if ( empty( $qr->customer_id ) ) {
            return new WP_Error( 'no_customer', __( 'QR code is not associated with an active customer.', 'qr-project' ) );
        }

        $owner_id = intval( $qr->customer_id );

        // 2. Retrieve QR code owner phone number based on requested contact type
        $contact_type = ( $contact_type === 'alternate' ) ? 'alternate' : 'primary';
        if ( $contact_type === 'alternate' ) {
            $raw_owner_phone = get_user_meta( $owner_id, 'qr_alternate_mobile', true );
            // Fallback to primary if alternate is not configured
            if ( empty( $raw_owner_phone ) ) {
                $raw_owner_phone = get_user_meta( $owner_id, 'qr_primary_mobile', true );
                $contact_type    = 'primary';
            }
        } else {
            $raw_owner_phone = get_user_meta( $owner_id, 'qr_primary_mobile', true );
        }

        $owner_phone = self::clean_phone_number( $raw_owner_phone );
        if ( empty( $owner_phone ) ) {
            return new WP_Error( 'no_owner_phone', __( 'Owner has not configured a valid phone number for this item.', 'qr-project' ) );
        }

        // 3. Fetch default active pilot number
        $pilot = QR_Project_Pilot_Numbers::get_default_pilot_number();
        if ( ! $pilot || intval( $pilot->status ) !== 1 ) {
            return new WP_Error( 'no_pilot_number', __( 'No active pilot number gateway is available on the platform.', 'qr-project' ) );
        }

        // Standardize pilot dial string base (remove spaces, retain +)
        $clean_pilot = preg_replace( '/[^0-9+]/', '', (string) $pilot->full_number );
        if ( empty( $clean_pilot ) ) {
            $clean_pilot = preg_replace( '/[^0-9+]/', '', (string) $pilot->country_code . (string) $pilot->phone_number );
        }

        // 4. Dynamically assign random 5 numeric digit extension
        $extension = self::generate_extension( $clean_pilot );

        // 5. Construct dial string separated by comma: <pilot_number>,<extension>
        $dial_string = $clean_pilot . ',' . $extension;
        $dial_url    = 'tel:' . $dial_string;

        // 6. Generate Transaction ID
        $transaction_id = self::generate_transaction_id();

        // 7. Extract Caller metadata
        $caller_ip = '';
        if ( ! empty( $_SERVER['HTTP_CLIENT_IP'] ) ) {
            $caller_ip = sanitize_text_field( wp_unslash( $_SERVER['HTTP_CLIENT_IP'] ) );
        } elseif ( ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
            $caller_ip = sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FORWARDED_FOR'] ) );
        } elseif ( ! empty( $_SERVER['REMOTE_ADDR'] ) ) {
            $caller_ip = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) );
        }
        $caller_user_agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';

        $calling_party_clean = ! empty( $calling_party ) ? self::clean_phone_number( $calling_party ) : null;

        $now = current_time( 'mysql' );

        // 8. Insert record into wp_call_transactions
        $inserted = $wpdb->insert(
            $table_transactions,
            array(
                'transaction_id'       => $transaction_id,
                'qr_id'                => $qr->qr_id,
                'qr_code'              => $qr->unique_code,
                'customer_id'          => $owner_id,
                'contact_type'         => $contact_type,
                'qr_owner_number'      => $owner_phone,
                'extension'            => $extension,
                'pilot_number'         => $clean_pilot,
                'calling_party_number' => $calling_party_clean,
                'status'               => 'initiated',
                'call_duration'        => 0,
                'dial_url'             => $dial_url,
                'caller_ip'            => $caller_ip,
                'caller_user_agent'    => $caller_user_agent,
                'created_at'           => $now,
                'updated_at'           => $now,
            ),
            array(
                '%s', // transaction_id
                '%d', // qr_id
                '%s', // qr_code
                '%d', // customer_id
                '%s', // contact_type
                '%s', // qr_owner_number
                '%s', // extension
                '%s', // pilot_number
                '%s', // calling_party_number
                '%s', // status
                '%d', // call_duration
                '%s', // dial_url
                '%s', // caller_ip
                '%s', // caller_user_agent
                '%s', // created_at
                '%s', // updated_at
            )
        );

        if ( false === $inserted ) {
            return new WP_Error( 'db_insert_failed', __( 'Could not log call transaction into database.', 'qr-project' ) );
        }

        $record_id = $wpdb->insert_id;

        return array(
            'id'             => $record_id,
            'transaction_id' => $transaction_id,
            'qr_code'        => $qr->unique_code,
            'qr_id'          => $qr->qr_id,
            'contact_type'   => $contact_type,
            'qr_owner_number'=> $owner_phone,
            'extension'      => $extension,
            'pilot_number'   => $clean_pilot,
            'display_pilot'  => $pilot->display_number,
            'dial_string'    => $dial_string,
            'dial_url'       => $dial_url,
            'status'         => 'initiated',
            'call_duration'  => 0,
            'created_at'     => $now,
        );
    }

    /**
     * AJAX handler for public & customer call initiation
     */
    public function ajax_initiate_call_session() {
        // Nonce check with permissive fallback for anonymous public scan pages
        $nonce = isset( $_REQUEST['security'] ) ? sanitize_text_field( $_REQUEST['security'] ) : '';
        if ( ! empty( $nonce ) && ! wp_verify_nonce( $nonce, 'qr_contact_call_nonce' ) && ! wp_verify_nonce( $nonce, 'qr_admin_nonce' ) ) {
            wp_send_json_error( array( 'message' => __( 'Security verification failed. Please refresh the page.', 'qr-project' ) ) );
        }

        $qr_code       = isset( $_REQUEST['qr_code'] ) ? sanitize_text_field( $_REQUEST['qr_code'] ) : '';
        $contact_type  = isset( $_REQUEST['contact_type'] ) ? sanitize_text_field( $_REQUEST['contact_type'] ) : 'primary';
        $calling_party = isset( $_REQUEST['calling_party'] ) ? sanitize_text_field( $_REQUEST['calling_party'] ) : null;

        $result = self::initiate_call( $qr_code, $contact_type, $calling_party );

        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
        }

        wp_send_json_success( $result );
    }

    /**
     * Update call transaction status, duration, and calling party (e.g. for IVR webhook / Admin)
     */
    public static function update_call_status( $transaction_id, $status, $duration = null, $calling_party = null ) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'call_transactions';

        $data   = array(
            'status'     => sanitize_text_field( $status ),
            'updated_at' => current_time( 'mysql' ),
        );
        $format = array( '%s', '%s' );

        if ( $duration !== null ) {
            $data['call_duration'] = intval( $duration );
            $format[]              = '%d';
        }

        if ( ! empty( $calling_party ) ) {
            $data['calling_party_number'] = self::clean_phone_number( $calling_party );
            $format[]                     = '%s';
        }

        return $wpdb->update(
            $table_name,
            $data,
            array( 'transaction_id' => sanitize_text_field( $transaction_id ) ),
            $format,
            array( '%s' )
        );
    }

    /**
     * AJAX handler to update call transaction
     */
    public function ajax_update_call_transaction() {
        check_ajax_referer( 'qr_admin_nonce', 'security' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized access.' ) );
        }

        $transaction_id = isset( $_POST['transaction_id'] ) ? sanitize_text_field( $_POST['transaction_id'] ) : '';
        $status         = isset( $_POST['status'] ) ? sanitize_text_field( $_POST['status'] ) : '';
        $duration       = isset( $_POST['call_duration'] ) ? intval( $_POST['call_duration'] ) : null;
        $calling_party  = isset( $_POST['calling_party_number'] ) ? sanitize_text_field( $_POST['calling_party_number'] ) : null;

        if ( empty( $transaction_id ) || empty( $status ) ) {
            wp_send_json_error( array( 'message' => 'Missing transaction ID or status.' ) );
        }

        $res = self::update_call_status( $transaction_id, $status, $duration, $calling_party );
        if ( false === $res ) {
            wp_send_json_error( array( 'message' => 'Failed to update transaction.' ) );
        }

        wp_send_json_success( array( 'message' => 'Transaction updated successfully.' ) );
    }

    /**
     * Retrieve call transactions with search, filter, and pagination
     */
    public static function get_transactions( $search = '', $status = '', $limit = 25, $offset = 0 ) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'call_transactions';

        $where  = array( '1=1' );
        $params = array();

        if ( ! empty( $search ) ) {
            $like = '%' . $wpdb->esc_like( $search ) . '%';
            $where[] = '(transaction_id LIKE %s OR qr_code LIKE %s OR qr_owner_number LIKE %s OR extension LIKE %s OR pilot_number LIKE %s OR calling_party_number LIKE %s)';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        if ( ! empty( $status ) && $status !== 'all' ) {
            $where[]  = 'status = %s';
            $params[] = sanitize_text_field( $status );
        }

        $limit  = intval( $limit );
        $offset = intval( $offset );

        $sql = "SELECT * FROM {$table_name} WHERE " . implode( ' AND ', $where ) . " ORDER BY id DESC LIMIT {$offset}, {$limit}";

        if ( ! empty( $params ) ) {
            return $wpdb->get_results( $wpdb->prepare( $sql, $params ) );
        }

        return $wpdb->get_results( $sql );
    }

    /**
     * Count total call transactions for pagination
     */
    public static function get_total_count( $search = '', $status = '' ) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'call_transactions';

        $where  = array( '1=1' );
        $params = array();

        if ( ! empty( $search ) ) {
            $like = '%' . $wpdb->esc_like( $search ) . '%';
            $where[] = '(transaction_id LIKE %s OR qr_code LIKE %s OR qr_owner_number LIKE %s OR extension LIKE %s OR pilot_number LIKE %s OR calling_party_number LIKE %s)';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        if ( ! empty( $status ) && $status !== 'all' ) {
            $where[]  = 'status = %s';
            $params[] = sanitize_text_field( $status );
        }

        $sql = "SELECT COUNT(*) FROM {$table_name} WHERE " . implode( ' AND ', $where );

        if ( ! empty( $params ) ) {
            return (int) $wpdb->get_var( $wpdb->prepare( $sql, $params ) );
        }

        return (int) $wpdb->get_var( $sql );
    }

    /**
     * Summary KPI metrics for Admin dashboard
     */
    public static function get_kpi_stats() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'call_transactions';

        $total_calls = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table_name}" );
        $today_calls = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table_name} WHERE DATE(created_at) = CURDATE()" );
        $unique_qrs  = (int) $wpdb->get_var( "SELECT COUNT(DISTINCT qr_code) FROM {$table_name}" );
        $connected   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table_name} WHERE status IN ('connected', 'completed')" );

        return array(
            'total_calls' => $total_calls,
            'today_calls' => $today_calls,
            'unique_qrs'  => $unique_qrs,
            'connected'   => $connected,
        );
    }
}
