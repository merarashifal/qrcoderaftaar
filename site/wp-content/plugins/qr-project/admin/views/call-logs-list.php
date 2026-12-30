<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$search          = isset( $_GET['s'] ) ? sanitize_text_field( trim( wp_unslash( $_GET['s'] ) ) ) : '';
$status          = isset( $_GET['status_filter'] ) ? sanitize_text_field( trim( wp_unslash( $_GET['status_filter'] ) ) ) : '';
$date_from       = isset( $_GET['date_from'] ) ? sanitize_text_field( trim( wp_unslash( $_GET['date_from'] ) ) ) : '';
$date_to         = isset( $_GET['date_to'] ) ? sanitize_text_field( trim( wp_unslash( $_GET['date_to'] ) ) ) : '';
$contact_type    = isset( $_GET['contact_type'] ) ? sanitize_text_field( trim( wp_unslash( $_GET['contact_type'] ) ) ) : '';
$pilot_number    = isset( $_GET['pilot_number'] ) ? sanitize_text_field( trim( wp_unslash( $_GET['pilot_number'] ) ) ) : '';
$duration_filter = isset( $_GET['duration_filter'] ) ? sanitize_text_field( trim( wp_unslash( $_GET['duration_filter'] ) ) ) : '';

$active_filters = array(
    'search'          => $search,
    'status'          => $status,
    'date_from'       => $date_from,
    'date_to'         => $date_to,
    'contact_type'    => $contact_type,
    'pilot_number'    => $pilot_number,
    'duration_filter' => $duration_filter,
);
$has_active_filters = ( $search !== '' || ( $status !== '' && $status !== 'all' ) || $date_from !== '' || $date_to !== '' || $contact_type !== '' || ( $pilot_number !== '' && $pilot_number !== 'all' ) || $duration_filter !== '' );

$per_page     = 25;
$current_page = isset( $_GET['paged'] ) ? max( 1, intval( $_GET['paged'] ) ) : 1;
$offset       = ( $current_page - 1 ) * $per_page;

$kpis          = QR_Project_Call_Transactions::get_kpi_stats();
$total_items   = QR_Project_Call_Transactions::get_total_count( $active_filters );
$transactions  = QR_Project_Call_Transactions::get_transactions( $active_filters, '', $per_page, $offset );
$total_pages   = ceil( $total_items / $per_page );
$pilot_options = QR_Project_Call_Transactions::get_distinct_pilot_numbers();

$export_url = wp_nonce_url(
    add_query_arg(
        array(
            'action'          => 'qr_export_call_logs_csv',
            's'               => $search,
            'status_filter'   => $status,
            'date_from'       => $date_from,
            'date_to'         => $date_to,
            'contact_type'    => $contact_type,
            'pilot_number'    => $pilot_number,
            'duration_filter' => $duration_filter,
        ),
        admin_url( 'admin-post.php' )
    ),
    'qr_export_call_logs_csv',
    'export_nonce'
);

$default_pilot = QR_Project_Pilot_Numbers::get_default_pilot_number();
$api_token     = QR_Project_Telephony_API::get_api_token();
?>

<div class="wrap qr-admin-wrap">
    <div class="qr-admin-header">
        <div>
            <h1 class="wp-heading-inline">📞 Call Logs & Activity Transactions</h1>
            <p class="qr-admin-subtitle">Live audit log of all scanner dialer attempts, dynamic 5-digit extensions, and pilot gateway routing.</p>
        </div>
        <div class="qr-admin-header-actions" style="display:flex; gap:10px;">
            <button type="button" class="button button-primary" onclick="var el=document.getElementById('telephony-api-docs'); el.style.display = (el.style.display==='none'?'block':'none');">
                📡 Telephony Provider API Docs & Token
            </button>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=qr-project-pilot-numbers' ) ); ?>" class="button button-secondary">
                ⚙️ Manage Pilot Numbers
            </a>
        </div>
    </div>

    <!-- Telephony Provider API Guide & Sandbox -->
    <div id="telephony-api-docs" style="display:none; background:#ffffff; border:1px solid #c3c4c7; border-left:4px solid #0d6efd; border-radius:8px; padding:20px 24px; margin:20px 0; box-shadow:0 2px 6px rgba(0,0,0,0.05);">
        <div style="display:flex; justify-content:space-between; align-items:flex-start;">
            <div>
                <h2 style="margin:0 0 6px; font-size:17px; color:#1d2327;">📡 Telephony Provider REST API Integration & Security Guide</h2>
                <p style="margin:0 0 15px; color:#64748b; font-size:13px;">Provide these authenticated endpoints to your IVR / Telephony Gateway (Exotel, Twilio, Plivo, Tata, Asterisk) for dynamic extension lookup and call detail recording (CDR).</p>
            </div>
            <button type="button" class="button button-small" onclick="document.getElementById('telephony-api-docs').style.display='none';">&times; Close</button>
        </div>

        <!-- Token Authentication Box -->
        <div style="background:#f0fdf4; border:1px solid #bbf7d0; border-radius:8px; padding:16px 20px; margin-bottom:20px; display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:15px;">
            <div>
                <div style="font-weight:700; color:#166534; font-size:13px; margin-bottom:6px; display:flex; align-items:center; gap:6px;">
                    <span>🔒 Secret API Authentication Token (Required on all requests)</span>
                </div>
                <div style="display:flex; align-items:center; gap:8px;">
                    <input type="password" id="telephony-token-input" value="<?php echo esc_attr( $api_token ); ?>" readonly style="font-family:monospace; font-size:13px; width:360px; background:#fff; font-weight:700; color:#1e293b; letter-spacing:0.5px;">
                    <button type="button" class="button button-secondary" id="btn-toggle-token" onclick="toggleTokenVisibility()">👁️ Show</button>
                    <button type="button" class="button button-secondary" onclick="copyTokenToClipboard()">📋 Copy Token</button>
                </div>
                <div style="font-size:11px; color:#4b5563; margin-top:6px;">
                    Pass in every request via: Header <code>X-API-KEY: &lt;token&gt;</code>, <code>Authorization: Bearer &lt;token&gt;</code>, or URL parameter <code>?token=&lt;token&gt;</code>.
                </div>
            </div>
            <div>
                <button type="button" class="button button-link-delete" onclick="regenerateApiToken()" style="color:#b91c1c; font-weight:600; text-decoration:none; border:1px solid #fecaca; padding:6px 12px; border-radius:4px; background:#fff;">
                    🔄 Regenerate / Rotate Token
                </button>
            </div>
        </div>

        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:20px; margin-top:10px;">
            <!-- Step 1: Lookup API -->
            <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:16px;">
                <div style="font-weight:700; color:#0d6efd; font-size:14px; margin-bottom:8px;">1. Extension Lookup API (Incoming Call Routing)</div>
                <div style="font-size:12px; color:#334155; margin-bottom:10px;">When a caller dials the Pilot Number with 5-digit extension, the IVR queries this API to get the <strong>Transaction ID</strong> and <strong>QR Owner Number</strong> to patch the call.</div>

                <div style="font-size:11px; font-weight:700; color:#64748b; text-transform:uppercase;">Endpoint (GET / POST)</div>
                <code style="display:block; background:#fff; padding:8px 10px; border-radius:5px; border:1px solid #cbd5e1; font-size:12px; margin:4px 0 10px; word-break:break-all;">
                    <?php echo esc_url( rest_url( 'qr-telephony/v1/lookup' ) ); ?>
                </code>

                <div style="font-size:11px; font-weight:700; color:#64748b; text-transform:uppercase;">Required Parameters</div>
                <ul style="font-size:12px; margin:4px 0 10px; padding-left:18px; color:#334155;">
                    <li><code>token</code> (Required, or pass via <code>X-API-KEY</code> header)</li>
                    <li><code>extension</code> (Required, 5 digits, e.g. <code>27608</code>)</li>
                    <li><code>calling_party_number</code> (Optional caller mobile, e.g. <code>+919876543210</code>)</li>
                    <li><code>pilot_number</code> (Optional gateway number)</li>
                </ul>

                <div style="font-size:11px; font-weight:700; color:#64748b; text-transform:uppercase;">Response (JSON)</div>
                <pre style="background:#1e293b; color:#38bdf8; padding:10px; border-radius:6px; font-size:11px; margin:4px 0 0; overflow-x:auto;">{
  "success": true,
  "transaction_id": "TXN-20261026091455-AB5OHJ",
  "qr_owner_number": "+919811223344",
  "extension": "27608",
  "pilot_number": "+919876543210",
  "status": "ringing"
}</pre>
            </div>

            <!-- Step 2: Call Complete Webhook -->
            <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:16px;">
                <div style="font-weight:700; color:#198754; font-size:14px; margin-bottom:8px;">2. Call Complete & CDR Webhook (Call Over)</div>
                <div style="font-size:12px; color:#334155; margin-bottom:10px;">When the call ends, the telephony provider passes the <strong>Transaction ID</strong>, <strong>Calling Party Number</strong>, <strong>Status</strong>, and <strong>Call Duration</strong> to update the table.</div>

                <div style="font-size:11px; font-weight:700; color:#64748b; text-transform:uppercase;">Endpoint (POST)</div>
                <code style="display:block; background:#fff; padding:8px 10px; border-radius:5px; border:1px solid #cbd5e1; font-size:12px; margin:4px 0 10px; word-break:break-all;">
                    <?php echo esc_url( rest_url( 'qr-telephony/v1/call-complete' ) ); ?>
                </code>

                <div style="font-size:11px; font-weight:700; color:#64748b; text-transform:uppercase;">Required Parameters (JSON or Form POST)</div>
                <ul style="font-size:12px; margin:4px 0 10px; padding-left:18px; color:#334155;">
                    <li><code>token</code> (Required, or pass via <code>X-API-KEY</code> header)</li>
                    <li><code>transaction_id</code> (Required, from Step 1)</li>
                    <li><code>calling_party_number</code> (Caller phone number)</li>
                    <li><code>status</code> (e.g. <code>completed</code>, <code>busy</code>, <code>no-answer</code>, <code>failed</code>)</li>
                    <li><code>call_duration</code> (Duration in seconds, e.g. <code>45</code>)</li>
                </ul>

                <div style="font-size:11px; font-weight:700; color:#64748b; text-transform:uppercase;">Response (JSON)</div>
                <pre style="background:#1e293b; color:#4ade80; padding:10px; border-radius:6px; font-size:11px; margin:4px 0 0; overflow-x:auto;">{
  "success": true,
  "message": "Call transaction updated successfully.",
  "transaction_id": "TXN-20261026091455-AB5OHJ",
  "status": "completed",
  "call_duration": 45,
  "calling_party_number": "+919988776655"
}</pre>
            </div>
        </div>
    </div>

    <!-- Summary KPI Cards -->
    <div class="qr-kpi-grid" style="display:grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap:15px; margin:20px 0;">
        <div class="qr-kpi-card" style="background:#fff; border-radius:10px; padding:18px 20px; border-left:4px solid #0d6efd; box-shadow:0 1px 3px rgba(0,0,0,0.06);">
            <div style="font-size:12px; color:#6c757d; text-transform:uppercase; font-weight:600;">Total Call Attempts</div>
            <div style="font-size:26px; font-weight:700; color:#1c1e21; margin-top:5px;"><?php echo number_format( $kpis['total_calls'] ); ?></div>
        </div>
        <div class="qr-kpi-card" style="background:#fff; border-radius:10px; padding:18px 20px; border-left:4px solid #198754; box-shadow:0 1px 3px rgba(0,0,0,0.06);">
            <div style="font-size:12px; color:#6c757d; text-transform:uppercase; font-weight:600;">Calls Today</div>
            <div style="font-size:26px; font-weight:700; color:#198754; margin-top:5px;"><?php echo number_format( $kpis['today_calls'] ); ?></div>
        </div>
        <div class="qr-kpi-card" style="background:#fff; border-radius:10px; padding:18px 20px; border-left:4px solid #6f42c1; box-shadow:0 1px 3px rgba(0,0,0,0.06);">
            <div style="font-size:12px; color:#6c757d; text-transform:uppercase; font-weight:600;">Unique QR Codes Called</div>
            <div style="font-size:26px; font-weight:700; color:#6f42c1; margin-top:5px;"><?php echo number_format( $kpis['unique_qrs'] ); ?></div>
        </div>
        <div class="qr-kpi-card" style="background:#fff; border-radius:10px; padding:18px 20px; border-left:4px solid #fd7e14; box-shadow:0 1px 3px rgba(0,0,0,0.06);">
            <div style="font-size:12px; color:#6c757d; text-transform:uppercase; font-weight:600;">Active Gateway Pilot</div>
            <div style="font-size:17px; font-weight:700; color:#1c1e21; margin-top:9px; font-family:monospace;">
                <?php echo $default_pilot ? esc_html( $default_pilot->display_number ) : 'None Active'; ?>
            </div>
        </div>
    </div>

    <!-- Filter & Search Bar -->
    <div class="tablenav top" style="margin-bottom:15px; background:#fff; padding:12px 15px; border:1px solid #e2e8f0; border-radius:8px;">
        <form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" style="display:flex; flex-wrap:wrap; gap:10px; align-items:center;">
            <input type="hidden" name="page" value="qr-project-call-logs">

            <input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="Search Transaction ID, QR, Ext, Number..." style="min-width:240px; height:36px;">

            <select name="status_filter" style="height:36px;">
                <option value="all" <?php selected( $status, '' ); ?>><?php _e( 'All Statuses', 'qr-project' ); ?></option>
                <option value="initiated" <?php selected( $status, 'initiated' ); ?>><?php _e( 'Initiated', 'qr-project' ); ?></option>
                <option value="ringing" <?php selected( $status, 'ringing' ); ?>><?php _e( 'Ringing', 'qr-project' ); ?></option>
                <option value="connected" <?php selected( $status, 'connected' ); ?>><?php _e( 'Connected', 'qr-project' ); ?></option>
                <option value="completed" <?php selected( $status, 'completed' ); ?>><?php _e( 'Completed', 'qr-project' ); ?></option>
                <option value="busy" <?php selected( $status, 'busy' ); ?>><?php _e( 'Busy', 'qr-project' ); ?></option>
                <option value="no-answer" <?php selected( $status, 'no-answer' ); ?>><?php _e( 'No Answer', 'qr-project' ); ?></option>
                <option value="failed" <?php selected( $status, 'failed' ); ?>><?php _e( 'Failed / Cancelled', 'qr-project' ); ?></option>
            </select>

            <input type="date" name="date_from" value="<?php echo esc_attr( $date_from ); ?>" title="<?php esc_attr_e( 'From Date', 'qr-project' ); ?>" style="height:36px;">
            <input type="date" name="date_to" value="<?php echo esc_attr( $date_to ); ?>" title="<?php esc_attr_e( 'To Date', 'qr-project' ); ?>" style="height:36px;">

            <select name="contact_type" style="height:36px;">
                <option value="" <?php selected( $contact_type, '' ); ?>><?php _e( 'All Contacts', 'qr-project' ); ?></option>
                <option value="primary" <?php selected( $contact_type, 'primary' ); ?>><?php _e( 'Primary Contact', 'qr-project' ); ?></option>
                <option value="alternate" <?php selected( $contact_type, 'alternate' ); ?>><?php _e( 'Alternate Contact', 'qr-project' ); ?></option>
            </select>

            <select name="pilot_number" style="height:36px;">
                <option value="all" <?php selected( $pilot_number, '' ); ?>><?php _e( 'All Pilot Numbers', 'qr-project' ); ?></option>
                <?php foreach ( $pilot_options as $p_num ) : ?>
                    <option value="<?php echo esc_attr( $p_num ); ?>" <?php selected( $pilot_number, $p_num ); ?>><?php echo esc_html( $p_num ); ?></option>
                <?php endforeach; ?>
            </select>

            <select name="duration_filter" style="height:36px;">
                <option value="" <?php selected( $duration_filter, '' ); ?>><?php _e( 'Any Duration', 'qr-project' ); ?></option>
                <option value="connected" <?php selected( $duration_filter, 'connected' ); ?>><?php _e( 'Talked (> 0s)', 'qr-project' ); ?></option>
                <option value="zero" <?php selected( $duration_filter, 'zero' ); ?>><?php _e( 'Unanswered (0s)', 'qr-project' ); ?></option>
            </select>

            <button type="submit" class="button button-primary" style="height:36px;"><?php _e( 'Filter Logs', 'qr-project' ); ?></button>

            <a href="<?php echo esc_url( $export_url ); ?>" class="button button-secondary" style="height:36px; line-height:34px; background:#198754; border-color:#198754; color:#fff; font-weight:600;">
                📥 <?php _e( 'Download CSV', 'qr-project' ); ?>
            </a>

            <?php if ( $has_active_filters ) : ?>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=qr-project-call-logs' ) ); ?>" class="button" style="height:36px; line-height:34px;"><?php _e( 'Clear Filters', 'qr-project' ); ?></a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Transactions Data Table -->
    <table class="wp-list-table widefat fixed striped table-view-list">
        <thead>
            <tr>
                <th scope="col" style="width:170px;"><?php _e( 'Transaction ID', 'qr-project' ); ?></th>
                <th scope="col" style="width:145px;"><?php _e( 'Date & Time', 'qr-project' ); ?></th>
                <th scope="col" style="width:130px;"><?php _e( 'QR Code', 'qr-project' ); ?></th>
                <th scope="col" style="width:140px;"><?php _e( 'Owner Number', 'qr-project' ); ?></th>
                <th scope="col" style="width:90px; text-align:center;"><?php _e( 'Extension', 'qr-project' ); ?></th>
                <th scope="col" style="width:140px;"><?php _e( 'Pilot Number', 'qr-project' ); ?></th>
                <th scope="col" style="width:160px;"><?php _e( 'Dial String', 'qr-project' ); ?></th>
                <th scope="col" style="width:130px;"><?php _e( 'Calling Party', 'qr-project' ); ?></th>
                <th scope="col" style="width:100px; text-align:center;"><?php _e( 'Status', 'qr-project' ); ?></th>
                <th scope="col" style="width:80px; text-align:center;"><?php _e( 'Duration', 'qr-project' ); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php if ( ! empty( $transactions ) ) : ?>
                <?php foreach ( $transactions as $t ) : ?>
                    <tr>
                        <!-- Transaction ID -->
                        <td>
                            <strong style="font-family:monospace; font-size:12px; color:#0d6efd;"><?php echo esc_html( $t->transaction_id ); ?></strong>
                        </td>

                        <!-- Date & Time -->
                        <td>
                            <span style="font-size:12px; color:#495057;">
                                <?php echo esc_html( date_i18n( 'M j, Y H:i:s', strtotime( $t->created_at ) ) ); ?>
                            </span>
                        </td>

                        <!-- QR Code -->
                        <td>
                            <a href="<?php echo esc_url( home_url( '/contact-qr/?qr_id=' . $t->qr_code ) ); ?>" target="_blank" style="font-family:monospace; font-weight:600; text-decoration:none;" title="<?php esc_attr_e( 'View Scanned Contact Page', 'qr-project' ); ?>">
                                <?php echo esc_html( $t->qr_code ); ?> ↗
                            </a>
                        </td>

                        <!-- Target Owner Number -->
                        <td>
                            <span style="font-family:monospace; font-size:13px; font-weight:600; color:#1c1e21;">
                                <?php echo esc_html( $t->qr_owner_number ); ?>
                            </span>
                            <div style="font-size:10px; color:#6c757d; text-transform:uppercase;">
                                <?php echo ( $t->contact_type === 'alternate' ) ? 'Alternate Contact' : 'Primary Contact'; ?>
                            </div>
                        </td>

                        <!-- Dynamic 5-Digit Extension -->
                        <td style="text-align:center;">
                            <span style="display:inline-block; background:#0d6efd; color:#fff; font-family:monospace; font-size:13px; font-weight:700; padding:3px 8px; border-radius:5px; letter-spacing:1px;">
                                <?php echo esc_html( $t->extension ); ?>
                            </span>
                        </td>

                        <!-- Pilot Gateway Number -->
                        <td>
                            <span style="font-family:monospace; font-size:13px; color:#212529;">
                                <?php echo esc_html( $t->pilot_number ); ?>
                            </span>
                        </td>

                        <!-- Dial String (<pilot>,<extension>) -->
                        <td>
                            <a href="<?php echo esc_url( 'tel:' . $t->pilot_number . ',' . $t->extension ); ?>" style="font-family:monospace; font-size:12px; color:#198754; font-weight:600; text-decoration:none;" title="Click to test dialer format">
                                📞 <?php echo esc_html( $t->pilot_number . ',' . $t->extension ); ?>
                            </a>
                        </td>

                        <!-- Calling Party Number -->
                        <td>
                            <?php if ( ! empty( $t->calling_party_number ) ) : ?>
                                <span style="font-family:monospace; font-size:13px; color:#212529;">
                                    <?php echo esc_html( $t->calling_party_number ); ?>
                                </span>
                            <?php else : ?>
                                <span style="color:#adb5bd; font-size:12px; font-style:italic;">— (Pending IVR)</span>
                            <?php endif; ?>
                        </td>

                        <!-- Status Badge -->
                        <td style="text-align:center;">
                            <?php
                            $badge_color = '#6c757d';
                            $badge_bg    = '#e9ecef';
                            $status_lbl  = ucfirst( $t->status );

                            switch ( $t->status ) {
                                case 'initiated':
                                    $badge_color = '#0c5460';
                                    $badge_bg    = '#d1ecf1';
                                    break;
                                case 'ringing':
                                    $badge_color = '#856404';
                                    $badge_bg    = '#fff3cd';
                                    break;
                                case 'connected':
                                    $badge_color = '#155724';
                                    $badge_bg    = '#d4edda';
                                    break;
                                case 'completed':
                                    $badge_color = '#004085';
                                    $badge_bg    = '#cce5ff';
                                    break;
                                case 'busy':
                                case 'no-answer':
                                    $badge_color = '#856404';
                                    $badge_bg    = '#ffe8cc';
                                    break;
                                case 'failed':
                                    $badge_color = '#721c24';
                                    $badge_bg    = '#f8d7da';
                                    break;
                            }
                            ?>
                            <span style="display:inline-block; font-size:11px; font-weight:700; text-transform:uppercase; padding:3px 8px; border-radius:12px; background:<?php echo esc_attr( $badge_bg ); ?>; color:<?php echo esc_attr( $badge_color ); ?>;">
                                <?php echo esc_html( $status_lbl ); ?>
                            </span>
                        </td>

                        <!-- Duration -->
                        <td style="text-align:center;">
                            <span style="font-size:12px; font-weight:600; color:#495057;">
                                <?php echo esc_html( intval( $t->call_duration ) ); ?>s
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else : ?>
                <tr>
                    <td colspan="10" style="text-align:center; padding:35px 20px;">
                        <div style="font-size:15px; color:#6c757d; font-weight:600; margin-bottom:6px;">No Call Activity Found</div>
                        <div style="font-size:13px; color:#adb5bd;">Call transactions will appear here in real time as soon as a scanner taps to call an active QR code item.</div>
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <!-- Pagination -->
    <?php if ( $total_pages > 1 ) : ?>
        <div class="tablenav bottom" style="margin-top:15px;">
            <div class="tablenav-pages">
                <span class="displaying-num"><?php printf( _n( '%s item', '%s items', $total_items, 'qr-project' ), number_format_i18n( $total_items ) ); ?></span>
                <?php
                echo paginate_links( array(
                    'base'      => add_query_arg( 'paged', '%#%' ),
                    'format'    => '',
                    'prev_text' => '&laquo;',
                    'next_text' => '&raquo;',
                    'total'     => $total_pages,
                    'current'   => $current_page,
                ) );
                ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
function toggleTokenVisibility() {
    var inp = document.getElementById('telephony-token-input');
    var btn = document.getElementById('btn-toggle-token');
    if (inp.type === 'password') {
        inp.type = 'text';
        btn.textContent = '🙈 Hide';
    } else {
        inp.type = 'password';
        btn.textContent = '👁️ Show';
    }
}

function copyTokenToClipboard() {
    var inp = document.getElementById('telephony-token-input');
    var origType = inp.type;
    inp.type = 'text';
    inp.select();
    inp.setSelectionRange(0, 99999);
    navigator.clipboard.writeText(inp.value).then(function() {
        alert('API Token copied to clipboard!');
        inp.type = origType;
    }).catch(function() {
        document.execCommand('copy');
        alert('API Token copied!');
        inp.type = origType;
    });
}

function regenerateApiToken() {
    if (!confirm('WARNING: Regenerating the API Token will immediately revoke the current token. Any IVR / telephony gateway using the old token will be blocked until updated. Do you want to continue?')) {
        return;
    }

    jQuery.ajax({
        url: ajaxurl,
        type: 'POST',
        data: {
            action: 'qr_regenerate_telephony_token',
            security: '<?php echo wp_create_nonce( 'qr_admin_nonce' ); ?>'
        },
        success: function(res) {
            if (res && res.success && res.data) {
                var inp = document.getElementById('telephony-token-input');
                inp.value = res.data.token;
                inp.type = 'text';
                document.getElementById('btn-toggle-token').textContent = '🙈 Hide';
                alert(res.data.message);
            } else {
                alert((res && res.data && res.data.message) ? res.data.message : 'Failed to regenerate token.');
            }
        },
        error: function() {
            alert('Server communication error. Please try again.');
        }
    });
}
</script>
