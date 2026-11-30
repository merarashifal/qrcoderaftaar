<?php
$file = 'c:/xampp/htdocs/QRCode/wp-content/plugins/qrcode-generator-erp/admin/views/clients.php';
$content = file_get_contents($file);

// Add bulk action buttons above the table
$bulk_buttons = <<<'EOT'
        <div style="margin-bottom: 15px;">
            <button class="button button-primary" id="bulk-export-csv" style="margin-right:10px;">Export Selected to Excel/CSV</button>
            <button class="button button-primary" id="bulk-export-pdf">Export Selected to PDF</button>
        </div>
        <table class="wp-list-table
EOT;
$content = str_replace('<table class="wp-list-table', $bulk_buttons, $content);

// Add header checkbox
$header_cb = <<<'EOT'
                    <tr>
                        <th style="width: 40px; text-align:center;"><input type="checkbox" id="select-all-clients"></th>
                        <th>Client Name</th>
EOT;
$content = preg_replace('/<tr>\s*<th>Client Name<\/th>/', $header_cb, $content);

// Add footer checkbox
$footer_cb = <<<'EOT'
                    <tr>
                        <th style="text-align:center;"><input type="checkbox" id="select-all-clients-footer"></th>
                        <th>Client Name</th>
EOT;
$content = preg_replace('/<tr>\s*<th>Client Name<\/th>/', $footer_cb, $content, 1); // Second match

// Add row checkbox
$row_cb = <<<'EOT'
                    <tr>
                        <td style="text-align:center;"><input type="checkbox" class="client-checkbox" value="<?php echo esc_attr($client->client_id); ?>"></td>
                        <td>
EOT;
$content = preg_replace('/<tr>\s*<td>\s*<a href="\?page=qr-erp-clients&action=view&id=<\?php/', $row_cb . '<a href="?page=qr-erp-clients&action=view&id=<?php', $content);

// Add JS for bulk export
$js = <<<'EOT'
    // Bulk Export Checkboxes
    $("#select-all-clients, #select-all-clients-footer").on("change", function() {
        $(".client-checkbox").prop("checked", $(this).prop("checked"));
        $("#select-all-clients").prop("checked", $(this).prop("checked"));
        $("#select-all-clients-footer").prop("checked", $(this).prop("checked"));
    });

    function doBulkExport(format) {
        var selected = [];
        $(".client-checkbox:checked").each(function() {
            selected.push($(this).val());
        });
        
        if (selected.length === 0) {
            alert("Please select at least one client.");
            return;
        }
        
        var url = ajaxurl + '?action=qr_bulk_export_clients&format=' + format + '&client_ids=' + selected.join(',') + '&security=<?php echo wp_create_nonce("qr_generate_nonce"); ?>';
        window.open(url, '_blank');
    }

    $("#bulk-export-csv").on("click", function(e) {
        e.preventDefault();
        doBulkExport('csv');
    });

    $("#bulk-export-pdf").on("click", function(e) {
        e.preventDefault();
        doBulkExport('pdf');
    });
EOT;

$content = str_replace('// Open Summary Modal', $js . "\n\n    // Open Summary Modal", $content);

file_put_contents($file, $content);
echo "Added bulk export UI to clients.php.";
