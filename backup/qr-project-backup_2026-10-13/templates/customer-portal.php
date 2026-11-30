<?php
if ( ! is_user_logged_in() ) {
    wp_redirect( home_url( '/customer-login/' ) );
    exit;
}

$user        = wp_get_current_user();
$primary_mob = get_user_meta( $user->ID, 'qr_primary_mobile', true );
$alt_mob     = get_user_meta( $user->ID, 'qr_alternate_mobile', true );

global $wpdb;
$table_qrcodes = $wpdb->prefix . 'qrcodes';
$table_plans   = $wpdb->prefix . 'plans';

// Fetch all QR codes activated by this customer
$sql = $wpdb->prepare(
    "SELECT q.*, p.plan_name, p.plan_code, p.duration_days 
     FROM {$table_qrcodes} q 
     LEFT JOIN {$table_plans} p ON q.plan_id = p.plan_id 
     WHERE q.customer_id = %d 
     ORDER BY q.qr_id DESC",
    $user->ID
);
$activated_qrs = $wpdb->get_results( $sql );
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Dashboard — QR Project</title>
    <?php wp_head(); ?>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: #f4f6f9;
            margin: 0;
            padding: 0;
            color: #212529;
        }
        .portal-navbar {
            background: #007cba;
            color: #fff;
            padding: 15px 30px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .portal-navbar h1 {
            margin: 0;
            font-size: 20px;
        }
        .portal-container {
            max-width: 1000px;
            margin: 40px auto;
            padding: 0 20px;
        }
        .portal-card {
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.06);
            padding: 30px;
            margin-bottom: 25px;
        }
        .portal-card h3 {
            margin-top: 0;
            border-bottom: 1px solid #eee;
            padding-bottom: 12px;
            color: #007cba;
        }
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }
        .info-box {
            background: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 6px;
            padding: 12px;
        }
        .info-box label {
            font-size: 11px;
            text-transform: uppercase;
            color: #6c757d;
            font-weight: bold;
            display: block;
            margin-bottom: 4px;
        }
        .info-box span {
            font-size: 14px;
            font-weight: 600;
            color: #212529;
        }
        .badge-verified {
            display: inline-block;
            background: #d1e7dd;
            color: #0f5132;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: bold;
        }
        .btn-logout {
            background: #dc3545;
            color: #fff;
            text-decoration: none;
            padding: 8px 16px;
            border-radius: 5px;
            font-size: 14px;
            font-weight: 600;
        }
        .btn-logout:hover {
            background: #bb2d3b;
        }
        .qr-item-card {
            border: 1px solid #e3e8ee;
            border-radius: 8px;
            padding: 20px;
            margin-top: 20px;
            background: #fafbfc;
            box-shadow: 0 2px 5px rgba(0,0,0,0.03);
        }
        .qr-item-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #e9ecef;
            padding-bottom: 12px;
            margin-bottom: 15px;
            flex-wrap: wrap;
            gap: 10px;
        }
        .qr-item-title {
            font-size: 17px;
            font-weight: bold;
            color: #0d6efd;
        }
        .qr-header-actions {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .meta-detail-tag {
            background: #e7f3fe;
            border: 1px solid #b6d4fe;
            padding: 8px 14px;
            border-radius: 5px;
            font-size: 13px;
            margin-bottom: 12px;
            display: inline-block;
            color: #0c4128;
        }
        .gallery-grid {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 10px;
        }
        .gallery-img {
            width: 95px;
            height: 95px;
            object-fit: cover;
            border-radius: 6px;
            border: 1px solid #ccc;
            cursor: pointer;
            transition: transform 0.15s;
        }
        .gallery-img:hover {
            transform: scale(1.04);
        }
        .qr-badge-act {
            background: #d1e7dd;
            color: #0f5132;
            padding: 4px 10px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
        }
        .qr-badge-sus {
            background: #f8d7da;
            color: #842029;
            padding: 4px 10px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
        }

        /* QR Action Buttons */
        .btn-toggle-status {
            padding: 6px 12px;
            font-size: 12px;
            font-weight: 600;
            border-radius: 4px;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            transition: background 0.15s;
        }
        .btn-suspend {
            background: #ffc107;
            color: #000;
        }
        .btn-suspend:hover {
            background: #e0a800;
        }
        .btn-activate {
            background: #198754;
            color: #fff;
        }
        .btn-activate:hover {
            background: #146c43;
        }
        .btn-history-log {
            padding: 6px 12px;
            font-size: 12px;
            font-weight: 600;
            border-radius: 4px;
            border: 1px solid #0d6efd;
            background: #f0f7ff;
            color: #0d6efd;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        .btn-history-log:hover {
            background: #0d6efd;
            color: #fff;
        }

        /* Modal Overlay */
        .custom-modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            background: rgba(0,0,0,0.75);
            z-index: 99999;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 15px;
            box-sizing: border-box;
        }
        .modal-content {
            background: #fff;
            border-radius: 10px;
            width: 100%;
            max-width: 650px;
            max-height: 85vh;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        }
        .modal-header {
            padding: 15px 20px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .modal-header h3 {
            margin: 0;
            font-size: 18px;
            color: #333;
        }
        .modal-close-btn {
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: #777;
        }
        .modal-body {
            padding: 20px;
            overflow-y: auto;
            flex: 1;
        }
        .audit-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }
        .audit-table th, .audit-table td {
            padding: 10px 12px;
            border-bottom: 1px solid #e9ecef;
            text-align: left;
        }
        .audit-table th {
            background: #f8f9fa;
            color: #495057;
            font-weight: 600;
        }
    </style>
</head>
<body>

<div class="portal-navbar">
    <h1>QR Customer Dashboard</h1>
    <div>
        <a href="<?php echo esc_url( wp_logout_url( home_url( '/customer-login/' ) ) ); ?>" class="btn-logout">Logout</a>
    </div>
</div>

<div class="portal-container">

    <!-- Section 1: Customer Profile -->
    <div class="portal-card">
        <h3>Welcome, <?php echo esc_html( $user->display_name ); ?>! 👋</h3>

        <div class="info-grid">
            <div class="info-box">
                <label>Full Name</label>
                <span><?php echo esc_html( $user->display_name ); ?></span>
            </div>
            <div class="info-box">
                <label>Email ID (Login)</label>
                <span><?php echo esc_html( $user->user_email ); ?></span>
            </div>
            <div class="info-box">
                <label>Primary Mobile</label>
                <span><?php echo esc_html( $primary_mob ? $primary_mob : '—' ); ?></span>
            </div>
            <div class="info-box">
                <label>Alternate Mobile</label>
                <span><?php echo esc_html( $alt_mob ? $alt_mob : '—' ); ?></span>
            </div>
            <div class="info-box">
                <label>Account Status</label>
                <span><span class="badge-verified">✓ Verified Account</span></span>
            </div>
        </div>
    </div>

    <!-- Section 2: Activated QR Codes & Linked Inventory Items -->
    <div class="portal-card">
        <h3>My Activated QR Codes & Linked Inventory Items</h3>

        <?php if ( empty( $activated_qrs ) ) : ?>
            <p style="color:#6c757d; font-style:italic;">You have not activated any QR codes yet. Scan a QR code to activate and link it to an item from your inventory.</p>
        <?php else : ?>
            <?php foreach ( $activated_qrs as $q ) : 
                $meta = QR_Project_Customer_Auth::get_inventory_meta( $q->qr_id );
                $is_expired = ( ! empty( $q->suspension_date ) && strtotime( $q->suspension_date ) < time() );
                $is_linked = ! empty( $q->inventory_name );
            ?>
                <div class="qr-item-card" id="qr-card-<?php echo $q->qr_id; ?>">
                    <div class="qr-item-header">
                        <div>
                            <?php if ( ! empty( $q->is_bundle ) ) : ?>
                                <span class="qr-item-title" style="color:#007cba;">📦 Master Bundle: <?php echo esc_html( $q->unique_code ); ?></span>
                            <?php else : ?>
                                <span class="qr-item-title"><?php echo esc_html( $q->unique_code ); ?></span>
                                <?php if ( $is_linked ) : ?>
                                    <span style="font-size:13px; color:#555; margin-left:8px;">(<?php echo esc_html( $q->inventory_name ); ?>)</span>
                                <?php else : ?>
                                    <span style="font-size:12px; color:#856404; background:#fff3cd; border:1px solid #ffeeba; padding:2px 8px; border-radius:3px; margin-left:8px;">⚠️ Pending Item Mapping</span>
                                <?php endif; ?>
                                <?php if ( ! empty( $q->bundle_code ) ) : ?>
                                    <span style="font-size:11px; color:#6c757d; margin-left:6px;">[Pack: <code><?php echo esc_html( $q->bundle_code ); ?></code>]</span>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                        <div class="qr-header-actions">
                            <?php if ( $q->status === 'activated' ) : ?>
                                <span class="qr-badge-act">Activated</span>
                                <button type="button" class="btn-toggle-status btn-suspend" onclick="toggleQRStatus(<?php echo $q->qr_id; ?>, 'suspended')">⏸️ Suspend</button>
                            <?php else : ?>
                                <span class="qr-badge-sus">Suspended</span>
                                <?php if ( ! $is_expired ) : ?>
                                    <button type="button" class="btn-toggle-status btn-activate" onclick="toggleQRStatus(<?php echo $q->qr_id; ?>, 'activated')">▶️ Reactivate</button>
                                <?php else : ?>
                                    <span style="font-size:11px; color:#dc3545; font-weight:bold;">(Plan Expired)</span>
                                <?php endif; ?>
                            <?php endif; ?>

                            <?php if ( $is_linked ) : ?>
                                <a href="<?php echo esc_url( home_url( '/contact-qr/?qr_id=' . $q->unique_code ) ); ?>" target="_blank" class="btn-history-log" style="background:#f0fdf4; border-color:#86efac; color:#15803d; text-decoration:none;">👁️ Scan View</a>
                            <?php endif; ?>
                            <button type="button" class="btn-history-log" onclick="viewStatusHistory(<?php echo $q->qr_id; ?>, '<?php echo esc_js( $q->unique_code ); ?>')">📜 Audit Log</button>
                        </div>
                    </div>

                    <?php if ( empty( $q->is_bundle ) && ! $is_linked ) : ?>
                        <div style="background:#fff8e6; border:1px dashed #ffd166; padding:12px 15px; border-radius:6px; margin-bottom:12px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
                            <div style="font-size:13px; color:#7a5901;">
                                <strong>Item not mapped yet.</strong> You can link an inventory category (Vehicle, Electronics, Pet, Location, etc.) and photos to this QR code whenever you are ready.
                            </div>
                            <div>
                                <a href="<?php echo esc_url( home_url( '/qr-activate/?qr_id=' . $q->unique_code ) ); ?>" style="display:inline-block; padding:8px 15px; background:#0d6efd; color:#fff; text-decoration:none; border-radius:4px; font-size:13px; font-weight:600;">🔗 Map Item & Photographs</a>
                            </div>
                        </div>
                    <?php elseif ( ! empty( $q->is_bundle ) ) : ?>
                        <div style="background:#e7f3fe; border:1px solid #b6d4fe; padding:10px 14px; border-radius:6px; margin-bottom:12px; font-size:13px; color:#084298;">
                            Master Bundle activation code. All item QR codes in this pack are active on your account and listed below.
                        </div>
                    <?php else : ?>
                        <!-- Category Details -->
                        <div class="meta-detail-tag">
                            <?php if ( isset( $meta['vehicle_number'] ) ) : ?>
                                <strong>Vehicle Registration No:</strong> <?php echo esc_html( $meta['vehicle_number'] ); ?>
                            <?php elseif ( isset( $meta['model_number'] ) ) : ?>
                                <strong>Electronics Model / Serial:</strong> <?php echo esc_html( $meta['model_number'] ); ?>
                            <?php elseif ( isset( $meta['breed'] ) ) : ?>
                                <strong>Pet Breed / Name:</strong> <?php echo esc_html( $meta['breed'] ); ?>
                            <?php elseif ( isset( $meta['location_address'] ) ) : ?>
                                <strong>Location Address:</strong> <?php echo esc_html( $meta['location_address'] ); ?>
                            <?php elseif ( isset( $meta['item_description'] ) ) : ?>
                                <strong>Description:</strong> <?php echo esc_html( $meta['item_description'] ); ?>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <div style="font-size:12px; color:#555; margin-bottom:12px; line-height:1.5;">
                        <strong>Plan:</strong> <?php echo esc_html( $q->plan_name ); ?> | 
                        <strong>Activated:</strong> <?php echo date( 'Y-m-d H:i', strtotime( $q->activation_date ) ); ?> | 
                        <strong>Suspension Date:</strong> <?php echo date( 'Y-m-d', strtotime( $q->suspension_date ) ); ?>
                        <?php if ( ! empty( $q->status_updated_by ) ) : ?>
                            <br><span style="color:#666;"><strong>Last Action By:</strong> <?php echo esc_html( QR_Project_Customer_Auth::format_actor_label( $q->status_updated_by ) ); ?> (<?php echo date( 'Y-m-d H:i', strtotime( $q->status_updated_at ) ); ?>) <?php if ( ! empty( $q->status_reason ) ) echo '— <em>' . esc_html( $q->status_reason ) . '</em>'; ?></span>
                        <?php endif; ?>
                    </div>

                    <?php if ( ! empty( $meta ) ) : ?>
                        <!-- Photo Gallery (Up to 4 photos) -->
                        <div style="font-weight:600; font-size:13px; margin-bottom:6px;">Uploaded Item Photographs:</div>
                        <div class="gallery-grid">
                            <?php for ( $i = 1; $i <= 4; $i++ ) : 
                                $photo_key = 'photo_' . $i;
                                if ( isset( $meta[ $photo_key ] ) && ! empty( $meta[ $photo_key ] ) ) :
                            ?>
                                <a href="<?php echo esc_url( $meta[ $photo_key ] ); ?>" target="_blank" title="Photo <?php echo $i; ?>">
                                    <img src="<?php echo esc_url( $meta[ $photo_key ] ); ?>" alt="Photo <?php echo $i; ?>" class="gallery-img">
                                </a>
                            <?php 
                                endif;
                            endfor; 
                            ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

</div>

<!-- Status Audit Log History Modal -->
<div id="audit-log-modal" class="custom-modal" style="display:none;">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="modal-log-title">📜 Status Audit History</h3>
            <button type="button" class="modal-close-btn" onclick="closeAuditModal()">&times;</button>
        </div>
        <div class="modal-body" id="modal-log-body">
            <p>Loading audit logs...</p>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
var qrCustomerAuth = {
    ajaxurl: "<?php echo admin_url('admin-ajax.php'); ?>",
    nonce: "<?php echo wp_create_nonce('qr_customer_nonce'); ?>"
};

function toggleQRStatus(qrId, targetStatus) {
    var actionText = targetStatus === 'suspended' ? 'suspend' : 'reactivate';
    var confirmMsg = "Are you sure you want to " + actionText + " this QR code?";
    if (targetStatus === 'suspended') {
        confirmMsg += "\n\nNote: Scans of this QR code will be blocked while it is suspended.";
    }

    if (!confirm(confirmMsg)) {
        return;
    }

    $.ajax({
        url: qrCustomerAuth.ajaxurl,
        type: "POST",
        data: {
            action: "qr_customer_toggle_status",
            security: qrCustomerAuth.nonce,
            qr_id: qrId,
            target_status: targetStatus
        },
        success: function(res) {
            if (res.success) {
                alert(res.data.message);
                location.reload();
            } else {
                alert(res.data.message || "Failed to update status.");
            }
        },
        error: function() {
            alert("Server error occurred while toggling status.");
        }
    });
}

function viewStatusHistory(qrId, uniqueCode) {
    $("#modal-log-title").text("📜 Status Audit History — " + uniqueCode);
    $("#modal-log-body").html("<p style='text-align:center; color:#666;'>Loading status audit history...</p>");
    $("#audit-log-modal").css("display", "flex");

    $.ajax({
        url: qrCustomerAuth.ajaxurl,
        type: "POST",
        data: {
            action: "qr_get_status_logs",
            security: qrCustomerAuth.nonce,
            qr_id: qrId
        },
        success: function(res) {
            if (res.success && res.data.logs) {
                if (res.data.logs.length === 0) {
                    $("#modal-log-body").html("<p style='text-align:center; color:#666;'>No status logs recorded for this QR code yet.</p>");
                    return;
                }

                var html = "<table class='audit-table'>";
                html += "<thead><tr><th>Date & Time</th><th>Status Transition</th><th>Action By</th><th>Reason / Notes</th></tr></thead><tbody>";
                
                $.each(res.data.logs, function(idx, log) {
                    html += "<tr>";
                    html += "<td>" + log.date + "</td>";
                    html += "<td><span style='font-size:11px; background:#e2e8f0; padding:2px 6px; border-radius:3px;'>" + log.old_status + " ➔ " + log.new_status + "</span></td>";
                    html += "<td><strong>" + log.changed_by + "</strong></td>";
                    html += "<td>" + (log.reason ? log.reason : "—") + "</td>";
                    html += "</tr>";
                });

                html += "</tbody></table>";
                $("#modal-log-body").html(html);
            } else {
                $("#modal-log-body").html("<p style='color:red; text-align:center;'>Failed to load audit history logs.</p>");
            }
        },
        error: function() {
            $("#modal-log-body").html("<p style='color:red; text-align:center;'>Server connection error.</p>");
        }
    });
}

function closeAuditModal() {
    $("#audit-log-modal").hide();
}
</script>

<?php wp_footer(); ?>
</body>
</html>
