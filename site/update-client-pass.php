<?php
$file = 'wp-content/plugins/qrcode-generator-erp/includes/class-qr-crud-fixed.php';
$c = file_get_contents($file);

$add_search = <<<'EOD'
    public function handle_add_client() {
        check_ajax_referer('qr_erp_admin_nonce', 'security');
        if (!current_user_can('manage_options')) wp_send_json_error('Unauthorized');

        global $wpdb;
        $name = sanitize_text_field($_POST['name']);
        $email = sanitize_email($_POST['email']);
        $phone = sanitize_text_field($_POST['phone']);

        $wpdb->insert('wp_clients', [
            'client_name' => $name,
            'email' => $email,
            'phone' => $phone,
            'status' => 'active'
        ]);

        wp_send_json_success();
    }
EOD;

$add_replace = <<<'EOD'
    public function handle_add_client() {
        check_ajax_referer('qr_erp_admin_nonce', 'security');
        if (!current_user_can('manage_options')) wp_send_json_error('Unauthorized');

        global $wpdb;
        $name = sanitize_text_field($_POST['name']);
        $email = sanitize_email($_POST['email']);
        $phone = sanitize_text_field($_POST['phone']);
        $password = isset($_POST['client_password']) ? sanitize_text_field($_POST['client_password']) : '';
        
        $hashed_password = !empty($password) ? wp_hash_password($password) : '';

        $wpdb->insert('wp_clients', [
            'client_name' => $name,
            'email' => $email,
            'phone' => $phone,
            'status' => 'active',
            'password' => $hashed_password
        ]);

        wp_send_json_success();
    }
EOD;

$update_search = <<<'EOD'
    public function handle_update_client() {
        check_ajax_referer('qr_erp_admin_nonce', 'security');
        if (!current_user_can('manage_options')) wp_send_json_error('Unauthorized');

        global $wpdb;
        $id = intval($_POST['id']);
        $name = sanitize_text_field($_POST['name']);
        $email = sanitize_email($_POST['email']);
        $phone = sanitize_text_field($_POST['phone']);
        $status = sanitize_text_field($_POST['status']);

        $wpdb->update('wp_clients', [
            'client_name' => $name, 
            'email' => $email, 
            'phone' => $phone,
            'status' => $status
        ], ['client_id' => $id]);
        wp_send_json_success();
    }
EOD;

$update_replace = <<<'EOD'
    public function handle_update_client() {
        check_ajax_referer('qr_erp_admin_nonce', 'security');
        if (!current_user_can('manage_options')) wp_send_json_error('Unauthorized');

        global $wpdb;
        $id = intval($_POST['id']);
        $name = sanitize_text_field($_POST['name']);
        $email = sanitize_email($_POST['email']);
        $phone = sanitize_text_field($_POST['phone']);
        $status = sanitize_text_field($_POST['status']);
        $password = isset($_POST['client_password']) ? sanitize_text_field($_POST['client_password']) : '';

        $data = [
            'client_name' => $name, 
            'email' => $email, 
            'phone' => $phone,
            'status' => $status
        ];

        if (!empty($password)) {
            $data['password'] = wp_hash_password($password);
        }

        $wpdb->update('wp_clients', $data, ['client_id' => $id]);
        wp_send_json_success();
    }
EOD;

$c = str_replace(str_replace("\r\n", "\n", $add_search), $add_replace, $c);
$c = str_replace(str_replace("\r\n", "\n", $update_search), $update_replace, $c);

file_put_contents($file, $c);
echo "Updated class-qr-crud-fixed.php\n";
