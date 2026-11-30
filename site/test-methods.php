<?php
require 'wp-load.php';
require_once 'wp-content/plugins/qrcode-generator-erp/includes/class-qr-crud-fixed.php';

$methods = get_class_methods('QR_CRUD');
echo "Methods in QR_CRUD:\n";
foreach ($methods as $m) echo "- $m\n";
