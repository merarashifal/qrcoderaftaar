<?php
$f = 'wp-content/plugins/qrcode-generator-erp/qrcode-generator-erp.php';
$c = file_get_contents($f);
$c = str_replace('new QR_ERP_Admin();', '// removed duplicate class instantiation', $c);
file_put_contents($f, $c);

$f = 'wp-content/plugins/qrcode-generator-erp/includes/class-qr-crud-fixed.php';
$c = file_get_contents($f);

// Add hashing to add client
$search = "\$wpdb->insert(\n            \$this->clients_table,\n            [\n                'client_name' => sanitize_text_field(\$_POST['client_name']),\n                'email'       => sanitize_email(\$_POST['email']),\n                'phone'       => sanitize_text_field(\$_POST['phone']),\n                'status'      => sanitize_text_field(\$_POST['status']),\n            ]\n        );";
$replace = "\$wpdb->insert(\n            \$this->clients_table,\n            [\n                'client_name' => sanitize_text_field(\$_POST['client_name']),\n                'email'       => sanitize_email(\$_POST['email']),\n                'password'    => wp_hash_password(sanitize_text_field(\$_POST['password'])),\n                'phone'       => sanitize_text_field(\$_POST['phone']),\n                'status'      => sanitize_text_field(\$_POST['status']),\n            ]\n        );";
$c = str_replace(str_replace("\r\n", "\n", $search), $replace, $c);

// Add hashing to update client
$search2 = "\$wpdb->update(\n            \$this->clients_table,\n            [\n                'client_name' => sanitize_text_field(\$_POST['client_name']),\n                'email'       => sanitize_email(\$_POST['email']),\n                'phone'       => sanitize_text_field(\$_POST['phone']),\n                'status'      => sanitize_text_field(\$_POST['status']),\n            ],\n            ['client_id' => \$client_id]\n        );";
$replace2 = "\$update_data = [\n            'client_name' => sanitize_text_field(\$_POST['client_name']),\n            'email'       => sanitize_email(\$_POST['email']),\n            'phone'       => sanitize_text_field(\$_POST['phone']),\n            'status'      => sanitize_text_field(\$_POST['status']),\n        ];\n        if (!empty(\$_POST['password'])) {\n            \$update_data['password'] = wp_hash_password(sanitize_text_field(\$_POST['password']));\n        }\n        \$wpdb->update(\$this->clients_table, \$update_data, ['client_id' => \$client_id]);";
$c = str_replace(str_replace("\r\n", "\n", $search2), $replace2, $c);

file_put_contents($f, $c);
echo "Fixed both\n";
