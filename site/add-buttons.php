<?php
$file = 'c:/xampp/htdocs/QRCode/wp-content/plugins/qrcode-generator-erp/includes/class-qr-crud.php';
$content = file_get_contents($file);

$buttons = <<<'EOT'
        ob_start();
        
        $nonce = wp_create_nonce('qr_generate_nonce');
        $csv_url = admin_url('admin-ajax.php?action=qr_get_client_qr_details_export&format=csv&client_id=' . $client_id . '&plan_id=' . $plan_id . '&filter=' . esc_attr($filter) . '&security=' . $nonce);
        $pdf_url = admin_url('admin-ajax.php?action=qr_get_client_qr_details_export&format=pdf&client_id=' . $client_id . '&plan_id=' . $plan_id . '&filter=' . esc_attr($filter) . '&security=' . $nonce);
        ?>
        <div style="text-align: right; margin-bottom: 10px;">
            <a href="<?php echo $csv_url; ?>" class="button button-primary" target="_blank" style="margin-right: 5px;">Export to Excel/CSV</a>
            <a href="<?php echo $pdf_url; ?>" class="button button-primary" target="_blank">Export to PDF</a>
        </div>
        <table class="qr-erp-table" style="width:100%; text-align:left; font-size:13px;">
EOT;

$content = str_replace(
    "ob_start();\n        ?>\n        <table class=\"qr-erp-table\" style=\"width:100%; text-align:left; font-size:13px;\">",
    $buttons,
    $content
);

file_put_contents($file, $content);
echo "Added buttons to modal.";
