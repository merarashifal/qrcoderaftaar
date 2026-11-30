<?php
require_once('wp-load.php');

$crud = new QR_CRUD();
$_POST['client_id'] = 1;
$_POST['security'] = wp_create_nonce('qr_generate_nonce');
$_POST['action'] = 'qr_get_client_plan_summary';

// We must spoof current_user_can?
wp_set_current_user(1); // Assuming 1 is admin

try {
    $crud->handle_get_client_plan_summary();
} catch (Exception $e) {
    echo "Exception: " . $e->getMessage();
}
