<?php
$f = 'wp-content/plugins/qrcode-generator-erp/qrcode-generator-erp.php';
$c = file_get_contents($f);

$hooks = "
        add_action( 'wp_ajax_qr_save_client', [ \$crud, 'handle_ajax_save_client' ] );
        add_action( 'wp_ajax_qr_toggle_client', [ \$crud, 'handle_ajax_toggle_client' ] );
        add_action( 'wp_ajax_qr_save_plan', [ \$crud, 'handle_ajax_save_plan' ] );
        add_action( 'wp_ajax_qr_toggle_plan', [ \$crud, 'handle_ajax_toggle_plan' ] );
        add_action( 'wp_ajax_qr_save_client_plan', [ \$crud, 'handle_ajax_save_client_plan' ] );
        add_action( 'wp_ajax_qr_save_customer', [ \$crud, 'handle_ajax_save_customer' ] );
        add_action( 'wp_ajax_qr_get_client_plan_summary', [ \$crud, 'handle_get_client_plan_summary' ] );
        add_action( 'wp_ajax_qr_get_client_plan_summary_export', [ \$crud, 'handle_get_client_plan_summary_export' ] );
        add_action( 'wp_ajax_qr_get_client_qr_details', [ \$crud, 'handle_get_client_qr_details' ] );
        add_action( 'wp_ajax_qr_get_client_qr_details_export', [ \$crud, 'handle_get_client_qr_details_export' ] );
        add_action( 'wp_ajax_qr_bulk_export_clients', [ \$crud, 'handle_bulk_export_clients' ] );
        add_action( 'wp_ajax_qr_toggle_customer', [ \$crud, 'handle_ajax_toggle_customer' ] );
        add_action( 'wp_ajax_qr_get_client_qrs', [ \$crud, 'handle_ajax_get_client_qrs' ] );
";

if (strpos($c, 'wp_ajax_qr_save_client') === false) {
    $c = str_replace('$crud = new QR_CRUD();', "\$crud = new QR_CRUD();\n" . $hooks, $c);
    file_put_contents($f, $c);
    echo "Added missing hooks\n";
} else {
    echo "Hooks already exist\n";
}
