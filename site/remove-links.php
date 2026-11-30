<?php
function remove_links($file) {
    if (!file_exists($file)) {
        echo "File not found: $file\n";
        return;
    }
    $c = file_get_contents($file);
    $c = preg_replace('/<a href="[^"]*" class="view-client-summary"[^>]*>(.*?)<\/a>/', '$1', $c);
    $c = preg_replace('/<a href="[^"]*" class="view-plan-summary"[^>]*>(.*?)<\/a>/', '$1', $c);
    file_put_contents($file, $c);
    echo "Removed links from $file\n";
}

remove_links('wp-content/plugins/qrcode-generator-erp/admin/views/clients.php');
remove_links('wp-content/plugins/qrcode-generator-erp/admin/views/plans.php');
remove_links('wp-content/plugins/qrcode-generator-erp/admin/views/plan-reports.php');
