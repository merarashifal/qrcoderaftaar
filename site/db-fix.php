<?php
require_once 'wp-load.php';
global $wpdb;

// 1. Fix the +99 years bug in DB
$wpdb->query("UPDATE wp_qr_codes SET date_deactivated = NULL WHERE date_deactivated > '2100-01-01'");

// 2. Fix the out-of-sync QRs for suspended customers
$suspended_customers = $wpdb->get_results("SELECT user_id FROM wp_usermeta WHERE meta_key = 'qr_customer_status' AND meta_value = 'suspended'");
foreach ($suspended_customers as $cust) {
    $wpdb->query($wpdb->prepare(
        "UPDATE wp_qr_codes SET status = 'deactivated', date_deactivated = current_timestamp() WHERE customer_id = %d AND status = 'activated'",
        $cust->user_id
    ));
}

echo "Database fixed!";
