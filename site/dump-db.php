<?php
require 'wp-load.php'; 
global $wpdb; 
print_r($wpdb->get_results('SELECT * FROM wp_clients'));
