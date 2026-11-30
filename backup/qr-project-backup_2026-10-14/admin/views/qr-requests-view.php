<?php
if ( ! defined( 'ABSPATH' ) ) exit;

global $wpdb;
$table_requests = $wpdb->prefix . 'qr_requests';
$table_plans    = $wpdb->prefix . 'plans';
$table_users    = $wpdb->users;

$status_filter = isset( $_GET['status'] ) ? sanitize_text_field( $_GET['status'] ) : '';

$where = "1=1";
$params = array();

if ( ! empty( $status_filter ) ) {
    $where .= " AND r.status = %s";
    $params[] = $status_filter;
}

$sql = "SELECT r.*, p.plan_name, p.bundle_quantity, p.duration_days, u.display_name AS client_name, u.user_email AS client_email 
        FROM {$table_requests} r 
        LEFT JOIN {$table_plans} p ON r.plan_id = p.plan_id 
        LEFT JOIN {$table_users} u ON r.client_id = u.ID 
        WHERE {$where} 
        ORDER BY r.request_id DESC";

$requests = ! empty( $params ) ? $wpdb->get_results( $wpdb->prepare( $sql, $params ) ) : $wpdb->get_results( $sql );
?>
<div class="wrap qr-wrap">
    <div class="qr-header">
        <h1 class="wp-heading-inline">Client QR Code Requests</h1>
        <p class="description">Review, approve, and fulfill QR code batch requests submitted by business clients from their Client Portal.</p>
    </div>

    <hr class="wp-header-end">

    <!-- Filter Bar -->
    <div style="background:#fff; padding:12px 18px; border:1px solid #c3c4c7; border-radius:4px; margin:15px 0; display:flex; gap:15px; align-items:center;">
        <span style="font-weight:600; font-size:13px;">Filter by Status:</span>
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=qr-project-requests' ) ); ?>" class="button <?php echo empty( $status_filter ) ? 'button-primary' : ''; ?>">All Requests</a>
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=qr-project-requests&status=pending' ) ); ?>" class="button <?php echo $status_filter === 'pending' ? 'button-primary' : ''; ?>">⏳ Pending</a>
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=qr-project-requests&status=approved' ) ); ?>" class="button <?php echo $status_filter === 'approved' ? 'button-primary' : ''; ?>">✓ Approved</a>
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=qr-project-requests&status=completed' ) ); ?>" class="button <?php echo $status_filter === 'completed' ? 'button-primary' : ''; ?>">✓ Completed</a>
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=qr-project-requests&status=rejected' ) ); ?>" class="button <?php echo $status_filter === 'rejected' ? 'button-primary' : ''; ?>">✕ Rejected</a>
    </div>

    <table class="wp-list-table widefat fixed striped">
        <thead>
            <tr>
                <th style="width:75px;">ID</th>
                <th>Client Name & Email</th>
                <th>Requested Plan</th>
                <th style="width:110px;">Quantity</th>
                <th>Total QRs</th>
                <th>Client Notes</th>
                <th style="width:110px;">Status</th>
                <th>Submitted Date</th>
                <th>Admin Remarks</th>
                <th style="width:190px;">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if ( empty( $requests ) ) : ?>
                <tr>
                    <td colspan="10" style="text-align:center; padding:30px; color:#666;">No QR requests found matching criteria.</td>
                </tr>
            <?php else : ?>
                <?php foreach ( $requests as $req ) : 
                    $total_qrs_generated = intval( $req->quantity ) * ( 1 + intval( $req->bundle_quantity ) );
                ?>
                    <tr>
                        <td><strong>#REQ-<?php echo esc_html( $req->request_id ); ?></strong></td>
                        <td>
                            <strong><?php echo esc_html( $req->client_name ); ?></strong>
                            <br><small style="color:#666;"><?php echo esc_html( $req->client_email ); ?></small>
                        </td>
                        <td>
                            <strong><?php echo esc_html( $req->plan_name ); ?></strong>
                            <br><small style="color:#666;">📦 <?php echo intval( $req->bundle_quantity ); ?> Item QRs / Pack</small>
                        </td>
                        <td><span style="font-size:13px; font-weight:700; color:#007cba;"><?php echo intval( $req->quantity ); ?> Pack(s)</span></td>
                        <td><small><?php echo $total_qrs_generated; ?> total QRs</small></td>
                        <td><?php echo esc_html( $req->notes ? $req->notes : '—' ); ?></td>
                        <td>
                            <?php if ( $req->status === 'completed' ) : ?>
                                <span class="badge" style="background:#e6f4ea; color:#137333; padding:3px 8px; border-radius:3px; font-weight:700;">✓ Completed</span>
                            <?php elseif ( $req->status === 'approved' ) : ?>
                                <span class="badge" style="background:#e7f3fe; color:#0b5ed7; padding:3px 8px; border-radius:3px; font-weight:700;">✓ Approved</span>
                            <?php elseif ( $req->status === 'rejected' ) : ?>
                                <span class="badge" style="background:#fce8e6; color:#c5221f; padding:3px 8px; border-radius:3px; font-weight:700;">✕ Rejected</span>
                            <?php else : ?>
                                <span class="badge" style="background:#fef7e0; color:#b06000; padding:3px 8px; border-radius:3px; font-weight:700;">⏳ Pending</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo date( 'd M Y, h:i A', strtotime( $req->created_at ) ); ?></td>
                        <td><?php echo esc_html( $req->admin_remarks ? $req->admin_remarks : '—' ); ?></td>
                        <td>
                            <?php if ( $req->status !== 'completed' ) : ?>
                                <a href="<?php echo esc_url( admin_url( 'admin.php?page=qr-project-generator&pre_client=' . $req->client_id . '&pre_plan=' . $req->plan_id . '&pre_qty=' . $req->quantity ) ); ?>" class="button button-primary button-small" title="Generate QRs for this request">
                                    ⚡ Generate QRs
                                </a>
                            <?php endif; ?>
                            <button type="button" class="button button-secondary button-small" onclick="openAdminReviewModal(<?php echo $req->request_id; ?>, '<?php echo esc_js( $req->status ); ?>', '<?php echo esc_js( $req->admin_remarks ); ?>')">
                                Review
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Admin Review Modal -->
<div id="admin-review-modal" style="display:none; position:fixed; z-index:99999; top:0; left:0; width:100vw; height:100vh; background:rgba(0,0,0,0.6); align-items:center; justify-content:center;">
    <div style="background:#fff; width:100%; max-width:480px; border-radius:8px; padding:25px; box-shadow:0 10px 25px rgba(0,0,0,0.3);">
        <h3 style="margin-top:0;" id="review-modal-title">Review Client QR Request</h3>

        <form id="admin-update-request-form">
            <input type="hidden" id="review_request_id" name="request_id" value="">

            <div style="margin-bottom:15px;">
                <label style="display:block; font-weight:600; margin-bottom:5px;">Change Status:</label>
                <select id="review_status" name="status" class="regular-text" style="width:100%;">
                    <option value="pending">⏳ Pending Review</option>
                    <option value="approved">✓ Approved</option>
                    <option value="completed">✓ Completed (QRs Generated)</option>
                    <option value="rejected">✕ Rejected</option>
                </select>
            </div>

            <div style="margin-bottom:20px;">
                <label style="display:block; font-weight:600; margin-bottom:5px;">Admin Remarks / Feedback to Client:</label>
                <textarea id="review_remarks" name="remarks" rows="3" class="regular-text" style="width:100%;" placeholder="e.g. Batch generated and dispatched / please renew subscription..."></textarea>
            </div>

            <div style="display:flex; justify-content:flex-end; gap:10px;">
                <button type="button" class="button button-secondary" onclick="closeAdminReviewModal()">Cancel</button>
                <button type="submit" class="button button-primary" id="btn-save-request-review">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
function openAdminReviewModal(reqId, currentStatus, currentRemarks) {
    document.getElementById('review_request_id').value = reqId;
    document.getElementById('review_status').value = currentStatus;
    document.getElementById('review_remarks').value = currentRemarks;
    document.getElementById('review-modal-title').innerText = 'Review Request #REQ-' + reqId;
    var modal = document.getElementById('admin-review-modal');
    modal.style.display = 'flex';
}

function closeAdminReviewModal() {
    var modal = document.getElementById('admin-review-modal');
    modal.style.display = 'none';
}

jQuery(document).ready(function($) {
    $('#admin-update-request-form').on('submit', function(e) {
        e.preventDefault();
        var $btn = $('#btn-save-request-review');
        $btn.prop('disabled', true).text('Saving...');

        $.ajax({
            url: ajaxurl,
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'qr_admin_update_qr_request',
                security: '<?php echo wp_create_nonce( 'qr_admin_nonce' ); ?>',
                request_id: $('#review_request_id').val(),
                status: $('#review_status').val(),
                remarks: $('#review_remarks').val().trim()
            },
            success: function(resp) {
                if (resp.success) {
                    alert(resp.data.message);
                    window.location.reload();
                } else {
                    alert(resp.data.message || 'Failed to update request.');
                    $btn.prop('disabled', false).text('Save Changes');
                }
            },
            error: function() {
                alert('Server error occurred.');
                $btn.prop('disabled', false).text('Save Changes');
            }
        });
    });
});
</script>
