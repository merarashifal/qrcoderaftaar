<?php
if ( ! defined( 'ABSPATH' ) ) exit;
global $wpdb;

$total_clients   = $wpdb->get_var( "SELECT COUNT(client_id) FROM wp_clients WHERE status='active'" );
$total_customers = $wpdb->get_var( "SELECT COUNT(user_id) FROM {$wpdb->usermeta} WHERE meta_key = 'qr_customer_status' AND meta_value='active'" );
$qr_generated    = $wpdb->get_var( "SELECT COUNT(qr_id) FROM wp_qr_codes WHERE status='generated'" );
$qr_activated    = $wpdb->get_var( "SELECT COUNT(qr_id) FROM wp_qr_codes WHERE status='activated'" );
?>
<div class="wrap qr-erp-wrap">
    <h1>QR ERP System Overview</h1>
    
    <div class="qr-erp-stat-grid">
        <div class="qr-erp-stat-box">
            <h3>Active Clients</h3>
            <p><?php echo number_format_i18n( $total_clients ); ?></p>
        </div>
        <div class="qr-erp-stat-box">
            <h3>Registered Customers</h3>
            <p><?php echo number_format_i18n( $total_customers ); ?></p>
        </div>
        <div class="qr-erp-stat-box">
            <h3>QRs Pending Activation</h3>
            <p><?php echo number_format_i18n( $qr_generated ); ?></p>
        </div>
        <div class="qr-erp-stat-box">
            <h3>Active QR Codes</h3>
            <p><?php echo number_format_i18n( $qr_activated ); ?></p>
        </div>
    </div>

    <div class="qr-erp-card">
        <h2>Quick Actions</h2>
        <p>Use the sidebar navigation to view detailed reports on QR Codes, Customers, and Clients.</p>
        <p><a href="<?php echo admin_url('admin.php?page=qr-erp-codes'); ?>" class="button button-primary">View All QR Codes</a></p>
    </div>
</div>
