<?php
$crud = file_get_contents('wp-content/plugins/qrcode-generator-erp/includes/class-qr-crud-fixed.php');
// Remove everything after handle_get_client_qr_details
$pos = strpos($crud, 'public function handle_get_client_qr_details');
if ($pos !== false) {
    $crud = substr($crud, 0, $pos);
}

$rest = file_get_contents('append-rest.php');
$rest_lines = explode("\n", $rest);
array_shift($rest_lines); // <?php
array_shift($rest_lines); // class Dummy {
array_pop($rest_lines); // }
$rest = implode("\n", $rest_lines);

$extra = file_get_contents('append-missing-methods.php');
$extra_lines = explode("\n", $extra);
array_shift($extra_lines); // <?php
array_shift($extra_lines); // blank
array_shift($extra_lines); // class QR_CRUD_Extra {
array_pop($extra_lines); // }
array_pop($extra_lines); // }
$extra = implode("\n", $extra_lines);

$stats = file_get_contents('append-dashboard-stats.php');
$stats_lines = explode("\n", $stats);
array_shift($stats_lines); // <?php
$stats = implode("\n", $stats_lines);

$final = $crud . "\n" . $rest . "\n" . $extra . "\n}\n" . $stats;
file_put_contents('wp-content/plugins/qrcode-generator-erp/includes/class-qr-crud-fixed.php', $final);
echo "Done.\n";
