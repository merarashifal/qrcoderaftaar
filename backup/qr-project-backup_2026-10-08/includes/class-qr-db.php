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
            client_id BIGINT(20) UNSIGNED NOT NULL,
            plan_id BIGINT(20) UNSIGNED NOT NULL,
            client_plan_id BIGINT(20) UNSIGNED NOT NULL,
            customer_id BIGINT(20) UNSIGNED DEFAULT NULL,
            inventory_id BIGINT(20) UNSIGNED DEFAULT NULL,
            inventory_name VARCHAR(255) DEFAULT NULL,
            qr_url TEXT NOT NULL,
            qr_image_url TEXT DEFAULT NULL,
            status VARCHAR(50) DEFAULT 'generated',
            activation_date DATETIME DEFAULT NULL,
            suspension_date DATETIME DEFAULT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (qr_id),
            UNIQUE KEY idx_unique_code (unique_code),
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
    }
}
