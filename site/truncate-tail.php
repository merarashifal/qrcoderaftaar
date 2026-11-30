<?php
$file = 'wp-content/plugins/qrcode-generator-erp/includes/class-qr-crud.php';
$content = file_get_contents($file);

// Find the position of the final }
$pos = strrpos($content, '}');
if ($pos !== false) {
    // Truncate everything after the final }
    $content = substr($content, 0, $pos + 1);
}

file_put_contents($file, $content);
echo "Final cleanup done!";
