<?php
$file = 'c:/xampp/htdocs/QRCode/wp-content/plugins/qrcode-generator-erp/includes/class-qr-crud.php';
$content = file_get_contents($file);

// 1. Fix CSV Header
$content = preg_replace(
    "/fputcsv\(\\$output, array\('QR URL', 'Status', 'Plan Name'/",
    "fputcsv(\$output, array('Client Name', 'QR URL', 'Status', 'Plan Name'",
    $content
);

// 2. Fix CSV Row
$content = preg_replace(
    "/fputcsv\(\\$output, array\(\s*\\$qr_url,\s*\\$q->status,/",
    "fputcsv(\$output, array(\n                    \$client_name,\n                    \$qr_url,\n                    \$q->status,",
    $content
);

// 3. Fix PDF Header
$content = preg_replace(
    "/<th>QR URL<\/th>\s*<th>Status<\/th>\s*<th>Plan Name<\/th>/",
    "<th>Client Name</th>\n                <th>QR URL</th>\n                <th>Status</th>\n                <th>Plan Name</th>",
    $content
);

// 4. Fix PDF Row
$content = preg_replace(
    "/\\$html \.= '<tr>';\s*\\$html \.= '<td>' \. esc_html\(\\$qr_url\) \. '<\/td>';/",
    "\$html .= '<tr>';\n                \$html .= '<td>' . esc_html(\$client_name) . '</td>';\n                \$html .= '<td>' . esc_html(\$qr_url) . '</td>';",
    $content
);

file_put_contents($file, $content);
echo "Successfully applied Regex Replace for Client Name!";
