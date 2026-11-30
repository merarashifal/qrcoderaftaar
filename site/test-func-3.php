<?php
require_once('wp-load.php');
$crud = new QR_CRUD();
$_POST['client_id'] = 1;
wp_set_current_user(1);
ob_start();
try {
    $crud->handle_get_client_plan_summary();
} catch(Exception $e) {
    echo $e->getMessage();
}
$output = ob_get_clean();
echo "OUTPUT:\n$output";
