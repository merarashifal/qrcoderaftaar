<?php
$file = 'wp-content/plugins/qrcode-generator-erp/admin/class-erp-dashboard.php';
$c = file_get_contents($file);

$c = str_replace('<a href="#" class="view-client-plan-summary" data-client-id="<?php echo $client->client_id; ?>" style="font-weight:bold;"><?php echo absint( $client->total_plans ); ?></a>', '<strong><?php echo absint( $client->total_plans ); ?></strong>', $c);

$c = str_replace('<a href="#" class="view-client-plan-summary" data-client-id="<?php echo $client->client_id; ?>" style="font-weight:bold;"><?php echo absint( $client->total_qrs ); ?></a>', '<strong><?php echo absint( $client->total_qrs ); ?></strong>', $c);

$c = str_replace('<a href="#" class="view-client-plan-summary" data-client-id="<?php echo $client->client_id; ?>" style="font-weight:bold;"><?php echo absint( $client->activated_qrs ); ?></a>', '<strong><?php echo absint( $client->activated_qrs ); ?></strong>', $c);

$c = str_replace('<a href="#" class="view-client-plan-summary" data-client-id="<?php echo $client->client_id; ?>" style="font-weight:bold;"><?php echo absint( $client->suspended_qrs ); ?></a>', '<strong><?php echo absint( $client->suspended_qrs ); ?></strong>', $c);

file_put_contents($file, $c);

$file2 = 'wp-content/plugins/qrcode-generator-erp/admin/views/plans.php';
$c2 = file_get_contents($file2);

$c2 = str_replace('<a href="?page=qr-erp-plans&action=report&id=<?php echo esc_attr($p->plan_id); ?>" title="View Report"><?php echo esc_html($p->total_clients); ?></a>', '<strong><?php echo esc_html($p->total_clients); ?></strong>', $c2);

// There is another one in plans.php with string concatenation
$c2 = str_replace('\'<td><a href="?page=qr-erp-plans&action=report&id=\' . esc_attr($p->plan_id) . \'" title="View Report">\' . esc_html($p->total_clients) . \'</a></td>\'', '\'<td><strong>\' . esc_html($p->total_clients) . \'</strong></td>\'', $c2);

file_put_contents($file2, $c2);

echo "Done string replace.\n";
