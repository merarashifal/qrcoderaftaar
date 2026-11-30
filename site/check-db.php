<?php
require 'wp-load.php';
global $wpdb;
$cols = $wpdb->get_results('DESCRIBE wp_clients');
print_r($cols);
