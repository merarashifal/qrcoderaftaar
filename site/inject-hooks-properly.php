<?php
$file = 'c:/xampp/htdocs/QRCode/wp-content/plugins/qrcode-generator-erp/qrcode-generator-erp.php';
$content = file_get_contents($file);

$hook1 = "add_action( 'wp_ajax_qr_get_client_plan_summary', [ \$crud, 'handle_get_client_plan_summary' ] );";
$hook2 = "add_action( 'wp_ajax_qr_get_client_qr_details', [ \$crud, 'handle_get_client_qr_details' ] );";

if (strpos($content, 'qr_get_client_plan_summary') === false) {
    // Inject right after wp_ajax_qr_save_customer
    $content = preg_replace(
        "/(add_action\(\s*'wp_ajax_qr_save_customer'.*?;)/",
        "$1\n        $hook1\n        $hook2",
        $content
    );
    file_put_contents($file, $content);
    echo "Hooks injected successfully.\n";
} else {
    echo "Hooks already exist.\n";
}
