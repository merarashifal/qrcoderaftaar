<?php
class Dummy {
    public function handle_get_client_qr_details() {
        if ( !wp_verify_nonce($_REQUEST['security'], 'qr_erp_admin_nonce') ) { error_log('NONCE FAIL. Got: ' . $_REQUEST['security'] . ' Expected: ' . wp_create_nonce('qr_erp_admin_nonce')); check_ajax_referer('qr_erp_admin_nonce', 'security'); }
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
            SELECT q.unique_id, q.status, q.date_activated, q.date_deactivated, 
                   p.plan_name, 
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
}
