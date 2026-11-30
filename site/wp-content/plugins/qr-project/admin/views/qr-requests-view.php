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
        <h1 class="wp-heading-inline">Client QR Code Demands & Approvals</h1>
        <p class="description">Review, approve, and automatically generate digital QR code batches requested by clients. All QRs are digitally generated in Non-Activated status; validity begins only when activated by customer scan.</p>
    </div>

    <hr class="wp-header-end">

    <!-- Filter Bar -->
    <div style="background:#fff; padding:12px 18px; border:1px solid #c3c4c7; border-radius:4px; margin:15px 0; display:flex; gap:15px; align-items:center;">
        <span style="font-weight:600; font-size:13px;">Filter by Status:</span>
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=qr-project-requests' ) ); ?>" class="button <?php echo empty( $status_filter ) ? 'button-primary' : ''; ?>">All Demands</a>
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
                <th>Subscribed Plan</th>
                <th style="width:105px;">Packs</th>
                <th style="width:130px;">Digital QRs</th>
                <th>Client Notes</th>
                <th style="width:115px;">Status</th>
                <th>Submitted Date</th>
                <th>Fulfillment & Remarks</th>
                <th style="width:230px;">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if ( empty( $requests ) ) : ?>
                <tr>
                    <td colspan="10" style="text-align:center; padding:35px; color:#666;">No QR demands found matching criteria.</td>
                </tr>
            <?php else : ?>
                <?php foreach ( $requests as $req ) : 
                    $bundle_qty = max( 1, intval( $req->bundle_quantity ) );
                    $expected_total = intval( $req->quantity ) * $bundle_qty;
                    $is_fulfilled = ( $req->status === 'completed' && ! empty( $req->total_qrs_generated ) );
                    $actual_total = $is_fulfilled ? intval( $req->total_qrs_generated ) : $expected_total;
                ?>
                    <tr id="req-row-<?php echo $req->request_id; ?>">
                        <td><strong>#REQ-<?php echo esc_html( $req->request_id ); ?></strong></td>
                        <td>
                            <strong><?php echo esc_html( $req->client_name ); ?></strong>
                            <br><small style="color:#64748b;"><?php echo esc_html( $req->client_email ); ?></small>
                        </td>
                        <td>
                            <strong><?php echo esc_html( $req->plan_name ); ?></strong>
                            <br><small style="color:#64748b;">📦 <?php echo $bundle_qty; ?> Item QR(s) / Pack</small>
                        </td>
                        <td><span style="font-size:13px; font-weight:700; color:#0284c7;"><?php echo intval( $req->quantity ); ?> Pack(s)</span></td>
                        <td>
                            <?php if ( $is_fulfilled ) : ?>
                                <strong style="color:#16a34a; font-size:13px;">✓ <?php echo $actual_total; ?> Generated</strong>
                                <?php if ( ! empty( $req->batch_number ) ) : ?>
                                    <br><span style="font-family:monospace; font-size:11px; background:#f1f5f9; padding:2px 5px; border-radius:3px; color:#475569;"><?php echo esc_html( $req->batch_number ); ?></span>
                                <?php endif; ?>
                            <?php else : ?>
                                <span style="color:#64748b;"><?php echo $expected_total; ?> Total QRs</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo esc_html( $req->notes ? $req->notes : '—' ); ?></td>
                        <td>
                            <?php if ( $req->status === 'completed' ) : ?>
                                <span class="badge" style="background:#dcfce7; color:#15803d; padding:3px 8px; border-radius:3px; font-weight:700; font-size:12px;">✓ Completed</span>
                            <?php elseif ( $req->status === 'approved' ) : ?>
                                <span class="badge" style="background:#e0f2fe; color:#0369a1; padding:3px 8px; border-radius:3px; font-weight:700; font-size:12px;">✓ Approved</span>
                            <?php elseif ( $req->status === 'rejected' ) : ?>
                                <span class="badge" style="background:#fee2e2; color:#b91c1c; padding:3px 8px; border-radius:3px; font-weight:700; font-size:12px;">✕ Rejected</span>
                            <?php else : ?>
                                <span class="badge" style="background:#fef3c7; color:#b45309; padding:3px 8px; border-radius:3px; font-weight:700; font-size:12px;">⏳ Pending</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <small><?php echo date( 'd M Y, h:i A', strtotime( $req->created_at ) ); ?></small>
                            <?php if ( ! empty( $req->approved_at ) ) : ?>
                                <br><small style="color:#16a34a;">Approved: <?php echo date( 'd M, h:i A', strtotime( $req->approved_at ) ); ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <small><?php echo esc_html( $req->admin_remarks ? $req->admin_remarks : '—' ); ?></small>
                        </td>
                        <td>
                            <div style="display:flex; flex-wrap:wrap; gap:5px; align-items:center;">
                                <?php if ( ! $is_fulfilled && $req->status !== 'rejected' ) : ?>
                                    <button type="button" class="button button-primary button-small btn-quick-approve" 
                                            data-req-id="<?php echo $req->request_id; ?>" 
                                            data-client="<?php echo esc_attr( $req->client_name ); ?>" 
                                            data-packs="<?php echo intval( $req->quantity ); ?>" 
                                            data-bundle="<?php echo $bundle_qty; ?>" 
                                            data-total="<?php echo $expected_total; ?>" 
                                            data-plan="<?php echo esc_attr( $req->plan_name ); ?>" 
                                            title="1-Click Approve and automatically generate digital QR batch">
                                        ⚡ Approve & Auto-Generate
                                    </button>
                                <?php endif; ?>

                                <?php if ( $is_fulfilled ) : ?>
                                    <?php if ( ! empty( $req->zip_download_url ) ) : ?>
                                        <a href="<?php echo esc_url( $req->zip_download_url ); ?>" class="button button-small" download title="Download Digital Batch ZIP">
                                            📥 Batch ZIP
                                        </a>
                                    <?php endif; ?>
                                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=qr-project-all-qrcodes&req_id=' . $req->request_id ) ); ?>" class="button button-small" title="View all QRs in this demand batch">
                                        👁️ View QRs
                                    </a>
                                <?php endif; ?>

                                <button type="button" class="button button-secondary button-small" onclick="openAdminReviewModal(<?php echo $req->request_id; ?>, '<?php echo esc_js( $req->status ); ?>', '<?php echo esc_js( $req->admin_remarks ); ?>', <?php echo $is_fulfilled ? 'true' : 'false'; ?>)">
                                    Review
                                </button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Modal 1: 1-Click Approve & Auto-Generate Confirmation Modal -->
<div id="quick-approve-modal" style="display:none; position:fixed; z-index:99999; top:0; left:0; width:100vw; height:100vh; background:rgba(15,23,42,0.6); align-items:center; justify-content:center; backdrop-filter:blur(3px);">
    <div style="background:#fff; width:100%; max-width:520px; border-radius:10px; padding:25px; box-shadow:0 20px 25px -5px rgba(0,0,0,0.3); border:1px solid #e2e8f0;">
        <div style="display:flex; align-items:center; gap:12px; margin-bottom:15px; border-bottom:1px solid #e2e8f0; padding-bottom:12px;">
            <div style="background:#e0f2fe; width:40px; height:40px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:20px;">⚡</div>
            <div>
                <h3 style="margin:0; font-size:18px; color:#0f172a;" id="qa-modal-title">Approve & Auto-Generate QR Batch</h3>
                <small style="color:#64748b;">Instant digital fulfillment for client demand</small>
            </div>
        </div>

        <form id="quick-approve-form">
            <input type="hidden" id="qa_request_id" value="">

            <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:15px; margin-bottom:18px; font-size:13px; line-height:1.6;">
                <div><strong>Client:</strong> <span id="qa_client_name">—</span></div>
                <div><strong>Subscribed Plan:</strong> <span id="qa_plan_name">—</span></div>
                <div><strong>Demand:</strong> <span id="qa_breakdown" style="color:#0284c7; font-weight:700;">—</span></div>
                <div style="margin-top:8px; padding-top:8px; border-top:1px dashed #cbd5e1; color:#475569; font-size:12px;">
                    💡 <em>All QRs will be digitally generated in <strong>Non-Activated</strong> status. Their activation validity clock starts only when the end-customer scans and maps them.</em>
                </div>
            </div>

            <div style="margin-bottom:18px;">
                <label style="display:block; font-weight:600; font-size:13px; margin-bottom:6px; color:#334155;">Admin Remarks / Note to Client (Optional):</label>
                <textarea id="qa_remarks" rows="2" class="regular-text" style="width:100%;" placeholder="e.g. Approved and digital QR batch released to your portal."></textarea>
            </div>

            <div style="display:flex; justify-content:flex-end; gap:10px;">
                <button type="button" class="button button-secondary" onclick="closeQuickApproveModal()">Cancel</button>
                <button type="submit" class="button button-primary" id="btn-submit-quick-approve" style="background:#0284c7; border-color:#0284c7; font-weight:600;">
                    ⚡ Approve & Generate Batch
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal 2: Admin General Review Modal -->
<div id="admin-review-modal" style="display:none; position:fixed; z-index:99999; top:0; left:0; width:100vw; height:100vh; background:rgba(0,0,0,0.6); align-items:center; justify-content:center;">
    <div style="background:#fff; width:100%; max-width:500px; border-radius:8px; padding:25px; box-shadow:0 10px 25px rgba(0,0,0,0.3);">
        <h3 style="margin-top:0;" id="review-modal-title">Review Client QR Demand</h3>

        <form id="admin-update-request-form">
            <input type="hidden" id="review_request_id" name="request_id" value="">

            <div style="margin-bottom:15px;">
                <label style="display:block; font-weight:600; margin-bottom:5px;">Demand Status:</label>
                <select id="review_status" name="status" class="regular-text" style="width:100%;">
                    <option value="pending">⏳ Pending Review</option>
                    <option value="approved">✓ Approved</option>
                    <option value="completed">✓ Completed (QRs Generated)</option>
                    <option value="rejected">✕ Rejected</option>
                </select>
            </div>

            <div id="review-auto-gen-wrapper" style="margin-bottom:15px; background:#eff6ff; padding:12px; border:1px solid #bfdbfe; border-radius:6px;">
                <label style="display:flex; align-items:flex-start; gap:8px; font-weight:600; font-size:13px; cursor:pointer; color:#1e3a8a;">
                    <input type="checkbox" id="review_auto_generate" name="auto_generate" value="1" checked style="margin-top:2px;">
                    <span>⚡ Automatically generate and digitally package QRs now upon approval</span>
                </label>
                <p style="margin:4px 0 0 24px; font-size:11px; color:#1d4ed8;">
                    QRs will be created digitally in Non-Activated status and packaged into a digital ZIP archive with manifest.
                </p>
            </div>

            <div style="margin-bottom:20px;">
                <label style="display:block; font-weight:600; margin-bottom:5px;">Admin Remarks / Feedback to Client:</label>
                <textarea id="review_remarks" name="remarks" rows="3" class="regular-text" style="width:100%;" placeholder="e.g. Approved and batch generated..."></textarea>
            </div>

            <div style="display:flex; justify-content:flex-end; gap:10px;">
                <button type="button" class="button button-secondary" onclick="closeAdminReviewModal()">Cancel</button>
                <button type="submit" class="button button-primary" id="btn-save-request-review">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
function openAdminReviewModal(reqId, currentStatus, currentRemarks, isFulfilled) {
    document.getElementById('review_request_id').value = reqId;
    document.getElementById('review_status').value = currentStatus;
    document.getElementById('review_remarks').value = currentRemarks;
    document.getElementById('review-modal-title').innerText = 'Review Demand #REQ-' + reqId;
    
    var autoGenBox = document.getElementById('review-auto-gen-wrapper');
    if (isFulfilled) {
        autoGenBox.style.display = 'none';
    } else {
        autoGenBox.style.display = 'block';
        document.getElementById('review_auto_generate').checked = true;
    }

    var modal = document.getElementById('admin-review-modal');
    modal.style.display = 'flex';
}

function closeAdminReviewModal() {
    var modal = document.getElementById('admin-review-modal');
    modal.style.display = 'none';
}

function openQuickApproveModal(reqId, clientName, planName, packs, bundleQty, totalQrs) {
    document.getElementById('qa_request_id').value = reqId;
    document.getElementById('qa_client_name').innerText = clientName;
    document.getElementById('qa_plan_name').innerText = planName;
    document.getElementById('qa_breakdown').innerText = packs + ' Pack(s) × ' + bundleQty + ' QR(s) = ' + totalQrs + ' Digital Item QRs';
    document.getElementById('qa-modal-title').innerText = 'Approve Demand #REQ-' + reqId;
    document.getElementById('qa_remarks').value = '';

    var modal = document.getElementById('quick-approve-modal');
    modal.style.display = 'flex';
}

function closeQuickApproveModal() {
    var modal = document.getElementById('quick-approve-modal');
    modal.style.display = 'none';
}

jQuery(document).ready(function($) {
    // 1-Click Approve trigger button click
    $('.btn-quick-approve').on('click', function() {
        var reqId     = $(this).data('req-id');
        var client    = $(this).data('client');
        var plan      = $(this).data('plan');
        var packs     = $(this).data('packs');
        var bundle    = $(this).data('bundle');
        var total     = $(this).data('total');
        openQuickApproveModal(reqId, client, plan, packs, bundle, total);
    });

    // Submit Quick Approve Modal
    $('#quick-approve-form').on('submit', function(e) {
        e.preventDefault();
        var reqId    = $('#qa_request_id').val();
        var remarks  = $('#qa_remarks').val().trim();
        var $btn     = $('#btn-submit-quick-approve');

        $btn.prop('disabled', true).html('⚡ Generating Digital Batch... (Please wait)');

        $.ajax({
            url: ajaxurl,
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'qr_admin_approve_and_generate_batch',
                security: '<?php echo wp_create_nonce( 'qr_admin_nonce' ); ?>',
                request_id: reqId,
                remarks: remarks
            },
            success: function(resp) {
                if (resp.success) {
                    alert(resp.data.message || 'Batch approved and digital QRs generated successfully!');
                    window.location.reload();
                } else {
                    alert('Error: ' + (resp.data.message || 'Failed to generate batch.'));
                    $btn.prop('disabled', false).html('⚡ Approve & Generate Batch');
                }
            },
            error: function() {
                alert('A server error occurred during batch generation. Please try again.');
                $btn.prop('disabled', false).html('⚡ Approve & Generate Batch');
            }
        });
    });

    // Submit General Review Modal
    $('#admin-update-request-form').on('submit', function(e) {
        e.preventDefault();
        var $btn = $('#btn-save-request-review');
        $btn.prop('disabled', true).text('Saving...');

        var autoGen = ($('#review_auto_generate').is(':visible') && $('#review_auto_generate').is(':checked')) ? 1 : 0;

        $.ajax({
            url: ajaxurl,
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'qr_admin_update_qr_request',
                security: '<?php echo wp_create_nonce( 'qr_admin_nonce' ); ?>',
                request_id: $('#review_request_id').val(),
                status: $('#review_status').val(),
                remarks: $('#review_remarks').val().trim(),
                auto_generate: autoGen
            },
            success: function(resp) {
                if (resp.success) {
                    alert(resp.data.message || 'Request updated successfully.');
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
