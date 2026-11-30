<?php
$file = 'c:/xampp/htdocs/QRCode/wp-content/plugins/qrcode-generator-erp/qrcode-generator-erp.php';
$content = file_get_contents($file);

$hook = "add_action( 'wp_ajax_qr_bulk_export_clients', [ \$crud, 'handle_bulk_export_clients' ] );";

if (strpos($content, 'qr_bulk_export_clients') === false) {
    // Inject right after wp_ajax_qr_get_client_qr_details_export
    $content = preg_replace(
        "/(add_action\(\s*'wp_ajax_qr_get_client_qr_details_export'.*?;)/",
        "$1\n        $hook",
        $content
    );
    file_put_contents($file, $content);
    echo "Bulk hook injected successfully.\n";
} else {
    echo "Bulk hook already exists.\n";
}
