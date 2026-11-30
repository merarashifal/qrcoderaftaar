<?php
require 'wp-load.php';
global $wpdb;

$result = $wpdb->query("ALTER TABLE wp_clients ADD COLUMN password VARCHAR(255) DEFAULT NULL");
if ($result !== false) {
    echo "Added password column successfully.\n";
} else {
    echo "Error: " . $wpdb->last_error . "\n";
}
