<?php
$file = 'wp-content/plugins/qrcode-generator-erp/admin/class-erp-dashboard.php';
$c = file_get_contents($file);

// We will replace the entire <td> block for each of the 4 columns
$c = preg_replace('/<td>.*?<\?php echo absint\( \$client->total_plans \); \?>.*?<\/td>/s', '<td><strong><?php echo absint( $client->total_plans ); ?></strong></td>', $c);
$c = preg_replace('/<td>.*?<\?php echo absint\( \$client->total_qrs \); \?>.*?<\/td>/s', '<td><strong><?php echo absint( $client->total_qrs ); ?></strong></td>', $c);
$c = preg_replace('/<td>.*?<\?php echo absint\( \$client->activated_qrs \); \?>.*?<\/td>/s', '<td><strong><?php echo absint( $client->activated_qrs ); ?></strong></td>', $c);
$c = preg_replace('/<td>.*?<\?php echo absint\( \$client->suspended_qrs \); \?>.*?<\/td>/s', '<td><strong><?php echo absint( $client->suspended_qrs ); ?></strong></td>', $c);

// Also fix the drilldown modal title line which is likely corrupted
$c = preg_replace('/\$("\#drilldown-modal-title")\.html\(\'<span.*?Back to Summary<\/span>\s*(.*?)\'\);/s', '$("#drilldown-modal-title").html(\'$1\');', $c);
// Just in case it's still anchor tag
$c = preg_replace('/\$("\#drilldown-modal-title")\.html\(\'<a.*?Back to Summary<\/a>\s*(.*?)\'\);/s', '$("#drilldown-modal-title").html(\'$1\');', $c);

file_put_contents($file, $c);
echo "Nuclear fixed!\n";
