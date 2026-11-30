<?php
$f = 'wp-content/plugins/qrcode-generator-erp/qrcode-generator-erp.php';
$lines = file($f);
for($i = 40; $i <= 65; $i++) {
    echo str_pad($i, 4)."| ".$lines[$i-1];
}
