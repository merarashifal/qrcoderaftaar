<?php
$file = 'c:/xampp/htdocs/QRCode/wp-content/plugins/qrcode-generator-erp/admin/views/clients.php';
$content = file_get_contents($file);

$content = str_replace(
    '}, function(res) {',
    '}).done(function(res) {',
    $content
);
$content = preg_replace(
    '/}\);(\s*\}\);(\s*\}\)\;)?)/',
    '}).fail(function(xhr) { $("#drilldown-modal-content").html("<p style=\'color:red;\'>AJAX Request Failed: " + xhr.status + " " + xhr.statusText + "</p>"); });$1',
    $content
);
file_put_contents($file, $content);
echo "Added fail handlers to JS.\n";
