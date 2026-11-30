<?php
if ( ! defined( 'ABSPATH' ) ) exit;

global $wpdb;

$has_qr_session = isset( $_COOKIE['scanned_qr'] ) && ! empty( $_COOKIE['scanned_qr'] );
$customer_id    = QR_Portal::get_customer_id();
$is_logged_in   = $customer_id > 0;

$qr = null;
if ( $has_qr_session ) {
    $qr_scanned = sanitize_text_field( $_COOKIE['scanned_qr'] );
    $qr = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM wp_qr_codes WHERE unique_id = %s", $qr_scanned ) );
}

$contact_qr = null;
if ( isset($_GET['contact_qr']) && !empty($_GET['contact_qr']) ) {
    $contact_qr_scanned = sanitize_text_field( $_GET['contact_qr'] );
    $contact_qr = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM wp_qr_codes WHERE unique_id = %s", $contact_qr_scanned ) );
}

// Fetch inventory for the assignment step
$inventory_query = "SELECT inventory_id, category, item_name FROM wp_inventory WHERE is_active = 1 ORDER BY category ASC, item_name ASC";
$inventory_items = $wpdb->get_results( $inventory_query );

$inventory_grouped = [];
foreach ( $inventory_items as $item ) {
    $inventory_grouped[ $item->category ][] = $item;
}
?>

<div class="qr-erp-container qr-portal">
    <?php if ( $contact_qr && $contact_qr->status === 'activated' ) : 
        // ---------------------------------------------------------
        // CONTACT INTERFACE (For strangers scanning an active QR)
        // ---------------------------------------------------------
        $customer = get_userdata( $contact_qr->customer_id );
        $primary_mobile = get_user_meta( $contact_qr->customer_id, 'qr_primary_mobile', true );
        $emergency_contact = get_user_meta( $contact_qr->customer_id, 'qr_emergency_contact_1', true );
        ?>
        <div class="qr-erp-card" style="text-align: center; padding: 40px 20px;">
            <div style="font-size: 48px; color: #3182ce; margin-bottom: 20px;">&#9742;</div>
            <h2 style="margin-bottom: 5px;">Contact Owner</h2>
            <p style="color: #718096; margin-bottom: 30px;">
                This item belongs to <strong><?php echo esc_html( $customer ? $customer->display_name : 'Unknown' ); ?></strong>. 
                <br>Please use the buttons below to contact them.
            </p>
            
            <?php if ( ! empty( $primary_mobile ) ) : ?>
                <a href="tel:<?php echo esc_attr( $primary_mobile ); ?>" class="qr-btn qr-btn-primary w-full" style="display: block; margin-bottom: 15px; padding: 15px; font-size: 18px; text-decoration: none;">
                    &#128222; Call Primary Number
                </a>
            <?php endif; ?>

            <?php if ( ! empty( $emergency_contact ) ) : ?>
                <a href="tel:<?php echo esc_attr( $emergency_contact ); ?>" class="qr-btn" style="display: block; padding: 15px; font-size: 18px; text-decoration: none; background: #e2e8f0; color: #4a5568; border: none; border-radius: 4px; font-weight: 600; text-align: center;">
                    &#128222; Call Alternate Number
                </a>
            <?php endif; ?>
        </div>

    <?php elseif ( ! $is_logged_in ) : ?>
        <!-- AUTHENTICATION PANELS -->
        <div class="qr-tabs">
            <button class="qr-tab-btn active" data-target="login">Log In</button>
            <button class="qr-tab-btn" data-target="signup">Sign Up</button>
        </div>

        <div class="qr-erp-card qr-tab-content active" id="tab-login">
            <h2>Welcome Back</h2>
            <form id="qr-login-form">
                <div class="qr-form-group">
                    <label>Mobile Number or Email</label>
                    <input type="text" name="username" required title="Enter 10 digit mobile number or email address">
                </div>
                <div class="qr-form-group">
                    <label>Password</label>
                    <input type="password" name="password" required>
                </div>
                <div class="qr-form-actions">
                    <button type="submit" class="qr-btn qr-btn-primary w-full">Log In</button>
                </div>
            </form>
        </div>

        <div class="qr-erp-card qr-tab-content" id="tab-signup" style="display: none;">
            <h2>Register New Account</h2>
            <form id="qr-signup-form">
                <div class="qr-form-group">
                    <label>Full Name</label>
                    <input type="text" name="name" required minlength="3" pattern="[a-zA-Z\s\.]+" title="Letters, spaces and dots only, min 3 chars">
                </div>
                <div class="qr-form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" required>
                </div>
                <div class="qr-form-group">
                    <label>Mobile Number</label>
                    <input type="text" name="mobile" required pattern="[0-9]{10}" title="Exactly 10 digits">
                </div>
                <div class="qr-form-group">
                    <label>Emergency Number</label>
                    <input type="text" name="emergency" required pattern="[0-9]{10}" title="Exactly 10 digits">
                </div>
                <div class="qr-form-group">
                    <label>Password</label>
                    <input type="password" name="password" required minlength="6">
                </div>
                <div class="qr-form-actions" id="signup-initial-actions">
                    <button type="button" id="btn-request-signup-otp" class="qr-btn qr-btn-primary w-full">Continue to Verify</button>
                </div>
                
                <div id="signup-otp-group" style="display:none; margin-top:20px; padding:15px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px;">
                    <label style="color:#2b6cb0; font-weight:bold;">Verify Mobile Number</label>
                    <p style="font-size:12px; margin-bottom:10px;">An OTP has been sent to your mobile.</p>
                    <input type="text" name="otp" id="signup-otp-input" placeholder="Enter OTP" style="margin-bottom:10px;">
                    <div style="display:flex; gap:10px; align-items:center;">
                        <button type="submit" id="btn-submit-signup" class="qr-btn qr-btn-primary w-full">Verify & Sign Up</button>
                        <button type="button" id="btn-resend-signup-otp" class="qr-btn btn-resend-otp" disabled style="white-space:nowrap;">Resend OTP</button>
                    </div>
                </div>
            </form>
        </div>

    <?php elseif ( $has_qr_session && $qr && $qr->status === 'generated' ) : ?>
        <!-- INVENTORY ASSIGNMENT PANEL -->
        <div class="qr-erp-card">
            <h2>Activate Your QR Code</h2>
            <p>Select what you are attaching this QR code to:</p>
            <form id="qr-assign-form">
                <div class="qr-form-group">
                    <label>Inventory Item</label>
                    <select name="inventory_id" required>
                        <option value="">-- Choose Item --</option>
                        <?php foreach ( $inventory_grouped as $category => $items ) : ?>
                            <optgroup label="<?php echo esc_attr( $category ); ?>">
                                <?php foreach ( $items as $item ) : ?>
                                    <option value="<?php echo esc_attr( $item->inventory_id ); ?>">
                                        <?php echo esc_html( $item->item_name ); ?>
                                    </option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="qr-form-actions">
                    <button type="submit" class="qr-btn qr-btn-primary w-full">Activate QR Code</button>
                </div>
            </form>
        </div>

    <?php else : 
        // ---------------------------------------------------------
        // SELF-DATA MANAGEMENT DASHBOARD (Logged in, Direct Access)
        // ---------------------------------------------------------
        $customer = get_userdata( $customer_id );
        $primary_mobile = get_user_meta( $customer_id, 'qr_primary_mobile', true );
        $my_qrs = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM wp_qr_codes WHERE customer_id = %d AND status IN ('activated', 'suspended')", $customer_id ) );
        ?>
        <div class="qr-erp-card" style="padding: 30px;">
            <h2 style="margin-top:0;">My Dashboard</h2>
            <p style="color: #4a5568;">Welcome back, <strong><?php echo esc_html( $customer ? $customer->display_name : '' ); ?></strong>.</p>
            
            <div class="qr-tabs" style="margin-top:30px; margin-bottom: 20px;">
                <button class="qr-tab-btn active" data-target="my-qrs">My QR Codes</button>
                <button class="qr-tab-btn" data-target="my-profile">Edit Profile</button>
            </div>

            <!-- My QRs -->
            <div class="qr-tab-content active" id="tab-my-qrs">
                <div style="overflow-x: auto;">
                    <table class="qr-erp-table" style="min-width: 600px;">
                        <thead>
                            <tr>
                                <th>QR Image</th>
                                <th>Code ID</th>
                                <th>Inventory Item</th>
                                <th>Activation Date</th>
                                <th>Status / Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ( empty($my_qrs) ) : ?>
                                <tr><td colspan="5" style="text-align:center; padding: 30px;">No QR codes activated yet.</td></tr>
                            <?php else : ?>
                                <?php foreach ( $my_qrs as $my_qr ) : ?>
                                    <tr>
                                        <td><img src="<?php echo esc_url($my_qr->qr_code_file_url); ?>" width="50" style="border:1px solid #e2e8f0; border-radius:4px; display:block;"></td>
                                        <td><strong><?php echo esc_html($my_qr->unique_id); ?></strong></td>
                                        <td><?php echo esc_html($my_qr->inventory_model ?: $my_qr->inventory_type); ?></td>
                                        <td><?php echo esc_html(date('M d, Y', strtotime($my_qr->date_activated))); ?></td>
                                        <td>
                                            <?php if ( $my_qr->status === 'activated' ) : ?>
                                                <button type="button" class="qr-btn qr-btn-customer-suspend" data-qr="<?php echo esc_attr($my_qr->unique_id); ?>" data-action="suspend" style="background:#e53e3e; color:#fff; padding:5px 10px; font-size:12px;">Suspend</button>
                                            <?php elseif ( $my_qr->status === 'suspended' ) : ?>
                                                <button type="button" class="qr-btn qr-btn-customer-suspend" data-qr="<?php echo esc_attr($my_qr->unique_id); ?>" data-action="reactivate" style="background:#48bb78; color:#fff; padding:5px 10px; font-size:12px;">Reactivate</button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- My Profile -->
            <div class="qr-tab-content" id="tab-my-profile" style="display:none;">
                <form id="qr-update-profile-form">
                    <div class="qr-form-group">
                        <label>Full Name</label>
                        <input type="text" name="name" value="<?php echo esc_attr( $customer ? $customer->display_name : '' ); ?>" required minlength="3">
                    </div>
                    <div class="qr-form-group">
                        <label>New Password (Optional)</label>
                        <input type="password" name="password" placeholder="Leave blank to keep current password">
                    </div>

                    <h3 style="margin-top: 30px; margin-bottom: 15px; border-bottom: 1px solid #e2e8f0; padding-bottom: 10px;">Contact Details</h3>
                    <p style="font-size:12px; color:#718096; margin-bottom:15px;">Note: Changing your email or mobile number requires OTP verification.</p>
                    
                    <div class="qr-form-group contact-update-group" data-field="email">
                        <label>Email Address</label>
                        <div style="display:flex; gap:10px; align-items:center;">
                            <input type="email" name="email" value="<?php echo esc_attr( $customer ? $customer->user_email : '' ); ?>" required readonly style="flex:1; background:#f8fafc; color:#718096;" data-original="<?php echo esc_attr( $customer ? $customer->user_email : '' ); ?>">
                            <button type="button" class="qr-btn btn-edit-contact" style="background:#e2e8f0; color:#4a5568;">Update</button>
                            <button type="button" class="qr-btn qr-btn-primary btn-save-contact" style="display:none;">Save</button>
                            <button type="button" class="qr-btn btn-cancel-contact" style="display:none; background:#e2e8f0; color:#4a5568;">Cancel</button>
                        </div>
                        <div class="otp-verification-box" style="display:none; margin-top:10px; background:#f8fafc; padding:15px; border:1px solid #e2e8f0; border-radius:6px;">
                            <p style="font-size:13px; margin-bottom:10px; color:#2b6cb0;"><strong>Verify Changes via OTP</strong></p>
                            <div style="display:flex; gap:10px; align-items:center;">
                                <input type="text" class="contact-otp-input" placeholder="OTP" style="width:100px;">
                                <button type="button" class="qr-btn qr-btn-primary btn-verify-otp">Verify</button>
                                <button type="button" class="qr-btn btn-resend-otp" disabled>Resend OTP (30s)</button>
                            </div>
                            <div class="contact-msg" style="margin-top:10px; font-weight:bold; font-size:13px;"></div>
                        </div>
                    </div>

                    <div class="qr-form-group contact-update-group" data-field="mobile">
                        <label>Mobile Number</label>
                        <div style="display:flex; gap:10px; align-items:center;">
                            <input type="text" name="mobile" value="<?php echo esc_attr( $primary_mobile ); ?>" required pattern="[0-9]{10}" readonly style="flex:1; background:#f8fafc; color:#718096;" data-original="<?php echo esc_attr( $primary_mobile ); ?>">
                            <button type="button" class="qr-btn btn-edit-contact" style="background:#e2e8f0; color:#4a5568;">Update</button>
                            <button type="button" class="qr-btn qr-btn-primary btn-save-contact" style="display:none;">Save</button>
                            <button type="button" class="qr-btn btn-cancel-contact" style="display:none; background:#e2e8f0; color:#4a5568;">Cancel</button>
                        </div>
                        <div class="otp-verification-box" style="display:none; margin-top:10px; background:#f8fafc; padding:15px; border:1px solid #e2e8f0; border-radius:6px;">
                            <p style="font-size:13px; margin-bottom:10px; color:#2b6cb0;"><strong>Verify Changes via OTP</strong></p>
                            <div style="display:flex; gap:10px; align-items:center;">
                                <input type="text" class="contact-otp-input" placeholder="OTP" style="width:100px;">
                                <button type="button" class="qr-btn qr-btn-primary btn-verify-otp">Verify</button>
                                <button type="button" class="qr-btn btn-resend-otp" disabled>Resend OTP (30s)</button>
                            </div>
                            <div class="contact-msg" style="margin-top:10px; font-weight:bold; font-size:13px;"></div>
                        </div>
                    </div>

                    <div class="qr-form-actions">
                        <button type="button" id="btn-update-profile" class="qr-btn qr-btn-primary w-full">Update Profile</button>
                    </div>
                </form>
            </div>
        </div>
        
        <div style="text-align:center; margin-top: 20px;">
            <button id="qr-logout-btn" class="qr-btn" style="background:transparent; border:none; color: #e53e3e; text-decoration:underline; font-weight:600; cursor:pointer;">Log Out</button>
        </div>
    <?php endif; ?>
</div>
