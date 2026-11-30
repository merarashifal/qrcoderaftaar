<?php
$file2 = 'wp-content/plugins/qrcode-generator-erp/admin/views/plans.php';
$c2 = file_get_contents($file2);

$find = '\'<td><a href="?page=qr-erp-plans&action=report&id=\' . esc_attr($p->plan_id) . \'" title="View Report">\' . esc_html($p->total_clients) . \'</a></td>\'';
$replace = '\'<td><strong>\' . esc_html($p->total_clients) . \'</strong></td>\'';

$c2 = str_replace($find, $replace, $c2);

file_put_contents($file2, $c2);
echo "Fixed plans.php\n";
