<?php
$f = 'wp-content/plugins/qrcode-generator-erp/includes/class-qr-crud-fixed.php';
$c = file_get_contents($f);

// We want to replace handle_ajax_save_client EXACTLY up to its closing brace.
// We can use a regex that matches until the next `public function` or end of string.
$new_method = "    public function handle_ajax_save_client() {
        check_ajax_referer('qr_save_client', 'security');
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
        }

        global \$wpdb;
        \$client_name = sanitize_text_field(\$_POST['client_name'] ?? '');
        \$email = sanitize_email(\$_POST['email'] ?? '');
        \$phone = sanitize_text_field(\$_POST['phone'] ?? '');
        \$address = sanitize_textarea_field(\$_POST['address'] ?? '');
        \$gst = sanitize_text_field(\$_POST['gst_number'] ?? '');
        \$vat = sanitize_text_field(\$_POST['vat_number'] ?? '');
        \$tax = sanitize_text_field(\$_POST['tax_id'] ?? '');
        \$status = sanitize_text_field(\$_POST['status'] ?? 'active');

        \$data = [
            'client_name' => \$client_name,
            'contact_person_email' => \$email,
            'contact_person_phone' => \$phone,
            'address' => \$address,
            'gst_number' => \$gst,
            'vat_number' => \$vat,
            'tax_id' => \$tax,
            'status' => \$status,
        ];

        if (!empty(\$_POST['password'])) {
            \$data['password'] = wp_hash_password(\$_POST['password']);
        }

        if (isset(\$_POST['client_id']) && !empty(\$_POST['client_id'])) {
            \$client_id = intval(\$_POST['client_id']);
            \$wpdb->update('wp_clients', \$data, ['client_id' => \$client_id]);
            wp_send_json_success(['message' => 'Client updated successfully']);
        } else {
            \$wpdb->insert('wp_clients', \$data);
            wp_send_json_success(['message' => 'Client added successfully']);
        }
    }
";

$c = preg_replace(
    '/public function handle_ajax_save_client\(\) \{.*?(?=public function handle_ajax_toggle_client)/s',
    $new_method . "\n    ",
    $c
);

file_put_contents($f, $c);
echo "Rewritten correctly!\n";
