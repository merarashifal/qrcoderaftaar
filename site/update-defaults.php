<?php
require 'wp-load.php';
global $wpdb;

$cols = [
    'agreement_start_date' => 'DATE DEFAULT NULL',
    'agreement_end_date' => 'DATE DEFAULT NULL',
    'qr_id_prefix' => 'VARCHAR(10) DEFAULT NULL',
    'client_url' => 'VARCHAR(255) DEFAULT NULL',
    'address_line1' => 'VARCHAR(255) DEFAULT NULL',
    'address_line2' => 'VARCHAR(255) DEFAULT NULL',
    'city' => 'VARCHAR(100) DEFAULT NULL',
    'state' => 'VARCHAR(100) DEFAULT NULL',
    'postal_code' => 'VARCHAR(20) DEFAULT NULL',
    'country' => 'VARCHAR(100) DEFAULT NULL',
    'contact_person_name' => 'VARCHAR(100) DEFAULT NULL',
    'contact_person_designation' => 'VARCHAR(100) DEFAULT NULL',
    'pan_number' => 'VARCHAR(50) DEFAULT NULL'
];

foreach ($cols as $col => $type) {
    $wpdb->query("ALTER TABLE wp_clients MODIFY $col $type");
}

echo "Updated defaults for all strict columns!\n";
