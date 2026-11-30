<?php
$file = 'wp-content/plugins/qrcode-generator-erp/admin/class-erp-dashboard.php';
$c = file_get_contents($file);

// Replace the anchor tags in the class-erp-dashboard.php file
$c = preg_replace('/<a href="#" class="view-client-plan-summary"[^>]*>(.*?)<\/a>/is', '<span style="font-weight:bold;">$1</span>', $c);
$c = preg_replace('/<a href="[^"]*page=qr-erp-plans&action=report[^"]*"[^>]*>(.*?)<\/a>/is', '<span style="font-weight:bold;">$1</span>', $c);

file_put_contents($file, $c);
echo "Fixed links in class-erp-dashboard.php\n";
