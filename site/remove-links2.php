<?php
$files = [
    'wp-content/plugins/qrcode-generator-erp/admin/views/clients.php',
    'wp-content/plugins/qrcode-generator-erp/admin/views/plans.php',
    'wp-content/plugins/qrcode-generator-erp/admin/views/plan-reports.php',
    'wp-content/plugins/qrcode-generator-erp/admin/class-erp-dashboard.php'
];

foreach ($files as $file) {
    if (!file_exists($file)) continue;
    $c = file_get_contents($file);
    // Replace the anchor tags explicitly for total_plans, total_qrs_allocated etc
    $c = preg_replace('/<a href="#" class="view-client-plan-summary"[^>]*>(.*?)<\/a>/is', '$1', $c);
    $c = preg_replace('/<a href="#" class="view-client-summary"[^>]*>(.*?)<\/a>/is', '$1', $c);
    $c = preg_replace('/<a href="#" class="view-plan-summary"[^>]*>(.*?)<\/a>/is', '$1', $c);
    file_put_contents($file, $c);
}
echo "Done replacing.\n";
