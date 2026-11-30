<?php
/**
 * Standalone Client Portal Login Template
 */
nocache_headers();
show_admin_bar( false );
if ( is_user_logged_in() ) {
    $current_user = wp_get_current_user();
    $roles = (array) $current_user->roles;
    if ( in_array( 'qr_customer', $roles, true ) && ! in_array( 'administrator', $roles, true ) ) {
        wp_redirect( home_url( '/customer-portal/' ) );
        exit;
    } else {
        wp_redirect( home_url( '/client-dashboard/' ) );
        exit;
    }
}
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Client Portal Login — QR Project</title>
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
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            min-height: 100vh;
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 25px 15px;
            color: #334155;
        }
        .login-card {
            width: 100%;
            max-width: 440px;
            background: #ffffff;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.25);
            overflow: hidden;
        }
        .login-header {
            background: linear-gradient(135deg, #1e40af 0%, #2563eb 100%);
            color: #ffffff;
            padding: 30px 25px 25px;
            text-align: center;
        }
        .login-header .logo-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 50px;
            height: 50px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 12px;
            font-size: 26px;
            margin-bottom: 12px;
        }
        .login-header h1 {
            margin: 0 0 6px;
            font-size: 22px;
            font-weight: 700;
            color: #ffffff;
        }
        .login-header p {
            margin: 0;
            font-size: 13px;
            color: #bfdbfe;
        }
        .login-body {
            padding: 30px 25px;
        }
        .alert-box {
            display: none;
            padding: 12px 14px;
            border-radius: 6px;
            font-size: 13px;
            margin-bottom: 20px;
            line-height: 1.4;
        }
        .alert-error {
            background: #fee2e2;
            border: 1px solid #fca5a5;
            color: #991b1b;
        }
        .alert-success {
            background: #dcfce7;
            border: 1px solid #86efac;
            color: #166534;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            font-weight: 600;
            font-size: 13px;
            color: #1e293b;
            margin-bottom: 6px;
        }
        .form-group input {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 14px;
            color: #0f172a;
            outline: none;
            transition: border-color 0.15s, box-shadow 0.15s;
        }
        .form-group input:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
        }
        .password-wrap {
            position: relative;
        }
        .password-toggle-btn {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #64748b;
            cursor: pointer;
            font-size: 13px;
            padding: 4px 6px;
        }
        .btn-submit {
            width: 100%;
            background: #2563eb;
            color: #ffffff;
            border: none;
            padding: 13px;
            border-radius: 6px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.15s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        .btn-submit:hover {
            background: #1d4ed8;
        }
        .btn-submit:disabled {
            background: #94a3b8;
            cursor: not-allowed;
        }
        .login-footer {
            border-top: 1px solid #f1f5f9;
            padding: 16px 25px;
            background: #f8fafc;
            text-align: center;
            font-size: 12px;
            color: #64748b;
        }
        .login-footer a {
            color: #2563eb;
            text-decoration: none;
            font-weight: 600;
        }
        .login-footer a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>

<div class="login-card">
    <div class="login-header">
        <div class="logo-badge">🏢</div>
        <h1>Client Portal Login</h1>
        <p>Access your business dashboard, QR inventory & customer reports</p>
    </div>

    <div class="login-body">
        <div id="login-alert" class="alert-box"></div>

        <form id="client-login-form">
            <?php wp_nonce_field( 'qr_client_nonce', 'client_security' ); ?>

            <div class="form-group">
                <label for="client_username">Email Address / Client ID</label>
                <input type="text" id="client_username" name="username" required placeholder="e.g. client@business.com" autocomplete="username">
            </div>

            <div class="form-group">
                <label for="client_password">Account Password</label>
                <div class="password-wrap">
                    <input type="password" id="client_password" name="password" required placeholder="Enter your password" autocomplete="current-password">
                    <button type="button" class="password-toggle-btn" onclick="togglePasswordVisibility()">Show</button>
                </div>
            </div>

            <button type="submit" class="btn-submit" id="btn-login-submit">
                <span>Sign In to Dashboard</span>
                <span>&rarr;</span>
            </button>
        </form>
    </div>

    <div class="login-footer">
        Are you an end-customer? <a href="<?php echo esc_url( home_url( '/customer-login/' ) ); ?>">Customer Login</a>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
function togglePasswordVisibility() {
    var pwdInput = document.getElementById('client_password');
    var btn = event.target;
    if (pwdInput.type === 'password') {
        pwdInput.type = 'text';
        btn.innerText = 'Hide';
    } else {
        pwdInput.type = 'password';
        btn.innerText = 'Show';
    }
}

jQuery(document).ready(function($) {
    $('#client-login-form').on('submit', function(e) {
        e.preventDefault();
        var $btn = $('#btn-login-submit');
        var $alert = $('#login-alert');

        $alert.hide().removeClass('alert-error alert-success');
        $btn.prop('disabled', true).text('Verifying credentials...');

        $.ajax({
            url: "<?php echo admin_url( 'admin-ajax.php' ); ?>",
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'qr_client_login',
                security: $('input[name="client_security"]').val(),
                username: $('#client_username').val().trim(),
                password: $('#client_password').val()
            },
            success: function(resp) {
                if (resp.success) {
                    $alert.addClass('alert-success').html('<strong>Success!</strong> ' + resp.data.message).show();
                    setTimeout(function() {
                        window.location.href = resp.data.redirect_url;
                    }, 800);
                } else {
                    $alert.addClass('alert-error').text(resp.data && resp.data.message ? resp.data.message : 'Invalid login credentials.').show();
                    $btn.prop('disabled', false).html('<span>Sign In to Dashboard</span> <span>&rarr;</span>');
                }
            },
            error: function() {
                $alert.addClass('alert-error').text('An error occurred while connecting to the server. Please try again.').show();
                $btn.prop('disabled', false).html('<span>Sign In to Dashboard</span> <span>&rarr;</span>');
            }
        });
    });
});
</script>

<?php wp_footer(); ?>
</body>
</html>
