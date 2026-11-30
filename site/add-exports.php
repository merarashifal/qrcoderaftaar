<?php
$file = 'c:/xampp/htdocs/QRCode/wp-content/plugins/qrcode-generator-erp/includes/class-qr-crud.php';
$content = file_get_contents($file);

$functions = <<<'EOT'

    public function handle_get_client_qr_details_export() {
        if (!isset($_GET['security']) || !wp_verify_nonce($_GET['security'], 'qr_generate_nonce')) {
            wp_die('Security check failed.');
        }
        if (!current_user_can('manage_options')) wp_die('Unauthorized');

        global $wpdb;
        $client_id = intval($_GET['client_id']);
        $plan_id = intval($_GET['plan_id']);
        $filter = sanitize_text_field($_GET['filter']);
        $format = sanitize_text_field($_GET['format']); // 'csv' or 'pdf'

        $where = ["q.client_id = $client_id"];
        if ($plan_id > 0) {
            $where[] = "q.plan_id = $plan_id";
        }
        
        if ($filter === 'activated') {
            $where[] = "q.status = 'activated'";
        } elseif ($filter === 'suspended') {
            $where[] = "q.status = 'deactivated'";
        }
        
        $where_sql = implode(' AND ', $where);

        $qrs = $wpdb->get_results("
            SELECT q.qr_id, q.unique_id, q.status, q.date_activated, q.date_deactivated, 
                   p.plan_name, p.duration_days, 
                   u.ID as customer_id, u.display_name as customer_name
            FROM wp_qr_codes q
            LEFT JOIN wp_plans p ON q.plan_id = p.plan_id
            LEFT JOIN {$wpdb->users} u ON q.customer_id = u.ID
            WHERE $where_sql
            ORDER BY q.qr_id DESC
        ");
        
        $client_name = $wpdb->get_var($wpdb->prepare("SELECT client_name FROM wp_clients WHERE client_id = %d", $client_id));

        if ($format === 'csv') {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename=detailed_qrs_' . esc_attr($filter) . '_' . date('Y-m-d') . '.csv');
            $output = fopen('php://output', 'w');
            fputcsv($output, array('QR URL', 'Status', 'Plan Name', 'Customer ID', 'Customer Name', 'Activated Date', 'Expected Suspension', 'Days Left', 'Actual Suspension'));
            
            foreach ($qrs as $q) {
                $qr_url = site_url('/qr/' . $q->unique_id);
                $activated_date = $q->date_activated && $q->date_activated !== '0000-00-00 00:00:00' ? date('Y-m-d', strtotime($q->date_activated)) : '-';
                $suspended_date = $q->date_deactivated && $q->date_deactivated !== '0000-00-00 00:00:00' ? date('Y-m-d', strtotime($q->date_deactivated)) : '-';
                $expected_date = '-';
                $days_left = '-';
                if ($q->date_activated && $q->duration_days) {
                    $expected_date = date('Y-m-d', strtotime($q->date_activated . ' + ' . intval($q->duration_days) . ' days'));
                    $days = ceil((strtotime($expected_date) - time()) / 86400);
                    $days_left = $days < 0 ? 0 : $days;
                }

                fputcsv($output, array(
                    $qr_url,
                    $q->status,
                    $q->plan_name,
                    $q->customer_id ?: '-',
                    $q->customer_name ?: '-',
                    $activated_date,
                    $expected_date,
                    $days_left,
                    $suspended_date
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
            $html .= '<h2>Detailed QR Codes: ' . esc_html($client_name) . ' (' . esc_html(ucfirst($filter)) . ')</h2>';
            $html .= '<table><thead><tr>
                <th>QR URL</th>
                <th>Status</th>
                <th>Plan Name</th>
                <th>Customer</th>
                <th>Activated Date</th>
                <th>Expected Suspension</th>
                <th>Days Left</th>
                <th>Actual Suspension</th>
            </tr></thead><tbody>';

            foreach ($qrs as $q) {
                $qr_url = site_url('/qr/' . $q->unique_id);
                $activated_date = $q->date_activated && $q->date_activated !== '0000-00-00 00:00:00' ? date('Y-m-d', strtotime($q->date_activated)) : '-';
                $suspended_date = $q->date_deactivated && $q->date_deactivated !== '0000-00-00 00:00:00' ? date('Y-m-d', strtotime($q->date_deactivated)) : '-';
                $expected_date = '-';
                $days_left = '-';
                if ($q->date_activated && $q->duration_days) {
                    $expected_date = date('Y-m-d', strtotime($q->date_activated . ' + ' . intval($q->duration_days) . ' days'));
                    $days = ceil((strtotime($expected_date) - time()) / 86400);
                    $days_left = $days < 0 ? 0 : $days;
                }
                
                $customer_display = $q->customer_name ? esc_html($q->customer_name) . '<br>ID: ' . esc_html($q->customer_id) : '-';

                $html .= '<tr>';
                $html .= '<td>' . esc_html($qr_url) . '</td>';
                $html .= '<td>' . esc_html($q->status) . '</td>';
                $html .= '<td>' . esc_html($q->plan_name) . '</td>';
                $html .= '<td>' . $customer_display . '</td>';
                $html .= '<td>' . esc_html($activated_date) . '</td>';
                $html .= '<td>' . esc_html($expected_date) . '</td>';
                $html .= '<td>' . esc_html($days_left) . '</td>';
                $html .= '<td>' . esc_html($suspended_date) . '</td>';
                $html .= '</tr>';
            }
            $html .= '</tbody></table></body></html>';

            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'landscape');
            $dompdf->render();
            $dompdf->stream('detailed_qrs_' . esc_attr($filter) . '_' . date('Y-m-d') . '.pdf', array('Attachment' => 1));
            exit;
        }
    }
EOT;

$content = preg_replace('/}\s*$/', $functions . "\n}", rtrim($content));
file_put_contents($file, $content);
echo "Added export logic to CRUD.";
