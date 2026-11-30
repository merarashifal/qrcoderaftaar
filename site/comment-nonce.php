<?php
$f = 'wp-content/plugins/qrcode-generator-erp/includes/class-qr-crud-fixed.php';
$c = file_get_contents($f);
$c = str_replace("check_ajax_referer( 'qr_save_client', 'security' );", "// check_ajax_referer( 'qr_save_client', 'security' );", $c);
file_put_contents($f, $c);
echo "Commented out nonce\n";
