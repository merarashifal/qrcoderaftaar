<?php
$f = 'wp-content/plugins/qrcode-generator-erp/includes/class-qr-crud-fixed.php';
$lines = file($f);
foreach($lines as $i => $l) {
    if(strpos($l, 'function handle_ajax_save_client') !== false) {
        echo "Line ".($i+1).": $l";
        for ($j = $i+1; $j < $i+10; $j++) echo $lines[$j];
        echo "----\n";
    }
}
