<?php
$file = 'c:/xampp/htdocs/QRCode/wp-content/plugins/qrcode-generator-erp/includes/class-qr-crud.php';
$content = file_get_contents($file);

// Let's use regex to completely obliterate these functions wherever they exist
$content = preg_replace('/public function handle_get_client_plan_summary\(\)\s*\{.*?(?=public function |\}\s*$)/s', '', $content);
$content = preg_replace('/public function handle_get_client_qr_details\(\)\s*\{.*?(?=public function |\}\s*$)/s', '', $content);

// Clean up trailing spaces/braces
$content = preg_replace('/}\s*$/', "\n}\n", trim($content));

file_put_contents($file, $content);
echo "Cleaned violently.\n";
