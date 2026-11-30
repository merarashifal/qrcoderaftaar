<?php
$file = 'c:/xampp/htdocs/QRCode/wp-content/plugins/qrcode-generator-erp/includes/class-qr-crud.php';
$content = file_get_contents($file);
$pos = strpos($content, 'public function handle_get_client_plan_summary');
if ($pos !== false) {
    $content = substr($content, 0, $pos);
    $content = rtrim($content) . "\n}\n";
    
    $res = file_put_contents($file, $content);
    if ($res === false) {
        echo "FAILED TO WRITE!\n";
    } else {
        echo "WROTE $res BYTES!\n";
    }
}
