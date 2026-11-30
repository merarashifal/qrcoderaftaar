<?php
if ( ! defined( 'ABSPATH' ) ) exit;
global $wpdb;

$customer_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ( !$customer_id ) {
    echo '<div class="wrap"><h1>Invalid Customer ID</h1></div>';
    return;
}

$user = get_userdata($customer_id);
if (!$user) {
    echo '<div class="wrap"><h1>Customer not found</h1></div>';
    return;
}

// Get customer meta
$primary_mobile = get_user_meta($customer_id, 'qr_primary_mobile', true);
$status = get_user_meta($customer_id, 'qr_customer_status', true) ?: 'active';
$client_id = get_user_meta($customer_id, 'qr_client_id', true);

$client_name = 'N/A';
if ($client_id) {
    $client = $wpdb->get_row($wpdb->prepare("SELECT client_name FROM wp_clients WHERE client_id = %d", $client_id));
    if ($client) {
        $client_name = $client->client_name;
    }
}

// Fetch all QRs for this customer
$qrs = $wpdb->get_results($wpdb->prepare("
    SELECT q.qr_id, q.unique_id, q.date_activated, q.date_deactivated, q.status, p.plan_name, p.duration_days
    FROM wp_qr_codes q
    LEFT JOIN wp_plans p ON q.plan_id = p.plan_id
    WHERE q.customer_id = %d
    ORDER BY q.qr_id DESC
", $customer_id));

?>
<div class="wrap qr-erp-wrap">
    <div style="display:flex; justify-content:space-between; align-items:center;">
        <h1 class="wp-heading-inline">
            <a href="<?php echo esc_url(qr_erp_get_url('customers')); ?>" class="page-title-action" style="margin-left:0; margin-right:15px;">&larr; Back to Customers</a>
            Customer Profile: <span style="color:#007cba;"><?php echo esc_html($user->display_name); ?></span>
        </h1>
        <div>
            <a href="<?php echo esc_url(qr_erp_get_url("customers", ["action"=>"edit", "id"=>$customer_id])); ?>" class="button button-primary">Edit Customer</a>
        </div>
    </div>
    
    <div style="display:flex; gap:20px; margin-top:20px;">
        
        <!-- Left Column: Customer Info -->
        <div style="flex: 0 0 300px;">
            <div class="qr-erp-card">
                <h3 style="margin-top:0; border-bottom:1px solid #ddd; padding-bottom:10px;">Details</h3>
                <p><strong>Status:</strong> 
                    <?php if ($status === 'active'): ?>
                        <span style="color:#22543d; background:#c6f6d5; padding:2px 8px; border-radius:10px; font-size:11px; font-weight:bold;">Active</span>
                    <?php else: ?>
                        <span style="color:#742a2a; background:#fed7d7; padding:2px 8px; border-radius:10px; font-size:11px; font-weight:bold;">Suspended</span>
                    <?php endif; ?>
                </p>
                <p><strong>Name:</strong> <?php echo esc_html($user->display_name); ?></p>
                <p><strong>Mobile (Login):</strong> <?php echo esc_html($user->user_login); ?></p>
                <p><strong>Primary Mobile:</strong> <?php echo esc_html($primary_mobile ?: '-'); ?></p>
                <p><strong>Email:</strong> <?php echo esc_html($user->user_email ?: '-'); ?></p>
                <p><strong>Associated Client:</strong> <?php echo esc_html($client_name); ?></p>
                <p><strong>Registration Date:</strong> <?php echo date('Y-m-d', strtotime($user->user_registered)); ?></p>
            </div>
        </div>
        
        <!-- Right Column: QR Codes -->
        <div style="flex: 1;">
            <div class="qr-erp-card">
                <h3 style="margin-top:0; border-bottom:1px solid #ddd; padding-bottom:10px;">Associated QR Codes</h3>
                <table class="qr-erp-table" style="width:100%; text-align:left;">
                    <thead>
                        <tr>
                            <th>Code Number</th>
                            <th>Plan Name</th>
                            <th>Status</th>
                            <th>Activation Date</th>
                            <th>Expected Suspension Date</th>
                            <th>Actual Suspension Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($qrs)): ?>
                            <tr><td colspan="6">No QR codes associated with this customer.</td></tr>
                        <?php else: foreach($qrs as $q): 
                            
                            $activated_date = $q->date_activated ? date('Y-m-d', strtotime($q->date_activated)) : '-';
                            $suspended_date = $q->date_deactivated ? date('Y-m-d', strtotime($q->date_deactivated)) : '-';
                            $expected_date = '-';

                            if ($q->date_activated && $q->duration_days) {
                                $expected_date = date('Y-m-d', strtotime($q->date_activated . ' + ' . intval($q->duration_days) . ' days'));
                            }

                            if ($q->status === 'activated') {
                                $status_html = '<span style="color:#22543d; font-weight:bold; background:#c6f6d5; padding:2px 8px; border-radius:10px; font-size:11px;">Active</span>';
                            } else if ($q->status === 'deactivated') {
                                $status_html = '<span style="color:#742a2a; font-weight:bold; background:#fed7d7; padding:2px 8px; border-radius:10px; font-size:11px;">Suspended</span>';
                            } else {
                                $status_html = '<span style="color:#7b341e; font-weight:bold; background:#feebc8; padding:2px 8px; border-radius:10px; font-size:11px;">Generated</span>';
                            }
                        ?>
                        <tr>
                            <td><?php echo esc_html($q->unique_id); ?></td>
                            <td><?php echo esc_html($q->plan_name ?: 'N/A'); ?></td>
                            <td><?php echo $status_html; ?></td>
                            <td><?php echo $activated_date; ?></td>
                            <td><?php echo $expected_date; ?></td>
                            <td><?php echo $suspended_date; ?></td>
                        </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
    </div>
</div>
