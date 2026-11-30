<?php
$file = 'c:/xampp/htdocs/QRCode/wp-content/plugins/qrcode-generator-erp/includes/class-qr-crud.php';
$content = file_get_contents($file);
$content = str_replace(
    '<th>Expected Suspension</th>',
    '<th>Expected Suspension</th><th>Days Left</th>',
    $content
);
$content = str_replace(
    '<td><?php echo $expected_date; ?></td>',
    '<td><?php echo $expected_date; ?></td><td><?php
                        if ($expected_date !== \'-\') {
                            $days_left = ceil((strtotime($expected_date) - time()) / 86400);
                            if ($days_left < 0) $days_left = 0;
                            echo "<span style=\'color:" . ($days_left < 7 ? "red" : "green") . "; font-weight:bold;\'>$days_left</span>";
                        } else {
                            echo "-";
                        }
                    ?></td>',
    $content
);
file_put_contents($file, $content);
echo "Days Left added.";
