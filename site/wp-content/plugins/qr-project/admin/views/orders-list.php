<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! current_user_can( 'manage_options' ) ) {
    wp_die( __( 'You do not have sufficient permissions to access this page.' ) );
}

global $wpdb;
$table_orders = $wpdb->prefix . 'qr_orders';
$table_plans  = $wpdb->prefix . 'plans';

$sql = "SELECT o.*, p.plan_name, p.plan_code 
        FROM {$table_orders} o 
        LEFT JOIN {$table_plans} p ON o.plan_id = p.plan_id 
        ORDER BY o.order_id DESC";
$orders = $wpdb->get_results( $sql );
?>
<div class="wrap qr-admin-wrap">
    <h1 class="wp-heading-inline">Online Store Orders & Transactions</h1>
    <a href="<?php echo esc_url( home_url( '/buy-now/' ) ); ?>" target="_blank" class="page-title-action">View Storefront (/buy-now/) ↗</a>
    <hr class="wp-header-end">

    <div style="margin-top: 15px; margin-bottom: 20px;">
        <p style="color: #64748b;">
            All direct customer orders placed through the public storefront. 
            All offerings are associated with Store Client ID <strong><?php echo intval( QR_Project_Payment::get_store_client_id() ); ?></strong>. 
            QR sets are automatically generated and activated upon successful payment.
        </p>
    </div>

    <table class="wp-list-table widefat fixed striped">
        <thead>
            <tr>
                <th style="width: 130px;">Order #</th>
                <th>Customer</th>
                <th>Plan & Pack</th>
                <th style="width: 90px;">Amount</th>
                <th style="width: 110px;">Payment</th>
                <th style="width: 100px;">Method</th>
                <th style="width: 100px;">Set Code</th>
                <th>Generated QRs</th>
                <th style="width: 140px;">Order Date</th>
            </tr>
        </thead>
        <tbody>
            <?php if ( ! empty( $orders ) ) : ?>
                <?php foreach ( $orders as $ord ) : 
                    $qr_ids = ! empty( $ord->qr_ids ) ? json_decode( $ord->qr_ids, true ) : array();
                    $qr_count = is_array( $qr_ids ) ? count( $qr_ids ) : 0;
                ?>
                    <tr>
                        <td>
                            <strong><?php echo esc_html( $ord->order_number ); ?></strong>
                            <?php if ( ! empty( $ord->gateway_payment_id ) ) : ?>
                                <div style="font-size: 11px; color: #64748b;">Ref: <?php echo esc_html( $ord->gateway_payment_id ); ?></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <strong><?php echo esc_html( $ord->billing_name ); ?></strong>
                            <div style="font-size: 12px; color: #64748b;"><?php echo esc_html( $ord->billing_email ); ?></div>
                            <div style="font-size: 12px; color: #64748b;">📞 <?php echo esc_html( $ord->billing_phone ); ?></div>
                        </td>
                        <td>
                            <strong><?php echo esc_html( $ord->plan_name ?: 'Plan #' . $ord->plan_id ); ?></strong>
                            <div style="font-size: 12px; color: #64748b;">Bundle: <?php echo intval( $ord->bundle_quantity ); ?> QR(s)</div>
                        </td>
                        <td>
                            <strong style="color: #0f172a;">₹<?php echo number_format( $ord->total_amount, 2 ); ?></strong>
                        </td>
                        <td>
                            <?php if ( $ord->payment_status === 'paid' ) : ?>
                                <span style="background: #ecfdf5; color: #059669; border: 1px solid #a7f3d0; padding: 3px 8px; border-radius: 4px; font-weight: 700; font-size: 11px;">PAID</span>
                            <?php elseif ( $ord->payment_status === 'pending' ) : ?>
                                <span style="background: #fffbeb; color: #d97706; border: 1px solid #fde68a; padding: 3px 8px; border-radius: 4px; font-weight: 700; font-size: 11px;">PENDING</span>
                            <?php else : ?>
                                <span style="background: #fff1f2; color: #e11d48; border: 1px solid #fecdd3; padding: 3px 8px; border-radius: 4px; font-weight: 700; font-size: 11px;"><?php echo strtoupper( esc_html( $ord->payment_status ) ); ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php echo esc_html( $ord->payment_method ?: 'Simulated' ); ?>
                        </td>
                        <td>
                            <?php if ( ! empty( $ord->set_code ) ) : ?>
                                <span style="background: #eff6ff; color: #2563eb; border: 1px solid #bfdbfe; padding: 2px 6px; border-radius: 4px; font-weight: 700; font-family: monospace;">
                                    <?php echo esc_html( $ord->set_code ); ?>
                                </span>
                            <?php else : ?>
                                <span style="color: #94a3b8;">—</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ( $qr_count > 0 ) : ?>
                                <span style="color: #059669; font-weight: 600;">✓ <?php echo $qr_count; ?> QR(s) Activated</span>
                                <div style="font-size: 11px;">
                                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=qr-project-all-qrcodes&search=' . urlencode( $ord->set_code ) ) ); ?>" target="_blank">
                                        View in QR Registry ↗
                                    </a>
                                </div>
                            <?php else : ?>
                                <span style="color: #94a3b8;">None</span>
                            <?php endif; ?>
                        </td>
                        <td style="font-size: 12px; color: #64748b;">
                            <?php echo esc_html( date_i18n( 'M j, Y g:i A', strtotime( $ord->created_at ) ) ); ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else : ?>
                <tr>
                    <td colspan="9" style="text-align: center; padding: 30px; color: #64748b;">
                        No online orders found yet. Visit the <a href="<?php echo esc_url( home_url( '/buy-now/' ) ); ?>" target="_blank">Buy Now storefront</a> to test ordering!
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
