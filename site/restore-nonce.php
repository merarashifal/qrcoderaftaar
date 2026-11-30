<?php
$file = 'c:/xampp/htdocs/QRCode/wp-content/plugins/qrcode-generator-erp/includes/class-qr-crud.php';
$content = file_get_contents($file);
$content = str_replace(
    "// check_ajax_referer('qr_generate_nonce', 'security');",
    "check_ajax_referer('qr_generate_nonce', 'security');",
    $content
);
file_put_contents($file, $content);
echo "Nonce checks restored.\n";
