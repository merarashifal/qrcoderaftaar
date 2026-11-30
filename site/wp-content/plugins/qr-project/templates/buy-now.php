<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
show_admin_bar( false );

$is_logged_in = is_user_logged_in();
$current_user = $is_logged_in ? wp_get_current_user() : null;
$customer_mob = $is_logged_in ? get_user_meta( $current_user->ID, 'qr_primary_mobile', true ) : '';
$store_client_id = QR_Project_Payment::get_store_client_id();
$offerings = QR_Project_Payment::get_store_offerings();
$nonce = wp_create_nonce( 'qr_store_nonce' );
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Buy Smart QR Code Kits — Raftaar QR</title>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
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
        :root {
            --primary: #0f172a;
            --primary-light: #1e293b;
            --accent: #2563eb;
            --accent-hover: #1d4ed8;
            --accent-soft: #eff6ff;
            --indigo: #4f46e5;
            --indigo-soft: #eef2ff;
            --emerald: #059669;
            --emerald-soft: #ecfdf5;
            --amber: #d97706;
            --amber-soft: #fffbeb;
            --rose: #e11d48;
            --rose-soft: #fff1f2;
            --bg-canvas: #f8fafc;
            --border: #e2e8f0;
            --text-dark: #0f172a;
            --text-muted: #64748b;
            --radius-md: 10px;
            --radius-lg: 16px;
            --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.05);
            --shadow-md: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
            --shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1);
            --shadow-xl: 0 20px 25px -5px rgb(0 0 0 / 0.15), 0 8px 10px -6px rgb(0 0 0 / 0.1);
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
        }

        body {
            background-color: var(--bg-canvas);
            color: var(--text-dark);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            line-height: 1.5;
        }

        /* Top Bar */
        .site-header {
            background: #ffffff;
            border-bottom: 1px solid var(--border);
            padding: 14px 24px;
            position: sticky;
            top: 0;
            z-index: 50;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .header-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: var(--primary);
        }

        .brand-badge {
            background: linear-gradient(135deg, var(--accent), var(--indigo));
            color: #ffffff;
            width: 36px;
            height: 36px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            font-weight: 700;
        }

        .brand-title {
            font-size: 18px;
            font-weight: 700;
            letter-spacing: -0.02em;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .btn-outline-sm {
            background: #ffffff;
            border: 1px solid var(--border);
            color: var(--text-dark);
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.2s;
        }

        .btn-outline-sm:hover {
            background: var(--bg-canvas);
            border-color: #cbd5e1;
        }

        .btn-primary-sm {
            background: var(--accent);
            color: #ffffff;
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            transition: background 0.2s;
        }

        .btn-primary-sm:hover {
            background: var(--accent-hover);
        }

        .user-chip {
            background: var(--accent-soft);
            color: var(--accent);
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        /* Hero */
        .store-hero {
            text-align: center;
            padding: 60px 20px 40px;
            max-width: 900px;
            margin: 0 auto;
        }

        .hero-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: var(--indigo-soft);
            color: var(--indigo);
            padding: 6px 14px;
            border-radius: 30px;
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 18px;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .hero-headline {
            font-size: 38px;
            font-weight: 800;
            line-height: 1.2;
            letter-spacing: -0.03em;
            color: var(--primary);
            margin-bottom: 16px;
        }

        .hero-subheadline {
            font-size: 17px;
            color: var(--text-muted);
            max-width: 680px;
            margin: 0 auto 30px;
        }

        .trust-badges {
            display: flex;
            align-items: center;
            justify-content: center;
            flex-wrap: wrap;
            gap: 24px;
            font-size: 13px;
            font-weight: 600;
            color: var(--text-muted);
        }

        .trust-badge-item {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        /* Offerings Section */
        .store-container {
            max-width: 1040px;
            margin: 0 auto 70px;
            padding: 0 20px;
            flex: 1;
            width: 100%;
        }

        .offerings-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 28px;
            margin-top: 20px;
        }

        .plan-card {
            background: #ffffff;
            border-radius: var(--radius-lg);
            border: 2px solid var(--border);
            padding: 32px 28px;
            display: flex;
            flex-direction: column;
            position: relative;
            transition: all 0.25s ease;
            box-shadow: var(--shadow-sm);
        }

        .plan-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-lg);
            border-color: #cbd5e1;
        }

        .plan-card.featured {
            border-color: var(--indigo);
            box-shadow: 0 10px 25px -5px rgba(79, 70, 229, 0.15);
        }

        .card-badge {
            position: absolute;
            top: -14px;
            right: 24px;
            background: linear-gradient(135deg, var(--indigo), var(--accent));
            color: #ffffff;
            padding: 4px 14px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.05em;
            text-transform: uppercase;
        }

        .plan-header {
            margin-bottom: 20px;
        }

        .plan-title {
            font-size: 22px;
            font-weight: 800;
            color: var(--primary);
            margin-bottom: 6px;
        }

        .plan-desc {
            font-size: 14px;
            color: var(--text-muted);
            min-height: 42px;
        }

        .plan-price-wrap {
            margin: 20px 0;
            padding: 16px 0;
            border-top: 1px solid #f1f5f9;
            border-bottom: 1px solid #f1f5f9;
            display: flex;
            align-items: baseline;
            gap: 6px;
        }

        .currency-symbol {
            font-size: 24px;
            font-weight: 700;
            color: var(--primary);
        }

        .plan-price {
            font-size: 46px;
            font-weight: 900;
            color: var(--primary);
            line-height: 1;
        }

        .plan-duration {
            font-size: 14px;
            color: var(--text-muted);
            font-weight: 600;
        }

        .plan-pack-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: var(--emerald-soft);
            color: var(--emerald);
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 20px;
        }

        .plan-features {
            list-style: none;
            margin-bottom: 30px;
            flex: 1;
        }

        .plan-features li {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            font-size: 14px;
            color: #334155;
            margin-bottom: 12px;
        }

        .feat-icon {
            color: var(--emerald);
            font-weight: 800;
            font-size: 15px;
            flex-shrink: 0;
            margin-top: 1px;
        }

        .btn-order-now {
            background: var(--primary);
            color: #ffffff;
            border: none;
            padding: 14px 20px;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            width: 100%;
            text-align: center;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .plan-card.featured .btn-order-now {
            background: var(--indigo);
        }

        .btn-order-now:hover {
            opacity: 0.92;
            transform: scale(0.99);
        }

        /* Modal Architecture */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(15, 23, 42, 0.7);
            backdrop-filter: blur(4px);
            z-index: 1000;
            align-items: center;
            justify-content: center;
            padding: 16px;
            overflow-y: auto;
        }

        .modal-card {
            background: #ffffff;
            width: 100%;
            max-width: 520px;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-xl);
            overflow: hidden;
            display: flex;
            flex-direction: column;
            position: relative;
            animation: modalFadeIn 0.25s ease-out;
        }

        @keyframes modalFadeIn {
            from { opacity: 0; transform: scale(0.96) translateY(10px); }
            to { opacity: 1; transform: scale(1) translateY(0); }
        }

        .modal-header {
            padding: 20px 24px;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: #f8fafc;
        }

        .modal-title {
            font-size: 17px;
            font-weight: 800;
            color: var(--primary);
        }

        .modal-close-btn {
            background: none;
            border: none;
            font-size: 22px;
            line-height: 1;
            color: var(--text-muted);
            cursor: pointer;
            padding: 4px;
        }

        .modal-body {
            padding: 24px;
        }

        /* Step Panels */
        .checkout-step {
            display: none;
        }

        .checkout-step.active {
            display: block;
        }

        .form-group {
            margin-bottom: 16px;
        }

        .form-label {
            display: block;
            font-size: 13px;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 6px;
        }

        .form-control {
            width: 100%;
            padding: 11px 14px;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-size: 14px;
            outline: none;
            transition: border-color 0.2s;
        }

        .form-control:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }

        .auth-toggle-tabs {
            display: flex;
            border-bottom: 1px solid var(--border);
            margin-bottom: 20px;
        }

        .auth-tab-btn {
            flex: 1;
            padding: 10px;
            background: none;
            border: none;
            border-bottom: 2px solid transparent;
            font-size: 14px;
            font-weight: 700;
            color: var(--text-muted);
            cursor: pointer;
        }

        .auth-tab-btn.active {
            color: var(--accent);
            border-bottom-color: var(--accent);
        }

        .alert-box {
            padding: 10px 14px;
            border-radius: 8px;
            font-size: 13px;
            margin-bottom: 16px;
            display: none;
        }

        .alert-error {
            background: var(--rose-soft);
            color: var(--rose);
            border: 1px solid #fecdd3;
        }

        .alert-success {
            background: var(--emerald-soft);
            color: var(--emerald);
            border: 1px solid #a7f3d0;
        }

        .alert-info {
            background: var(--indigo-soft);
            color: var(--indigo);
            border: 1px solid #c7d2fe;
        }

        /* Order Review Box */
        .order-summary-box {
            background: #f8fafc;
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 16px;
            margin-bottom: 20px;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 14px;
            margin-bottom: 8px;
        }

        .summary-row.total-row {
            margin-top: 12px;
            padding-top: 12px;
            border-top: 1px dashed #cbd5e1;
            font-size: 16px;
            font-weight: 800;
            color: var(--primary);
        }

        .delivery-note-pill {
            background: var(--emerald-soft);
            color: var(--emerald);
            padding: 8px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 6px;
            margin-bottom: 18px;
        }

        /* PG Simulation Screen */
        .pg-box {
            border: 2px dashed #94a3b8;
            border-radius: 12px;
            padding: 20px;
            background: #f8fafc;
            text-align: center;
            margin-bottom: 20px;
        }

        .pg-badge {
            display: inline-block;
            background: #334155;
            color: #ffffff;
            font-size: 11px;
            font-weight: 800;
            padding: 3px 8px;
            border-radius: 4px;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 10px;
        }

        .pg-method-options {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8px;
            margin: 16px 0;
        }

        .pg-method-btn {
            background: #ffffff;
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 10px 6px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s;
        }

        .pg-method-btn.selected {
            background: var(--accent-soft);
            border-color: var(--accent);
            color: var(--accent);
        }

        .sim-upi-qr {
            width: 140px;
            height: 140px;
            background: #ffffff;
            border: 1px solid var(--border);
            border-radius: 8px;
            margin: 12px auto;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: var(--shadow-sm);
        }

        .btn-action-primary {
            background: var(--emerald);
            color: #ffffff;
            border: none;
            padding: 12px 18px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            width: 100%;
            transition: background 0.2s;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-action-primary:hover {
            background: #047857;
        }

        .btn-action-danger {
            background: #ffffff;
            color: var(--rose);
            border: 1px solid #fecdd3;
            padding: 10px 18px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
            transition: background 0.2s;
        }

        .btn-action-danger:hover {
            background: var(--rose-soft);
        }

        .spinner-loader {
            display: inline-block;
            width: 18px;
            height: 18px;
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            border-top-color: #ffffff;
            animation: spin 0.8s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* Footer */
        .site-footer {
            background: #ffffff;
            border-top: 1px solid var(--border);
            padding: 24px;
            text-align: center;
            font-size: 13px;
            color: var(--text-muted);
            margin-top: auto;
        }
    </style>
</head>
<body>

    <!-- Header Navigation -->
    <header class="site-header">
        <a href="<?php echo esc_url( home_url( '/buy-now/' ) ); ?>" class="header-brand">
            <div class="brand-badge">⚡</div>
            <div>
                <div class="brand-title">Raftaar QR Protect</div>
                <div style="font-size:11px; color:var(--text-muted);">Smart Digital Contact QR Codes</div>
            </div>
        </a>

        <div class="header-actions">
            <?php if ( $is_logged_in ) : ?>
                <div class="user-chip">
                    <span>👤</span>
                    <span><?php echo esc_html( $current_user->display_name ); ?></span>
                </div>
                <a href="<?php echo esc_url( home_url( '/customer-portal/' ) ); ?>" class="btn-primary-sm">
                    My Dashboard →
                </a>
            <?php else : ?>
                <button type="button" class="btn-outline-sm" id="btn-trigger-login">
                    Customer Login
                </button>
            <?php endif; ?>
        </div>
    </header>

    <!-- Hero Header -->
    <section class="store-hero">
        <div class="hero-pill">Official Raftaar Smart QR Offerings</div>
        <h1 class="hero-headline">Instant Asset & Vehicle Protection.<br>Delivered Directly to Your Dashboard.</h1>
        <p class="hero-subheadline">
            Protect your cars, bikes, pets, and valuables with smart cloud call routing. 
            Keep your real phone number 100% private. As soon as you purchase, your QR set is auto-activated and immediately available in your dashboard!
        </p>

        <div class="trust-badges">
            <div class="trust-badge-item">
                <span>🔒</span> Zero Phone Number Leakage
            </div>
            <div class="trust-badge-item">
                <span>⚡</span> Instant Digital Dashboard Delivery
            </div>
            <div class="trust-badge-item">
                <span>🛡️</span> 24x7 Masked Call Bridge
            </div>
        </div>
    </section>

    <!-- Store Plans Grid -->
    <main class="store-container">
        <div class="offerings-grid">
            <?php if ( ! empty( $offerings ) ) : ?>
                <?php foreach ( $offerings as $index => $plan ) : 
                    $is_multi_bundle = ( intval( $plan->bundle_quantity ) > 1 );
                    $is_featured     = $is_multi_bundle;
                ?>
                    <div class="plan-card <?php echo $is_featured ? 'featured' : ''; ?>">
                        <?php if ( $is_featured ) : ?>
                            <div class="card-badge">★ Best Value</div>
                        <?php endif; ?>

                        <div class="plan-header">
                            <h2 class="plan-title"><?php echo esc_html( $plan->plan_name ); ?></h2>
                            <div class="plan-desc">
                                <?php if ( $is_multi_bundle ) : ?>
                                    Complete protection pack for multiple vehicles, electronics, and family assets.
                                <?php else : ?>
                                    Perfect for individual vehicle owners or protecting a single prized asset.
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="plan-pack-pill">
                            <span>📦</span>
                            <span><?php echo intval( $plan->bundle_quantity ); ?> Smart QR Sticker<?php echo $is_multi_bundle ? 's Set' : ''; ?></span>
                        </div>

                        <div class="plan-price-wrap">
                            <span class="currency-symbol">₹</span>
                            <span class="plan-price"><?php echo number_format( $plan->price_inr, 0 ); ?></span>
                            <span class="plan-duration">/ <?php echo intval( $plan->duration_days ); ?> Days Validity</span>
                        </div>

                        <ul class="plan-features">
                            <li>
                                <span class="feat-icon">✓</span>
                                <span><strong>Instant Activation:</strong> Delivered directly to dashboard immediately upon payment.</span>
                            </li>
                            <li>
                                <span class="feat-icon">✓</span>
                                <span><strong>Masked Voice Bridge:</strong> Callers can contact you securely without seeing your phone number.</span>
                            </li>
                            <li>
                                <span class="feat-icon">✓</span>
                                <span><strong>Flexible Item Mapping:</strong> Map to Cars, Bikes, Laptops, Luggage, or Pets.</span>
                            </li>
                            <li>
                                <span class="feat-icon">✓</span>
                                <span><strong>High-Resolution PNG Downloads:</strong> Print ready digital stickers anytime.</span>
                            </li>
                            <li>
                                <span class="feat-icon">✓</span>
                                <span><strong>1-Click Set Suspension:</strong> Pause or resume calls instantly from your portal.</span>
                            </li>
                        </ul>

                        <button type="button" 
                                class="btn-order-now btn-open-checkout"
                                data-plan-id="<?php echo esc_attr( $plan->plan_id ); ?>"
                                data-plan-name="<?php echo esc_attr( $plan->plan_name ); ?>"
                                data-price="<?php echo esc_attr( $plan->price_inr ); ?>"
                                data-bundle-qty="<?php echo esc_attr( $plan->bundle_quantity ); ?>"
                                data-duration="<?php echo esc_attr( $plan->duration_days ); ?>">
                            <span>⚡ Order & Activate Now</span>
                        </button>
                    </div>
                <?php endforeach; ?>
            <?php else : ?>
                <div style="grid-column: 1 / -1; background: #ffffff; padding: 40px; border-radius: 12px; text-align: center; border: 1px solid var(--border);">
                    <div style="font-size: 32px; margin-bottom: 12px;">📦</div>
                    <h3 style="font-size: 18px; margin-bottom: 6px;">No offerings currently available.</h3>
                    <p style="color: var(--text-muted); font-size: 14px;">Please check back soon or contact support.</p>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Checkout Modal -->
    <div class="modal-overlay" id="checkout-modal">
        <div class="modal-card">
            <div class="modal-header">
                <div class="modal-title" id="modal-step-title">Order Your Smart QR Kit</div>
                <button type="button" class="modal-close-btn" id="btn-close-modal">&times;</button>
            </div>

            <div class="modal-body">
                <!-- Alert Feedback Box -->
                <div class="alert-box" id="modal-alert"></div>

                <!-- STEP 1: ORDER REVIEW -->
                <div class="checkout-step" id="step-review">
                    <div class="order-summary-box">
                        <div class="summary-row">
                            <span style="color:var(--text-muted);">Selected Offering</span>
                            <strong id="summary-plan-name">-</strong>
                        </div>
                        <div class="summary-row">
                            <span style="color:var(--text-muted);">Pack Size</span>
                            <span id="summary-bundle-qty">-</span>
                        </div>
                        <div class="summary-row">
                            <span style="color:var(--text-muted);">Validity</span>
                            <span id="summary-duration">-</span>
                        </div>
                        <div class="summary-row">
                            <span style="color:var(--text-muted);">Billing Name</span>
                            <span id="summary-customer-name">-</span>
                        </div>
                        <div class="summary-row">
                            <span style="color:var(--text-muted);">Contact Email</span>
                            <span id="summary-customer-email">-</span>
                        </div>
                        <div class="summary-row">
                            <span style="color:var(--text-muted);">Primary Mobile</span>
                            <span id="summary-customer-phone">-</span>
                        </div>
                        <div class="summary-row total-row">
                            <span>Total Payable (INR)</span>
                            <span id="summary-total-amount">₹0.00</span>
                        </div>
                    </div>

                    <div class="delivery-note-pill">
                        <span>⚡</span>
                        <span>Instant Digital Delivery: Your QR codes will be immediately generated and activated on your dashboard.</span>
                    </div>

                    <button type="button" class="btn-action-primary" id="btn-initiate-payment">
                        <span>Proceed to Payment Gateway →</span>
                    </button>
                </div>

                <!-- STEP 3: SIMULATED PAYMENT GATEWAY -->
                <div class="checkout-step" id="step-pg">
                    <div class="pg-box">
                        <span class="pg-badge">Simulated Payment Gateway</span>
                        <div style="font-size:13px; color:var(--text-muted); margin-bottom:4px;">Merchant: Raftaar Creatives Store</div>
                        <div style="font-size:24px; font-weight:800; color:var(--primary); margin-bottom:12px;" id="pg-amount-display">₹0.00</div>
                        <div style="font-size:12px; color:var(--text-muted);">Order ID: <code id="pg-order-display" style="font-weight:700;">-</code></div>

                        <div class="pg-method-options">
                            <button type="button" class="pg-method-btn selected" data-method="UPI QR">📱 UPI QR</button>
                            <button type="button" class="pg-method-btn" data-method="Cards">💳 Debit / Credit</button>
                            <button type="button" class="pg-method-btn" data-method="Net Banking">🏦 Net Banking</button>
                        </div>

                        <div id="pg-upi-view">
                            <div class="sim-upi-qr">
                                <img src="https://api.qrserver.com/v1/create-qr-code/?size=120x120&data=upi://pay?pa=raftaar@icici&pn=Raftaar%20Store" alt="Simulated UPI" style="max-width:100%; height:auto;">
                            </div>
                            <div style="font-size:12px; color:var(--text-muted);">Scan via Google Pay, PhonePe, or Paytm</div>
                        </div>

                        <div id="pg-card-view" style="display:none; text-align:left; font-size:12px; margin-top:10px;">
                            <div class="form-group" style="margin-bottom:8px;">
                                <label class="form-label" style="font-size:11px;">Card Number</label>
                                <input type="text" class="form-control" value="4111 2222 3333 4444" readonly style="font-size:12px; padding:6px 10px;">
                            </div>
                            <div style="display:flex; gap:8px;">
                                <div style="flex:1;">
                                    <label class="form-label" style="font-size:11px;">Expiry</label>
                                    <input type="text" class="form-control" value="12/28" readonly style="font-size:12px; padding:6px 10px;">
                                </div>
                                <div style="flex:1;">
                                    <label class="form-label" style="font-size:11px;">CVV</label>
                                    <input type="text" class="form-control" value="123" readonly style="font-size:12px; padding:6px 10px;">
                                </div>
                            </div>
                        </div>

                        <div id="pg-nb-view" style="display:none; text-align:left; font-size:12px; margin-top:10px;">
                            <div style="font-weight:700; margin-bottom:6px;">Select Bank:</div>
                            <div style="display:flex; flex-wrap:wrap; gap:6px;">
                                <span style="background:#e2e8f0; padding:4px 8px; border-radius:4px; font-weight:600;">HDFC Bank</span>
                                <span style="background:#e2e8f0; padding:4px 8px; border-radius:4px; font-weight:600;">ICICI Bank</span>
                                <span style="background:#e2e8f0; padding:4px 8px; border-radius:4px; font-weight:600;">SBI</span>
                            </div>
                        </div>
                    </div>

                    <button type="button" class="btn-action-primary" id="btn-simulate-success">
                        <span>🟢 Simulate Successful Payment (Approve)</span>
                    </button>

                    <button type="button" class="btn-action-danger" id="btn-simulate-fail">
                        <span>🔴 Simulate Failed / Cancelled Payment</span>
                    </button>
                </div>

                <!-- STEP 4: PROCESSING / SUCCESS SCREEN -->
                <div class="checkout-step" id="step-processing" style="text-align:center; padding:30px 10px;">
                    <div style="font-size:48px; margin-bottom:16px;">⚡</div>
                    <h3 style="font-size:20px; font-weight:800; color:var(--primary); margin-bottom:8px;">Auto-Activating Your QR Pack...</h3>
                    <p style="font-size:14px; color:var(--text-muted); margin-bottom:20px;">
                        Payment confirmed! Generating your unique QR codes, configuring secure cloud routing, and assigning to your customer dashboard.
                    </p>
                    <div class="spinner-loader" style="border-top-color:var(--accent); width:28px; height:28px; border-width:3px;"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="site-footer">
        &copy; <?php echo date( 'Y' ); ?> Raftaar Creatives. All rights reserved. • Powered by Raftaar QR Telephony Bridge
    </footer>

    <!-- Frontend Interactive Script -->
    <script>
    jQuery(document).ready(function($) {
        var ajaxurl = "<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>";
        var storeNonce = "<?php echo esc_js( $nonce ); ?>";
        
        var state = {
            isLoggedIn: <?php echo $is_logged_in ? 'true' : 'false'; ?>,
            currentUser: <?php echo $is_logged_in ? json_encode( array(
                'id'    => $current_user->ID,
                'name'  => $current_user->display_name,
                'email' => $current_user->user_email,
                'phone' => $customer_mob,
            ) ) : 'null'; ?>,
            selectedPlan: null,
            currentOrder: null,
            otpToken: null,
            paymentMethod: 'UPI QR'
        };

        function showAlert(msg, type) {
            var $alert = $('#modal-alert');
            $alert.removeClass('alert-error alert-success alert-info');
            $alert.addClass('alert-' + (type || 'error')).html(msg).fadeIn();
        }

        function hideAlert() {
            $('#modal-alert').hide().text('');
        }

        function showStep(stepId, title) {
            hideAlert();
            $('.checkout-step').removeClass('active');
            $('#' + stepId).addClass('active');
            if (title) {
                $('#modal-step-title').text(title);
            }
        }

        // Open Checkout Modal
        $('.btn-open-checkout').on('click', function(e) {
            e.preventDefault();
            var $btn = $(this);
            var planId = $btn.data('plan-id');

            // IF USER IS NOT LOGGED IN -> REDIRECT TO LOGIN/SIGNUP PAGE (NO DIALOG BOX)
            if (!state.isLoggedIn) {
                var returnUrl = "<?php echo esc_url( home_url( '/buy-now/' ) ); ?>?plan_id=" + planId;
                document.cookie = "qr_buy_plan_id=" + planId + "; path=/; max-age=3600";
                document.cookie = "qr_redirect_to=" + encodeURIComponent(returnUrl) + "; path=/; max-age=3600";
                window.location.href = "<?php echo esc_url( home_url( '/customer-login/' ) ); ?>?redirect_to=" + encodeURIComponent(returnUrl);
                return;
            }

            // USER IS LOGGED IN -> Proceed with Checkout & Order Review
            state.selectedPlan = {
                planId: planId,
                planName: $btn.data('plan-name'),
                price: parseFloat($btn.data('price')),
                bundleQty: parseInt($btn.data('bundle-qty')),
                duration: parseInt($btn.data('duration'))
            };

            $('#checkout-modal').css('display', 'flex');
            renderReviewStep();
        });

        // Trigger Login button in header -> Redirects to login page
        $('#btn-trigger-login').on('click', function(e) {
            e.preventDefault();
            var returnUrl = "<?php echo esc_url( home_url( '/buy-now/' ) ); ?>";
            window.location.href = "<?php echo esc_url( home_url( '/customer-login/' ) ); ?>?redirect_to=" + encodeURIComponent(returnUrl);
        });

        // Close Modal
        $('#btn-close-modal').on('click', function() {
            $('#checkout-modal').hide();
        });

        $(window).on('click', function(e) {
            if ($(e.target).is('#checkout-modal')) {
                $('#checkout-modal').hide();
            }
        });

        // Auto-open Checkout if Returning Logged-In from Login/Signup with plan_id
        var urlParams = new URLSearchParams(window.location.search);
        var autoPlanId = urlParams.get('plan_id');
        if (!autoPlanId) {
            var cookieMatch = document.cookie.match(/(^|;)\s*qr_buy_plan_id=([^;]+)/);
            if (cookieMatch) {
                autoPlanId = cookieMatch[2];
            }
        }

        if (state.isLoggedIn && autoPlanId) {
            document.cookie = "qr_buy_plan_id=; path=/; max-age=0";
            document.cookie = "qr_redirect_to=; path=/; max-age=0";
            var $targetCardBtn = $('.btn-open-checkout[data-plan-id="' + autoPlanId + '"]');
            if ($targetCardBtn.length) {
                setTimeout(function() {
                    $targetCardBtn.trigger('click');
                }, 150);
            }
        }

        // Render Review Step
        function renderReviewStep() {
            if (!state.selectedPlan || !state.currentUser) return;

            $('#summary-plan-name').text(state.selectedPlan.planName);
            $('#summary-bundle-qty').text(state.selectedPlan.bundleQty + ' QR Sticker' + (state.selectedPlan.bundleQty > 1 ? 's Set' : ''));
            $('#summary-duration').text(state.selectedPlan.duration + ' Days Validity');
            $('#summary-customer-name').text(state.currentUser.name);
            $('#summary-customer-email').text(state.currentUser.email);
            $('#summary-customer-phone').text(state.currentUser.phone || 'Verified');
            $('#summary-total-amount').text('₹' + state.selectedPlan.price.toFixed(2));

            showStep('step-review', 'Confirm Your Order');
        }

        // Proceed to Payment -> Creates Order
        $('#btn-initiate-payment').on('click', function() {
            var $btn = $(this);
            $btn.prop('disabled', true).html('<span class="spinner-loader"></span> Initializing Order...');

            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'qr_create_store_order',
                    security: storeNonce,
                    plan_id: state.selectedPlan.planId
                },
                success: function(res) {
                    $btn.prop('disabled', false).html('<span>Proceed to Payment Gateway →</span>');
                    if (res.success) {
                        state.currentOrder = res.data;
                        $('#pg-amount-display').text('₹' + parseFloat(res.data.total_amount).toFixed(2));
                        $('#pg-order-display').text(res.data.order_number);
                        showStep('step-pg', 'Complete Payment');
                    } else {
                        showAlert(res.data.message || 'Order creation failed.', 'error');
                    }
                },
                error: function() {
                    $btn.prop('disabled', false).html('<span>Proceed to Payment Gateway →</span>');
                    showAlert('Server communication error. Please try again.', 'error');
                }
            });
        });

        // Payment Method Selector
        $('.pg-method-btn').on('click', function() {
            $('.pg-method-btn').removeClass('selected');
            $(this).addClass('selected');
            var method = $(this).data('method');
            state.paymentMethod = method;

            $('#pg-upi-view, #pg-card-view, #pg-nb-view').hide();
            if (method === 'UPI QR') {
                $('#pg-upi-view').show();
            } else if (method === 'Cards') {
                $('#pg-card-view').show();
            } else if (method === 'Net Banking') {
                $('#pg-nb-view').show();
            }
        });

        // Simulate Success Payment
        $('#btn-simulate-success').on('click', function() {
            var $btn = $(this);
            $btn.prop('disabled', true).html('<span class="spinner-loader"></span> Authorizing Payment...');
            $('#btn-simulate-fail').prop('disabled', true);

            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'qr_simulate_process_payment',
                    security: storeNonce,
                    order_number: state.currentOrder.order_number,
                    action_type: 'success',
                    payment_method: state.paymentMethod
                },
                success: function(res) {
                    if (res.success) {
                        showStep('step-processing', 'Payment Approved!');
                        setTimeout(function() {
                            window.location.href = res.data.redirect_url;
                        }, 1200);
                    } else {
                        $btn.prop('disabled', false).html('<span>🟢 Simulate Successful Payment (Approve)</span>');
                        $('#btn-simulate-fail').prop('disabled', false);
                        showAlert(res.data.message || 'Payment processing failed.', 'error');
                    }
                },
                error: function() {
                    $btn.prop('disabled', false).html('<span>🟢 Simulate Successful Payment (Approve)</span>');
                    $('#btn-simulate-fail').prop('disabled', false);
                    showAlert('Network error while processing payment.', 'error');
                }
            });
        });

        // Simulate Failed Payment
        $('#btn-simulate-fail').on('click', function() {
            var $btn = $(this);
            $btn.prop('disabled', true).html('<span class="spinner-loader"></span> Processing Failure...');

            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'qr_simulate_process_payment',
                    security: storeNonce,
                    order_number: state.currentOrder.order_number,
                    action_type: 'failed',
                    payment_method: state.paymentMethod
                },
                success: function(res) {
                    $btn.prop('disabled', false).html('<span>🔴 Simulate Failed / Cancelled Payment</span>');
                    showAlert('Simulation Result: Payment was cancelled or declined. You can retry with another method.', 'error');
                },
                error: function() {
                    $btn.prop('disabled', false).html('<span>🔴 Simulate Failed / Cancelled Payment</span>');
                    showAlert('Simulation completed.', 'error');
                }
            });
        });
    });
    </script>
</body>
</html>
