<?php
if ( ! defined( 'ABSPATH' ) ) exit;
global $wpdb;

$query = "
    SELECT 
        u.ID as customer_id, 
        u.display_name as name, 
        u.user_email as email, 
        u.user_registered as date_of_registration,
        m1.meta_value as primary_mobile,
        m2.meta_value as status,
        c.client_name, 
        p.plan_name,
        (SELECT COUNT(qr_id) FROM wp_qr_codes WHERE customer_id = u.ID) as total_qrs
    FROM {$wpdb->users} u
    INNER JOIN {$wpdb->usermeta} r ON (u.ID = r.user_id AND r.meta_key = '{$wpdb->prefix}capabilities' AND r.meta_value LIKE '%qr_customer%')
    LEFT JOIN {$wpdb->usermeta} m1 ON (u.ID = m1.user_id AND m1.meta_key = 'qr_primary_mobile')
    LEFT JOIN {$wpdb->usermeta} m2 ON (u.ID = m2.user_id AND m2.meta_key = 'qr_customer_status')
    LEFT JOIN {$wpdb->usermeta} m3 ON (u.ID = m3.user_id AND m3.meta_key = 'qr_client_id')
    LEFT JOIN {$wpdb->usermeta} m4 ON (u.ID = m4.user_id AND m4.meta_key = 'qr_client_plan_id')
    LEFT JOIN wp_clients c ON CAST(m3.meta_value AS UNSIGNED) = c.client_id
    LEFT JOIN wp_client_plans cp ON CAST(m4.meta_value AS UNSIGNED) = cp.client_plan_id
    LEFT JOIN wp_plans p ON cp.plan_id = p.plan_id
    ORDER BY u.ID DESC
    LIMIT 500
";
$customers = $wpdb->get_results( $query );
?>
<div class="wrap qr-erp-wrap">
    <div class="qr-page-header"><h1>Registered Customers</h1><a href="<?php echo esc_url(qr_erp_get_url("customers", ["action"=>"add"])); ?>" class="button button-primary">Add New Customer</a></div>
    <div class="qr-erp-card">
        <table class="qr-erp-table">
            <thead>
                <tr>
                    <th>Action</th>
                    <th>Status</th>
                    <th>Customer Name</th>
                    <th>Mobile</th>
                    <th>Email</th>
                    <th>Associated Client</th>
                    <th>Client Plan</th>
                    <th>Active QRs</th>
                    <th>Reg. Date</th>
                </tr>
            </thead>
            <tbody>
                <?php if ( empty($customers) ) : ?>
                    <tr><td colspan="9">No customers registered yet.</td></tr>
                <?php else : ?>
                    <?php foreach ( $customers as $cust ) : ?>
                        <tr>
                            <td>
                                <a href="<?php echo esc_url(qr_erp_get_url("customers", ["action"=>"view", "id"=>$cust->customer_id])); ?>" class="button" style="margin-right: 5px;">View</a>
                                <a href="<?php echo esc_url(qr_erp_get_url("customers", ["action"=>"edit", "id"=>$cust->customer_id])); ?>" class="button" style="margin-right: 5px;">Edit</a>
                                <?php if ( $cust->status === 'active' ) : ?>
                                    <button class="button qr-toggle-cust-btn" data-id="<?php echo $cust->customer_id; ?>" data-status="suspended" style="color:#b32d2e; border-color:#b32d2e;">Suspend</button>
                                <?php else : ?>
                                    <button class="button qr-toggle-cust-btn" data-id="<?php echo $cust->customer_id; ?>" data-status="active" style="color:#007cba; border-color:#007cba;">Reactivate</button>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="qr-erp-badge badge-<?php echo esc_attr( $cust->status == 'suspended' ? 'inactive' : $cust->status ); ?>">
                                    <?php echo ucfirst( esc_html( $cust->status ) ); ?>
                                </span>
                            </td>
                            <td>
                                <a href="<?php echo esc_url(qr_erp_get_url("customers", ["action"=>"view", "id"=>$cust->customer_id])); ?>" style="font-weight:bold; text-decoration:none;">
                                    <?php echo esc_html( $cust->name ); ?>
                                </a>
                            </td>
                            <td><?php echo esc_html( $cust->primary_mobile ); ?></td>
                            <td><?php echo esc_html( $cust->email ?: '-' ); ?></td>
                            <td><?php echo esc_html( $cust->client_name ); ?></td>
                            <td><?php echo esc_html( $cust->plan_name ?: 'None' ); ?></td>
                            <td><span class="qr-erp-badge badge-activated"><?php echo absint( $cust->total_qrs ); ?></span></td>
                            <td><?php echo date( 'M j, Y', strtotime( $cust->date_of_registration ) ); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>


