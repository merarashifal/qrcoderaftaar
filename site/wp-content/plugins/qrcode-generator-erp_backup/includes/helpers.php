<?php
if ( ! defined( 'ABSPATH' ) ) exit;

function qr_erp_get_url($page, $args = []) {
    $url = '';
    // Check if we are on the frontend shortcode
    if ( !is_admin() && isset($GLOBALS['qr_erp_frontend_url']) ) {
        $url = $GLOBALS['qr_erp_frontend_url'];
        $args['qr_view'] = $page;
    } else {
        // Backend
        $url = admin_url('admin.php');
        $args['page'] = 'qr-erp-' . $page;
    }
    return add_query_arg($args, $url);
}
