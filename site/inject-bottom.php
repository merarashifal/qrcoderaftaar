<?php
$file = 'wp-content/plugins/qrcode-generator-erp/qrcode-generator-erp.php';
$c = file_get_contents($file);

if (strpos($c, 'QR_Client_Portal') === false) {
    $c = str_replace(
        "new QRCode_Generator_ERP();", 
        "new QRCode_Generator_ERP();\nrequire_once plugin_dir_path( __FILE__ ) . 'includes/class-qr-client-portal.php';\nnew QR_Client_Portal();", 
        $c
    );
    file_put_contents($file, $c);
    echo "Injected QR_Client_Portal\n";
} else {
    echo "Already injected\n";
}
