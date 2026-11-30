<?php
$f = 'wp-content/plugins/qrcode-generator-erp/includes/class-qr-crud-fixed.php';
$c = file_get_contents($f);
$wrapper = "
    public function handle_ajax_save_client() {
        if ( isset( \$_POST['client_id'] ) && ! empty( \$_POST['client_id'] ) ) {
            \$this->handle_update_client();
        } else {
            \$this->handle_add_client();
        }
    }
";
$c = preg_replace('/class QR_CRUD \{/', "class QR_CRUD {" . $wrapper, $c);
file_put_contents($f, $c);
echo "Added wrapper\n";
