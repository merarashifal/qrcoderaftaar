<?php
function qr_erp_get_dashboard_stats() {
    global $wpdb;

    $stats = [];
    
    // QRs
    $stats['total_qrs'] = $wpdb->get_var("SELECT COUNT(*) FROM wp_qr_codes");
    $stats['active_qrs'] = $wpdb->get_var("SELECT COUNT(*) FROM wp_qr_codes WHERE status = 'activated'");
    $stats['inactive_qrs'] = $wpdb->get_var("SELECT COUNT(*) FROM wp_qr_codes WHERE status = 'deactivated'");
    $stats['suspended_qrs'] = $wpdb->get_var("SELECT COUNT(*) FROM wp_qr_codes WHERE status = 'suspended'");
    
    // Clients
    $stats['total_clients'] = $wpdb->get_var("SELECT COUNT(*) FROM wp_clients");
    $stats['active_clients'] = $wpdb->get_var("SELECT COUNT(*) FROM wp_clients WHERE status = 'active'");
    
    // Customers (Users with qr_customer role)
    $stats['total_customers'] = $wpdb->get_var("SELECT COUNT(u.ID) FROM {$wpdb->users} u INNER JOIN {$wpdb->usermeta} um ON u.ID = um.user_id WHERE um.meta_key = '{$wpdb->prefix}capabilities' AND um.meta_value LIKE '%qr_customer%'");
    
    // Recent QRs
    $stats['recent_qrs'] = $wpdb->get_results("
        SELECT q.unique_id, c.client_name, q.status, q.date_generated
        FROM wp_qr_codes q
        LEFT JOIN wp_clients c ON q.client_id = c.client_id
        ORDER BY q.qr_id DESC LIMIT 5
    ");
    
    // Recent Clients
    $stats['recent_clients'] = $wpdb->get_results("
        SELECT client_name, email, status, created_at
        FROM wp_clients
        ORDER BY client_id DESC LIMIT 5
    ");
    
    // Recent Customers
    $stats['recent_customers'] = $wpdb->get_results("
        SELECT u.display_name as name, u.user_email as email, um.meta_value as status
        FROM {$wpdb->users} u
        INNER JOIN {$wpdb->usermeta} um_cap ON u.ID = um_cap.user_id
        LEFT JOIN {$wpdb->usermeta} um ON u.ID = um.user_id AND um.meta_key = 'qr_customer_status'
        WHERE um_cap.meta_key = '{$wpdb->prefix}capabilities' AND um_cap.meta_value LIKE '%qr_customer%'
        ORDER BY u.user_registered DESC LIMIT 5
    ");

    return $stats;
}
