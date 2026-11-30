<?php
require_once('wp-load.php');
$crud = new QR_CRUD();
$_POST['client_id'] = 1;

// Spoof the nonce
wp_set_current_user(1);
$_POST['security'] = wp_create_nonce('qr_generate_nonce');

ob_start();
try {
    $crud->handle_get_client_plan_summary();
} catch(Exception $e) {
    echo $e->getMessage();
}
$output = ob_get_clean();
echo "OUTPUT:\n$output";
