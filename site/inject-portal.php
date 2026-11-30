<?php
$file = 'wp-content/plugins/qrcode-generator-erp/qrcode-generator-erp.php';
$c = file_get_contents($file);

$search = <<<'EOD'
    public function __construct() {
        require_once plugin_dir_path( __FILE__ ) . 'includes/helpers.php';
        
        add_shortcode( 'client_qr_generator', [ $this, 'render_shortcode' ] );
EOD;

$replace = <<<'EOD'
    public function __construct() {
        require_once plugin_dir_path( __FILE__ ) . 'includes/helpers.php';
        require_once plugin_dir_path( __FILE__ ) . 'includes/class-qr-client-portal.php';
        $client_portal = new QR_Client_Portal();
        
        add_shortcode( 'client_qr_generator', [ $this, 'render_shortcode' ] );
EOD;

$c = str_replace(str_replace("\r\n", "\n", $search), $replace, $c);
file_put_contents($file, $c);
echo "Injected QR_Client_Portal\n";
