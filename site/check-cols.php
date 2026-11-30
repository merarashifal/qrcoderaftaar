<?php
require 'wp-load.php'; 
global $wpdb; 
$cols = $wpdb->get_col('DESCRIBE wp_clients', 0); 
echo implode(', ', $cols);
