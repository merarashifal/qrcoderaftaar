<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class QR_Project_Telephony_API {

    const REST_NAMESPACE = 'qr-telephony/v1';

    public function __construct() {
        // Register WordPress REST API endpoints
        add_action( 'rest_api_init', array( $this, 'register_rest_routes' ) );

        // Fallback AJAX endpoints for environments where REST rewrite is disabled
        add_action( 'wp_ajax_qr_telephony_lookup', array( $this, 'ajax_telephony_lookup' ) );
        add_action( 'wp_ajax_nopriv_qr_telephony_lookup', array( $this, 'ajax_telephony_lookup' ) );

        add_action( 'wp_ajax_qr_telephony_complete', array( $this, 'ajax_telephony_complete' ) );
        add_action( 'wp_ajax_nopriv_qr_telephony_complete', array( $this, 'ajax_telephony_complete' ) );

        // Admin AJAX endpoint for regenerating telephony API token
        add_action( 'wp_ajax_qr_regenerate_telephony_token', array( $this, 'ajax_regenerate_token' ) );
    }

    /**
     * Register REST API routes
     */
    public function register_rest_routes() {
        // 1. Extension Lookup: GET & POST /wp-json/qr-telephony/v1/lookup
        register_rest_route( self::REST_NAMESPACE, '/lookup', array(
            'methods'             => array( 'GET', 'POST' ),
            'callback'            => array( $this, 'rest_extension_lookup' ),
            'permission_callback' => array( $this, 'authenticate_telephony_request' ),
        ) );

        // 2. Call Complete & Status Update: POST & GET /wp-json/qr-telephony/v1/call-complete
        register_rest_route( self::REST_NAMESPACE, '/call-complete', array(
            'methods'             => array( 'GET', 'POST' ),
            'callback'            => array( $this, 'rest_call_complete' ),
            'permission_callback' => array( $this, 'authenticate_telephony_request' ),
        ) );

        // Health check endpoint: GET /wp-json/qr-telephony/v1/ping
        register_rest_route( self::REST_NAMESPACE, '/ping', array(
            'methods'             => 'GET',
            'callback'            => function() {
                return new WP_REST_Response( array(
                    'success'   => true,
                    'message'   => 'QR Telephony API is active and online.',
                    'timestamp' => current_time( 'mysql' ),
                ), 200 );
            },
            'permission_callback' => '__return_true',
        ) );

        // 3. Exotel Programmable Connect (Dynamic URL): GET /wp-json/qr-telephony/v1/exotel-connect
        register_rest_route( self::REST_NAMESPACE, '/exotel-connect', array(
            'methods'             => array( 'GET', 'POST' ),
            'callback'            => array( $this, 'rest_exotel_connect' ),
            'permission_callback' => array( $this, 'authenticate_telephony_request' ),
        ) );

        // 4. Exotel Dial Passthru / Call Complete: GET & POST /wp-json/qr-telephony/v1/exotel-complete
        register_rest_route( self::REST_NAMESPACE, '/exotel-complete', array(
            'methods'             => array( 'GET', 'POST' ),
            'callback'            => array( $this, 'rest_exotel_complete' ),
            'permission_callback' => array( $this, 'authenticate_telephony_request' ),
        ) );

        // 5. Admin Filtered Call Logs Export (CSV or JSON): GET /wp-json/qr-telephony/v1/export-logs
        register_rest_route( self::REST_NAMESPACE, '/export-logs', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'rest_export_logs' ),
            'permission_callback' => array( $this, 'authenticate_telephony_request' ),
        ) );
    }

    /**
     * REST Handler: Step 1 - Telephony Provider passes extension number, returns transaction_id & qr_owner_number
     */
    public function rest_extension_lookup( WP_REST_Request $request ) {
        // Read parameters from JSON body, POST body, or GET query string
        $params = $request->get_params();

        $extension            = isset( $params['extension'] ) ? sanitize_text_field( trim( $params['extension'] ) ) : '';
        $pilot_number         = isset( $params['pilot_number'] ) ? sanitize_text_field( trim( $params['pilot_number'] ) ) : '';
        $calling_party_number = '';

        // Check common aliases for calling party number
        if ( ! empty( $params['calling_party_number'] ) ) {
            $calling_party_number = sanitize_text_field( trim( $params['calling_party_number'] ) );
        } elseif ( ! empty( $params['caller_number'] ) ) {
            $calling_party_number = sanitize_text_field( trim( $params['caller_number'] ) );
        } elseif ( ! empty( $params['From'] ) ) {
            $calling_party_number = sanitize_text_field( trim( $params['From'] ) );
        } elseif ( ! empty( $params['caller_id'] ) ) {
            $calling_party_number = sanitize_text_field( trim( $params['caller_id'] ) );
        }

        $result = self::lookup_extension( $extension, $pilot_number, $calling_party_number );

        if ( is_wp_error( $result ) ) {
            $status_code = ( $result->get_error_code() === 'extension_not_found' ) ? 404 : 400;
            return new WP_REST_Response( array(
                'success' => false,
                'code'    => $result->get_error_code(),
                'message' => $result->get_error_message(),
            ), $status_code );
        }

        return new WP_REST_Response( $result, 200 );
    }

    /**
     * REST Handler: Step 2 - Call Over Webhook: passes transaction_id, calling_party_number, status, call_duration
     */
    public function rest_call_complete( WP_REST_Request $request ) {
        $params = $request->get_params();

        // 1. Transaction ID
        $transaction_id = '';
        if ( ! empty( $params['transaction_id'] ) ) {
            $transaction_id = sanitize_text_field( trim( $params['transaction_id'] ) );
        } elseif ( ! empty( $params['txn_id'] ) ) {
            $transaction_id = sanitize_text_field( trim( $params['txn_id'] ) );
        } elseif ( ! empty( $params['transactionId'] ) ) {
            $transaction_id = sanitize_text_field( trim( $params['transactionId'] ) );
        }

        // 2. Calling Party Number
        $calling_party_number = '';
        if ( ! empty( $params['calling_party_number'] ) ) {
            $calling_party_number = sanitize_text_field( trim( $params['calling_party_number'] ) );
        } elseif ( ! empty( $params['caller_number'] ) ) {
            $calling_party_number = sanitize_text_field( trim( $params['caller_number'] ) );
        } elseif ( ! empty( $params['From'] ) ) {
            $calling_party_number = sanitize_text_field( trim( $params['From'] ) );
        } elseif ( ! empty( $params['caller_id'] ) ) {
            $calling_party_number = sanitize_text_field( trim( $params['caller_id'] ) );
        }

        // 3. Status
        $status = '';
        if ( ! empty( $params['status'] ) ) {
            $status = sanitize_text_field( trim( $params['status'] ) );
        } elseif ( ! empty( $params['CallStatus'] ) ) {
            $status = sanitize_text_field( trim( $params['CallStatus'] ) );
        } elseif ( ! empty( $params['DialCallStatus'] ) ) {
            $status = sanitize_text_field( trim( $params['DialCallStatus'] ) );
        }

        // 4. Call Duration
        $call_duration = null;
        if ( isset( $params['call_duration'] ) ) {
            $call_duration = intval( $params['call_duration'] );
        } elseif ( isset( $params['CallDuration'] ) ) {
            $call_duration = intval( $params['CallDuration'] );
        } elseif ( isset( $params['duration'] ) ) {
            $call_duration = intval( $params['duration'] );
        }

        $result = self::process_call_complete( $transaction_id, $calling_party_number, $status, $call_duration );

        if ( is_wp_error( $result ) ) {
            $status_code = ( $result->get_error_code() === 'transaction_not_found' ) ? 404 : 400;
            return new WP_REST_Response( array(
                'success' => false,
                'code'    => $result->get_error_code(),
                'message' => $result->get_error_message(),
            ), $status_code );
        }

        return new WP_REST_Response( $result, 200 );
    }

    /**
     * Core Business Logic: Lookup active session by Extension
     * Returns: transaction_id, qr_owner_number, extension, pilot_number, status, etc.
     */
    public static function lookup_extension( $extension, $pilot_number = '', $calling_party_number = '' ) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'call_transactions';

        $extension = sanitize_text_field( trim( $extension ) );
        if ( empty( $extension ) ) {
            return new WP_Error( 'missing_extension', __( 'Extension number is required.', 'qr-project' ) );
        }

        // Clean pilot number if provided
        $clean_pilot = '';
        if ( ! empty( $pilot_number ) ) {
            $clean_pilot = preg_replace( '/[^0-9+]/', '', (string) $pilot_number );
        }

        // 1. Look for an active session allocated to this extension within last 30 minutes
        $cutoff = date( 'Y-m-d H:i:s', strtotime( current_time( 'mysql' ) ) - ( 30 * MINUTE_IN_SECONDS ) );

        $sql = "SELECT * FROM {$table_name} WHERE extension = %s";
        $params = array( $extension );

        if ( ! empty( $clean_pilot ) ) {
            $sql .= " AND pilot_number = %s";
            $params[] = $clean_pilot;
        }

        // Priority 1: Currently active / initiated within last 30 minutes
        $sql_active = $sql . " AND status IN ('initiated', 'ringing', 'connected') AND created_at >= %s ORDER BY id DESC LIMIT 1";
        $params_active = array_merge( $params, array( $cutoff ) );
        $row = $wpdb->get_row( $wpdb->prepare( $sql_active, $params_active ) );

        // Priority 2: Fallback to most recent session in last 30 minutes if already marked ringing/connected
        if ( ! $row ) {
            $sql_fallback = $sql . " AND created_at >= %s ORDER BY id DESC LIMIT 1";
            $params_fallback = array_merge( $params, array( $cutoff ) );
            $row = $wpdb->get_row( $wpdb->prepare( $sql_fallback, $params_fallback ) );
        }

        if ( ! $row ) {
            return new WP_Error( 'extension_not_found', sprintf( __( 'No active call session found for extension: %s.', 'qr-project' ), esc_html( $extension ) ) );
        }

        // Update calling party number if provided during incoming call lookup
        $update_data   = array();
        $update_format = array();

        if ( ! empty( $calling_party_number ) && empty( $row->calling_party_number ) ) {
            $clean_caller = QR_Project_Call_Transactions::clean_phone_number( $calling_party_number );
            if ( ! empty( $clean_caller ) ) {
                $update_data['calling_party_number'] = $clean_caller;
                $update_format[] = '%s';
                $row->calling_party_number = $clean_caller;
            }
        }

        // Transition status from 'initiated' to 'ringing' upon telephony lookup
        if ( $row->status === 'initiated' ) {
            $update_data['status'] = 'ringing';
            $update_format[] = '%s';
            $row->status = 'ringing';
        }

        if ( ! empty( $update_data ) ) {
            $update_data['updated_at'] = current_time( 'mysql' );
            $update_format[] = '%s';
            $wpdb->update(
                $table_name,
                $update_data,
                array( 'id' => $row->id ),
                $update_format,
                array( '%d' )
            );
        }

        return array(
            'success'              => true,
            'transaction_id'       => $row->transaction_id,
            'qr_owner_number'      => $row->qr_owner_number,
            'extension'            => $row->extension,
            'pilot_number'         => $row->pilot_number,
            'qr_code'              => $row->qr_code,
            'contact_type'         => $row->contact_type,
            'calling_party_number' => $row->calling_party_number,
            'status'               => $row->status,
            'created_at'           => $row->created_at,
            'message'              => __( 'Extension mapped successfully. Connect caller to QR owner number.', 'qr-project' ),
        );
    }

    /**
     * Core Business Logic: Update transaction record when call finishes
     */
    public static function process_call_complete( $transaction_id, $calling_party_number = '', $status = '', $call_duration = null ) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'call_transactions';

        $transaction_id = sanitize_text_field( trim( $transaction_id ) );
        if ( empty( $transaction_id ) ) {
            return new WP_Error( 'missing_transaction_id', __( 'Transaction ID is required.', 'qr-project' ) );
        }

        // Verify transaction exists
        $row = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$table_name} WHERE transaction_id = %s LIMIT 1",
            $transaction_id
        ) );

        if ( ! $row ) {
            return new WP_Error( 'transaction_not_found', sprintf( __( 'No call transaction found for ID: %s.', 'qr-project' ), esc_html( $transaction_id ) ) );
        }

        // Prepare updates
        $update_data   = array(
            'updated_at' => current_time( 'mysql' ),
        );
        $update_format = array( '%s' );

        // 1. Calling Party Number
        if ( ! empty( $calling_party_number ) ) {
            $clean_caller = QR_Project_Call_Transactions::clean_phone_number( $calling_party_number );
            if ( ! empty( $clean_caller ) ) {
                $update_data['calling_party_number'] = $clean_caller;
                $update_format[] = '%s';
            }
        }

        // 2. Status normalization
        if ( ! empty( $status ) ) {
            $status_lower = strtolower( trim( $status ) );
            $normalized_status = 'completed';

            if ( in_array( $status_lower, array( 'completed', 'answered', 'answer', 'complete', 'success' ) ) ) {
                $normalized_status = 'completed';
            } elseif ( in_array( $status_lower, array( 'busy', 'user_busy' ) ) ) {
                $normalized_status = 'busy';
            } elseif ( in_array( $status_lower, array( 'no-answer', 'no_answer', 'noanswer', 'timeout' ) ) ) {
                $normalized_status = 'no-answer';
            } elseif ( in_array( $status_lower, array( 'failed', 'fail', 'error' ) ) ) {
                $normalized_status = 'failed';
            } elseif ( in_array( $status_lower, array( 'canceled', 'cancelled' ) ) ) {
                $normalized_status = 'failed';
            } elseif ( in_array( $status_lower, array( 'connected', 'in-progress', 'in_progress' ) ) ) {
                $normalized_status = 'connected';
            } else {
                $normalized_status = sanitize_text_field( $status_lower );
            }

            $update_data['status'] = $normalized_status;
            $update_format[] = '%s';
        }

        // 3. Call Duration (in seconds)
        if ( $call_duration !== null ) {
            $update_data['call_duration'] = max( 0, intval( $call_duration ) );
            $update_format[] = '%d';
        }

        $updated = $wpdb->update(
            $table_name,
            $update_data,
            array( 'id' => $row->id ),
            $update_format,
            array( '%d' )
        );

        if ( false === $updated ) {
            return new WP_Error( 'db_update_failed', __( 'Could not update call transaction in database.', 'qr-project' ) );
        }

        // Fetch refreshed record
        $refreshed = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table_name} WHERE id = %d", $row->id ) );

        return array(
            'success'              => true,
            'message'              => __( 'Call transaction updated successfully.', 'qr-project' ),
            'transaction_id'       => $refreshed->transaction_id,
            'qr_code'              => $refreshed->qr_code,
            'qr_owner_number'      => $refreshed->qr_owner_number,
            'extension'            => $refreshed->extension,
            'pilot_number'         => $refreshed->pilot_number,
            'calling_party_number' => $refreshed->calling_party_number,
            'status'               => $refreshed->status,
            'call_duration'        => intval( $refreshed->call_duration ),
            'updated_at'           => $refreshed->updated_at,
        );
    }

    /**
     * Get or initialize secret Telephony API authentication token
     */
    public static function get_api_token() {
        $token = get_option( 'qr_telephony_api_token' );
        if ( empty( $token ) ) {
            $token = 'qrt_live_' . bin2hex( random_bytes( 20 ) );
            update_option( 'qr_telephony_api_token', $token );
        }
        return $token;
    }

    /**
     * Regenerate secret Telephony API authentication token
     */
    public static function regenerate_api_token() {
        $new_token = 'qrt_live_' . bin2hex( random_bytes( 20 ) );
        update_option( 'qr_telephony_api_token', $new_token );
        return $new_token;
    }

    /**
     * Extract token from incoming REST request
     * Checks headers (X-API-KEY, Authorization: Bearer, X-Auth-Token) and query/body params (token, api_key)
     */
    public static function extract_token_from_rest_request( WP_REST_Request $request ) {
        // 1. Header: X-API-KEY
        $token = $request->get_header( 'x-api-key' );
        if ( ! empty( $token ) ) {
            return trim( $token );
        }

        // 2. Header: X-Auth-Token
        $token = $request->get_header( 'x-auth-token' );
        if ( ! empty( $token ) ) {
            return trim( $token );
        }

        // 3. Header: Authorization: Bearer <token>
        $auth = $request->get_header( 'authorization' );
        if ( ! empty( $auth ) && stripos( $auth, 'Bearer ' ) === 0 ) {
            return trim( substr( $auth, 7 ) );
        }

        // 4. Query / Body parameters
        $param_token = $request->get_param( 'token' );
        if ( ! empty( $param_token ) ) {
            return trim( $param_token );
        }

        $param_api_key = $request->get_param( 'api_key' );
        if ( ! empty( $param_api_key ) ) {
            return trim( $param_api_key );
        }

        $param_auth = $request->get_param( 'auth_token' );
        if ( ! empty( $param_auth ) ) {
            return trim( $param_auth );
        }

        return '';
    }

    /**
     * Permission callback to authenticate all incoming REST requests
     */
    public function authenticate_telephony_request( WP_REST_Request $request ) {
        $expected_token = self::get_api_token();
        $provided_token = self::extract_token_from_rest_request( $request );

        if ( empty( $provided_token ) ) {
            return new WP_Error(
                'rest_unauthorized',
                __( 'Access denied. Missing API authentication token. Pass your token via X-API-KEY header, Authorization: Bearer <token>, or ?token=<token> parameter.', 'qr-project' ),
                array( 'status' => 401 )
            );
        }

        if ( ! hash_equals( $expected_token, $provided_token ) ) {
            return new WP_Error(
                'rest_forbidden',
                __( 'Access denied. Invalid or revoked API authentication token.', 'qr-project' ),
                array( 'status' => 401 )
            );
        }

        return true;
    }

    /**
     * Validate token for AJAX requests
     */
    public static function validate_ajax_token() {
        $expected_token = self::get_api_token();
        $provided_token = '';

        if ( ! empty( $_SERVER['HTTP_X_API_KEY'] ) ) {
            $provided_token = trim( $_SERVER['HTTP_X_API_KEY'] );
        } elseif ( ! empty( $_SERVER['HTTP_X_AUTH_TOKEN'] ) ) {
            $provided_token = trim( $_SERVER['HTTP_X_AUTH_TOKEN'] );
        } elseif ( ! empty( $_SERVER['HTTP_AUTHORIZATION'] ) && stripos( $_SERVER['HTTP_AUTHORIZATION'], 'Bearer ' ) === 0 ) {
            $provided_token = trim( substr( $_SERVER['HTTP_AUTHORIZATION'], 7 ) );
        } elseif ( ! empty( $_REQUEST['token'] ) ) {
            $provided_token = trim( $_REQUEST['token'] );
        } elseif ( ! empty( $_REQUEST['api_key'] ) ) {
            $provided_token = trim( $_REQUEST['api_key'] );
        }

        if ( empty( $provided_token ) || ! hash_equals( $expected_token, $provided_token ) ) {
            return false;
        }

        return true;
    }

    /**
     * Admin AJAX handler to regenerate the Telephony API token
     */
    public function ajax_regenerate_token() {
        check_ajax_referer( 'qr_admin_nonce', 'security' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Unauthorized access.', 'qr-project' ) ), 403 );
        }

        $new_token = self::regenerate_api_token();
        wp_send_json_success( array(
            'token'   => $new_token,
            'message' => __( 'Telephony API Token regenerated successfully. Remember to update your cloud IVR webhook configuration.', 'qr-project' ),
        ) );
    }

    /**
     * AJAX fallback handler for Extension Lookup
     */
    public function ajax_telephony_lookup() {
        if ( ! self::validate_ajax_token() ) {
            wp_send_json_error( array( 'message' => __( 'Authentication failed: Missing or invalid API token.', 'qr-project' ) ), 401 );
        }

        $extension     = isset( $_REQUEST['extension'] ) ? sanitize_text_field( trim( $_REQUEST['extension'] ) ) : '';
        $pilot_number  = isset( $_REQUEST['pilot_number'] ) ? sanitize_text_field( trim( $_REQUEST['pilot_number'] ) ) : '';
        $calling_party = isset( $_REQUEST['calling_party_number'] ) ? sanitize_text_field( trim( $_REQUEST['calling_party_number'] ) ) : '';

        $res = self::lookup_extension( $extension, $pilot_number, $calling_party );
        if ( is_wp_error( $res ) ) {
            wp_send_json_error( array( 'message' => $res->get_error_message() ) );
        }
        wp_send_json_success( $res );
    }

    /**
     * AJAX fallback handler for Call Complete
     */
    public function ajax_telephony_complete() {
        if ( ! self::validate_ajax_token() ) {
            wp_send_json_error( array( 'message' => __( 'Authentication failed: Missing or invalid API token.', 'qr-project' ) ), 401 );
        }

        $txn_id        = isset( $_REQUEST['transaction_id'] ) ? sanitize_text_field( trim( $_REQUEST['transaction_id'] ) ) : '';
        $calling_party = isset( $_REQUEST['calling_party_number'] ) ? sanitize_text_field( trim( $_REQUEST['calling_party_number'] ) ) : '';
        $status        = isset( $_REQUEST['status'] ) ? sanitize_text_field( trim( $_REQUEST['status'] ) ) : '';
        $duration      = isset( $_REQUEST['call_duration'] ) ? intval( $_REQUEST['call_duration'] ) : null;

        $res = self::process_call_complete( $txn_id, $calling_party, $status, $duration );
        if ( is_wp_error( $res ) ) {
            wp_send_json_error( array( 'message' => $res->get_error_message() ) );
        }
        wp_send_json_success( $res );
    }

    /**
     * REST Handler: Exotel Programmable Connect (Dynamic URL)
     * Expects Exotel GET params (digits, From/CallFrom, To/CallTo, CallSid, etc.)
     * Returns Exotel Connect Applet JSON schema with E.164 destination number.
     */
    public function rest_exotel_connect( WP_REST_Request $request ) {
        $params = $request->get_params();

        // Exotel passes Gather/IVR input in `digits` wrapped in double quotes (e.g. "12345")
        $raw_digits = '';
        if ( ! empty( $params['digits'] ) ) {
            $raw_digits = $params['digits'];
        } elseif ( ! empty( $params['extension'] ) ) {
            $raw_digits = $params['extension'];
        }
        $extension = sanitize_text_field( trim( (string) $raw_digits, "\"' \t\n\r" ) );

        $calling_party_number = '';
        foreach ( array( 'From', 'CallFrom', 'calling_party_number', 'caller_number' ) as $key ) {
            if ( ! empty( $params[ $key ] ) ) {
                $calling_party_number = sanitize_text_field( trim( (string) $params[ $key ] ) );
                break;
            }
        }

        // Only filter by pilot_number if explicitly provided; Exotel `To` format may differ from stored pilot format
        $pilot_number = ! empty( $params['pilot_number'] ) ? sanitize_text_field( trim( (string) $params['pilot_number'] ) ) : '';

        $result = self::lookup_extension( $extension, $pilot_number, $calling_party_number );

        if ( is_wp_error( $result ) ) {
            $status_code = ( $result->get_error_code() === 'extension_not_found' ) ? 404 : 400;
            return new WP_REST_Response( array(
                'success' => false,
                'code'    => $result->get_error_code(),
                'message' => $result->get_error_message(),
            ), $status_code );
        }

        $owner_number = QR_Project_Call_Transactions::clean_phone_number( $result['qr_owner_number'] );
        if ( empty( $owner_number ) ) {
            return new WP_REST_Response( array(
                'success' => false,
                'code'    => 'invalid_destination',
                'message' => __( 'QR owner destination number is missing or invalid.', 'qr-project' ),
            ), 400 );
        }

        // Ensure E.164 leading '+'
        if ( substr( $owner_number, 0, 1 ) !== '+' ) {
            $owner_number = '+' . ltrim( $owner_number, '0' );
        }

        $passthru_url = add_query_arg(
            array(
                'transaction_id' => $result['transaction_id'],
                'token'          => self::get_api_token(),
            ),
            rest_url( self::REST_NAMESPACE . '/exotel-complete' )
        );

        return new WP_REST_Response( array(
            'fetch_after_attempt'       => false,
            'destination'               => array(
                'numbers' => array( $owner_number ),
            ),
            'record'                    => true,
            'recording_channels'        => 'dual',
            'max_ringing_duration'      => 45,
            'max_conversation_duration' => 120, // 2 minutes max call duration
            'music_on_hold'             => array(
                'type' => 'operator_tone',
            ),
            'dial_passthru_event_url'   => $passthru_url,
        ), 200 );
    }

    /**
     * REST Handler: Exotel Dial Passthru / Call Complete Webhook
     * Receives dial end events from Exotel and updates call_transactions.
     */
    public function rest_exotel_complete( WP_REST_Request $request ) {
        $params = $request->get_params();

        // Store latest webhook payload for troubleshooting if needed
        update_option( 'qr_last_exotel_complete_payload', array(
            'received_at' => current_time( 'mysql' ),
            'params'      => $params,
        ), false );

        // 1. Resolve transaction_id directly or via Gather digits/extension (for Flow Passthru applet)
        $transaction_id = ! empty( $params['transaction_id'] ) ? sanitize_text_field( trim( (string) $params['transaction_id'] ) ) : '';
        if ( empty( $transaction_id ) ) {
            $raw_digits = ! empty( $params['digits'] ) ? $params['digits'] : ( ! empty( $params['extension'] ) ? $params['extension'] : '' );
            $ext        = sanitize_text_field( trim( (string) $raw_digits, "\"' \t\n\r" ) );
            if ( ! empty( $ext ) ) {
                $lookup = self::lookup_extension( $ext );
                if ( ! is_wp_error( $lookup ) && ! empty( $lookup['transaction_id'] ) ) {
                    $transaction_id = $lookup['transaction_id'];
                }
            }
        }

        $calling_party_number = '';
        foreach ( array( 'From', 'CallFrom', 'calling_party_number', 'caller_number' ) as $key ) {
            if ( ! empty( $params[ $key ] ) ) {
                $calling_party_number = sanitize_text_field( trim( (string) $params[ $key ] ) );
                break;
            }
        }

        $call_duration = null;
        foreach ( array( 'ConversationDuration', 'DialCallDuration', 'CallDuration', 'call_duration', 'duration' ) as $key ) {
            if ( isset( $params[ $key ] ) && $params[ $key ] !== '' ) {
                $call_duration = intval( $params[ $key ] );
                break;
            }
        }
        // Fallback: Exotel nested Legs[0][OnCallDuration]
        if ( $call_duration === null && ! empty( $params['Legs'] ) && is_array( $params['Legs'] ) ) {
            foreach ( $params['Legs'] as $leg ) {
                if ( isset( $leg['OnCallDuration'] ) && $leg['OnCallDuration'] !== '' ) {
                    $call_duration = intval( $leg['OnCallDuration'] );
                    break;
                }
            }
        }

        $status = '';
        foreach ( array( 'DialCallStatus', 'CallStatus', 'Status', 'status' ) as $key ) {
            if ( ! empty( $params[ $key ] ) ) {
                $status = sanitize_text_field( trim( (string) $params[ $key ] ) );
                break;
            }
        }

        // Exotel dial_passthru_event_url sends Status=free on dial events; only mark completed if duration > 0, otherwise keep current status
        if ( strtolower( $status ) === 'free' ) {
            $status = ( $call_duration !== null && $call_duration > 0 ) ? 'completed' : '';
        }

        $result = self::process_call_complete( $transaction_id, $calling_party_number, $status, $call_duration );

        if ( is_wp_error( $result ) ) {
            $status_code = ( $result->get_error_code() === 'transaction_not_found' ) ? 404 : 400;
            return new WP_REST_Response( array(
                'success' => false,
                'code'    => $result->get_error_code(),
                'message' => $result->get_error_message(),
            ), $status_code );
        }

        return new WP_REST_Response( $result, 200 );
    }

    /**
     * REST Handler: Token-authenticated filtered Call Logs Export (CSV or JSON) for Admin/cURL.
     */
    public function rest_export_logs( WP_REST_Request $request ) {
        $params = $request->get_params();

        $filters = array(
            'search'          => isset( $params['s'] ) ? sanitize_text_field( trim( (string) $params['s'] ) ) : ( isset( $params['search'] ) ? sanitize_text_field( trim( (string) $params['search'] ) ) : '' ),
            'status'          => isset( $params['status'] ) ? sanitize_text_field( trim( (string) $params['status'] ) ) : '',
            'date_from'       => isset( $params['date_from'] ) ? sanitize_text_field( trim( (string) $params['date_from'] ) ) : '',
            'date_to'         => isset( $params['date_to'] ) ? sanitize_text_field( trim( (string) $params['date_to'] ) ) : '',
            'contact_type'    => isset( $params['contact_type'] ) ? sanitize_text_field( trim( (string) $params['contact_type'] ) ) : '',
            'pilot_number'    => isset( $params['pilot_number'] ) ? sanitize_text_field( trim( (string) $params['pilot_number'] ) ) : '',
            'duration_filter' => isset( $params['duration_filter'] ) ? sanitize_text_field( trim( (string) $params['duration_filter'] ) ) : '',
        );

        $format = isset( $params['format'] ) ? strtolower( sanitize_text_field( trim( (string) $params['format'] ) ) ) : 'csv';
        $rows   = QR_Project_Call_Transactions::get_transactions( $filters, '', 0, 0 );

        if ( $format === 'json' ) {
            return new WP_REST_Response( array(
                'success' => true,
                'count'   => count( $rows ),
                'filters' => $filters,
                'logs'    => $rows,
            ), 200 );
        }

        QR_Project_Call_Transactions::stream_csv_rows( $rows );
    }
}
