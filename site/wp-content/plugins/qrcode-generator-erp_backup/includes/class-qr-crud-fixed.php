<?php

if (!defined('ABSPATH')) {
    exit;
}

class QR_CRUD {

    public function __construct() {
        // Actions for frontend AJAX
        add_action('wp_ajax_save_client', [$this, 'handle_ajax_save_client']);
        add_action('wp_ajax_toggle_client', [$this, 'handle_ajax_toggle_client']);
        
        add_action('wp_ajax_save_plan', [$this, 'handle_ajax_save_plan']);
        add_action('wp_ajax_toggle_plan', [$this, 'handle_ajax_toggle_plan']);
        
        add_action('wp_ajax_save_client_plan', [$this, 'handle_ajax_save_client_plan']);
        add_action('wp_ajax_save_customer', [$this, 'handle_ajax_save_customer']);
        
        // Export endpoint
        add_action('admin_post_qr_export_clients', [$this, 'handle_export_clients']);
        add_action('admin_post_get_client_qr_details_export', [$this, 'handle_get_client_qr_details_export']);
        add_action('admin_post_get_client_plan_summary_export', [$this, 'handle_get_client_plan_summary_export']);
        add_action('admin_post_bulk_export_clients', [$this, 'handle_bulk_export_clients']);
    }

    public function handle_ajax_save_client() {
        check_ajax_referer('qr_admin_nonce', 'security');
        if (!current_user_can('manage_options')) wp_send_json_error('Unauthorized');

        global $wpdb;
        $client_name = sanitize_text_field($_POST['client_name']);
        
        if (empty($client_name)) {
            wp_send_json_error('Client name is required.');
        }

        if (isset($_POST['client_id']) && !empty($_POST['client_id'])) {
            $client_id = intval($_POST['client_id']);
            $wpdb->update('wp_clients', ['client_name' => $client_name], ['client_id' => $client_id]);
            wp_send_json_success(['message' => 'Client updated successfully']);
        } else {
            $wpdb->insert('wp_clients', [
                'client_name' => $client_name,
                'status' => 'active'
            ]);
            wp_send_json_success(['message' => 'Client created successfully']);
        }
    }

    public function handle_ajax_toggle_client() {
        check_ajax_referer('qr_admin_nonce', 'security');
        if (!current_user_can('manage_options')) wp_send_json_error('Unauthorized');

        global $wpdb;
        $client_id = intval($_POST['client_id']);
        $new_status = sanitize_text_field($_POST['status']);
        
        $wpdb->update('wp_clients', ['status' => $new_status], ['client_id' => $client_id]);
        wp_send_json_success(['message' => 'Client status updated']);
    }

    public function handle_ajax_save_plan() {
        check_ajax_referer('qr_admin_nonce', 'security');
        if (!current_user_can('manage_options')) wp_send_json_error('Unauthorized');

        global $wpdb;
        $plan_name = sanitize_text_field($_POST['plan_name']);
        $duration = intval($_POST['duration_days']);
        
        if (empty($plan_name) || $duration <= 0) {
            wp_send_json_error('Valid plan name and duration are required.');
        }

        if (isset($_POST['plan_id']) && !empty($_POST['plan_id'])) {
            $plan_id = intval($_POST['plan_id']);
            $wpdb->update('wp_plans', ['plan_name' => $plan_name, 'duration_days' => $duration], ['plan_id' => $plan_id]);
            wp_send_json_success(['message' => 'Plan updated successfully']);
        } else {
            $wpdb->insert('wp_plans', [
                'plan_name' => $plan_name,
                'duration_days' => $duration,
                'status' => 'active'
            ]);
            wp_send_json_success(['message' => 'Plan created successfully']);
        }
    }

    public function handle_ajax_toggle_plan() {
        check_ajax_referer('qr_admin_nonce', 'security');
        if (!current_user_can('manage_options')) wp_send_json_error('Unauthorized');

        global $wpdb;
        $plan_id = intval($_POST['plan_id']);
        $new_status = sanitize_text_field($_POST['status']);
        
        $wpdb->update('wp_plans', ['status' => $new_status], ['plan_id' => $plan_id]);
        wp_send_json_success(['message' => 'Plan status updated']);
    }

    public function handle_ajax_save_client_plan() {
        check_ajax_referer('qr_admin_nonce', 'security');
        if (!current_user_can('manage_options')) wp_send_json_error('Unauthorized');

        global $wpdb;
        $client_id = intval($_POST['client_id']);
        $plan_id = intval($_POST['plan_id']);
        
        if ($client_id <= 0 || $plan_id <= 0) {
            wp_send_json_error('Invalid client or plan.');
        }
        
        $exists = $wpdb->get_var($wpdb->prepare("SELECT client_plan_id FROM wp_client_plans WHERE client_id = %d AND plan_id = %d", $client_id, $plan_id));
        
        if ($exists) {
            wp_send_json_error('This plan is already assigned to the client.');
        }

        $wpdb->insert('wp_client_plans', [
            'client_id' => $client_id,
            'plan_id' => $plan_id,
            'start_date' => current_time('mysql'),
            'status' => 'active'
        ]);
        
        wp_send_json_success(['message' => 'Plan assigned successfully']);
    }

    public function handle_ajax_save_customer() {
        check_ajax_referer('qr_admin_nonce', 'security');
        if (!current_user_can('manage_options')) wp_send_json_error('Unauthorized');

        global $wpdb;
        $qr_id = intval($_POST['qr_id']);
        $customer_id = intval($_POST['customer_id']);
        
        if ($qr_id <= 0) {
            wp_send_json_error('Invalid QR code.');
        }

        $wpdb->update('wp_qr_codes', [
            'customer_id' => $customer_id > 0 ? $customer_id : null
        ], ['qr_id' => $qr_id]);

        wp_send_json_success(['message' => 'Customer updated successfully']);
    }

    public function handle_export_clients() {
        if (!isset($_GET['security']) || !wp_verify_nonce($_GET['security'], 'qr_generate_nonce')) {
            wp_die('Security check failed.');
        }
        if (!current_user_can('manage_options')) wp_die('Unauthorized');

        global $wpdb;
        $format = sanitize_text_field($_GET['format']);
        
        $clients = $wpdb->get_results("SELECT client_id, client_name, status FROM wp_clients ORDER BY client_id DESC");

        if ($format === 'csv') {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename=clients_export_' . date('Y-m-d') . '.csv');
            $output = fopen('php://output', 'w');
            fputcsv($output, array('Client ID', 'Client Name', 'Status'));
            
            foreach ($clients as $c) {
                fputcsv($output, array($c->client_id, $c->client_name, $c->status));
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
            $html .= '<h2>Clients Export</h2>';
            $html .= '<table><thead><tr>
                <th>Client ID</th>
                <th>Client Name</th>
                <th>Status</th>
            </tr></thead><tbody>';

            foreach ($clients as $c) {
                $html .= '<tr>';
                $html .= '<td>' . intval($c->client_id) . '</td>';
                $html .= '<td>' . esc_html($c->client_name) . '</td>';
                $html .= '<td>' . esc_html($c->status) . '</td>';
                $html .= '</tr>';
            }
            $html .= '</tbody></table></body></html>';

            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();
            $dompdf->stream('clients_export_' . date('Y-m-d') . '.pdf', array('Attachment' => 1));
            exit;
        }

        wp_redirect(admin_url('admin.php?page=qr-clients'));
        exit;
    }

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
            fputcsv($output, array('Client Name', 'QR URL', 'Status', 'Plan Name', 'Customer ID', 'Customer Name', 'Activated Date', 'Expected Suspension', 'Days Left', 'Actual Suspension'));
            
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
                    $client_name,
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
                <th>Client Name</th>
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
                $html .= '<td>' . esc_html($client_name) . '</td>';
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

    public function handle_get_client_plan_summary_export() {
        if (!isset($_GET['security']) || !wp_verify_nonce($_GET['security'], 'qr_generate_nonce')) {
            wp_die('Security check failed.');
        }
        if (!current_user_can('manage_options')) wp_die('Unauthorized');

        global $wpdb;
        $client_id = intval($_GET['client_id']);
        $format = sanitize_text_field($_GET['format']);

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
}
