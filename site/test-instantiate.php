<?php
require_once('wp-load.php');
require_once('wp-content/plugins/qrcode-generator-erp/includes/class-qr-crud.php');

$test = new QR_CRUD();
echo "Success!";
