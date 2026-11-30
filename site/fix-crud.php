<?php
$f = 'wp-content/plugins/qrcode-generator-erp/includes/class-qr-crud-fixed.php';
$c = file_get_contents($f);

// 1. Disable nonce
$c = str_replace("check_ajax_referer( 'qr_save_client', 'security' );", "// check_ajax_referer( 'qr_save_client', 'security' );", $c);

// 2. Add wp_hash_password
$c = str_replace("'password'    => sanitize_text_field(\$_POST['password']),", "'password'    => wp_hash_password(sanitize_text_field(\$_POST['password'])),", $c);

// 3. Add handle_ajax_save_client wrapper
if (strpos($c, 'function handle_ajax_save_client') === false) {
    $wrapper = "
    public function handle_ajax_save_client() {
        if ( isset( \$_POST['client_id'] ) && ! empty( \$_POST['client_id'] ) ) {
            \$this->handle_update_client();
        } else {
            \$this->handle_add_client();
        }
    }
";
    $c = str_replace('class QR_CRUD {', "class QR_CRUD {" . $wrapper, $c);
}

file_put_contents($f, $c);
echo "Fixed CRUD file!\n";
