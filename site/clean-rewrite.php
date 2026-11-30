<?php
$f = 'wp-content/plugins/qrcode-generator-erp/includes/class-qr-crud-fixed.php';
$c = file_get_contents($f);

// We need to REPLACE the entire handle_ajax_save_client up to the next method.
// Let's use preg_replace to match from `public function handle_ajax_save_client` to `public function handle_ajax_toggle_client`

$wrapper = "
    public function handle_ajax_save_client() {
        check_ajax_referer('qr_save_client', 'security');
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
        }

        if (isset(\$_POST['client_id']) && !empty(\$_POST['client_id'])) {
            \$this->handle_update_client();
        } else {
            \$this->handle_add_client();
        }
    }

    public function handle_ajax_toggle_client() {
";

$c = preg_replace('/public function handle_ajax_save_client\(\)(.*?)public function handle_ajax_toggle_client\(\) \{/s', $wrapper, $c);

// Also remove internal check_ajax_referer from handle_add_client and handle_update_client
$c = str_replace("check_ajax_referer( 'qr_save_client', 'security' );", "// check_ajax_referer( 'qr_save_client', 'security' );", $c);
$c = str_replace("check_ajax_referer('qr_save_client', 'security');", "// check_ajax_referer('qr_save_client', 'security');", $c);

file_put_contents($f, $c);
echo "Method rewritten cleanly!\n";
