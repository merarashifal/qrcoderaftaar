<?php
nocache_headers();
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
    <title>Customer Login — QR Project</title>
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
            --secondary: #0f172a;
            --accent: #2563eb;
            --success: #16a34a;
            --danger: #dc2626;
            --danger-bg: #fef2f2;
            --border: #e2e8f0;
            --text-main: #1e293b;
            --text-muted: #64748b;
            --card-bg: #ffffff;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: #f1f5f9;
            margin: 0;
            padding: 40px 15px;
            color: var(--text-main);
        }

        .qr-auth-card {
            max-width: 440px;
            margin: 0 auto;
            background: var(--card-bg);
            border-radius: 12px;
            box-shadow: 0 10px 25px -5px rgba(0,0,0,0.08), 0 8px 10px -6px rgba(0,0,0,0.03);
            padding: 32px 28px;
            border: 1px solid var(--border);
        }

        .qr-auth-header {
            text-align: center;
            margin-bottom: 22px;
        }

        .qr-auth-header h2 {
            margin: 0 0 6px 0;
            color: var(--primary);
            font-size: 24px;
            font-weight: 700;
        }

        .qr-auth-header p {
            margin: 0;
            color: var(--text-muted);
            font-size: 13.5px;
        }

        /* Login Mode Tabs */
        .auth-tab-nav {
            display: flex;
            background: #f8fafc;
            border-radius: 8px;
            padding: 4px;
            margin-bottom: 22px;
            border: 1px solid var(--border);
        }

        .auth-tab-btn {
            flex: 1;
            padding: 10px 8px;
            border: none;
            background: transparent;
            font-size: 13.5px;
            font-weight: 600;
            color: var(--text-muted);
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.2s ease;
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }

        .auth-tab-btn:hover {
            color: var(--text-main);
        }

        .auth-tab-btn.active {
            background: #ffffff;
            color: var(--primary);
            box-shadow: 0 2px 6px rgba(0,0,0,0.06);
        }

        .tab-panel {
            display: none;
        }

        .tab-panel.active {
            display: block;
        }

        .form-group {
            margin-bottom: 18px;
            position: relative;
        }

        .form-group label {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: 600;
            margin-bottom: 6px;
            font-size: 13px;
            color: #334155;
        }

        .form-group label .label-action {
            font-size: 12px;
            font-weight: 500;
            color: var(--primary);
            text-decoration: none;
            cursor: pointer;
        }

        .form-group label .label-action:hover {
            text-decoration: underline;
        }

        .input-phone-group {
            display: flex;
            align-items: stretch;
        }

        .phone-prefix {
            background: #f8fafc;
            border: 1.5px solid var(--border);
            border-right: none;
            border-radius: 6px 0 0 6px;
            padding: 10px 12px;
            font-size: 14px;
            font-weight: 600;
            color: #475569;
            display: flex;
            align-items: center;
            user-select: none;
        }

        .input-phone-group input {
            border-radius: 0 6px 6px 0 !important;
            flex: 1;
        }

        .input-pin-wrapper {
            position: relative;
        }

        .form-group input {
            width: 100%;
            padding: 11px 13px;
            border: 1.5px solid var(--border);
            border-radius: 6px;
            font-size: 14px;
            box-sizing: border-box;
            background: #ffffff;
            color: var(--text-main);
            transition: all 0.15s ease-in-out;
        }

        .form-group input:focus {
            border-color: var(--primary);
            outline: none;
            box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.15);
        }

        .pin-toggle-btn {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            font-size: 14px;
            color: #64748b;
            padding: 4px;
            line-height: 1;
        }

        .btn-submit {
            width: 100%;
            background: var(--primary);
            color: #fff;
            border: none;
            padding: 12px;
            font-size: 14.5px;
            font-weight: 600;
            border-radius: 6px;
            cursor: pointer;
            transition: background 0.2s, transform 0.1s;
            margin-top: 6px;
        }

        .btn-submit:hover:not(:disabled) {
            background: var(--primary-hover);
        }

        .btn-submit:disabled {
            background: #94a3b8;
            cursor: not-allowed;
        }

        .alert-box {
            display: none;
            padding: 10px 14px;
            border-radius: 6px;
            font-size: 13px;
            margin-bottom: 18px;
            line-height: 1.45;
        }

        .alert-box.error {
            display: block;
            background: var(--danger-bg);
            border: 1px solid #fecaca;
            color: var(--danger);
        }

        .alert-box.success {
            display: block;
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            color: var(--success);
        }

        .alert-box.info {
            display: block;
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            color: #1d4ed8;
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
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(15, 23, 42, 0.55);
            backdrop-filter: blur(4px);
            z-index: 99999;
            align-items: center;
            justify-content: center;
            padding: 16px;
            box-sizing: border-box;
        }

        .modal-dialog {
            background: #ffffff;
            border-radius: 12px;
            max-width: 440px;
            width: 100%;
            padding: 28px 24px;
            box-shadow: 0 20px 25px -5px rgba(0,0,0,0.15);
            position: relative;
        }

        .modal-header {
            margin-bottom: 18px;
            text-align: center;
        }

        .modal-header h3 {
            margin: 0 0 6px 0;
            font-size: 20px;
            color: var(--primary);
        }

        .modal-header p {
            margin: 0;
            font-size: 13px;
            color: var(--text-muted);
        }

        .modal-close-btn {
            position: absolute;
            top: 14px;
            right: 14px;
            background: none;
            border: none;
            font-size: 20px;
            color: #94a3b8;
            cursor: pointer;
            line-height: 1;
        }

        .modal-close-btn:hover {
            color: #475569;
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
        <h2>Customer Login</h2>
        <p>Sign in to access your QR customer portal</p>
    </div>

    <?php if ( ! empty( $redirect_to ) && strpos( $redirect_to, 'buy-now' ) !== false ) : ?>
        <div class="alert-box info" style="display:block;">
            🛒 <strong>Ordering a QR Code:</strong> Please log in or sign up below to continue. You will be returned directly to complete your purchase!
        </div>
    <?php endif; ?>

    <!-- Status Alert Box -->
    <div id="login-alert" class="alert-box"></div>

    <!-- Mode Selector Tabs -->
    <div class="auth-tab-nav">
        <button type="button" class="auth-tab-btn active" data-tab="pin-tab">
            📱 Mobile & PIN
        </button>
        <button type="button" class="auth-tab-btn" data-tab="password-tab">
            ✉️ Email & Password
        </button>
    </div>

    <!-- ========================================== -->
    <!-- TAB 1: QUICK LOGIN VIA MOBILE & 6-DIGIT PIN -->
    <!-- ========================================== -->
    <div class="tab-panel active" id="pin-tab">
        <form id="form-login-pin">
            <?php if ( ! empty( $redirect_to ) ) : ?>
                <input type="hidden" name="redirect_to" value="<?php echo esc_attr( $redirect_to ); ?>">
            <?php endif; ?>

            <div class="form-group">
                <label for="pin_mobile">Primary Mobile Number <span style="color:red;">*</span></label>
                <div class="input-phone-group">
                    <span class="phone-prefix">+91</span>
                    <input type="tel" id="pin_mobile" name="mobile" required maxlength="10" placeholder="10-digit mobile number" pattern="[0-9]{10}">
                </div>
            </div>

            <div class="form-group">
                <label for="login_pin">
                    <span>Secret 6-Digit PIN <span style="color:red;">*</span></span>
                    <a href="javascript:void(0);" class="label-action" id="link-forgot-pin">Forgot PIN?</a>
                </label>
                <div class="input-pin-wrapper">
                    <input type="password" id="login_pin" name="pin" required maxlength="6" placeholder="Enter 6-digit numeric PIN" pattern="[0-9]{6}" inputmode="numeric">
                    <button type="button" class="pin-toggle-btn" onclick="togglePinVisibility('login_pin', this)">👁️</button>
                </div>
            </div>

            <button type="submit" class="btn-submit" id="btn-login-pin">🚀 Login with PIN</button>
        </form>
    </div>

    <!-- ========================================== -->
    <!-- TAB 2: STANDARD LOGIN VIA EMAIL & PASSWORD  -->
    <!-- ========================================== -->
    <div class="tab-panel" id="password-tab">
        <form id="form-login-password">
            <?php if ( ! empty( $redirect_to ) ) : ?>
                <input type="hidden" name="redirect_to" value="<?php echo esc_attr( $redirect_to ); ?>">
            <?php endif; ?>

            <div class="form-group">
                <label for="login_username">Email ID or Primary Mobile <span style="color:red;">*</span></label>
                <input type="text" id="login_username" name="username" required placeholder="Enter registered Email or Mobile">
            </div>

            <div class="form-group">
                <label for="login_password">Password <span style="color:red;">*</span></label>
                <div class="input-pin-wrapper">
                    <input type="password" id="login_password" name="password" required placeholder="Enter your password">
                    <button type="button" class="pin-toggle-btn" onclick="togglePinVisibility('login_password', this)">👁️</button>
                </div>
            </div>

            <button type="submit" class="btn-submit" id="btn-login-password">Login with Password</button>
        </form>
    </div>

    <div class="qr-auth-footer">
        Don't have an account? <a href="<?php echo esc_url( ! empty( $redirect_to ) ? add_query_arg( 'redirect_to', urlencode( $redirect_to ), home_url( '/customer-register/' ) ) : home_url( '/customer-register/' ) ); ?>">Sign up here</a>
    </div>
</div>

<!-- ========================================== -->
<!-- FORGOT PIN MODAL                           -->
<!-- ========================================== -->
<div class="modal-overlay" id="forgot-pin-modal">
    <div class="modal-dialog">
        <button type="button" class="modal-close-btn" id="btn-close-forgot-modal">&times;</button>
        
        <div class="modal-header">
            <h3>🔑 Reset 6-Digit PIN</h3>
            <p>Verify your registered mobile number with OTP to create a new secret PIN.</p>
        </div>

        <div id="forgot-alert" class="alert-box"></div>

        <!-- Step 1: Request Reset OTP -->
        <form id="form-forgot-request-otp">
            <div class="form-group">
                <label for="forgot_mobile">Registered Primary Mobile <span style="color:red;">*</span></label>
                <div class="input-phone-group">
                    <span class="phone-prefix">+91</span>
                    <input type="tel" id="forgot_mobile" name="mobile" required maxlength="10" placeholder="10-digit mobile number" pattern="[0-9]{10}">
                </div>
            </div>
            <button type="submit" class="btn-submit" id="btn-send-forgot-otp">📲 Send Reset OTP</button>
        </form>

        <!-- Step 2: Verify OTP and Set New PIN -->
        <form id="form-forgot-verify-reset" style="display:none;">
            <input type="hidden" id="forgot_token" name="token">

            <div id="forgot-otp-display" class="alert-box info" style="display:none; margin-bottom:14px;"></div>

            <div class="form-group">
                <label for="forgot_otp">6-Digit Verification OTP <span style="color:red;">*</span></label>
                <input type="text" id="forgot_otp" name="otp" required maxlength="6" placeholder="Enter received 6-digit OTP" pattern="[0-9]{6}" inputmode="numeric">
            </div>

            <div class="form-group">
                <label for="forgot_new_pin">New 6-Digit PIN <span style="color:red;">*</span></label>
                <div class="input-pin-wrapper">
                    <input type="password" id="forgot_new_pin" name="new_pin" required maxlength="6" placeholder="Enter new 6 digits" pattern="[0-9]{6}" inputmode="numeric">
                    <button type="button" class="pin-toggle-btn" onclick="togglePinVisibility('forgot_new_pin', this)">👁️</button>
                </div>
            </div>

            <div class="form-group">
                <label for="forgot_confirm_pin">Confirm New 6-Digit PIN <span style="color:red;">*</span></label>
                <div class="input-pin-wrapper">
                    <input type="password" id="forgot_confirm_pin" name="confirm_pin" required maxlength="6" placeholder="Re-enter new 6 digits" pattern="[0-9]{6}" inputmode="numeric">
                    <button type="button" class="pin-toggle-btn" onclick="togglePinVisibility('forgot_confirm_pin', this)">👁️</button>
                </div>
            </div>

            <button type="submit" class="btn-submit" id="btn-reset-pin-submit">💾 Reset & Save PIN</button>
            
            <div style="text-align:center; margin-top:12px;">
                <a href="javascript:void(0);" id="link-restart-forgot" style="font-size:12.5px; color:#64748b; text-decoration:none;">&larr; Re-enter mobile number</a>
            </div>
        </form>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
var qrCustomerAuth = {
    ajaxurl: "<?php echo admin_url('admin-ajax.php'); ?>",
    nonce: "<?php echo wp_create_nonce('qr_customer_nonce'); ?>"
};

function togglePinVisibility(inputId, btn) {
    var $input = jQuery('#' + inputId);
    if ($input.attr('type') === 'password') {
        $input.attr('type', 'text');
        jQuery(btn).text('🙈');
    } else {
        $input.attr('type', 'password');
        jQuery(btn).text('👁️');
    }
}

jQuery(document).ready(function($) {

    // Tab Switching
    $('.auth-tab-btn').on('click', function() {
        var targetTab = $(this).data('tab');
        $('.auth-tab-btn').removeClass('active');
        $(this).addClass('active');

        $('.tab-panel').removeClass('active');
        $('#' + targetTab).addClass('active');
        $('#login-alert').hide().removeClass('error success info');
    });

    // 1. LOGIN VIA PIN
    $('#form-login-pin').on('submit', function(e) {
        e.preventDefault();
        var $btn = $('#btn-login-pin');
        var $alert = $('#login-alert');
        $btn.prop('disabled', true).text('Verifying PIN...');
        $alert.hide().removeClass('error success info');

        var formData = $(this).serialize() + '&action=qr_customer_login_pin&security=' + qrCustomerAuth.nonce;

        $.post(qrCustomerAuth.ajaxurl, formData, function(res) {
            $btn.prop('disabled', false).text('🚀 Login with PIN');
            if (res.success) {
                $alert.addClass('success').html('✅ ' + res.data.message).fadeIn();
                setTimeout(function() {
                    window.location.href = res.data.redirect_url;
                }, 800);
            } else {
                $alert.addClass('error').html('⚠️ ' + (res.data.message || 'Login failed.')).fadeIn();
                if (res.data.need_pwd) {
                    // Prompt switch to password tab
                    $('.auth-tab-btn[data-tab="password-tab"]').click();
                }
            }
        }).fail(function(xhr) {
            $btn.prop('disabled', false).text('🚀 Login with PIN');
            var msg = '⚠️ Connection error. Please try again.';
            if (xhr && xhr.status === 403) {
                msg = '⚠️ Session expired or invalid security token. Please refresh the page.';
            }
            $alert.addClass('error').html(msg).fadeIn();
        });
    });

    // 2. LOGIN VIA PASSWORD
    $('#form-login-password').on('submit', function(e) {
        e.preventDefault();
        var $btn = $('#btn-login-password');
        var $alert = $('#login-alert');
        $btn.prop('disabled', true).text('Logging in...');
        $alert.hide().removeClass('error success info');

        var formData = $(this).serialize() + '&action=qr_customer_login&security=' + qrCustomerAuth.nonce;

        $.post(qrCustomerAuth.ajaxurl, formData, function(res) {
            $btn.prop('disabled', false).text('Login with Password');
            if (res.success) {
                $alert.addClass('success').html('✅ ' + res.data.message).fadeIn();
                setTimeout(function() {
                    window.location.href = res.data.redirect_url;
                }, 800);
            } else {
                $alert.addClass('error').html('⚠️ ' + (res.data.message || 'Invalid credentials.')).fadeIn();
            }
        }).fail(function(xhr) {
            $btn.prop('disabled', false).text('Login with Password');
            var msg = '⚠️ Connection error. Please try again.';
            if (xhr && xhr.status === 403) {
                msg = '⚠️ Session expired or invalid security token. Please refresh the page.';
            }
            $alert.addClass('error').html(msg).fadeIn();
        });
    });

    // 3. FORGOT PIN MODAL CONTROLS
    $('#link-forgot-pin').on('click', function() {
        // Pre-fill mobile from login form if entered
        var enteredMobile = $('#pin_mobile').val();
        if (enteredMobile) {
            $('#forgot_mobile').val(enteredMobile);
        }
        $('#form-forgot-request-otp').show();
        $('#form-forgot-verify-reset').hide();
        $('#forgot-alert').hide().removeClass('error success info');
        $('#forgot-pin-modal').css('display', 'flex');
    });

    $('#btn-close-forgot-modal').on('click', function() {
        $('#forgot-pin-modal').hide();
    });

    $('#forgot-pin-modal').on('click', function(e) {
        if ($(e.target).is('#forgot-pin-modal')) {
            $(this).hide();
        }
    });

    $('#link-restart-forgot').on('click', function() {
        $('#form-forgot-verify-reset').hide();
        $('#form-forgot-request-otp').show();
        $('#forgot-alert').hide();
    });

    // 4. REQUEST FORGOT PIN OTP
    $('#form-forgot-request-otp').on('submit', function(e) {
        e.preventDefault();
        var $btn = $('#btn-send-forgot-otp');
        var $alert = $('#forgot-alert');
        $btn.prop('disabled', true).text('Sending OTP...');
        $alert.hide().removeClass('error success info');

        var formData = $(this).serialize() + '&action=qr_customer_forgot_pin_otp&security=' + qrCustomerAuth.nonce;

        $.post(qrCustomerAuth.ajaxurl, formData, function(res) {
            $btn.prop('disabled', false).text('📲 Send Reset OTP');
            if (res.success) {
                $('#forgot_token').val(res.data.token);
                $('#form-forgot-request-otp').hide();
                $('#form-forgot-verify-reset').show();

                if (res.data.otp) {
                    $('#forgot-otp-display').html('🔑 <strong>Verification OTP:</strong> ' + res.data.otp + '<br><small>Enter this 6-digit OTP code below to set your new PIN.</small>').show();
                }

                $alert.addClass('success').html('✅ OTP generated for +91 ' + res.data.mobile).fadeIn();
            } else {
                $alert.addClass('error').html('⚠️ ' + (res.data.message || 'Failed to send OTP.')).fadeIn();
            }
        }).fail(function() {
            $btn.prop('disabled', false).text('📲 Send Reset OTP');
            $alert.addClass('error').html('⚠️ Connection error. Please try again.').fadeIn();
        });
    });

    // 5. VERIFY OTP & RESET PIN
    $('#form-forgot-verify-reset').on('submit', function(e) {
        e.preventDefault();
        var $btn = $('#btn-reset-pin-submit');
        var $alert = $('#forgot-alert');
        $btn.prop('disabled', true).text('Resetting PIN...');
        $alert.hide().removeClass('error success info');

        var formData = $(this).serialize() + '&action=qr_customer_forgot_pin_reset&security=' + qrCustomerAuth.nonce;

        $.post(qrCustomerAuth.ajaxurl, formData, function(res) {
            $btn.prop('disabled', false).text('💾 Reset & Save PIN');
            if (res.success) {
                $alert.addClass('success').html('✅ ' + res.data.message).fadeIn();
                setTimeout(function() {
                    $('#forgot-pin-modal').hide();
                    $('#pin_mobile').val($('#forgot_mobile').val());
                    $('#login_pin').val($('#forgot_new_pin').val());
                    $('.auth-tab-btn[data-tab="pin-tab"]').click();
                    $('#login-alert').addClass('success').html('✅ PIN updated! You can now log in.').fadeIn();
                }, 1500);
            } else {
                $alert.addClass('error').html('⚠️ ' + (res.data.message || 'Failed to reset PIN.')).fadeIn();
            }
        }).fail(function() {
            $btn.prop('disabled', false).text('💾 Reset & Save PIN');
            $alert.addClass('error').html('⚠️ Connection error. Please try again.').fadeIn();
        });
    });

});
</script>

<?php wp_footer(); ?>
</body>
</html>
