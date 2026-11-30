<?php
$f = 'wp-content/plugins/qrcode-generator-erp/includes/class-qr-crud-fixed.php';
$c = file_get_contents($f);
if (strpos($c, 'public function handle_ajax_save_client()') === false) {
    $wrapper = "
    public function handle_ajax_save_client() {
        if ( isset( \$_POST['client_id'] ) && ! empty( \$_POST['client_id'] ) ) {
            \$this->handle_update_client();
        } else {
            \$this->handle_add_client();
        }
    }
    ";
    // insert after class QR_CRUD {
    $c = preg_replace('/class QR_CRUD \{/', "class QR_CRUD {" . $wrapper, $c);
    file_put_contents($f, $c);
    echo "Added handle_ajax_save_client\n";
} else {
    echo "Already exists\n";
}
