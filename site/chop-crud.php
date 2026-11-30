<?php
$file = 'c:/xampp/htdocs/QRCode/wp-content/plugins/qrcode-generator-erp/includes/class-qr-crud.php';
$content = file_get_contents($file);

$pos = strpos($content, 'handle_get_client_plan_summary');
if ($pos !== false) {
    // Let's find the exact line it's on to be safe.
    $line_start = strrpos(substr($content, 0, $pos), "\n");
    $content = substr($content, 0, $line_start);
    $content = rtrim($content) . "\n}\n";
    file_put_contents($file, $content);
    echo "Cut successfully!\n";
} else {
    echo "Still not found!\n";
}
