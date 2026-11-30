<?php
$f = 'wp-content/plugins/qrcode-generator-erp/includes/class-qr-crud-fixed.php';
$lines = file($f);
foreach($lines as $i => $l) {
    if(strpos($l, 'function handle_ajax_save_client()') !== false) {
        for ($j = $i; $j < $i+40; $j++) echo $lines[$j];
        break;
    }
}
