<?php

$file = 'C:\\xampp\\htdocs\\QRCode\\wp-content\\plugins\\qrcode-generator-erp\\includes\\class-qr-crud-fixed.php';

$content = file_get_contents($file);
$content = rtrim($content, " \t\n\r");
if (substr($content, -1) === '}') {
    $content = substr($content, 0, -1);
}

$functions = <<<'EOT'
    public function handle_ajax_get_client_plan_summary() {
        check_ajax_referer('qr_admin_nonce', 'security');
        if (!current_user_can('manage_options')) wp_send_json_error('Unauthorized');

        global $wpdb;
        $client_id = intval($_POST['client_id']);

        $plans = $wpdb->get_results($wpdb->prepare("
            SELECT cp.client_plan_id, cp.start_date, p.plan_id, p.plan_name,
                   (SELECT COUNT(*) FROM wp_qr_codes WHERE plan_id = p.plan_id AND client_id = %d) as total_allocated,
                   (SELECT COUNT(*) FROM wp_qr_codes WHERE plan_id = p.plan_id AND client_id = %d AND status = 'activated') as total_activated,
                   (SELECT COUNT(*) FROM wp_qr_codes WHERE plan_id = p.plan_id AND client_id = %d AND status = 'deactivated') as total_suspended
            FROM wp_client_plans cp
            INNER JOIN wp_plans p ON cp.plan_id = p.plan_id
            WHERE cp.client_id = %d AND cp.status = 'active'
        ", $client_id, $client_id, $client_id, $client_id));
        
        $data = [];
        foreach ($plans as $p) {
            $data[] = [
                'plan_id' => $p->plan_id,
                'plan_name' => $p->plan_name,
                'start_date' => $p->start_date ? date('Y-m-d', strtotime($p->start_date)) : '-',
                'total_allocated' => intval($p->total_allocated),
                'total_activated' => intval($p->total_activated),
                'total_suspended' => intval($p->total_suspended)
            ];
        }

        wp_send_json_success($data);
    }

    public function handle_ajax_get_client_qr_details() {
        check_ajax_referer('qr_admin_nonce', 'security');
        if (!current_user_can('manage_options')) wp_send_json_error('Unauthorized');

        global $wpdb;
        $client_id = intval($_POST['client_id']);
        $plan_id = intval($_POST['plan_id']);
        $filter = sanitize_text_field($_POST['filter']);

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
        
        $data = [];
        foreach ($qrs as $q) {
            $data[] = [
                'unique_id' => $q->unique_id,
                'plan_name' => $q->plan_name,
                'customer_name' => $q->customer_name,
                'customer_id' => $q->customer_id,
                'status' => $q->status,
                'date_activated' => $q->date_activated && $q->date_activated !== '0000-00-00 00:00:00' ? date('Y-m-d', strtotime($q->date_activated)) : null,
                'date_deactivated' => $q->date_deactivated && $q->date_deactivated !== '0000-00-00 00:00:00' ? date('Y-m-d', strtotime($q->date_deactivated)) : null
            ];
        }

        wp_send_json_success($data);
    }
EOT;

$content .= "\n\n" . $functions . "\n}\n";
file_put_contents($file, $content);
echo "SUCCESS";
