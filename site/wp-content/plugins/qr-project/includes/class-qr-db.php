<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class QR_Project_DB {

    public static function activate() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();
        require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );

        // 1. Table wp_plans
        $table_plans = $wpdb->prefix . 'plans';
        $sql_plans = "CREATE TABLE $table_plans (
            plan_id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            plan_name VARCHAR(255) NOT NULL,
            plan_code VARCHAR(100) NOT NULL,
            price_inr DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            duration_days INT(11) NOT NULL DEFAULT 30,
            bundle_quantity INT(11) NOT NULL DEFAULT 1,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (plan_id),
            UNIQUE KEY idx_plan_code (plan_code)
        ) $charset_collate;";
        dbDelta( $sql_plans );

        // 2. Table wp_client_plans
        $table_client_plans = $wpdb->prefix . 'client_plans';
        $sql_client_plans = "CREATE TABLE $table_client_plans (
            client_plan_id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id BIGINT(20) UNSIGNED NOT NULL,
            plan_id BIGINT(20) UNSIGNED NOT NULL,
            start_date DATETIME NOT NULL,
            end_date DATETIME NOT NULL,
            status TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (client_plan_id),
            KEY idx_user_id (user_id),
            KEY idx_plan_id (plan_id)
        ) $charset_collate;";
        dbDelta( $sql_client_plans );

        // 3. Table wp_qrcodes
        $table_qrcodes = $wpdb->prefix . 'qrcodes';
        $sql_qrcodes = "CREATE TABLE $table_qrcodes (
            qr_id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            unique_code VARCHAR(100) NOT NULL,
            set_code VARCHAR(20) DEFAULT NULL,
            bundle_code VARCHAR(100) DEFAULT NULL,
            is_bundle TINYINT(1) NOT NULL DEFAULT 0,
            client_id BIGINT(20) UNSIGNED NOT NULL,
            plan_id BIGINT(20) UNSIGNED NOT NULL,
            client_plan_id BIGINT(20) UNSIGNED NOT NULL,
            order_id BIGINT(20) UNSIGNED DEFAULT NULL,
            request_id BIGINT(20) UNSIGNED DEFAULT NULL,
            customer_id BIGINT(20) UNSIGNED DEFAULT NULL,
            inventory_id BIGINT(20) UNSIGNED DEFAULT NULL,
            inventory_name VARCHAR(255) DEFAULT NULL,
            qr_url TEXT NOT NULL,
            qr_image_url TEXT DEFAULT NULL,
            status VARCHAR(50) DEFAULT 'generated',
            status_updated_by VARCHAR(50) DEFAULT NULL,
            status_reason VARCHAR(255) DEFAULT NULL,
            status_updated_at DATETIME DEFAULT NULL,
            activation_date DATETIME DEFAULT NULL,
            suspension_date DATETIME DEFAULT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (qr_id),
            UNIQUE KEY idx_unique_code (unique_code),
            KEY idx_set_code (set_code),
            KEY idx_bundle_code (bundle_code),
            KEY idx_client_id (client_id),
            KEY idx_order_id (order_id),
            KEY idx_request_id (request_id),
            KEY idx_plan_id (plan_id),
            KEY idx_customer_id (customer_id)
        ) $charset_collate;";
        dbDelta( $sql_qrcodes );

        // 4. Table wp_customer_inventory_meta
        $table_inv_meta = $wpdb->prefix . 'customer_inventory_meta';
        $sql_inv_meta = "CREATE TABLE $table_inv_meta (
            meta_id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            qr_id BIGINT(20) UNSIGNED NOT NULL,
            customer_id BIGINT(20) UNSIGNED NOT NULL,
            inventory_id BIGINT(20) UNSIGNED NOT NULL,
            meta_key VARCHAR(255) NOT NULL,
            meta_value LONGTEXT DEFAULT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (meta_id),
            KEY idx_qr_id (qr_id),
            KEY idx_customer_id (customer_id),
            KEY idx_meta_key (meta_key)
        ) $charset_collate;";
        dbDelta( $sql_inv_meta );

        // 5. Table wp_qr_status_logs
        $table_status_logs = $wpdb->prefix . 'qr_status_logs';
        $sql_status_logs = "CREATE TABLE $table_status_logs (
            log_id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            qr_id BIGINT(20) UNSIGNED NOT NULL,
            unique_code VARCHAR(100) NOT NULL,
            old_status VARCHAR(50) DEFAULT NULL,
            new_status VARCHAR(50) NOT NULL,
            changed_by VARCHAR(50) NOT NULL,
            changed_by_user_id BIGINT(20) UNSIGNED DEFAULT NULL,
            reason VARCHAR(255) DEFAULT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (log_id),
            KEY idx_qr_id (qr_id),
            KEY idx_unique_code (unique_code),
            KEY idx_changed_by (changed_by)
        ) $charset_collate;";
        dbDelta( $sql_status_logs );

        // 6. Table wp_qr_requests
        $table_qr_requests = $wpdb->prefix . 'qr_requests';
        $sql_qr_requests = "CREATE TABLE $table_qr_requests (
            request_id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            client_id BIGINT(20) UNSIGNED NOT NULL,
            plan_id BIGINT(20) UNSIGNED NOT NULL,
            client_plan_id BIGINT(20) UNSIGNED NOT NULL,
            quantity INT(11) NOT NULL DEFAULT 1,
            batch_number VARCHAR(50) DEFAULT NULL,
            total_qrs_generated INT(11) DEFAULT 0,
            zip_download_url TEXT DEFAULT NULL,
            notes TEXT DEFAULT NULL,
            status VARCHAR(50) NOT NULL DEFAULT 'pending',
            admin_remarks TEXT DEFAULT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            approved_at DATETIME DEFAULT NULL,
            approved_by BIGINT(20) UNSIGNED DEFAULT NULL,
            PRIMARY KEY  (request_id),
            KEY idx_client_id (client_id),
            KEY idx_plan_id (plan_id),
            KEY idx_batch_number (batch_number),
            KEY idx_status (status)
        ) $charset_collate;";
        dbDelta( $sql_qr_requests );

        // 7. Table wp_pilot_numbers
        $table_pilot_numbers = $wpdb->prefix . 'pilot_numbers';
        $sql_pilot_numbers = "CREATE TABLE $table_pilot_numbers (
            pilot_id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            country_code VARCHAR(10) NOT NULL DEFAULT '+91',
            country_name VARCHAR(100) NOT NULL DEFAULT 'India',
            country_iso VARCHAR(10) NOT NULL DEFAULT 'IN',
            number_type VARCHAR(20) NOT NULL DEFAULT 'mobile',
            std_code VARCHAR(10) DEFAULT NULL,
            phone_number VARCHAR(20) NOT NULL,
            full_number VARCHAR(30) NOT NULL,
            display_number VARCHAR(50) NOT NULL,
            provider_label VARCHAR(150) DEFAULT NULL,
            is_default TINYINT(1) NOT NULL DEFAULT 0,
            status TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (pilot_id),
            KEY idx_status (status),
            KEY idx_number_type (number_type),
            KEY idx_phone_number (phone_number),
            KEY idx_full_number (full_number)
        ) $charset_collate;";
        dbDelta( $sql_pilot_numbers );

        // 8. Table wp_call_transactions
        $table_call_transactions = $wpdb->prefix . 'call_transactions';
        $sql_call_transactions = "CREATE TABLE $table_call_transactions (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            transaction_id VARCHAR(64) NOT NULL,
            qr_id BIGINT(20) UNSIGNED DEFAULT NULL,
            qr_code VARCHAR(100) DEFAULT NULL,
            customer_id BIGINT(20) UNSIGNED DEFAULT NULL,
            contact_type VARCHAR(20) NOT NULL DEFAULT 'primary',
            qr_owner_number VARCHAR(30) NOT NULL,
            extension VARCHAR(10) NOT NULL,
            pilot_number VARCHAR(30) NOT NULL,
            calling_party_number VARCHAR(30) DEFAULT NULL,
            status VARCHAR(50) NOT NULL DEFAULT 'initiated',
            call_duration INT(11) NOT NULL DEFAULT 0,
            dial_url VARCHAR(255) DEFAULT NULL,
            caller_ip VARCHAR(50) DEFAULT NULL,
            caller_user_agent TEXT DEFAULT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            UNIQUE KEY idx_transaction_id (transaction_id),
            KEY idx_extension (extension),
            KEY idx_pilot_number (pilot_number),
            KEY idx_qr_id (qr_id),
            KEY idx_qr_code (qr_code),
            KEY idx_status (status),
            KEY idx_created_at (created_at)
        ) $charset_collate;";
        dbDelta( $sql_call_transactions );

        // 9. Table wp_qr_orders
        $table_qr_orders = $wpdb->prefix . 'qr_orders';
        $sql_qr_orders = "CREATE TABLE $table_qr_orders (
            order_id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            order_number VARCHAR(64) NOT NULL,
            customer_id BIGINT(20) UNSIGNED NOT NULL,
            client_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 14,
            plan_id BIGINT(20) UNSIGNED NOT NULL,
            client_plan_id BIGINT(20) UNSIGNED NOT NULL,
            set_code VARCHAR(20) DEFAULT NULL,
            bundle_quantity INT(11) NOT NULL DEFAULT 1,
            unit_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            tax_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            total_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            currency VARCHAR(10) NOT NULL DEFAULT 'INR',
            payment_gateway VARCHAR(50) NOT NULL DEFAULT 'simulated',
            gateway_order_id VARCHAR(100) DEFAULT NULL,
            gateway_payment_id VARCHAR(100) DEFAULT NULL,
            payment_status VARCHAR(30) NOT NULL DEFAULT 'pending',
            payment_method VARCHAR(50) DEFAULT NULL,
            billing_name VARCHAR(150) NOT NULL,
            billing_email VARCHAR(150) NOT NULL,
            billing_phone VARCHAR(30) NOT NULL,
            shipping_address TEXT DEFAULT NULL,
            qr_ids LONGTEXT DEFAULT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (order_id),
            UNIQUE KEY idx_order_number (order_number),
            KEY idx_customer_id (customer_id),
            KEY idx_client_id (client_id),
            KEY idx_plan_id (plan_id),
            KEY idx_payment_status (payment_status),
            KEY idx_gateway_order_id (gateway_order_id)
        ) $charset_collate;";
        dbDelta( $sql_qr_orders );

        // Ensure order_id and request_id columns exist in wp_qrcodes
        $check_col = $wpdb->get_results( "SHOW COLUMNS FROM `{$table_qrcodes}` LIKE 'order_id'" );
        if ( empty( $check_col ) ) {
            $wpdb->query( "ALTER TABLE `{$table_qrcodes}` ADD COLUMN `order_id` BIGINT(20) UNSIGNED DEFAULT NULL AFTER `client_plan_id`, ADD INDEX `idx_order_id` (`order_id`)" );
        }
        $check_req = $wpdb->get_results( "SHOW COLUMNS FROM `{$table_qrcodes}` LIKE 'request_id'" );
        if ( empty( $check_req ) ) {
            $wpdb->query( "ALTER TABLE `{$table_qrcodes}` ADD COLUMN `request_id` BIGINT(20) UNSIGNED DEFAULT NULL AFTER `order_id`, ADD INDEX `idx_request_id` (`request_id`)" );
        }

        // Ensure fulfillment columns exist in wp_qr_requests
        $table_qr_requests = $wpdb->prefix . 'qr_requests';
        $check_req_cols = $wpdb->get_col( "SHOW COLUMNS FROM `{$table_qr_requests}`" );
        if ( ! in_array( 'batch_number', $check_req_cols ) ) {
            $wpdb->query( "ALTER TABLE `{$table_qr_requests}` ADD COLUMN `batch_number` VARCHAR(50) DEFAULT NULL AFTER `quantity`, ADD INDEX `idx_batch_number` (`batch_number`)" );
        }
        if ( ! in_array( 'total_qrs_generated', $check_req_cols ) ) {
            $wpdb->query( "ALTER TABLE `{$table_qr_requests}` ADD COLUMN `total_qrs_generated` INT(11) DEFAULT 0 AFTER `batch_number`" );
        }
        if ( ! in_array( 'zip_download_url', $check_req_cols ) ) {
            $wpdb->query( "ALTER TABLE `{$table_qr_requests}` ADD COLUMN `zip_download_url` TEXT DEFAULT NULL AFTER `total_qrs_generated`" );
        }
        if ( ! in_array( 'approved_at', $check_req_cols ) ) {
            $wpdb->query( "ALTER TABLE `{$table_qr_requests}` ADD COLUMN `approved_at` DATETIME DEFAULT NULL AFTER `updated_at`" );
        }
        if ( ! in_array( 'approved_by', $check_req_cols ) ) {
            $wpdb->query( "ALTER TABLE `{$table_qr_requests}` ADD COLUMN `approved_by` BIGINT(20) UNSIGNED DEFAULT NULL AFTER `approved_at`" );
        }
    }

    /**
     * Log and update QR code status with actor audit trail
     */
    public static function update_qr_status( $qr_id, $new_status, $changed_by, $reason = '', $user_id = null ) {
        global $wpdb;
        $table_qrcodes     = $wpdb->prefix . 'qrcodes';
        $table_status_logs = $wpdb->prefix . 'qr_status_logs';

        $qr = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table_qrcodes} WHERE qr_id = %d", $qr_id ) );
        if ( ! $qr ) {
            return false;
        }

        $old_status = $qr->status;
        $now = current_time( 'mysql' );

        if ( empty( $user_id ) && is_user_logged_in() ) {
            $user_id = get_current_user_id();
        }

        // Update wp_qrcodes
        $wpdb->update(
            $table_qrcodes,
            array(
                'status'            => $new_status,
                'status_updated_by' => $changed_by,
                'status_reason'     => $reason,
                'status_updated_at' => $now,
            ),
            array( 'qr_id' => $qr_id ),
            array( '%s', '%s', '%s', '%s' ),
            array( '%d' )
        );

        // Insert audit record into wp_qr_status_logs
        $wpdb->insert(
            $table_status_logs,
            array(
                'qr_id'              => $qr_id,
                'unique_code'        => $qr->unique_code,
                'old_status'         => $old_status,
                'new_status'         => $new_status,
                'changed_by'         => $changed_by,
                'changed_by_user_id' => $user_id,
                'reason'             => $reason,
                'created_at'         => $now,
            ),
            array( '%d', '%s', '%s', '%s', '%s', '%d', '%s', '%s' )
        );

        // BUNDLE CASCADE: If this QR is a Master Bundle, cascade the status to all associated item QRs!
        $is_bundle = ( ! empty( $qr->is_bundle ) || stripos( $qr->unique_code, 'RCCPLB' ) === 0 );
        if ( $is_bundle ) {
            $bundle_code = $qr->unique_code;
            $child_qrs = $wpdb->get_results( $wpdb->prepare(
                "SELECT * FROM {$table_qrcodes} WHERE bundle_code = %s AND qr_id != %d",
                $bundle_code,
                $qr_id
            ) );

            if ( ! empty( $child_qrs ) ) {
                $cascade_reason = ( empty( $reason ) ? '' : $reason . ' — ' ) . 'Cascaded from Master Bundle (' . $bundle_code . ')';
                foreach ( $child_qrs as $child ) {
                    if ( $child->status !== $new_status ) {
                        $child_old_status = $child->status;
                        $wpdb->update(
                            $table_qrcodes,
                            array(
                                'status'            => $new_status,
                                'status_updated_by' => $changed_by,
                                'status_reason'     => $cascade_reason,
                                'status_updated_at' => $now,
                            ),
                            array( 'qr_id' => $child->qr_id ),
                            array( '%s', '%s', '%s', '%s' ),
                            array( '%d' )
                        );

                        // Audit log for each child QR
                        $wpdb->insert(
                            $table_status_logs,
                            array(
                                'qr_id'              => $child->qr_id,
                                'unique_code'        => $child->unique_code,
                                'old_status'         => $child_old_status,
                                'new_status'         => $new_status,
                                'changed_by'         => $changed_by,
                                'changed_by_user_id' => $user_id,
                                'reason'             => $cascade_reason,
                                'created_at'         => $now,
                            ),
                            array( '%d', '%s', '%s', '%s', '%s', '%d', '%s', '%s' )
                        );
                    }
                }
            }
        }

        return true;
    }

    /**
     * Cascade status change from a Client Plan to all its associated QR codes
     */
    public static function cascade_client_plan_status( $client_plan_id, $new_status_int, $changed_by, $reason = '', $user_id = null ) {
        global $wpdb;
        $table_client_plans = $wpdb->prefix . 'client_plans';
        $table_qrcodes      = $wpdb->prefix . 'qrcodes';
        $table_status_logs  = $wpdb->prefix . 'qr_status_logs';

        $cp = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table_client_plans} WHERE client_plan_id = %d", $client_plan_id ) );
        if ( ! $cp ) {
            return false;
        }

        $now = current_time( 'mysql' );
        $target_qr_status = ( $new_status_int == 1 ) ? 'activated' : 'suspended';

        if ( empty( $user_id ) && is_user_logged_in() ) {
            $user_id = get_current_user_id();
        }

        // Find all QRs under this client_plan_id or (client_id = cp.user_id AND plan_id = cp.plan_id)
        $qrs = $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM {$table_qrcodes} 
             WHERE (client_plan_id = %d OR (client_id = %d AND plan_id = %d))",
            $client_plan_id, $cp->user_id, $cp->plan_id
        ) );

        if ( ! empty( $qrs ) ) {
            foreach ( $qrs as $qr ) {
                // If the QR was only 'generated' (never activated by customer), keep generated
                if ( $qr->status === 'generated' ) {
                    continue;
                }

                // If reactivating, but this QR was individually suspended by admin, only admin can reactivate
                if ( $target_qr_status === 'activated' && $qr->status_updated_by === 'admin' && $changed_by !== 'admin' ) {
                    continue;
                }

                if ( $qr->status !== $target_qr_status ) {
                    $old_status = $qr->status;
                    $wpdb->update(
                        $table_qrcodes,
                        array(
                            'status'            => $target_qr_status,
                            'status_updated_by' => $changed_by,
                            'status_reason'     => $reason,
                            'status_updated_at' => $now,
                        ),
                        array( 'qr_id' => $qr->qr_id ),
                        array( '%s', '%s', '%s', '%s' ),
                        array( '%d' )
                    );

                    $wpdb->insert(
                        $table_status_logs,
                        array(
                            'qr_id'              => $qr->qr_id,
                            'unique_code'        => $qr->unique_code,
                            'old_status'         => $old_status,
                            'new_status'         => $target_qr_status,
                            'changed_by'         => $changed_by,
                            'changed_by_user_id' => $user_id,
                            'reason'             => $reason,
                            'created_at'         => $now,
                        ),
                        array( '%d', '%s', '%s', '%s', '%s', '%d', '%s', '%s' )
                    );
                }
            }
        }

        return true;
    }
}

