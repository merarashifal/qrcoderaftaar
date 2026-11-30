<?php
if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! is_user_logged_in() || ! current_user_can('manage_options') ) {
    echo '<p style="color:red; font-weight:bold;">Unauthorized Access. You must be an administrator to view this portal.</p>';
    return;
}

wp_enqueue_style( 'qr-erp-style', plugin_dir_url( dirname(__FILE__) ) . 'assets/css/style.css', [], time() );
wp_enqueue_script( 'qr-erp-script', plugin_dir_url( dirname(__FILE__) ) . 'assets/js/script.js', [ 'jquery' ], '2.0', true );
wp_localize_script( 'qr-erp-script', 'qr_ajax_obj', [
    'ajax_url' => admin_url( 'admin-ajax.php' ),
    'nonce'    => wp_create_nonce( 'qr_generate_nonce' )
] );

$GLOBALS['qr_erp_frontend_url'] = get_permalink();
$view = isset($_GET['qr_view']) ? sanitize_text_field($_GET['qr_view']) : 'dashboard';

require_once plugin_dir_path( dirname(__FILE__) ) . 'admin/class-erp-dashboard.php';
$dashboard = new ERP_Dashboard();

$current_user = wp_get_current_user();
$logo_url = plugin_dir_url( dirname(__FILE__) ) . 'assets/images/raftaar-logo.png';
?>
<div class="qr-erp-frontend-wrapper">
    <!-- Top Nav -->
    <div class="qr-top-nav">
        <div class="qr-top-nav-logo">
            <img src="<?php echo esc_url($logo_url); ?>" alt="Raftaar Logo">
            <span>ERP System</span>
        </div>
        <div class="qr-top-nav-search">
            <input type="text" placeholder="Search anything here...">
        </div>
        <div class="qr-top-nav-user">
            <span><?php echo esc_html($current_user->display_name); ?></span>
            <?php echo get_avatar($current_user->ID, 32); ?>
        </div>
    </div>

    <!-- Secondary Nav -->
    <div class="qr-secondary-nav">
        <a href="<?php echo esc_url(qr_erp_get_url('dashboard')); ?>" class="<?php echo $view == 'dashboard' ? 'active' : ''; ?>">Dashboard</a>
        <a href="<?php echo esc_url(qr_erp_get_url('clients')); ?>" class="<?php echo $view == 'clients' ? 'active' : ''; ?>">Clients</a>
        <a href="<?php echo esc_url(qr_erp_get_url('plans')); ?>" class="<?php echo $view == 'plans' ? 'active' : ''; ?>">Plans</a>
        <a href="<?php echo esc_url(qr_erp_get_url('customers')); ?>" class="<?php echo $view == 'customers' ? 'active' : ''; ?>">Customers</a>
        <a href="<?php echo esc_url(qr_erp_get_url('generate')); ?>" class="<?php echo $view == 'generate' ? 'active' : ''; ?>">Generate QRs</a>
    </div>

    <!-- Main Content -->
    <div class="qr-erp-main-content">
        <?php
        switch ($view) {
            case 'clients':
                $dashboard->view_clients();
                break;
            case 'plans':
                $dashboard->view_plans();
                break;
            case 'customers':
                $dashboard->view_customers();
                break;
            case 'generate':
                $dashboard->view_generate_qrs();
                break;
            default:
                $dashboard->view_dashboard();
                break;
        }
        ?>
    </div>
</div>
