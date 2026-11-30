<?php
if ( ! defined( 'ABSPATH' ) ) exit;
global $wpdb;

// Query to get QR codes with joined client and plan data
$query = "
    SELECT q.unique_id, q.status, q.date_created, q.date_activated, q.inventory_type, q.inventory_model, q.qr_code_file_url,
           c.client_name, p.plan_name, cu.display_name as customer_name
    FROM wp_qr_codes q
    LEFT JOIN wp_clients c ON q.client_id = c.client_id
    LEFT JOIN wp_plans p ON q.plan_id = p.plan_id
    LEFT JOIN {$wpdb->users} cu ON q.customer_id = cu.ID
    ORDER BY q.qr_id DESC
    LIMIT 500
";
$qrs = $wpdb->get_results( $query );
?>
<div class="wrap qr-erp-wrap">
    <h1>All QR Codes</h1>
    <div class="qr-erp-card">
        <table class="qr-erp-table">
            <thead>
                <tr>
                    <th>Action</th>
                    <th>Unique ID</th>
                    <th>Client</th>
                    <th>Plan</th>
                    <th>Status</th>
                    <th>Customer</th>
                    <th>Inventory Item</th>
                    <th>Date Created</th>
                </tr>
            </thead>
            <tbody>
                <?php if ( empty($qrs) ) : ?>
                    <tr><td colspan="8">No QR codes found.</td></tr>
                <?php else : ?>
                    <?php foreach ( $qrs as $qr ) : ?>
                        <tr>
                            <td>
                                <button type="button" class="button qr-view-btn" data-url="<?php echo esc_url( $qr->qr_code_file_url ); ?>">View QR</button>
                            </td>
                            <td><strong><?php echo esc_html( $qr->unique_id ); ?></strong></td>
                            <td><?php echo esc_html( $qr->client_name ); ?></td>
                            <td><?php echo esc_html( $qr->plan_name ?: 'N/A' ); ?></td>
                            <td>
                                <span class="qr-erp-badge badge-<?php echo esc_attr( $qr->status ); ?>">
                                    <?php echo ucfirst( esc_html( $qr->status ) ); ?>
                                </span>
                            </td>
                            <td><?php echo esc_html( $qr->customer_name ?: '-' ); ?></td>
                            <td>
                                <?php 
                                if ( $qr->inventory_model ) {
                                    echo esc_html( $qr->inventory_type . ' - ' . $qr->inventory_model );
                                } else {
                                    echo '-';
                                }
                                ?>
                            </td>
                            <td><?php echo date( 'M j, Y', strtotime( $qr->date_created ) ); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Background -->
<div id="qr-modal-overlay" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.6); z-index:99998;"></div>

<!-- Modal Box -->
<div id="qr-modal" style="display:none; position:fixed; top:50%; left:50%; transform:translate(-50%, -50%); background:#fff; padding:30px; border-radius:8px; z-index:99999; text-align:center; box-shadow:0 10px 25px rgba(0,0,0,0.3);">
    <h2 style="margin-top:0;">QR Code Image</h2>
    <img id="qr-modal-img" src="" alt="QR Code" style="max-width:300px; height:auto; border:1px solid #ccc; padding:10px; border-radius:4px;" />
    <br><br>
    <button type="button" class="button button-primary" id="qr-modal-close">Close</button>
</div>

<script>
jQuery(document).ready(function($) {
    $('.qr-view-btn').on('click', function() {
        var qrUrl = $(this).data('url');
        $('#qr-modal-img').attr('src', qrUrl);
        $('#qr-modal-overlay, #qr-modal').fadeIn(200);
    });

    $('#qr-modal-close, #qr-modal-overlay').on('click', function() {
        $('#qr-modal-overlay, #qr-modal').fadeOut(200);
    });
});
</script>
