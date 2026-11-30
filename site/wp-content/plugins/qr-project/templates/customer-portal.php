<?php
show_admin_bar( false );
if ( ! is_user_logged_in() ) {
    wp_redirect( home_url( '/customer-login/' ) );
    exit;
}

$user        = wp_get_current_user();
$primary_mob = get_user_meta( $user->ID, 'qr_primary_mobile', true );
$alt_mob     = get_user_meta( $user->ID, 'qr_alternate_mobile', true );
$pin_hash    = get_user_meta( $user->ID, 'qr_customer_pin_hash', true );
$has_pin     = ! empty( $pin_hash );
$pin_updated = get_user_meta( $user->ID, 'qr_pin_updated_at', true );

global $wpdb;
$table_qrcodes = $wpdb->prefix . 'qrcodes';
$table_plans   = $wpdb->prefix . 'plans';

// Fetch all QR codes activated by this customer
$sql = $wpdb->prepare(
    "SELECT q.*, p.plan_name, p.plan_code, p.duration_days, p.bundle_quantity 
     FROM {$table_qrcodes} q 
     LEFT JOIN {$table_plans} p ON q.plan_id = p.plan_id 
     WHERE q.customer_id = %d 
     ORDER BY q.is_bundle DESC, q.qr_id DESC",
    $user->ID
);
$activated_qrs = $wpdb->get_results( $sql );

// Group QRs into QR Sets (Packs) and track counts
$qr_sets               = array();
$all_item_qrs          = array();
$active_count          = 0;
$suspended_count       = 0;
$pending_mapping_count = 0;
$linked_items_count    = 0;

foreach ( $activated_qrs as $q ) {
    $all_item_qrs[] = $q;
    
    $set_key = ! empty( $q->set_code ) ? $q->set_code : ( ! empty( $q->bundle_code ) ? $q->bundle_code : 'SET-' . $q->qr_id );
    if ( ! isset( $qr_sets[ $set_key ] ) ) {
        $qr_sets[ $set_key ] = array(
            'set_code'          => $set_key,
            'plan_name'         => $q->plan_name,
            'plan_code'         => $q->plan_code,
            'duration_days'     => $q->duration_days,
            'bundle_quantity'   => $q->bundle_quantity,
            'activation_date'   => $q->activation_date,
            'suspension_date'   => $q->suspension_date,
            'status'            => 'activated',
            'status_updated_by' => $q->status_updated_by,
            'items'             => array(),
        );
    }
    $qr_sets[ $set_key ]['items'][] = $q;

    if ( empty( $q->inventory_name ) ) {
        $pending_mapping_count++;
    } else {
        $linked_items_count++;
    }

    if ( $q->status === 'activated' ) {
        $active_count++;
    } elseif ( $q->status === 'suspended' ) {
        $suspended_count++;
    }
}

// Compute set statuses: a set is active if at least one item is active; suspended if all are suspended
foreach ( $qr_sets as $s_code => &$s_data ) {
    $has_active = false;
    foreach ( $s_data['items'] as $item ) {
        if ( $item->status === 'activated' ) {
            $has_active = true;
            break;
        }
    }
    $s_data['status'] = $has_active ? 'activated' : 'suspended';
    if ( ! $has_active && ! empty( $s_data['items'] ) ) {
        $s_data['status_updated_by'] = $s_data['items'][0]->status_updated_by;
    }
}
unset( $s_data );

$total_sets     = count( $qr_sets );
$total_item_qrs = count( $all_item_qrs );
$total_all_qrs  = count( $activated_qrs );
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Customer Dashboard — QR Project</title>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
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
        :root {
            --primary: #0f172a;
            --primary-light: #1e293b;
            --accent: #2563eb;
            --accent-hover: #1d4ed8;
            --accent-soft: #eff6ff;
            --indigo: #4f46e5;
            --indigo-soft: #eef2ff;
            --success: #16a34a;
            --success-soft: #dcfce7;
            --warning: #d97706;
            --warning-soft: #fef3c7;
            --danger: #dc2626;
            --danger-soft: #fee2e2;
            --bg-page: #f8fafc;
            --bg-card: #ffffff;
            --border-color: #e2e8f0;
            --border-hover: #cbd5e1;
            --text-dark: #0f172a;
            --text-muted: #64748b;
            --text-subtle: #94a3b8;
            --sidebar-width: 270px;
            --topbar-height: 64px;
            --radius-md: 8px;
            --radius-lg: 12px;
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.05);
            --shadow-md: 0 4px 12px rgba(0,0,0,0.06);
            --transition: all 0.2s ease-in-out;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            background-color: var(--bg-page);
            color: var(--text-dark);
            min-height: 100vh;
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
        }

        /* Top Navbar */
        .portal-topbar {
            height: var(--topbar-height);
            background: #ffffff;
            border-bottom: 1px solid var(--border-color);
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 24px;
            box-shadow: 0 1px 4px rgba(0,0,0,0.03);
        }

        .topbar-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: var(--text-dark);
        }

        .topbar-brand .brand-badge {
            background: linear-gradient(135deg, #1e3a8a, #2563eb);
            color: #ffffff;
            width: 36px;
            height: 36px;
            border-radius: var(--radius-md);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            font-weight: 700;
            box-shadow: 0 2px 6px rgba(37,99,235,0.3);
        }

        .topbar-brand .brand-title {
            font-size: 17px;
            font-weight: 700;
            color: var(--text-dark);
            letter-spacing: -0.3px;
        }

        .topbar-brand .brand-subtitle {
            font-size: 11px;
            background: #e2e8f0;
            color: #475569;
            padding: 2px 6px;
            border-radius: 4px;
            margin-left: 6px;
            font-weight: 600;
            text-transform: uppercase;
        }

        .topbar-actions {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .user-profile-pill {
            display: flex;
            align-items: center;
            gap: 10px;
            background: var(--bg-page);
            border: 1px solid var(--border-color);
            padding: 4px 12px 4px 6px;
            border-radius: 30px;
        }

        .avatar-circle {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: #2563eb;
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 13px;
        }

        .user-profile-pill .user-name {
            font-size: 13px;
            font-weight: 600;
            color: var(--text-dark);
        }

        .btn-topbar-logout {
            padding: 7px 14px;
            background: #f1f5f9;
            color: #475569;
            border: 1px solid var(--border-color);
            border-radius: var(--radius-md);
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 6px;
            transition: var(--transition);
        }

        .btn-topbar-logout:hover {
            background: var(--danger-soft);
            color: var(--danger);
            border-color: #fecaca;
        }

        .btn-hamburger {
            display: none;
            background: none;
            border: none;
            cursor: pointer;
            padding: 8px;
            color: var(--text-dark);
            font-size: 20px;
        }

        /* App Layout Container */
        .portal-layout {
            display: flex;
            margin-top: var(--topbar-height);
            min-height: calc(100vh - var(--topbar-height));
        }

        /* Left Sidebar Navigation */
        .portal-sidebar {
            width: var(--sidebar-width);
            background: #ffffff;
            border-right: 1px solid var(--border-color);
            position: fixed;
            top: var(--topbar-height);
            bottom: 0;
            left: 0;
            z-index: 900;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            overflow-y: auto;
            transition: transform 0.25s ease-in-out;
        }

        .sidebar-user-header {
            padding: 24px 20px;
            border-bottom: 1px solid var(--border-color);
            background: linear-gradient(180deg, #f8fafc 0%, #ffffff 100%);
            text-align: center;
        }

        .sidebar-avatar-lg {
            width: 58px;
            height: 58px;
            background: linear-gradient(135deg, #1e3a8a, #3b82f6);
            color: #ffffff;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            font-weight: 700;
            margin: 0 auto 10px;
            box-shadow: 0 3px 10px rgba(37,99,235,0.25);
        }

        .sidebar-user-header h4 {
            font-size: 15px;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 4px;
        }

        .verified-badge-sm {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            background: var(--success-soft);
            color: var(--success);
            font-size: 11px;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 20px;
            border: 1px solid #bbf7d0;
        }

        .sidebar-menu {
            padding: 16px 12px;
            display: flex;
            flex-direction: column;
            gap: 6px;
            flex-grow: 1;
        }

        .nav-tab-btn {
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: 100%;
            padding: 12px 16px;
            background: transparent;
            border: 1px solid transparent;
            border-radius: var(--radius-md);
            color: #475569;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
            text-align: left;
        }

        .nav-tab-btn .nav-left {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .nav-tab-btn .nav-icon {
            font-size: 18px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .nav-tab-btn .badge-counter {
            background: #e2e8f0;
            color: #475569;
            font-size: 11px;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 12px;
            transition: var(--transition);
        }

        .nav-tab-btn:hover {
            background: #f1f5f9;
            color: var(--text-dark);
        }

        .nav-tab-btn.active {
            background: #eff6ff;
            color: #1d4ed8;
            border-color: #bfdbfe;
            font-weight: 700;
        }

        .nav-tab-btn.active .badge-counter {
            background: #2563eb;
            color: #ffffff;
        }

        .nav-tab-logout {
            color: #64748b;
        }

        .nav-tab-logout:hover {
            background: var(--danger-soft);
            color: var(--danger);
            border-color: #fecaca;
        }

        .sidebar-footer {
            padding: 16px 20px;
            border-top: 1px solid var(--border-color);
            background: #ffffff;
            font-size: 11px;
            color: var(--text-muted);
            text-align: center;
        }

        /* Main Workspace Area */
        .portal-main {
            margin-left: var(--sidebar-width);
            flex: 1;
            padding: 30px;
            width: calc(100% - var(--sidebar-width));
            max-width: 1200px;
        }

        /* Mobile Horizontal Quick Navigation */
        .mobile-quick-nav {
            display: none;
            background: #ffffff;
            border-bottom: 1px solid var(--border-color);
            padding: 8px 12px;
            margin: -15px -15px 20px -15px;
            position: sticky;
            top: var(--topbar-height);
            z-index: 800;
            overflow-x: auto;
            white-space: nowrap;
            -webkit-overflow-scrolling: touch;
        }

        .mobile-quick-nav::-webkit-scrollbar {
            display: none;
        }

        .m-nav-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            border-radius: 20px;
            background: #f1f5f9;
            color: #475569;
            border: 1px solid var(--border-color);
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            margin-right: 6px;
        }

        .m-nav-pill.active {
            background: #2563eb;
            color: #ffffff;
            border-color: #2563eb;
        }

        .m-nav-pill-logout {
            color: #b91c1c;
        }

        /* Tab Content Panes */
        .tab-pane {
            display: none;
            animation: fadeIn 0.25s ease-in-out;
        }

        .tab-pane.active {
            display: block;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(4px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Content Headers */
        .pane-header {
            margin-bottom: 24px;
        }

        .pane-header h2 {
            font-size: 22px;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 4px;
            letter-spacing: -0.3px;
        }

        .pane-header p {
            font-size: 14px;
            color: var(--text-muted);
        }

        /* Cards & Container */
        .portal-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-lg);
            padding: 24px;
            margin-bottom: 24px;
            box-shadow: var(--shadow-sm);
        }

        .portal-card h3 {
            font-size: 16px;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 18px;
            display: flex;
            align-items: center;
            gap: 8px;
            padding-bottom: 12px;
            border-bottom: 1px solid var(--border-color);
        }

        /* KPI Quick Stats Row */
        .kpi-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }

        .kpi-card {
            background: #ffffff;
            border: 1px solid var(--border-color);
            border-radius: var(--radius-lg);
            padding: 18px;
            box-shadow: var(--shadow-sm);
        }

        .kpi-card .kpi-num {
            font-size: 26px;
            font-weight: 800;
            color: var(--text-dark);
            line-height: 1;
            margin-bottom: 6px;
        }

        .kpi-card .kpi-label {
            font-size: 12px;
            font-weight: 600;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* Filter & Search Bar */
        .filter-search-bar {
            background: #ffffff;
            border: 1px solid var(--border-color);
            border-radius: var(--radius-lg);
            padding: 14px 18px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
        }

        .search-box-wrapper {
            position: relative;
            flex: 1;
            min-width: 240px;
        }

        .search-box-wrapper input {
            width: 100%;
            padding: 9px 14px 9px 36px;
            border: 1px solid var(--border-color);
            border-radius: var(--radius-md);
            font-size: 13px;
        }

        .search-box-wrapper .search-icon {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-subtle);
            font-size: 14px;
        }

        .filter-dropdown-wrapper {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .filter-dropdown-wrapper select {
            padding: 9px 14px;
            border: 1px solid var(--border-color);
            border-radius: var(--radius-md);
            font-size: 13px;
            font-weight: 600;
            color: #334155;
            background: #f8fafc;
        }

        /* ==================================================== */
        /* MASTER BUNDLE PACK CARDS & ACCORDION DRAWER          */
        /* ==================================================== */
        .bundle-pack-wrapper {
            background: #ffffff;
            border: 1px solid var(--border-color);
            border-radius: var(--radius-lg);
            margin-bottom: 22px;
            box-shadow: var(--shadow-sm);
            overflow: hidden;
            transition: var(--transition);
        }

        .bundle-pack-wrapper:hover {
            border-color: #93c5fd;
            box-shadow: var(--shadow-md);
        }

        .bundle-pack-wrapper.is-active {
            border-left: 5px solid #4f46e5;
        }

        .bundle-pack-wrapper.is-suspended {
            border-left: 5px solid var(--danger);
        }

        .bundle-header-row {
            padding: 22px 24px;
            cursor: pointer;
            background: linear-gradient(180deg, #fbfcfe 0%, #ffffff 100%);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
            user-select: none;
            transition: var(--transition);
        }

        .bundle-header-row:hover {
            background: #f8fafc;
        }

        .bundle-pack-wrapper.open .bundle-header-row {
            border-bottom: 1px solid var(--border-color);
            background: #f8fafc;
        }

        .bundle-title-group {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .bundle-code-tag {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 18px;
            font-weight: 800;
            color: #312e81;
            background: #e0e7ff;
            border: 1px solid #c7d2fe;
            padding: 4px 12px;
            border-radius: 6px;
            letter-spacing: 0.5px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .bundle-plan-badge {
            background: #f1f5f9;
            color: #334155;
            font-size: 13px;
            font-weight: 600;
            padding: 3px 10px;
            border-radius: 6px;
            border: 1px solid #e2e8f0;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.3px;
        }

        .status-badge.active {
            background: var(--success-soft);
            color: #15803d;
            border: 1px solid #bbf7d0;
        }

        .status-badge.suspended {
            background: var(--danger-soft);
            color: #b91c1c;
            border: 1px solid #fecaca;
        }

        .bundle-controls-group {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .btn-toggle-accordion {
            background: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
            padding: 8px 14px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: var(--transition);
        }

        .btn-toggle-accordion:hover {
            background: #dbeafe;
        }

        .btn-toggle-accordion .accordion-arrow {
            transition: transform 0.25s ease;
            font-size: 11px;
        }

        .bundle-pack-wrapper.open .btn-toggle-accordion .accordion-arrow {
            transform: rotate(180deg);
        }

        /* Bundle Summary Info Strip */
        .bundle-summary-strip {
            padding: 12px 24px;
            background: #fafbff;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 13px;
            color: #475569;
            flex-wrap: wrap;
            gap: 12px;
        }

        .bundle-summary-strip .progress-indicator {
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
        }

        .progress-bar-bg {
            width: 100px;
            height: 8px;
            background: #e2e8f0;
            border-radius: 10px;
            overflow: hidden;
        }

        .progress-bar-fill {
            height: 100%;
            background: #2563eb;
            border-radius: 10px;
            transition: width 0.3s ease;
        }

        /* Expandable Child QRs Drawer */
        .bundle-children-drawer {
            display: none;
            padding: 24px;
            background: #f8fafc;
        }

        .bundle-pack-wrapper.open .bundle-children-drawer {
            display: block;
            animation: fadeIn 0.25s ease-in-out;
        }

        .bundle-children-title {
            font-size: 14px;
            font-weight: 700;
            color: #334155;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        /* Standard Item QR Cards (Common Style) */
        .qr-card-item {
            background: #ffffff;
            border: 1px solid var(--border-color);
            border-radius: var(--radius-lg);
            padding: 20px 22px;
            margin-bottom: 16px;
            box-shadow: var(--shadow-sm);
            transition: var(--transition);
        }

        .qr-card-item:hover {
            border-color: #cbd5e1;
            box-shadow: var(--shadow-md);
        }

        .qr-card-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 14px;
            flex-wrap: wrap;
        }

        .qr-code-identity {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .qr-code-identity .code-badge {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 15px;
            font-weight: 800;
            color: #1e3a8a;
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            padding: 3px 9px;
            border-radius: 6px;
            letter-spacing: 0.5px;
        }

        .qr-code-identity .pack-link-badge {
            font-size: 12px;
            color: #64748b;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .qr-code-identity .pack-link-badge code {
            color: #3730a3;
            background: #eef2ff;
            padding: 2px 6px;
            border-radius: 4px;
            border: 1px solid #c7d2fe;
        }

        .qr-card-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .btn-qr-action {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 13px;
            font-size: 12px;
            font-weight: 600;
            border-radius: 6px;
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
            border: 1px solid transparent;
        }

        .btn-qr-suspend {
            background: #fffbeb;
            color: #b45309;
            border-color: #fde68a;
        }

        .btn-qr-suspend:hover {
            background: #fef3c7;
            color: #92400e;
        }

        .btn-qr-reactivate {
            background: #f0fdf4;
            color: #15803d;
            border-color: #bbf7d0;
        }

        .btn-qr-reactivate:hover {
            background: #dcfce7;
            color: #166534;
        }

        .btn-qr-scan {
            background: #eff6ff;
            color: #1d4ed8;
            border-color: #bfdbfe;
        }

        .btn-qr-scan:hover {
            background: #dbeafe;
            color: #1e40af;
        }

        .btn-qr-map {
            background: #2563eb;
            color: #ffffff;
            border: none;
            padding: 8px 16px;
            font-weight: 700;
            box-shadow: 0 2px 6px rgba(37,99,235,0.25);
        }

        .btn-qr-map:hover {
            background: #1d4ed8;
        }

        .mapping-pending-banner {
            background: #fffbeb;
            border: 1px solid #fde68a;
            border-radius: var(--radius-md);
            padding: 14px 18px;
            margin-bottom: 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }

        .mapping-pending-banner .banner-msg {
            font-size: 13px;
            color: #92400e;
            line-height: 1.5;
        }

        .mapped-details-box {
            background: #f8fafc;
            border: 1px solid var(--border-color);
            border-radius: var(--radius-md);
            padding: 12px 16px;
            margin-bottom: 14px;
            font-size: 13px;
        }

        .mapped-details-box .category-tag {
            display: inline-block;
            background: #2563eb;
            color: #ffffff;
            font-size: 11px;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 4px;
            margin-bottom: 6px;
            text-transform: uppercase;
        }

        .mapped-details-box .meta-row {
            display: flex;
            align-items: baseline;
            gap: 8px;
            color: #1e293b;
        }

        .mapped-details-box .meta-label {
            font-weight: 700;
            color: #475569;
        }

        .mapped-details-box .meta-val {
            font-weight: 600;
            color: #0f172a;
        }

        .gallery-container {
            margin-top: 10px;
        }

        .gallery-label {
            font-size: 11px;
            font-weight: 700;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
        }

        .gallery-thumbnails-grid {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .gallery-thumb-item {
            width: 68px;
            height: 68px;
            border-radius: var(--radius-md);
            border: 1px solid var(--border-color);
            overflow: hidden;
            cursor: pointer;
            transition: var(--transition);
            background: #f1f5f9;
        }

        .gallery-thumb-item:hover {
            transform: scale(1.06);
            border-color: #2563eb;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }

        .gallery-thumb-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .qr-card-footer {
            font-size: 12px;
            color: #64748b;
            padding-top: 10px;
            border-top: 1px dashed var(--border-color);
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 8px;
        }

        /* Account Details Grid */
        .profile-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }

        .profile-field-box {
            background: #f8fafc;
            border: 1px solid var(--border-color);
            border-radius: var(--radius-md);
            padding: 14px 16px;
        }

        .profile-field-box .field-label {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            color: var(--text-muted);
            letter-spacing: 0.5px;
            margin-bottom: 6px;
        }

        .profile-field-box .field-value {
            font-size: 15px;
            font-weight: 600;
            color: var(--text-dark);
            word-break: break-word;
        }

        .form-grid-2col {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 6px;
        }

        .form-group input, 
        .form-group textarea, 
        .form-group select {
            width: 100%;
            padding: 10px 14px;
            border: 1px solid var(--border-color);
            border-radius: var(--radius-md);
            font-size: 14px;
            color: var(--text-dark);
            background: #ffffff;
            transition: var(--transition);
        }

        .form-group input:focus, 
        .form-group textarea:focus, 
        .form-group select:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(37,99,235,0.15);
        }

        .form-group input[disabled] {
            background: #f1f5f9;
            color: #64748b;
            cursor: not-allowed;
        }

        .btn-primary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            background: var(--accent);
            color: #ffffff;
            padding: 10px 20px;
            font-size: 14px;
            font-weight: 600;
            border-radius: var(--radius-md);
            border: none;
            cursor: pointer;
            transition: var(--transition);
        }

        .btn-primary:hover {
            background: var(--accent-hover);
        }

        .btn-primary:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        /* Support Channels & FAQ */
        .support-channels-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 18px;
            margin-bottom: 28px;
        }

        .channel-card {
            background: #ffffff;
            border: 1px solid var(--border-color);
            border-radius: var(--radius-lg);
            padding: 20px;
            box-shadow: var(--shadow-sm);
            text-align: center;
            transition: var(--transition);
        }

        .channel-card:hover {
            border-color: #93c5fd;
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .channel-icon {
            width: 48px;
            height: 48px;
            background: var(--accent-soft);
            color: var(--accent);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            margin: 0 auto 12px;
        }

        .channel-card h4 {
            font-size: 15px;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 6px;
        }

        .channel-card p {
            font-size: 13px;
            color: var(--text-muted);
            margin-bottom: 12px;
        }

        .channel-card a {
            font-size: 14px;
            font-weight: 700;
            color: var(--accent);
            text-decoration: none;
        }

        .faq-accordion {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .faq-item {
            background: #f8fafc;
            border: 1px solid var(--border-color);
            border-radius: var(--radius-md);
            overflow: hidden;
        }

        .faq-question {
            padding: 14px 18px;
            font-size: 14px;
            font-weight: 700;
            color: var(--text-dark);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: space-between;
            user-select: none;
            transition: var(--transition);
        }

        .faq-question:hover {
            background: #f1f5f9;
        }

        .faq-answer {
            display: none;
            padding: 0 18px 16px 18px;
            font-size: 13px;
            line-height: 1.6;
            color: #475569;
        }

        .faq-item.open .faq-answer {
            display: block;
        }

        .faq-item.open .faq-icon {
            transform: rotate(180deg);
        }

        /* Lightbox Image Preview Modal */
        .lightbox-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(15, 23, 42, 0.85);
            z-index: 10000;
            align-items: center;
            justify-content: center;
            padding: 20px;
            backdrop-filter: blur(4px);
        }

        .lightbox-modal.show {
            display: flex;
        }

        .lightbox-content {
            max-width: 90vw;
            max-height: 85vh;
            position: relative;
        }

        .lightbox-content img {
            max-width: 100%;
            max-height: 85vh;
            border-radius: var(--radius-md);
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
        }

        .lightbox-close {
            position: absolute;
            top: -40px;
            right: 0;
            background: transparent;
            border: none;
            color: #ffffff;
            font-size: 28px;
            cursor: pointer;
        }

        .ajax-alert {
            display: none;
            padding: 12px 16px;
            border-radius: var(--radius-md);
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 16px;
        }

        .ajax-alert.success {
            background: var(--success-soft);
            color: #15803d;
            border: 1px solid #bbf7d0;
        }

        .ajax-alert.error {
            background: var(--danger-soft);
            color: #b91c1c;
            border: 1px solid #fecaca;
        }

        /* Responsive Breakpoints */
        @media (max-width: 920px) {
            .portal-sidebar {
                transform: translateX(-100%);
            }

            .portal-sidebar.open {
                transform: translateX(0);
                box-shadow: 4px 0 20px rgba(0,0,0,0.15);
            }

            .portal-main {
                margin-left: 0;
                width: 100%;
                padding: 18px 15px;
            }

            .btn-hamburger {
                display: block;
            }

            .mobile-quick-nav {
                display: flex;
            }

            .topbar-brand .brand-title {
                font-size: 15px;
            }

            .user-profile-pill .user-name {
                display: none;
            }

            .form-grid-2col {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>

<!-- Topbar Navigation -->
<header class="portal-topbar">
    <div style="display:flex; align-items:center; gap:10px;">
        <button class="btn-hamburger" id="btn-toggle-sidebar" aria-label="Toggle Navigation">
            ☰
        </button>
        <a href="<?php echo esc_url( home_url( '/customer-portal/' ) ); ?>" class="topbar-brand">
            <div class="brand-badge">🛡️</div>
            <div>
                <span class="brand-title">QR Project</span>
                <span class="brand-subtitle">Customer Portal</span>
            </div>
        </a>
    </div>

    <div class="topbar-actions">
        <div class="user-profile-pill">
            <div class="avatar-circle">
                <?php echo strtoupper( substr( $user->display_name, 0, 1 ) ); ?>
            </div>
            <span class="user-name"><?php echo esc_html( $user->display_name ); ?></span>
        </div>
        <a href="<?php echo esc_url( home_url( '/customer-logout/' ) ); ?>" class="btn-topbar-logout">
            <span>🚪</span>
            <span>Logout</span>
        </a>
    </div>
</header>

<div class="portal-layout">

    <!-- Left Sidebar Navigation -->
    <aside class="portal-sidebar" id="portal-sidebar">
        <div>
            <div class="sidebar-user-header">
                <div class="sidebar-avatar-lg">
                    <?php echo strtoupper( substr( $user->display_name, 0, 1 ) ); ?>
                </div>
                <h4><?php echo esc_html( $user->display_name ); ?></h4>
                <span class="verified-badge-sm">✓ Verified Customer</span>
            </div>

            <nav class="sidebar-menu">
                <!-- 1. QR Sets Tab -->
                <button type="button" class="nav-tab-btn active" data-tab="bundles" onclick="switchTab('bundles')">
                    <span class="nav-left">
                        <span class="nav-icon">📦</span>
                        <span>My QR Sets</span>
                    </span>
                    <span class="badge-counter"><?php echo $total_sets; ?></span>
                </button>

                <!-- 2. QR Details Tab -->
                <button type="button" class="nav-tab-btn" data-tab="qrcodes" onclick="switchTab('qrcodes')">
                    <span class="nav-left">
                        <span class="nav-icon">🏷️</span>
                        <span>QR Details</span>
                    </span>
                    <span class="badge-counter"><?php echo $total_item_qrs; ?></span>
                </button>

                <!-- 3. Account Details Tab -->
                <button type="button" class="nav-tab-btn" data-tab="account" onclick="switchTab('account')">
                    <span class="nav-left">
                        <span class="nav-icon">👤</span>
                        <span>Account Details</span>
                    </span>
                </button>

                <!-- 4. Contact Us Tab -->
                <button type="button" class="nav-tab-btn" data-tab="contact" onclick="switchTab('contact')">
                    <span class="nav-left">
                        <span class="nav-icon">📞</span>
                        <span>Contact Us</span>
                    </span>
                </button>

                <!-- 5. Buy New QRs Link -->
                <a href="<?php echo esc_url( home_url( '/buy-now/' ) ); ?>" class="nav-tab-btn" style="color:#2563eb; background:#eff6ff; font-weight:700;">
                    <span class="nav-left">
                        <span class="nav-icon">🛒</span>
                        <span>Buy New QRs</span>
                    </span>
                    <span class="badge-counter" style="background:#2563eb; color:#fff;">NEW</span>
                </a>

                <!-- 6. Logout Action -->
                <a href="<?php echo esc_url( home_url( '/customer-logout/' ) ); ?>" class="nav-tab-btn nav-tab-logout">
                    <span class="nav-left">
                        <span class="nav-icon">🚪</span>
                        <span>Logout</span>
                    </span>
                </a>
            </nav>
        </div>

        <div class="sidebar-footer">
            QR Project Platform &copy; <?php echo date('Y'); ?>
        </div>
    </aside>

    <!-- Main Content Workspace -->
    <main class="portal-main">

        <!-- Mobile Horizontal Tab Bar (Sticky on Small Screens) -->
        <nav class="mobile-quick-nav">
            <button type="button" class="m-nav-pill active" data-tab="bundles" onclick="switchTab('bundles')">📦 QR Sets (<?php echo $total_sets; ?>)</button>
            <button type="button" class="m-nav-pill" data-tab="qrcodes" onclick="switchTab('qrcodes')">🏷️ QR Details (<?php echo $total_item_qrs; ?>)</button>
            <button type="button" class="m-nav-pill" data-tab="account" onclick="switchTab('account')">👤 Account</button>
            <button type="button" class="m-nav-pill" data-tab="contact" onclick="switchTab('contact')">📞 Contact Us</button>
            <a href="<?php echo esc_url( home_url( '/buy-now/' ) ); ?>" class="m-nav-pill" style="color:#2563eb; font-weight:700;">🛒 Buy QRs</a>
            <a href="<?php echo esc_url( home_url( '/customer-logout/' ) ); ?>" class="m-nav-pill m-nav-pill-logout">🚪 Logout</a>
        </nav>

        <?php if ( isset( $_GET['purchase_success'] ) && $_GET['purchase_success'] == '1' ) : 
            $order_num = isset( $_GET['order'] ) ? sanitize_text_field( $_GET['order'] ) : '';
        ?>
            <div style="background:linear-gradient(135deg, #ecfdf5, #d1fae5); border:1px solid #6ee7b7; border-radius:12px; padding:18px 20px; margin-bottom:24px; display:flex; align-items:center; justify-content:space-between; gap:16px; box-shadow:0 4px 6px -1px rgba(0,0,0,0.05);">
                <div style="display:flex; align-items:center; gap:14px;">
                    <span style="font-size:32px;">🎉</span>
                    <div>
                        <h4 style="font-size:16px; font-weight:800; color:#065f46; margin:0 0 4px;">Payment Successful & QR Pack Activated!</h4>
                        <p style="font-size:13px; color:#047857; margin:0;">
                            <?php if ( ! empty( $order_num ) ) : ?>Order <strong>#<?php echo esc_html( $order_num ); ?></strong>: <?php endif; ?>
                            Your newly purchased QR Set is now live and listed below. You can download stickers, print them, or link your vehicle/item photographs.
                        </p>
                    </div>
                </div>
                <a href="<?php echo esc_url( home_url( '/customer-portal/' ) ); ?>" style="background:#059669; color:#fff; padding:8px 14px; border-radius:8px; font-size:12px; font-weight:700; text-decoration:none; white-space:nowrap;">Dismiss</a>
            </div>
        <?php endif; ?>

        <!-- ========================================================= -->
        <!-- TAB 1: QR SETS TAB (Hierarchical Set Pack View)           -->
        <!-- ========================================================= -->
        <section class="tab-pane active" id="pane-bundles">
            <div class="pane-header">
                <h2>📦 My QR Sets & Packs</h2>
                <p>Manage your registered QR packs. Click on any QR Set to inspect, map details, or manage operational status of individual item stickers.</p>
            </div>

            <!-- Sets KPI Overview -->
            <div class="kpi-row">
                <div class="kpi-card">
                    <div class="kpi-num" style="color:#4f46e5;"><?php echo $total_sets; ?></div>
                    <div class="kpi-label">Active QR Sets</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-num" style="color:#2563eb;"><?php echo $linked_items_count; ?></div>
                    <div class="kpi-label">Total Linked Items</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-num" style="color:#16a34a;"><?php echo $active_count; ?></div>
                    <div class="kpi-label">Active Codes</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-num" style="color:#d97706;"><?php echo $pending_mapping_count; ?></div>
                    <div class="kpi-label">Pending Mapping</div>
                </div>
            </div>

            <?php if ( empty( $qr_sets ) ) : ?>
                <div class="portal-card" style="text-align:center; padding:50px 20px;">
                    <div style="font-size:44px; margin-bottom:12px;">📦</div>
                    <h3 style="border:none; justify-content:center; margin-bottom:8px;">No QR Sets Activated</h3>
                    <p style="color:#64748b; max-width:480px; margin:0 auto 20px;">You haven't activated any QR sets on your account yet. When you scan any QR sticker in a set to activate it, your complete set will appear here.</p>
                </div>
            <?php else : ?>
                <div id="master-bundles-list-container">
                    <?php 
                    $s_index = 0;
                    foreach ( $qr_sets as $s_code => $set_data ) : 
                        $s_index++;
                        $is_set_active = ( $set_data['status'] === 'activated' );
                        $children      = $set_data['items'];
                        $child_count   = count( $children );

                        // Calculate mapping progress for this set
                        $set_mapped = 0;
                        foreach ( $children as $c_item ) {
                            if ( ! empty( $c_item->inventory_name ) ) {
                                $set_mapped++;
                            }
                        }
                        $pct_mapped = $child_count > 0 ? round( ( $set_mapped / $child_count ) * 100 ) : 0;
                    ?>
                        <div class="bundle-pack-wrapper <?php echo $is_set_active ? 'is-active' : 'is-suspended'; ?> <?php echo $s_index === 1 ? 'open' : ''; ?>" 
                             id="bundle-pack-<?php echo esc_attr( $s_code ); ?>">
                            
                            <!-- Clickable Header Row -->
                            <div class="bundle-header-row" onclick="toggleBundleCard('<?php echo esc_js( $s_code ); ?>')">
                                <div class="bundle-title-group">
                                    <span class="bundle-code-tag">
                                        <span>📦</span>
                                        <span>Set: <strong><?php echo esc_html( $s_code ); ?></strong></span>
                                    </span>

                                    <span class="bundle-plan-badge">
                                        <?php echo esc_html( $set_data['plan_name'] ); ?>
                                    </span>

                                    <span class="status-badge <?php echo $is_set_active ? 'active' : 'suspended'; ?>">
                                        <?php echo $is_set_active ? '● Active' : '⏸ Suspended'; ?>
                                    </span>
                                </div>

                                <div class="bundle-controls-group" onclick="event.stopPropagation();">
                                    <?php if ( $is_set_active ) : ?>
                                        <button type="button" class="btn-qr-action btn-qr-suspend" onclick="toggleQRSetStatus('<?php echo esc_js( $s_code ); ?>', 'suspended')">
                                            ⏸️ Suspend Set
                                        </button>
                                    <?php else : ?>
                                        <?php if ( $set_data['status_updated_by'] === 'admin' ) : ?>
                                            <button type="button" class="btn-qr-action" style="background:#f1f5f9; color:#94a3b8; border-color:#cbd5e1; cursor:not-allowed;" title="Suspended by Administrator. Please contact support." disabled>
                                                🔒 Suspended by Admin
                                            </button>
                                        <?php elseif ( $set_data['status_updated_by'] === 'client' ) : ?>
                                            <button type="button" class="btn-qr-action" style="background:#f1f5f9; color:#94a3b8; border-color:#cbd5e1; cursor:not-allowed;" title="Suspended by issuing business. Please contact business." disabled>
                                                🔒 Suspended by Business
                                            </button>
                                        <?php else : ?>
                                            <button type="button" class="btn-qr-action btn-qr-reactivate" onclick="toggleQRSetStatus('<?php echo esc_js( $s_code ); ?>', 'activated')">
                                                ▶️ Reactivate Set
                                            </button>
                                        <?php endif; ?>
                                    <?php endif; ?>

                                    <button type="button" class="btn-toggle-accordion" onclick="toggleBundleCard('<?php echo esc_js( $s_code ); ?>')">
                                        <span>📂 View Set Stickers (<?php echo $child_count; ?>)</span>
                                        <span class="accordion-arrow">▼</span>
                                    </button>
                                </div>
                            </div>

                            <!-- Summary Strip -->
                            <div class="bundle-summary-strip">
                                <div>
                                    <strong>Activated:</strong> <?php echo ! empty( $set_data['activation_date'] ) ? date( 'd M Y, H:i', strtotime( $set_data['activation_date'] ) ) : '—'; ?> &bull; 
                                    <strong>Valid Until:</strong> <?php echo ! empty( $set_data['suspension_date'] ) ? date( 'd M Y', strtotime( $set_data['suspension_date'] ) ) : '—'; ?>
                                </div>
                                <div class="progress-indicator">
                                    <span>Item Mapping: <strong><?php echo $set_mapped; ?> / <?php echo $child_count; ?></strong></span>
                                    <div class="progress-bar-bg" title="<?php echo $pct_mapped; ?>% items mapped">
                                        <div class="progress-bar-fill" style="width: <?php echo $pct_mapped; ?>%;"></div>
                                    </div>
                                </div>
                            </div>

                            <!-- Expanded Drawer: Child QRs under this Set -->
                            <div class="bundle-children-drawer">
                                <div class="bundle-children-title">
                                    <span>📋 Item QR Stickers in Set <code><?php echo esc_html( $s_code ); ?></code> (<?php echo $child_count; ?> Total)</span>
                                    <span style="font-size:12px; font-weight:normal; color:#64748b;">(Manage each item individually or manage whole set above)</span>
                                </div>

                                <?php if ( empty( $children ) ) : ?>
                                    <p style="color:#64748b; font-style:italic;">No child QR codes found for this set.</p>
                                <?php else : ?>
                                    <?php foreach ( $children as $child ) : 
                                        $c_meta      = QR_Project_Customer_Auth::get_inventory_meta( $child->qr_id );
                                        $c_is_linked = ! empty( $child->inventory_name );
                                    ?>
                                        <div class="qr-card-item">
                                            <div class="qr-card-header">
                                                <div class="qr-code-identity">
                                                    <span class="code-badge"><?php echo esc_html( $child->unique_code ); ?></span>

                                                    <?php if ( $c_is_linked ) : ?>
                                                        <span style="font-size:13px; font-weight:700; color:#1e293b;">(<?php echo esc_html( $child->inventory_name ); ?>)</span>
                                                    <?php else : ?>
                                                        <span style="font-size:12px; color:#92400e; background:#fef3c7; border:1px solid #fde68a; padding:2px 8px; border-radius:4px; font-weight:600;">⚠️ Pending Item Mapping</span>
                                                    <?php endif; ?>

                                                    <span class="status-badge <?php echo $child->status === 'activated' ? 'active' : 'suspended'; ?>">
                                                        <?php echo $child->status === 'activated' ? '● Active' : '⏸ Suspended'; ?>
                                                    </span>
                                                </div>

                                                <div class="qr-card-actions">
                                                    <?php if ( $child->status === 'activated' ) : ?>
                                                        <button type="button" class="btn-qr-action btn-qr-suspend" onclick="toggleQRStatus(<?php echo $child->qr_id; ?>, 'suspended', false)">
                                                            ⏸️ Suspend
                                                        </button>
                                                    <?php else : ?>
                                                        <?php if ( $child->status_updated_by === 'admin' ) : ?>
                                                            <button type="button" class="btn-qr-action" style="background:#f1f5f9; color:#94a3b8; border-color:#cbd5e1; cursor:not-allowed;" title="Suspended by Administrator. Please contact support." disabled>
                                                                🔒 Suspended by Admin
                                                            </button>
                                                        <?php elseif ( $child->status_updated_by === 'client' ) : ?>
                                                            <button type="button" class="btn-qr-action" style="background:#f1f5f9; color:#94a3b8; border-color:#cbd5e1; cursor:not-allowed;" title="Suspended by issuing business. Please contact business." disabled>
                                                                🔒 Suspended by Business
                                                            </button>
                                                        <?php else : ?>
                                                            <button type="button" class="btn-qr-action btn-qr-reactivate" onclick="toggleQRStatus(<?php echo $child->qr_id; ?>, 'activated', false)">
                                                                ▶️ Reactivate
                                                            </button>
                                                        <?php endif; ?>
                                                    <?php endif; ?>

                                                    <?php if ( $c_is_linked ) : ?>
                                                        <a href="<?php echo esc_url( home_url( '/contact-qr/?qr_id=' . $child->unique_code ) ); ?>" target="_blank" class="btn-qr-action btn-qr-scan">
                                                            👁️ Scan View
                                                        </a>
                                                    <?php endif; ?>
                                                </div>
                                            </div>

                                            <?php if ( ! $c_is_linked ) : ?>
                                                <div class="mapping-pending-banner">
                                                    <div class="banner-msg">
                                                        <strong>⚠️ Item Not Mapped Yet:</strong> Link an inventory category (Vehicle, Electronics, Pet, Location, etc.) and photographs to activate finder connect for this QR code.
                                                    </div>
                                                    <div>
                                                        <a href="<?php echo esc_url( home_url( '/qr-activate/?qr_id=' . $child->unique_code ) ); ?>" class="btn-qr-action btn-qr-map">
                                                            🔗 Map Item & Photographs &rarr;
                                                        </a>
                                                    </div>
                                                </div>
                                            <?php else : ?>
                                                <div class="mapped-details-box">
                                                    <span class="category-tag"><?php echo esc_html( $child->inventory_name ); ?></span>
                                                    <div class="meta-row">
                                                        <?php if ( isset( $c_meta['vehicle_number'] ) ) : ?>
                                                            <span class="meta-label">Vehicle Registration No:</span>
                                                            <span class="meta-val"><?php echo esc_html( $c_meta['vehicle_number'] ); ?></span>
                                                        <?php elseif ( isset( $c_meta['model_number'] ) ) : ?>
                                                            <span class="meta-label">Model / Serial Number:</span>
                                                            <span class="meta-val"><?php echo esc_html( $c_meta['model_number'] ); ?></span>
                                                        <?php elseif ( isset( $c_meta['breed'] ) ) : ?>
                                                            <span class="meta-label">Pet Breed / Name:</span>
                                                            <span class="meta-val"><?php echo esc_html( $c_meta['breed'] ); ?></span>
                                                        <?php elseif ( isset( $c_meta['location_address'] ) ) : ?>
                                                            <span class="meta-label">Address / Landmark:</span>
                                                            <span class="meta-val"><?php echo esc_html( $c_meta['location_address'] ); ?></span>
                                                        <?php elseif ( isset( $c_meta['item_description'] ) ) : ?>
                                                            <span class="meta-label">Identifying Description:</span>
                                                            <span class="meta-val"><?php echo esc_html( $c_meta['item_description'] ); ?></span>
                                                        <?php endif; ?>
                                                    </div>

                                                    <?php if ( ! empty( $c_meta ) ) : 
                                                        $c_has_photos = false;
                                                        for ( $cp = 1; $cp <= 4; $cp++ ) {
                                                            if ( ! empty( $c_meta['photo_' . $cp] ) ) {
                                                                $c_has_photos = true;
                                                                break;
                                                            }
                                                        }
                                                        if ( $c_has_photos ) :
                                                    ?>
                                                        <div class="gallery-container">
                                                            <div class="gallery-label">Uploaded Photographs:</div>
                                                            <div class="gallery-thumbnails-grid">
                                                                <?php for ( $j = 1; $j <= 4; $j++ ) : 
                                                                    $j_key = 'photo_' . $j;
                                                                    if ( ! empty( $c_meta[ $j_key ] ) ) :
                                                                ?>
                                                                    <div class="gallery-thumb-item" onclick="openLightbox('<?php echo esc_url( $c_meta[ $j_key ] ); ?>')">
                                                                        <img src="<?php echo esc_url( $c_meta[ $j_key ] ); ?>" alt="Asset Photo <?php echo $j; ?>" loading="lazy">
                                                                    </div>
                                                                <?php 
                                                                    endif;
                                                                endfor; 
                                                                ?>
                                                            </div>
                                                        </div>
                                                    <?php endif; endif; ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>

                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <!-- ========================================================= -->
        <!-- TAB 2: QR DETAILS TAB (All Individual Item QR Inventory)  -->
        <!-- ========================================================= -->
        <section class="tab-pane" id="pane-qrcodes">
            <div class="pane-header">
                <h2>🏷️ QR Code Management & Registered Items</h2>
                <p>Browse all active item QR codes, search across categories, and manage operational statuses.</p>
            </div>

            <!-- Instant Search & Status Filter Bar -->
            <div class="filter-search-bar">
                <div class="search-box-wrapper">
                    <span class="search-icon">🔍</span>
                    <input type="text" id="qr-live-search" placeholder="Search by QR code, category, bundle ID, or item details...">
                </div>
                <div class="filter-dropdown-wrapper">
                    <label for="qr-status-filter" style="font-size:12px; font-weight:700; color:#64748b;">Filter:</label>
                    <select id="qr-status-filter">
                        <option value="all">All Item QRs (<?php echo $total_item_qrs; ?>)</option>
                        <option value="active">Active Only</option>
                        <option value="suspended">Suspended Only</option>
                        <option value="pending">Pending Mapping</option>
                    </select>
                </div>
            </div>

            <!-- Item QRs List -->
            <div id="qr-items-list-container">
                <?php if ( empty( $all_item_qrs ) ) : ?>
                    <div class="portal-card" style="text-align:center; padding:50px 20px;">
                        <div style="font-size:44px; margin-bottom:12px;">🏷️</div>
                        <h3 style="border:none; justify-content:center; margin-bottom:8px;">No Item QR Codes Found</h3>
                        <p style="color:#64748b; max-width:480px; margin:0 auto 20px;">You haven't activated any item QR codes yet.</p>
                    </div>
                <?php else : ?>
                    <?php foreach ( $all_item_qrs as $q ) : 
                        $meta       = QR_Project_Customer_Auth::get_inventory_meta( $q->qr_id );
                        $is_expired = ( ! empty( $q->suspension_date ) && strtotime( $q->suspension_date ) < time() );
                        $is_linked  = ! empty( $q->inventory_name );
                        $filter_pending = ! $is_linked ? '1' : '0';
                    ?>
                        <div class="qr-card-item" 
                             data-code="<?php echo strtolower( esc_attr( $q->unique_code ) ); ?>"
                             data-bundle="<?php echo strtolower( esc_attr( $q->bundle_code ) ); ?>"
                             data-status="<?php echo esc_attr( $q->status ); ?>"
                             data-pending="<?php echo $filter_pending; ?>"
                             data-category="<?php echo strtolower( esc_attr( $q->inventory_name ?? '' ) ); ?>">
                            
                            <div class="qr-card-header">
                                <div class="qr-code-identity">
                                    <span class="code-badge"><?php echo esc_html( $q->unique_code ); ?></span>

                                    <?php if ( $is_linked ) : ?>
                                        <span style="font-size:13px; font-weight:700; color:#1e293b;">(<?php echo esc_html( $q->inventory_name ); ?>)</span>
                                    <?php else : ?>
                                        <span style="font-size:12px; color:#92400e; background:#fef3c7; border:1px solid #fde68a; padding:2px 8px; border-radius:4px; font-weight:600;">⚠️ Pending Item Mapping</span>
                                    <?php endif; ?>

                                    <?php 
                                    $set_badge = ! empty( $q->set_code ) ? $q->set_code : $q->bundle_code;
                                    if ( ! empty( $set_badge ) ) : ?>
                                        <span class="pack-link-badge" title="Set Code">
                                            <span>Set:</span> <code><?php echo esc_html( $set_badge ); ?></code>
                                        </span>
                                    <?php endif; ?>

                                    <span class="status-badge <?php echo $q->status === 'activated' ? 'active' : 'suspended'; ?>">
                                        <?php echo $q->status === 'activated' ? '● Active' : '⏸ Suspended'; ?>
                                    </span>
                                </div>

                                <div class="qr-card-actions">
                                    <?php if ( $q->status === 'activated' ) : ?>
                                        <button type="button" class="btn-qr-action btn-qr-suspend" onclick="toggleQRStatus(<?php echo $q->qr_id; ?>, 'suspended', false)">
                                            ⏸️ Suspend
                                        </button>
                                    <?php else : ?>
                                        <?php if ( $is_expired ) : ?>
                                            <span style="font-size:11px; color:#dc2626; font-weight:700;">(Plan Expired)</span>
                                        <?php elseif ( $q->status_updated_by === 'admin' ) : ?>
                                            <button type="button" class="btn-qr-action" style="background:#f1f5f9; color:#94a3b8; border-color:#cbd5e1; cursor:not-allowed;" title="Suspended by Administrator. Please contact support." disabled>
                                                🔒 Suspended by Admin
                                            </button>
                                        <?php elseif ( $q->status_updated_by === 'client' ) : ?>
                                            <button type="button" class="btn-qr-action" style="background:#f1f5f9; color:#94a3b8; border-color:#cbd5e1; cursor:not-allowed;" title="Suspended by issuing business. Please contact business." disabled>
                                                🔒 Suspended by Business
                                            </button>
                                        <?php else : ?>
                                            <button type="button" class="btn-qr-action btn-qr-reactivate" onclick="toggleQRStatus(<?php echo $q->qr_id; ?>, 'activated', false)">
                                                ▶️ Reactivate
                                            </button>
                                        <?php endif; ?>
                                    <?php endif; ?>

                                    <?php if ( $is_linked ) : ?>
                                        <a href="<?php echo esc_url( home_url( '/contact-qr/?qr_id=' . $q->unique_code ) ); ?>" target="_blank" class="btn-qr-action btn-qr-scan">
                                            👁️ Scan View
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <?php if ( ! $is_linked ) : ?>
                                <div class="mapping-pending-banner">
                                    <div class="banner-msg">
                                        <strong>⚠️ Item Not Mapped Yet:</strong> This QR code is active on your account. You can link an inventory category (Vehicle, Electronics, Pet, Location, etc.) and photographs whenever you are ready.
                                    </div>
                                    <div>
                                        <a href="<?php echo esc_url( home_url( '/qr-activate/?qr_id=' . $q->unique_code ) ); ?>" class="btn-qr-action btn-qr-map">
                                            🔗 Map Item & Photographs &rarr;
                                        </a>
                                    </div>
                                </div>
                            <?php else : ?>
                                <div class="mapped-details-box">
                                    <span class="category-tag"><?php echo esc_html( $q->inventory_name ); ?></span>
                                    <div class="meta-row">
                                        <?php if ( isset( $meta['vehicle_number'] ) ) : ?>
                                            <span class="meta-label">Vehicle Registration No:</span>
                                            <span class="meta-val"><?php echo esc_html( $meta['vehicle_number'] ); ?></span>
                                        <?php elseif ( isset( $meta['model_number'] ) ) : ?>
                                            <span class="meta-label">Model / Serial Number:</span>
                                            <span class="meta-val"><?php echo esc_html( $meta['model_number'] ); ?></span>
                                        <?php elseif ( isset( $meta['breed'] ) ) : ?>
                                            <span class="meta-label">Pet Breed / Name:</span>
                                            <span class="meta-val"><?php echo esc_html( $meta['breed'] ); ?></span>
                                        <?php elseif ( isset( $meta['location_address'] ) ) : ?>
                                            <span class="meta-label">Address / Landmark:</span>
                                            <span class="meta-val"><?php echo esc_html( $meta['location_address'] ); ?></span>
                                        <?php elseif ( isset( $meta['item_description'] ) ) : ?>
                                            <span class="meta-label">Identifying Description:</span>
                                            <span class="meta-val"><?php echo esc_html( $meta['item_description'] ); ?></span>
                                        <?php endif; ?>
                                    </div>

                                    <?php if ( ! empty( $meta ) ) : 
                                        $has_photos = false;
                                        for ( $p = 1; $p <= 4; $p++ ) {
                                            if ( ! empty( $meta['photo_' . $p] ) ) {
                                                $has_photos = true;
                                                break;
                                            }
                                        }
                                        if ( $has_photos ) :
                                    ?>
                                        <div class="gallery-container">
                                            <div class="gallery-label">Uploaded Photographs:</div>
                                            <div class="gallery-thumbnails-grid">
                                                <?php for ( $i = 1; $i <= 4; $i++ ) : 
                                                    $p_key = 'photo_' . $i;
                                                    if ( ! empty( $meta[ $p_key ] ) ) :
                                                ?>
                                                    <div class="gallery-thumb-item" onclick="openLightbox('<?php echo esc_url( $meta[ $p_key ] ); ?>')">
                                                        <img src="<?php echo esc_url( $meta[ $p_key ] ); ?>" alt="Asset Photo <?php echo $i; ?>" loading="lazy">
                                                    </div>
                                                <?php 
                                                    endif;
                                                endfor; 
                                                ?>
                                            </div>
                                        </div>
                                    <?php endif; endif; ?>
                                </div>
                            <?php endif; ?>

                            <div class="qr-card-footer">
                                <div>
                                    <strong>Plan:</strong> <?php echo esc_html( $q->plan_name ); ?> &bull; 
                                    <strong>Activated:</strong> <?php echo date( 'd M Y, H:i', strtotime( $q->activation_date ) ); ?>
                                </div>
                                <div>
                                    <strong>Valid Until:</strong> <?php echo date( 'd M Y', strtotime( $q->suspension_date ) ); ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>

        <!-- ========================================================= -->
        <!-- TAB 3: ACCOUNT DETAILS                                    -->
        <!-- ========================================================= -->
        <section class="tab-pane" id="pane-account">
            <div class="pane-header">
                <h2>👤 Account Details & Security Credentials</h2>
                <p>Manage your verified contact coordinates, recovery mobile number, and login credentials.</p>
            </div>

            <!-- Profile Summary Grid -->
            <div class="portal-card">
                <h3>📌 Account Overview</h3>
                <div class="profile-grid">
                    <div class="profile-field-box">
                        <div class="field-label">Full Name</div>
                        <div class="field-value" id="disp-user-name"><?php echo esc_html( $user->display_name ); ?></div>
                    </div>
                    <div class="profile-field-box">
                        <div class="field-label">Login Email ID</div>
                        <div class="field-value"><?php echo esc_html( $user->user_email ); ?></div>
                    </div>
                    <div class="profile-field-box">
                        <div class="field-label">Primary Mobile (Verified)</div>
                        <div class="field-value">
                            <?php echo esc_html( $primary_mob ? $primary_mob : '—' ); ?>
                            <span class="verified-badge-sm" style="margin-left:4px;">✓ Verified</span>
                        </div>
                    </div>
                    <div class="profile-field-box">
                        <div class="field-label">Alternate Mobile</div>
                        <div class="field-value" id="disp-alt-mobile"><?php echo esc_html( $alt_mob ? $alt_mob : 'Not Set' ); ?></div>
                    </div>
                    <div class="profile-field-box">
                        <div class="field-label">Quick Login PIN</div>
                        <div class="field-value" id="disp-pin-status">
                            <?php if ( $has_pin ) : ?>
                                <span class="verified-badge-sm" style="background:#f0fdf4; color:#16a34a; border-color:#bbf7d0;">✓ Active</span>
                                <small style="display:block; font-size:11px; color:#64748b; font-weight:normal; margin-top:2px;">
                                    <?php echo ! empty( $pin_updated ) ? 'Updated ' . date( 'd M Y', strtotime( $pin_updated ) ) : 'Ready to use'; ?>
                                </small>
                            <?php else : ?>
                                <span class="verified-badge-sm" style="background:#fffbeb; color:#b45309; border-color:#fde68a;">⚠️ Not Configured</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="profile-field-box">
                        <div class="field-label">Account Status</div>
                        <div class="field-value"><span class="verified-badge-sm">Active Account</span></div>
                    </div>
                    <div class="profile-field-box">
                        <div class="field-label">Registration Date</div>
                        <div class="field-value"><?php echo date( 'd M Y', strtotime( $user->user_registered ) ); ?></div>
                    </div>
                </div>
            </div>

            <div class="form-grid-2col">
                <!-- Edit Profile Form -->
                <div class="portal-card">
                    <h3>✏️ Edit Personal Information</h3>
                    <div id="alert-profile-update" class="ajax-alert"></div>
                    <form id="form-update-profile">
                        <div class="form-group">
                            <label for="prof_name">Full Name <span style="color:red;">*</span></label>
                            <input type="text" id="prof_name" name="display_name" value="<?php echo esc_attr( $user->display_name ); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="prof_email">Email ID (Login)</label>
                            <input type="email" id="prof_email" value="<?php echo esc_attr( $user->user_email ); ?>" disabled title="Email ID cannot be changed directly">
                            <small style="color:#64748b; font-size:11px;">Primary login email identifier cannot be edited.</small>
                        </div>
                        <div class="form-group">
                            <label for="prof_primary">Primary Mobile (OTP Verified)</label>
                            <input type="text" id="prof_primary" value="<?php echo esc_attr( $primary_mob ); ?>" disabled title="Verified phone number">
                            <small style="color:#64748b; font-size:11px;">This number receives one-click calls when your items are found.</small>
                        </div>
                        <div class="form-group">
                            <label for="prof_alternate">Alternate Emergency Mobile</label>
                            <input type="text" id="prof_alternate" name="alternate_mobile" value="<?php echo esc_attr( $alt_mob ); ?>" maxlength="10" placeholder="10-digit mobile number">
                            <small style="color:#64748b; font-size:11px;">Optional backup number for public finder call connect.</small>
                        </div>
                        <button type="submit" class="btn-primary" id="btn-save-profile">
                            💾 Save Profile Changes
                        </button>
                    </form>
                </div>

                <!-- Change Password Form -->
                <div class="portal-card">
                    <h3>🔒 Security & Password</h3>
                    <div id="alert-password-change" class="ajax-alert"></div>
                    <form id="form-change-password">
                        <div class="form-group">
                            <label for="pass_current">Current Password <span style="color:red;">*</span></label>
                            <input type="password" id="pass_current" name="old_password" required placeholder="Enter current password">
                        </div>
                        <div class="form-group">
                            <label for="pass_new">New Password <span style="color:red;">*</span></label>
                            <input type="password" id="pass_new" name="new_password" required minlength="6" placeholder="Minimum 6 characters">
                        </div>
                        <div class="form-group">
                            <label for="pass_confirm">Confirm New Password <span style="color:red;">*</span></label>
                            <input type="password" id="pass_confirm" name="confirm_password" required minlength="6" placeholder="Re-enter new password">
                        </div>
                        <button type="submit" class="btn-primary" id="btn-save-password">
                            🔑 Update Password
                        </button>
                    </form>
                </div>
            </div>

            <!-- Manage 6-Digit PIN Card -->
            <div class="portal-card" style="margin-top:20px;">
                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:14px;">
                    <div>
                        <h3 style="margin:0 0 4px 0;">🔢 6-Digit Quick Access PIN</h3>
                        <p style="margin:0; font-size:13px; color:#64748b;">Log in quickly using your Primary Mobile Number (<?php echo esc_html( $primary_mob ); ?>) and this secret PIN.</p>
                    </div>
                    <div>
                        <?php if ( $has_pin ) : ?>
                            <span class="verified-badge-sm" style="background:#f0fdf4; color:#16a34a; font-size:12px; padding:4px 10px;">✓ PIN Configured & Active</span>
                        <?php else : ?>
                            <span class="verified-badge-sm" style="background:#fffbeb; color:#b45309; font-size:12px; padding:4px 10px;">⚠️ PIN Not Set Yet</span>
                        <?php endif; ?>
                    </div>
                </div>

                <div id="alert-pin-update" class="ajax-alert"></div>

                <form id="form-update-pin" style="max-width:550px;">
                    <?php if ( $has_pin ) : ?>
                        <div class="form-group">
                            <label for="pin_current_cred">Current 6-Digit PIN or Account Password <span style="color:red;">*</span></label>
                            <input type="password" id="pin_current_cred" name="current_cred" required placeholder="Enter current PIN or your account password">
                            <small style="color:#64748b; font-size:11.5px;">If you forgot your current PIN, you can enter your account password here to authorize a new PIN.</small>
                        </div>
                    <?php endif; ?>

                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
                        <div class="form-group">
                            <label for="pin_new">New 6-Digit PIN <span style="color:red;">*</span></label>
                            <input type="password" id="pin_new" name="new_pin" required maxlength="6" inputmode="numeric" placeholder="6 numeric digits">
                        </div>
                        <div class="form-group">
                            <label for="pin_confirm">Confirm New PIN <span style="color:red;">*</span></label>
                            <input type="password" id="pin_confirm" name="confirm_pin" required maxlength="6" inputmode="numeric" placeholder="Re-enter 6 digits">
                        </div>
                    </div>

                    <div style="display:flex; align-items:center; gap:12px; margin-top:8px;">
                        <button type="submit" class="btn-primary" id="btn-save-pin">
                            💾 <?php echo $has_pin ? 'Update 6-Digit PIN' : 'Create 6-Digit PIN'; ?>
                        </button>
                    </div>
                </form>
            </div>
        </section>

        <!-- ========================================================= -->
        <!-- TAB 4: CONTACT US TAB                                     -->
        <!-- ========================================================= -->
        <section class="tab-pane" id="pane-contact">
            <div class="pane-header">
                <h2>📞 Contact Us & Support Desk</h2>
                <p>Have questions about your QR subscription or need assistance? Our support team is here to help.</p>
            </div>

            <!-- Support Channels Grid -->
            <div class="support-channels-grid">
                <div class="channel-card">
                    <div class="channel-icon">📞</div>
                    <h4>Customer Helpline</h4>
                    <p>Mon - Sat: 9:00 AM - 6:00 PM IST</p>
                    <a href="tel:+919876543210">+91 98765 43210</a>
                </div>
                <div class="channel-card">
                    <div class="channel-icon">✉️</div>
                    <h4>Email Support</h4>
                    <p>Fast responses within 24 business hours</p>
                    <a href="mailto:support@raftaar.in">support@raftaar.in</a>
                </div>
                <div class="channel-card">
                    <div class="channel-icon">💬</div>
                    <h4>WhatsApp Desk</h4>
                    <p>Instant chat assistance & inquiries</p>
                    <a href="https://wa.me/919876543210" target="_blank">Chat with Support &rarr;</a>
                </div>
                <div class="channel-card">
                    <div class="channel-icon">🏢</div>
                    <h4>Headquarters</h4>
                    <p>India Operations & Tech Support</p>
                    <span style="font-size:13px; font-weight:600; color:#334155;">New Delhi, India</span>
                </div>
            </div>

            <div class="form-grid-2col">
                <!-- Inquiry Submission Form -->
                <div class="portal-card">
                    <h3>✉️ Send Us a Message</h3>
                    <div id="alert-contact-form" class="ajax-alert"></div>
                    <form id="form-contact-query">
                        <div class="form-group">
                            <label for="contact_subject">Subject / Inquiry Type <span style="color:red;">*</span></label>
                            <input type="text" id="contact_subject" name="subject" required placeholder="e.g., Assistance with Bundle Activation / QR Issue">
                        </div>
                        <div class="form-group">
                            <label for="contact_message">Your Message Details <span style="color:red;">*</span></label>
                            <textarea id="contact_message" name="message" rows="5" required placeholder="Describe your question or issue in detail..."></textarea>
                        </div>
                        <button type="submit" class="btn-primary" id="btn-submit-contact">
                            🚀 Send Message to Support
                        </button>
                    </form>
                </div>

                <!-- FAQ Accordion -->
                <div class="portal-card">
                    <h3>❓ Frequently Asked Questions</h3>
                    <div class="faq-accordion">
                        <div class="faq-item open">
                            <div class="faq-question" onclick="toggleFaq(this)">
                                <span>How does a Master Bundle work?</span>
                                <span class="faq-icon">▼</span>
                            </div>
                            <div class="faq-answer">
                                A Master Bundle links multiple child QR codes into one unified subscription pack. Once activated via your primary phone OTP, all child QRs become ready to link with your physical items.
                            </div>
                        </div>

                        <div class="faq-item">
                            <div class="faq-question" onclick="toggleFaq(this)">
                                <span>What happens when someone finds and scans my item?</span>
                                <span class="faq-icon">▼</span>
                            </div>
                            <div class="faq-answer">
                                The bystander is routed to your item's private contact page showing photos and asset description. They can tap the call button to connect with your primary or alternate number directly through their phone dialer. Your name and phone number are never exposed as plain text.
                            </div>
                        </div>

                        <div class="faq-item">
                            <div class="faq-question" onclick="toggleFaq(this)">
                                <span>Why does suspending my Master Bundle suspend all my items?</span>
                                <span class="faq-icon">▼</span>
                            </div>
                            <div class="faq-answer">
                                To protect your subscription security, Master Bundle suspension cascades to all associated child QR codes in that pack. Reactivating the Master Bundle will immediately restore all item QR codes to active state.
                            </div>
                        </div>

                        <div class="faq-item">
                            <div class="faq-question" onclick="toggleFaq(this)">
                                <span>Can I update photographs after mapping an item?</span>
                                <span class="faq-icon">▼</span>
                            </div>
                            <div class="faq-answer">
                                Yes, you can update your item details and photographs anytime by opening the mapping page or contacting our support team.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

    </main>
</div>

<!-- Lightbox Modal for Photo Gallery -->
<div class="lightbox-modal" id="lightbox-modal" onclick="closeLightbox(event)">
    <div class="lightbox-content">
        <button class="lightbox-close" onclick="closeLightbox(event)">&times;</button>
        <img id="lightbox-img" src="" alt="Enlarged Asset View">
    </div>
</div>

<script>
var qrCustomerConfig = {
    ajaxurl: "<?php echo admin_url('admin-ajax.php'); ?>",
    nonce: "<?php echo wp_create_nonce('qr_customer_nonce'); ?>"
};

// Tab Switching Engine (Globally Available)
window.switchTab = function(tabId) {
    if (!tabId) return;

    // Update sidebar navigation
    document.querySelectorAll('.nav-tab-btn').forEach(function(btn) {
        if (btn.getAttribute('data-tab') === tabId) {
            btn.classList.add('active');
        } else {
            btn.classList.remove('active');
        }
    });

    // Update mobile horizontal pill navigation
    document.querySelectorAll('.m-nav-pill').forEach(function(pill) {
        if (pill.getAttribute('data-tab') === tabId) {
            pill.classList.add('active');
        } else {
            pill.classList.remove('active');
        }
    });

    // Show selected pane
    document.querySelectorAll('.tab-pane').forEach(function(pane) {
        pane.classList.remove('active');
    });

    var targetPane = document.getElementById('pane-' + tabId);
    if (targetPane) {
        targetPane.classList.add('active');
    }

    // Close mobile sidebar if open
    var sidebar = document.getElementById('portal-sidebar');
    if (sidebar) {
        sidebar.classList.remove('open');
    }

    // Update URL hash without jumping
    try {
        if (window.history && window.history.pushState) {
            window.history.pushState(null, null, '#' + tabId);
        } else {
            window.location.hash = '#' + tabId;
        }
    } catch(e) {}
};

// Global Event Delegation for Tab Switching (catches clicks on button, icon, text or badge)
document.addEventListener('click', function(e) {
    var tabBtn = e.target.closest('[data-tab]');
    if (tabBtn) {
        var tabId = tabBtn.getAttribute('data-tab');
        if (tabId) {
            e.preventDefault();
            window.switchTab(tabId);
        }
    }
});

// Mobile Hamburger Toggle
var toggleSidebarBtn = document.getElementById('btn-toggle-sidebar');
if (toggleSidebarBtn) {
    toggleSidebarBtn.addEventListener('click', function() {
        var sidebar = document.getElementById('portal-sidebar');
        if (sidebar) {
            sidebar.classList.toggle('open');
        }
    });
}

// Toggle Master Bundle Card Accordion Drawer
function toggleBundleCard(bundleCode) {
    var wrapper = document.getElementById('bundle-pack-' + bundleCode);
    if (wrapper) {
        wrapper.classList.toggle('open');
    }
}

// Jump from Item QR to its Master Bundle in the Bundles tab
function jumpToBundle(bundleCode) {
    window.switchTab('bundles');
    var wrapper = document.getElementById('bundle-pack-' + bundleCode);
    if (wrapper) {
        wrapper.classList.add('open');
        wrapper.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
}

// Auto-activate tab from URL hash on page load
function initActiveCustomerTab() {
    var hash = window.location.hash.replace('#', '');
    if (hash && (hash === 'bundles' || hash === 'qrcodes' || hash === 'account' || hash === 'contact')) {
        window.switchTab(hash);
    } else {
        var defaultTab = <?php echo ( ! empty( $total_sets ) && $total_sets > 0 ) ? "'bundles'" : "'qrcodes'"; ?>;
        window.switchTab(defaultTab);
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initActiveCustomerTab);
} else {
    initActiveCustomerTab();
}

// QR Live Search and Filter (QR Details Tab)
var searchInput = document.getElementById('qr-live-search');
var filterSelect = document.getElementById('qr-status-filter');

function applyQRFilters() {
    var query = (searchInput.value || '').toLowerCase().trim();
    var filter = filterSelect.value;
    var items = document.querySelectorAll('#pane-qrcodes .qr-card-item');

    items.forEach(function(card) {
        var code     = card.getAttribute('data-code') || '';
        var bundle   = card.getAttribute('data-bundle') || '';
        var status   = card.getAttribute('data-status') || '';
        var pending  = card.getAttribute('data-pending') || '';
        var cat      = card.getAttribute('data-category') || '';

        var matchesSearch = (!query) || (code.indexOf(query) !== -1) || (bundle.indexOf(query) !== -1) || (cat.indexOf(query) !== -1);
        var matchesFilter = true;

        if (filter === 'active') {
            matchesFilter = (status === 'activated');
        } else if (filter === 'suspended') {
            matchesFilter = (status === 'suspended');
        } else if (filter === 'pending') {
            matchesFilter = (pending === '1');
        }

        if (matchesSearch && matchesFilter) {
            card.style.display = 'block';
        } else {
            card.style.display = 'none';
        }
    });
}

if (searchInput) searchInput.addEventListener('input', applyQRFilters);
if (filterSelect) filterSelect.addEventListener('change', applyQRFilters);

// QR Status Toggle
function toggleQRStatus(qrId, targetStatus) {
    var actionText = targetStatus === 'suspended' ? 'suspend' : 'reactivate';
    var confirmMsg = "Are you sure you want to " + actionText + " this QR code?";
    if (targetStatus === 'suspended') {
        confirmMsg += "\n\nNote: Public scans for this item will show a suspended notice until reactivated.";
    }

    if (!confirm(confirmMsg)) return;

    jQuery.ajax({
        url: qrCustomerConfig.ajaxurl,
        type: "POST",
        dataType: "json",
        data: {
            action: "qr_customer_toggle_status",
            security: qrCustomerConfig.nonce,
            qr_id: qrId,
            target_status: targetStatus
        },
        success: function(res) {
            if (res.success) {
                alert(res.data.message);
                location.reload();
            } else {
                alert(res.data && res.data.message ? res.data.message : "Failed to update status.");
            }
        },
        error: function(xhr, status, error) {
            alert("Server or network error occurred while toggling QR status.");
        }
    });
}

// QR Set Status Toggle (Cascade to entire set)
function toggleQRSetStatus(setCode, targetStatus) {
    var actionText = targetStatus === 'suspended' ? 'suspend' : 'reactivate';
    var confirmMsg = "Are you sure you want to " + actionText + " QR Set (" + setCode + ")?\n\nAll item QR stickers in this pack will be " + (targetStatus === 'suspended' ? 'suspended' : 'reactivated') + ".";
    if (targetStatus === 'suspended') {
        confirmMsg += "\n\nNote: Public scans for all items in this set will be blocked until reactivated.";
    }

    if (!confirm(confirmMsg)) return;

    jQuery.ajax({
        url: qrCustomerConfig.ajaxurl,
        type: "POST",
        dataType: "json",
        data: {
            action: "qr_customer_toggle_set_status",
            security: qrCustomerConfig.nonce,
            set_code: setCode,
            target_status: targetStatus
        },
        success: function(res) {
            if (res.success) {
                alert(res.data.message);
                location.reload();
            } else {
                alert(res.data && res.data.message ? res.data.message : "Failed to update QR set status.");
            }
        },
        error: function(xhr, status, error) {
            alert("Server or network error occurred while toggling QR set status.");
        }
    });
}

// Lightbox Modal
function openLightbox(url) {
    document.getElementById('lightbox-img').src = url;
    document.getElementById('lightbox-modal').classList.add('show');
}

function closeLightbox(e) {
    if (e.target.id === 'lightbox-modal' || e.target.classList.contains('lightbox-close')) {
        document.getElementById('lightbox-modal').classList.remove('show');
        document.getElementById('lightbox-img').src = '';
    }
}

// FAQ Accordion
function toggleFaq(el) {
    var item = el.parentElement;
    item.classList.toggle('open');
}

// Form 1: Profile Details Update AJAX
jQuery('#form-update-profile').on('submit', function(e) {
    e.preventDefault();
    var $btn = jQuery('#btn-save-profile');
    var $alert = jQuery('#alert-profile-update');

    $btn.prop('disabled', true).text('Saving...');
    $alert.hide().removeClass('success error');

    jQuery.ajax({
        url: qrCustomerConfig.ajaxurl,
        type: 'POST',
        dataType: 'json',
        data: {
            action: 'qr_customer_update_profile',
            security: qrCustomerConfig.nonce,
            display_name: jQuery('#prof_name').val(),
            alternate_mobile: jQuery('#prof_alternate').val()
        },
        success: function(resp) {
            $btn.prop('disabled', false).text('💾 Save Profile Changes');
            if (resp.success) {
                $alert.addClass('success').text(resp.data.message).fadeIn();
                jQuery('#disp-user-name').text(resp.data.display_name);
                jQuery('#disp-alt-mobile').text(resp.data.alternate_mobile || 'Not Set');
            } else {
                $alert.addClass('error').text(resp.data.message || 'Failed to update profile.').fadeIn();
            }
        },
        error: function() {
            $btn.prop('disabled', false).text('💾 Save Profile Changes');
            $alert.addClass('error').text('Network or server error occurred.').fadeIn();
        }
    });
});

// Form 2: Password Change AJAX
jQuery('#form-change-password').on('submit', function(e) {
    e.preventDefault();
    var $btn = jQuery('#btn-save-password');
    var $alert = jQuery('#alert-password-change');

    $btn.prop('disabled', true).text('Updating Password...');
    $alert.hide().removeClass('success error');

    jQuery.ajax({
        url: qrCustomerConfig.ajaxurl,
        type: 'POST',
        dataType: 'json',
        data: {
            action: 'qr_customer_change_password',
            security: qrCustomerConfig.nonce,
            old_password: jQuery('#pass_current').val(),
            new_password: jQuery('#pass_new').val(),
            confirm_password: jQuery('#pass_confirm').val()
        },
        success: function(resp) {
            $btn.prop('disabled', false).text('🔑 Update Password');
            if (resp.success) {
                $alert.addClass('success').text(resp.data.message).fadeIn();
                jQuery('#form-change-password')[0].reset();
            } else {
                $alert.addClass('error').text(resp.data.message || 'Failed to update password.').fadeIn();
            }
        },
        error: function() {
            $btn.prop('disabled', false).text('🔑 Update Password');
            $alert.addClass('error').text('Network or server error occurred.').fadeIn();
        }
    });
});

// Form 2.5: 6-Digit PIN Update AJAX
jQuery('#form-update-pin').on('submit', function(e) {
    e.preventDefault();
    var $btn = jQuery('#btn-save-pin');
    var $alert = jQuery('#alert-pin-update');

    $btn.prop('disabled', true).text('Saving PIN...');
    $alert.hide().removeClass('success error');

    jQuery.ajax({
        url: qrCustomerConfig.ajaxurl,
        type: 'POST',
        dataType: 'json',
        data: {
            action: 'qr_customer_update_pin',
            security: qrCustomerConfig.nonce,
            current_cred: jQuery('#pin_current_cred').val() || '',
            new_pin: jQuery('#pin_new').val(),
            confirm_pin: jQuery('#pin_confirm').val()
        },
        success: function(resp) {
            $btn.prop('disabled', false).text('💾 Save 6-Digit PIN');
            if (resp.success) {
                $alert.addClass('success').text(resp.data.message).fadeIn();
                jQuery('#pin_new').val('');
                jQuery('#pin_confirm').val('');
                jQuery('#pin_current_cred').val('');
                setTimeout(function() {
                    location.reload();
                }, 1200);
            } else {
                $alert.addClass('error').text(resp.data.message || 'Failed to update PIN.').fadeIn();
            }
        },
        error: function() {
            $btn.prop('disabled', false).text('💾 Save 6-Digit PIN');
            $alert.addClass('error').text('Network or server error occurred.').fadeIn();
        }
    });
});

// Form 3: Contact Query AJAX
jQuery('#form-contact-query').on('submit', function(e) {
    e.preventDefault();
    var $btn = jQuery('#btn-submit-contact');
    var $alert = jQuery('#alert-contact-form');

    $btn.prop('disabled', true).text('Sending Message...');
    $alert.hide().removeClass('success error');

    jQuery.ajax({
        url: qrCustomerConfig.ajaxurl,
        type: 'POST',
        dataType: 'json',
        data: {
            action: 'qr_customer_submit_contact_query',
            security: qrCustomerConfig.nonce,
            subject: jQuery('#contact_subject').val(),
            message: jQuery('#contact_message').val()
        },
        success: function(resp) {
            $btn.prop('disabled', false).text('🚀 Send Message to Support');
            if (resp.success) {
                $alert.addClass('success').text(resp.data.message).fadeIn();
                jQuery('#form-contact-query')[0].reset();
            } else {
                $alert.addClass('error').text(resp.data.message || 'Failed to submit message.').fadeIn();
            }
        },
        error: function() {
            $btn.prop('disabled', false).text('🚀 Send Message to Support');
            $alert.addClass('error').text('Network or server error occurred.').fadeIn();
        }
    });
});
</script>

<?php wp_footer(); ?>
</body>
</html>
