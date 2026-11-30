<?php
require_once('wp-load.php');

$crud = new QR_CRUD();
$_POST['client_id'] = 1;
$_POST['security'] = wp_create_nonce('qr_admin_nonce');
wp_set_current_user(1); 

try {
    $crud->handle_ajax_get_client_plan_summary();
} catch (Error $e) {
    echo "Error: " . $e->getMessage() . " on line " . $e->getLine() . " in " . $e->getFile();
}
