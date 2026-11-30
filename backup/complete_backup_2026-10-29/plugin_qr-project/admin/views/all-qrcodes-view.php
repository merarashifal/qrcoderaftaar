<?php
if ( ! defined( 'ABSPATH' ) ) exit;

$search         = isset( $_GET['s'] ) ? sanitize_text_field( $_GET['s'] ) : '';
$client_filter  = isset( $_GET['client_id'] ) ? intval( $_GET['client_id'] ) : 0;
$plan_filter    = isset( $_GET['plan_id'] ) ? intval( $_GET['plan_id'] ) : 0;
$request_filter = isset( $_GET['req_id'] ) ? intval( $_GET['req_id'] ) : 0;
$status_filter  = isset( $_GET['status'] ) ? sanitize_text_field( $_GET['status'] ) : '';
$from_date      = isset( $_GET['from_date'] ) ? sanitize_text_field( $_GET['from_date'] ) : '';
$to_date        = isset( $_GET['to_date'] ) ? sanitize_text_field( $_GET['to_date'] ) : '';

$paged       = isset( $_GET['paged'] ) ? max( 1, intval( $_GET['paged'] ) ) : 1;
$per_page    = 50;
$offset      = ( $paged - 1 ) * $per_page;

$all_clients = QR_Project_Clients::get_all_clients();
$all_plans   = QR_Project_Plans::get_all_plans();

$total_items = QR_Project_Generator::get_all_qrcodes_count( $search, $client_filter, $plan_filter, $status_filter, $from_date, $to_date, $request_filter );
$total_pages = max( 1, ceil( $total_items / $per_page ) );

$qrcodes     = QR_Project_Generator::get_all_qrcodes( $search, $client_filter, $plan_filter, $status_filter, $from_date, $to_date, $per_page, $offset, $request_filter );

// Build Excel Export Link with current filters
$export_params = array(
    'action'    => 'qr_export_report_excel',
    'security'  => wp_create_nonce( 'qr_admin_nonce' ),
    's'         => $search,
    'client_id' => $client_filter,
    'plan_id'   => $plan_filter,
    'req_id'    => $request_filter,
    'status'    => $status_filter,
    'from_date' => $from_date,
    'to_date'   => $to_date,
);
$excel_export_url = add_query_arg( $export_params, admin_url( 'admin.php' ) );

function render_qr_pagination_bar( $paged, $total_pages, $total_items, $per_page ) {
    if ( $total_items <= 0 ) return;

    $current_url = remove_query_arg( array( 'paged' ) );
    ?>
    <div class="tablenav-pages" style="display: flex; align-items: center; justify-content: space-between; padding: 10px 0;">
        <span class="displaying-num"><?php echo number_format( $total_items ); ?> items</span>
        <span class="pagination-links" style="display: flex; gap: 5px; align-items: center;">
            <?php if ( $paged > 1 ) : ?>
                <a class="first-page button button-small" href="<?php echo esc_url( add_query_arg( 'paged', 1, $current_url ) ); ?>">&laquo; First</a>
                <a class="prev-page button button-small" href="<?php echo esc_url( add_query_arg( 'paged', $paged - 1, $current_url ) ); ?>">&lsaquo; Prev</a>
            <?php else : ?>
                <span class="tablenav-pages-navspan button button-small disabled">&laquo; First</span>
                <span class="tablenav-pages-navspan button button-small disabled">&lsaquo; Prev</span>
            <?php endif; ?>

            <span class="paging-input" style="margin: 0 8px;">
                Page <strong><?php echo $paged; ?></strong> of <span class="total-pages"><?php echo $total_pages; ?></span>
            </span>

            <?php if ( $paged < $total_pages ) : ?>
                <a class="next-page button button-small" href="<?php echo esc_url( add_query_arg( 'paged', $paged + 1, $current_url ) ); ?>">Next &rsaquo;</a>
                <a class="last-page button button-small" href="<?php echo esc_url( add_query_arg( 'paged', $total_pages, $current_url ) ); ?>">Last &raquo;</a>
            <?php else : ?>
                <span class="tablenav-pages-navspan button button-small disabled">Next &rsaquo;</span>
                <span class="tablenav-pages-navspan button button-small disabled">Last &raquo;</span>
            <?php endif; ?>
        </span>
    </div>
    <?php
}
?>
<div class="wrap qr-wrap">
    <div class="qr-header">
        <h1 class="wp-heading-inline">All Generated QR Codes</h1>
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=qr-project-generator' ) ); ?>" class="page-title-action">+ Generate New QR Codes</a>
    </div>

    <hr class="wp-header-end">

    <?php if ( $request_filter > 0 ) : ?>
        <div class="notice notice-info" style="display:flex; justify-content:space-between; align-items:center; padding:12px 18px; margin:15px 0; border-left:4px solid #0284c7; background:#f0f9ff; border-radius:4px;">
            <span style="font-size:13px; color:#0369a1;">📦 <strong>Filtered by Client Demand Request #REQ-<?php echo $request_filter; ?></strong> — Showing only QR codes digitally generated for this specific request.</span>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=qr-project-all-qrcodes' ) ); ?>" class="button button-small">✕ Clear Request Filter</a>
        </div>
    <?php endif; ?>

    <!-- Filter Form -->
    <div class="qr-filter-bar" style="background:#fff; padding:15px 20px; border:1px solid #c3c4c7; border-radius:4px; margin-bottom:20px;">
        <form method="get" action="" style="display:flex; gap:12px; flex-wrap:wrap; align-items:flex-end;">
            <input type="hidden" name="page" value="qr-project-all-qrcodes">

            <div>
                <label style="font-weight:600; display:block; margin-bottom:4px; font-size:12px;">Search:</label>
                <input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="Unique Code (e.g. RCPPL)..." style="width:190px;">
            </div>

            <div>
                <label style="font-weight:600; display:block; margin-bottom:4px; font-size:12px;">Filter Client:</label>
                <select name="client_id" style="min-width:180px;">
                    <option value="0">All Clients</option>
                    <?php foreach ( $all_clients as $c ) : ?>
                        <option value="<?php echo $c['id']; ?>" <?php selected( $client_filter, $c['id'] ); ?>>
                            <?php echo esc_html( $c['name'] ); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label style="font-weight:600; display:block; margin-bottom:4px; font-size:12px;">Filter Plan:</label>
                <select name="plan_id" style="min-width:160px;">
                    <option value="0">All Plans</option>
                    <?php foreach ( $all_plans as $p ) : ?>
                        <option value="<?php echo $p->plan_id; ?>" <?php selected( $plan_filter, $p->plan_id ); ?>>
                            <?php echo esc_html( $p->plan_name ); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label style="font-weight:600; display:block; margin-bottom:4px; font-size:12px;">Status:</label>
                <select name="status" style="min-width:130px;">
                    <option value="">All Statuses</option>
                    <option value="generated" <?php selected( $status_filter, 'generated' ); ?>>Generated</option>
                    <option value="activated" <?php selected( $status_filter, 'activated' ); ?>>Activated</option>
                    <option value="suspended" <?php selected( $status_filter, 'suspended' ); ?>>Suspended</option>
                    <option value="allocated" <?php selected( $status_filter, 'allocated' ); ?>>Allocated</option>
                </select>
            </div>

            <div>
                <label style="font-weight:600; display:block; margin-bottom:4px; font-size:12px;">Created From:</label>
                <input type="date" name="from_date" value="<?php echo esc_attr( $from_date ); ?>">
            </div>

            <div>
                <label style="font-weight:600; display:block; margin-bottom:4px; font-size:12px;">Created To:</label>
                <input type="date" name="to_date" value="<?php echo esc_attr( $to_date ); ?>">
            </div>

            <div style="display:flex; gap:8px;">
                <button type="submit" class="button button-primary">Filter Report</button>
                <a href="<?php echo esc_url( $excel_export_url ); ?>" class="button button-secondary" target="_blank" style="background:#198754; color:#fff; border-color:#198754;">📊 Export to Excel</a>
                <?php if ( ! empty( $search ) || $client_filter > 0 || $plan_filter > 0 || ! empty( $status_filter ) || ! empty( $from_date ) || ! empty( $to_date ) ) : ?>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=qr-project-all-qrcodes' ) ); ?>" class="button button-link" style="align-self:center;">Reset</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Top Pagination Bar -->
    <?php render_qr_pagination_bar( $paged, $total_pages, $total_items, $per_page ); ?>

    <div class="qr-card">
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th style="width: 70px; text-align:center;">Preview</th>
                    <th>Unique QR Code ID</th>
                    <th>Client Name & Email</th>
                    <th>Mapped Plan</th>
                    <th>Media File Path</th>
                    <th>Backend Scan Link</th>
                    <th>Status</th>
                    <th>Created At</th>
                    <th style="width: 140px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ( empty( $qrcodes ) ) : ?>
                    <tr>
                        <td colspan="9" style="text-align: center; padding: 25px;">No QR codes found matching your filters.</td>
                    </tr>
                <?php else : ?>
                    <?php foreach ( $qrcodes as $qr ) : 
                        $img_fallback = 'https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=' . urlencode( $qr->qr_url );
                    ?>
                        <tr>
                            <td style="text-align:center;">
                                <a href="<?php echo esc_attr( $qr->qr_image_url ); ?>" target="_blank" title="Click to view full image">
                                    <img src="<?php echo esc_attr( $qr->qr_image_url ); ?>" alt="QR" onerror="this.onerror=null; this.src='<?php echo $img_fallback; ?>';" style="width: 55px; height: 55px; border: 1px solid #c3c4c7; border-radius: 4px; padding: 2px; background: #fff;">
                                </a>
                            </td>
                            <td>
                                <strong style="font-family: monospace; font-size: 14px; color: #007cba;"><?php echo esc_html( $qr->unique_code ); ?></strong>
                                <?php 
                                $set_show = ! empty( $qr->set_code ) ? $qr->set_code : ( ! empty( $qr->bundle_code ) ? $qr->bundle_code : '' );
                                if ( ! empty( $set_show ) ) : ?>
                                    <br><span style="font-size:10px; color:#1e40af; background:#eff6ff; border:1px solid #bfdbfe; padding:2px 6px; border-radius:3px; display:inline-block; margin-top:2px;">Set: <code><?php echo esc_html( $set_show ); ?></code></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?php echo esc_html( $qr->client_name ); ?></strong><br>
                                <span style="font-size:11px; color:#646970;"><?php echo esc_html( $qr->client_email ); ?></span>
                            </td>
                            <td>
                                <span class="qr-badge badge-info"><?php echo esc_html( $qr->plan_name ); ?></span><br>
                                <span style="font-size:11px; color:#646970;">Code: <?php echo esc_html( $qr->plan_code ); ?></span>
                            </td>
                            <td>
                                <code><?php echo esc_html( $qr->unique_code ); ?>.png</code><br>
                                <span style="font-size:10px; color:#646970;">/uploads/qr-codes/<?php echo esc_html( $qr->unique_code ); ?>.png</span>
                            </td>
                            <td>
                                <a href="<?php echo esc_url( $qr->qr_url ); ?>" target="_blank" style="font-size:11px; word-break:break-all;"><?php echo esc_html( $qr->qr_url ); ?></a>
                            </td>
                            <td>
                                <?php if ( $qr->status === 'activated' ) : ?>
                                    <span class="qr-badge badge-active">Activated</span>
                                <?php elseif ( $qr->status === 'suspended' ) : ?>
                                    <span class="qr-badge badge-suspended">Suspended</span>
                                <?php else : ?>
                                    <span class="qr-badge badge-info"><?php echo ucfirst( esc_html( $qr->status ) ); ?></span>
                                <?php endif; ?>
                                <?php if ( ! empty( $qr->status_updated_by ) ) : ?>
                                    <br><span style="font-size:10px; color:#646970;">By: <?php echo esc_html( QR_Project_Customer_Auth::format_actor_label( $qr->status_updated_by ) ); ?></span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo date( 'Y-m-d H:i', strtotime( $qr->created_at ) ); ?></td>
                            <td>
                                <a href="<?php echo esc_attr( $qr->qr_image_url ); ?>" download="<?php echo esc_attr( $qr->unique_code ); ?>.png" class="button button-small button-secondary" target="_blank">Download PNG</a>
                                <?php if ( $qr->status === 'activated' ) : ?>
                                    <button class="button button-small qr-admin-toggle-status-btn" data-id="<?php echo $qr->qr_id; ?>" data-code="<?php echo esc_attr( $qr->unique_code ); ?>" data-status="suspended" data-is-bundle="<?php echo ! empty( $qr->is_bundle ) ? '1' : '0'; ?>" style="color:#d63638; border-color:#d63638;">Suspend</button>
                                <?php elseif ( $qr->status === 'suspended' ) : ?>
                                    <button class="button button-small qr-admin-toggle-status-btn" data-id="<?php echo $qr->qr_id; ?>" data-code="<?php echo esc_attr( $qr->unique_code ); ?>" data-status="activated" data-is-bundle="<?php echo ! empty( $qr->is_bundle ) ? '1' : '0'; ?>" style="color:#008a20; border-color:#008a20;">Reactivate</button>
                                <?php endif; ?>
                                <button type="button" class="button button-small qr-admin-view-audit-btn" data-id="<?php echo $qr->qr_id; ?>" data-code="<?php echo esc_attr( $qr->unique_code ); ?>">📜 Logs</button>
                                <button class="button button-small button-link-delete qr-delete-code-btn" data-id="<?php echo $qr->qr_id; ?>" data-code="<?php echo esc_attr( $qr->unique_code ); ?>">Delete</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Bottom Pagination Bar -->
    <?php render_qr_pagination_bar( $paged, $total_pages, $total_items, $per_page ); ?>
</div>

<!-- Admin Audit Trail Modal -->
<div id="admin-audit-modal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.65); z-index:99999;">
    <div class="admin-audit-modal-backdrop" style="position:absolute; width:100%; height:100%;"></div>
    <div style="background:#fff; width:90%; max-width:820px; border-radius:8px; padding:25px; box-shadow:0 15px 35px rgba(0,0,0,0.3); position:relative; z-index:2; max-height:85vh; overflow-y:auto; margin:4% auto;">
        <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid #c3c4c7; padding-bottom:12px; margin-bottom:15px;">
            <h2 id="admin-audit-modal-title" style="margin:0; font-size:18px; color:#1d2327;">📜 Status Audit Trail</h2>
            <button type="button" id="admin-audit-modal-close" class="button" style="font-weight:bold;">✕ Close</button>
        </div>
        <div id="admin-audit-modal-body">
            <p>Loading audit logs...</p>
        </div>
    </div>
</div>
