<?php
require 'wp-load.php';
global $wpdb;

$tables = [
    'wp_clients',
    'wp_customer',
    'wp_customer_qr_map',
    'wp_qr_codes',
    'wp_plans',
    'wp_client_plans'
];

foreach ($tables as $table) {
    $wpdb->query("DROP TABLE IF EXISTS $table");
    echo "Dropped $table\n";
}

// Remove the user roles we created
remove_role('qr_client');
remove_role('qr_customer');

echo "Database cleaned up successfully.\n";
