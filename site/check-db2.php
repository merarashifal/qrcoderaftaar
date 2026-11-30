<?php
require_once('wp-load.php');
global $wpdb;
$cols = $wpdb->get_results('DESCRIBE wp_client_plans');
foreach($cols as $c) {
    echo $c->Field . "\n";
}
