<?php
$f = 'wp-content/plugins/qrcode-generator-erp/qrcode-generator-erp.php';
$c = file_get_contents($f);
if (strpos($c, 'wp_ajax_nopriv_qr_save_client') === false) {
    $c = str_replace("add_action( 'wp_ajax_qr_save_client', [ \$crud, 'handle_ajax_save_client' ] );", "add_action( 'wp_ajax_qr_save_client', [ \$crud, 'handle_ajax_save_client' ] );\n        add_action( 'wp_ajax_nopriv_qr_save_client', [ \$crud, 'handle_ajax_save_client' ] );", $c);
    file_put_contents($f, $c);
    echo "Added nopriv hook\n";
} else {
    echo "nopriv already exists\n";
}
