<?php
$f = 'wp-content/plugins/qrcode-generator-erp/qrcode-generator-erp.php';
$c = file_get_contents($f);
// Remove all the duplicate $crud hooks
$c = preg_replace('/add_action\(\s*\'wp_ajax_qr_[^\']+\',\s*\[\s*\$crud,\s*\'[^\']+\'\s*\]\s*\);\s*/', '', $c);
file_put_contents($f, $c);
echo "Cleaned duplicate hooks\n";
