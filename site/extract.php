<?php
$zip = new ZipArchive;
$res = $zip->open(__DIR__ . '/wp-content/plugins/qrcode-generator-erp.zip');
if ($res === TRUE) {
    $zip->extractTo(__DIR__ . '/wp-content/plugins/temp');
    $zip->close();
    echo "Extracted\n";
    copy(__DIR__ . '/wp-content/plugins/temp/qrcode-generator-erp/includes/class-qr-crud-fixed.php', __DIR__ . '/wp-content/plugins/qrcode-generator-erp/includes/class-qr-crud-fixed.php');
} else {
    echo "Failed: $res\n";
}
