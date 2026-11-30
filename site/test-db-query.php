<?php
require_once('wp-load.php');
global $wpdb;
$client_id = 1;

$plans = $wpdb->get_results($wpdb->prepare("
            SELECT cp.client_plan_id, cp.start_date, p.plan_id, p.plan_name,
                   (SELECT COUNT(*) FROM wp_qr_codes WHERE plan_id = p.plan_id AND client_id = %d) as total_allocated,
                   (SELECT COUNT(*) FROM wp_qr_codes WHERE plan_id = p.plan_id AND client_id = %d AND status = 'activated') as total_activated,
                   (SELECT COUNT(*) FROM wp_qr_codes WHERE plan_id = p.plan_id AND client_id = %d AND status = 'deactivated') as total_suspended
            FROM wp_client_plans cp
            INNER JOIN wp_plans p ON cp.plan_id = p.plan_id
            WHERE cp.client_id = %d AND cp.status = 'active'
        ", $client_id, $client_id, $client_id, $client_id));

if ($wpdb->last_error) {
    echo "DB Error: " . $wpdb->last_error;
} else {
    print_r($plans);
}
