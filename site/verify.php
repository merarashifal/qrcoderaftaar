<?php
require 'wp-load.php';
global $shortcode_tags;
if(isset($shortcode_tags['qr_client_portal'])) echo "YES\n";
else echo "NO\n";
