<?php
require 'wp-load.php'; 
global $wpdb; 
$wpdb->query('TRUNCATE TABLE wp_qr_codes'); 
echo 'Truncated wp_qr_codes.';
