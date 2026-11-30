<?php
/**
 * Standalone Client Dashboard Template
 */
show_admin_bar( false );
if ( ! is_user_logged_in() ) {
    wp_redirect( home_url( '/client-login/' ) );
    exit;
}

$current_user = wp_get_current_user();
$roles = (array) $current_user->roles;
if ( ! in_array( 'qr_client', $roles ) && ! in_array( 'administrator', $roles ) ) {
    wp_die( 'Access denied. You do not have permissions for the Client Portal.' );
}

$client_id = $current_user->ID;

// Retrieve Client profile info
$client_name    = $current_user->display_name;
$client_email   = $current_user->user_email;
$client_phone   = get_user_meta( $client_id, 'qr_phone', true );
$client_address = get_user_meta( $client_id, 'qr_address', true );
$client_tax_id  = get_user_meta( $client_id, 'qr_tax_id', true );

// Retrieve Metrics
$metrics = QR_Project_Client_Auth::get_client_metrics( $client_id );

// Retrieve Client Plans
$client_plans = QR_Project_Clients::get_client_plans( $client_id );

// Retrieve Customers
$search_cust = isset( $_GET['cust_s'] ) ? sanitize_text_field( $_GET['cust_s'] ) : '';
$customers   = QR_Project_Client_Auth::get_client_customers( $client_id, $search_cust );

// Retrieve QRs with filters
$filter_status  = isset( $_GET['qr_status'] ) ? sanitize_text_field( $_GET['qr_status'] ) : '';
$filter_plan    = isset( $_GET['qr_plan'] ) ? intval( $_GET['qr_plan'] ) : 0;
$filter_request = isset( $_GET['req_id'] ) ? intval( $_GET['req_id'] ) : 0;
$search_qr      = isset( $_GET['qr_s'] ) ? sanitize_text_field( $_GET['qr_s'] ) : '';

$qrcodes = QR_Project_Client_Auth::get_client_qrcodes( $client_id, array(
    'status'     => $filter_status,
    'plan_id'    => $filter_plan,
    'request_id' => $filter_request,
    'search'     => $search_qr,
) );

// Retrieve QR Requests
$requests = QR_Project_Client_Auth::get_client_requests( $client_id );

// Active Tab
$active_tab = isset( $_GET['tab'] ) ? sanitize_text_field( $_GET['tab'] ) : 'overview';
$valid_tabs = array( 'overview', 'customers', 'qrcodes', 'requests', 'account' );
if ( ! in_array( $active_tab, $valid_tabs ) ) {
    $active_tab = 'overview';
}
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Client Portal Dashboard — QR Project</title>
    <?php wp_head(); ?>
    <style>
        #wpadminbar {
            display: none !important;
        }
        html {
            margin-top: 0 !important;
        }
        * html body {
            margin-top: 0 !important;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: #f1f5f9;
            color: #1e293b;
            margin: 0;
            padding: 0;
            line-height: 1.5;
        }
        /* Top Navigation Header */
        .top-navbar {
            background: #0f172a;
            color: #ffffff;
            padding: 14px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        .top-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 18px;
            font-weight: 700;
            color: #ffffff;
            text-decoration: none;
        }
        .brand-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
            background: #2563eb;
            color: #ffffff;
            border-radius: 8px;
            font-size: 18px;
        }
        .top-user-menu {
            display: flex;
            align-items: center;
            gap: 16px;
        }
        .client-pill {
            background: rgba(255,255,255,0.12);
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 13px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .client-pill strong {
            color: #93c5fd;
        }
        .btn-logout {
            background: #dc2626;
            color: #ffffff;
            padding: 7px 15px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            transition: background 0.15s;
        }
        .btn-logout:hover {
            background: #b91c1c;
        }

        /* Layout Container */
        .portal-layout {
            display: flex;
            min-height: calc(100vh - 65px);
        }

        /* Sidebar Navigation */
        .portal-sidebar {
            width: 250px;
            background: #ffffff;
            border-right: 1px solid #e2e8f0;
            padding: 20px 0;
            flex-shrink: 0;
        }
        .sidebar-menu {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        .sidebar-menu li a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 13px 24px;
            color: #475569;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.15s;
            border-left: 4px solid transparent;
        }
        .sidebar-menu li a:hover {
            background: #f8fafc;
            color: #2563eb;
        }
        .sidebar-menu li.active a {
            background: #eff6ff;
            color: #1d4ed8;
            border-left-color: #2563eb;
        }
        .sidebar-badge {
            margin-left: auto;
            background: #e2e8f0;
            color: #334155;
            font-size: 11px;
            padding: 2px 7px;
            border-radius: 10px;
            font-weight: 700;
        }
        .sidebar-badge.highlight {
            background: #dbeafe;
            color: #1d4ed8;
        }

        /* Main Workspace Content */
        .portal-content {
            flex-grow: 1;
            padding: 30px;
            overflow-x: hidden;
        }
        .section-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 25px;
        }
        .section-header h2 {
            margin: 0;
            font-size: 24px;
            font-weight: 700;
            color: #0f172a;
        }
        .section-header p {
            margin: 4px 0 0;
            font-size: 14px;
            color: #64748b;
        }

        /* KPI Metric Cards Grid */
        .metrics-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
            gap: 18px;
            margin-bottom: 30px;
        }
        .metric-card {
            background: #ffffff;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 1px 4px rgba(0,0,0,0.05);
            border: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            gap: 16px;
        }
        .metric-icon-box {
            width: 48px;
            height: 48px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            flex-shrink: 0;
        }
        .metric-title {
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #64748b;
            margin-bottom: 4px;
        }
        .metric-value {
            font-size: 26px;
            font-weight: 800;
            color: #0f172a;
            line-height: 1;
        }

        /* Action Buttons */
        .btn-action {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            background: #2563eb;
            color: #ffffff;
            padding: 9px 16px;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            border: none;
            cursor: pointer;
            transition: background 0.15s;
        }
        .btn-action:hover {
            background: #1d4ed8;
        }
        .btn-action.btn-secondary {
            background: #ffffff;
            color: #334155;
            border: 1px solid #cbd5e1;
        }
        .btn-action.btn-secondary:hover {
            background: #f8fafc;
            border-color: #94a3b8;
        }

        /* Data Card & Table Styling */
        .data-card {
            background: #ffffff;
            border-radius: 10px;
            box-shadow: 0 1px 4px rgba(0,0,0,0.05);
            border: 1px solid #e2e8f0;
            overflow: hidden;
            margin-bottom: 25px;
        }
        .data-card-header {
            padding: 16px 20px;
            border-bottom: 1px solid #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
        }
        .data-card-title {
            margin: 0;
            font-size: 16px;
            font-weight: 700;
            color: #0f172a;
        }
        .filter-bar {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        .filter-input {
            padding: 8px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 13px;
            outline: none;
        }
        .filter-input:focus {
            border-color: #2563eb;
        }

        .portal-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
            text-align: left;
        }
        .portal-table th {
            background: #f8fafc;
            color: #475569;
            font-weight: 700;
            padding: 12px 18px;
            border-bottom: 1px solid #e2e8f0;
            text-transform: uppercase;
            font-size: 11px;
            letter-spacing: 0.5px;
        }
        .portal-table td {
            padding: 13px 18px;
            border-bottom: 1px solid #f1f5f9;
            color: #334155;
            vertical-align: middle;
        }
        .portal-table tr:last-child td {
            border-bottom: none;
        }
        .portal-table tr:hover td {
            background: #f8fafc;
        }

        /* Status Badges */
        .badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        .badge-act {
            background: #dcfce7;
            color: #15803d;
            border: 1px solid #bbf7d0;
        }
        .badge-gen {
            background: #e0f2fe;
            color: #0369a1;
            border: 1px solid #bae6fd;
        }
        .badge-sus {
            background: #fee2e2;
            color: #b91c1c;
            border: 1px solid #fecaca;
        }
        .badge-pending {
            background: #fef3c7;
            color: #b45309;
            border: 1px solid #fde68a;
        }

        /* Buttons Inside Tables */
        .btn-table-action {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 5px 10px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #334155;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.15s;
        }
        .btn-table-action:hover {
            background: #f1f5f9;
        }
        .btn-table-suspend {
            color: #dc2626;
            border-color: #fecaca;
            background: #fef2f2;
        }
        .btn-table-suspend:hover {
            background: #dc2626;
            color: #ffffff;
        }
        .btn-table-activate {
            color: #16a34a;
            border-color: #bbf7d0;
            background: #f0fdf4;
        }
        .btn-table-activate:hover {
            background: #16a34a;
            color: #ffffff;
        }

        /* Modals */
        .custom-modal {
            display: none;
            position: fixed;
            z-index: 99999;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            background: rgba(15, 23, 42, 0.65);
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .custom-modal.show {
            display: flex;
        }
        .modal-box {
            background: #ffffff;
            border-radius: 12px;
            width: 100%;
            max-width: 650px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 20px 40px rgba(0,0,0,0.25);
            border: 1px solid #e2e8f0;
        }
        .modal-header {
            padding: 18px 24px;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .modal-header h3 {
            margin: 0;
            font-size: 18px;
            color: #0f172a;
        }
        .modal-close-btn {
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: #64748b;
        }
        .modal-body {
            padding: 24px;
        }

        /* Form Controls */
        .form-row {
            margin-bottom: 18px;
        }
        .form-row label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #334155;
            margin-bottom: 6px;
        }
        .form-row input, 
        .form-row select, 
        .form-row textarea {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 14px;
            outline: none;
            color: #0f172a;
        }
        .form-row input:focus,
        .form-row select:focus,
        .form-row textarea:focus {
            border-color: #2563eb;
        }

        /* Customer Items List inside Modal */
        .customer-item-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 14px;
            margin-bottom: 14px;
        }
        .customer-item-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 8px;
        }
        .customer-item-photos {
            display: flex;
            gap: 8px;
            margin-top: 10px;
            flex-wrap: wrap;
        }
        .customer-item-thumb {
            width: 70px;
            height: 70px;
            border-radius: 6px;
            object-fit: cover;
            border: 1px solid #cbd5e1;
            cursor: pointer;
        }

        @media (max-width: 768px) {
            .portal-layout {
                flex-direction: column;
            }
            .portal-sidebar {
                width: 100%;
                border-right: none;
                border-bottom: 1px solid #e2e8f0;
                padding: 10px 0;
            }
            .portal-content {
                padding: 20px 15px;
            }
        }
    </style>
</head>
<body>

<!-- Top Navigation -->
<nav class="top-navbar">
    <a href="<?php echo esc_url( home_url( '/client-dashboard/' ) ); ?>" class="top-brand">
        <span class="brand-icon">🏢</span>
        <span>QR Project — Client Portal</span>
    </a>

    <div class="top-user-menu">
        <div class="client-pill">
            <span>👤</span>
            <span>Signed in: <strong><?php echo esc_html( $client_name ); ?></strong></span>
        </div>
        <a href="<?php echo esc_url( home_url( '/client-logout/' ) ); ?>" class="btn-logout">Sign Out</a>
    </div>
</nav>

<div class="portal-layout">
    <!-- Sidebar Navigation -->
    <aside class="portal-sidebar">
        <ul class="sidebar-menu">
            <li class="<?php echo $active_tab === 'overview' ? 'active' : ''; ?>">
                <a href="<?php echo esc_url( home_url( '/client-dashboard/?tab=overview' ) ); ?>">
                    <span>📊</span>
                    <span>Dashboard Overview</span>
                </a>
            </li>
            <li class="<?php echo $active_tab === 'customers' ? 'active' : ''; ?>">
                <a href="<?php echo esc_url( home_url( '/client-dashboard/?tab=customers' ) ); ?>">
                    <span>👥</span>
                    <span>Customer Management</span>
                    <span class="sidebar-badge <?php echo $metrics['total_customers'] > 0 ? 'highlight' : ''; ?>"><?php echo $metrics['total_customers']; ?></span>
                </a>
            </li>
            <li class="<?php echo $active_tab === 'qrcodes' ? 'active' : ''; ?>">
                <a href="<?php echo esc_url( home_url( '/client-dashboard/?tab=qrcodes' ) ); ?>">
                    <span>🏷️</span>
                    <span>QR Code Management</span>
                    <span class="sidebar-badge"><?php echo $metrics['total_qrs']; ?></span>
                </a>
            </li>
            <li class="<?php echo $active_tab === 'requests' ? 'active' : ''; ?>">
                <a href="<?php echo esc_url( home_url( '/client-dashboard/?tab=requests' ) ); ?>">
                    <span>📦</span>
                    <span>QR Batch Requests</span>
                    <?php if ( $metrics['pending_requests'] > 0 ) : ?>
                        <span class="sidebar-badge highlight"><?php echo $metrics['pending_requests']; ?> Pending</span>
                    <?php endif; ?>
                </a>
            </li>
            <li class="<?php echo $active_tab === 'account' ? 'active' : ''; ?>">
                <a href="<?php echo esc_url( home_url( '/client-dashboard/?tab=account' ) ); ?>">
                    <span>⚙️</span>
                    <span>Account & Plans</span>
                </a>
            </li>
        </ul>
    </aside>

    <!-- Main Workspace -->
    <main class="portal-content">

        <?php if ( $active_tab === 'overview' ) : ?>
            <!-- TAB 1: OVERVIEW -->
            <div class="section-header">
                <div>
                    <h2>Welcome back, <?php echo esc_html( $client_name ); ?>!</h2>
                    <p>Overview of your generated QR inventory, registered customers, and subscription plans.</p>
                </div>
                <div style="display:flex; gap:10px;">
                    <button type="button" class="btn-action" onclick="openRequestModal()">+ Request New QR Batch</button>
                    <a href="<?php echo esc_url( home_url( '/client-dashboard/?tab=qrcodes' ) ); ?>" class="btn-action btn-secondary">View All QRs &rarr;</a>
                </div>
            </div>

            <!-- KPI Cards -->
            <div class="metrics-grid">
                <div class="metric-card">
                    <div class="metric-icon-box" style="background:#eff6ff; color:#2563eb;">🏷️</div>
                    <div>
                        <div class="metric-title">Total QR Codes</div>
                        <div class="metric-value"><?php echo number_format( $metrics['total_qrs'] ); ?></div>
                        <small style="color:#64748b; font-size:11px;">All issued batches</small>
                    </div>
                </div>
                <div class="metric-card">
                    <div class="metric-icon-box" style="background:#f0fdf4; color:#16a34a;">✓</div>
                    <div>
                        <div class="metric-title">Activated (In Use)</div>
                        <div class="metric-value" style="color:#16a34a;"><?php echo number_format( $metrics['activated_qrs'] ); ?></div>
                        <small style="color:#16a34a; font-size:11px;">Validity clock running</small>
                    </div>
                </div>
                <div class="metric-card">
                    <div class="metric-icon-box" style="background:#fefce8; color:#0284c7;">📦</div>
                    <div>
                        <div class="metric-title">In Stock (Non-Activated)</div>
                        <div class="metric-value" style="color:#0284c7;"><?php echo number_format( $metrics['generated_qrs'] ); ?></div>
                        <small style="color:#64748b; font-size:11px;">Clock starts on scan</small>
                    </div>
                </div>
                <div class="metric-card">
                    <div class="metric-icon-box" style="background:#fef2f2; color:#dc2626;">⏸️</div>
                    <div>
                        <div class="metric-title">Suspended QRs</div>
                        <div class="metric-value" style="color:#dc2626;"><?php echo number_format( $metrics['suspended_qrs'] ); ?></div>
                        <small style="color:#64748b; font-size:11px;">Temporarily locked</small>
                    </div>
                </div>
                <div class="metric-card">
                    <div class="metric-icon-box" style="background:#faf5ff; color:#9333ea;">👥</div>
                    <div>
                        <div class="metric-title">Registered Customers</div>
                        <div class="metric-value" style="color:#9333ea;"><?php echo number_format( $metrics['total_customers'] ); ?></div>
                        <small style="color:#64748b; font-size:11px;">Unique active users</small>
                    </div>
                </div>
                <div class="metric-card">
                    <div class="metric-icon-box" style="background:#f8fafc; color:#0284c7;">📑</div>
                    <div>
                        <div class="metric-title">Active Plans</div>
                        <div class="metric-value"><?php echo number_format( $metrics['active_plans'] ); ?></div>
                        <small style="color:#64748b; font-size:11px;">Subscribed subscriptions</small>
                    </div>
                </div>
            </div>

            <!-- Active Subscription Plans Preview -->
            <div class="data-card">
                <div class="data-card-header">
                    <h3 class="data-card-title">📋 Subscribed QR Plans</h3>
                    <button type="button" class="btn-action" onclick="openRequestModal()">Request QR Batch</button>
                </div>
                <table class="portal-table">
                    <thead>
                        <tr>
                            <th>Plan Name</th>
                            <th>Bundle Pack Size</th>
                            <th>Plan Validity</th>
                            <th>Subscription Period</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ( empty( $client_plans ) ) : ?>
                            <tr>
                                <td colspan="6" style="text-align:center; padding:30px; color:#64748b;">No subscription plans are mapped to your account yet. Please contact the administrator.</td>
                            </tr>
                        <?php else : ?>
                            <?php foreach ( $client_plans as $cp ) : 
                                $is_active = ( $cp->status == 1 && ! $cp->is_expired );
                                $remaining_days = max( 0, ceil( ( strtotime( $cp->end_date ) - time() ) / 86400 ) );
                            ?>
                                <tr>
                                    <td><strong><?php echo esc_html( $cp->plan_name ); ?></strong> (<code><?php echo esc_html( $cp->plan_code ); ?></code>)</td>
                                    <td>📦 <?php echo intval( $cp->bundle_quantity ); ?> QRs / Pack</td>
                                    <td><?php echo intval( $cp->duration_days ); ?> Days</td>
                                    <td>
                                        <?php echo date( 'd M Y', strtotime( $cp->start_date ) ); ?> &rarr; <?php echo date( 'd M Y', strtotime( $cp->end_date ) ); ?>
                                        <br><small style="color:#64748b;"><?php echo $remaining_days; ?> days remaining</small>
                                    </td>
                                    <td>
                                        <?php if ( $is_active ) : ?>
                                            <span class="badge badge-act">Active</span>
                                        <?php else : ?>
                                            <span class="badge badge-sus">Expired / Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="white-space:nowrap;">
                                        <?php if ( $is_active ) : ?>
                                            <button type="button" class="btn-table-action" onclick="openRequestModal(<?php echo $cp->client_plan_id; ?>)">+ Request QRs</button>
                                            <button type="button" class="btn-table-action btn-table-suspend" style="margin-left:6px;" onclick="toggleClientPlan(<?php echo $cp->client_plan_id; ?>, 0, '<?php echo esc_js( $cp->plan_name ); ?>')">⏸️ Suspend Plan</button>
                                        <?php else : ?>
                                            <?php if ( $cp->is_expired ) : ?>
                                                <span style="color:#94a3b8; font-size:12px;">Renew Required</span>
                                            <?php else : ?>
                                                <button type="button" class="btn-table-action btn-table-reactivate" onclick="toggleClientPlan(<?php echo $cp->client_plan_id; ?>, 1, '<?php echo esc_js( $cp->plan_name ); ?>')">▶️ Reactivate Plan</button>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        <?php elseif ( $active_tab === 'customers' ) : ?>
            <!-- TAB 2: CUSTOMER MANAGEMENT -->
            <div class="section-header">
                <div>
                    <h2>👥 Customer Management</h2>
                    <p>Directory of end-customers who have scanned and activated QR codes assigned to your business.</p>
                </div>
            </div>

            <div class="data-card">
                <div class="data-card-header">
                    <h3 class="data-card-title">Customers (<?php echo count( $customers ); ?>)</h3>
                    <form method="get" class="filter-bar">
                        <input type="hidden" name="tab" value="customers">
                        <input type="text" name="cust_s" value="<?php echo esc_attr( $search_cust ); ?>" class="filter-input" placeholder="Search by name, email, phone...">
                        <button type="submit" class="btn-action btn-secondary">Search</button>
                        <?php if ( ! empty( $search_cust ) ) : ?>
                            <a href="<?php echo esc_url( home_url( '/client-dashboard/?tab=customers' ) ); ?>" class="btn-action btn-secondary" style="font-size:12px;">Clear</a>
                        <?php endif; ?>
                    </form>
                </div>

                <table class="portal-table">
                    <thead>
                        <tr>
                            <th>Customer Name</th>
                            <th>Login Email</th>
                            <th>Primary Mobile</th>
                            <th>Alternate Mobile</th>
                            <th>Customer Status</th>
                            <th>QRs Linked</th>
                            <th>Registered Date</th>
                            <th style="text-align:right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ( empty( $customers ) ) : ?>
                            <tr>
                                <td colspan="8" style="text-align:center; padding:35px; color:#64748b;">
                                    <?php echo ! empty( $search_cust ) ? 'No customers found matching your search.' : 'No customers have activated your QR codes yet.'; ?>
                                </td>
                            </tr>
                        <?php else : ?>
                            <?php foreach ( $customers as $cust ) : 
                                $is_suspended = ! empty( $cust['is_client_suspended'] );
                                $is_admin_suspended = ! empty( $cust['is_admin_suspended'] );
                            ?>
                                <tr>
                                    <td>
                                        <a href="javascript:void(0)" onclick="viewCustomerItems(<?php echo $cust['id']; ?>)" style="color:#2563eb; font-weight:700; text-decoration:none; display:inline-flex; align-items:center; gap:5px;" title="Click to view Customer QR codes, items & photographs">
                                            <span><?php echo esc_html( $cust['name'] ); ?></span>
                                            <span style="font-size:12px; color:#60a5fa;">↗</span>
                                        </a>
                                    </td>
                                    <td><?php echo esc_html( $cust['email'] ); ?></td>
                                    <td>
                                        <code><?php echo esc_html( $cust['primary_mobile'] ? $cust['primary_mobile'] : '—' ); ?></code>
                                        <?php if ( $cust['is_verified'] ) : ?>
                                            <span style="color:#16a34a; font-size:11px;" title="Verified Mobile">✓</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo esc_html( $cust['alt_mobile'] ? $cust['alt_mobile'] : '—' ); ?></td>
                                    <td>
                                        <?php if ( $is_admin_suspended ) : ?>
                                            <span class="badge" style="background:#fee2e2; color:#dc2626; border:1px solid #fecaca; font-weight:700;">⏸ Suspended</span>
                                            <br><span style="font-size:10.5px; color:#991b1b; display:inline-block; margin-top:2px; font-weight:600;">by Administrator</span>
                                        <?php elseif ( $is_suspended ) : ?>
                                            <span class="badge" style="background:#fee2e2; color:#dc2626; border:1px solid #fecaca; font-weight:700;">⏸ Suspended</span>
                                            <?php if ( ! empty( $cust['suspended_by'] ) ) : ?>
                                                <br><span style="font-size:10.5px; color:#991b1b; display:inline-block; margin-top:2px;">by <?php echo esc_html( $cust['suspended_by'] ); ?></span>
                                            <?php endif; ?>
                                        <?php else : ?>
                                            <span class="badge" style="background:#dcfce7; color:#16a34a; border:1px solid #bbf7d0; font-weight:700;">● Active</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge badge-act" title="Active QR Codes"><?php echo isset( $cust['active_qrs'] ) ? $cust['active_qrs'] : $cust['total_qrs']; ?> Active</span>
                                        <?php if ( ! empty( $cust['suspended_qrs'] ) && $cust['suspended_qrs'] > 0 ) : ?>
                                            <span class="badge" style="background:#fee2e2; color:#dc2626; border:1px solid #fecaca; margin-left:3px;" title="Suspended QR Codes"><?php echo $cust['suspended_qrs']; ?> Suspended</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo esc_html( $cust['registered_date'] ); ?></td>
                                    <td style="text-align:right; white-space:nowrap;">
                                        <button type="button" class="btn-table-action" onclick="viewCustomerItems(<?php echo $cust['id']; ?>)">
                                            🔍 View Items & Photos
                                        </button>
                                        <?php if ( $is_admin_suspended ) : ?>
                                            <button type="button" class="btn-table-action" style="background:#f1f5f9; color:#94a3b8; border-color:#cbd5e1; cursor:not-allowed;" title="Suspended by Administrator. Only Admin can reactivate." disabled>
                                                🔒 Suspended by Admin
                                            </button>
                                        <?php elseif ( $is_suspended ) : ?>
                                            <button type="button" class="btn-table-action" style="color:#16a34a; border-color:#bbf7d0; background:#f0fdf4;" onclick="toggleCustomerStatus(<?php echo $cust['id']; ?>, 'activated', '<?php echo esc_js( $cust['name'] ); ?>')">
                                                ▶️ Reactivate
                                            </button>
                                        <?php else : ?>
                                            <button type="button" class="btn-table-action" style="color:#dc2626; border-color:#fecaca; background:#fff5f5;" onclick="toggleCustomerStatus(<?php echo $cust['id']; ?>, 'suspended', '<?php echo esc_js( $cust['name'] ); ?>')">
                                                ⏸️ Suspend
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        <?php elseif ( $active_tab === 'qrcodes' ) : ?>
            <!-- TAB 3: QR CODE MANAGEMENT -->
            <div class="section-header">
                <div>
                    <h2>🏷️ QR Code Management</h2>
                    <p>Track, filter, suspend, and view audit history for all QR codes generated for your client account.</p>
                </div>
                <div style="display:flex; gap:10px;">
                    <button type="button" class="btn-action" onclick="openRequestModal()">+ Request Batch</button>
                    <button type="button" class="btn-action btn-secondary" onclick="exportQRsToCSV()">📊 Export CSV</button>
                </div>
            </div>

            <div class="data-card">
                <div class="data-card-header">
                    <h3 class="data-card-title">QR Code Inventory (<?php echo count( $qrcodes ); ?>)</h3>
                    
                    <form method="get" class="filter-bar">
                        <input type="hidden" name="tab" value="qrcodes">

                        <input type="text" name="qr_s" value="<?php echo esc_attr( $search_qr ); ?>" class="filter-input" placeholder="Search QR Code / Pack...">

                        <select name="qr_status" class="filter-input">
                            <option value="">All Statuses</option>
                            <option value="activated" <?php selected( $filter_status, 'activated' ); ?>>Activated (In Use)</option>
                            <option value="generated" <?php selected( $filter_status, 'generated' ); ?>>In Stock (Non-Activated)</option>
                            <option value="suspended" <?php selected( $filter_status, 'suspended' ); ?>>Suspended</option>
                        </select>

                        <select name="qr_plan" class="filter-input">
                            <option value="0">All Plans</option>
                            <?php foreach ( $client_plans as $cp ) : ?>
                                <option value="<?php echo $cp->plan_id; ?>" <?php selected( $filter_plan, $cp->plan_id ); ?>>
                                    <?php echo esc_html( $cp->plan_name ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <button type="submit" class="btn-action btn-secondary">Filter</button>
                        <?php if ( ! empty( $search_qr ) || ! empty( $filter_status ) || ! empty( $filter_plan ) || $filter_request > 0 ) : ?>
                            <a href="<?php echo esc_url( home_url( '/client-dashboard/?tab=qrcodes' ) ); ?>" class="btn-action btn-secondary" style="font-size:12px;">Reset</a>
                        <?php endif; ?>
                    </form>
                </div>

                <?php if ( $filter_request > 0 ) : ?>
                    <div style="background:#eff6ff; border-left:4px solid #0284c7; padding:12px 18px; margin:0 22px 15px 22px; border-radius:4px; display:flex; justify-content:space-between; align-items:center;">
                        <span style="font-size:13px; color:#0369a1;">📦 <strong>Filtered by Demand Request #REQ-<?php echo $filter_request; ?></strong> — Showing only digital QRs generated for this batch demand.</span>
                        <a href="<?php echo esc_url( home_url( '/client-dashboard/?tab=qrcodes' ) ); ?>" class="btn-action btn-secondary" style="font-size:12px; padding:3px 8px;">✕ Clear Filter</a>
                    </div>
                <?php endif; ?>

                <table class="portal-table" id="client-qrs-table">
                    <thead>
                        <tr>
                            <th style="width:60px;">Image</th>
                            <th>Unique Code</th>
                            <th>Pack / Bundle ID</th>
                            <th>Mapped Plan</th>
                            <th>Linked Item / Category</th>
                            <th>Customer</th>
                            <th>Status</th>
                            <th>Validity Ends</th>
                            <th style="text-align:right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ( empty( $qrcodes ) ) : ?>
                            <tr>
                                <td colspan="9" style="text-align:center; padding:35px; color:#64748b;">No QR codes found matching your criteria.</td>
                            </tr>
                        <?php else : ?>
                            <?php foreach ( $qrcodes as $q ) : ?>
                                <tr>
                                    <td>
                                        <?php if ( ! empty( $q->qr_image_url ) ) : ?>
                                            <a href="<?php echo esc_url( $q->qr_image_url ); ?>" target="_blank" title="View Full QR Code">
                                                <img src="<?php echo esc_url( $q->qr_image_url ); ?>" alt="QR" onerror="this.onerror=null; this.src='https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=<?php echo urlencode( $q->qr_url ); ?>';" style="width:40px; height:40px; border-radius:4px; border:1px solid #cbd5e1; background:#ffffff;">
                                            </a>
                                        <?php else : ?>
                                            —
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <strong style="font-family:monospace; font-size:14px;"><?php echo esc_html( $q->unique_code ); ?></strong>
                                        <?php if ( ! empty( $q->is_bundle ) ) : ?>
                                            <br><span style="font-size:10px; color:#2563eb; font-weight:700;">📦 MASTER BUNDLE</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ( ! empty( $q->bundle_code ) ) : ?>
                                            <code><?php echo esc_html( $q->bundle_code ); ?></code>
                                        <?php else : ?>
                                            <span style="color:#94a3b8;">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo esc_html( $q->plan_name ); ?></td>
                                    <td>
                                        <?php if ( ! empty( $q->inventory_name ) ) : ?>
                                            <span><?php echo esc_html( $q->inventory_name ); ?></span>
                                        <?php else : ?>
                                            <span style="color:#ca8a04; font-size:12px;">⚠️ Pending Mapping</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ( ! empty( $q->customer_name ) ) : ?>
                                            <strong><?php echo esc_html( $q->customer_name ); ?></strong>
                                        <?php else : ?>
                                            <span style="color:#94a3b8;">Unassigned</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ( $q->status === 'activated' ) : ?>
                                            <span class="badge badge-act">✓ Activated</span>
                                        <?php elseif ( $q->status === 'suspended' ) : ?>
                                            <span class="badge badge-sus">⏸️ Suspended</span>
                                        <?php else : ?>
                                            <span class="badge" style="background:#e0f2fe; color:#0284c7; font-weight:700; padding:3px 8px; border-radius:3px; font-size:11px;">📦 Non-Activated</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ( $q->status === 'activated' && ! empty( $q->suspension_date ) ) : ?>
                                            <strong><?php echo date( 'd M Y', strtotime( $q->suspension_date ) ); ?></strong>
                                            <?php if ( ! empty( $q->activation_date ) ) : ?>
                                                <br><small style="color:#64748b;">Activated: <?php echo date( 'd M Y', strtotime( $q->activation_date ) ); ?></small>
                                            <?php endif; ?>
                                        <?php else : ?>
                                            <span style="color:#64748b; font-size:12px;">Starts on Customer Scan</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="text-align:right; white-space:nowrap;">
                                        <!-- Download QR Image directly -->
                                        <?php if ( ! empty( $q->qr_image_url ) ) : ?>
                                            <a href="<?php echo esc_url( $q->qr_image_url ); ?>" download="<?php echo esc_attr( $q->unique_code . '.png' ); ?>" class="btn-table-action" title="Download High-Res PNG">
                                                📥 PNG
                                            </a>
                                        <?php endif; ?>

                                        <!-- Public Scan Preview -->
                                        <a href="<?php echo esc_url( home_url( '/contact-qr/?qr_id=' . $q->unique_code ) ); ?>" target="_blank" class="btn-table-action" title="View Public Scan Contact Page">
                                            👁️ Scan View
                                        </a>

                                        <!-- Suspend / Reactivate Action -->
                                        <?php if ( $q->status === 'activated' ) : ?>
                                            <button type="button" class="btn-table-action btn-table-suspend" onclick="toggleClientQR(<?php echo $q->qr_id; ?>, 'suspended', <?php echo ! empty( $q->is_bundle ) ? 'true' : 'false'; ?>)">
                                                ⏸️ Suspend
                                            </button>
                                        <?php elseif ( $q->status === 'suspended' ) : ?>
                                            <?php
                                            $can_reactivate = true;
                                            $reason_lock = '';
                                            if ( $q->status_updated_by === 'admin' ) {
                                                $can_reactivate = false;
                                                $reason_lock = 'Suspended by Administrator. Only Admin can reactivate.';
                                            } elseif ( ! empty( $q->bundle_code ) && empty( $q->is_bundle ) ) {
                                                global $wpdb;
                                                $m_row = $wpdb->get_row( $wpdb->prepare( "SELECT status, status_updated_by FROM {$wpdb->prefix}qrcodes WHERE unique_code = %s", $q->bundle_code ) );
                                                if ( $m_row && $m_row->status === 'suspended' ) {
                                                    $can_reactivate = false;
                                                    $reason_lock = ( $m_row->status_updated_by === 'admin' )
                                                        ? 'Master Bundle was suspended by Administrator. Only Admin can reactivate.'
                                                        : 'Master Bundle is currently suspended. Please reactivate Master Bundle first.';
                                                }
                                            }
                                            ?>
                                            <?php if ( ! $can_reactivate ) : ?>
                                                <button type="button" class="btn-table-action" style="background:#f1f5f9; color:#94a3b8; border-color:#cbd5e1; cursor:not-allowed;" title="<?php echo esc_attr( $reason_lock ); ?>" disabled>
                                                    🔒 Suspended by Admin
                                                </button>
                                            <?php else : ?>
                                                <button type="button" class="btn-table-action btn-table-activate" onclick="toggleClientQR(<?php echo $q->qr_id; ?>, 'activated', <?php echo ! empty( $q->is_bundle ) ? 'true' : 'false'; ?>)">
                                                    ▶️ Reactivate
                                                </button>
                                            <?php endif; ?>
                                        <?php endif; ?>

                                        <!-- Audit History -->
                                        <button type="button" class="btn-table-action" onclick="viewAuditLogs(<?php echo $q->qr_id; ?>, '<?php echo esc_js( $q->unique_code ); ?>')" title="Audit Trail">
                                            📜
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        <?php elseif ( $active_tab === 'requests' ) : ?>
            <!-- TAB 4: QR BATCH REQUESTS -->
            <div class="section-header">
                <div>
                    <h2>📦 QR Batch Requests</h2>
                    <p>Request additional QR code batches for your active subscription plans. The administrator will review and fulfill your requests.</p>
                </div>
                <div>
                    <button type="button" class="btn-action" onclick="openRequestModal()">+ Submit New QR Request</button>
                </div>
            </div>

            <div class="data-card">
                <div class="data-card-header">
                    <h3 class="data-card-title">My Batch Requests History</h3>
                </div>

                <table class="portal-table">
                    <thead>
                        <tr>
                            <th>Request ID</th>
                            <th>Subscription Plan</th>
                            <th>Packs Demanded</th>
                            <th>Pack Bundle Size</th>
                            <th>Digital Fulfillment</th>
                            <th>Notes / Remarks</th>
                            <th>Status</th>
                            <th>Submitted Date</th>
                            <th>Admin Remarks</th>
                            <th style="text-align:right;">Digital Downloads</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ( empty( $requests ) ) : ?>
                            <tr>
                                <td colspan="10" style="text-align:center; padding:35px; color:#64748b;">
                                    You have not submitted any QR code batch demands yet. Click <strong>Submit New QR Request</strong> to demand a batch.
                                </td>
                            </tr>
                        <?php else : ?>
                            <?php foreach ( $requests as $req ) : 
                                $bundle_size = max( 1, intval( $req->bundle_quantity ) );
                                $is_done = ( $req->status === 'completed' && ! empty( $req->total_qrs_generated ) );
                            ?>
                                <tr>
                                    <td><strong>#REQ-<?php echo esc_html( $req->request_id ); ?></strong></td>
                                    <td><strong><?php echo esc_html( $req->plan_name ); ?></strong></td>
                                    <td><span class="badge" style="background:#eff6ff; color:#0284c7; font-size:12px; font-weight:700;"><?php echo intval( $req->quantity ); ?> Pack(s)</span></td>
                                    <td>📦 <?php echo $bundle_size; ?> QR(s) / Pack</td>
                                    <td>
                                        <?php if ( $is_done ) : ?>
                                            <strong style="color:#16a34a; font-size:13px;">✓ <?php echo intval( $req->total_qrs_generated ); ?> Digital QRs</strong>
                                            <?php if ( ! empty( $req->batch_number ) ) : ?>
                                                <br><span style="font-family:monospace; font-size:11px; background:#f1f5f9; padding:2px 5px; border-radius:3px; color:#475569;"><?php echo esc_html( $req->batch_number ); ?></span>
                                            <?php endif; ?>
                                        <?php else : ?>
                                            <span style="color:#64748b; font-size:12px;"><?php echo intval( $req->quantity ) * $bundle_size; ?> Expected QRs</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo esc_html( $req->notes ? $req->notes : '—' ); ?></td>
                                    <td>
                                        <?php if ( $req->status === 'completed' ) : ?>
                                            <span class="badge" style="background:#dcfce7; color:#15803d; font-weight:700;">✓ Completed</span>
                                        <?php elseif ( $req->status === 'approved' ) : ?>
                                            <span class="badge" style="background:#e0f2fe; color:#0369a1; font-weight:700;">✓ Approved</span>
                                        <?php elseif ( $req->status === 'rejected' ) : ?>
                                            <span class="badge badge-sus">✕ Rejected</span>
                                        <?php else : ?>
                                            <span class="badge badge-pending">⏳ Pending Review</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo date( 'd M Y, h:i A', strtotime( $req->created_at ) ); ?></td>
                                    <td><?php echo esc_html( $req->admin_remarks ? $req->admin_remarks : '—' ); ?></td>
                                    <td style="text-align:right; white-space:nowrap;">
                                        <?php if ( $is_done ) : ?>
                                            <div style="display:inline-flex; gap:6px; justify-content:flex-end;">
                                                <?php if ( ! empty( $req->zip_download_url ) ) : ?>
                                                    <a href="<?php echo esc_url( $req->zip_download_url ); ?>" class="btn-action" download style="padding:6px 12px; font-size:12px; background:#0284c7; text-decoration:none;" title="Download complete digital package with CSV manifest">
                                                        📥 Download ZIP
                                                    </a>
                                                <?php endif; ?>
                                                <a href="<?php echo esc_url( home_url( '/client-dashboard/?tab=qrcodes&req_id=' . $req->request_id ) ); ?>" class="btn-action btn-secondary" style="padding:6px 12px; font-size:12px; text-decoration:none;">
                                                    👁️ View QRs
                                                </a>
                                            </div>
                                        <?php elseif ( $req->status === 'rejected' ) : ?>
                                            <span style="color:#dc2626; font-size:12px;">Demand Rejected</span>
                                        <?php else : ?>
                                            <span style="color:#ca8a04; font-size:12px;">⏳ Awaiting Approval</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        <?php elseif ( $active_tab === 'account' ) : ?>
            <!-- TAB 5: SELF ACCOUNT MANAGEMENT -->
            <div class="section-header">
                <div>
                    <h2>⚙️ Self Account Management</h2>
                    <p>Update your business profile, contact details, manage password, and view subscribed plan terms.</p>
                </div>
            </div>

            <div style="display:grid; grid-template-columns: 1fr 1fr; gap:25px;">
                <!-- Profile Form -->
                <div class="data-card">
                    <div class="data-card-header">
                        <h3 class="data-card-title">🏢 Business Profile Details</h3>
                    </div>
                    <div style="padding:22px;">
                        <div id="profile-alert" style="display:none; padding:10px 14px; border-radius:6px; margin-bottom:15px; font-size:13px;"></div>

                        <form id="client-profile-form">
                            <div class="form-row">
                                <label for="prof_name">Business / Company Name <span style="color:red;">*</span></label>
                                <input type="text" id="prof_name" name="name" value="<?php echo esc_attr( $client_name ); ?>" required>
                            </div>
                            <div class="form-row">
                                <label for="prof_email">Login Email Address</label>
                                <input type="email" id="prof_email" value="<?php echo esc_attr( $client_email ); ?>" disabled style="background:#f1f5f9; cursor:not-allowed;">
                                <small style="color:#64748b;">Contact administrator to update login email address.</small>
                            </div>
                            <div class="form-row">
                                <label for="prof_phone">Primary Phone Number</label>
                                <input type="text" id="prof_phone" name="phone" value="<?php echo esc_attr( $client_phone ); ?>" placeholder="e.g. +91 9876543210">
                            </div>
                            <div class="form-row">
                                <label for="prof_tax_id">Tax / GST Number</label>
                                <input type="text" id="prof_tax_id" name="tax_id" value="<?php echo esc_attr( $client_tax_id ); ?>" placeholder="e.g. 07AAAAA0000A1Z5">
                            </div>
                            <div class="form-row">
                                <label for="prof_address">Office / Billing Address</label>
                                <textarea id="prof_address" name="address" rows="3"><?php echo esc_textarea( $client_address ); ?></textarea>
                            </div>

                            <button type="submit" class="btn-action" id="btn-save-profile">💾 Save Account Changes</button>
                        </form>
                    </div>
                </div>

                <!-- Password Form & Plan Summary -->
                <div>
                    <div class="data-card" style="margin-bottom:25px;">
                        <div class="data-card-header">
                            <h3 class="data-card-title">🔒 Security & Password</h3>
                        </div>
                        <div style="padding:22px;">
                            <div id="password-alert" style="display:none; padding:10px 14px; border-radius:6px; margin-bottom:15px; font-size:13px;"></div>

                            <form id="client-password-form">
                                <div class="form-row">
                                    <label for="pwd_curr">Current Password <span style="color:red;">*</span></label>
                                    <input type="password" id="pwd_curr" name="current_password" required>
                                </div>
                                <div class="form-row">
                                    <label for="pwd_new">New Password (Min 6 chars) <span style="color:red;">*</span></label>
                                    <input type="password" id="pwd_new" name="new_password" required minlength="6">
                                </div>
                                <div class="form-row">
                                    <label for="pwd_conf">Confirm New Password <span style="color:red;">*</span></label>
                                    <input type="password" id="pwd_conf" name="confirm_password" required minlength="6">
                                </div>

                                <button type="submit" class="btn-action" id="btn-change-pwd">Update Password</button>
                            </form>
                        </div>
                    </div>

                    <div class="data-card">
                        <div class="data-card-header">
                            <h3 class="data-card-title">📑 Subscription Summary</h3>
                        </div>
                        <div style="padding:20px;">
                            <p style="margin:0 0 10px; font-size:14px; color:#475569;">You currently have <strong><?php echo $metrics['active_plans']; ?></strong> active subscription plan(s) assigned.</p>
                            <a href="<?php echo esc_url( home_url( '/client-dashboard/?tab=overview' ) ); ?>" class="btn-action btn-secondary" style="font-size:13px;">View Full Plan Details &rarr;</a>
                        </div>
                    </div>
                </div>
            </div>

        <?php endif; ?>

    </main>
</div>

<!-- MODAL 1: Request QR Batch Modal -->
<div id="qr-request-modal" class="custom-modal">
    <div class="modal-box">
        <div class="modal-header">
            <h3>📦 Request QR Code Batch</h3>
            <button type="button" class="modal-close-btn" onclick="closeRequestModal()">&times;</button>
        </div>
        <div class="modal-body">
            <div id="request-alert" style="display:none; padding:10px 14px; border-radius:6px; margin-bottom:15px; font-size:13px;"></div>

            <form id="submit-qr-request-form">
                <div class="form-row">
                    <label for="req_plan">Select Active Subscription Plan <span style="color:red;">*</span></label>
                    <select id="req_plan" name="client_plan_id" required>
                        <option value="">-- Choose Plan --</option>
                        <?php foreach ( $client_plans as $cp ) : 
                            if ( $cp->status == 1 && ! $cp->is_expired ) :
                        ?>
                            <option value="<?php echo $cp->client_plan_id; ?>">
                                <?php echo esc_html( $cp->plan_name ); ?> (Pack of <?php echo intval( $cp->bundle_quantity ); ?> QRs, <?php echo intval( $cp->duration_days ); ?> Days)
                            </option>
                        <?php endif; endforeach; ?>
                    </select>
                </div>

                <div class="form-row">
                    <label for="req_qty">Quantity of Packs to Generate <span style="color:red;">*</span></label>
                    <input type="number" id="req_qty" name="quantity" min="1" max="500" value="10" required>
                    <small style="color:#64748b;">Specify how many packs (each pack contains the bundle size defined in your plan).</small>
                </div>

                <div class="form-row">
                    <label for="req_notes">Notes / Special Instructions (Optional)</label>
                    <textarea id="req_notes" name="notes" rows="3" placeholder="e.g. For upcoming showroom launch / batch requirement..."></textarea>
                </div>

                <div style="display:flex; justify-content:flex-end; gap:10px; margin-top:20px;">
                    <button type="button" class="btn-action btn-secondary" onclick="closeRequestModal()">Cancel</button>
                    <button type="submit" class="btn-action" id="btn-submit-request">Submit Request</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL 2: Customer Items & Photographs Modal -->
<div id="customer-items-modal" class="custom-modal">
    <div class="modal-box" style="max-width:880px; width:95%;">
        <div class="modal-header">
            <h3 id="modal-cust-name">👤 Customer QR Codes & Registered Items</h3>
            <button type="button" class="modal-close-btn" onclick="closeCustomerModal()">&times;</button>
        </div>
        <div class="modal-body">
            <div id="modal-cust-info" style="background:#f1f5f9; padding:14px 18px; border-radius:8px; margin-bottom:14px; font-size:13px; line-height:1.6; border:1px solid #e2e8f0;">
                <!-- Populated dynamically via JS -->
            </div>

            <!-- MODAL QR CODE SEARCH & FILTER TOOLBAR -->
            <div id="modal-cust-filter-bar" style="display:none; margin-bottom:16px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:10px 14px;">
                <div style="display:flex; flex-wrap:wrap; gap:10px; align-items:center; justify-content:space-between;">
                    <div style="display:flex; flex:1; min-width:240px; position:relative; align-items:center;">
                        <span style="position:absolute; left:12px; color:#94a3b8; font-size:13px; pointer-events:none;">🔍</span>
                        <input type="text" id="modal-qr-search-input" class="filter-input" placeholder="Search by QR code, bundle, item name, vehicle no, serial..." style="width:100%; padding-left:34px; padding-right:32px; font-size:13px; height:36px; background:#ffffff;" oninput="filterCustomerModalItems()">
                        <button type="button" id="modal-qr-search-clear" onclick="clearModalQRSearch()" style="display:none; position:absolute; right:8px; background:none; border:none; color:#94a3b8; cursor:pointer; font-size:16px; line-height:1; padding:4px;" title="Clear Search">&times;</button>
                    </div>
                    <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                        <select id="modal-qr-status-filter" class="filter-input" style="height:36px; font-size:13px; padding:4px 10px; min-width:140px; background:#ffffff;" onchange="filterCustomerModalItems()">
                            <option value="">All Statuses</option>
                            <option value="activated">🟢 Active</option>
                            <option value="suspended">⏸️ Suspended</option>
                            <option value="mapped">🏷️ Mapped Items</option>
                            <option value="pending">⏳ Pending Mapping</option>
                        </select>
                        <span id="modal-qr-count-badge" style="font-size:12px; color:#475569; background:#ffffff; padding:6px 12px; border-radius:6px; font-weight:600; white-space:nowrap; border:1px solid #e2e8f0;">
                            0 QR Codes
                        </span>
                    </div>
                </div>
            </div>

            <div id="modal-cust-items-container">
                <p style="color:#64748b; text-align:center;">Loading customer items...</p>
            </div>
        </div>
    </div>
</div>

<!-- MODAL 3: Status Audit History Modal -->
<div id="audit-history-modal" class="custom-modal">
    <div class="modal-box">
        <div class="modal-header">
            <h3 id="modal-audit-title">📜 QR Code Status Audit Log</h3>
            <button type="button" class="modal-close-btn" onclick="closeAuditModal()">&times;</button>
        </div>
        <div class="modal-body" id="modal-audit-body">
            <p>Loading audit logs...</p>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
var qrClientConfig = {
    ajaxurl: "<?php echo admin_url( 'admin-ajax.php' ); ?>",
    nonce: "<?php echo wp_create_nonce( 'qr_client_nonce' ); ?>",
    clientName: "<?php echo esc_js( $client_name ); ?>"
};

// Open/Close QR Request Modal
function openRequestModal(preselectedPlanId) {
    var modal = document.getElementById('qr-request-modal');
    if (modal) {
        if (preselectedPlanId) {
            document.getElementById('req_plan').value = preselectedPlanId;
        }
        modal.classList.add('show');
    }
}
function closeRequestModal() {
    var modal = document.getElementById('qr-request-modal');
    if (modal) modal.classList.remove('show');
}

// Client Toggle Plan Status (Suspend / Reactivate Plan & cascade all QRs)
function toggleClientPlan(clientPlanId, targetStatus, planName) {
    var clientName = qrClientConfig.clientName || 'your business';
    var actionText = (targetStatus === 0) ? 'suspend' : 'reactivate';
    var confirmMsg = (targetStatus === 0)
        ? "⚠️ Are you sure you want to SUSPEND the subscription plan \"" + planName + "\"?\n\n" +
          "When suspended:\n" +
          "1. ALL QR codes issued to customers under this plan will be automatically SUSPENDED.\n" +
          "2. The audit trail notation will clearly record: \"Plan suspended by " + clientName + "\"."
        : "▶️ Are you sure you want to REACTIVATE the subscription plan \"" + planName + "\"?\n\n" +
          "All associated QR codes under this plan will be reactivated.";

    if (!confirm(confirmMsg)) return;

    $.ajax({
        url: qrClientConfig.ajaxurl,
        type: 'POST',
        dataType: 'json',
        data: {
            action: 'qr_client_toggle_plan_status',
            security: qrClientConfig.nonce,
            client_plan_id: clientPlanId,
            status: targetStatus
        },
        success: function(resp) {
            if (resp.success) {
                alert(resp.data.message);
                location.reload();
            } else {
                alert(resp.data && resp.data.message ? resp.data.message : 'Action failed. Please try again.');
            }
        },
        error: function(xhr, status, error) {
            alert('Network error: ' + error);
        }
    });
}

// Client Toggle Customer Status (Suspend / Reactivate Customer & cascade all QRs)
function toggleCustomerStatus(customerId, targetStatus, customerName) {
    var clientName = qrClientConfig.clientName || 'your business';

    var confirmMsg = (targetStatus === 'suspended')
        ? "⚠️ Are you sure you want to SUSPEND customer \"" + customerName + "\"?\n\n" +
          "When suspended:\n" +
          "1. ALL QR codes and Master Bundles belonging to this customer under your business will be automatically suspended.\n" +
          "2. This customer will NOT be permitted to register or activate new QR codes issued by " + clientName + ".\n" +
          "3. The audit trail notation will clearly record: \"Suspended by " + clientName + "\"."
        : "▶️ Are you sure you want to REACTIVATE customer \"" + customerName + "\"?\n\n" +
          "When reactivated:\n" +
          "1. All QR codes belonging to this customer under your business will be reactivated.\n" +
          "2. The customer will regain rights to activate QR codes issued by " + clientName + ".\n" +
          "3. The audit trail notation will record: \"Reactivated by " + clientName + "\".";

    if (!confirm(confirmMsg)) return;

    $.ajax({
        url: qrClientConfig.ajaxurl,
        type: 'POST',
        dataType: 'json',
        data: {
            action: 'qr_client_toggle_customer_status',
            security: qrClientConfig.nonce,
            customer_id: customerId,
            target_status: targetStatus
        },
        success: function(resp) {
            if (resp.success) {
                alert(resp.data.message);
                window.location.reload();
            } else {
                alert('Error: ' + (resp.data.message || 'Failed to update customer status.'));
            }
        },
        error: function() {
            alert('Server error occurred while updating customer status.');
        }
    });
}

var currentModalCustomerId = null;
var currentCustomerModalItems = [];

function escapeRegex(str) {
    return str.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
}

function highlightMatch(text, query) {
    if (!text) return '';
    if (!query) return text;
    var regex = new RegExp('(' + escapeRegex(query) + ')', 'gi');
    return String(text).replace(regex, '<mark style="background:#fef08a; color:#854d0e; padding:1px 3px; border-radius:3px; font-weight:bold;">$1</mark>');
}

// Open/Close Customer Modal
function viewCustomerItems(customerId) {
    currentModalCustomerId = customerId;
    currentCustomerModalItems = [];
    var modal = document.getElementById('customer-items-modal');
    var container = document.getElementById('modal-cust-items-container');
    var infoBox = document.getElementById('modal-cust-info');
    var filterBar = document.getElementById('modal-cust-filter-bar');
    var searchInput = document.getElementById('modal-qr-search-input');
    var statusFilter = document.getElementById('modal-qr-status-filter');
    var clearBtn = document.getElementById('modal-qr-search-clear');

    if (searchInput) searchInput.value = '';
    if (statusFilter) statusFilter.value = '';
    if (clearBtn) clearBtn.style.display = 'none';
    if (filterBar) filterBar.style.display = 'none';

    modal.classList.add('show');
    container.innerHTML = '<p style="text-align:center; padding:25px; color:#64748b; font-size:14px;">Loading registered QR codes, items & photographs...</p>';

    $.ajax({
        url: qrClientConfig.ajaxurl,
        type: 'POST',
        dataType: 'json',
        data: {
            action: 'qr_client_get_customer_items',
            security: qrClientConfig.nonce,
            customer_id: customerId
        },
        success: function(resp) {
            if (resp.success) {
                var c = resp.data.customer;
                var cStatusHtml = c.is_admin_suspended
                    ? '<span class="badge" style="background:#fee2e2; color:#dc2626; border:1px solid #fecaca; font-weight:700;">⏸ Suspended by Administrator</span>'
                    : (c.is_suspended
                        ? '<span class="badge" style="background:#fee2e2; color:#dc2626; border:1px solid #fecaca; font-weight:700;">⏸ Suspended by ' + (c.suspended_by || 'Business') + '</span>'
                        : '<span class="badge" style="background:#dcfce7; color:#16a34a; border:1px solid #bbf7d0; font-weight:700;">● Active Customer</span>');

                infoBox.innerHTML = '<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">' +
                    '<div><strong style="font-size:15px; color:#0f172a;">' + c.name + '</strong> &bull; ' + c.email + ' &bull; Primary Mobile: <code>' + c.mobile + '</code>' + (c.alt_mob !== '—' ? ' &bull; Alt: <code>' + c.alt_mob + '</code>' : '') + '</div>' +
                    '<div>' + cStatusHtml + '</div>' +
                    '</div>';

                currentCustomerModalItems = resp.data.items || [];
                if (!currentCustomerModalItems || currentCustomerModalItems.length === 0) {
                    if (filterBar) filterBar.style.display = 'none';
                    container.innerHTML = '<p style="text-align:center; padding:30px; color:#64748b;">No QR codes or items linked to this customer yet.</p>';
                    return;
                }

                if (filterBar) filterBar.style.display = 'block';
                filterCustomerModalItems();
            } else {
                if (filterBar) filterBar.style.display = 'none';
                container.innerHTML = '<p style="color:#dc2626; text-align:center; padding:20px;">' + (resp.data.message || 'Error fetching customer items.') + '</p>';
            }
        },
        error: function() {
            if (filterBar) filterBar.style.display = 'none';
            container.innerHTML = '<p style="color:#dc2626; text-align:center; padding:20px;">Failed to connect to server.</p>';
        }
    });
}

function filterCustomerModalItems() {
    var searchInput = document.getElementById('modal-qr-search-input');
    var statusFilter = document.getElementById('modal-qr-status-filter');
    var clearBtn = document.getElementById('modal-qr-search-clear');
    var countBadge = document.getElementById('modal-qr-count-badge');

    var query = searchInput ? (searchInput.value || '').trim().toLowerCase() : '';
    var statusVal = statusFilter ? statusFilter.value : '';

    if (clearBtn) {
        clearBtn.style.display = query.length > 0 ? 'inline-block' : 'none';
    }

    if (!currentCustomerModalItems || currentCustomerModalItems.length === 0) {
        return;
    }

    var filtered = currentCustomerModalItems.filter(function(it) {
        // Status filter
        if (statusVal === 'activated' && it.status !== 'activated') return false;
        if (statusVal === 'suspended' && it.status !== 'suspended') return false;
        if (statusVal === 'mapped' && !it.is_linked) return false;
        if (statusVal === 'pending' && it.is_linked) return false;

        // Search query filter
        if (query.length > 0) {
            var text = [
                it.unique_code || '',
                it.bundle_code || '',
                it.inventory_name || '',
                it.plan_name || '',
                it.vehicle_number || '',
                it.model_number || '',
                it.breed || '',
                it.location_address || '',
                it.item_description || '',
                it.status || '',
                it.status_actor_label || ''
            ].join(' ').toLowerCase();

            if (text.indexOf(query) === -1) {
                return false;
            }
        }
        return true;
    });

    if (countBadge) {
        if (query.length > 0 || statusVal !== '') {
            countBadge.innerHTML = 'Showing <strong>' + filtered.length + '</strong> of ' + currentCustomerModalItems.length + ' QRs';
        } else {
            countBadge.innerHTML = '<strong>' + currentCustomerModalItems.length + '</strong> QR Codes';
        }
    }

    renderCustomerModalItems(filtered, query);
}

function clearModalQRSearch() {
    var searchInput = document.getElementById('modal-qr-search-input');
    var statusFilter = document.getElementById('modal-qr-status-filter');
    if (searchInput) searchInput.value = '';
    if (statusFilter) statusFilter.value = '';
    filterCustomerModalItems();
    if (searchInput) searchInput.focus();
}

function renderCustomerModalItems(items, query) {
    var container = document.getElementById('modal-cust-items-container');
    if (!container) return;

    if (!items || items.length === 0) {
        container.innerHTML = '<div style="text-align:center; padding:35px 20px; background:#f8fafc; border:1px dashed #cbd5e1; border-radius:8px;">' +
            '<div style="font-size:26px; margin-bottom:8px;">🔍</div>' +
            '<p style="font-size:14px; font-weight:600; color:#334155; margin-bottom:4px;">No QR codes found matching your search</p>' +
            '<p style="font-size:12.5px; color:#64748b; margin-bottom:12px;">Try adjusting your search keywords or filter status.</p>' +
            '<button type="button" class="btn-table-action" onclick="clearModalQRSearch()" style="padding:6px 14px; font-size:12px; font-weight:600;">Reset Search &amp; Filters</button>' +
            '</div>';
        return;
    }

    var html = '';
    items.forEach(function(it) {
        var setCodeVal = it.set_code || it.bundle_code;
        var badgeType = setCodeVal
            ? '<span style="font-size:10.5px; padding:2px 8px; border-radius:4px; background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe; font-weight:600; margin-left:6px;">Set: <code>' + highlightMatch(setCodeVal, query) + '</code></span>'
            : '';

        var statusBadge = (it.status === 'activated')
            ? '<span class="badge badge-act" style="padding:4px 10px; font-size:11px;">● ACTIVE</span>'
            : '<span class="badge badge-sus" style="padding:4px 10px; font-size:11px;">⏸ SUSPENDED</span>';

        var statusSub = '';
        if (it.status === 'suspended') {
            if (it.status_updated_by === 'admin') {
                statusSub = '<div style="font-size:10.5px; color:#dc2626; font-weight:700; text-align:right; margin-top:2px;">by Administrator</div>';
            } else if (it.status_updated_by === 'client') {
                statusSub = '<div style="font-size:10.5px; color:#b91c1c; text-align:right; margin-top:2px;">by ' + (it.status_actor_label || 'Business') + '</div>';
            } else if (it.status_updated_by === 'user') {
                statusSub = '<div style="font-size:10.5px; color:#d97706; text-align:right; margin-top:2px;">by Customer</div>';
            }
        }

        html += '<div class="customer-item-card" style="background:#ffffff; border:1px solid #e2e8f0; border-radius:10px; padding:16px; margin-bottom:16px; box-shadow:0 1px 3px rgba(0,0,0,0.05);">';
        html += '  <div class="customer-item-header" style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:10px;">';
        html += '    <div>';
        html += '      <div style="display:flex; align-items:center; flex-wrap:wrap; gap:4px;">';
        html += '        <span style="font-family:monospace; font-weight:700; font-size:15px; color:#2563eb;">' + highlightMatch(it.unique_code, query) + '</span>';
        html += '        ' + badgeType;
        html += '        <span style="font-size:10.5px; padding:2px 8px; border-radius:4px; background:#f3e8ff; color:#7e22ce; margin-left:4px;">' + highlightMatch(it.plan_name, query) + '</span>';
        html += '      </div>';
        html += '      <div style="font-size:14px; font-weight:700; color:#0f172a; margin-top:4px;">' + highlightMatch(it.inventory_name, query) + '</div>';
        html += '    </div>';
        html += '    <div>' + statusBadge + statusSub + '</div>';
        html += '  </div>';

        html += '  <div style="font-size:13px; color:#475569; line-height:1.6; background:#f8fafc; padding:10px 14px; border-radius:6px; border:1px solid #f1f5f9;">';
        if (it.vehicle_number) html += '<div><strong>🚗 Vehicle No:</strong> <span style="font-family:monospace; font-weight:700; color:#1e40af;">' + highlightMatch(it.vehicle_number, query) + '</span></div>';
        if (it.model_number) html += '<div><strong>💻 Model / Serial:</strong> ' + highlightMatch(it.model_number, query) + '</div>';
        if (it.breed) html += '<div><strong>🐾 Breed / Name:</strong> ' + highlightMatch(it.breed, query) + '</div>';
        if (it.location_address) html += '<div><strong>📍 Address:</strong> ' + highlightMatch(it.location_address, query) + '</div>';
        if (it.item_description) html += '<div><strong>📝 Description:</strong> ' + highlightMatch(it.item_description, query) + '</div>';
        html += '    <div style="font-size:11px; color:#94a3b8; margin-top:4px;">Activated on: ' + it.activation_date + ' | Valid until: ' + it.suspension_date + '</div>';
        html += '  </div>';

        // Photographs Section
        if (it.photos && it.photos.length > 0) {
            html += '  <div style="margin-top:12px;">';
            html += '    <strong style="font-size:12px; color:#334155;">📷 Registered Photographs (' + it.photos.length + '):</strong>';
            html += '    <div class="customer-item-photos" style="display:flex; flex-wrap:wrap; gap:8px; margin-top:6px;">';
            it.photos.forEach(function(pUrl) {
                html += '      <a href="' + pUrl + '" target="_blank" style="display:inline-block;"><img src="' + pUrl + '" class="customer-item-thumb" style="width:75px; height:75px; object-fit:cover; border-radius:6px; border:1px solid #cbd5e1; box-shadow:0 1px 3px rgba(0,0,0,0.1);" title="Click to view full photo"></a>';
            });
            html += '    </div>';
            html += '  </div>';
        } else if (it.is_linked) {
            html += '  <div style="font-size:11.5px; color:#94a3b8; font-style:italic; margin-top:8px;">No photographs uploaded for this item.</div>';
        } else {
            html += '  <div style="font-size:11.5px; color:#d97706; background:#fffbeb; padding:6px 10px; border-radius:5px; border:1px solid #fef3c7; display:inline-block; margin-top:8px;">⏳ Customer has not registered item details or photographs yet</div>';
        }

        // Action Controls Bar
        html += '  <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:10px; margin-top:14px; padding-top:12px; border-top:1px solid #e2e8f0;">';
        html += '    <div style="display:flex; align-items:center; flex-wrap:wrap; gap:8px;">';

        if (it.status === 'activated') {
            html += '      <button type="button" class="btn-table-action" style="color:#dc2626; border-color:#fecaca; background:#fff5f5; font-size:12px; padding:6px 14px; font-weight:600;" onclick="toggleCustomerQRFromModal(' + it.qr_id + ', \'suspended\', ' + (it.is_bundle ? 'true' : 'false') + ', \'' + it.unique_code + '\')">⏸️ Suspend QR</button>';
        } else if (it.status === 'suspended') {
            if (!it.can_reactivate) {
                if (it.status_updated_by === 'admin') {
                    html += '      <button type="button" class="btn-table-action" style="background:#f1f5f9; color:#94a3b8; border-color:#cbd5e1; cursor:not-allowed; font-size:12px; padding:6px 14px;" title="' + it.cannot_reactivate_reason + '" disabled>🔒 Suspended by Admin</button>';
                    html += '      <span style="font-size:11.5px; color:#dc2626; font-weight:600;">(Only Administrator can reactivate)</span>';
                } else {
                    html += '      <button type="button" class="btn-table-action" style="background:#f1f5f9; color:#94a3b8; border-color:#cbd5e1; cursor:not-allowed; font-size:12px; padding:6px 14px;" title="' + it.cannot_reactivate_reason + '" disabled>🔒 Bundle Suspended</button>';
                    html += '      <span style="font-size:11.5px; color:#dc2626;">(' + it.cannot_reactivate_reason + ')</span>';
                }
            } else {
                html += '      <button type="button" class="btn-table-action" style="color:#16a34a; border-color:#bbf7d0; background:#f0fdf4; font-size:12px; padding:6px 14px; font-weight:600;" onclick="toggleCustomerQRFromModal(' + it.qr_id + ', \'activated\', ' + (it.is_bundle ? 'true' : 'false') + ', \'' + it.unique_code + '\')">▶️ Reactivate QR</button>';
                if (it.status_updated_by === 'user') {
                    html += '      <span style="font-size:11px; color:#15803d; font-weight:600;">(Suspended by Customer — Client can make live)</span>';
                }
            }
        }

        html += '    </div>';
        html += '    <div style="display:flex; align-items:center; gap:8px;">';
        html += '      <button type="button" class="btn-table-action" style="font-size:12px; padding:6px 12px;" onclick="viewAuditLogs(' + it.qr_id + ', \'' + it.unique_code + '\')">📜 View Audit History</button>';
        if (it.qr_image_url) {
            html += '      <a href="' + it.qr_image_url + '" download="' + it.unique_code + '.png" class="btn-table-action" style="font-size:12px; padding:6px 12px; text-decoration:none;" target="_blank">📥 Download PNG</a>';
        }
        html += '    </div>';
        html += '  </div>';

        html += '</div>';
    });

    container.innerHTML = html;
}
function closeCustomerModal() {
    var modal = document.getElementById('customer-items-modal');
    if (modal) modal.classList.remove('show');
}

// Toggle Individual QR from inside Customer Modal
function toggleCustomerQRFromModal(qrId, targetStatus, isBundle, uniqueCode) {
    var actionText = targetStatus === 'suspended' ? 'suspend' : 'reactivate';
    var confirmMsg = "Are you sure you want to " + actionText + " QR code '" + uniqueCode + "'?";
    if (isBundle) {
        confirmMsg = "Are you sure you want to " + actionText + " Master Bundle '" + uniqueCode + "'?\n\nNote: All associated item QR codes in this bundle pack will also be " + (targetStatus === 'suspended' ? 'suspended' : 'reactivated') + ".";
    }

    if (!confirm(confirmMsg)) return;

    $.ajax({
        url: qrClientConfig.ajaxurl,
        type: 'POST',
        dataType: 'json',
        data: {
            action: 'qr_client_toggle_qr_status',
            security: qrClientConfig.nonce,
            qr_id: qrId,
            target_status: targetStatus
        },
        success: function(resp) {
            if (resp.success) {
                alert(resp.data.message);
                if (currentModalCustomerId) {
                    sessionStorage.setItem('reopen_customer_modal', currentModalCustomerId);
                }
                window.location.reload();
            } else {
                alert('Error: ' + (resp.data.message || 'Failed to update status.'));
            }
        },
        error: function() {
            alert('Server error occurred.');
        }
    });
}

// Client Toggle QR Code Status (Suspend / Reactivate)
function toggleClientQR(qrId, targetStatus, isBundle) {
    var actionText = targetStatus === 'suspended' ? 'suspend' : 'reactivate';
    var confirmMsg = "Are you sure you want to " + actionText + " this QR code?";
    if (isBundle) {
        confirmMsg = "Are you sure you want to " + actionText + " this Master Bundle?\n\nNote: All associated item QR codes in this bundle pack will also be " + (targetStatus === 'suspended' ? 'suspended' : 'reactivated') + ".";
    } else if (targetStatus === 'suspended') {
        confirmMsg += "\n\nNote: Public scans for this item will show a suspended notice until reactivated.";
    }

    if (!confirm(confirmMsg)) return;

    $.ajax({
        url: qrClientConfig.ajaxurl,
        type: 'POST',
        dataType: 'json',
        data: {
            action: 'qr_client_toggle_qr_status',
            security: qrClientConfig.nonce,
            qr_id: qrId,
            target_status: targetStatus
        },
        success: function(resp) {
            if (resp.success) {
                alert(resp.data.message);
                window.location.reload();
            } else {
                alert('Error: ' + (resp.data.message || 'Failed to update status.'));
            }
        },
        error: function() {
            alert('Server error occurred.');
        }
    });
}

// View Status Audit History
function viewAuditLogs(qrId, uniqueCode) {
    var modal = document.getElementById('audit-history-modal');
    var title = document.getElementById('modal-audit-title');
    var body = document.getElementById('modal-audit-body');

    title.innerText = '📜 Status Audit Trail: ' + uniqueCode;
    body.innerHTML = '<p style="color:#64748b; text-align:center; padding:20px;">Loading status logs...</p>';
    modal.classList.add('show');

    $.ajax({
        url: qrClientConfig.ajaxurl,
        type: 'POST',
        dataType: 'json',
        data: {
            action: 'qr_get_status_logs',
            security: qrClientConfig.nonce,
            qr_id: qrId
        },
        success: function(resp) {
            if (resp.success) {
                var logs = resp.data.logs;
                if (!logs || logs.length === 0) {
                    body.innerHTML = '<p style="color:#64748b; text-align:center;">No status history recorded yet.</p>';
                    return;
                }
                var html = '<table class="portal-table" style="font-size:12px;">';
                html += '<thead><tr><th>Date & Time</th><th>Old Status</th><th>New Status</th><th>Changed By</th><th>Reason</th></tr></thead><tbody>';
                logs.forEach(function(l) {
                    html += '<tr>';
                    html += '  <td>' + l.created_at + '</td>';
                    html += '  <td><code>' + l.old_status + '</code></td>';
                    html += '  <td><strong>' + l.new_status + '</strong></td>';
                    html += '  <td>' + l.actor_label + '</td>';
                    html += '  <td><em>' + (l.reason ? l.reason : '—') + '</em></td>';
                    html += '</tr>';
                });
                html += '</tbody></table>';
                body.innerHTML = html;
            } else {
                body.innerHTML = '<p style="color:#dc2626; text-align:center;">' + (resp.data.message || 'Error fetching audit logs.') + '</p>';
            }
        },
        error: function() {
            body.innerHTML = '<p style="color:#dc2626; text-align:center;">Failed to connect to server.</p>';
        }
    });
}
function closeAuditModal() {
    var modal = document.getElementById('audit-history-modal');
    if (modal) modal.classList.remove('show');
}

// Export Client QRs to CSV directly
function exportQRsToCSV() {
    var table = document.getElementById('client-qrs-table');
    if (!table) return;

    var csv = [];
    var rows = table.querySelectorAll('tr');

    for (var i = 0; i < rows.length; i++) {
        var row = [], cols = rows[i].querySelectorAll('td, th');
        // Export up to column 8 (exclude action buttons)
        for (var j = 1; j < Math.min(cols.length, 8); j++) {
            var text = cols[j].innerText.replace(/"/g, '""').replace(/\r?\n|\r/g, ' ').trim();
            row.push('"' + text + '"');
        }
        if (row.length > 0) csv.push(row.join(','));
    }

    var csvFile = new Blob([csv.join('\n')], { type: 'text/csv' });
    var downloadLink = document.createElement('a');
    downloadLink.download = 'client_qrcodes_' + new Date().toISOString().slice(0,10) + '.csv';
    downloadLink.href = window.URL.createObjectURL(csvFile);
    downloadLink.style.display = 'none';
    document.body.appendChild(downloadLink);
    downloadLink.click();
    document.body.removeChild(downloadLink);
}

// Form Handlers
jQuery(document).ready(function($) {
    // 1. Submit QR Batch Request
    $('#submit-qr-request-form').on('submit', function(e) {
        e.preventDefault();
        var $btn = $('#btn-submit-request');
        var $alert = $('#request-alert');

        $alert.hide().removeClass('alert-error alert-success');
        $btn.prop('disabled', true).text('Submitting request...');

        $.ajax({
            url: qrClientConfig.ajaxurl,
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'qr_client_submit_qr_request',
                security: qrClientConfig.nonce,
                client_plan_id: $('#req_plan').val(),
                quantity: $('#req_qty').val(),
                notes: $('#req_notes').val().trim()
            },
            success: function(resp) {
                if (resp.success) {
                    $alert.css({ background: '#dcfce7', color: '#166534', border: '1px solid #86efac' }).text(resp.data.message).show();
                    setTimeout(function() {
                        window.location.href = "<?php echo esc_url( home_url( '/client-dashboard/?tab=requests' ) ); ?>";
                    }, 1200);
                } else {
                    $alert.css({ background: '#fee2e2', color: '#991b1b', border: '1px solid #fca5a5' }).text(resp.data.message || 'Error submitting request.').show();
                    $btn.prop('disabled', false).text('Submit Request');
                }
            },
            error: function() {
                $alert.css({ background: '#fee2e2', color: '#991b1b', border: '1px solid #fca5a5' }).text('Server connection error.').show();
                $btn.prop('disabled', false).text('Submit Request');
            }
        });
    });

    // 2. Save Business Profile
    $('#client-profile-form').on('submit', function(e) {
        e.preventDefault();
        var $btn = $('#btn-save-profile');
        var $alert = $('#profile-alert');

        $alert.hide();
        $btn.prop('disabled', true).text('Saving...');

        $.ajax({
            url: qrClientConfig.ajaxurl,
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'qr_client_update_profile',
                security: qrClientConfig.nonce,
                name: $('#prof_name').val().trim(),
                phone: $('#prof_phone').val().trim(),
                tax_id: $('#prof_tax_id').val().trim(),
                address: $('#prof_address').val().trim()
            },
            success: function(resp) {
                $btn.prop('disabled', false).text('💾 Save Account Changes');
                if (resp.success) {
                    $alert.css({ background: '#dcfce7', color: '#166534', border: '1px solid #86efac' }).text(resp.data.message).show();
                } else {
                    $alert.css({ background: '#fee2e2', color: '#991b1b', border: '1px solid #fca5a5' }).text(resp.data.message || 'Failed to update profile.').show();
                }
            },
            error: function() {
                $btn.prop('disabled', false).text('💾 Save Account Changes');
                $alert.css({ background: '#fee2e2', color: '#991b1b', border: '1px solid #fca5a5' }).text('Server error occurred.').show();
            }
        });
    });

    // 3. Change Password
    $('#client-password-form').on('submit', function(e) {
        e.preventDefault();
        var $btn = $('#btn-change-pwd');
        var $alert = $('#password-alert');

        $alert.hide();
        $btn.prop('disabled', true).text('Updating...');

        $.ajax({
            url: qrClientConfig.ajaxurl,
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'qr_client_change_password',
                security: qrClientConfig.nonce,
                current_password: $('#pwd_curr').val(),
                new_password: $('#pwd_new').val(),
                confirm_password: $('#pwd_conf').val()
            },
            success: function(resp) {
                $btn.prop('disabled', false).text('Update Password');
                if (resp.success) {
                    $alert.css({ background: '#dcfce7', color: '#166534', border: '1px solid #86efac' }).text(resp.data.message).show();
                    $('#client-password-form')[0].reset();
                } else {
                    $alert.css({ background: '#fee2e2', color: '#991b1b', border: '1px solid #fca5a5' }).text(resp.data.message || 'Failed to change password.').show();
                }
            },
            error: function() {
                $btn.prop('disabled', false).text('Update Password');
                $alert.css({ background: '#fee2e2', color: '#991b1b', border: '1px solid #fca5a5' }).text('Server error occurred.').show();
            }
        });
    });

    // Auto-reopen customer modal after status change reload
    var reopenCustId = sessionStorage.getItem('reopen_customer_modal');
    if (reopenCustId) {
        sessionStorage.removeItem('reopen_customer_modal');
        viewCustomerItems(reopenCustId);
    }
});
</script>

<?php wp_footer(); ?>
</body>
</html>
