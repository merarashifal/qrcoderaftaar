<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Registration — QR Project</title>
    <?php wp_head(); ?>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: #f4f6f9;
            margin: 0;
            padding: 40px 15px;
            color: #333;
        }
        .qr-auth-card {
            max-width: 480px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            padding: 35px 30px;
        }
        .qr-auth-header {
            text-align: center;
            margin-bottom: 25px;
        }
        .qr-auth-header h2 {
            margin: 0 0 8px 0;
            color: #007cba;
            font-size: 24px;
        }
        .qr-auth-header p {
            margin: 0;
            color: #666;
            font-size: 14px;
        }
        .form-group {
            margin-bottom: 18px;
        }
        .form-group label {
            display: block;
            font-weight: 600;
            margin-bottom: 6px;
            font-size: 14px;
        }
        .form-group input {
            width: 100%;
            padding: 11px 12px;
            border: 1px solid #ccc;
            border-radius: 5px;
            font-size: 14px;
            box-sizing: border-box;
        }
        .form-group input:focus {
            border-color: #007cba;
            outline: none;
            box-shadow: 0 0 0 2px rgba(0,124,186,0.2);
        }
        .btn-submit {
            width: 100%;
            background: #007cba;
            color: #fff;
            border: none;
            padding: 13px;
            font-size: 15px;
            font-weight: 600;
            border-radius: 5px;
            cursor: pointer;
            transition: background 0.2s;
        }
        .btn-submit:hover {
            background: #005a87;
        }
        .qr-auth-footer {
            text-align: center;
            margin-top: 20px;
            font-size: 14px;
        }
        .qr-auth-footer a {
            color: #007cba;
            text-decoration: none;
            font-weight: 600;
        }

        /* Modal Styles */
        .otp-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.6);
            z-index: 99999;
            align-items: center;
            justify-content: center;
        }
        .otp-modal-content {
            background: #fff;
            width: 90%;
            max-width: 440px;
            border-radius: 8px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.2);
            position: relative;
        }
        .otp-banner {
            background: #e7f3fe;
            border: 1px solid #b6d4fe;
            border-radius: 6px;
            padding: 12px 15px;
            margin-bottom: 20px;
        }
        .otp-code-box {
            font-family: monospace;
            font-size: 20px;
            font-weight: bold;
            letter-spacing: 3px;
            color: #0d6efd;
        }
    </style>
</head>
<body>

<div class="qr-auth-card">
    <div class="qr-auth-header">
        <h2>Customer Registration</h2>
        <p>Create your new end-customer account</p>
    </div>

    <form id="qr-customer-reg-form">
        <div class="form-group">
            <label for="reg_name">Full Name <span style="color:red;">*</span></label>
            <input type="text" id="reg_name" name="name" required placeholder="Enter your full name">
        </div>

        <div class="form-group">
            <label for="reg_email">Email ID <span style="color:red;">*</span></label>
            <input type="email" id="reg_email" name="email" required placeholder="name@example.com">
        </div>

        <div class="form-group">
            <label for="reg_password">Password <span style="color:red;">*</span></label>
            <input type="password" id="reg_password" name="password" required placeholder="Create a strong password">
        </div>

        <div class="form-group">
            <label for="reg_mobile">Primary Mobile Number <span style="color:red;">*</span></label>
            <input type="tel" id="reg_mobile" name="mobile" required placeholder="10-digit primary mobile">
        </div>

        <div class="form-group">
            <label for="reg_alt_mobile">Alternate Mobile Number</label>
            <input type="tel" id="reg_alt_mobile" name="alt_mobile" placeholder="Optional alternate mobile">
        </div>

        <button type="submit" class="btn-submit" id="btn-request-otp">Submit & Request OTPs</button>
    </form>

    <div class="qr-auth-footer">
        Already have an account? <a href="<?php echo esc_url( home_url( '/customer-login/' ) ); ?>">Login here</a>
    </div>
</div>

<!-- OTP Verification Modal -->
<div class="otp-modal" id="otp-modal">
    <div class="otp-modal-content">
        <h3 style="margin-top:0; color:#007cba;">🔐 OTP Verification</h3>
        <p style="font-size:13px; color:#555;">Since an SMS/Email gateway is not attached, the generated OTPs are displayed below for instant testing:</p>

        <div class="otp-banner">
            <div><strong>Email OTP:</strong> <span class="otp-code-box" id="disp-email-otp">------</span></div>
            <div style="margin-top:8px;"><strong>Mobile OTP:</strong> <span class="otp-code-box" id="disp-mobile-otp">------</span></div>
        </div>

        <form id="qr-otp-verify-form">
            <input type="hidden" id="otp_token" name="otp_token">

            <div class="form-group">
                <label for="input_email_otp">Enter Email OTP <span style="color:red;">*</span></label>
                <input type="text" id="input_email_otp" name="input_email_otp" maxlength="6" required placeholder="Enter 6-digit Email OTP">
            </div>

            <div class="form-group">
                <label for="input_mobile_otp">Enter Primary Mobile OTP <span style="color:red;">*</span></label>
                <input type="text" id="input_mobile_otp" name="input_mobile_otp" maxlength="6" required placeholder="Enter 6-digit Mobile OTP">
            </div>

            <button type="submit" class="btn-submit" id="btn-verify-otp">Verify OTPs & Complete Registration</button>
        </form>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
var qrCustomerAuth = {
    ajaxurl: "<?php echo admin_url('admin-ajax.php'); ?>",
    nonce: "<?php echo wp_create_nonce('qr_customer_nonce'); ?>"
};

jQuery(document).ready(function($) {
    $("#qr-customer-reg-form").on("submit", function(e) {
        e.preventDefault();
        var $btn = $("#btn-request-otp");
        $btn.prop("disabled", true).text("Generating OTPs...");

        var formData = $(this).serialize() + "&action=qr_request_registration_otp&security=" + qrCustomerAuth.nonce;

        $.post(qrCustomerAuth.ajaxurl, formData, function(res) {
            $btn.prop("disabled", false).text("Submit & Request OTPs");
            if (res.success) {
                $("#otp_token").val(res.data.otp_token);
                $("#disp-email-otp").text(res.data.email_otp);
                $("#disp-mobile-otp").text(res.data.mobile_otp);
                $("#otp-modal").css("display", "flex");
            } else {
                alert(res.data.message || "An error occurred.");
            }
        }).fail(function() {
            $btn.prop("disabled", false).text("Submit & Request OTPs");
            alert("Server connection error.");
        });
    });

    $("#qr-otp-verify-form").on("submit", function(e) {
        e.preventDefault();
        var $btn = $("#btn-verify-otp");
        $btn.prop("disabled", true).text("Verifying...");

        var formData = $(this).serialize() + "&action=qr_verify_and_register_customer&security=" + qrCustomerAuth.nonce;

        $.post(qrCustomerAuth.ajaxurl, formData, function(res) {
            $btn.prop("disabled", false).text("Verify OTPs & Complete Registration");
            if (res.success) {
                alert(res.data.message);
                window.location.href = res.data.redirect_url;
            } else {
                alert(res.data.message || "Invalid OTP entered.");
            }
        }).fail(function() {
            $btn.prop("disabled", false).text("Verify OTPs & Complete Registration");
            alert("Server connection error.");
        });
    });
});
</script>

<?php wp_footer(); ?>
</body>
</html>
