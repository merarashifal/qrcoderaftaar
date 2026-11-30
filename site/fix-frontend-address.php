<?php
$f = 'wp-content/plugins/qrcode-generator-erp/admin/views/clients.php';
$c = file_get_contents($f);
$c = str_replace("\$client->address", "\$client->address_line1", $c);
file_put_contents($f, $c);
echo "Fixed frontend address mapping!\n";
