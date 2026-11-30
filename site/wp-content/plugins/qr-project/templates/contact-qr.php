<?php
show_admin_bar( false );
/**
 * Contact QR Template - Public Item Display & Privacy-Protected Calling
 * 
 * Displays mapped inventory details and photographs without exposing
 * customer name, mobile numbers, or email addresses on screen.
 */

$qr_code = isset( $_GET['qr_id'] ) ? sanitize_text_field( $_GET['qr_id'] ) : '';

if ( empty( $qr_code ) && isset( $_COOKIE['scanned_qr'] ) ) {
    $qr_code = sanitize_text_field( $_COOKIE['scanned_qr'] );
}

global $wpdb;
$table_qrcodes   = $wpdb->prefix . 'qrcodes';
$table_plans     = $wpdb->prefix . 'plans';

$qr = null;
if ( ! empty( $qr_code ) ) {
    $sql = $wpdb->prepare(
        "SELECT q.*, p.plan_name 
         FROM {$table_qrcodes} q 
         LEFT JOIN {$table_plans} p ON q.plan_id = p.plan_id 
         WHERE q.unique_code = %s",
        $qr_code
    );
    $qr = $wpdb->get_row( $sql );
}

$is_logged_in    = is_user_logged_in();
$current_user_id = get_current_user_id();
$is_owner        = ( $is_logged_in && $qr && ! empty( $qr->customer_id ) && intval( $qr->customer_id ) === $current_user_id );

// Retrieve inventory meta and contacts if QR exists
$meta            = array();
$primary_mobile  = '';
$alt_mobile      = '';
$photos          = array();

if ( $qr ) {
    $meta = QR_Project_Customer_Auth::get_inventory_meta( $qr->qr_id );

    if ( ! empty( $qr->customer_id ) ) {
        $owner_id        = intval( $qr->customer_id );
        $primary_mobile  = get_user_meta( $owner_id, 'qr_primary_mobile', true );
        $alt_mobile      = get_user_meta( $owner_id, 'qr_alternate_mobile', true );
    }

    $issuing_client_user = ! empty( $qr->client_id ) ? get_userdata( $qr->client_id ) : null;
    $issuing_client_name = $issuing_client_user ? $issuing_client_user->display_name : '';

    // Collect uploaded photos
    for ( $i = 1; $i <= 4; $i++ ) {
        $k = 'photo_' . $i;
        if ( ! empty( $meta[ $k ] ) ) {
            $photos[] = esc_url( $meta[ $k ] );
        }
    }
}

// Clean phone format for tel: URL only (NOT displayed on screen)
function qr_contact_clean_tel( $phone ) {
    $cleaned = preg_replace( '/[^0-9+]/', '', (string) $phone );
    if ( empty( $cleaned ) ) {
        return '';
    }
    // If 10 digits without +, add country code +91
    if ( strlen( $cleaned ) === 10 && substr( $cleaned, 0, 1 ) !== '+' ) {
        return '+91' . $cleaned;
    }
    return $cleaned;
}

$tel_primary = qr_contact_clean_tel( $primary_mobile );
$tel_alt     = qr_contact_clean_tel( $alt_mobile );

// Direct GET dialer fallback support
if ( isset( $_GET['action'] ) && $_GET['action'] === 'call' && $qr && $qr->status === 'activated' ) {
    $target_type  = ( isset( $_GET['type'] ) && $_GET['type'] === 'alternate' ) ? 'alternate' : 'primary';
    $call_session = QR_Project_Call_Transactions::initiate_call( $qr->unique_code, $target_type );
    if ( ! is_wp_error( $call_session ) && ! empty( $call_session['dial_url'] ) ) {
        wp_redirect( $call_session['dial_url'] );
        exit;
    }
}
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title><?php echo $qr ? 'Item Details — ' . esc_html( $qr->unique_code ) : 'Contact QR'; ?></title>
    <?php wp_head(); ?>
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
        * {
            box-sizing: border-box;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            background: #f0f2f5;
            color: #1c1e21;
            margin: 0;
            padding: 20px 12px 40px;
            line-height: 1.5;
        }
        .contact-container {
            max-width: 520px;
            margin: 0 auto;
        }
        .contact-card {
            background: #ffffff;
            border-radius: 14px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            overflow: hidden;
            border: 1px solid #e4e6eb;
        }
        .brand-header {
            background: linear-gradient(135deg, #0d6efd 0%, #0a58ca 100%);
            color: #ffffff;
            padding: 20px 20px 18px;
            text-align: center;
        }
        .brand-header h1 {
            margin: 0 0 6px;
            font-size: 20px;
            font-weight: 700;
            letter-spacing: -0.3px;
        }
        .brand-header p {
            margin: 0;
            font-size: 13px;
            opacity: 0.92;
        }
        .qr-badge-pill {
            display: inline-block;
            background: rgba(255,255,255,0.22);
            color: #ffffff;
            font-family: monospace;
            font-size: 13px;
            padding: 4px 12px;
            border-radius: 20px;
            margin-top: 10px;
            letter-spacing: 0.5px;
        }
        
        .owner-banner {
            background: #d1e7dd;
            border-bottom: 1px solid #badbcc;
            color: #0f5132;
            padding: 10px 16px;
            font-size: 13px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }
        .owner-banner a {
            color: #0f5132;
            font-weight: 700;
            text-decoration: underline;
        }

        .card-body {
            padding: 22px 20px;
        }

        /* Action Calling Section */
        .call-actions-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 18px 16px;
            margin-bottom: 22px;
            text-align: center;
        }
        .call-actions-box h2 {
            margin: 0 0 6px;
            font-size: 16px;
            color: #0f172a;
            font-weight: 700;
        }
        .call-actions-box p {
            margin: 0 0 16px;
            font-size: 12px;
            color: #64748b;
        }
        .btn-call {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            width: 100%;
            padding: 14px 18px;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            transition: transform 0.15s, box-shadow 0.15s, background-color 0.15s;
            margin-bottom: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            border: none;
        }
        .btn-call:last-child {
            margin-bottom: 0;
        }
        .btn-call:active {
            transform: scale(0.98);
        }
        .btn-call-primary {
            background: #198754;
            color: #ffffff !important;
        }
        .btn-call-primary:hover {
            background: #157347;
            box-shadow: 0 4px 12px rgba(25, 135, 84, 0.3);
        }
        .btn-call-alt {
            background: #0d6efd;
            color: #ffffff !important;
        }
        .btn-call-alt:hover {
            background: #0b5ed7;
            box-shadow: 0 4px 12px rgba(13, 110, 253, 0.3);
        }
        .btn-call .call-icon {
            font-size: 18px;
            line-height: 1;
        }

        /* Call Status Live Panel */
        .call-status-panel {
            background: #ffffff;
            border: 2px solid #198754;
            border-radius: 12px;
            padding: 16px;
            margin-top: 15px;
            box-shadow: 0 4px 15px rgba(25, 135, 84, 0.15);
            text-align: left;
            animation: fadeInCall 0.3s ease-in-out;
        }
        @keyframes fadeInCall {
            from { opacity: 0; transform: translateY(-6px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .call-status-header {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
            font-weight: 700;
            color: #198754;
            margin-bottom: 12px;
            padding-bottom: 8px;
            border-bottom: 1px dashed #d1e7dd;
        }
        .pulse-dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: #198754;
            box-shadow: 0 0 0 0 rgba(25, 135, 84, 0.7);
            animation: pulseGreen 1.5s infinite;
        }
        @keyframes pulseGreen {
            0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(25, 135, 84, 0.7); }
            70% { transform: scale(1); box-shadow: 0 0 0 8px rgba(25, 135, 84, 0); }
            100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(25, 135, 84, 0); }
        }
        .call-info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            margin-bottom: 12px;
        }
        .call-info-item {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 8px 10px;
            display: flex;
            flex-direction: column;
            gap: 2px;
        }
        .call-info-item.full-width {
            grid-column: span 2;
        }
        .info-label {
            font-size: 11px;
            font-weight: 600;
            color: #64748b;
            text-transform: uppercase;
        }
        .info-val {
            font-size: 14px;
            font-weight: 700;
            color: #0f172a;
            font-family: monospace;
        }
        .info-val.ext-badge {
            color: #0d6efd;
            font-size: 16px;
            letter-spacing: 1px;
        }
        .info-val.txn-badge {
            font-size: 11px;
            color: #334155;
            word-break: break-all;
        }
        .call-helper-text {
            margin: 8px 0 0;
            font-size: 11px;
            color: #64748b;
            text-align: center;
        }

        /* Item Gallery */
        .gallery-section {
            margin-bottom: 22px;
        }
        .section-title {
            font-size: 14px;
            font-weight: 700;
            color: #334155;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .main-photo-wrapper {
            position: relative;
            width: 100%;
            height: 280px;
            background: #f1f5f9;
            border-radius: 10px;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 1px solid #e2e8f0;
            cursor: pointer;
        }
        .main-photo-wrapper img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.25s;
        }
        .main-photo-wrapper:hover img {
            transform: scale(1.02);
        }
        .zoom-hint {
            position: absolute;
            bottom: 10px;
            right: 10px;
            background: rgba(0,0,0,0.65);
            color: #ffffff;
            font-size: 11px;
            padding: 4px 9px;
            border-radius: 20px;
            pointer-events: none;
        }
        .thumb-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 8px;
            margin-top: 10px;
        }
        .thumb-item {
            height: 65px;
            border-radius: 6px;
            overflow: hidden;
            border: 2px solid transparent;
            cursor: pointer;
            background: #e2e8f0;
        }
        .thumb-item.active {
            border-color: #0d6efd;
        }
        .thumb-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        /* Item Details Section */
        .item-details-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 16px 18px;
            margin-bottom: 22px;
        }
        .detail-row {
            padding: 10px 0;
            border-bottom: 1px dashed #e2e8f0;
            display: flex;
            flex-direction: column;
            gap: 3px;
        }
        .detail-row:last-child {
            border-bottom: none;
            padding-bottom: 0;
        }
        .detail-row:first-child {
            padding-top: 0;
        }
        .detail-label {
            font-size: 12px;
            font-weight: 600;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }
        .detail-value {
            font-size: 15px;
            color: #0f172a;
            font-weight: 600;
            word-break: break-word;
        }

        /* Privacy Assurance Note */
        .privacy-box {
            background: #f1f5f9;
            border-radius: 10px;
            padding: 12px 14px;
            font-size: 12px;
            color: #475569;
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        /* Suspended / Inactive Alerts */
        .alert-suspended {
            background: #fff3cd;
            border: 1px solid #ffeeba;
            border-radius: 10px;
            padding: 18px 16px;
            color: #856404;
            text-align: center;
            margin-bottom: 20px;
        }
        .alert-unmapped {
            background: #e7f3fe;
            border: 1px solid #b6d4fe;
            border-radius: 10px;
            padding: 16px;
            color: #084298;
            font-size: 13px;
            margin-bottom: 20px;
            text-align: center;
        }

        /* Lightbox Modal */
        .lightbox-modal {
            display: none;
            position: fixed;
            z-index: 999999;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            background: rgba(0,0,0,0.9);
            align-items: center;
            justify-content: center;
            padding: 15px;
        }
        .lightbox-modal.show {
            display: flex;
        }
        .lightbox-modal img {
            max-width: 95%;
            max-height: 90vh;
            object-fit: contain;
            border-radius: 6px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
        }
        .lightbox-close {
            position: absolute;
            top: 15px;
            right: 20px;
            font-size: 32px;
            color: #ffffff;
            cursor: pointer;
            user-select: none;
        }
    </style>
</head>
<body>

<div class="contact-container">
    <div class="contact-card">
        
        <!-- Header -->
        <div class="brand-header">
            <h1>🛡️ Verified Contact QR</h1>
            <p>Direct communication with the owner via secure caller connect</p>
            <?php if ( $qr ) : ?>
                <span class="qr-badge-pill">QR: <?php echo esc_html( $qr->unique_code ); ?></span>
            <?php endif; ?>
        </div>

        <?php if ( $is_owner ) : ?>
            <div class="owner-banner">
                <span>👤 <strong>Owner View:</strong> You are viewing your own QR item.</span>
                <a href="<?php echo esc_url( home_url( '/customer-portal/' ) ); ?>">Open Portal &rarr;</a>
            </div>
        <?php endif; ?>

        <div class="card-body">

            <?php if ( ! $qr ) : ?>
                <div class="alert-suspended" style="background:#f8d7da; border-color:#f5c6cb; color:#721c24;">
                    <h3 style="margin:0 0 8px;">Invalid QR Code</h3>
                    <p style="margin:0;">The scanned QR code was not found or is no longer available.</p>
                </div>

            <?php elseif ( $qr->status === 'suspended' ) : ?>
                <div class="alert-suspended">
                    <h3 style="margin:0 0 8px;">⏸️ QR Code Temporarily Suspended</h3>
                    <p style="margin:0;">This QR code has been temporarily suspended by its owner. Calling and contact actions are currently unavailable.</p>
                </div>

            <?php elseif ( $qr->status !== 'activated' ) : ?>
                <div class="alert-suspended" style="background:#f0fdf4; border:1px solid #bbf7d0; color:#166534; padding:22px; border-radius:8px; text-align:center;">
                    <div style="font-size:32px; margin-bottom:8px;">🏷️</div>
                    <h3 style="margin:0 0 8px; color:#15803d; font-size:18px;">QR Code Ready For Activation</h3>
                    <p style="margin:0 0 14px; color:#166534; font-size:14px; line-height:1.5;">
                        <?php if ( ! empty( $issuing_client_name ) ) : ?>
                            This QR code was digitally issued by <strong><?php echo esc_html( $issuing_client_name ); ?></strong> and is currently <strong>Non-Activated</strong>.<br>
                        <?php else : ?>
                            This QR code is currently <strong>Non-Activated</strong>.<br>
                        <?php endif; ?>
                        If you are the customer / owner, tap below to register or sign in and activate your QR code now.
                    </p>
                    <a href="<?php echo esc_url( home_url( '/customer-login/?qr_id=' . $qr->unique_code ) ); ?>" class="btn-call btn-call-primary" style="display:inline-flex; width:auto; padding:10px 24px; font-size:14px; margin:0 auto; font-weight:600; text-decoration:none;">
                        ⚡ Activate QR Code Now
                    </a>
                </div>

            <?php else : ?>

                <!-- 1. Calling Action Buttons -->
                <div class="call-actions-box">
                    <h2>📞 Connect With Owner</h2>
                    <p>Tap below to place a direct phone call to the registered owner</p>

                    <?php if ( ! empty( $tel_primary ) ) : ?>
                        <button type="button" class="btn-call btn-call-primary btn-qr-call" data-type="primary" data-qr="<?php echo esc_attr( $qr->unique_code ); ?>">
                            <span class="call-icon">📞</span>
                            <span class="btn-text">Call Owner</span>
                        </button>
                    <?php endif; ?>

                    <?php if ( ! empty( $tel_alt ) ) : ?>
                        <button type="button" class="btn-call btn-call-alt btn-qr-call" data-type="alternate" data-qr="<?php echo esc_attr( $qr->unique_code ); ?>">
                            <span class="call-icon">📞</span>
                            <span class="btn-text">Call Alternate Contact</span>
                        </button>
                    <?php endif; ?>

                    <?php if ( empty( $tel_primary ) && empty( $tel_alt ) ) : ?>
                        <p style="color:#dc3545; font-size:13px; margin:0;">
                            No contact phone number is currently available for this item.
                        </p>
                    <?php endif; ?>

                    <!-- Live Session & Fallback Dial Card -->
                    <div id="call-status-panel" class="call-status-panel" style="display:none;">
                        <div class="call-status-header">
                            <span class="pulse-dot"></span>
                            <span class="status-title">Call Session Initialized</span>
                        </div>
                        <div class="call-info-grid">
                            <div class="call-info-item">
                                <span class="info-label">Pilot Gateway</span>
                                <span class="info-val" id="cs-pilot-display">—</span>
                            </div>
                            <div class="call-info-item">
                                <span class="info-label">5-Digit Extension</span>
                                <span class="info-val ext-badge" id="cs-ext-code">—</span>
                            </div>
                            <div class="call-info-item full-width">
                                <span class="info-label">Transaction ID</span>
                                <span class="info-val txn-badge" id="cs-txn-id">—</span>
                            </div>
                        </div>
                        <a id="cs-dialer-link" href="#" class="btn-call btn-call-primary" style="margin-top:10px; background:#198754;">
                            <span class="call-icon">📞</span>
                            <span>Open Phone Dialer (<strong id="cs-dial-string"></strong>)</span>
                        </a>
                        <p class="call-helper-text">
                            Dialer launched with extension pause. If your phone app did not open, tap the green button above.
                        </p>
                    </div>
                </div>

                <!-- 2. Item Photographs -->
                <?php if ( ! empty( $photos ) ) : ?>
                    <div class="gallery-section">
                        <div class="section-title">📷 Item Photographs</div>
                        
                        <div class="main-photo-wrapper" onclick="openLightbox(document.getElementById('featured-img').src)">
                            <img id="featured-img" src="<?php echo esc_url( $photos[0] ); ?>" alt="Item Photograph">
                            <span class="zoom-hint">🔍 Tap to Zoom</span>
                        </div>

                        <?php if ( count( $photos ) > 1 ) : ?>
                            <div class="thumb-grid">
                                <?php foreach ( $photos as $idx => $photo_url ) : ?>
                                    <div class="thumb-item <?php echo $idx === 0 ? 'active' : ''; ?>" onclick="switchPhoto('<?php echo esc_js( $photo_url ); ?>', this)">
                                        <img src="<?php echo esc_url( $photo_url ); ?>" alt="Thumbnail <?php echo $idx + 1; ?>">
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <!-- 3. Registered Item Details -->
                <div class="item-details-box">
                    <div class="section-title" style="margin-top:0;">📋 Registered Item Details</div>

                    <?php if ( ! empty( $qr->inventory_name ) ) : ?>
                        <div class="detail-row">
                            <span class="detail-label">Item / Category</span>
                            <span class="detail-value"><?php echo esc_html( $qr->inventory_name ); ?></span>
                        </div>
                    <?php endif; ?>

                    <?php if ( ! empty( $meta['vehicle_number'] ) ) : ?>
                        <div class="detail-row">
                            <span class="detail-label">🚗 Vehicle Registration Number</span>
                            <span class="detail-value" style="font-family:monospace; font-size:17px; color:#0d6efd; letter-spacing:0.8px;">
                                <?php echo esc_html( strtoupper( $meta['vehicle_number'] ) ); ?>
                            </span>
                        </div>
                    <?php endif; ?>

                    <?php if ( ! empty( $meta['model_number'] ) ) : ?>
                        <div class="detail-row">
                            <span class="detail-label">💻 Electronics Model / Serial Number</span>
                            <span class="detail-value"><?php echo esc_html( $meta['model_number'] ); ?></span>
                        </div>
                    <?php endif; ?>

                    <?php if ( ! empty( $meta['breed'] ) ) : ?>
                        <div class="detail-row">
                            <span class="detail-label">🐾 Pet Breed / Name</span>
                            <span class="detail-value"><?php echo esc_html( $meta['breed'] ); ?></span>
                        </div>
                    <?php endif; ?>

                    <?php if ( ! empty( $meta['location_address'] ) ) : ?>
                        <div class="detail-row">
                            <span class="detail-label">📍 Location Address</span>
                            <span class="detail-value"><?php echo nl2br( esc_html( $meta['location_address'] ) ); ?></span>
                        </div>
                    <?php endif; ?>

                    <?php if ( ! empty( $meta['item_description'] ) ) : ?>
                        <div class="detail-row">
                            <span class="detail-label">📝 Item Description</span>
                            <span class="detail-value"><?php echo nl2br( esc_html( $meta['item_description'] ) ); ?></span>
                        </div>
                    <?php endif; ?>

                    <?php if ( empty( $qr->inventory_name ) && empty( $meta ) ) : ?>
                        <div class="alert-unmapped">
                            This QR code is activated, but specific inventory details have not been published by the owner yet.
                        </div>
                    <?php endif; ?>
                </div>

                <!-- 4. Privacy & Safety Notice -->
                <div class="privacy-box">
                    <span>🔒</span>
                    <span><strong>Privacy Protected:</strong> Personal identity and numbers are protected. Calling connects directly via your device dialer.</span>
                </div>

            <?php endif; ?>

        </div>
    </div>
</div>

<!-- Lightbox Modal -->
<div id="lightbox-modal" class="lightbox-modal" onclick="closeLightbox(event)">
    <span class="lightbox-close" onclick="closeLightbox(event)">&times;</span>
    <img id="lightbox-img" src="" alt="Enlarged Photograph">
</div>

<script>
function switchPhoto(url, el) {
    var main = document.getElementById('featured-img');
    if (main) {
        main.src = url;
    }
    var thumbs = document.querySelectorAll('.thumb-item');
    thumbs.forEach(function(t) { t.classList.remove('active'); });
    if (el) {
        el.classList.add('active');
    }
}

function openLightbox(url) {
    var modal = document.getElementById('lightbox-modal');
    var modalImg = document.getElementById('lightbox-img');
    if (modal && modalImg) {
        modalImg.src = url;
        modal.classList.add('show');
    }
}

function closeLightbox(e) {
    if (e.target.id === 'lightbox-modal' || e.target.classList.contains('lightbox-close')) {
        var modal = document.getElementById('lightbox-modal');
        if (modal) {
            modal.classList.remove('show');
        }
    }
}

// Dynamic Call Session & Pilot Dialer Connector
var qrCallNonce = '<?php echo wp_create_nonce( 'qr_contact_call_nonce' ); ?>';
var qrAjaxUrl   = '<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>';

document.querySelectorAll('.btn-qr-call').forEach(function(btn) {
    btn.addEventListener('click', function(e) {
        e.preventDefault();
        var qrCode      = btn.getAttribute('data-qr');
        var contactType = btn.getAttribute('data-type') || 'primary';
        var origHtml    = btn.innerHTML;

        btn.disabled = true;
        btn.innerHTML = '<span class="call-icon">⏳</span><span>Connecting Gateway...</span>';

        var formData = new FormData();
        formData.append('action', 'qr_initiate_call_session');
        formData.append('qr_code', qrCode);
        formData.append('contact_type', contactType);
        formData.append('security', qrCallNonce);

        fetch(qrAjaxUrl, {
            method: 'POST',
            body: formData
        })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            btn.disabled = false;
            btn.innerHTML = origHtml;

            if (res && res.success && res.data) {
                var d = res.data;

                var pilotEl = document.getElementById('cs-pilot-display');
                var extEl   = document.getElementById('cs-ext-code');
                var txnEl   = document.getElementById('cs-txn-id');
                var strEl   = document.getElementById('cs-dial-string');
                var linkEl  = document.getElementById('cs-dialer-link');

                if (pilotEl) pilotEl.textContent = d.display_pilot || d.pilot_number;
                if (extEl) extEl.textContent = d.extension;
                if (txnEl) txnEl.textContent = d.transaction_id;
                if (strEl) strEl.textContent = d.dial_string;
                if (linkEl) linkEl.setAttribute('href', d.dial_url);

                var panel = document.getElementById('call-status-panel');
                if (panel) {
                    panel.style.display = 'block';
                    panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                }

                // Immediately trigger native mobile phone dialer
                window.location.href = d.dial_url;
            } else {
                var errMsg = (res && res.data && res.data.message) ? res.data.message : 'Could not initiate call gateway. Please try again.';
                alert(errMsg);
            }
        })
        .catch(function(err) {
            btn.disabled = false;
            btn.innerHTML = origHtml;
            // Native GET fallback if network/fetch fails
            window.location.href = window.location.pathname + '?qr_id=' + encodeURIComponent(qrCode) + '&action=call&type=' + encodeURIComponent(contactType);
        });
    });
});
</script>

<?php wp_footer(); ?>
</body>
</html>
