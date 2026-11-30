<?php
require 'wp-load.php';
$ch = curl_init('http://localhost/qrcode/wp-admin/admin-ajax.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_HEADER, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, 'action=qr_save_client&client_name=test&email=test2@test.com&password=abc&phone=123&status=active&security=' . wp_create_nonce('qr_save_client'));

// Wait! It needs to be authenticated! I will pass the cookies from an admin user!
$user_id = 1; // Assuming admin is user 1
wp_set_current_user($user_id);
wp_set_auth_cookie($user_id);

// Actually, simulating the cookie via curl is hard. Let's just execute the hook directly!
ob_start();
try {
    do_action('wp_ajax_qr_save_client');
} catch (Exception $e) {
    echo "Exception: " . $e->getMessage();
}
$output = ob_get_clean();
echo "Hook output: " . $output . "\n";
