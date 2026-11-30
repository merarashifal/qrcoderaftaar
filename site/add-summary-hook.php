<?php
$file = 'c:/xampp/htdocs/QRCode/wp-content/plugins/qrcode-generator-erp/qrcode-generator-erp.php';
$content = file_get_contents($file);

$hook = "add_action( 'wp_ajax_qr_get_client_plan_summary_export', [ \$crud, 'handle_get_client_plan_summary_export' ] );";

if (strpos($content, 'qr_get_client_plan_summary_export') === false) {
    // Inject right after wp_ajax_qr_get_client_plan_summary
    $content = preg_replace(
        "/(add_action\(\s*'wp_ajax_qr_get_client_plan_summary'.*?;)/",
        "$1\n        $hook",
        $content
    );
    file_put_contents($file, $content);
    echo "Summary hook injected successfully.\n";
} else {
    echo "Summary hook already exists.\n";
}
