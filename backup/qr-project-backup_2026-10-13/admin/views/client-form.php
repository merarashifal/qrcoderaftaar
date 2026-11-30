<?php
if ( ! defined( 'ABSPATH' ) ) exit;

$user_id = isset( $_GET['id'] ) ? intval( $_GET['id'] ) : 0;
$client  = null;
$plans   = QR_Project_Plans::get_all_plans();

if ( $user_id > 0 ) {
    $client = QR_Project_Clients::get_client( $user_id );
}
?>
<div class="wrap qr-wrap">
    <h1><?php echo $client ? 'Manage Client: ' . esc_html( $client['name'] ) : 'Add New Client'; ?></h1>

    <div class="qr-card" style="max-width: 850px; margin-top: 20px;">
        <form id="qr-client-form">
            <input type="hidden" name="user_id" value="<?php echo $user_id; ?>">

            <h3 style="margin-top:0; border-bottom:1px solid #ccc; padding-bottom:10px;">1. Client Basic Information</h3>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><label for="name">Client Name <span class="required">*</span></label></th>
                    <td>
                        <input type="text" name="name" id="name" class="regular-text" value="<?php echo esc_attr( $client['name'] ?? '' ); ?>" required placeholder="Full Name or Business Name">
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="email">Email ID (Login Username) <span class="required">*</span></label></th>
                    <td>
                        <input type="email" name="email" id="email" class="regular-text" value="<?php echo esc_attr( $client['email'] ?? '' ); ?>" required placeholder="client@example.com">
                        <p class="description">This email will be used as the login username for the client account.</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="password">Password <?php echo $user_id === 0 ? '<span class="required">*</span>' : ''; ?></label></th>
                    <td>
                        <input type="password" name="password" id="password" class="regular-text" placeholder="<?php echo $user_id > 0 ? 'Leave blank to keep existing password' : 'Enter account password'; ?>" <?php echo $user_id === 0 ? 'required' : ''; ?>>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="phone">Phone Number</label></th>
                    <td>
                        <input type="text" name="phone" id="phone" class="regular-text" value="<?php echo esc_attr( $client['phone'] ?? '' ); ?>" placeholder="+91 9876543210">
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="tax_id">Tax ID / GSTIN / VAT</label></th>
                    <td>
                        <input type="text" name="tax_id" id="tax_id" class="regular-text" value="<?php echo esc_attr( $client['tax_id'] ?? '' ); ?>" placeholder="e.g. 22AAAAA0000A1Z5">
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="address">Address</label></th>
                    <td>
                        <textarea name="address" id="address" class="large-text" rows="3" placeholder="Full Billing or Office Address"><?php echo esc_textarea( $client['address'] ?? '' ); ?></textarea>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="status">Account Status</label></th>
                    <td>
                        <select name="status" id="status">
                            <option value="1" <?php selected( $client['status'] ?? 1, 1 ); ?>>Active</option>
                            <option value="0" <?php selected( $client['status'] ?? 1, 0 ); ?>>Suspended</option>
                        </select>
                    </td>
                </tr>

                <?php if ( $user_id === 0 ) : ?>
                <tr>
                    <th scope="row"><label for="initial_plan_id">Map Initial Plan (Optional)</label></th>
                    <td>
                        <select name="initial_plan_id" id="initial_plan_id" class="regular-text">
                            <option value="0">-- Select Initial Plan --</option>
                            <?php foreach ( $plans as $p ) : ?>
                                <option value="<?php echo $p->plan_id; ?>">
                                    <?php echo esc_html( $p->plan_name ); ?> (₹<?php echo number_format( $p->price_inr, 2 ); ?> / <?php echo $p->duration_days; ?> Days)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                </tr>
                <?php endif; ?>
            </table>

            <p class="submit">
                <button type="submit" class="button button-primary" id="btn-save-client">Save Client Details</button>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=qr-project-clients' ) ); ?>" class="button button-secondary">Cancel</a>
            </p>
        </form>
    </div>

    <?php if ( $user_id > 0 ) : ?>
    <div class="qr-card" style="max-width: 850px; margin-top: 30px;">
        <h3 style="margin-top:0; border-bottom:1px solid #ccc; padding-bottom:10px;">2. Mapped Subscription Plans (Multiple Plans)</h3>

        <table class="wp-list-table widefat fixed striped" style="margin-bottom: 25px;">
            <thead>
                <tr>
                    <th>Plan Name</th>
                    <th>Plan Code</th>
                    <th>Price (INR)</th>
                    <th>Start Date</th>
                    <th>Expiry Date</th>
                    <th>Status</th>
                    <th style="width: 170px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ( empty( $client['mapped_plans'] ) ) : ?>
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 20px;">No subscription plans mapped to this client yet. Use the form below to map a plan.</td>
                    </tr>
                <?php else : ?>
                    <?php foreach ( $client['mapped_plans'] as $mp ) : ?>
                        <tr>
                            <td><strong><?php echo esc_html( $mp->plan_name ); ?></strong></td>
                            <td><code><?php echo esc_html( $mp->plan_code ); ?></code></td>
                            <td>₹<?php echo number_format( $mp->price_inr, 2 ); ?></td>
                            <td><?php echo date( 'Y-m-d', strtotime( $mp->start_date ) ); ?></td>
                            <td>
                                <?php if ( $mp->is_expired ) : ?>
                                    <span style="color:#d63638; font-weight:bold;">Expired (<?php echo date( 'Y-m-d', strtotime( $mp->end_date ) ); ?>)</span>
                                <?php else : ?>
                                    <span><?php echo date( 'Y-m-d', strtotime( $mp->end_date ) ); ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ( $mp->status == 1 && ! $mp->is_expired ) : ?>
                                    <span class="qr-badge badge-active">Active</span>
                                <?php elseif ( $mp->is_expired ) : ?>
                                    <span class="qr-badge badge-suspended">Expired</span>
                                <?php else : ?>
                                    <span class="qr-badge badge-suspended">Suspended</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ( $mp->status == 1 ) : ?>
                                    <button class="button button-small qr-toggle-client-plan-btn" data-id="<?php echo $mp->client_plan_id; ?>" data-status="0">Suspend</button>
                                <?php else : ?>
                                    <button class="button button-small qr-toggle-client-plan-btn" data-id="<?php echo $mp->client_plan_id; ?>" data-status="1">Activate</button>
                                <?php endif; ?>
                                <button class="button button-small button-link-delete qr-remove-client-plan-btn" data-id="<?php echo $mp->client_plan_id; ?>" data-name="<?php echo esc_attr( $mp->plan_name ); ?>">Remove</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <!-- Sub-form to map a new plan to this existing client -->
        <div style="background: #f6f7f7; padding: 15px; border: 1px solid #c3c4c7; border-radius: 4px;">
            <h4 style="margin-top:0;">Map New Plan to Client</h4>
            <form id="qr-assign-plan-form" style="display: flex; gap: 15px; align-items: flex-end; flex-wrap: wrap;">
                <input type="hidden" name="user_id" value="<?php echo $user_id; ?>">
                <div>
                    <label for="assign_plan_id" style="display:block; font-weight:600; margin-bottom:5px;">Select Plan *</label>
                    <select name="plan_id" id="assign_plan_id" required style="min-width: 280px;">
                        <option value="">-- Select Plan to Assign --</option>
                        <?php foreach ( $plans as $p ) : 
                            $is_already_mapped = in_array( intval( $p->plan_id ), $client['mapped_plan_ids'] );
                        ?>
                            <option value="<?php echo $p->plan_id; ?>" <?php echo $is_already_mapped ? 'disabled style="color:#a7aaad;"' : ''; ?>>
                                <?php echo esc_html( $p->plan_name ); ?> (₹<?php echo number_format( $p->price_inr, 2 ); ?> / <?php echo $p->duration_days; ?> Days) <?php echo $is_already_mapped ? '— [Already Mapped]' : ''; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="assign_start_date" style="display:block; font-weight:600; margin-bottom:5px;">Start Date</label>
                    <input type="date" name="start_date" id="assign_start_date" value="<?php echo date( 'Y-m-d' ); ?>">
                </div>
                <div>
                    <button type="submit" class="button button-secondary" id="btn-assign-plan">+ Assign Plan</button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>
</div>
