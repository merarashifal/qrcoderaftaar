<?php
$f = 'wp-content/plugins/qrcode-generator-erp/includes/class-qr-crud-fixed.php';
$c = file_get_contents($f);

// Find the line that checks 'qr_admin_nonce' inside handle_ajax_save_client
// We can just replace the specific line safely without regex matching large blocks
$c = str_replace(
    "check_ajax_referer('qr_admin_nonce', 'security');\n        if (!current_user_can('manage_options')) wp_send_json_error('Unauthorized');\n\n        global \$wpdb;\n        \$client_name = sanitize_text_field(\$_POST['client_name']);",
    "check_ajax_referer('qr_save_client', 'security');\n        if (!current_user_can('manage_options')) wp_send_json_error('Unauthorized');\n\n        global \$wpdb;\n        \$client_name = sanitize_text_field(\$_POST['client_name']);",
    $c
);

// We must also verify if email, etc are being saved.
// But wait! If the original code DID NOT HAVE handle_add_client, HOW did it save the full form?
// Let's dump the method again!
