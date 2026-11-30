<?php
$plugin_file = 'wp-content/plugins/qrcode-generator-erp/qrcode-generator-erp.php';
$content = file_get_contents($plugin_file);

if (strpos($content, 'class-qr-client-portal.php') === false) {
    file_put_contents($plugin_file, "\nrequire_once plugin_dir_path(__FILE__) . 'includes/class-qr-client-portal.php';\nnew QR_Client_Portal();\n", FILE_APPEND);
    echo "Appended!\n";
} else {
    echo "Already there!\n";
}
