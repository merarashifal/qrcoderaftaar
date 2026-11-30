<?php
if ( ! defined( 'ABSPATH' ) ) exit;

$search = isset( $_GET['s'] ) ? sanitize_text_field( $_GET['s'] ) : '';
$plans  = QR_Project_Plans::get_all_plans( $search );
?>
<div class="wrap qr-wrap">
    <div class="qr-header">
        <h1 class="wp-heading-inline">Subscription Plans</h1>
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=qr-project-plans&action=add' ) ); ?>" class="page-title-action">Add New Plan</a>
    </div>

    <hr class="wp-header-end">

    <div class="qr-filter-bar">
        <form method="get" action="">
            <input type="hidden" name="page" value="qr-project-plans">
            <input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="Search plans by name or code...">
            <button type="submit" class="button button-secondary">Search</button>
            <?php if ( ! empty( $search ) ) : ?>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=qr-project-plans' ) ); ?>" class="button button-link">Clear</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="qr-card">
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th style="width: 80px;">Plan ID</th>
                    <th>Plan Name</th>
                    <th>Plan Code</th>
                    <th>Price (INR)</th>
                    <th>Validity (Days)</th>
                    <th>Bundle Qty</th>
                    <th>Mapped Clients</th>
                    <th>Status</th>
                    <th style="width: 200px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ( empty( $plans ) ) : ?>
                    <tr>
                        <td colspan="9" style="text-align: center; padding: 20px;">No plans found. <a href="<?php echo esc_url( admin_url( 'admin.php?page=qr-project-plans&action=add' ) ); ?>">Create your first plan</a>.</td>
                    </tr>
                <?php else : ?>
                    <?php foreach ( $plans as $plan ) : ?>
                        <tr>
                            <td>#<?php echo esc_html( $plan->plan_id ); ?></td>
                            <td><strong><?php echo esc_html( $plan->plan_name ); ?></strong></td>
                            <td><code><?php echo esc_html( $plan->plan_code ); ?></code></td>
                            <td>₹<?php echo number_format( $plan->price_inr, 2 ); ?></td>
                            <td><?php echo esc_html( $plan->duration_days ); ?> Days</td>
                            <td><strong><?php echo esc_html( $plan->bundle_quantity ?? 1 ); ?></strong> QR(s)</td>
                            <td><span class="qr-badge badge-info"><?php echo esc_html( $plan->assigned_clients ); ?> Client(s)</span></td>
                            <td>
                                <?php if ( $plan->is_active ) : ?>
                                    <span class="qr-badge badge-active">Active</span>
                                <?php else : ?>
                                    <span class="qr-badge badge-suspended">Suspended</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="<?php echo esc_url( admin_url( 'admin.php?page=qr-project-plans&action=edit&id=' . $plan->plan_id ) ); ?>" class="button button-small button-secondary">Edit</a>
                                <?php if ( $plan->is_active ) : ?>
                                    <button class="button button-small qr-toggle-plan-btn" data-id="<?php echo $plan->plan_id; ?>" data-status="0">Suspend</button>
                                <?php else : ?>
                                    <button class="button button-small qr-toggle-plan-btn" data-id="<?php echo $plan->plan_id; ?>" data-status="1">Activate</button>
                                <?php endif; ?>
                                <button class="button button-small button-link-delete qr-delete-plan-btn" data-id="<?php echo $plan->plan_id; ?>" data-name="<?php echo esc_attr( $plan->plan_name ); ?>">Delete</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
