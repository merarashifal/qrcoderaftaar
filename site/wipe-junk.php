<?php
$file = 'c:/xampp/htdocs/QRCode/wp-content/plugins/qrcode-generator-erp/includes/class-qr-crud.php';
$content = file_get_contents($file);

// Find the position of the last '}'
$pos = strrpos($content, '}');
if ($pos !== false) {
    $content = substr($content, 0, $pos + 1) . "\n";
    file_put_contents($file, $content);
    echo "Successfully truncated after the last brace!";
} else {
    echo "No brace found?!";
}
