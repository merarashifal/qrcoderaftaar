<?php
if ( ! defined( 'ABSPATH' ) ) exit;

global $wpdb;

// Fetch active clients who have at least one active plan
$clients_query = "
    SELECT DISTINCT c.client_id, c.client_name 
    FROM wp_clients c
    JOIN wp_client_plans cp ON c.client_id = cp.client_id
    JOIN wp_plans p ON cp.plan_id = p.plan_id
    WHERE c.status = 'active' 
      AND cp.status = 'active'
      AND p.is_active = 1
    ORDER BY c.client_name ASC
";
$clients = $wpdb->get_results( $clients_query );

// Fetch all active client plans to build a map for JavaScript
$client_plans_query = "
    SELECT cp.client_id, p.plan_id, p.plan_name 
    FROM wp_client_plans cp
    JOIN wp_plans p ON cp.plan_id = p.plan_id
    WHERE cp.status = 'active' AND p.is_active = 1
";
$client_plans_raw = $wpdb->get_results( $client_plans_query );

$client_plans_map = [];
foreach ( $client_plans_raw as $row ) {
    if ( ! isset( $client_plans_map[ $row->client_id ] ) ) {
        $client_plans_map[ $row->client_id ] = [];
    }
    $client_plans_map[ $row->client_id ][] = [
        'plan_id'   => $row->plan_id,
        'plan_name' => $row->plan_name,
    ];
}
?>
<div class="qr-erp-container">
    <h2>QR Code Generator Dashboard</h2>
    
    <div class="qr-generator-layout">
        <!-- Left Side: Form -->
        <div class="qr-generator-form-card">
            <form id="qr-generate-form">
                <div class="qr-form-group">
                    <label for="qr_client_id">Select Client</label>
                    <select id="qr_client_id" name="client_id" required aria-required="true">
                        <option value="">-- Choose Client --</option>
                        <?php foreach ( $clients as $client ) : ?>
                            <option value="<?php echo esc_attr( $client->client_id ); ?>">
                                <?php echo esc_html( $client->client_name ); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="qr-form-group">
                    <label for="qr_plan_id">Select Plan</label>
                    <select id="qr_plan_id" name="plan_id" required aria-required="true" disabled>
                        <option value="">-- Select a Client First --</option>
                    </select>
                </div>

                <div class="qr-form-group">
                    <label for="qr_quantity">Quantity</label>
                    <input type="number" id="qr_quantity" name="quantity" min="1" max="500" value="1" required aria-required="true">
                    <span class="qr-form-help">Max 500 QR codes per batch.</span>
                </div>

                <div class="qr-form-actions" style="margin-top: 30px;">
                    <button type="submit" id="qr_generate_btn" class="qr-btn-large">Generate QR Codes</button>
                </div>
            </form>
        </div>

        <!-- Right Side: Preview & Results -->
        <div id="qr-results-container" class="qr-preview-card" aria-live="polite">
            
            <!-- Placeholder shown before generation -->
            <div class="qr-preview-placeholder">
                <span class="dashicons dashicons-grid-view" style="font-size: 48px; width: 48px; height: 48px; color: #cbd5e1; margin-bottom: 15px;"></span>
                <h3>Ready to Generate</h3>
                <p style="font-size: 14px; margin-top: 10px;">Select a client and plan on the left, set your quantity, and click generate to create trackable QR codes.</p>
            </div>

            <!-- Output Results (hidden by default) -->
            <div id="qr-results-content" style="display: none; width: 100%; padding: 20px; box-sizing: border-box;">
                <h3 style="margin-top: 0;">Generated QR Codes</h3>
                <table class="qr-erp-table">
                    <thead>
                        <tr>
                            <th>Image</th>
                            <th>Unique ID</th>
                            <th>Mapped URL</th>
                        </tr>
                    </thead>
                    <tbody id="qr-results-body">
                        <!-- Populated by JS -->
                    </tbody>
                </table>
                <div style="margin-top: 20px;">
                    <a href="#" id="qr_download_pdf_btn" class="qr-btn-large" target="_blank">Download PDF</a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    var qrClientPlansMap = <?php echo json_encode( $client_plans_map ); ?>;
</script>
