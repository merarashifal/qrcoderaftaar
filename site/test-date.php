<?php
require_once 'wp-load.php';
global $wpdb;
$res = $wpdb->get_results("SELECT unique_id, status, date_activated, date_deactivated FROM wp_qr_codes WHERE status='activated' LIMIT 5");
print_r($res);
