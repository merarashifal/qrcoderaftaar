<?php
$zip = new ZipArchive;
$res = $zip->open('D:/Raftaar/QR CODE Project/backup/qrcode-generator-erp_2026-10-05.zip');
if ($res === TRUE) {
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $name = $zip->getNameIndex($i);
        if (strpos($name, 'class-erp-dashboard.php') !== false || strpos($name, 'plans.php') !== false) {
            echo "Found: $name\n";
            file_put_contents('wp-content/plugins/qrcode-generator-erp/' . $name, $zip->getFromIndex($i));
        }
    }
    $zip->close();
}
