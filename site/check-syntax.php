<?php
$output = shell_exec('php -l c:/xampp/htdocs/QRCode/wp-content/plugins/qrcode-generator-erp/includes/class-qr-crud.php 2>&1');
echo $output;
