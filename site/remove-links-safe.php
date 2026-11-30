<?php
$files = [
    'wp-content/plugins/qrcode-generator-erp/admin/views/plans.php',
    'wp-content/plugins/qrcode-generator-erp/admin/class-erp-dashboard.php'
];

foreach ($files as $file) {
    if (!file_exists($file)) continue;
    $c = file_get_contents($file);

    // In class-erp-dashboard.php, replace <a href="#" class="view-client-plan-summary" ...>...</a> with just the numbers
    // Note: The anchor tags might span multiple lines, but we can do a precise match or use preg_replace_callback
    
    $c = preg_replace_callback('/<a\s+href="[^"]*"\s+class="view-client-plan-summary"[^>]*>(.*?)<\/a>/is', function($matches) {
        return '<span style="font-weight:bold;">' . $matches[1] . '</span>';
    }, $c);
    
    // For the reports link in plans.php: <a href="?page=qr-erp-plans&action=report...
    $c = preg_replace_callback('/<a\s+href="[^"]*page=qr-erp-plans&action=report[^"]*"[^>]*>(.*?)<\/a>/is', function($matches) {
        return '<span style="font-weight:bold; color:#46b450;">' . $matches[1] . '</span>';
    }, $c);
    
    file_put_contents($file, $c);
}
echo "Done replacing tags.\n";
