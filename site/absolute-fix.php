<?php
$file = 'c:/xampp/htdocs/QRCode/wp-content/plugins/qrcode-generator-erp/includes/class-qr-crud.php';
$content = file_get_contents($file);

$pos = strpos($content, 'public function handle_get_client_plan_summary');
if ($pos !== false) {
    // Cut off everything from the very first declaration
    $content = substr($content, 0, $pos);
    $content = rtrim($content);
    
$functions = <<<'EOT'

    public function handle_get_client_plan_summary() {
        check_ajax_referer('qr_generate_nonce', 'security');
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

        ob_start();
        ?>
        <table class="qr-erp-table" style="width:100%; text-align:left;">
            <thead>
                <tr>
                    <th>Plan Name</th>
                    <th>Date of Activation</th>
                    <th>Allocated QRs</th>
                    <th>Active QRs</th>
                    <th>Suspended QRs</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($plans)): ?>
                    <tr><td colspan="5">No active plans found for this client.</td></tr>
                <?php else: foreach($plans as $p): ?>
                <tr>
                    <td><strong><?php echo esc_html($p->plan_name); ?></strong></td>
                    <td><?php echo $p->start_date ? date('Y-m-d', strtotime($p->start_date)) : '-'; ?></td>
                    <td><a href="#" class="view-client-qr-details" data-client-id="<?php echo $client_id; ?>" data-plan-id="<?php echo $p->plan_id; ?>" data-filter="allocated" style="font-weight:bold; font-size:16px;"><?php echo intval($p->total_allocated); ?></a></td>
                    <td><a href="#" class="view-client-qr-details" data-client-id="<?php echo $client_id; ?>" data-plan-id="<?php echo $p->plan_id; ?>" data-filter="activated" style="font-weight:bold; font-size:16px; color:#22543d;"><?php echo intval($p->total_activated); ?></a></td>
                    <td><a href="#" class="view-client-qr-details" data-client-id="<?php echo $client_id; ?>" data-plan-id="<?php echo $p->plan_id; ?>" data-filter="suspended" style="font-weight:bold; font-size:16px; color:#742a2a;"><?php echo intval($p->total_suspended); ?></a></td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
        <?php
        $html = ob_get_clean();
        wp_send_json_success(['html' => $html]);
    }

    public function handle_get_client_qr_details() {
        check_ajax_referer('qr_generate_nonce', 'security');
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

        ob_start();
        ?>
        <table class="qr-erp-table" style="width:100%; text-align:left; font-size:13px;">
            <thead>
                <tr>
                    <th>QR Image</th>
                    <th>QR URL</th>
                    <th>Status</th>
                    <th>Plan Name</th>
                    <th>Customer (ID)</th>
                    <th>Activated Date</th>
                    <th>Expected Suspension</th>
                    <th>Days Left</th>
                    <th>Actual Suspension</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($qrs)): ?>
                    <tr><td colspan="9">No QR codes found.</td></tr>
                <?php else: foreach($qrs as $q): 
                    $qr_url = site_url('/qr/' . $q->unique_id);
                    $qr_img_src = 'https://api.qrserver.com/v1/create-qr-code/?size=60x60&data=' . urlencode($qr_url);
                    
                    $activated_date = $q->date_activated && $q->date_activated !== '0000-00-00 00:00:00' ? date('Y-m-d', strtotime($q->date_activated)) : '-';
                    $suspended_date = $q->date_deactivated && $q->date_deactivated !== '0000-00-00 00:00:00' ? date('Y-m-d', strtotime($q->date_deactivated)) : '-';
                    
                    $expected_date = '-';
                    if ($q->date_activated && $q->duration_days) {
                        $expected_date = date('Y-m-d', strtotime($q->date_activated . ' + ' . intval($q->duration_days) . ' days'));
                    }

                    if ($q->status === 'activated') {
                        $status_html = '<span style="color:#22543d; background:#c6f6d5; padding:2px 8px; border-radius:10px; font-weight:bold;">Active</span>';
                    } else if ($q->status === 'deactivated') {
                        $status_html = '<span style="color:#742a2a; background:#fed7d7; padding:2px 8px; border-radius:10px; font-weight:bold;">Suspended</span>';
                    } else {
                        $status_html = '<span style="color:#7b341e; background:#feebc8; padding:2px 8px; border-radius:10px; font-weight:bold;">Generated</span>';
                    }
                ?>
                <tr>
                    <td><img src="<?php echo esc_url($qr_img_src); ?>" width="60" height="60" style="border:1px solid #ccc; padding:2px;" /></td>
                    <td><a href="<?php echo esc_url($qr_url); ?>" target="_blank" style="font-family:monospace;"><?php echo esc_html($q->unique_id); ?></a></td>
                    <td><?php echo $status_html; ?></td>
                    <td><?php echo esc_html($q->plan_name ?: '-'); ?></td>
                    <td>
                        <?php if($q->customer_id): ?>
                            <strong><?php echo esc_html($q->customer_name); ?></strong><br>
                            <span style="color:#777;">(ID: <?php echo esc_html($q->customer_id); ?>)</span>
                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </td>
                    <td><?php echo $activated_date; ?></td>
                    <td><?php echo $expected_date; ?></td>
                    <td><?php
                        if ($expected_date !== '-') {
                            $days_left = ceil((strtotime($expected_date) - time()) / 86400);
                            if ($days_left < 0) $days_left = 0;
                            echo "<span style='color:" . ($days_left < 7 ? "red" : "green") . "; font-weight:bold;'>$days_left</span>";
                        } else {
                            echo "-";
                        }
                    ?></td>
                    <td><?php echo $suspended_date; ?></td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
        <?php
        $html = ob_get_clean();
        wp_send_json_success(['html' => $html]);
    }
}
EOT;

    file_put_contents($file, $content . "\n" . $functions);
    echo "Fixed everything perfectly.\n";
} else {
    echo "Function not found.\n";
}
