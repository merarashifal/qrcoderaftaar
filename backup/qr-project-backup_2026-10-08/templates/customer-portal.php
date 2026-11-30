<?php
if ( ! is_user_logged_in() ) {
    wp_redirect( home_url( '/customer-login/' ) );
    exit;
}

$user        = wp_get_current_user();
$primary_mob = get_user_meta( $user->ID, 'qr_primary_mobile', true );
$alt_mob     = get_user_meta( $user->ID, 'qr_alternate_mobile', true );

global $wpdb;
$table_qrcodes = $wpdb->prefix . 'qrcodes';
$table_plans   = $wpdb->prefix . 'plans';

// Fetch all QR codes activated by this customer
$sql = $wpdb->prepare(
    "SELECT q.*, p.plan_name, p.plan_code, p.duration_days 
     FROM {$table_qrcodes} q 
     LEFT JOIN {$table_plans} p ON q.plan_id = p.plan_id 
     WHERE q.customer_id = %d 
     ORDER BY q.qr_id DESC",
    $user->ID
);
$activated_qrs = $wpdb->get_results( $sql );
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Dashboard — QR Project</title>
    <?php wp_head(); ?>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: #f4f6f9;
            margin: 0;
            padding: 0;
            color: #333;
        }
        .portal-navbar {
            background: #007cba;
            color: #fff;
            padding: 15px 30px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .portal-navbar h1 {
            margin: 0;
            font-size: 20px;
        }
        .portal-container {
            max-width: 1000px;
            margin: 40px auto;
            padding: 0 20px;
        }
        .portal-card {
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.06);
            padding: 30px;
            margin-bottom: 25px;
        }
        .portal-card h3 {
            margin-top: 0;
            border-bottom: 1px solid #eee;
            padding-bottom: 12px;
            color: #007cba;
        }
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }
        .info-box {
            background: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 6px;
            padding: 12px;
        }
        .info-box label {
            font-size: 11px;
            text-transform: uppercase;
            color: #6c757d;
            font-weight: bold;
            display: block;
            margin-bottom: 4px;
        }
        .info-box span {
            font-size: 14px;
            font-weight: 600;
            color: #212529;
        }
        .badge-verified {
            display: inline-block;
            background: #d1e7dd;
            color: #0f5132;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: bold;
        }
        .btn-logout {
            background: #dc3545;
            color: #fff;
            text-decoration: none;
            padding: 8px 16px;
            border-radius: 5px;
            font-size: 14px;
            font-weight: 600;
        }
        .btn-logout:hover {
            background: #bb2d3b;
        }
        .qr-item-card {
            border: 1px solid #e3e8ee;
            border-radius: 8px;
            padding: 20px;
            margin-top: 20px;
            background: #fafbfc;
        }
        .qr-item-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #e9ecef;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }
        .qr-item-title {
            font-size: 16px;
            font-weight: bold;
            color: #0d6efd;
        }
        .meta-detail-tag {
            background: #e7f3fe;
            border: 1px solid #b6d4fe;
            padding: 6px 12px;
            border-radius: 5px;
            font-size: 13px;
            margin-bottom: 15px;
            display: inline-block;
        }
        .gallery-grid {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 10px;
        }
        .gallery-img {
            width: 90px;
            height: 90px;
            object-fit: cover;
            border-radius: 6px;
            border: 1px solid #ccc;
            cursor: pointer;
        }
        .qr-badge-act {
            background: #d1e7dd;
            color: #0f5132;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
        }
        .qr-badge-sus {
            background: #f8d7da;
            color: #842029;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
        }
    </style>
</head>
<body>

<div class="portal-navbar">
    <h1>QR Customer Dashboard</h1>
    <div>
        <a href="<?php echo esc_url( wp_logout_url( home_url( '/customer-login/' ) ) ); ?>" class="btn-logout">Logout</a>
    </div>
</div>

<div class="portal-container">

    <!-- Section 1: Customer Profile -->
    <div class="portal-card">
        <h3>Welcome, <?php echo esc_html( $user->display_name ); ?>! 👋</h3>

        <div class="info-grid">
            <div class="info-box">
                <label>Full Name</label>
                <span><?php echo esc_html( $user->display_name ); ?></span>
            </div>
            <div class="info-box">
                <label>Email ID (Login)</label>
                <span><?php echo esc_html( $user->user_email ); ?></span>
            </div>
            <div class="info-box">
                <label>Primary Mobile</label>
                <span><?php echo esc_html( $primary_mob ? $primary_mob : '—' ); ?></span>
            </div>
            <div class="info-box">
                <label>Alternate Mobile</label>
                <span><?php echo esc_html( $alt_mob ? $alt_mob : '—' ); ?></span>
            </div>
            <div class="info-box">
                <label>Account Status</label>
                <span><span class="badge-verified">✓ Verified Account</span></span>
            </div>
        </div>
    </div>

    <!-- Section 2: Activated QR Codes & Linked Inventory Items -->
    <div class="portal-card">
        <h3>My Activated QR Codes & Linked Inventory Items</h3>

        <?php if ( empty( $activated_qrs ) ) : ?>
            <p style="color:#6c757d; font-style:italic;">You have not activated any QR codes yet. Scan a QR code to activate and link it to an item from your inventory.</p>
        <?php else : ?>
            <?php foreach ( $activated_qrs as $q ) : 
                $meta = QR_Project_Customer_Auth::get_inventory_meta( $q->qr_id );
            ?>
                <div class="qr-item-card">
                    <div class="qr-item-header">
                        <div>
                            <span class="qr-item-title"><?php echo esc_html( $q->unique_code ); ?></span>
                            <span style="font-size:13px; color:#555; margin-left:10px;">(<?php echo esc_html( $q->inventory_name ); ?>)</span>
                        </div>
                        <div>
                            <?php if ( $q->status === 'activated' ) : ?>
                                <span class="qr-badge-act">Activated</span>
                            <?php else : ?>
                                <span class="qr-badge-sus"><?php echo ucfirst( esc_html( $q->status ) ); ?></span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Category Details -->
                    <div class="meta-detail-tag">
                        <?php if ( isset( $meta['vehicle_number'] ) ) : ?>
                            <strong>Vehicle Registration No:</strong> <?php echo esc_html( $meta['vehicle_number'] ); ?>
                        <?php elseif ( isset( $meta['model_number'] ) ) : ?>
                            <strong>Electronics Model / Serial:</strong> <?php echo esc_html( $meta['model_number'] ); ?>
                        <?php elseif ( isset( $meta['breed'] ) ) : ?>
                            <strong>Pet Breed / Name:</strong> <?php echo esc_html( $meta['breed'] ); ?>
                        <?php elseif ( isset( $meta['location_address'] ) ) : ?>
                            <strong>Location Address:</strong> <?php echo esc_html( $meta['location_address'] ); ?>
                        <?php elseif ( isset( $meta['item_description'] ) ) : ?>
                            <strong>Description:</strong> <?php echo esc_html( $meta['item_description'] ); ?>
                        <?php endif; ?>
                    </div>

                    <div style="font-size:12px; color:#666; margin-bottom:12px;">
                        <strong>Plan:</strong> <?php echo esc_html( $q->plan_name ); ?> | 
                        <strong>Activated:</strong> <?php echo date( 'Y-m-d H:i', strtotime( $q->activation_date ) ); ?> | 
                        <strong>Suspension Date:</strong> <?php echo date( 'Y-m-d', strtotime( $q->suspension_date ) ); ?>
                    </div>

                    <!-- Photo Gallery (Up to 4 photos) -->
                    <div style="font-weight:600; font-size:13px; margin-bottom:5px;">Uploaded Item Photographs:</div>
                    <div class="gallery-grid">
                        <?php for ( $i = 1; $i <= 4; $i++ ) : 
                            $photo_key = 'photo_' . $i;
                            if ( isset( $meta[ $photo_key ] ) && ! empty( $meta[ $photo_key ] ) ) :
                        ?>
                            <a href="<?php echo esc_url( $meta[ $photo_key ] ); ?>" target="_blank" title="Photo <?php echo $i; ?>">
                                <img src="<?php echo esc_url( $meta[ $photo_key ] ); ?>" alt="Photo <?php echo $i; ?>" class="gallery-img">
                            </a>
                        <?php 
                            endif;
                        endfor; 
                        ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

</div>

<?php wp_footer(); ?>
</body>
</html>
