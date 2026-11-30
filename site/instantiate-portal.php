<?php
$f = 'wp-content/plugins/qrcode-generator-erp/qrcode-generator-erp.php';
$c = file_get_contents($f);
$c = str_replace(
    "\$crud = new QR_CRUD();",
    "\$crud = new QR_CRUD();\n        \$portal = new QR_Client_Portal();",
    $c
);
file_put_contents($f, $c);
echo "Added new QR_Client_Portal(); instantiation.\n";
