<?php
if ( ! defined( 'ABSPATH' ) ) exit;

$active_clients = QR_Project_Generator::get_active_clients_with_plans();
$pre_client     = isset( $_GET['pre_client'] ) ? intval( $_GET['pre_client'] ) : 0;
$pre_plan       = isset( $_GET['pre_plan'] ) ? intval( $_GET['pre_plan'] ) : 0;
$pre_qty        = isset( $_GET['pre_qty'] ) ? intval( $_GET['pre_qty'] ) : 1;
?>
<div class="wrap qr-wrap">
    <div class="qr-header">
        <h1 class="wp-heading-inline">Generate QR Codes</h1>
    </div>

    <hr class="wp-header-end">

    <!-- Step 1: Generator Form Card -->
    <div class="qr-card" style="max-width: 850px; margin-top: 20px;">
        <h3 style="margin-top:0; border-bottom:1px solid #ccc; padding-bottom:10px;">1. Batch QR Code Generator</h3>

        <form id="qr-generator-form">
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><label for="qr_client_id">Select Client <span class="required">*</span></label></th>
                    <td>
                        <select name="client_id" id="qr_client_id" class="regular-text" required>
                            <option value="">-- Select Active Client --</option>
                            <?php if ( empty( $active_clients ) ) : ?>
                                <option value="" disabled>No active clients with active plans found</option>
                            <?php else : ?>
                                <?php foreach ( $active_clients as $ac ) : ?>
                                    <option value="<?php echo $ac['id']; ?>" <?php selected( $pre_client, $ac['id'] ); ?>>
                                        <?php echo esc_html( $ac['name'] ); ?> (<?php echo esc_html( $ac['email'] ); ?>) — [<?php echo $ac['active_plans_count']; ?> Active Plan(s)]
                                    </option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                        <p class="description">Only active clients with active subscription plans are listed.</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="qr_plan_id">Select Mapped Plan <span class="required">*</span></label></th>
                    <td>
                        <select name="plan_id" id="qr_plan_id" class="regular-text" required disabled data-preselect="<?php echo $pre_plan; ?>">
                            <option value="">-- Select Client First --</option>
                        </select>
                        <p class="description">Select from active subscription plans assigned to the selected client.</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="qr_quantity">Quantity <span class="required">*</span></label></th>
                    <td>
                        <input type="number" min="1" max="500" name="quantity" id="qr_quantity" class="regular-text" value="<?php echo max( 1, $pre_qty ); ?>" required placeholder="e.g. 10">
                        <p class="description">Number of unique QR codes to generate (Max 500 per batch).</p>
                    </td>
                </tr>
            </table>

            <p class="submit">
                <button type="submit" class="button button-primary" id="btn-generate-qrcodes">⚡ Generate QR Codes</button>
            </p>
        </form>
    </div>

    <!-- Step 2: Newly Generated QR Codes Section (Session Only) -->
    <div class="qr-card" id="qr-generated-results-card" style="margin-top: 30px; display: none;">
        <div id="batch-success-notice" style="display:none; margin-bottom:15px; padding:12px 15px; background:#e6f4ea; border-left:4px solid #137333; color:#137333; border-radius:3px;">
            <!-- Rendered dynamically via JS -->
        </div>

        <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #ccc; padding-bottom: 10px; margin-bottom: 15px;">
            <h3 style="margin: 0; color: #007cba;">2. Newly Generated QR Codes (<span id="batch-count-display">0</span>)</h3>
            <div id="batch-export-actions" style="display: flex; gap: 10px;">
                <a href="#" id="btn-export-pdf" class="button button-secondary" target="_blank">📄 Export to PDF</a>
                <a href="#" id="btn-export-excel" class="button button-secondary" target="_blank">📊 Export to Excel</a>
            </div>
        </div>

        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th style="width: 80px; text-align: center;">QR Image</th>
                    <th>Unique QR Code ID</th>
                    <th>Client Name & Email</th>
                    <th>Mapped Plan</th>
                    <th>Scan Target Link</th>
                    <th>Created At</th>
                    <th style="width: 130px;">Actions</th>
                </tr>
            </thead>
            <tbody id="batch-results-tbody">
                <!-- Appended dynamically via JS after generation -->
            </tbody>
        </table>
    </div>
</div>
