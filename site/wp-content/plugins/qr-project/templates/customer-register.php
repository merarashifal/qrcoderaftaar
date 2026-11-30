<?php
show_admin_bar( false );
if ( is_user_logged_in() ) {
    $current_user = wp_get_current_user();
    $roles = (array) $current_user->roles;
    if ( in_array( 'qr_client', $roles, true ) && ! in_array( 'administrator', $roles, true ) ) {
        wp_redirect( home_url( '/client-dashboard/' ) );
        exit;
    } else {
        wp_redirect( home_url( '/customer-portal/' ) );
        exit;
    }
}
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Registration — QR Project</title>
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
            --primary: #0284c7;
            --primary-hover: #0369a1;
            --danger: #dc2626;
            --danger-bg: #fef2f2;
            --success: #16a34a;
            --success-bg: #f0fdf4;
            --border: #d1d5db;
            --text-main: #1f2937;
            --text-muted: #6b7280;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: #f1f5f9;
            margin: 0;
            padding: 40px 15px;
            color: var(--text-main);
            line-height: 1.5;
        }

        .qr-auth-card {
            max-width: 490px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 12px;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.08), 0 8px 10px -6px rgba(0, 0, 0, 0.04);
            padding: 35px 32px;
            border: 1px solid #e2e8f0;
        }

        .qr-auth-header {
            text-align: center;
            margin-bottom: 26px;
        }

        .qr-auth-header h2 {
            margin: 0 0 6px 0;
            color: var(--primary);
            font-size: 25px;
            font-weight: 700;
        }

        .qr-auth-header p {
            margin: 0;
            color: var(--text-muted);
            font-size: 14px;
        }

        .form-group {
            margin-bottom: 20px;
            position: relative;
        }

        .form-group label {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: 600;
            margin-bottom: 6px;
            font-size: 13.5px;
            color: #374151;
        }

        .form-group label .req-star {
            color: var(--danger);
            margin-left: 2px;
        }

        .form-group label .label-hint {
            font-weight: 400;
            font-size: 11.5px;
            color: var(--text-muted);
        }

        .input-wrapper {
            position: relative;
        }

        .form-group input {
            width: 100%;
            padding: 11px 14px;
            border: 1.5px solid var(--border);
            border-radius: 7px;
            font-size: 14.5px;
            box-sizing: border-box;
            background: #ffffff;
            color: var(--text-main);
            transition: all 0.18s ease-in-out;
        }

        .form-group input:focus {
            border-color: var(--primary);
            outline: none;
            box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.15);
        }

        /* Validation States */
        .form-group input.is-invalid {
            border-color: var(--danger) !important;
            background-color: var(--danger-bg);
            box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.12) !important;
        }

        .form-group input.is-valid {
            border-color: var(--success) !important;
            background-color: var(--success-bg);
            box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.12) !important;
        }

        /* Feedback Messages */
        .field-feedback {
            font-size: 12px;
            margin-top: 5px;
            font-weight: 500;
            display: none;
            line-height: 1.4;
        }

        .field-feedback.error {
            display: block;
            color: var(--danger);
        }

        .field-feedback.success {
            display: block;
            color: var(--success);
        }

        .field-feedback.checking {
            display: block;
            color: var(--primary);
        }

        /* Password Rules Checklist */
        .pwd-rules-box {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 5px 10px;
            margin-top: 8px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 8px 10px;
        }

        .pwd-rule-item {
            font-size: 11.5px;
            color: #64748b;
            display: flex;
            align-items: center;
            gap: 5px;
            transition: color 0.15s ease;
        }

        .pwd-rule-item .rule-icon {
            font-size: 12px;
            font-weight: bold;
        }

        .pwd-rule-item.valid {
            color: var(--success);
            font-weight: 600;
        }

        .pwd-rule-item.valid .rule-icon {
            color: var(--success);
        }

        .pwd-rule-item.invalid {
            color: #64748b;
        }

        .pwd-rule-item.invalid .rule-icon {
            color: #94a3b8;
        }

        /* Submit Button */
        .btn-submit {
            width: 100%;
            background: var(--primary);
            color: #fff;
            border: none;
            padding: 13px;
            font-size: 15px;
            font-weight: 600;
            border-radius: 7px;
            cursor: pointer;
            transition: background 0.2s, transform 0.1s;
            margin-top: 10px;
        }

        .btn-submit:hover:not(:disabled) {
            background: var(--primary-hover);
        }

        .btn-submit:disabled {
            background: #94a3b8;
            cursor: not-allowed;
        }

        .form-general-alert {
            display: none;
            padding: 10px 14px;
            border-radius: 6px;
            font-size: 13px;
            margin-bottom: 18px;
            border: 1px solid transparent;
        }

        .form-general-alert.error {
            display: block;
            background: var(--danger-bg);
            border-color: #fecaca;
            color: var(--danger);
        }

        .qr-auth-footer {
            text-align: center;
            margin-top: 22px;
            font-size: 13.5px;
            color: var(--text-muted);
        }

        .qr-auth-footer a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
        }

        .qr-auth-footer a:hover {
            text-decoration: underline;
        }

        /* Modal Styles */
        .otp-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(15, 23, 42, 0.65);
            backdrop-filter: blur(2px);
            z-index: 99999;
            align-items: center;
            justify-content: center;
        }

        .otp-modal-content {
            background: #fff;
            width: 90%;
            max-width: 440px;
            border-radius: 12px;
            padding: 28px 25px;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.2);
            position: relative;
        }

        .otp-banner {
            background: #e0f2fe;
            border: 1px solid #bae6fd;
            border-radius: 8px;
            padding: 14px 16px;
            margin-bottom: 20px;
        }

        .otp-code-box {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 20px;
            font-weight: bold;
            letter-spacing: 3px;
            color: #0369a1;
        }
    </style>
</head>
<body>

<?php
$redirect_to = isset( $_GET['redirect_to'] ) ? esc_url_raw( $_GET['redirect_to'] ) : '';
if ( empty( $redirect_to ) && isset( $_COOKIE['qr_redirect_to'] ) ) {
    $redirect_to = esc_url_raw( $_COOKIE['qr_redirect_to'] );
}
?>
<div class="qr-auth-card">
    <div class="qr-auth-header">
        <h2>Customer Registration</h2>
        <p>Create your new end-customer account</p>
    </div>

    <?php if ( ! empty( $redirect_to ) && strpos( $redirect_to, 'buy-now' ) !== false ) : ?>
        <div style="background:#eff6ff; border:1px solid #bfdbfe; color:#1d4ed8; padding:12px 14px; border-radius:6px; font-size:13px; margin-bottom:18px; line-height:1.4;">
            🛒 <strong>Ordering a QR Code:</strong> Register your customer account below. Once verified, you will be returned directly to complete your purchase!
        </div>
    <?php endif; ?>

    <div class="form-general-alert" id="general-alert"></div>

    <form id="qr-customer-reg-form" novalidate>
        <?php if ( ! empty( $redirect_to ) ) : ?>
            <input type="hidden" name="redirect_to" value="<?php echo esc_attr( $redirect_to ); ?>">
        <?php endif; ?>
        <!-- 1. Full Name -->
        <div class="form-group">
            <label for="reg_name">
                <span>Full Name <span class="req-star">*</span></span>
                <span class="label-hint">Letters & spaces only (min. 3)</span>
            </label>
            <div class="input-wrapper">
                <input type="text" id="reg_name" name="name" autocomplete="name" required placeholder="e.g. Rahul Sharma">
            </div>
            <div class="field-feedback" id="feedback_reg_name"></div>
        </div>

        <!-- 2. Email ID -->
        <div class="form-group">
            <label for="reg_email">
                <span>Email ID <span class="req-star">*</span></span>
                <span class="label-hint">Must be an active, valid mailbox</span>
            </label>
            <div class="input-wrapper">
                <input type="email" id="reg_email" name="email" autocomplete="email" required placeholder="name@example.com">
            </div>
            <div class="field-feedback" id="feedback_reg_email"></div>
        </div>

        <!-- 3. Password -->
        <div class="form-group">
            <label for="reg_password">
                <span>Password <span class="req-star">*</span></span>
                <span class="label-hint">Min 6 chars with mix</span>
            </label>
            <div class="input-wrapper">
                <input type="password" id="reg_password" name="password" autocomplete="new-password" required placeholder="Create a strong password">
            </div>
            <div class="field-feedback" id="feedback_reg_password"></div>
            
            <!-- Real-time Password Requirements Checklist -->
            <div class="pwd-rules-box" id="pwd-rules-box">
                <div class="pwd-rule-item invalid" id="rule-len">
                    <span class="rule-icon">○</span>
                    <span>6+ characters</span>
                </div>
                <div class="pwd-rule-item invalid" id="rule-upper">
                    <span class="rule-icon">○</span>
                    <span>1 uppercase letter (A-Z)</span>
                </div>
                <div class="pwd-rule-item invalid" id="rule-num">
                    <span class="rule-icon">○</span>
                    <span>1 numeric digit (0-9)</span>
                </div>
                <div class="pwd-rule-item invalid" id="rule-special">
                    <span class="rule-icon">○</span>
                    <span>1 special char (!@#$...)</span>
                </div>
            </div>
        </div>

        <!-- 4. Primary Mobile Number -->
        <div class="form-group">
            <label for="reg_mobile">
                <span>Primary Mobile Number <span class="req-star">*</span></span>
                <span class="label-hint">10 digits starting with 5-9</span>
            </label>
            <div class="input-wrapper">
                <input type="tel" id="reg_mobile" name="mobile" maxlength="10" inputmode="numeric" autocomplete="tel" required placeholder="10-digit primary mobile">
            </div>
            <div class="field-feedback" id="feedback_reg_mobile"></div>
        </div>

        <!-- 5. Alternate Mobile Number (Optional) -->
        <div class="form-group">
            <label for="reg_alt_mobile">
                <span>Alternate Mobile Number</span>
                <span class="label-hint">Optional (different 10 digits)</span>
            </label>
            <div class="input-wrapper">
                <input type="tel" id="reg_alt_mobile" name="alt_mobile" maxlength="10" inputmode="numeric" placeholder="Optional alternate mobile">
            </div>
            <div class="field-feedback" id="feedback_reg_alt_mobile"></div>
        </div>

        <button type="submit" class="btn-submit" id="btn-request-otp">Submit & Request OTPs</button>
    </form>

    <div class="qr-auth-footer">
        Already have an account? <a href="<?php echo esc_url( ! empty( $redirect_to ) ? add_query_arg( 'redirect_to', urlencode( $redirect_to ), home_url( '/customer-login/' ) ) : home_url( '/customer-login/' ) ); ?>">Login here</a>
    </div>
</div>

<!-- OTP Verification Modal -->
<div class="otp-modal" id="otp-modal">
    <div class="otp-modal-content">
        <h3 style="margin-top:0; color:#0284c7; font-size:20px;">🔐 OTP Verification</h3>
        <p style="font-size:13px; color:#555;">Since an SMS/Email gateway is not attached, the generated OTPs are displayed below for instant testing:</p>

        <div class="otp-banner">
            <div><strong>Email OTP:</strong> <span class="otp-code-box" id="disp-email-otp">------</span></div>
            <div style="margin-top:8px;"><strong>Mobile OTP:</strong> <span class="otp-code-box" id="disp-mobile-otp">------</span></div>
        </div>

        <form id="qr-otp-verify-form">
            <input type="hidden" id="otp_token" name="otp_token">
            <?php if ( ! empty( $redirect_to ) ) : ?>
                <input type="hidden" name="redirect_to" value="<?php echo esc_attr( $redirect_to ); ?>">
            <?php endif; ?>

            <div class="form-group">
                <label for="input_email_otp">Enter Email OTP <span style="color:red;">*</span></label>
                <input type="text" id="input_email_otp" name="input_email_otp" maxlength="6" inputmode="numeric" required placeholder="Enter 6-digit Email OTP">
            </div>

            <div class="form-group">
                <label for="input_mobile_otp">Enter Primary Mobile OTP <span style="color:red;">*</span></label>
                <input type="text" id="input_mobile_otp" name="input_mobile_otp" maxlength="6" inputmode="numeric" required placeholder="Enter 6-digit Mobile OTP">
            </div>

            <button type="submit" class="btn-submit" id="btn-verify-otp">Verify OTPs & Complete Registration</button>
        </form>

        <!-- STEP 2: POST-REGISTRATION 6-DIGIT PIN ONBOARDING -->
        <div id="pin-setup-step" style="display:none;">
            <div style="text-align:center; margin-bottom:18px;">
                <h4 style="margin:0 0 6px 0; color:#0284c7; font-size:20px; font-weight:700;">🎉 Account Verified!</h4>
                <p style="margin:0; font-size:13.5px; color:#64748b; line-height:1.4;">Now create a secret 6-digit PIN for instant, 1-click login using your mobile number in the future.</p>
            </div>

            <div id="onboarding-pin-alert" class="form-general-alert"></div>

            <form id="qr-onboarding-pin-form">
                <div class="form-group">
                    <label for="onboarding_pin">Create 6-Digit Secret PIN <span class="req-star">*</span></label>
                    <div class="input-wrapper">
                        <input type="password" id="onboarding_pin" name="pin" maxlength="6" inputmode="numeric" required placeholder="6 numeric digits (0-9)">
                    </div>
                </div>
                <div class="form-group">
                    <label for="onboarding_confirm_pin">Confirm 6-Digit PIN <span class="req-star">*</span></label>
                    <div class="input-wrapper">
                        <input type="password" id="onboarding_confirm_pin" name="confirm_pin" maxlength="6" inputmode="numeric" required placeholder="Re-enter 6 digits">
                    </div>
                </div>
                <button type="submit" class="btn-submit" id="btn-save-onboarding-pin">🚀 Save PIN & Proceed to Portal</button>
                <div style="text-align:center; margin-top:14px;">
                    <a href="javascript:void(0);" id="btn-skip-pin" style="color:#64748b; font-size:13px; text-decoration:none;">Skip for now &rarr;</a>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
var qrCustomerAuth = {
    ajaxurl: "<?php echo admin_url('admin-ajax.php'); ?>",
    nonce: "<?php echo wp_create_nonce('qr_customer_nonce'); ?>"
};

jQuery(document).ready(function($) {

    // Status map tracking field validation states
    var fieldStatus = {
        name: false,
        email: false,
        password: false,
        mobile: false,
        alt_mobile: true // Optional by default
    };

    // Helper: Show Feedback Message
    function setFeedback($input, $feedback, type, message) {
        $feedback.removeClass('error success checking').empty();
        $input.removeClass('is-invalid is-valid');

        if (type === 'error') {
            $input.addClass('is-invalid');
            $feedback.addClass('error').html('⚠️ ' + message);
        } else if (type === 'success') {
            $input.addClass('is-valid');
            $feedback.addClass('success').html('✓ ' + message);
        } else if (type === 'checking') {
            $feedback.addClass('checking').html('⏳ ' + message);
        }
    }

    // Helper: Clear Feedback Message
    function clearFeedback($input, $feedback) {
        $input.removeClass('is-invalid is-valid');
        $feedback.removeClass('error success checking').empty();
    }

    // ==========================================
    // 1. FULL NAME VALIDATION
    // ==========================================
    function validateName() {
        var $input = $("#reg_name");
        var $fb = $("#feedback_reg_name");
        var val = $.trim($input.val());

        if (val.length === 0) {
            setFeedback($input, $fb, 'error', 'Full Name is required.');
            fieldStatus.name = false;
            return false;
        }

        // Rule: Numeric value not allowed
        if (/\d/.test(val)) {
            setFeedback($input, $fb, 'error', 'Numeric numbers/digits are not allowed in Full Name.');
            fieldStatus.name = false;
            return false;
        }

        // Rule: At least 3 alphabetic letters required
        var lettersOnly = val.replace(/[^a-zA-Z]/g, '');
        if (lettersOnly.length < 3) {
            setFeedback($input, $fb, 'error', 'Full Name must contain at least 3 alphabetic letters.');
            fieldStatus.name = false;
            return false;
        }

        // Rule: Only letters, spaces, standard dots/hyphens allowed (special chars not allowed)
        if (!/^[a-zA-Z\s.\'-]+$/.test(val)) {
            setFeedback($input, $fb, 'error', 'Special characters are not allowed. Only alphabets and spaces are permitted.');
            fieldStatus.name = false;
            return false;
        }

        setFeedback($input, $fb, 'success', 'Full Name looks good.');
        fieldStatus.name = true;
        return true;
    }

    $("#reg_name").on("blur", function() {
        validateName();
    });

    $("#reg_name").on("input", function() {
        if ($(this).hasClass('is-invalid')) {
            validateName();
        }
    });

    // ==========================================
    // 2. EMAIL ID & JUNK FILTER VALIDATION
    // ==========================================
    var emailAjaxTimer = null;

    function validateEmailClient() {
        var $input = $("#reg_email");
        var $fb = $("#feedback_reg_email");
        var val = $.trim($input.val());

        if (val.length === 0) {
            setFeedback($input, $fb, 'error', 'Email ID is required.');
            fieldStatus.email = false;
            return false;
        }

        // Standard RFC email structure regex
        var emailRegex = /^[a-zA-Z0-9.!#$%&'*+/=?^_`{|}~-]+@[a-zA-Z0-9](?:[a-zA-Z0-9-]{0,61}[a-zA-Z0-9])?(?:\.[a-zA-Z0-9](?:[a-zA-Z0-9-]{0,61}[a-zA-Z0-9])?)+$/;
        if (!emailRegex.test(val)) {
            setFeedback($input, $fb, 'error', 'Please enter a valid email address format (e.g. name@example.com).');
            fieldStatus.email = false;
            return false;
        }

        var parts = val.split('@');
        if (parts.length !== 2) {
            setFeedback($input, $fb, 'error', 'Invalid email address structure.');
            fieldStatus.email = false;
            return false;
        }

        var local = parts[0].toLowerCase();
        var domain = parts[1].toLowerCase();

        if (local.length < 3) {
            setFeedback($input, $fb, 'error', 'Email username must be at least 3 characters.');
            fieldStatus.email = false;
            return false;
        }

        // Rule: Junk email / keyboard-mash detector (e.g. dfkbf -> 5+ consecutive consonants)
        if (/[bcdfghjklmnpqrstvwxyz]{5,}/i.test(local)) {
            setFeedback($input, $fb, 'error', "The username '" + local + "' appears to be invalid or random junk characters.");
            fieldStatus.email = false;
            return false;
        }

        // Known dummy / placeholder prefixes
        var junkPrefixes = ['test', 'temp', 'dummy', 'fake', 'asdf', 'qwer', 'zxcv', '123456', 'noreply', 'sample', 'dfkbf'];
        if (junkPrefixes.indexOf(local) !== -1) {
            setFeedback($input, $fb, 'error', "The email username '" + local + "' is recognized as a placeholder/junk name.");
            fieldStatus.email = false;
            return false;
        }

        // Known disposable / burner email domains
        var disposableDomains = [
            'mailinator.com', 'tempmail.com', 'guerrillamail.com', 'yopmail.com', '10minutemail.com',
            'throwawaymail.com', 'trashmail.com', 'sharklasers.com', 'dispostable.com', 'getnada.com',
            'fakeinbox.com', 'mytemp.email', 'mohmal.com', 'crazymailing.com', 'generator.email',
            'temp-mail.org', 'burnermail.io', 'dropmail.me', 'fakemailgenerator.com', 'tempail.com',
            'disposablemail.com', 'trashmail.net', 'mytempemail.com', 'maildrop.cc', 'inboxkitten.com'
        ];
        if (disposableDomains.indexOf(domain) !== -1) {
            setFeedback($input, $fb, 'error', "Disposable or temporary email domains (@" + domain + ") are not allowed.");
            fieldStatus.email = false;
            return false;
        }

        if (!/\.[a-z]{2,}$/i.test(domain)) {
            setFeedback($input, $fb, 'error', 'Email domain extension must be at least 2 letters (e.g. .com, .in).');
            fieldStatus.email = false;
            return false;
        }

        return true;
    }

    function checkEmailOnServer() {
        var $input = $("#reg_email");
        var $fb = $("#feedback_reg_email");
        var val = $.trim($input.val());

        if (!validateEmailClient()) {
            return;
        }

        setFeedback($input, $fb, 'checking', 'Verifying email domain and mailbox availability...');

        $.post(qrCustomerAuth.ajaxurl, {
            action: 'qr_validate_customer_field',
            security: qrCustomerAuth.nonce,
            field: 'email',
            value: val
        }, function(res) {
            // Check if user changed input while request was in-flight
            if ($.trim($("#reg_email").val()) !== val) return;

            if (res.success) {
                setFeedback($input, $fb, 'success', res.data.message || 'Email address is valid and available.');
                fieldStatus.email = true;
            } else {
                setFeedback($input, $fb, 'error', res.data.message || 'Invalid email address.');
                fieldStatus.email = false;
            }
        }).fail(function() {
            setFeedback($input, $fb, 'error', 'Network error checking email. Please try again.');
            fieldStatus.email = false;
        });
    }

    $("#reg_email").on("blur", function() {
        checkEmailOnServer();
    });

    $("#reg_email").on("input", function() {
        if ($(this).hasClass('is-invalid')) {
            clearTimeout(emailAjaxTimer);
            emailAjaxTimer = setTimeout(function() {
                checkEmailOnServer();
            }, 600);
        }
    });

    // ==========================================
    // 3. PASSWORD STRENGTH VALIDATION
    // ==========================================
    function evaluatePasswordRules(val) {
        var hasLen = val.length >= 6;
        var hasUpper = /[A-Z]/.test(val);
        var hasNum = /\d/.test(val);
        var hasSpecial = /[!@#$%^&*()_+\-=\[\]{};':"\\|,.<>\/?~`]/.test(val);

        function updateRuleItem(id, isValid) {
            var $item = $(id);
            if (isValid) {
                $item.removeClass('invalid').addClass('valid');
                $item.find('.rule-icon').text('✓');
            } else {
                $item.removeClass('valid').addClass('invalid');
                $item.find('.rule-icon').text('○');
            }
        }

        updateRuleItem('#rule-len', hasLen);
        updateRuleItem('#rule-upper', hasUpper);
        updateRuleItem('#rule-num', hasNum);
        updateRuleItem('#rule-special', hasSpecial);

        return hasLen && hasUpper && hasNum && hasSpecial;
    }

    function validatePassword(showInlineMsg) {
        var $input = $("#reg_password");
        var $fb = $("#feedback_reg_password");
        var val = $input.val();

        var isAllValid = evaluatePasswordRules(val);

        if (!showInlineMsg) return isAllValid;

        if (val.length === 0) {
            setFeedback($input, $fb, 'error', 'Password is required.');
            fieldStatus.password = false;
            return false;
        }

        if (val.length < 6) {
            setFeedback($input, $fb, 'error', 'Password must be at least 6 characters long.');
            fieldStatus.password = false;
            return false;
        }

        if (!/[A-Z]/.test(val)) {
            setFeedback($input, $fb, 'error', 'Password must contain at least one uppercase capital letter (A-Z).');
            fieldStatus.password = false;
            return false;
        }

        if (!/\d/.test(val)) {
            setFeedback($input, $fb, 'error', 'Password must contain at least one numeric digit (0-9).');
            fieldStatus.password = false;
            return false;
        }

        if (!/[!@#$%^&*()_+\-=\[\]{};':"\\|,.<>\/?~`]/.test(val)) {
            setFeedback($input, $fb, 'error', 'Password must contain at least one special character (e.g. !@#$%^&*).');
            fieldStatus.password = false;
            return false;
        }

        setFeedback($input, $fb, 'success', 'Password meets all security criteria.');
        fieldStatus.password = true;
        return true;
    }

    $("#reg_password").on("input", function() {
        var val = $(this).val();
        var isValid = evaluatePasswordRules(val);
        if (isValid) {
            setFeedback($(this), $("#feedback_reg_password"), 'success', 'Password meets all security criteria.');
            fieldStatus.password = true;
        } else if ($(this).hasClass('is-invalid')) {
            validatePassword(true);
        }
    });

    $("#reg_password").on("blur", function() {
        validatePassword(true);
    });

    // ==========================================
    // 4. PRIMARY MOBILE NUMBER VALIDATION
    // ==========================================
    // Strictly restrict input to digits only and max 10 characters
    $("#reg_mobile, #reg_alt_mobile").on("input", function() {
        var cleanVal = this.value.replace(/\D/g, '');
        if (cleanVal.length > 10) {
            cleanVal = cleanVal.slice(0, 10);
        }
        if (this.value !== cleanVal) {
            this.value = cleanVal;
        }
    });

    function validatePrimaryMobile() {
        var $input = $("#reg_mobile");
        var $fb = $("#feedback_reg_mobile");
        var val = $.trim($input.val());

        if (val.length === 0) {
            setFeedback($input, $fb, 'error', 'Primary Mobile Number is required.');
            fieldStatus.mobile = false;
            return false;
        }

        if (!/^\d+$/.test(val)) {
            setFeedback($input, $fb, 'error', 'Mobile number must contain numeric digits only.');
            fieldStatus.mobile = false;
            return false;
        }

        // Rule: Start with 5, 6, 7, 8, 9 only
        if (!/^[5-9]/.test(val)) {
            setFeedback($input, $fb, 'error', 'Mobile number must start with 5, 6, 7, 8, or 9.');
            fieldStatus.mobile = false;
            return false;
        }

        // Rule: Exactly 10 digits
        if (val.length !== 10) {
            setFeedback($input, $fb, 'error', 'Mobile number must be exactly 10 digits (currently ' + val.length + ' digits).');
            fieldStatus.mobile = false;
            return false;
        }

        // Server check for duplicate
        setFeedback($input, $fb, 'checking', 'Checking mobile number availability...');

        $.post(qrCustomerAuth.ajaxurl, {
            action: 'qr_validate_customer_field',
            security: qrCustomerAuth.nonce,
            field: 'mobile',
            value: val
        }, function(res) {
            if ($.trim($("#reg_mobile").val()) !== val) return;

            if (res.success) {
                setFeedback($input, $fb, 'success', res.data.message || 'Mobile number is available.');
                fieldStatus.mobile = true;
            } else {
                setFeedback($input, $fb, 'error', res.data.message || 'Mobile number already registered.');
                fieldStatus.mobile = false;
            }
        }).fail(function() {
            setFeedback($input, $fb, 'error', 'Error validating mobile number.');
            fieldStatus.mobile = false;
        });

        return true;
    }

    $("#reg_mobile").on("blur", function() {
        validatePrimaryMobile();
    });

    $("#reg_mobile").on("input", function() {
        if ($(this).hasClass('is-invalid') && this.value.length === 10) {
            validatePrimaryMobile();
        }
    });

    // ==========================================
    // 5. ALTERNATE MOBILE NUMBER VALIDATION
    // ==========================================
    function validateAltMobile() {
        var $input = $("#reg_alt_mobile");
        var $fb = $("#feedback_reg_alt_mobile");
        var val = $.trim($input.val());
        var primaryVal = $.trim($("#reg_mobile").val());

        if (val.length === 0) {
            clearFeedback($input, $fb);
            fieldStatus.alt_mobile = true;
            return true;
        }

        if (!/^\d+$/.test(val)) {
            setFeedback($input, $fb, 'error', 'Alternate mobile must contain numeric digits only.');
            fieldStatus.alt_mobile = false;
            return false;
        }

        if (!/^[5-9]/.test(val)) {
            setFeedback($input, $fb, 'error', 'Alternate mobile must start with 5, 6, 7, 8, or 9.');
            fieldStatus.alt_mobile = false;
            return false;
        }

        if (val.length !== 10) {
            setFeedback($input, $fb, 'error', 'Alternate mobile must be exactly 10 digits (currently ' + val.length + ' digits).');
            fieldStatus.alt_mobile = false;
            return false;
        }

        if (val === primaryVal) {
            setFeedback($input, $fb, 'error', 'Alternate mobile cannot be the same as Primary mobile number.');
            fieldStatus.alt_mobile = false;
            return false;
        }

        setFeedback($input, $fb, 'success', 'Alternate mobile is valid.');
        fieldStatus.alt_mobile = true;
        return true;
    }

    $("#reg_alt_mobile").on("blur", function() {
        validateAltMobile();
    });

    $("#reg_alt_mobile").on("input", function() {
        if ($(this).hasClass('is-invalid') && (this.value.length === 10 || this.value.length === 0)) {
            validateAltMobile();
        }
    });

    // ==========================================
    // FORM SUBMIT HANDLER
    // ==========================================
    $("#qr-customer-reg-form").on("submit", function(e) {
        e.preventDefault();
        $("#general-alert").removeClass('error').empty().hide();

        // Trigger validation on all fields
        var isNameValid = validateName();
        var isEmailClientValid = validateEmailClient();
        var isPwdValid = validatePassword(true);
        var isMobileFormatValid = /^[5-9]\d{9}$/.test($.trim($("#reg_mobile").val()));
        var isAltValid = validateAltMobile();

        if (!isMobileFormatValid) {
            validatePrimaryMobile();
        }

        // Verify if all statuses are ready
        var hasErrors = false;
        var firstErrorEl = null;

        if (!isNameValid) {
            hasErrors = true;
            firstErrorEl = firstErrorEl || $("#reg_name");
        }
        if (!isEmailClientValid || !fieldStatus.email) {
            hasErrors = true;
            firstErrorEl = firstErrorEl || $("#reg_email");
            if (isEmailClientValid && !fieldStatus.email) {
                checkEmailOnServer();
            }
        }
        if (!isPwdValid) {
            hasErrors = true;
            firstErrorEl = firstErrorEl || $("#reg_password");
        }
        if (!isMobileFormatValid || !fieldStatus.mobile) {
            hasErrors = true;
            firstErrorEl = firstErrorEl || $("#reg_mobile");
        }
        if (!isAltValid) {
            hasErrors = true;
            firstErrorEl = firstErrorEl || $("#reg_alt_mobile");
        }

        if (hasErrors) {
            $("#general-alert").addClass('error').html('⚠️ Please fix the highlighted errors above before proceeding.').fadeIn();
            if (firstErrorEl) {
                firstErrorEl.focus();
            }
            return false;
        }

        var $btn = $("#btn-request-otp");
        $btn.prop("disabled", true).text("Validating & Generating OTPs...");

        var formData = $(this).serialize() + "&action=qr_request_registration_otp&security=" + qrCustomerAuth.nonce;

        $.post(qrCustomerAuth.ajaxurl, formData, function(res) {
            $btn.prop("disabled", false).text("Submit & Request OTPs");
            if (res.success) {
                $("#otp_token").val(res.data.otp_token);
                $("#disp-email-otp").text(res.data.email_otp);
                $("#disp-mobile-otp").text(res.data.mobile_otp);
                $("#otp-modal").css("display", "flex");
            } else {
                $("#general-alert").addClass('error').html('⚠️ ' + (res.data.message || "An error occurred.")).fadeIn();
            }
        }).fail(function() {
            $btn.prop("disabled", false).text("Submit & Request OTPs");
            $("#general-alert").addClass('error').html('⚠️ Server connection error. Please try again.').fadeIn();
        });
    });

    // ==========================================
    // OTP VERIFY & REGISTER HANDLER
    // ==========================================
    var registeredRedirectUrl = "<?php echo esc_url( home_url( '/customer-portal/' ) ); ?>";

    $("#qr-otp-verify-form").on("submit", function(e) {
        e.preventDefault();
        var $btn = $("#btn-verify-otp");
        $btn.prop("disabled", true).text("Verifying...");

        var formData = $(this).serialize() + "&action=qr_verify_and_register_customer&security=" + qrCustomerAuth.nonce;

        $.post(qrCustomerAuth.ajaxurl, formData, function(res) {
            $btn.prop("disabled", false).text("Verify OTPs & Complete Registration");
            if (res.success) {
                registeredRedirectUrl = res.data.redirect_url || registeredRedirectUrl;
                // Transition modal to PIN creation step
                $(".otp-banner").slideUp(200);
                $("#qr-otp-verify-form").slideUp(200, function() {
                    $("#pin-setup-step").fadeIn(200);
                });
            } else {
                alert(res.data.message || "Invalid OTP entered.");
            }
        }).fail(function() {
            $btn.prop("disabled", false).text("Verify OTPs & Complete Registration");
            alert("Server connection error.");
        });
    });

    // ==========================================
    // ONBOARDING 6-DIGIT PIN HANDLER
    // ==========================================
    $("#qr-onboarding-pin-form").on("submit", function(e) {
        e.preventDefault();
        var $btn = $("#btn-save-onboarding-pin");
        var $alert = $("#onboarding-pin-alert");
        $btn.prop("disabled", true).text("Saving PIN...");
        $alert.removeClass('error success').hide();

        var formData = $(this).serialize() + "&action=qr_customer_set_onboarding_pin&security=" + qrCustomerAuth.nonce;

        $.post(qrCustomerAuth.ajaxurl, formData, function(res) {
            $btn.prop("disabled", false).text("🚀 Save PIN & Proceed to Portal");
            if (res.success) {
                $alert.addClass('success').html('✅ ' + res.data.message).fadeIn();
                setTimeout(function() {
                    window.location.href = registeredRedirectUrl;
                }, 800);
            } else {
                $alert.addClass('error').html('⚠️ ' + (res.data.message || "Failed to set PIN.")).fadeIn();
            }
        }).fail(function() {
            $btn.prop("disabled", false).text("🚀 Save PIN & Proceed to Portal");
            $alert.addClass('error').html('⚠️ Connection error. Please try again.').fadeIn();
        });
    });

    // Skip PIN setup button
    $("#btn-skip-pin").on("click", function() {
        window.location.href = registeredRedirectUrl;
    });

});
</script>

<?php wp_footer(); ?>
</body>
</html>
