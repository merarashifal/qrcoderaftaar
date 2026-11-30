<?php
$f = 'wp-content/plugins/qrcode-generator-erp/includes/class-qr-crud-fixed.php';
$c = file_get_contents($f);

// Change 'address' => $address to 'address_line1' => $address
$c = str_replace("'address' => \$address,", "'address_line1' => \$address,", $c);

// And we also need to change the frontend form to read from address_line1 if it does, 
// but wait, the client is retrieved via SELECT * FROM wp_clients, so it has address_line1!

file_put_contents($f, $c);
echo "Fixed address column mapping!\n";
