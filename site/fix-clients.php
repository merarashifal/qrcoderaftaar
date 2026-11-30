<?php
$file = 'wp-content/plugins/qrcode-generator-erp/admin/views/clients.php';
$c = file_get_contents($file);

$c = str_replace('client_id; ?>" style="font-weight:bold;">', '<strong>', $c);
$c = str_replace('</a></td>', '</strong></td>', $c);

file_put_contents($file, $c);
echo "Fixed clients.php\n";
