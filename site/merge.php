<?php
$crud = file_get_contents('wp-content/plugins/qrcode-generator-erp/includes/class-qr-crud-fixed.php');
$crud_lines = explode("\n", $crud);

// Truncate at line 608 (index 607)
$crud_lines = array_slice($crud_lines, 0, 608);
$crud_lines[] = "    }"; // handle_get_client_qr_details end
$crud_lines[] = "}"; // class end

$extra = file_get_contents('append-missing-methods.php');
$extra_lines = explode("\n", $extra);
array_shift($extra_lines); // <?php
array_shift($extra_lines); // blank
array_shift($extra_lines); // class QR_CRUD_Extra {
array_pop($extra_lines); // }
array_pop($extra_lines); // }

// Remove the last } from $crud_lines to inject
array_pop($crud_lines);

$stats = file_get_contents('append-dashboard-stats.php');
$stats_lines = explode("\n", $stats);
array_shift($stats_lines); // <?php

$new_content = implode("\n", $crud_lines) . "\n" . implode("\n", $extra_lines) . "\n}\n" . implode("\n", $stats_lines);
file_put_contents('wp-content/plugins/qrcode-generator-erp/includes/class-qr-crud-fixed.php', $new_content);
echo "Cleaned up and merged successfully.\n";
