<?php
require_once('wp-load.php');
if (!defined('ABSPATH')) define('ABSPATH', dirname(__FILE__) . '/');

$action = 'qr_get_client_plan_summary';
$client_id = 1;

$_POST['action'] = $action;
$_POST['client_id'] = $client_id;
$_POST['security'] = wp_create_nonce('qr_erp_admin_nonce');

// Mock current_user_can to return true for testing
$current_user = wp_set_current_user(1); 

ob_start();
try {
    do_action('wp_ajax_' . $action);
} catch (Exception $e) {
    echo "Exception: " . $e->getMessage();
} catch (Error $e) {
    echo "Error: " . $e->getMessage() . " on line " . $e->getLine() . " in " . $e->getFile();
}
$output = ob_get_clean();
echo "Output: \n" . $output;
