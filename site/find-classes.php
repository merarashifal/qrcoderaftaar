<?php
$f = 'wp-content/plugins/qrcode-generator-erp/qrcode-generator-erp.php';
$lines = file($f);
foreach ($lines as $i => $line) {
    if (strpos($line, 'class QRCode_Generator_ERP') !== false) {
        echo "\nFound at line " . ($i+1) . ":\n";
        for ($j = max(0, $i-3); $j <= min(count($lines)-1, $i+5); $j++) {
            echo str_pad($j+1, 4) . "| " . $lines[$j];
        }
    }
}
