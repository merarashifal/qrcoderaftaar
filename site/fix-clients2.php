<?php
$file = 'wp-content/plugins/qrcode-generator-erp/admin/views/clients.php';
$c = file_get_contents($file);

$c = str_replace('<td><strong><?php echo absint( $client->total_plans ); ?></td>', '<td><strong><?php echo absint( $client->total_plans ); ?></strong></td>', $c);
$c = str_replace('<td><strong><?php echo absint( $client->total_qrs ); ?></td>', '<td><strong><?php echo absint( $client->total_qrs ); ?></strong></td>', $c);
$c = str_replace('<td><strong><?php echo absint( $client->activated_qrs ); ?></td>', '<td><strong><?php echo absint( $client->activated_qrs ); ?></strong></td>', $c);
$c = str_replace('<td><strong><?php echo absint( $client->suspended_qrs ); ?></td>', '<td><strong><?php echo absint( $client->suspended_qrs ); ?></strong></td>', $c);

file_put_contents($file, $c);
echo "Added missing closing tags\n";
