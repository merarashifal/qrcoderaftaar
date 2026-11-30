<?php
show_admin_bar( false );
if ( ! is_user_logged_in() ) {
    $qr_code = isset( $_GET['qr_id'] ) ? sanitize_text_field( $_GET['qr_id'] ) : '';
    wp_redirect( home_url( '/customer-login/?qr_id=' . $qr_code ) );
    exit;
}

$user = wp_get_current_user();
$qr_code = isset( $_GET['qr_id'] ) ? sanitize_text_field( $_GET['qr_id'] ) : '';

if ( empty( $qr_code ) && isset( $_COOKIE['scanned_qr'] ) ) {
    $qr_code = sanitize_text_field( $_COOKIE['scanned_qr'] );
}

global $wpdb;
$table_qrcodes   = $wpdb->prefix . 'qrcodes';
$table_plans     = $wpdb->prefix . 'plans';
$table_inventory = $wpdb->prefix . 'inventory';

$qr = null;
if ( ! empty( $qr_code ) ) {
    $sql = $wpdb->prepare(
        "SELECT q.*, p.plan_name, p.duration_days 
         FROM {$table_qrcodes} q 
         LEFT JOIN {$table_plans} p ON q.plan_id = p.plan_id 
         WHERE q.unique_code = %s",
        $qr_code
    );
    $qr = $wpdb->get_row( $sql );
}

if ( $qr && $qr->status === 'activated' && ! empty( $qr->customer_id ) && intval( $qr->customer_id ) !== intval( $user->ID ) ) {
    wp_redirect( home_url( '/contact-qr/?qr_id=' . $qr->unique_code ) );
    exit;
}

$bundle_locked = false;

$inventory_items = $wpdb->get_results( "SELECT * FROM {$table_inventory} WHERE is_active = 1 ORDER BY category ASC, item_name ASC" );
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activate QR Code — QR Project</title>
    <?php wp_head(); ?>
    <link rel="stylesheet" href="<?php echo esc_url( QR_PROJECT_URL . 'assets/css/cropper.min.css' ); ?>">
    <style>
        #wpadminbar {
            display: none !important;
        }
        html {
            margin-top: 0 !important;
        }
        * html body {
            margin-top: 0 !important;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: #f4f6f9;
            margin: 0;
            padding: 30px 15px;
            color: #212529;
        }
        .qr-card {
            max-width: 680px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            padding: 30px 25px;
        }
        .qr-header {
            text-align: center;
            margin-bottom: 25px;
        }
        .qr-header h2 {
            margin: 0 0 8px 0;
            color: #007cba;
            font-size: 24px;
        }
        .qr-header p {
            margin: 0;
            color: #555555;
            font-size: 14px;
        }
        .qr-details-box {
            background: #e7f3fe;
            border: 1px solid #b6d4fe;
            border-radius: 6px;
            padding: 15px 20px;
            margin-bottom: 25px;
            color: #111111;
        }
        .qr-details-box div {
            margin-bottom: 8px;
            font-size: 14px;
        }
        .qr-details-box div:last-child {
            margin-bottom: 0;
        }
        .qr-code-tag {
            font-family: monospace;
            font-size: 18px;
            font-weight: bold;
            color: #0d6efd;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
            font-size: 14px;
            color: #212529;
        }
        .form-group input[type="text"], 
        .form-group textarea, 
        .form-group select {
            width: 100%;
            padding: 11px 12px;
            border: 1px solid #ccc;
            border-radius: 5px;
            font-size: 14px;
            box-sizing: border-box;
            background: #ffffff !important;
            color: #212529 !important;
        }
        .form-group select option {
            background-color: #ffffff !important;
            color: #212529 !important;
        }
        
        /* Photo Grid & Card Styling */
        .photo-upload-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-top: 10px;
        }
        @media (max-width: 540px) {
            .photo-upload-grid {
                grid-template-columns: 1fr;
            }
        }
        .photo-card {
            background: #fdfdfd;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            padding: 12px;
            display: flex;
            flex-direction: column;
            gap: 8px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.04);
        }
        .photo-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 13px;
            font-weight: 600;
            color: #212529;
        }
        .photo-status-badge {
            font-size: 11px;
            padding: 2px 7px;
            border-radius: 12px;
            background: #e9ecef;
            color: #495057;
            font-weight: bold;
        }
        .photo-status-badge.badge-ready {
            background: #d1e7dd;
            color: #0f5132;
        }
        .photo-preview-container {
            width: 100%;
            height: 140px;
            background: #f4f6f9;
            border: 1px dashed #cccccc;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            position: relative;
        }
        .photo-placeholder {
            text-align: center;
            color: #666666;
        }
        .photo-placeholder .placeholder-icon {
            font-size: 28px;
            margin-bottom: 4px;
        }
        .photo-placeholder .placeholder-text {
            font-size: 11px;
            font-weight: 500;
        }
        .photo-preview-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 5px;
        }
        .photo-source-buttons {
            display: flex;
            gap: 6px;
        }
        .btn-source {
            flex: 1;
            padding: 8px 6px;
            font-size: 12px;
            font-weight: 600;
            border: 1px solid #ccc;
            border-radius: 5px;
            background: #ffffff;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 4px;
            transition: background 0.15s, border-color 0.15s;
        }
        .btn-source.btn-gallery {
            color: #0d6efd !important;
            border-color: #0d6efd;
            background: #f0f7ff !important;
        }
        .btn-source.btn-gallery:hover {
            background: #0d6efd !important;
            color: #ffffff !important;
        }
        .btn-source.btn-camera {
            color: #198754 !important;
            border-color: #198754;
            background: #f0fff4 !important;
        }
        .btn-source.btn-camera:hover {
            background: #198754 !important;
            color: #ffffff !important;
        }
        .photo-actions {
            display: flex;
            gap: 6px;
        }
        .btn-photo-action {
            flex: 1;
            padding: 6px;
            font-size: 11px;
            font-weight: 600;
            border-radius: 4px;
            border: none;
            cursor: pointer;
        }
        .btn-recrop {
            background: #ffc107 !important;
            color: #000000 !important;
        }
        .btn-remove {
            background: #dc3545 !important;
            color: #ffffff !important;
        }

        /* Modal Overlay Styling */
        .custom-modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            background: rgba(0,0,0,0.8);
            z-index: 999999;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 15px;
            box-sizing: border-box;
        }
        .modal-content {
            background: #ffffff !important;
            border-radius: 10px;
            width: 100%;
            max-width: 620px;
            max-height: 90vh;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
        }
        .modal-header {
            padding: 15px 20px;
            border-bottom: 1px solid #e5e5e5;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #ffffff;
        }
        .modal-header h3 {
            margin: 0;
            font-size: 18px;
            color: #212529 !important;
            font-weight: 700;
        }
        .modal-close-btn {
            background: none;
            border: none;
            font-size: 26px;
            cursor: pointer;
            color: #555555 !important;
            line-height: 1;
        }
        .modal-body {
            padding: 15px;
            overflow-y: auto;
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            background: #ffffff;
        }
        .cropper-img-container {
            width: 100%;
            max-height: 380px;
            background: #111;
            border-radius: 6px;
            overflow: hidden;
        }
        .cropper-img-container img {
            max-width: 100%;
            display: block;
        }
        .cropper-toolbar {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            justify-content: center;
            margin-top: 15px;
            width: 100%;
        }
        .btn-crop-tool {
            padding: 7px 12px;
            font-size: 12px;
            border: 1px solid #007cba !important;
            background: #f0f7ff !important;
            color: #007cba !important;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            transition: all 0.15s ease-in-out;
        }
        .btn-crop-tool:hover {
            background: #007cba !important;
            color: #ffffff !important;
        }
        .modal-footer {
            padding: 15px 20px;
            border-top: 1px solid #e5e5e5;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            background: #f8f9fa;
        }
        .btn-modal-cancel {
            padding: 10px 18px;
            background: #6c757d !important;
            color: #ffffff !important;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
            font-size: 14px;
        }
        .btn-modal-save {
            padding: 10px 20px;
            background: #0d6efd !important;
            color: #ffffff !important;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 700;
            font-size: 14px;
        }
        .btn-modal-save:hover {
            background: #0b5ed7 !important;
        }

        .btn-submit {
            width: 100%;
            background: #198754 !important;
            color: #ffffff !important;
            border: none;
            padding: 14px;
            font-size: 16px;
            font-weight: 700;
            border-radius: 5px;
            cursor: pointer;
            transition: background 0.2s;
            margin-top: 15px;
        }
        .btn-submit:hover {
            background: #157347 !important;
        }
        .alert-error {
            background: #f8d7da;
            color: #842029;
            border: 1px solid #f5c2c7;
            padding: 15px;
            border-radius: 6px;
            text-align: center;
        }
        .category-fields-container {
            background: #fdfdfe;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 18px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>

<div class="qr-card">
    <div class="qr-header">
        <h2>⚡ Activate QR Code</h2>
        <p>Map your scanned QR code to an item in your inventory</p>
    </div>

    <?php if ( ! $qr ) : ?>
        <div class="alert-error">
            <strong>Invalid or Missing QR Code!</strong><br>
            Please scan a valid QR code to proceed.
            <div style="margin-top:15px;">
                <a href="<?php echo esc_url( home_url( '/customer-portal/' ) ); ?>" style="color:#842029; font-weight:bold;">Go to Portal Dashboard</a>
            </div>
        </div>
    <?php elseif ( $qr->status === 'activated' && ! empty( $qr->inventory_name ) ) : ?>
        <div class="alert-error" style="background:#d1e7dd; color:#0f5132; border-color:#badbcc;">
            <h3>✓ QR Code Already Activated & Linked</h3>
            <p>This QR code (<strong><?php echo esc_html( $qr->unique_code ); ?></strong>) is active and linked to item: <strong><?php echo esc_html( $qr->inventory_name ); ?></strong>.</p>
            <div style="margin-top:15px;">
                <a href="<?php echo esc_url( home_url( '/customer-portal/' ) ); ?>" class="btn-submit" style="display:inline-block; width:auto; text-decoration:none; padding:10px 20px;">View My Portal</a>
            </div>
        </div>
    <?php elseif ( ! empty( $qr->client_id ) && get_user_meta( $user->ID, 'qr_client_suspended_' . $qr->client_id, true ) ) : 
        $client_user = get_userdata( $qr->client_id );
        $client_name = $client_user ? $client_user->display_name : 'the issuing business';
    ?>
        <div class="alert-error" style="background:#fee2e2; color:#991b1b; border-color:#fecaca; padding:25px 20px;">
            <h3 style="margin-top:0; color:#dc2626;">🚫 Account Suspended by <?php echo esc_html( $client_name ); ?></h3>
            <p style="font-size:14px; line-height:1.6; margin:10px 0;">
                Your customer account has been suspended by <strong><?php echo esc_html( $client_name ); ?></strong>. You do not have permissions to register or activate new QR codes issued by this business.
            </p>
            <p style="font-size:13px; color:#7f1d1d; margin:10px 0;">
                Please contact <?php echo esc_html( $client_name ); ?> directly for support or resolution.
            </p>
            <div style="margin-top:18px;">
                <a href="<?php echo esc_url( home_url( '/customer-portal/' ) ); ?>" class="btn-submit" style="display:inline-block; width:auto; text-decoration:none; padding:10px 20px; background:#dc2626 !important;">Back to Customer Portal</a>
            </div>
        </div>
    <?php elseif ( $qr->status === 'suspended' ) : ?>
        <div class="alert-error">
            <strong>QR Code Suspended!</strong><br>
            This QR code (<?php echo esc_html( $qr->unique_code ); ?>) has been suspended. Please contact support.
        </div>
    <?php elseif ( $bundle_locked ) : ?>
        <div class="alert-error" style="background:#fff3cd; color:#664d03; border-color:#ffecb5; padding:25px 20px;">
            <h3 style="margin-top:0; color:#664d03;">🔒 Master Bundle Activation Required</h3>
            <p style="font-size:14px; line-height:1.6; margin:10px 0;">
                This QR code (<strong><code><?php echo esc_html( $qr->unique_code ); ?></code></strong>) is part of a subscription bundle pack (<strong><code><?php echo esc_html( $qr->bundle_code ); ?></code></strong>).
            </p>
            <p style="font-size:14px; line-height:1.6; margin:10px 0;">
                Individual QR codes in this pack cannot be activated or mapped until the entire bundle is activated on your customer account via mobile OTP verification.
            </p>
            <div style="margin-top:22px;">
                <a href="<?php echo esc_url( home_url( '/bundle-activate/?bundle_id=' . $qr->bundle_code ) ); ?>" class="btn-submit" style="display:inline-block; width:auto; text-decoration:none; padding:12px 25px; font-weight:700;">
                    📦 Activate Master Bundle Pack (<?php echo esc_html( $qr->bundle_code ); ?>) &rarr;
                </a>
            </div>
        </div>
    <?php else : 
        $act_date  = ! empty( $qr->activation_date ) ? date( 'Y-m-d H:i', strtotime( $qr->activation_date ) ) : date( 'Y-m-d H:i' );
        $susp_date = ! empty( $qr->suspension_date ) ? date( 'Y-m-d H:i', strtotime( $qr->suspension_date ) ) : date( 'Y-m-d H:i', strtotime( "+{$qr->duration_days} days" ) );
    ?>
        <?php if ( $qr->status === 'activated' && empty( $qr->inventory_name ) ) : 
            $set_display = ! empty( $qr->set_code ) ? $qr->set_code : $qr->bundle_code;
        ?>
            <div style="background:#e7f3fe; border:1px solid #b6d4fe; border-radius:6px; padding:14px 18px; margin-bottom:20px; color:#084298; font-size:14px;">
                <strong>📦 Active Set Item (Set: <code><?php echo esc_html( $set_display ); ?></code>)</strong><br>
                This QR code (<code><?php echo esc_html( $qr->unique_code ); ?></code>) was auto-claimed to your account when your pack was activated. Please select an inventory category, fill in the details, and upload item photographs below to complete mapping!
            </div>
        <?php endif; ?>

        <div class="qr-details-box">
            <div><strong>Scanned QR ID:</strong> <span class="qr-code-tag"><?php echo esc_html( $qr->unique_code ); ?></span></div>
            <?php 
            $active_set = ! empty( $qr->set_code ) ? $qr->set_code : $qr->bundle_code;
            if ( ! empty( $active_set ) ) : ?>
                <div><strong>QR Set Code:</strong> <code><?php echo esc_html( $active_set ); ?></code></div>
            <?php endif; ?>
            <div><strong>Subscription Plan:</strong> <?php echo esc_html( $qr->plan_name ); ?></div>
            <div><strong>Plan Validity Duration:</strong> <?php echo esc_html( $qr->duration_days ); ?> Days</div>
            <div><strong>Activation Date:</strong> <?php echo esc_html( $act_date ); ?></div>
            <div><strong>Suspension Date:</strong> <?php echo esc_html( $susp_date ); ?></div>
        </div>

        <form id="qr-activation-form" enctype="multipart/form-data">
            <input type="hidden" name="unique_code" value="<?php echo esc_attr( $qr->unique_code ); ?>">

            <!-- 1. Inventory Item Selection -->
            <div class="form-group">
                <label for="inventory_id">Select Inventory Item to Link <span style="color:red;">*</span></label>
                <select name="inventory_id" id="inventory_id" required>
                    <option value="" data-category="">-- Choose Inventory Item --</option>
                    <?php foreach ( $inventory_items as $inv ) : ?>
                        <option value="<?php echo $inv->inventory_id; ?>" data-category="<?php echo esc_attr( $inv->category ); ?>">
                            <?php echo esc_html( $inv->category ); ?> — <?php echo esc_html( $inv->item_name ); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- 2. Dynamic Category Specific Fields -->
            <div class="category-fields-container" id="category-fields-container" style="display:none;">
                <h4 style="margin-top:0; color:#007cba; border-bottom:1px solid #ddd; padding-bottom:8px;" id="cat-title">Item Specific Details</h4>

                <!-- Vehicles Field -->
                <div class="form-group cat-field" id="cat-field-vehicles" style="display:none;">
                    <label for="vehicle_number">Vehicle Registration Number <span style="color:red;">*</span></label>
                    <input type="text" name="vehicle_number" id="vehicle_number" placeholder="e.g. DL-01-AB-1234 or 22 BH 1234 A">
                    <small style="color:#666; font-size:11px;">Supports Indian State series (DL 01 AB 1234) & Bharat series (22 BH 1234 A)</small>
                </div>

                <!-- Electronics Field -->
                <div class="form-group cat-field" id="cat-field-electronics" style="display:none;">
                    <label for="model_number">Electronics Model Number / Serial Number <span style="color:red;">*</span></label>
                    <input type="text" name="model_number" id="model_number" placeholder="e.g. MacBook Pro M2 / iPhone 15 Pro">
                </div>

                <!-- Pets Field -->
                <div class="form-group cat-field" id="cat-field-pets" style="display:none;">
                    <label for="breed">Pet Breed / Name <span style="color:red;">*</span></label>
                    <input type="text" name="breed" id="breed" placeholder="e.g. Golden Retriever / German Shepherd">
                </div>

                <!-- Locations Field -->
                <div class="form-group cat-field" id="cat-field-locations" style="display:none;">
                    <label for="location_address">Location Address <span style="color:red;">*</span></label>
                    <textarea name="location_address" id="location_address" rows="3" placeholder="Full address of the location"></textarea>
                </div>

                <!-- Artifacts / General Description Field -->
                <div class="form-group cat-field" id="cat-field-artifacts" style="display:none;">
                    <label for="item_description">Item Description / Identifiers <span style="color:red;">*</span></label>
                    <textarea name="item_description" id="item_description" rows="3" placeholder="Detailed description of the item"></textarea>
                </div>
            </div>

            <!-- 3. Interactive Photo Upload & Crop Grid (Up to 4 photos, 1 mandatory) -->
            <div class="form-group">
                <label>Item Photographs (Upload up to 4 Photos) <span style="color:red;">* Photo 1 Mandatory</span></label>
                <div class="photo-upload-grid">
                    <?php for ( $i = 1; $i <= 4; $i++ ) : ?>
                        <div class="photo-card" id="photo-card-<?php echo $i; ?>">
                            <div class="photo-card-header">
                                <span>Photo <?php echo $i; ?> <?php echo ( $i === 1 ) ? '<span style="color:red;">*</span>' : '(Optional)'; ?></span>
                                <span class="photo-status-badge" id="status-badge-<?php echo $i; ?>">Empty</span>
                            </div>

                            <div class="photo-preview-container" id="preview-container-<?php echo $i; ?>">
                                <div class="photo-placeholder" id="placeholder-<?php echo $i; ?>">
                                    <div class="placeholder-icon">📸</div>
                                    <div class="placeholder-text">Gallery or Camera</div>
                                </div>
                                <img id="preview-img-<?php echo $i; ?>" class="photo-preview-img" style="display:none;" />
                            </div>

                            <div class="photo-actions" id="actions-<?php echo $i; ?>" style="display:none;">
                                <button type="button" class="btn-photo-action btn-recrop" onclick="reCropImage(<?php echo $i; ?>)">✏️ Re-Crop</button>
                                <button type="button" class="btn-photo-action btn-remove" onclick="removePhoto(<?php echo $i; ?>)">🗑️ Remove</button>
                            </div>

                            <div class="photo-source-buttons" id="source-btns-<?php echo $i; ?>">
                                <button type="button" class="btn-source btn-gallery" onclick="triggerGallery(<?php echo $i; ?>)">
                                    📁 Gallery
                                </button>
                                <button type="button" class="btn-source btn-camera" onclick="triggerCamera(<?php echo $i; ?>)">
                                    📷 Camera
                                </button>
                            </div>

                            <!-- Hidden inputs for file & cropped base64 -->
                            <input type="file" id="file-gallery-<?php echo $i; ?>" accept="image/*" style="display:none;" onchange="handleFileSelect(event, <?php echo $i; ?>)">
                            <input type="file" id="file-camera-<?php echo $i; ?>" accept="image/*" capture="environment" style="display:none;" onchange="handleFileSelect(event, <?php echo $i; ?>)">
                            <input type="hidden" name="item_photo_<?php echo $i; ?>_base64" id="item_photo_<?php echo $i; ?>_base64">
                            <input type="file" name="item_photo_<?php echo $i; ?>" id="item_photo_<?php echo $i; ?>" style="display:none;">
                        </div>
                    <?php endfor; ?>
                </div>
            </div>

            <button type="submit" class="btn-submit" id="btn-activate">✓ Link Item & Activate QR Code</button>
        </form>
    <?php endif; ?>
</div>

<!-- Modal 1: Image Cropper Modal -->
<div id="cropper-modal" class="custom-modal" style="display:none;">
    <div class="modal-content">
        <div class="modal-header">
            <h3>✂️ Crop & Adjust Photo</h3>
            <button type="button" class="modal-close-btn" onclick="closeCropperModal()">&times;</button>
        </div>
        <div class="modal-body">
            <div class="cropper-img-container">
                <img id="cropper-target-img" src="" alt="Target Image">
            </div>
            <div class="cropper-toolbar">
                <button type="button" class="btn-crop-tool" onclick="rotateCropper(-90)">🔄 Rotate Left</button>
                <button type="button" class="btn-crop-tool" onclick="rotateCropper(90)">🔄 Rotate Right</button>
                <button type="button" class="btn-crop-tool" onclick="zoomCropper(0.1)">🔍 Zoom +</button>
                <button type="button" class="btn-crop-tool" onclick="zoomCropper(-0.1)">🔍 Zoom -</button>
                <button type="button" class="btn-crop-tool" onclick="setAspectRatio(1)">1:1 Square</button>
                <button type="button" class="btn-crop-tool" onclick="setAspectRatio(4/3)">4:3</button>
                <button type="button" class="btn-crop-tool" onclick="setAspectRatio(NaN)">Free Crop</button>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-modal-cancel" onclick="closeCropperModal()">Cancel</button>
            <button type="button" class="btn-modal-save" onclick="saveCroppedImage()">✓ Save & Apply Crop</button>
        </div>
    </div>
</div>

<!-- Modal 2: Live Webcam Modal (For Desktop Webcams) -->
<div id="webcam-modal" class="custom-modal" style="display:none;">
    <div class="modal-content">
        <div class="modal-header">
            <h3>📷 Live Camera</h3>
            <button type="button" class="modal-close-btn" onclick="closeWebcamModal()">&times;</button>
        </div>
        <div class="modal-body" style="align-items:center;">
            <video id="webcam-video" autoplay playsinline style="width:100%; max-height:360px; background:#000; border-radius:6px;"></video>
            <canvas id="webcam-canvas" style="display:none;"></canvas>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-modal-cancel" onclick="closeWebcamModal()">Cancel</button>
            <button type="button" class="btn-modal-save" onclick="captureWebcamSnapshot()">📸 Capture & Crop</button>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="<?php echo esc_url( QR_PROJECT_URL . 'assets/js/cropper.min.js' ); ?>"></script>
<script>
var qrCustomerAuth = {
    ajaxurl: "<?php echo admin_url('admin-ajax.php'); ?>",
    nonce: "<?php echo wp_create_nonce('qr_customer_nonce'); ?>"
};

var currentSlot = 1;
var cropperInstance = null;
var rawImageSources = {};
var webcamStream = null;

function triggerGallery(slot) {
    document.getElementById("file-gallery-" + slot).click();
}

function triggerCamera(slot) {
    currentSlot = slot;
    var isMobile = /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);
    
    if (isMobile) {
        document.getElementById("file-camera-" + slot).click();
    } else {
        if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
            navigator.mediaDevices.getUserMedia({ video: { facingMode: "environment" } })
                .then(function(stream) {
                    webcamStream = stream;
                    var video = document.getElementById("webcam-video");
                    video.srcObject = stream;
                    document.getElementById("webcam-modal").style.display = "flex";
                })
                .catch(function(err) {
                    console.log("Webcam access error, falling back to file picker:", err);
                    document.getElementById("file-camera-" + slot).click();
                });
        } else {
            document.getElementById("file-camera-" + slot).click();
        }
    }
}

function closeWebcamModal() {
    if (webcamStream) {
        webcamStream.getTracks().forEach(function(track) { track.stop(); });
        webcamStream = null;
    }
    document.getElementById("webcam-modal").style.display = "none";
}

function captureWebcamSnapshot() {
    var video = document.getElementById("webcam-video");
    var canvas = document.getElementById("webcam-canvas");
    canvas.width = video.videoWidth || 640;
    canvas.height = video.videoHeight || 480;
    var ctx = canvas.getContext("2d");
    ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
    
    var dataUrl = canvas.toDataURL("image/jpeg", 0.9);
    closeWebcamModal();
    openCropperModal(dataUrl, currentSlot);
}

function handleFileSelect(event, slot) {
    var files = event.target.files;
    if (files && files.length > 0) {
        var file = files[0];
        var reader = new FileReader();
        reader.onload = function(e) {
            openCropperModal(e.target.result, slot);
            event.target.value = "";
        };
        reader.readAsDataURL(file);
    }
}

function openCropperModal(imgSrc, slot) {
    currentSlot = slot;
    rawImageSources[slot] = imgSrc;
    
    var imgEl = document.getElementById("cropper-target-img");
    imgEl.src = imgSrc;
    document.getElementById("cropper-modal").style.display = "flex";
    
    if (cropperInstance) {
        cropperInstance.destroy();
    }
    
    cropperInstance = new Cropper(imgEl, {
        aspectRatio: NaN,
        viewMode: 1,
        autoCropArea: 0.9,
        responsive: true
    });
}

function closeCropperModal() {
    if (cropperInstance) {
        cropperInstance.destroy();
        cropperInstance = null;
    }
    document.getElementById("cropper-modal").style.display = "none";
}

function rotateCropper(degree) {
    if (cropperInstance) cropperInstance.rotate(degree);
}

function zoomCropper(ratio) {
    if (cropperInstance) cropperInstance.zoom(ratio);
}

function setAspectRatio(ratio) {
    if (cropperInstance) cropperInstance.setAspectRatio(ratio);
}

function saveCroppedImage() {
    if (!cropperInstance) return;
    
    var canvas = cropperInstance.getCroppedCanvas({
        maxWidth: 1200,
        maxHeight: 1200,
        imageSmoothingQuality: "high"
    });
    
    if (!canvas) {
        alert("Could not process image crop.");
        return;
    }
    
    var croppedDataUrl = canvas.toDataURL("image/jpeg", 0.85);
    
    document.getElementById("item_photo_" + currentSlot + "_base64").value = croppedDataUrl;
    
    var previewImg = document.getElementById("preview-img-" + currentSlot);
    previewImg.src = croppedDataUrl;
    previewImg.style.display = "block";
    document.getElementById("placeholder-" + currentSlot).style.display = "none";
    
    var badge = document.getElementById("status-badge-" + currentSlot);
    badge.textContent = "✓ Cropped";
    badge.classList.add("badge-ready");
    
    document.getElementById("source-btns-" + currentSlot).style.display = "none";
    document.getElementById("actions-" + currentSlot).style.display = "flex";
    
    canvas.toBlob(function(blob) {
        if (blob && window.DataTransfer) {
            var file = new File([blob], "cropped_photo_" + currentSlot + ".jpg", { type: "image/jpeg" });
            var dt = new DataTransfer();
            dt.items.add(file);
            document.getElementById("item_photo_" + currentSlot).files = dt.files;
        }
    }, "image/jpeg", 0.85);
    
    closeCropperModal();
}

function reCropImage(slot) {
    if (rawImageSources[slot]) {
        openCropperModal(rawImageSources[slot], slot);
    }
}

function removePhoto(slot) {
    document.getElementById("item_photo_" + slot + "_base64").value = "";
    document.getElementById("item_photo_" + slot).value = "";
    
    var previewImg = document.getElementById("preview-img-" + slot);
    previewImg.src = "";
    previewImg.style.display = "none";
    document.getElementById("placeholder-" + slot).style.display = "block";
    
    var badge = document.getElementById("status-badge-" + slot);
    badge.textContent = "Empty";
    badge.classList.remove("badge-ready");
    
    document.getElementById("source-btns-" + slot).style.display = "flex";
    document.getElementById("actions-" + slot).style.display = "none";
}

jQuery(document).ready(function($) {

    $("#inventory_id").on("change", function() {
        var $selectedOption = $(this).find("option:selected");
        var category = $selectedOption.data("category");

        $(".cat-field").hide().find("input, textarea").prop("required", false);

        if (category) {
            $("#category-fields-container").show();
            $("#cat-title").text(category + " Details");

            var catLower = category.toLowerCase();

            if (catLower === "vehicles") {
                $("#cat-field-vehicles").show().find("input").prop("required", true);
            } else if (catLower === "electronics") {
                $("#cat-field-electronics").show().find("input").prop("required", true);
            } else if (catLower === "pets") {
                $("#cat-field-pets").show().find("input").prop("required", true);
            } else if (catLower === "locations") {
                $("#cat-field-locations").show().find("textarea").prop("required", true);
            } else {
                $("#cat-field-artifacts").show().find("textarea").prop("required", true);
            }
        } else {
            $("#category-fields-container").hide();
        }
    });

    function validateVehicleNumber(val) {
        var clean = val.trim().toUpperCase();
        var stateRegex = /^[A-Z]{2}[-\s]?[0-9]{2}[-\s]?[A-Z]{1,3}[-\s]?[0-9]{4}$/;
        var bhRegex    = /^[0-9]{2}[-\s]?BH[-\s]?[0-9]{4}[-\s]?[A-Z]{1,2}$/;
        return stateRegex.test(clean) || bhRegex.test(clean);
    }

    $("#vehicle_number").on("blur", function() {
        var val = $(this).val();
        if (val && !validateVehicleNumber(val)) {
            alert("Invalid Indian Vehicle Registration Number!\n\nPlease enter either:\n• State Series (e.g. DL 01 AB 1234 or MH12CD5678)\n• Bharat Series (e.g. 22 BH 1234 A)");
        }
    });

    $("#qr-activation-form").on("submit", function(e) {
        e.preventDefault();
        
        var p1Base64 = $("#item_photo_1_base64").val();
        var p1File   = $("#item_photo_1").val();
        if (!p1Base64 && !p1File) {
            alert("At least 1 item photograph (Photo 1) is mandatory! Please upload or capture Photo 1.");
            $('html, body').animate({ scrollTop: $("#photo-card-1").offset().top - 100 }, 400);
            return;
        }

        var category = $("#inventory_id option:selected").data("category");
        if (category && category.toLowerCase() === "vehicles") {
            var vNum = $("#vehicle_number").val();
            if (!validateVehicleNumber(vNum)) {
                alert("Invalid Vehicle Registration Number format! Please enter a valid State series (e.g. DL 01 AB 1234) or Bharat series (e.g. 22 BH 1234 A).");
                $("#vehicle_number").focus();
                return;
            }
        }

        var $btn = $("#btn-activate");
        $btn.prop("disabled", true).text("Uploading Photos & Activating...");

        var formData = new FormData(this);
        formData.append("action", "qr_activate_and_map_inventory");
        formData.append("security", qrCustomerAuth.nonce);

        $.ajax({
            url: qrCustomerAuth.ajaxurl,
            type: "POST",
            data: formData,
            processData: false,
            contentType: false,
            success: function(res) {
                $btn.prop("disabled", false).text("✓ Link Item & Activate QR Code");
                if (res.success) {
                    alert(res.data.message);
                    window.location.href = res.data.redirect_url;
                } else {
                    alert(res.data.message || "An error occurred during activation.");
                }
            },
            error: function() {
                $btn.prop("disabled", false).text("✓ Link Item & Activate QR Code");
                alert("Server connection error during activation.");
            }
        });
    });
});
</script>

<?php wp_footer(); ?>
</body>
</html>
