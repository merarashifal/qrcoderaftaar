<?php
require 'wp-load.php';
// Simulate valid post
$_POST['client_name'] = 'test';
$_POST['email'] = 'test@test.com';
$_POST['password'] = 'abc';
$_POST['phone'] = '123';
$_POST['status'] = 'active';
$_REQUEST['security'] = wp_create_nonce('qr_save_client');

// call hook
ob_start();
try {
    do_action('wp_ajax_qr_save_client');
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
echo "Output: " . ob_get_clean();
