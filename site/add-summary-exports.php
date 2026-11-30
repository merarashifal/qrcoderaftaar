<?php
$file = 'c:/xampp/htdocs/QRCode/wp-content/plugins/qrcode-generator-erp/includes/class-qr-crud.php';
$content = file_get_contents($file);

$functions = <<<'EOT'
    public function handle_get_client_plan_summary_export() {
        if (!isset($_GET['security']) || !wp_verify_nonce($_GET['security'], 'qr_generate_nonce')) {
            wp_die('Security check failed.');
        }
        if (!current_user_can('manage_options')) wp_die('Unauthorized');

        global $wpdb;
        $client_id = intval($_GET['client_id']);
        $format = sanitize_text_field($_GET['format']); // 'csv' or 'pdf'

        $plans = $wpdb->get_results($wpdb->prepare("
            SELECT cp.client_plan_id, cp.start_date, p.plan_id, p.plan_name,
                   (SELECT COUNT(*) FROM wp_qr_codes WHERE plan_id = p.plan_id AND client_id = %d) as total_allocated,
                   (SELECT COUNT(*) FROM wp_qr_codes WHERE plan_id = p.plan_id AND client_id = %d AND status = 'activated') as total_activated,
                   (SELECT COUNT(*) FROM wp_qr_codes WHERE plan_id = p.plan_id AND client_id = %d AND status = 'deactivated') as total_suspended
            FROM wp_client_plans cp
            INNER JOIN wp_plans p ON cp.plan_id = p.plan_id
            WHERE cp.client_id = %d AND cp.status = 'active'
        ", $client_id, $client_id, $client_id, $client_id));
        
        $client_name = $wpdb->get_var($wpdb->prepare("SELECT client_name FROM wp_clients WHERE client_id = %d", $client_id));

        if ($format === 'csv') {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename=plan_summary_' . date('Y-m-d') . '.csv');
            $output = fopen('php://output', 'w');
            fputcsv($output, array('Client Name', 'Plan Name', 'Date of Activation', 'Allocated QRs', 'Active QRs', 'Suspended QRs'));
            
            foreach ($plans as $p) {
                fputcsv($output, array(
                    $client_name,
                    $p->plan_name,
                    $p->start_date ? date('Y-m-d', strtotime($p->start_date)) : '-',
                    intval($p->total_allocated),
                    intval($p->total_activated),
                    intval($p->total_suspended)
                ));
            }
            fclose($output);
            exit;
        } elseif ($format === 'pdf') {
            require_once plugin_dir_path( dirname(__FILE__) ) . 'vendor/autoload.php';
            $options = new \Dompdf\Options();
            $options->set('isRemoteEnabled', true);
            $dompdf = new \Dompdf\Dompdf($options);

            $html = '<!DOCTYPE html><html><head><style>
                body { font-family: sans-serif; font-size: 12px; }
                table { width: 100%; border-collapse: collapse; margin-top: 20px; }
                th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                th { background-color: #f2f2f2; }
                h2 { text-align: center; }
            </style></head><body>';
            $html .= '<h2>Plan Summary: ' . esc_html($client_name) . '</h2>';
            $html .= '<table><thead><tr>
                <th>Plan Name</th>
                <th>Date of Activation</th>
                <th>Allocated QRs</th>
                <th>Active QRs</th>
                <th>Suspended QRs</th>
            </tr></thead><tbody>';

            foreach ($plans as $p) {
                $html .= '<tr>';
                $html .= '<td>' . esc_html($p->plan_name) . '</td>';
                $html .= '<td>' . ($p->start_date ? date('Y-m-d', strtotime($p->start_date)) : '-') . '</td>';
                $html .= '<td>' . intval($p->total_allocated) . '</td>';
                $html .= '<td>' . intval($p->total_activated) . '</td>';
                $html .= '<td>' . intval($p->total_suspended) . '</td>';
                $html .= '</tr>';
            }
            $html .= '</tbody></table></body></html>';

            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();
            $dompdf->stream('plan_summary_' . date('Y-m-d') . '.pdf', array('Attachment' => 1));
            exit;
        }
    }
EOT;

$content = preg_replace('/}\s*$/', $functions . "\n}", rtrim($content));

$buttons = <<<'EOT'
        ob_start();
        
        $nonce = wp_create_nonce('qr_generate_nonce');
        $csv_url = admin_url('admin-ajax.php?action=qr_get_client_plan_summary_export&format=csv&client_id=' . $client_id . '&security=' . $nonce);
        $pdf_url = admin_url('admin-ajax.php?action=qr_get_client_plan_summary_export&format=pdf&client_id=' . $client_id . '&security=' . $nonce);
        ?>
        <div style="text-align: right; margin-bottom: 10px;">
            <a href="<?php echo $csv_url; ?>" class="button button-primary" target="_blank" style="margin-right: 5px;">Export to Excel/CSV</a>
            <a href="<?php echo $pdf_url; ?>" class="button button-primary" target="_blank">Export to PDF</a>
        </div>
        <table class="qr-erp-table" style="width:100%; text-align:left;">
EOT;

$content = str_replace(
    "ob_start();\n        ?>\n        <table class=\"qr-erp-table\" style=\"width:100%; text-align:left;\">",
    $buttons,
    $content
);

file_put_contents($file, $content);
echo "Added summary export methods and buttons.";
