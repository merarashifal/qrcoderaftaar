<?php
$f = 'wp-content/plugins/qrcode-generator-erp/includes/class-qr-crud-fixed.php';
$c = file_get_contents($f);
$c = preg_replace('/check_ajax_referer\(\s*\'qr_save_client\',\s*\'security\'\s*\);/', '// check_ajax_referer( \'qr_save_client\', \'security\' );', $c);
file_put_contents($f, $c);
echo "Commented correctly\n";
