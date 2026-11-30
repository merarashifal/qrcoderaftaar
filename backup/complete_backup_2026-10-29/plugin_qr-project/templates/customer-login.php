<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Login — QR Project</title>
    <?php wp_head(); ?>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: #f4f6f9;
            margin: 0;
            padding: 50px 15px;
            color: #333;
        }
        .qr-auth-card {
            max-width: 420px;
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
        <div style="background:#eff6ff; border:1px solid #bfdbfe; color:#1d4ed8; padding:12px 14px; border-radius:6px; font-size:13px; margin-bottom:18px; line-height:1.4;">
            🛒 <strong>Ordering a QR Code:</strong> Please log in or sign up below to continue. You will be returned directly to complete your purchase!
        </div>
    <?php endif; ?>

    <form id="qr-customer-login-form">
        <?php if ( ! empty( $redirect_to ) ) : ?>
            <input type="hidden" name="redirect_to" value="<?php echo esc_attr( $redirect_to ); ?>">
        <?php endif; ?>

        <div class="form-group">
            <label for="login_username">Email ID or Primary Mobile <span style="color:red;">*</span></label>
            <input type="text" id="login_username" name="username" required placeholder="Enter registered Email or Mobile">
        </div>

        <div class="form-group">
            <label for="login_password">Password <span style="color:red;">*</span></label>
            <input type="password" id="login_password" name="password" required placeholder="Enter your password">
        </div>

        <button type="submit" class="btn-submit" id="btn-login">Login to Portal</button>
    </form>

    <div class="qr-auth-footer">
        Don't have an account? <a href="<?php echo esc_url( ! empty( $redirect_to ) ? add_query_arg( 'redirect_to', urlencode( $redirect_to ), home_url( '/customer-register/' ) ) : home_url( '/customer-register/' ) ); ?>">Sign up here</a>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
var qrCustomerAuth = {
    ajaxurl: "<?php echo admin_url('admin-ajax.php'); ?>",
    nonce: "<?php echo wp_create_nonce('qr_customer_nonce'); ?>"
};

jQuery(document).ready(function($) {
    $("#qr-customer-login-form").on("submit", function(e) {
        e.preventDefault();
        var $btn = $("#btn-login");
        $btn.prop("disabled", true).text("Logging in...");

        var formData = $(this).serialize() + "&action=qr_customer_login&security=" + qrCustomerAuth.nonce;

        $.post(qrCustomerAuth.ajaxurl, formData, function(res) {
            $btn.prop("disabled", false).text("Login to Portal");
            if (res.success) {
                alert(res.data.message);
                window.location.href = res.data.redirect_url;
            } else {
                alert(res.data.message || "Invalid credentials.");
            }
        }).fail(function() {
            $btn.prop("disabled", false).text("Login to Portal");
            alert("Server connection error.");
        });
    });
});
</script>

<?php wp_footer(); ?>
</body>
</html>
