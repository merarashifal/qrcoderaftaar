<?php
$file = 'c:/xampp/htdocs/QRCode/wp-content/plugins/qrcode-generator-erp/qrcode-generator-erp.php';
$content = file_get_contents($file);

$hook = "add_action( 'wp_ajax_qr_get_client_qr_details_export', [ \$crud, 'handle_get_client_qr_details_export' ] );";

if (strpos($content, 'qr_get_client_qr_details_export') === false) {
    // Inject right after wp_ajax_qr_get_client_qr_details
    $content = preg_replace(
        "/(add_action\(\s*'wp_ajax_qr_get_client_qr_details'.*?;)/",
        "$1\n        $hook",
        $content
    );
    file_put_contents($file, $content);
    echo "Hook injected successfully.\n";
} else {
    echo "Hook already exists.\n";
}
