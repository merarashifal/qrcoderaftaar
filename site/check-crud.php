<?php
$file = 'c:/xampp/htdocs/QRCode/wp-content/plugins/qrcode-generator-erp/includes/class-qr-crud.php';
$content = file_get_contents($file);
echo "Length: " . strlen($content) . "\n";
echo "Occurrences: " . substr_count($content, 'handle_get_client_plan_summary') . "\n";
