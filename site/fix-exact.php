<?php
$file = 'wp-content/plugins/qrcode-generator-erp/admin/class-erp-dashboard.php';
$c = file_get_contents($file);

$c = str_replace('<span style="font-weight:bold;">" style="font-weight:bold;"><?php echo absint( $client->total_plans ); ?></span>', '<strong><?php echo absint( $client->total_plans ); ?></strong>', $c);
$c = str_replace('<span style="font-weight:bold;">" style="font-weight:bold;"><?php echo absint( $client->total_qrs ); ?></span>', '<strong><?php echo absint( $client->total_qrs ); ?></strong>', $c);
$c = str_replace('<span style="font-weight:bold;">" style="font-weight:bold;"><?php echo absint( $client->activated_qrs ); ?></span>', '<strong><?php echo absint( $client->activated_qrs ); ?></strong>', $c);
$c = str_replace('<span style="font-weight:bold;">" style="font-weight:bold;"><?php echo absint( $client->suspended_qrs ); ?></span>', '<strong><?php echo absint( $client->suspended_qrs ); ?></strong>', $c);

// And the one from remove-links2.php might still be there:
$c = str_replace('client_id; ?>" style="font-weight:bold;">', '<strong>', $c); // This might catch the remaining ones if any.

file_put_contents($file, $c);
echo "Fixed!\n";
