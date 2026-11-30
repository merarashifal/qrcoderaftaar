<?php
if ( ! defined( 'ABSPATH' ) ) exit;
global $wpdb;

$query = "
    SELECT p.plan_id, p.plan_name, p.plan_code, p.price_inr, p.duration_days, p.is_active,
           (SELECT COUNT(client_plan_id) FROM wp_client_plans WHERE plan_id = p.plan_id) as total_clients,
           (SELECT COUNT(qr_id) FROM wp_qr_codes WHERE plan_id = p.plan_id) as total_qrs,
           (SELECT COUNT(qr_id) FROM wp_qr_codes WHERE plan_id = p.plan_id AND status = 'activated') as active_qrs
    FROM wp_plans p
    ORDER BY p.plan_name ASC
";
$plans = $wpdb->get_results( $query );
?>
<div class="wrap qr-erp-wrap">
    <div class="qr-page-header"><h1>Subscription Plans</h1><a href="<?php echo esc_url(qr_erp_get_url("plans", ["action"=>"add"])); ?>" class="button button-primary">Add New Plan</a></div>
    <div class="qr-erp-card">
        <table class="qr-erp-table">
            <thead>
                <tr>
                    <th>Action</th>
                    <th>Plan Name</th>
                    <th>Code</th>
                    <th>Price (INR)</th>
                    <th>Duration (Days)</th>
                    <th>Status</th>
                    <th>Clients Using</th>
                    <th>Total QRs</th>
                    <th>Total Active QRs</th>
                </tr>
            </thead>
            <tbody>
                <?php if ( empty($plans) ) : ?>
                    <tr><td colspan="9">No plans found.</td></tr>
                <?php else : ?>
                    <?php foreach ( $plans as $plan ) : ?>
                        <tr>
                            <td>
                                <a href="<?php echo esc_url(qr_erp_get_url("plans", ["action"=>"edit", "id"=>$plan->plan_id])); ?>" class="button" style="margin-right: 5px;">Edit</a>
                                <?php if ( $plan->is_active ) : ?>
                                    <?php if ( $plan->active_qrs > 0 ) : ?>
                                        <button class="button" disabled style="opacity:0.5; cursor:not-allowed;" title="Cannot suspend: Active QRs exist">Suspend</button>
                                    <?php else : ?>
                                        <button class="button qr-toggle-plan-btn" data-id="<?php echo $plan->plan_id; ?>" data-status="0" style="color:#b32d2e; border-color:#b32d2e;">Suspend</button>
                                    <?php endif; ?>
                                <?php else : ?>
                                    <button class="button qr-toggle-plan-btn" data-id="<?php echo $plan->plan_id; ?>" data-status="1" style="color:#007cba; border-color:#007cba;">Reactivate</button>
                                <?php endif; ?>
                            </td>
                            <td><strong><?php echo esc_html( $plan->plan_name ); ?></strong></td>
                            <td><?php echo esc_html( $plan->plan_code ); ?></td>
                            <td><?php echo absint( $plan->price_inr ); ?></td>
                            <td><?php echo absint( $plan->duration_days ); ?></td>
                            <td>
                                <span class="qr-erp-badge badge-<?php echo esc_attr( $plan->is_active ? 'active' : 'inactive' ); ?>">
                                    <?php echo $plan->is_active ? 'Active' : 'Suspended'; ?>
                                </span>
                            </td>
                            <td><?php echo absint( $plan->total_clients ); ?></td>
                            <td><?php echo absint( $plan->total_qrs ); ?></td>
                            <td>
                                <?php if ( $plan->active_qrs > 0 ) : ?>
                                    <a href="<?php echo esc_url(qr_erp_get_url("plans", ["action"=>"report", "id"=>$plan->plan_id])); ?>" style="color:#46b450; font-weight:bold; text-decoration:underline;">
                                        <?php echo absint( $plan->active_qrs ); ?>
                                    </a>
                                <?php else : ?>
                                    <strong style="color:#718096;"><?php echo absint( $plan->active_qrs ); ?></strong>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>


