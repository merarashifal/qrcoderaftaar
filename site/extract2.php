<?php
$zip = new ZipArchive;
$res = $zip->open('wp-content/qrcode-generator-erp.zip');
if ($res === TRUE) {
    $zip->extractTo('wp-content/plugins/temp');
    $zip->close();
    echo "Extracted\n";
    copy('wp-content/plugins/temp/qrcode-generator-erp/includes/class-qr-crud-fixed.php', 'wp-content/plugins/qrcode-generator-erp/includes/class-qr-crud-fixed.php');
} else {
    echo "Failed: $res\n";
}
