<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class QR_Project_Generator {

    public function __construct() {
        add_action( 'wp_ajax_qr_get_client_active_plans', array( $this, 'ajax_get_client_active_plans' ) );
        add_action( 'wp_ajax_qr_generate_qrcodes', array( $this, 'ajax_generate_qrcodes' ) );
        add_action( 'wp_ajax_qr_admin_approve_and_generate_batch', array( $this, 'ajax_admin_approve_and_generate_batch' ) );
        add_action( 'wp_ajax_qr_delete_qrcode', array( $this, 'ajax_delete_qrcode' ) );
        add_action( 'wp_ajax_qr_admin_toggle_qr_status', array( $this, 'ajax_admin_toggle_qr_status' ) );

        // Admin Export Actions
        add_action( 'admin_init', array( $this, 'handle_export_requests' ) );
    }

    public static function get_active_clients_with_plans() {
        $all_clients = QR_Project_Clients::get_all_clients();
        $active_clients = array();

        foreach ( $all_clients as $client ) {
            if ( $client['status'] == 1 && $client['active_plans_count'] > 0 ) {
                $active_clients[] = $client;
            }
        }

        return $active_clients;
    }

    public static function get_client_active_plans( $client_id ) {
        $client = QR_Project_Clients::get_client( $client_id );
        if ( ! $client || $client['status'] != 1 ) {
            return array();
        }

        $active_plans = array();
        foreach ( $client['mapped_plans'] as $p ) {
            if ( $p->status == 1 && ! $p->is_expired ) {
                $active_plans[] = $p;
            }
        }

        return $active_plans;
    }

    public static function generate_unique_set_code() {
        global $wpdb;
        $table_qrcodes = $wpdb->prefix . 'qrcodes';

        $characters = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        do {
            $set_code = '';
            for ( $i = 0; $i < 5; $i++ ) {
                $set_code .= $characters[ rand( 0, strlen( $characters ) - 1 ) ];
            }

            $exists = $wpdb->get_var( $wpdb->prepare(
                "SELECT COUNT(*) FROM {$table_qrcodes} WHERE set_code = %s",
                $set_code
            ) );
        } while ( $exists > 0 );

        return $set_code;
    }

    public static function generate_unique_code( $client_id, $plan_id, $set_code = '' ) {
        global $wpdb;
        $table_qrcodes = $wpdb->prefix . 'qrcodes';

        $characters = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $prefix     = "RCPPL{$client_id}{$plan_id}";
        
        do {
            $random_str = '';
            for ( $i = 0; $i < 5; $i++ ) {
                $random_str .= $characters[ rand( 0, strlen( $characters ) - 1 ) ];
            }
            $code = $prefix . $random_str . $set_code;

            $exists = $wpdb->get_var( $wpdb->prepare(
                "SELECT COUNT(*) FROM {$table_qrcodes} WHERE unique_code = %s",
                $code
            ) );
        } while ( $exists > 0 );

        return $code;
    }

    public static function generate_unique_bundle_code() {
        return self::generate_unique_set_code();
    }

    public static function save_qr_code_image_file( $unique_code, $text ) {
        $upload_dir  = wp_upload_dir();
        $qr_dir_path = $upload_dir['basedir'] . '/qr-codes/';
        $qr_dir_url  = $upload_dir['baseurl'] . '/qr-codes/';

        if ( ! file_exists( $qr_dir_path ) ) {
            wp_mkdir_p( $qr_dir_path );
        }

        $file_name = $unique_code . '.png';
        $file_path = $qr_dir_path . $file_name;
        $file_url  = $qr_dir_url . $file_name;

        // Render QR PNG content using chillerlan/php-qrcode
        $vendor_autoload = QR_PROJECT_DIR . 'vendor/autoload.php';
        $png_bytes = null;

        if ( file_exists( $vendor_autoload ) ) {
            require_once $vendor_autoload;
            if ( class_exists( '\chillerlan\QRCode\QRCode' ) ) {
                try {
                    $options = new \chillerlan\QRCode\QROptions( array(
                        'outputInterface' => \chillerlan\QRCode\Output\QRGdImagePNG::class,
                        'outputBase64'    => false,
                        'scale'           => 10,
                    ) );
                    $qrcode = new \chillerlan\QRCode\QRCode( $options );
                    $rendered = $qrcode->render( $text );
                    
                    if ( strpos( $rendered, 'data:image/' ) === 0 ) {
                        $base64 = explode( ',', $rendered )[1];
                        $png_bytes = base64_decode( $base64 );
                    } else {
                        $png_bytes = $rendered;
                    }
                } catch ( Exception $e ) {
                    $png_bytes = null;
                }
            }
        }

        // Fallback: Fetch PNG image content from Google API if vendor rendering fails
        if ( empty( $png_bytes ) ) {
            $api_url = 'https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=' . urlencode( $text );
            $response = wp_remote_get( $api_url );
            if ( ! is_wp_error( $response ) && wp_remote_retrieve_response_code( $response ) === 200 ) {
                $png_bytes = wp_remote_retrieve_body( $response );
            }
        }

        if ( ! empty( $png_bytes ) ) {
            file_put_contents( $file_path, $png_bytes );
            return array(
                'file_path' => $file_path,
                'file_url'  => $file_url,
                'file_name' => $file_name,
            );
        }

        return array(
            'file_path' => '',
            'file_url'  => 'https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=' . urlencode( $text ),
            'file_name' => $file_name,
        );
    }

    public function ajax_get_client_active_plans() {
        check_ajax_referer( 'qr_admin_nonce', 'security' );

        $client_id = isset( $_POST['client_id'] ) ? intval( $_POST['client_id'] ) : 0;
        if ( ! $client_id ) {
            wp_send_json_error( array( 'message' => 'Invalid Client ID.' ) );
        }

        $plans = self::get_client_active_plans( $client_id );
        wp_send_json_success( array( 'plans' => $plans ) );
    }

    public function ajax_generate_qrcodes() {
        check_ajax_referer( 'qr_admin_nonce', 'security' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized access.' ) );
        }

        global $wpdb;
        $table_qrcodes      = $wpdb->prefix . 'qrcodes';
        $table_client_plans = $wpdb->prefix . 'client_plans';
        $table_plans        = $wpdb->prefix . 'plans';

        $client_id = isset( $_POST['client_id'] ) ? intval( $_POST['client_id'] ) : 0;
        $plan_id   = isset( $_POST['plan_id'] ) ? intval( $_POST['plan_id'] ) : 0;
        $quantity  = isset( $_POST['quantity'] ) ? intval( $_POST['quantity'] ) : 0;

        if ( ! $client_id || ! $plan_id || $quantity <= 0 ) {
            wp_send_json_error( array( 'message' => 'Please select a Client, an Active Plan, and enter a valid Quantity (> 0).' ) );
        }

        if ( $quantity > 500 ) {
            wp_send_json_error( array( 'message' => 'Maximum limit is 500 QR codes per batch.' ) );
        }

        $client_plan_id = $wpdb->get_var( $wpdb->prepare(
            "SELECT client_plan_id FROM {$table_client_plans} WHERE user_id = %d AND plan_id = %d AND status = 1 ORDER BY client_plan_id DESC LIMIT 1",
            $client_id, $plan_id
        ) );

        if ( ! $client_plan_id ) {
            wp_send_json_error( array( 'message' => 'Active plan mapping record not found for this client.' ) );
        }

        $plan = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table_plans} WHERE plan_id = %d", $plan_id ) );
        $user = get_userdata( $client_id );
        $client_name  = $user ? $user->display_name : 'Client #' . $client_id;
        $client_email = $user ? $user->user_email : '';

        $bundle_qty = ! empty( $plan->bundle_quantity ) && intval( $plan->bundle_quantity ) > 0 ? intval( $plan->bundle_quantity ) : 1;

        $generated_codes = array();
        $generated_ids   = array();

        for ( $i = 0; $i < $quantity; $i++ ) {
            // Generate a unique 5-character alphanumeric Set Code for this pack (e.g. AB123)
            $set_code = self::generate_unique_set_code();

            // Generate the exact number of physical item QR stickers for this set
            for ( $k = 1; $k <= $bundle_qty; $k++ ) {
                $item_code       = self::generate_unique_code( $client_id, $plan_id, $set_code );
                $item_target_url = home_url( '/?qr_id=' . $item_code );
                $item_file_info  = self::save_qr_code_image_file( $item_code, $item_target_url );

                $item_inserted = $wpdb->insert( $table_qrcodes, array(
                    'unique_code'    => $item_code,
                    'set_code'       => $set_code,
                    'bundle_code'    => $set_code,
                    'is_bundle'      => 0,
                    'client_id'      => $client_id,
                    'plan_id'        => $plan_id,
                    'client_plan_id' => $client_plan_id,
                    'qr_url'         => $item_target_url,
                    'qr_image_url'   => $item_file_info['file_url'],
                    'status'         => 'generated',
                ) );

                if ( $item_inserted ) {
                    $item_inserted_id = $wpdb->insert_id;
                    $generated_ids[]  = $item_inserted_id;
                    $generated_codes[] = array(
                        'qr_id'        => $item_inserted_id,
                        'unique_code'  => $item_code,
                        'set_code'     => $set_code,
                        'bundle_code'  => $set_code,
                        'is_bundle'    => 0,
                        'qr_url'       => $item_target_url,
                        'qr_image_url' => $item_file_info['file_url'],
                        'file_name'    => $item_file_info['file_name'],
                        'client_name'  => $client_name,
                        'client_email' => $client_email,
                        'plan_name'    => $plan ? $plan->plan_name : '',
                        'plan_code'    => $plan ? $plan->plan_code : '',
                        'created_at'   => current_time( 'Y-m-d H:i' ),
                        'type_label'   => '🏷️ Set ' . $set_code . ' (Item #' . $k . ')',
                    );
                }
            }
        }

        $ids_string = implode( ',', $generated_ids );

        wp_send_json_success( array(
            'message'    => "Generated {$quantity} QR Set(s) with " . count( $generated_codes ) . " Total QR Codes successfully!",
            'codes'      => $generated_codes,
            'ids_string' => $ids_string,
        ) );
    }

    public function ajax_admin_approve_and_generate_batch() {
        check_ajax_referer( 'qr_admin_nonce', 'security' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized access.' ) );
        }

        $request_id    = isset( $_POST['request_id'] ) ? intval( $_POST['request_id'] ) : 0;
        $admin_remarks = isset( $_POST['remarks'] ) ? sanitize_textarea_field( $_POST['remarks'] ) : '';

        if ( ! $request_id ) {
            wp_send_json_error( array( 'message' => 'Invalid Request ID.' ) );
        }

        $result = self::generate_qrcodes_for_request( $request_id, $admin_remarks );

        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
        }

        wp_send_json_success( array(
            'message'          => "Request #REQ-{$request_id} approved! Successfully generated {$result['total_qrs_generated']} digital QR codes ({$result['quantity']} packs).",
            'batch_number'     => $result['batch_number'],
            'total_qrs'        => $result['total_qrs_generated'],
            'zip_download_url' => $result['zip_download_url'],
            'request_id'       => $request_id,
            'ids_string'       => implode( ',', $result['generated_ids'] ),
        ) );
    }

    /**
     * Core Fulfillment Engine: Automatically generates and digitally packages QR codes for a client demand request.
     * All QRs start in Non-Activated state ('generated'), with activation_date = NULL.
     */
    public static function generate_qrcodes_for_request( $request_id, $admin_remarks = '' ) {
        global $wpdb;
        $table_requests     = $wpdb->prefix . 'qr_requests';
        $table_qrcodes      = $wpdb->prefix . 'qrcodes';
        $table_client_plans = $wpdb->prefix . 'client_plans';
        $table_plans        = $wpdb->prefix . 'plans';

        $req = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table_requests} WHERE request_id = %d", $request_id ) );
        if ( ! $req ) {
            return new WP_Error( 'not_found', 'QR Request not found.' );
        }

        if ( $req->status === 'completed' && ! empty( $req->total_qrs_generated ) && intval( $req->total_qrs_generated ) > 0 ) {
            return new WP_Error( 'already_completed', 'This request has already been completed and QRs were generated.' );
        }

        $client_id = intval( $req->client_id );
        $plan_id   = intval( $req->plan_id );
        $quantity  = intval( $req->quantity );

        if ( $quantity <= 0 ) {
            return new WP_Error( 'invalid_quantity', 'Invalid quantity specified in request.' );
        }

        // Verify active client plan mapping
        $client_plan_id = $wpdb->get_var( $wpdb->prepare(
            "SELECT client_plan_id FROM {$table_client_plans} WHERE user_id = %d AND plan_id = %d AND status = 1 ORDER BY client_plan_id DESC LIMIT 1",
            $client_id, $plan_id
        ) );

        if ( ! $client_plan_id ) {
            $client_plan_id = intval( $req->client_plan_id );
            if ( ! $client_plan_id ) {
                return new WP_Error( 'no_plan', 'No active subscription plan found for this client.' );
            }
        }

        $plan = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table_plans} WHERE plan_id = %d", $plan_id ) );
        if ( ! $plan ) {
            return new WP_Error( 'no_plan', 'Subscribed Plan details not found.' );
        }

        $user = get_userdata( $client_id );
        $client_name  = $user ? $user->display_name : 'Client #' . $client_id;
        $client_email = $user ? $user->user_email : '';

        $bundle_qty = ! empty( $plan->bundle_quantity ) && intval( $plan->bundle_quantity ) > 0 ? intval( $plan->bundle_quantity ) : 1;

        // Generate unique Batch Number
        $batch_number = 'BATCH-REQ' . $request_id . '-' . strtoupper( wp_generate_password( 4, false, false ) );

        $generated_codes = array();
        $generated_ids   = array();
        $image_files     = array();

        for ( $i = 0; $i < $quantity; $i++ ) {
            // Generate a unique 5-character alphanumeric Set Code for each pack
            $set_code = self::generate_unique_set_code();

            for ( $k = 1; $k <= $bundle_qty; $k++ ) {
                $item_code       = self::generate_unique_code( $client_id, $plan_id, $set_code );
                $item_target_url = home_url( '/?qr_id=' . $item_code );
                $item_file_info  = self::save_qr_code_image_file( $item_code, $item_target_url );

                $inserted = $wpdb->insert( $table_qrcodes, array(
                    'unique_code'    => $item_code,
                    'set_code'       => $set_code,
                    'bundle_code'    => $set_code,
                    'is_bundle'      => 0,
                    'client_id'      => $client_id,
                    'plan_id'        => $plan_id,
                    'client_plan_id' => $client_plan_id,
                    'request_id'     => $request_id,
                    'qr_url'         => $item_target_url,
                    'qr_image_url'   => $item_file_info['file_url'],
                    'status'         => 'generated',
                    'activation_date'=> null,
                    'suspension_date'=> null,
                    'customer_id'    => null,
                    'created_at'     => current_time( 'mysql' ),
                ) );

                if ( $inserted ) {
                    $item_id = $wpdb->insert_id;
                    $generated_ids[] = $item_id;
                    $generated_codes[] = array(
                        'qr_id'        => $item_id,
                        'unique_code'  => $item_code,
                        'set_code'     => $set_code,
                        'bundle_code'  => $set_code,
                        'qr_url'       => $item_target_url,
                        'qr_image_url' => $item_file_info['file_url'],
                        'file_path'    => $item_file_info['file_path'],
                        'file_name'    => $item_file_info['file_name'],
                    );

                    if ( ! empty( $item_file_info['file_path'] ) && file_exists( $item_file_info['file_path'] ) ) {
                        $image_files[] = array(
                            'path'     => $item_file_info['file_path'],
                            'set_code' => $set_code,
                            'code'     => $item_code,
                            'filename' => $item_file_info['file_name'],
                        );
                    }
                }
            }
        }

        $total_qrs = count( $generated_ids );
        $zip_url   = null;

        // Build Digital Delivery ZIP Archive
        if ( class_exists( 'ZipArchive' ) && ! empty( $image_files ) ) {
            $upload_dir = wp_upload_dir();
            $batch_dir  = $upload_dir['basedir'] . '/qr-batches/';
            $batch_url  = $upload_dir['baseurl'] . '/qr-batches/';

            if ( ! file_exists( $batch_dir ) ) {
                wp_mkdir_p( $batch_dir );
            }

            $zip_filename = 'batch_' . sanitize_file_name( $batch_number ) . '.zip';
            $zip_filepath = $batch_dir . $zip_filename;

            $zip = new ZipArchive();
            if ( $zip->open( $zip_filepath, ZipArchive::CREATE | ZipArchive::OVERWRITE ) === true ) {
                // Add CSV Manifest
                $csv_lines = array();
                $csv_lines[] = "Batch Number,Set Code,Unique QR Code,Scan Target Link,Status,Activation State,Issue Date";

                foreach ( $generated_codes as $gc ) {
                    $csv_lines[] = sprintf(
                        '"%s","%s","%s","%s","%s","%s","%s"',
                        $batch_number,
                        $gc['set_code'],
                        $gc['unique_code'],
                        $gc['qr_url'],
                        'generated',
                        'Non-Activated (Pending Customer Scan)',
                        current_time( 'Y-m-d H:i:s' )
                    );
                }
                $manifest_content = implode( "\r\n", $csv_lines );
                $zip->addFromString( 'manifest_' . $batch_number . '.csv', $manifest_content );

                // Add QR code images
                foreach ( $image_files as $img ) {
                    if ( file_exists( $img['path'] ) ) {
                        $zip->addFile( $img['path'], 'qrcodes/' . $img['set_code'] . '/' . $img['filename'] );
                    }
                }

                $zip->close();

                if ( file_exists( $zip_filepath ) ) {
                    $zip_url = $batch_url . $zip_filename;
                }
            }
        }

        // Update Request record
        $now = current_time( 'mysql' );
        $current_user_id = get_current_user_id();
        $auto_note = "Approved & Digitally Generated {$total_qrs} QRs ({$quantity} packs, Batch: {$batch_number})";
        $combined_remarks = trim( ( ! empty( $req->admin_remarks ) ? $req->admin_remarks . " | " : "" ) . ( ! empty( $admin_remarks ) ? $admin_remarks : $auto_note ) );

        $wpdb->update(
            $table_requests,
            array(
                'status'              => 'completed',
                'batch_number'        => $batch_number,
                'total_qrs_generated' => $total_qrs,
                'zip_download_url'    => $zip_url,
                'admin_remarks'       => $combined_remarks,
                'approved_at'         => $now,
                'approved_by'         => $current_user_id,
                'updated_at'          => $now,
            ),
            array( 'request_id' => $request_id ),
            array( '%s', '%s', '%d', '%s', '%s', '%s', '%d', '%s' ),
            array( '%d' )
        );

        // Audit Trail
        $table_status_logs = $wpdb->prefix . 'qr_status_logs';
        foreach ( $generated_codes as $gc ) {
            $wpdb->insert(
                $table_status_logs,
                array(
                    'qr_id'              => $gc['qr_id'],
                    'unique_code'        => $gc['unique_code'],
                    'old_status'         => 'new',
                    'new_status'         => 'generated',
                    'changed_by'         => 'admin',
                    'changed_by_user_id' => $current_user_id,
                    'reason'             => 'Digitally Generated via Admin Approval for Request #REQ-' . $request_id . ' (' . $batch_number . ')',
                    'created_at'         => $now,
                ),
                array( '%d', '%s', '%s', '%s', '%s', '%d', '%s', '%s' )
            );
        }

        return array(
            'request_id'          => $request_id,
            'batch_number'        => $batch_number,
            'total_qrs_generated' => $total_qrs,
            'quantity'            => $quantity,
            'bundle_qty'          => $bundle_qty,
            'zip_download_url'    => $zip_url,
            'generated_ids'       => $generated_ids,
            'client_name'         => $client_name,
        );
    }

    public static function build_qrcodes_where_clause( $search = '', $client_id = 0, $plan_id = 0, $status = '', $from_date = '', $to_date = '', $request_id = 0 ) {
        global $wpdb;
        $where = array( "1=1" );
        $params = array();

        if ( ! empty( $search ) ) {
            $where[] = "q.unique_code LIKE %s";
            $params[] = '%' . $wpdb->esc_like( $search ) . '%';
        }

        if ( $client_id > 0 ) {
            $where[] = "q.client_id = %d";
            $params[] = $client_id;
        }

        if ( $plan_id > 0 ) {
            $where[] = "q.plan_id = %d";
            $params[] = $plan_id;
        }

        if ( $request_id > 0 ) {
            $where[] = "q.request_id = %d";
            $params[] = $request_id;
        }

        if ( ! empty( $status ) ) {
            $where[] = "q.status = %s";
            $params[] = $status;
        }

        if ( ! empty( $from_date ) ) {
            $where[] = "q.created_at >= %s";
            $params[] = $from_date . ' 00:00:00';
        }

        if ( ! empty( $to_date ) ) {
            $where[] = "q.created_at <= %s";
            $params[] = $to_date . ' 23:59:59';
        }

        $where_sql = implode( ' AND ', $where );
        if ( ! empty( $params ) ) {
            $where_sql = $wpdb->prepare( $where_sql, $params );
        }

        return $where_sql;
    }

    public static function get_all_qrcodes_count( $search = '', $client_id = 0, $plan_id = 0, $status = '', $from_date = '', $to_date = '', $request_id = 0 ) {
        global $wpdb;
        $table_qrcodes = $wpdb->prefix . 'qrcodes';
        $where_clause  = self::build_qrcodes_where_clause( $search, $client_id, $plan_id, $status, $from_date, $to_date, $request_id );

        return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table_qrcodes} q WHERE {$where_clause}" );
    }

    public static function get_all_qrcodes( $search = '', $client_id = 0, $plan_id = 0, $status = '', $from_date = '', $to_date = '', $limit = 50, $offset = 0, $request_id = 0 ) {
        global $wpdb;
        $table_qrcodes = $wpdb->prefix . 'qrcodes';
        $table_plans   = $wpdb->prefix . 'plans';

        $where_clause = self::build_qrcodes_where_clause( $search, $client_id, $plan_id, $status, $from_date, $to_date, $request_id );

        $sql = "SELECT q.*, p.plan_name, p.plan_code 
                FROM {$table_qrcodes} q 
                LEFT JOIN {$table_plans} p ON q.plan_id = p.plan_id 
                WHERE {$where_clause} 
                ORDER BY q.qr_id DESC";

        if ( $limit > 0 ) {
            $sql .= $wpdb->prepare( " LIMIT %d OFFSET %d", $limit, $offset );
        }

        $results = $wpdb->get_results( $sql );

        foreach ( $results as &$row ) {
            $user = get_userdata( $row->client_id );
            $row->client_name  = $user ? $user->display_name : 'Unknown Client';
            $row->client_email = $user ? $user->user_email : '';
        }

        return $results;
    }

    public function handle_export_requests() {
        if ( ! isset( $_GET['action'] ) || ! current_user_can( 'manage_options' ) ) {
            return;
        }

        $action = sanitize_text_field( $_GET['action'] );

        if ( $action === 'qr_export_pdf' ) {
            $this->export_pdf();
        } elseif ( $action === 'qr_export_excel' ) {
            $this->export_excel();
        } elseif ( $action === 'qr_export_report_excel' ) {
            $this->export_filtered_report_excel();
        }
    }

    private function export_filtered_report_excel() {
        if ( ! isset( $_GET['security'] ) || ! wp_verify_nonce( $_GET['security'], 'qr_admin_nonce' ) ) {
            wp_die( 'Security check failed.' );
        }

        $search        = isset( $_GET['s'] ) ? sanitize_text_field( $_GET['s'] ) : '';
        $client_id     = isset( $_GET['client_id'] ) ? intval( $_GET['client_id'] ) : 0;
        $plan_id       = isset( $_GET['plan_id'] ) ? intval( $_GET['plan_id'] ) : 0;
        $status        = isset( $_GET['status'] ) ? sanitize_text_field( $_GET['status'] ) : '';
        $from_date     = isset( $_GET['from_date'] ) ? sanitize_text_field( $_GET['from_date'] ) : '';
        $to_date       = isset( $_GET['to_date'] ) ? sanitize_text_field( $_GET['to_date'] ) : '';

        // Fetch all matching records without pagination limit for export
        $qrs = self::get_all_qrcodes( $search, $client_id, $plan_id, $status, $from_date, $to_date, 0, 0 );

        if ( empty( $qrs ) ) {
            wp_die( 'No QR code records found matching the applied filters.' );
        }

        $filename = "All_QRCodes_Report_" . date( 'Ymd_His' ) . ".xls";

        header( "Content-Type: application/vnd.ms-excel; charset=utf-8" );
        header( "Content-Disposition: attachment; filename=\"$filename\"" );
        header( "Pragma: no-cache" );
        header( "Expires: 0" );

        echo '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">';
        echo '<head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body>';
        echo '<table border="1">';
        echo '<tr style="background-color:#007cba; color:#ffffff; font-weight:bold;">';
        echo '<th>QR Image</th>';
        echo '<th>Unique QR Code ID</th>';
        echo '<th>Client Name</th>';
        echo '<th>Client Email</th>';
        echo '<th>Plan Name</th>';
        echo '<th>Plan Code</th>';
        echo '<th>Linked Inventory / Item</th>';
        echo '<th>Backend Scan Target Link</th>';
        echo '<th>Status</th>';
        echo '<th>Activation Date</th>';
        echo '<th>Suspension / Expiry Date</th>';
        echo '<th>Created At</th>';
        echo '</tr>';

        foreach ( $qrs as $qr ) {
            echo '<tr>';
            echo '<td style="text-align:center; vertical-align:middle; width:110px; height:110px;"><img src="' . esc_attr( $qr->qr_image_url ) . '" width="90" height="90"></td>';
            echo '<td style="vertical-align:middle; font-weight:bold; font-family:monospace;">' . esc_html( $qr->unique_code ) . '</td>';
            echo '<td style="vertical-align:middle;">' . esc_html( $qr->client_name ) . '</td>';
            echo '<td style="vertical-align:middle;">' . esc_html( $qr->client_email ) . '</td>';
            echo '<td style="vertical-align:middle;">' . esc_html( $qr->plan_name ) . '</td>';
            echo '<td style="vertical-align:middle;">' . esc_html( $qr->plan_code ) . '</td>';
            echo '<td style="vertical-align:middle;">' . esc_html( $qr->inventory_name ? $qr->inventory_name : '—' ) . '</td>';
            echo '<td style="vertical-align:middle;"><a href="' . esc_url( $qr->qr_url ) . '">' . esc_html( $qr->qr_url ) . '</a></td>';
            echo '<td style="vertical-align:middle;">' . esc_html( ucfirst( $qr->status ) ) . '</td>';
            echo '<td style="vertical-align:middle;">' . esc_html( $qr->activation_date ? $qr->activation_date : '—' ) . '</td>';
            echo '<td style="vertical-align:middle;">' . esc_html( $qr->suspension_date ? $qr->suspension_date : '—' ) . '</td>';
            echo '<td style="vertical-align:middle;">' . esc_html( $qr->created_at ) . '</td>';
            echo '</tr>';
        }

        echo '</table></body></html>';
        exit;
    }

    private function export_pdf() {
        if ( ! isset( $_GET['security'] ) || ! wp_verify_nonce( $_GET['security'], 'qr_admin_nonce' ) ) {
            wp_die( 'Security check failed.' );
        }

        $ids = isset( $_GET['ids'] ) ? sanitize_text_field( $_GET['ids'] ) : '';
        if ( empty( $ids ) ) {
            wp_die( 'No QR IDs provided for export.' );
        }

        $id_array = array_map( 'intval', explode( ',', $ids ) );
        global $wpdb;
        $table_qrcodes = $wpdb->prefix . 'qrcodes';
        $table_plans   = $wpdb->prefix . 'plans';

        $in_clause = implode( ',', $id_array );
        $sql = "SELECT q.*, p.plan_name, p.plan_code, p.duration_days, p.price_inr 
                FROM {$table_qrcodes} q 
                LEFT JOIN {$table_plans} p ON q.plan_id = p.plan_id 
                WHERE q.qr_id IN ({$in_clause}) 
                ORDER BY q.qr_id ASC";
        $qrs = $wpdb->get_results( $sql );

        if ( empty( $qrs ) ) {
            wp_die( 'No valid QR codes found.' );
        }

        require_once QR_PROJECT_DIR . 'vendor/autoload.php';

        $options = new \Dompdf\Options();
        $options->set( 'isRemoteEnabled', true );
        $options->set( 'isHtml5ParserEnabled', true );
        $dompdf = new \Dompdf\Dompdf( $options );

        $html = '<!DOCTYPE html><html><head><style>
            body { font-family: sans-serif; font-size: 11px; margin: 15px; color: #333; }
            .header { text-align: center; margin-bottom: 20px; border-bottom: 2px solid #007cba; padding-bottom: 10px; }
            .header h2 { margin: 0 0 5px 0; color: #007cba; font-size: 20px; }
            .header p { margin: 0; color: #666; font-size: 11px; }
            .qr-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
            .qr-table th { background: #007cba; color: #ffffff; padding: 8px; font-size: 11px; text-align: left; }
            .qr-table td { border: 1px solid #ddd; padding: 8px; vertical-align: middle; }
            .qr-code-id { font-family: monospace; font-size: 13px; font-weight: bold; color: #007cba; }
            .qr-img { width: 90px; height: 90px; display: block; margin: 0 auto; }
        </style></head><body>';

        $html .= '<div class="header"><h2>QR Project — Batch Export</h2><p>Export Report Generated on ' . date( 'Y-m-d H:i:s' ) . '</p></div>';

        $html .= '<table class="qr-table">';
        $html .= '<thead><tr><th style="width:100px; text-align:center;">QR Image</th><th>Unique QR Code ID</th><th>Client Details</th><th>Mapped Plan</th><th>Scan Target Link</th></tr></thead><tbody>';

        foreach ( $qrs as $qr ) {
            $user = get_userdata( $qr->client_id );
            $client_name  = $user ? $user->display_name : 'N/A';
            $client_email = $user ? $user->user_email : '';

            $upload_dir = wp_upload_dir();
            $file_path  = $upload_dir['basedir'] . '/qr-codes/' . $qr->unique_code . '.png';
            $img_src    = '';
            if ( file_exists( $file_path ) ) {
                $img_src = 'data:image/png;base64,' . base64_encode( file_get_contents( $file_path ) );
            } else {
                $img_src = $qr->qr_image_url;
            }

            $html .= '<tr>';
            $html .= '<td style="text-align:center;"><img class="qr-img" src="' . esc_attr( $img_src ) . '"></td>';
            $html .= '<td><span class="qr-code-id">' . esc_html( $qr->unique_code ) . '</span></td>';
            $html .= '<td><strong>' . esc_html( $client_name ) . '</strong><br><span style="color:#666;">' . esc_html( $client_email ) . '</span></td>';
            $html .= '<td><strong>' . esc_html( $qr->plan_name ) . '</strong> (' . esc_html( $qr->plan_code ) . ')<br>Validity: ' . esc_html( $qr->duration_days ) . ' Days</td>';
            $html .= '<td><a href="' . esc_url( $qr->qr_url ) . '" style="color:#007cba; word-break:break-all;">' . esc_html( $qr->qr_url ) . '</a></td>';
            $html .= '</tr>';
        }

        $html .= '</tbody></table></body></html>';

        $dompdf->loadHtml( $html );
        $dompdf->setPaper( 'A4', 'portrait' );
        $dompdf->render();

        $dompdf->stream( "QRCodes_Export_" . date( 'Ymd_His' ) . ".pdf", array( "Attachment" => true ) );
        exit;
    }

    private function export_excel() {
        if ( ! isset( $_GET['security'] ) || ! wp_verify_nonce( $_GET['security'], 'qr_admin_nonce' ) ) {
            wp_die( 'Security check failed.' );
        }

        $ids = isset( $_GET['ids'] ) ? sanitize_text_field( $_GET['ids'] ) : '';
        if ( empty( $ids ) ) {
            wp_die( 'No QR IDs provided for export.' );
        }

        $id_array = array_map( 'intval', explode( ',', $ids ) );
        global $wpdb;
        $table_qrcodes = $wpdb->prefix . 'qrcodes';
        $table_plans   = $wpdb->prefix . 'plans';

        $in_clause = implode( ',', $id_array );
        $sql = "SELECT q.*, p.plan_name, p.plan_code, p.duration_days, p.price_inr 
                FROM {$table_qrcodes} q 
                LEFT JOIN {$table_plans} p ON q.plan_id = p.plan_id 
                WHERE q.qr_id IN ({$in_clause}) 
                ORDER BY q.qr_id ASC";
        $qrs = $wpdb->get_results( $sql );

        if ( empty( $qrs ) ) {
            wp_die( 'No valid QR codes found.' );
        }

        $filename = "QRCodes_Export_" . date( 'Ymd_His' ) . ".xls";

        header( "Content-Type: application/vnd.ms-excel; charset=utf-8" );
        header( "Content-Disposition: attachment; filename=\"$filename\"" );
        header( "Pragma: no-cache" );
        header( "Expires: 0" );

        echo '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">';
        echo '<head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body>';
        echo '<table border="1">';
        echo '<tr style="background-color:#007cba; color:#ffffff; font-weight:bold;">';
        echo '<th>QR Image</th>';
        echo '<th>Unique QR Code ID</th>';
        echo '<th>Client Name</th>';
        echo '<th>Client Email</th>';
        echo '<th>Plan Name</th>';
        echo '<th>Plan Code</th>';
        echo '<th>Price (INR)</th>';
        echo '<th>Validity (Days)</th>';
        echo '<th>Backend Scan Target Link</th>';
        echo '<th>Status</th>';
        echo '<th>Created At</th>';
        echo '</tr>';

        foreach ( $qrs as $qr ) {
            $user = get_userdata( $qr->client_id );
            $client_name  = $user ? $user->display_name : 'N/A';
            $client_email = $user ? $user->user_email : '';

            echo '<tr>';
            echo '<td style="text-align:center; vertical-align:middle; width:110px; height:110px;"><img src="' . esc_attr( $qr->qr_image_url ) . '" width="90" height="90"></td>';
            echo '<td style="vertical-align:middle; font-weight:bold; font-family:monospace;">' . esc_html( $qr->unique_code ) . '</td>';
            echo '<td style="vertical-align:middle;">' . esc_html( $client_name ) . '</td>';
            echo '<td style="vertical-align:middle;">' . esc_html( $client_email ) . '</td>';
            echo '<td style="vertical-align:middle;">' . esc_html( $qr->plan_name ) . '</td>';
            echo '<td style="vertical-align:middle;">' . esc_html( $qr->plan_code ) . '</td>';
            echo '<td style="vertical-align:middle;">' . number_format( $qr->price_inr, 2 ) . '</td>';
            echo '<td style="vertical-align:middle;">' . esc_html( $qr->duration_days ) . '</td>';
            echo '<td style="vertical-align:middle;"><a href="' . esc_url( $qr->qr_url ) . '">' . esc_html( $qr->qr_url ) . '</a></td>';
            echo '<td style="vertical-align:middle;">' . esc_html( ucfirst( $qr->status ) ) . '</td>';
            echo '<td style="vertical-align:middle;">' . esc_html( $qr->created_at ) . '</td>';
            echo '</tr>';
        }

        echo '</table></body></html>';
        exit;
    }

    public function ajax_delete_qrcode() {
        check_ajax_referer( 'qr_admin_nonce', 'security' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized access.' ) );
        }

        global $wpdb;
        $table_qrcodes = $wpdb->prefix . 'qrcodes';
        $qr_id = isset( $_POST['qr_id'] ) ? intval( $_POST['qr_id'] ) : 0;

        if ( ! $qr_id ) {
            wp_send_json_error( array( 'message' => 'Invalid QR ID.' ) );
        }

        $qr = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table_qrcodes} WHERE qr_id = %d", $qr_id ) );
        if ( $qr ) {
            $upload_dir = wp_upload_dir();
            $file_path  = $upload_dir['basedir'] . '/qr-codes/' . $qr->unique_code . '.png';
            if ( file_exists( $file_path ) ) {
                @unlink( $file_path );
            }
        }

        $deleted = $wpdb->delete( $table_qrcodes, array( 'qr_id' => $qr_id ) );

        if ( $deleted ) {
            wp_send_json_success( array( 'message' => 'QR code and physical media file deleted successfully.' ) );
        } else {
            wp_send_json_error( array( 'message' => 'Failed to delete QR code.' ) );
        }
    }

    /**
     * AJAX endpoint: Toggle QR Code Status (Admin)
     */
    public function ajax_admin_toggle_qr_status() {
        check_ajax_referer( 'qr_admin_nonce', 'security' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized access.' ) );
        }

        $qr_id         = isset( $_POST['qr_id'] ) ? intval( $_POST['qr_id'] ) : 0;
        $target_status = isset( $_POST['target_status'] ) ? sanitize_text_field( $_POST['target_status'] ) : '';

        if ( ! $qr_id || ! in_array( $target_status, array( 'suspended', 'activated' ) ) ) {
            wp_send_json_error( array( 'message' => 'Invalid parameters.' ) );
        }

        global $wpdb;
        $table_qrcodes = $wpdb->prefix . 'qrcodes';
        $qr = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table_qrcodes} WHERE qr_id = %d", $qr_id ) );

        if ( ! $qr ) {
            wp_send_json_error( array( 'message' => 'QR Code record not found.' ) );
        }

        // Guard: If trying to reactivate an individual child QR whose Master Bundle is suspended
        if ( $target_status === 'activated' && empty( $qr->is_bundle ) && ! empty( $qr->bundle_code ) ) {
            $master = $wpdb->get_row( $wpdb->prepare(
                "SELECT * FROM {$table_qrcodes} WHERE unique_code = %s AND (is_bundle = 1 OR unique_code LIKE 'RCCPLB%')",
                $qr->bundle_code
            ) );
            if ( $master && $master->status === 'suspended' ) {
                wp_send_json_error( array(
                    'message' => 'Cannot reactivate individual QR Code because its Master Bundle (' . $qr->bundle_code . ') is currently suspended. Please reactivate the Master Bundle first.'
                ) );
            }
        }

        $is_bundle = ( ! empty( $qr->is_bundle ) || stripos( $qr->unique_code, 'RCCPLB' ) === 0 );
        $reason = ( $target_status === 'suspended' ) ? 'Suspended by Administrator via All QR Codes View' : 'Reactivated by Administrator via All QR Codes View';

        $updated = QR_Project_DB::update_qr_status( $qr->qr_id, $target_status, 'admin', $reason, get_current_user_id() );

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
}

new QR_Project_Generator();
