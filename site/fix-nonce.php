<?php
$file = 'c:/xampp/htdocs/QRCode/wp-content/plugins/qrcode-generator-erp/admin/views/clients.php';
$content = file_get_contents($file);
$content = str_replace(
    'security: \'<?php echo wp_create_nonce("qr_generate_nonce"); ?>\'',
    'security: qrAjax.nonce',
    $content
);
file_put_contents($file, $content);
echo "Updated to use qrAjax.nonce\n";
