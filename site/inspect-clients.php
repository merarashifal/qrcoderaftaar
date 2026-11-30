<?php
$f = 'wp-content/plugins/qrcode-generator-erp/admin/views/clients.php';
$lines = file($f);
for($i = 120; $i <= 150; $i++) {
    if(isset($lines[$i-1])) echo str_pad($i, 4)."| ".$lines[$i-1];
}
