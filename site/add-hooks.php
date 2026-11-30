<?php
$file = 'c:/xampp/htdocs/QRCode/wp-content/plugins/qrcode-generator-erp/qrcode-generator-erp.php';
$content = file_get_contents($file);
$addition = <<<EOT
        add_action( 'wp_ajax_qr_get_client_plan_summary', [ \$crud, 'handle_get_client_plan_summary' ] );
        add_action( 'wp_ajax_qr_get_client_qr_details', [ \$crud, 'handle_get_client_qr_details' ] );
EOT;
$content = str_replace("add_action( 'wp_ajax_qr_assign_qr_customer', [ \$crud, 'handle_ajax_assign_qr_customer' ] );", "add_action( 'wp_ajax_qr_assign_qr_customer', [ \$crud, 'handle_ajax_assign_qr_customer' ] );\n" . $addition, $content);
file_put_contents($file, $content);
echo "Hooks added.";
