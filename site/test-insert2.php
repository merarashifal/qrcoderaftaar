<?php
require 'wp-load.php'; 
global $wpdb; 
$data = [
    'client_name'=>'raftaar', 
    'contact_person_email'=>'raftaar@raftaar.com', 
    'password'=>wp_hash_password('123'), 
    'status'=>'active'
]; 
$result = $wpdb->insert('wp_clients', $data); 
if ($result === false) {
    echo "Error: " . $wpdb->last_error . "\n";
} else {
    echo "Success! ID: " . $wpdb->insert_id . "\n";
}
