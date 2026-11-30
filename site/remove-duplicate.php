<?php
$f = 'wp-content/plugins/qrcode-generator-erp/includes/class-qr-crud-fixed.php';
$c = file_get_contents($f);
// Find the first occurrence of handle_ajax_save_client and remove it
$c = preg_replace('/public function handle_ajax_save_client\(\) \{(.+?)\}/s', '', $c, 1);
file_put_contents($f, $c);
echo "Removed duplicate method\n";
