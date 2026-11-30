<?php
$file = 'wp-content/plugins/qrcode-generator-erp/qrcode-generator-erp.php';
$c = file_get_contents($file);

$search1 = "require_once QR_ERP_PLUGIN_DIR . 'includes/class-qr-portal.php';";
$replace1 = "require_once QR_ERP_PLUGIN_DIR . 'includes/class-qr-portal.php';\n    require_once QR_ERP_PLUGIN_DIR . 'includes/class-qr-client-portal.php';";

$search2 = '$portal = new QR_Portal();';
$replace2 = '$portal = new QR_Portal();'."\n    ".'$client_portal = new QR_Client_Portal();';

$c = str_replace($search1, $replace1, $c);
$c = str_replace($search2, $replace2, $c);

file_put_contents($file, $c);
echo "Included class-qr-client-portal.php\n";
