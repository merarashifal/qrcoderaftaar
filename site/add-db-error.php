<?php
$f = 'wp-content/plugins/qrcode-generator-erp/includes/class-qr-crud-fixed.php';
$c = file_get_contents($f);

// Update handle_ajax_save_client to return errors
$old = "
        if (isset(\$_POST['client_id']) && !empty(\$_POST['client_id'])) {
            \$client_id = intval(\$_POST['client_id']);
            \$wpdb->update('wp_clients', \$data, ['client_id' => \$client_id]);
            wp_send_json_success(['message' => 'Client updated successfully']);
        } else {
            \$wpdb->insert('wp_clients', \$data);
            wp_send_json_success(['message' => 'Client added successfully']);
        }
";

$new = "
        if (isset(\$_POST['client_id']) && !empty(\$_POST['client_id'])) {
            \$client_id = intval(\$_POST['client_id']);
            \$result = \$wpdb->update('wp_clients', \$data, ['client_id' => \$client_id]);
            if (\$result === false) {
                wp_send_json_error('DB Error: ' . \$wpdb->last_error);
            }
            wp_send_json_success(['message' => 'Client updated successfully']);
        } else {
            \$result = \$wpdb->insert('wp_clients', \$data);
            if (\$result === false) {
                wp_send_json_error('DB Error: ' . \$wpdb->last_error);
            }
            wp_send_json_success(['message' => 'Client added successfully']);
        }
";

// Use precise replace
$c = str_replace($old, $new, $c);

// Also remove trailing whitespace differences
if (strpos($c, $new) === false) {
    // Try regex
    $c = preg_replace('/if \(isset\(\$_POST\[\'client_id\'\]\).*?wp_send_json_success\(\[\'message\' => \'Client added successfully\'\]\);\s*\}/s', $new, $c);
}

file_put_contents($f, $c);
echo "Added DB error reporting!\n";
