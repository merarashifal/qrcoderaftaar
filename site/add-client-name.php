<?php
$file = 'c:/xampp/htdocs/QRCode/wp-content/plugins/qrcode-generator-erp/includes/class-qr-crud.php';
$content = file_get_contents($file);

// 1. Fix CSV Header
$content = str_replace(
    "fputcsv(\$output, array('QR URL', 'Status', 'Plan Name', 'Customer ID', 'Customer Name', 'Activated Date', 'Expected Suspension', 'Days Left', 'Actual Suspension'));",
    "fputcsv(\$output, array('Client Name', 'QR URL', 'Status', 'Plan Name', 'Customer ID', 'Customer Name', 'Activated Date', 'Expected Suspension', 'Days Left', 'Actual Suspension'));",
    $content
);

// 2. Fix CSV Row
$content = str_replace(
    "fputcsv(\$output, array(\n                    \$qr_url,\n                    \$q->status,",
    "fputcsv(\$output, array(\n                    \$client_name,\n                    \$qr_url,\n                    \$q->status,",
    $content
);

// 3. Fix PDF Header
$content = str_replace(
    "<th>QR URL</th>\n                <th>Status</th>\n                <th>Plan Name</th>",
    "<th>Client Name</th>\n                <th>QR URL</th>\n                <th>Status</th>\n                <th>Plan Name</th>",
    $content
);

// 4. Fix PDF Row
$content = str_replace(
    "\$html .= '<tr>';\n                \$html .= '<td>' . esc_html(\$qr_url) . '</td>';",
    "\$html .= '<tr>';\n                \$html .= '<td>' . esc_html(\$client_name) . '</td>';\n                \$html .= '<td>' . esc_html(\$qr_url) . '</td>';",
    $content
);

file_put_contents($file, $content);
echo "Added Client Name to Detailed QR Export.";
