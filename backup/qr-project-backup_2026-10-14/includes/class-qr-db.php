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
            bundle_code VARCHAR(100) DEFAULT NULL,
            is_bundle TINYINT(1) NOT NULL DEFAULT 0,
            client_id BIGINT(20) UNSIGNED NOT NULL,
            plan_id BIGINT(20) UNSIGNED NOT NULL,
            client_plan_id BIGINT(20) UNSIGNED NOT NULL,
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
            KEY idx_bundle_code (bundle_code),
            KEY idx_client_id (client_id),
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
            notes TEXT DEFAULT NULL,
            status VARCHAR(50) NOT NULL DEFAULT 'pending',
            admin_remarks TEXT DEFAULT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (request_id),
            KEY idx_client_id (client_id),
            KEY idx_plan_id (plan_id),
            KEY idx_status (status)
        ) $charset_collate;";
        dbDelta( $sql_qr_requests );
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

        return true;
    }
}
