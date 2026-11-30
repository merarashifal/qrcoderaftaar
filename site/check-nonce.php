<?php
require_once('wp-load.php');
wp_set_current_user(1);
echo "Admin Nonce: " . wp_create_nonce('qr_erp_admin_nonce') . "\n";
echo "Frontend Nonce: " . wp_create_nonce('qr_erp_frontend_nonce') . "\n";
