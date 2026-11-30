<?php
show_admin_bar( false );
if ( ! is_user_logged_in() ) {
    $bundle_code = isset( $_GET['bundle_id'] ) ? sanitize_text_field( $_GET['bundle_id'] ) : ( isset( $_GET['qr_id'] ) ? sanitize_text_field( $_GET['qr_id'] ) : '' );
    wp_redirect( home_url( '/customer-login/?qr_id=' . $bundle_code ) );
    exit;
}

$user = wp_get_current_user();
$bundle_code = isset( $_GET['bundle_id'] ) ? sanitize_text_field( $_GET['bundle_id'] ) : ( isset( $_GET['qr_id'] ) ? sanitize_text_field( $_GET['qr_id'] ) : '' );

if ( empty( $bundle_code ) && isset( $_COOKIE['scanned_qr'] ) ) {
    $bundle_code = sanitize_text_field( $_COOKIE['scanned_qr'] );
}

global $wpdb;
$table_qrcodes = $wpdb->prefix . 'qrcodes';
$table_plans   = $wpdb->prefix . 'plans';

$bundle = null;
if ( ! empty( $bundle_code ) ) {
    $sql = $wpdb->prepare(
        "SELECT q.*, p.plan_name, p.duration_days, p.bundle_quantity 
         FROM {$table_qrcodes} q 
         LEFT JOIN {$table_plans} p ON q.plan_id = p.plan_id 
         WHERE q.unique_code = %s AND q.is_bundle = 1",
        $bundle_code
    );
    $bundle = $wpdb->get_row( $sql );
}

$mobile = get_user_meta( $user->ID, 'qr_primary_mobile', true );
$masked_mobile = '';
if ( ! empty( $mobile ) ) {
    $len = strlen( $mobile );
    $masked_mobile = ( $len > 4 ) ? substr( $mobile, 0, 2 ) . str_repeat( '*', $len - 4 ) . substr( $mobile, -2 ) : $mobile;
}
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activate Bundle Pack — QR Project</title>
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
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: #f4f6f9;
            margin: 0;
            padding: 40px 15px;
            color: #212529;
        }
        .bundle-card {
            max-width: 580px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            padding: 35px 30px;
        }
        .bundle-header {
            text-align: center;
            margin-bottom: 25px;
        }
        .bundle-header h2 {
            margin: 0 0 8px 0;
            color: #007cba;
            font-size: 24px;
        }
        .bundle-header p {
            margin: 0;
            color: #666;
            font-size: 14px;
        }
        .bundle-details-box {
            background: #e7f3fe;
            border: 1px solid #b6d4fe;
            border-radius: 6px;
            padding: 15px 20px;
            margin-bottom: 25px;
        }
        .bundle-details-box div {
            margin-bottom: 8px;
            font-size: 14px;
        }
        .bundle-details-box div:last-child {
            margin-bottom: 0;
        }
        .bundle-tag {
            font-family: monospace;
            font-size: 18px;
            font-weight: bold;
            color: #0d6efd;
        }
        .otp-section {
            background: #fdfdfe;
            border: 1px solid #dee2e6;
            border-radius: 6px;
            padding: 20px;
            text-align: center;
        }
        .otp-input-field {
            font-size: 26px;
            font-family: monospace;
            letter-spacing: 10px;
            text-align: center;
            width: 240px;
            padding: 10px;
            border: 2px solid #007cba;
            border-radius: 6px;
            margin: 15px auto;
            display: block;
            background: #fff;
            color: #212529;
        }
        .btn-submit {
            width: 100%;
            background: #198754;
            color: #fff;
            border: none;
            padding: 14px;
            font-size: 16px;
            font-weight: 600;
            border-radius: 5px;
            cursor: pointer;
            transition: background 0.2s;
            margin-top: 15px;
        }
        .btn-submit:hover {
            background: #157347;
        }
        .btn-resend {
            background: none;
            border: none;
            color: #0d6efd;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
            text-decoration: underline;
            margin-top: 10px;
        }
        .alert-error {
            background: #f8d7da;
            color: #842029;
            border: 1px solid #f5c2c7;
            padding: 15px;
            border-radius: 6px;
            text-align: center;
        }
        .alert-notice {
            background: #d1e7dd;
            color: #0f5132;
            border: 1px solid #badbcc;
            padding: 12px 15px;
            border-radius: 6px;
            margin-bottom: 15px;
            font-size: 13px;
        }
    </style>
</head>
<body>

<div class="bundle-card">
    <div class="bundle-header">
        <h2>📦 Activate Bundle Pack</h2>
        <p>Verify your registered mobile number via OTP to activate this pack</p>
    </div>

    <?php if ( ! $bundle ) : ?>
        <div class="alert-error">
            <strong>Invalid or Missing Bundle QR Code!</strong><br>
            Please scan a valid Master Bundle QR code to proceed.
            <div style="margin-top:15px;">
                <a href="<?php echo esc_url( home_url( '/customer-portal/' ) ); ?>" style="color:#842029; font-weight:bold;">Go to Portal Dashboard</a>
            </div>
        </div>
    <?php elseif ( ! empty( $bundle->client_id ) && get_user_meta( $user->ID, 'qr_client_suspended_' . $bundle->client_id, true ) ) : 
        $client_user = get_userdata( $bundle->client_id );
        $client_name = $client_user ? $client_user->display_name : 'the issuing business';
    ?>
        <div class="alert-error" style="background:#fee2e2; color:#991b1b; border-color:#fecaca; padding:25px 20px;">
            <h3 style="margin-top:0; color:#dc2626;">🚫 Account Suspended by <?php echo esc_html( $client_name ); ?></h3>
            <p style="font-size:14px; line-height:1.6; margin:10px 0;">
                Your customer account has been suspended by <strong><?php echo esc_html( $client_name ); ?></strong>. You do not have permissions to register or activate bundle packs issued by this business.
            </p>
            <p style="font-size:13px; color:#7f1d1d; margin:10px 0;">
                Please contact <?php echo esc_html( $client_name ); ?> directly for support or resolution.
            </p>
            <div style="margin-top:18px;">
                <a href="<?php echo esc_url( home_url( '/customer-portal/' ) ); ?>" class="btn-submit" style="display:inline-block; width:auto; text-decoration:none; padding:10px 20px; background:#dc2626 !important;">Back to Customer Portal</a>
            </div>
        </div>
    <?php elseif ( $bundle->status === 'activated' ) : ?>
        <div class="alert-error" style="background:#d1e7dd; color:#0f5132; border-color:#badbcc;">
            <h3>✓ Bundle Pack Already Activated</h3>
            <p>This Bundle Pack (<strong><?php echo esc_html( $bundle->unique_code ); ?></strong>) is already activated and linked to your account.</p>
            <div style="margin-top:15px;">
                <a href="<?php echo esc_url( home_url( '/customer-portal/' ) ); ?>" class="btn-submit" style="display:inline-block; width:auto; text-decoration:none; padding:10px 20px;">Go to My Customer Portal</a>
            </div>
        </div>
    <?php else : ?>
        <div class="bundle-details-box">
            <div><strong>Master Bundle ID:</strong> <span class="bundle-tag"><?php echo esc_html( $bundle->unique_code ); ?></span></div>
            <div><strong>Subscription Plan:</strong> <?php echo esc_html( $bundle->plan_name ); ?></div>
            <div><strong>Pack Size:</strong> <strong><?php echo intval( $bundle->bundle_quantity ); ?></strong> Item QR Codes included</div>
            <div><strong>Plan Validity:</strong> <?php echo esc_html( $bundle->duration_days ); ?> Days</div>
            <div><strong>Registered Mobile:</strong> <?php echo esc_html( $masked_mobile ? $masked_mobile : $mobile ); ?></div>
        </div>

        <div id="otp-status-notice" class="alert-notice" style="display:none;"></div>

        <div class="otp-section">
            <h4 style="margin:0 0 8px 0; color:#333;">Enter 6-Digit Activation OTP</h4>
            <p style="margin:0 0 10px 0; font-size:13px; color:#666;">
                We have sent an activation OTP to your registered primary mobile number.
            </p>

            <form id="bundle-activation-form">
                <input type="hidden" id="bundle_code" value="<?php echo esc_attr( $bundle->unique_code ); ?>">
                <input type="text" id="otp_input" class="otp-input-field" maxlength="6" pattern="\d{6}" placeholder="------" required autofocus>

                <button type="submit" class="btn-submit" id="btn-verify-bundle">✓ Verify OTP & Activate Bundle Pack</button>
            </form>

            <button type="button" class="btn-resend" id="btn-resend-otp">Didn't receive OTP? Resend OTP</button>
        </div>
    <?php endif; ?>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
var qrCustomerAuth = {
    ajaxurl: "<?php echo admin_url('admin-ajax.php'); ?>",
    nonce: "<?php echo wp_create_nonce('qr_customer_nonce'); ?>"
};

function requestBundleOTP() {
    $("#otp-status-notice").html("Sending activation OTP...").show();
    $.post(qrCustomerAuth.ajaxurl, {
        action: "qr_request_bundle_otp",
        security: qrCustomerAuth.nonce
    }, function(res) {
        if (res.success) {
            var msg = "✓ " + res.data.message;
            if (res.data.otp) {
                msg += " <strong>(Demo OTP: " + res.data.otp + ")</strong>";
            }
            $("#otp-status-notice").html(msg).show();
        } else {
            $("#otp-status-notice").html("<span style='color:red;'>⚠️ " + (res.data.message || "Failed to send OTP.") + "</span>").show();
        }
    });
}

jQuery(document).ready(function($) {
    <?php if ( $bundle && $bundle->status !== 'activated' ) : ?>
        // Auto-request OTP on page load
        requestBundleOTP();
    <?php endif; ?>

    $("#btn-resend-otp").on("click", function(e) {
        e.preventDefault();
        requestBundleOTP();
    });

    $("#bundle-activation-form").on("submit", function(e) {
        e.preventDefault();
        var otp = $("#otp_input").val().trim();
        var bundleCode = $("#bundle_code").val();

        if (otp.length !== 6) {
            alert("Please enter a valid 6-digit OTP.");
            return;
        }

        var $btn = $("#btn-verify-bundle");
        $btn.prop("disabled", true).text("Verifying OTP & Activating Pack...");

        $.post(qrCustomerAuth.ajaxurl, {
            action: "qr_verify_bundle_activation_otp",
            security: qrCustomerAuth.nonce,
            bundle_code: bundleCode,
            otp: otp
        }, function(res) {
            $btn.prop("disabled", false).text("✓ Verify OTP & Activate Bundle Pack");
            if (res.success) {
                alert(res.data.message);
                window.location.href = res.data.redirect_url;
            } else {
                alert(res.data.message || "Activation failed. Please check your OTP.");
            }
        }).fail(function() {
            $btn.prop("disabled", false).text("✓ Verify OTP & Activate Bundle Pack");
            alert("Network error during activation.");
        });
    });
});
</script>

<?php wp_footer(); ?>
</body>
</html>
