<?php

$original = <<<EOF
<?php
if (!defined('ABSPATH')) exit;

class QR_CRUD {
    public function __construct() {
        add_action('wp_ajax_qr_add_plan', [\$this, 'handle_add_plan']);
        add_action('wp_ajax_qr_update_plan', [\$this, 'handle_update_plan']);
        add_action('wp_ajax_qr_delete_plan', [\$this, 'handle_delete_plan']);

        add_action('wp_ajax_qr_add_client', [\$this, 'handle_add_client']);
        add_action('wp_ajax_qr_update_client', [\$this, 'handle_update_client']);
        add_action('wp_ajax_qr_delete_client', [\$this, 'handle_delete_client']);

        add_action('wp_ajax_qr_add_customer', [\$this, 'handle_add_customer']);
        add_action('wp_ajax_qr_update_customer', [\$this, 'handle_update_customer']);
        add_action('wp_ajax_qr_delete_customer', [\$this, 'handle_delete_customer']);
        add_action('wp_ajax_qr_get_customer', [\$this, 'handle_get_customer']);
        add_action('wp_ajax_qr_suspend_customer', [\$this, 'handle_suspend_customer']);
        add_action('wp_ajax_qr_activate_customer', [\$this, 'handle_activate_customer']);
        add_action('wp_ajax_qr_import_customers', [\$this, 'handle_import_customers']);

        add_action('wp_ajax_qr_assign_plan', [\$this, 'handle_assign_plan']);
        add_action('wp_ajax_qr_get_client_plans', [\$this, 'handle_get_client_plans']);

        add_action('wp_ajax_qr_export_qrs', [\$this, 'handle_export_qrs']);
        add_action('wp_ajax_qr_bulk_export_clients', [\$this, 'handle_bulk_export_clients']);

        add_action('wp_ajax_qr_get_client_plan_summary', [\$this, 'handle_get_client_plan_summary']);
        add_action('wp_ajax_qr_get_client_qr_details', [\$this, 'handle_get_client_qr_details']);
    }

    public function handle_add_plan() {
        check_ajax_referer('qr_admin_nonce', 'security');
        if (!current_user_can('manage_options')) wp_send_json_error('Unauthorized');

        global \$wpdb;
        \$name = sanitize_text_field(\$_POST['name']);
        \$duration = intval(\$_POST['duration_days']);
        
        \$wpdb->insert('wp_plans', ['plan_name' => \$name, 'duration_days' => \$duration]);
        wp_send_json_success(['id' => \$wpdb->insert_id]);
    }

    public function handle_update_plan() {
        check_ajax_referer('qr_admin_nonce', 'security');
        if (!current_user_can('manage_options')) wp_send_json_error('Unauthorized');

        global \$wpdb;
        \$id = intval(\$_POST['id']);
        \$name = sanitize_text_field(\$_POST['name']);
        \$duration = intval(\$_POST['duration_days']);
        \$is_active = intval(\$_POST['is_active']);

        \$wpdb->update('wp_plans', ['plan_name' => \$name, 'duration_days' => \$duration, 'is_active' => \$is_active], ['plan_id' => \$id]);
        wp_send_json_success();
    }

    public function handle_delete_plan() {
        check_ajax_referer('qr_admin_nonce', 'security');
        if (!current_user_can('manage_options')) wp_send_json_error('Unauthorized');

        global \$wpdb;
        \$id = intval(\$_POST['id']);
        \$wpdb->delete('wp_plans', ['plan_id' => \$id]);
        wp_send_json_success();
    }

    public function handle_add_client() {
        check_ajax_referer('qr_admin_nonce', 'security');
        if (!current_user_can('manage_options')) wp_send_json_error('Unauthorized');

        global \$wpdb;
        \$name = sanitize_text_field(\$_POST['name']);
        \$email = sanitize_email(\$_POST['email']);
        \$wpdb->insert('wp_clients', ['client_name' => \$name, 'email' => \$email]);
        wp_send_json_success(['id' => \$wpdb->insert_id]);
    }

    public function handle_update_client() {
        check_ajax_referer('qr_admin_nonce', 'security');
        if (!current_user_can('manage_options')) wp_send_json_error('Unauthorized');

        global \$wpdb;
        \$id = intval(\$_POST['id']);
        \$name = sanitize_text_field(\$_POST['name']);
        \$email = sanitize_email(\$_POST['email']);
        \$status = sanitize_text_field(\$_POST['status']);

        \$wpdb->update('wp_clients', ['client_name' => \$name, 'email' => \$email, 'status' => \$status], ['client_id' => \$id]);
        wp_send_json_success();
    }

    public function handle_delete_client() {
        check_ajax_referer('qr_admin_nonce', 'security');
        if (!current_user_can('manage_options')) wp_send_json_error('Unauthorized');

        global \$wpdb;
        \$id = intval(\$_POST['id']);
        \$wpdb->delete('wp_clients', ['client_id' => \$id]);
        wp_send_json_success();
    }

    public function handle_add_customer() {
        check_ajax_referer('qr_admin_nonce', 'security');
        if (!current_user_can('manage_options')) wp_send_json_error('Unauthorized');

        \$name = sanitize_text_field(\$_POST['name']);
        \$email = sanitize_email(\$_POST['email']);
        \$phone = sanitize_text_field(\$_POST['phone']);
        \$address = sanitize_textarea_field(\$_POST['address']);
        \$password = sanitize_text_field(\$_POST['password']);

        if (email_exists(\$email)) {
            wp_send_json_error('Email already exists.');
        }

        \$user_id = wp_insert_user([
            'user_login' => \$email,
            'user_email' => \$email,
            'user_pass'  => \$password,
            'display_name' => \$name,
            'role'       => 'qr_customer'
        ]);

        if (is_wp_error(\$user_id)) {
            wp_send_json_error(\$user_id->get_error_message());
        }

        update_user_meta(\$user_id, 'qr_customer_phone', \$phone);
        update_user_meta(\$user_id, 'qr_customer_address', \$address);
        update_user_meta(\$user_id, 'qr_customer_status', 'active');

        wp_send_json_success();
    }

    public function handle_update_customer() {
        check_ajax_referer('qr_admin_nonce', 'security');
        if (!current_user_can('manage_options')) wp_send_json_error('Unauthorized');

        \$user_id = intval(\$_POST['id']);
        \$name = sanitize_text_field(\$_POST['name']);
        \$phone = sanitize_text_field(\$_POST['phone']);
        \$address = sanitize_textarea_field(\$_POST['address']);

        wp_update_user(['ID' => \$user_id, 'display_name' => \$name]);
        update_user_meta(\$user_id, 'qr_customer_phone', \$phone);
        update_user_meta(\$user_id, 'qr_customer_address', \$address);

        wp_send_json_success();
    }

    public function handle_get_customer() {
        check_ajax_referer('qr_admin_nonce', 'security');
        if (!current_user_can('manage_options')) wp_send_json_error('Unauthorized');

        \$user_id = intval(\$_POST['id']);
        \$user = get_userdata(\$user_id);
        if (\$user) {
            wp_send_json_success([
                'name' => \$user->display_name,
                'email' => \$user->user_email,
                'phone' => get_user_meta(\$user_id, 'qr_customer_phone', true),
                'address' => get_user_meta(\$user_id, 'qr_customer_address', true)
            ]);
        }
        wp_send_json_error('Not found');
    }

    public function handle_delete_customer() {
        check_ajax_referer('qr_admin_nonce', 'security');
        if (!current_user_can('manage_options')) wp_send_json_error('Unauthorized');

        \$user_id = intval(\$_POST['id']);
        require_once(ABSPATH.'wp-admin/includes/user.php');
        wp_delete_user(\$user_id);
        wp_send_json_success();
    }

    public function handle_suspend_customer() {
        check_ajax_referer('qr_admin_nonce', 'security');
        if (!current_user_can('manage_options')) wp_send_json_error('Unauthorized');

        \$user_id = intval(\$_POST['id']);
        update_user_meta(\$user_id, 'qr_customer_status', 'suspended');
        wp_send_json_success();
    }

    public function handle_activate_customer() {
        check_ajax_referer('qr_admin_nonce', 'security');
        if (!current_user_can('manage_options')) wp_send_json_error('Unauthorized');

        \$user_id = intval(\$_POST['id']);
        update_user_meta(\$user_id, 'qr_customer_status', 'active');
        wp_send_json_success();
    }

    public function handle_import_customers() {
        check_ajax_referer('qr_admin_nonce', 'security');
        if (!current_user_can('manage_options')) wp_send_json_error('Unauthorized');

        if (!isset(\$_FILES['file'])) wp_send_json_error('No file uploaded');

        \$file = \$_FILES['file']['tmp_name'];
        if ((\$handle = fopen(\$file, "r")) !== FALSE) {
            fgetcsv(\$handle); // Skip header
            \$imported = 0;
            while ((\$data = fgetcsv(\$handle, 1000, ",")) !== FALSE) {
                if (count(\$data) < 2) continue;
                \$name = sanitize_text_field(\$data[0]);
                \$email = sanitize_email(\$data[1]);
                \$phone = isset(\$data[2]) ? sanitize_text_field(\$data[2]) : '';
                \$address = isset(\$data[3]) ? sanitize_textarea_field(\$data[3]) : '';
                
                if (!email_exists(\$email)) {
                    \$password = wp_generate_password();
                    \$user_id = wp_insert_user([
                        'user_login' => \$email,
                        'user_email' => \$email,
                        'user_pass'  => \$password,
                        'display_name' => \$name,
                        'role'       => 'qr_customer'
                    ]);
                    if (!is_wp_error(\$user_id)) {
                        update_user_meta(\$user_id, 'qr_customer_phone', \$phone);
                        update_user_meta(\$user_id, 'qr_customer_address', \$address);
                        update_user_meta(\$user_id, 'qr_customer_status', 'active');
                        \$imported++;
                    }
                }
            }
            fclose(\$handle);
            wp_send_json_success(\$imported . ' customers imported.');
        }
        wp_send_json_error('Failed to process file');
    }

    public function handle_assign_plan() {
        check_ajax_referer('qr_admin_nonce', 'security');
        if (!current_user_can('manage_options')) wp_send_json_error('Unauthorized');

        global \$wpdb;
        \$client_id = intval(\$_POST['client_id']);
        \$plan_id = intval(\$_POST['plan_id']);
        \$qty = intval(\$_POST['qty']);
        
        \$wpdb->insert('wp_client_plans', [
            'client_id' => \$client_id,
            'plan_id' => \$plan_id,
            'status' => 'active'
        ]);
        \$client_plan_id = \$wpdb->insert_id;

        for (\$i = 0; \$i < \$qty; \$i++) {
            \$wpdb->insert('wp_qr_codes', [
                'client_id' => \$client_id,
                'plan_id' => \$plan_id,
                'unique_id' => wp_generate_uuid4(),
                'status' => 'deactivated'
            ]);
        }
        
        wp_send_json_success();
    }

    public function handle_get_client_plans() {
        check_ajax_referer('qr_admin_nonce', 'security');
        if (!current_user_can('manage_options')) wp_send_json_error('Unauthorized');

        global \$wpdb;
        \$client_id = intval(\$_POST['client_id']);

        \$plans = \$wpdb->get_results(\$wpdb->prepare("
            SELECT cp.client_plan_id, p.plan_name, cp.status 
            FROM wp_client_plans cp
            INNER JOIN wp_plans p ON cp.plan_id = p.plan_id
            WHERE cp.client_id = %d
        ", \$client_id));

        wp_send_json_success(\$plans);
    }

    public function handle_export_qrs() {
        if (!isset(\$_GET['security']) || !wp_verify_nonce(\$_GET['security'], 'qr_admin_nonce')) {
            wp_die('Security check failed.');
        }
        if (!current_user_can('manage_options')) wp_die('Unauthorized');

        global \$wpdb;
        \$client_id = intval(\$_GET['client_id']);
        \$format = sanitize_text_field(\$_GET['format']); // 'csv' or 'pdf'

        \$qrs = \$wpdb->get_results(\$wpdb->prepare("
            SELECT q.unique_id, q.status, q.date_generated, p.plan_name
            FROM wp_qr_codes q
            LEFT JOIN wp_plans p ON q.plan_id = p.plan_id
            WHERE q.client_id = %d
        ", \$client_id));
        
        \$client_name = \$wpdb->get_var(\$wpdb->prepare("SELECT client_name FROM wp_clients WHERE client_id = %d", \$client_id));

        if (\$format === 'csv') {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename=qrs_' . \$client_id . '_' . date('Y-m-d') . '.csv');
            \$output = fopen('php://output', 'w');
            fputcsv(\$output, array('Client Name', 'QR URL', 'Plan', 'Status', 'Generated'));
            
            foreach (\$qrs as \$qr) {
                \$url = site_url('/qr/' . \$qr->unique_id);
                fputcsv(\$output, array(\$client_name, \$url, \$qr->plan_name, \$qr->status, \$qr->date_generated));
            }
            fclose(\$output);
            exit;
        } elseif (\$format === 'pdf') {
            require_once plugin_dir_path( dirname(__FILE__) ) . 'vendor/autoload.php';
            \$options = new \Dompdf\Options();
            \$options->set('isRemoteEnabled', true);
            \$dompdf = new \Dompdf\Dompdf(\$options);

            \$html = '<!DOCTYPE html><html><head><style>
                body { font-family: sans-serif; font-size: 12px; }
                table { width: 100%; border-collapse: collapse; margin-top: 20px; }
                th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                th { background-color: #f2f2f2; }
                h2 { text-align: center; }
            </style></head><body>';
            \$html .= '<h2>QR Codes for ' . esc_html(\$client_name) . '</h2>';
            \$html .= '<table><thead><tr><th>QR URL</th><th>Plan</th><th>Status</th><th>Generated</th></tr></thead><tbody>';

            foreach (\$qrs as \$qr) {
                \$url = site_url('/qr/' . \$qr->unique_id);
                \$html .= '<tr>';
                \$html .= '<td>' . esc_html(\$url) . '</td>';
                \$html .= '<td>' . esc_html(\$qr->plan_name) . '</td>';
                \$html .= '<td>' . esc_html(\$qr->status) . '</td>';
                \$html .= '<td>' . esc_html(\$qr->date_generated) . '</td>';
                \$html .= '</tr>';
            }
            \$html .= '</tbody></table></body></html>';

            \$dompdf->loadHtml(\$html);
            \$dompdf->setPaper('A4', 'portrait');
            \$dompdf->render();
            \$dompdf->stream('qrs_' . \$client_id . '_' . date('Y-m-d') . '.pdf', array('Attachment' => 1));
            exit;
        }
    }

    public function handle_bulk_export_clients() {
        if (!isset(\$_GET['security']) || !wp_verify_nonce(\$_GET['security'], 'qr_admin_nonce')) {
            wp_die('Security check failed.');
        }
        if (!current_user_can('manage_options')) wp_die('Unauthorized');

        global \$wpdb;
        \$client_ids = isset(\$_GET['client_ids']) ? explode(',', \$_GET['client_ids']) : [];
        \$client_ids = array_map('intval', \$client_ids);
        \$client_ids = array_filter(\$client_ids);

        if (empty(\$client_ids)) wp_die('No clients selected.');

        \$format = sanitize_text_field(\$_GET['format']);
        \$ids_placeholder = implode(',', array_fill(0, count(\$client_ids), '%d'));
        
        \$qrs = \$wpdb->get_results(\$wpdb->prepare("
            SELECT q.unique_id, q.status, q.date_activated, p.plan_name, c.client_name, p.duration_days
            FROM wp_qr_codes q
            LEFT JOIN wp_plans p ON q.plan_id = p.plan_id
            LEFT JOIN wp_clients c ON q.client_id = c.client_id
            WHERE q.client_id IN (\$ids_placeholder) AND q.status = 'activated'
            ORDER BY c.client_name ASC, q.qr_id DESC
        ", ...\$client_ids));

        foreach (\$qrs as \$q) {
            \$q->days_left = '-';
            if (\$q->date_activated && \$q->duration_days) {
                \$expected_date = date('Y-m-d', strtotime(\$q->date_activated . ' + ' . intval(\$q->duration_days) . ' days'));
                \$days = ceil((strtotime(\$expected_date) - time()) / 86400);
                \$q->days_left = \$days < 0 ? 0 : \$days;
            }
        }

        if (\$format === 'csv') {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename=bulk_active_qrs_' . date('Y-m-d') . '.csv');
            \$output = fopen('php://output', 'w');
            fputcsv(\$output, array('Client Name', 'QR URL', 'Plan', 'Activated', 'Days Left'));
            
            foreach (\$qrs as \$q) {
                \$url = site_url('/qr/' . \$q->unique_id);
                fputcsv(\$output, array(\$q->client_name, \$url, \$q->plan_name, \$q->date_activated, \$q->days_left));
            }
            fclose(\$output);
            exit;
        } elseif (\$format === 'pdf') {
            require_once plugin_dir_path( dirname(__FILE__) ) . 'vendor/autoload.php';
            \$options = new \Dompdf\Options();
            \$options->set('isRemoteEnabled', true);
            \$dompdf = new \Dompdf\Dompdf(\$options);

            \$html = '<!DOCTYPE html><html><head><style>
                body { font-family: sans-serif; font-size: 12px; }
                table { width: 100%; border-collapse: collapse; margin-top: 20px; }
                th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                th { background-color: #f2f2f2; }
                h2 { text-align: center; }
            </style></head><body>';
            \$html .= '<h2>Bulk Active QR Codes</h2>';
            \$html .= '<table><thead><tr><th>Client Name</th><th>QR URL</th><th>Plan</th><th>Activated</th><th>Days Left</th></tr></thead><tbody>';

            foreach (\$qrs as \$q) {
                \$url = site_url('/qr/' . \$q->unique_id);
                \$html .= '<tr>';
                \$html .= '<td>' . esc_html(\$q->client_name) . '</td>';
                \$html .= '<td>' . esc_html(\$url) . '</td>';
                \$html .= '<td>' . esc_html(\$q->plan_name) . '</td>';
                \$html .= '<td>' . esc_html(\$q->date_activated) . '</td>';
                \$html .= '<td>' . esc_html(\$q->days_left) . '</td>';
                \$html .= '</tr>';
            }
            \$html .= '</tbody></table></body></html>';

            \$dompdf->loadHtml(\$html);
            \$dompdf->setPaper('A4', 'landscape');
            \$dompdf->render();
            \$dompdf->stream('bulk_active_qrs_' . date('Y-m-d') . '.pdf', array('Attachment' => 1));
            exit;
        }
    }

    public function handle_get_client_plan_summary() {
        check_ajax_referer('qr_admin_nonce', 'security');
        if (!current_user_can('manage_options')) wp_send_json_error('Unauthorized');

        global \$wpdb;
        \$client_id = intval(\$_POST['client_id']);

        \$plans = \$wpdb->get_results(\$wpdb->prepare("
            SELECT cp.client_plan_id, cp.start_date, p.plan_id, p.plan_name,
                   (SELECT COUNT(*) FROM wp_qr_codes WHERE plan_id = p.plan_id AND client_id = %d) as total_allocated,
                   (SELECT COUNT(*) FROM wp_qr_codes WHERE plan_id = p.plan_id AND client_id = %d AND status = 'activated') as total_activated,
                   (SELECT COUNT(*) FROM wp_qr_codes WHERE plan_id = p.plan_id AND client_id = %d AND status = 'deactivated') as total_suspended
            FROM wp_client_plans cp
            INNER JOIN wp_plans p ON cp.plan_id = p.plan_id
            WHERE cp.client_id = %d AND cp.status = 'active'
        ", \$client_id, \$client_id, \$client_id, \$client_id));
        
        wp_send_json_success(\$plans);
    }

    public function handle_get_client_qr_details() {
        check_ajax_referer('qr_admin_nonce', 'security');
        if (!current_user_can('manage_options')) wp_send_json_error('Unauthorized');

        global \$wpdb;
        \$client_id = intval(\$_POST['client_id']);
        \$plan_id = intval(\$_POST['plan_id']);
        \$filter = sanitize_text_field(\$_POST['filter']);

        \$where = ["q.client_id = \$client_id"];
        if (\$plan_id > 0) {
            \$where[] = "q.plan_id = \$plan_id";
        }
        
        if (\$filter === 'activated') {
            \$where[] = "q.status = 'activated'";
        } elseif (\$filter === 'suspended') {
            \$where[] = "q.status = 'deactivated'";
        }
        
        \$where_sql = implode(' AND ', \$where);

        \$qrs = \$wpdb->get_results("
            SELECT q.unique_id, q.status, q.date_activated, q.date_deactivated, 
                   p.plan_name, 
                   u.ID as customer_id, u.display_name as customer_name
            FROM wp_qr_codes q
            LEFT JOIN wp_plans p ON q.plan_id = p.plan_id
            LEFT JOIN {\$wpdb->users} u ON q.customer_id = u.ID
            WHERE \$where_sql
            ORDER BY q.qr_id DESC
        ");

        \$data = [];
        foreach (\$qrs as \$q) {
            \$data[] = [
                'unique_id' => \$q->unique_id,
                'plan_name' => \$q->plan_name,
                'customer_name' => \$q->customer_name,
                'customer_id' => \$q->customer_id,
                'status' => \$q->status,
                'date_activated' => \$q->date_activated && \$q->date_activated !== '0000-00-00 00:00:00' ? date('Y-m-d', strtotime(\$q->date_activated)) : null,
                'date_deactivated' => \$q->date_deactivated && \$q->date_deactivated !== '0000-00-00 00:00:00' ? date('Y-m-d', strtotime(\$q->date_deactivated)) : null
            ];
        }

        wp_send_json_success(\$data);
    }
}
EOF;

// Replace qr_admin_nonce with qr_erp_admin_nonce
$original = str_replace("'qr_admin_nonce'", "'qr_erp_admin_nonce'", $original);

$extra = file_get_contents('append-missing-methods.php');
$extra_lines = explode("\n", $extra);
array_shift($extra_lines); // <?php
array_shift($extra_lines); // blank
array_shift($extra_lines); // class QR_CRUD_Extra {
array_pop($extra_lines); // }
array_pop($extra_lines); // }
$extra = implode("\n", $extra_lines);

$stats = file_get_contents('append-dashboard-stats.php');
$stats_lines = explode("\n", $stats);
array_shift($stats_lines); // <?php
$stats = implode("\n", $stats_lines);

$original_lines = explode("\n", $original);
array_pop($original_lines); // }

$final = implode("\n", $original_lines) . "\n" . $extra . "\n}\n" . $stats;

file_put_contents('wp-content/plugins/qrcode-generator-erp/includes/class-qr-crud-fixed.php', $final);
echo "Rebuilt successfully.\n";
