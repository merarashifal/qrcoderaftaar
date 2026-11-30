<?php
require_once('wp-load.php');
require_once('wp-content/plugins/qrcode-generator-erp/includes/class-qr-crud.php');

if (class_exists('QR_CRUD')) {
    echo "Class QR_CRUD exists!\n";
} else {
    echo "Class QR_CRUD does NOT exist.\n";
    $classes = get_declared_classes();
    foreach($classes as $c) {
        if (strpos($c, 'QR') !== false) {
            echo "Found: $c\n";
        }
    }
}
