<?php

class QR_CRUD_Extra {
    public function handle_plan_report_clients() {
        check_ajax_referer('qr_erp_admin_nonce', 'security');
        if (!current_user_can('manage_options')) wp_send_json_error('Unauthorized');

        global $wpdb;
        $plan_id = intval($_POST['plan_id']);

        $clients = $wpdb->get_results($wpdb->prepare("
            SELECT c.client_id, c.client_name, 
                   COUNT(q.qr_id) as total_allocated,
                   SUM(CASE WHEN q.status = 'activated' THEN 1 ELSE 0 END) as total_activated,
                   SUM(CASE WHEN q.status = 'suspended' THEN 1 ELSE 0 END) as total_suspended
            FROM wp_clients c
            INNER JOIN wp_qr_codes q ON c.client_id = q.client_id
            WHERE q.plan_id = %d
            GROUP BY c.client_id
        ", $plan_id));

        wp_send_json_success($clients);
    }

    public function handle_plan_report_details() {
        check_ajax_referer('qr_erp_admin_nonce', 'security');
        if (!current_user_can('manage_options')) wp_send_json_error('Unauthorized');

        global $wpdb;
        $plan_id = intval($_POST['plan_id']);
        $client_id = intval($_POST['client_id']);

        $qrs = $wpdb->get_results($wpdb->prepare("
            SELECT q.unique_id, q.status, q.date_activated, q.date_deactivated, 
                   u.ID as customer_id, u.display_name as customer_name
            FROM wp_qr_codes q
            LEFT JOIN {$wpdb->users} u ON q.customer_id = u.ID
            WHERE q.plan_id = %d AND q.client_id = %d
            ORDER BY q.qr_id DESC
        ", $plan_id, $client_id));

        $data = [];
        foreach ($qrs as $q) {
            $data[] = [
                'unique_id' => $q->unique_id,
                'customer_name' => $q->customer_name,
                'customer_id' => $q->customer_id,
                'status' => $q->status,
                'date_activated' => $q->date_activated && $q->date_activated !== '0000-00-00 00:00:00' ? date('Y-m-d', strtotime($q->date_activated)) : null,
                'date_deactivated' => $q->date_deactivated && $q->date_deactivated !== '0000-00-00 00:00:00' ? date('Y-m-d', strtotime($q->date_deactivated)) : null
            ];
        }

        wp_send_json_success($data);
    }

    public function handle_export_plan_report() {
        if (!isset($_GET['security']) || !wp_verify_nonce($_GET['security'], 'qr_erp_admin_nonce')) {
            wp_die('Security check failed.');
        }
        if (!current_user_can('manage_options')) wp_die('Unauthorized');

        global $wpdb;
        $plan_id = intval($_GET['plan_id']);
        $format = sanitize_text_field($_GET['format']);
        
        $plan_name = $wpdb->get_var($wpdb->prepare("SELECT plan_name FROM wp_plans WHERE plan_id = %d", $plan_id));

        $clients = $wpdb->get_results($wpdb->prepare("
            SELECT c.client_id, c.client_name, 
                   COUNT(q.qr_id) as total_allocated,
                   SUM(CASE WHEN q.status = 'activated' THEN 1 ELSE 0 END) as total_activated,
                   SUM(CASE WHEN q.status = 'suspended' THEN 1 ELSE 0 END) as total_suspended
            FROM wp_clients c
            INNER JOIN wp_qr_codes q ON c.client_id = q.client_id
            WHERE q.plan_id = %d
            GROUP BY c.client_id
        ", $plan_id));

        if ($format === 'csv') {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename=plan_report_' . date('Y-m-d') . '.csv');
            $output = fopen('php://output', 'w');
            fputcsv($output, array('Plan Name', 'Client Name', 'Allocated QRs', 'Active QRs', 'Suspended QRs'));
            
            foreach ($clients as $c) {
                fputcsv($output, array(
                    $plan_name,
                    $c->client_name,
                    intval($c->total_allocated),
                    intval($c->total_activated),
                    intval($c->total_suspended)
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
            $html .= '<h2>Plan Report: ' . esc_html($plan_name) . '</h2>';
            $html .= '<table><thead><tr>
                <th>Client Name</th>
                <th>Allocated QRs</th>
                <th>Active QRs</th>
                <th>Suspended QRs</th>
            </tr></thead><tbody>';

            foreach ($clients as $c) {
                $html .= '<tr>';
                $html .= '<td>' . esc_html($c->client_name) . '</td>';
                $html .= '<td>' . intval($c->total_allocated) . '</td>';
                $html .= '<td>' . intval($c->total_activated) . '</td>';
                $html .= '<td>' . intval($c->total_suspended) . '</td>';
                $html .= '</tr>';
            }
            $html .= '</tbody></table></body></html>';

            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();
            $dompdf->stream('plan_report_' . date('Y-m-d') . '.pdf', array('Attachment' => 1));
            exit;
        }
    }

    public function handle_get_customer_qr_details() {
        check_ajax_referer('qr_erp_admin_nonce', 'security');
        if (!current_user_can('manage_options')) wp_send_json_error('Unauthorized');

        global $wpdb;
        $customer_id = intval($_POST['customer_id']);

        $qrs = $wpdb->get_results($wpdb->prepare("
            SELECT q.unique_id, c.client_name, p.plan_name, q.status, q.date_activated, q.date_deactivated
            FROM wp_qr_codes q
            LEFT JOIN wp_clients c ON q.client_id = c.client_id
            LEFT JOIN wp_plans p ON q.plan_id = p.plan_id
            WHERE q.customer_id = %d
            ORDER BY q.qr_id DESC
        ", $customer_id));

        $data = [];
        foreach ($qrs as $q) {
            $data[] = [
                'unique_id' => $q->unique_id,
                'client_name' => $q->client_name,
                'plan_name' => $q->plan_name,
                'status' => $q->status,
                'date_activated' => $q->date_activated && $q->date_activated !== '0000-00-00 00:00:00' ? date('Y-m-d', strtotime($q->date_activated)) : null,
                'date_deactivated' => $q->date_deactivated && $q->date_deactivated !== '0000-00-00 00:00:00' ? date('Y-m-d', strtotime($q->date_deactivated)) : null
            ];
        }

        wp_send_json_success($data);
    }
}
