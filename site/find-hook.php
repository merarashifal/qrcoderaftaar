<?php
$f = 'wp-content/plugins/qrcode-generator-erp/qrcode-generator-erp.php';
$lines = file($f);
foreach($lines as $i => $l) { 
    if(strpos($l, 'wp_ajax_qr_save_client') !== false) { 
        echo "Line ".($i+1).": $l\n"; 
    } 
}
