<?php
$file = 'c:/xampp/htdocs/QRCode/wp-content/plugins/qrcode-generator-erp/includes/class-qr-crud.php';
$content = file_get_contents($file);

$functions = <<<'EOT'
    public function handle_bulk_export_clients() {
        if (!isset($_GET['security']) || !wp_verify_nonce($_GET['security'], 'qr_generate_nonce')) {
            wp_die('Security check failed.');
        }
        if (!current_user_can('manage_options')) wp_die('Unauthorized');

        global $wpdb;
        $client_ids = isset($_GET['client_ids']) ? explode(',', $_GET['client_ids']) : [];
        $client_ids = array_map('intval', $client_ids);
        $client_ids = array_filter($client_ids);
        
        if (empty($client_ids)) {
            wp_die('No clients selected.');
        }
        
        $format = sanitize_text_field($_GET['format']); // 'csv' or 'pdf'
        $ids_placeholder = implode(',', array_fill(0, count($client_ids), '%d'));
        
        // We fetch ALL ACTIVE QRs for the selected clients
        $query = $wpdb->prepare("
            SELECT q.qr_id, q.unique_id, q.status, q.date_activated, q.date_deactivated, 
                   p.plan_name, p.duration_days, 
                   u.ID as customer_id, u.display_name as customer_name,
                   c.client_name
            FROM wp_qr_codes q
            LEFT JOIN wp_plans p ON q.plan_id = p.plan_id
            LEFT JOIN {$wpdb->users} u ON q.customer_id = u.ID
            LEFT JOIN wp_clients c ON q.client_id = c.client_id
            WHERE q.client_id IN ($ids_placeholder) AND q.status = 'activated'
            ORDER BY c.client_name ASC, q.qr_id DESC
        ", ...$client_ids);
        
        $qrs = $wpdb->get_results($query);

        if ($format === 'csv') {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename=bulk_active_qrs_' . date('Y-m-d') . '.csv');
            $output = fopen('php://output', 'w');
            fputcsv($output, array('Client Name', 'QR URL', 'Status', 'Plan Name', 'Customer ID', 'Customer Name', 'Activated Date', 'Expected Suspension', 'Days Left'));
            
            foreach ($qrs as $q) {
                $qr_url = site_url('/qr/' . $q->unique_id);
                $activated_date = $q->date_activated && $q->date_activated !== '0000-00-00 00:00:00' ? date('Y-m-d', strtotime($q->date_activated)) : '-';
                $expected_date = '-';
                $days_left = '-';
                if ($q->date_activated && $q->duration_days) {
                    $expected_date = date('Y-m-d', strtotime($q->date_activated . ' + ' . intval($q->duration_days) . ' days'));
                    $days = ceil((strtotime($expected_date) - time()) / 86400);
                    $days_left = $days < 0 ? 0 : $days;
                }

                fputcsv($output, array(
                    $q->client_name,
                    $qr_url,
                    $q->status,
                    $q->plan_name,
                    $q->customer_id ?: '-',
                    $q->customer_name ?: '-',
                    $activated_date,
                    $expected_date,
                    $days_left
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
                body { font-family: sans-serif; font-size: 10px; }
                table { width: 100%; border-collapse: collapse; margin-top: 20px; }
                th, td { border: 1px solid #ddd; padding: 5px; text-align: left; }
                th { background-color: #f2f2f2; }
                h2 { text-align: center; }
            </style></head><body>';
            $html .= '<h2>Bulk Export: Active QR Codes</h2>';
            $html .= '<table><thead><tr>
                <th>Client Name</th>
                <th>QR URL</th>
                <th>Plan Name</th>
                <th>Customer</th>
                <th>Activated Date</th>
                <th>Expected Suspension</th>
                <th>Days Left</th>
            </tr></thead><tbody>';

            foreach ($qrs as $q) {
                $qr_url = site_url('/qr/' . $q->unique_id);
                $activated_date = $q->date_activated && $q->date_activated !== '0000-00-00 00:00:00' ? date('Y-m-d', strtotime($q->date_activated)) : '-';
                $expected_date = '-';
                $days_left = '-';
                if ($q->date_activated && $q->duration_days) {
                    $expected_date = date('Y-m-d', strtotime($q->date_activated . ' + ' . intval($q->duration_days) . ' days'));
                    $days = ceil((strtotime($expected_date) - time()) / 86400);
                    $days_left = $days < 0 ? 0 : $days;
                }
                
                $customer_display = $q->customer_name ? esc_html($q->customer_name) . '<br>ID: ' . esc_html($q->customer_id) : '-';

                $html .= '<tr>';
                $html .= '<td>' . esc_html($q->client_name) . '</td>';
                $html .= '<td>' . esc_html($qr_url) . '</td>';
                $html .= '<td>' . esc_html($q->plan_name) . '</td>';
                $html .= '<td>' . $customer_display . '</td>';
                $html .= '<td>' . esc_html($activated_date) . '</td>';
                $html .= '<td>' . esc_html($expected_date) . '</td>';
                $html .= '<td>' . esc_html($days_left) . '</td>';
                $html .= '</tr>';
            }
            $html .= '</tbody></table></body></html>';

            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'landscape');
            $dompdf->render();
            $dompdf->stream('bulk_active_qrs_' . date('Y-m-d') . '.pdf', array('Attachment' => 1));
            exit;
        }
    }
EOT;

$content = preg_replace('/}\s*$/', $functions . "\n}", rtrim($content));
file_put_contents($file, $content);
echo "Added bulk export to CRUD.";
