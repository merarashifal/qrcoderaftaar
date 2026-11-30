<?php
$f = 'wp-content/plugins/qrcode-generator-erp/includes/class-qr-client-portal.php';
$c = file_get_contents($f);
// Oh wait, if Select-String converted everything to MatchInfo, the file is ALREADY DESTROYED!
