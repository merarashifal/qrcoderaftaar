<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$pilot_id = isset( $_GET['id'] ) ? intval( $_GET['id'] ) : 0;
$pilot    = null;

if ( $pilot_id > 0 ) {
    $pilot = QR_Project_Pilot_Numbers::get_pilot_number( $pilot_id );
}

$countries = QR_Project_Pilot_Numbers::get_countries();

// Default values
$selected_country_code = $pilot ? $pilot->country_code : '+91';
$selected_country_name = $pilot ? $pilot->country_name : 'India';
$selected_country_iso  = $pilot ? $pilot->country_iso : 'IN';
$number_type           = $pilot ? $pilot->number_type : 'mobile';
$std_code              = $pilot ? ( $pilot->std_code ?? '' ) : '';
$phone_number          = $pilot ? $pilot->phone_number : '';
$provider_label        = $pilot ? ( $pilot->provider_label ?? '' ) : '';
$status                = $pilot ? intval( $pilot->status ) : 1;
$is_default            = $pilot ? intval( $pilot->is_default ) : 0;

$all_numbers = QR_Project_Pilot_Numbers::get_all_pilot_numbers();
$active_count = 0;
foreach ( $all_numbers as $p ) {
    if ( $p->status == 1 ) $active_count++;
}
$is_sole_active = ( $pilot && $pilot->status == 1 && $active_count <= 1 );
?>
<div class="wrap qr-wrap">
    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px;">
        <div>
            <h1 class="wp-heading-inline" style="font-size: 23px; font-weight: 600; color: #1d2327;">
                <?php echo $pilot ? 'Edit Pilot Number &mdash; <span style="font-family:monospace; color:#2271b1;">' . esc_html( $pilot->display_number ) . '</span>' : 'Add New Base Pilot Number'; ?>
            </h1>
            <p class="description" style="margin-top: 4px; color: #50575e;">
                This base pilot number is dialed along with the QR extension to patch incoming calls directly to the QR owner.
            </p>
        </div>
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=qr-project-pilot-numbers' ) ); ?>" class="button button-secondary">
            &larr; Back to Pilot Numbers
        </a>
    </div>

    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 20px; max-width: 1050px;">
        <!-- Left: Form -->
        <div class="qr-card" style="padding: 25px;">
            <form id="qr-pilot-number-form" method="post" action="<?php echo esc_url( admin_url( 'admin.php?page=qr-project-pilot-numbers' ) ); ?>">
                <input type="hidden" name="pilot_id" value="<?php echo esc_attr( $pilot_id ); ?>">
                <input type="hidden" name="country_name" id="pilot_country_name" value="<?php echo esc_attr( $selected_country_name ); ?>">
                <input type="hidden" name="country_iso" id="pilot_country_iso" value="<?php echo esc_attr( $selected_country_iso ); ?>">

                <table class="form-table" role="presentation" style="margin-top: 0;">
                    <!-- Country Code -->
                    <tr>
                        <th scope="row">
                            <label for="pilot_country_code">Country Calling Code <span class="required">*</span></label>
                        </th>
                        <td>
                            <select name="country_code" id="pilot_country_code" class="regular-text" style="width: 100%; max-width: 380px;" required>
                                <?php foreach ( $countries as $iso => $c ) : ?>
                                    <option value="<?php echo esc_attr( $c['code'] ); ?>"
                                            data-iso="<?php echo esc_attr( $iso ); ?>"
                                            data-name="<?php echo esc_attr( $c['name'] ); ?>"
                                            <?php selected( $selected_country_code, $c['code'] ); ?>>
                                        <?php echo esc_html( $c['flag'] . ' ' . $c['name'] . ' (' . $c['code'] . ')' ); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <p class="description">Select the country code (Default: India +91).</p>
                        </td>
                    </tr>

                    <!-- Number Type -->
                    <tr>
                        <th scope="row">
                            <label>Number Type <span class="required">*</span></label>
                        </th>
                        <td>
                            <fieldset style="display: flex; gap: 25px; align-items: center; margin-top: 4px;">
                                <label style="display: inline-flex; align-items: center; gap: 6px; cursor: pointer; font-weight: 500;">
                                    <input type="radio" name="number_type" value="mobile" <?php checked( $number_type, 'mobile' ); ?>>
                                    <span>📱 Mobile Number</span>
                                </label>
                                <label style="display: inline-flex; align-items: center; gap: 6px; cursor: pointer; font-weight: 500;">
                                    <input type="radio" name="number_type" value="landline" <?php checked( $number_type, 'landline' ); ?>>
                                    <span>☎️ Landline Number</span>
                                </label>
                            </fieldset>
                            <p class="description">Choose whether this pilot line is a mobile cellular number or a fixed landline / PRI trunk.</p>
                        </td>
                    </tr>

                    <!-- STD Code (Landline only) -->
                    <tr id="pilot_std_row" style="<?php echo $number_type === 'landline' ? '' : 'display: none;'; ?>">
                        <th scope="row">
                            <label for="pilot_std_code">STD Code <span class="required">*</span></label>
                        </th>
                        <td>
                            <input type="text"
                                   name="std_code"
                                   id="pilot_std_code"
                                   class="regular-text"
                                   maxlength="5"
                                   value="<?php echo esc_attr( $std_code ); ?>"
                                   placeholder="e.g. 011, 022, 080"
                                   style="max-width: 160px; font-family: monospace; font-size: 14px;"
                                   inputmode="numeric">
                            <p class="description">
                                Area STD Code (<strong>Max 5 numeric digits only</strong>, e.g. 011 for Delhi, 022 for Mumbai).
                            </p>
                        </td>
                    </tr>

                    <!-- Phone Number -->
                    <tr>
                        <th scope="row">
                            <label for="pilot_phone_number">Phone Number <span class="required">*</span></label>
                        </th>
                        <td>
                            <input type="text"
                                   name="phone_number"
                                   id="pilot_phone_number"
                                   class="regular-text"
                                   minlength="6"
                                   maxlength="10"
                                   value="<?php echo esc_attr( $phone_number ); ?>"
                                   required
                                   placeholder="e.g. 9876543210 or 2345678"
                                   style="max-width: 280px; font-family: monospace; font-size: 15px; font-weight: 600; letter-spacing: 0.5px;"
                                   inputmode="numeric">
                            <p class="description">
                                Subscriber number: <strong>Minimum 6 digits, maximum 10 digits</strong> (numeric characters only).
                            </p>
                        </td>
                    </tr>

                    <!-- Provider / Label -->
                    <tr>
                        <th scope="row">
                            <label for="pilot_provider_label">Provider / Internal Label</label>
                        </th>
                        <td>
                            <input type="text"
                                   name="provider_label"
                                   id="pilot_provider_label"
                                   class="regular-text"
                                   value="<?php echo esc_attr( $provider_label ); ?>"
                                   placeholder="e.g. Airtel Primary PRI, Jio Corporate SIM, Cloud IVR Line 1"
                                   style="max-width: 380px;">
                            <p class="description">Optional descriptive label to identify telecom provider, trunk line, or IVR branch.</p>
                        </td>
                    </tr>

                    <!-- Status -->
                    <tr>
                        <th scope="row">
                            <label for="pilot_status">Status</label>
                        </th>
                        <td>
                            <?php if ( $is_sole_active ) : ?>
                                <select name="status" id="pilot_status" style="min-width: 160px;">
                                    <option value="1" selected>Active (Sole Active Line)</option>
                                </select>
                                <p class="description" style="color: #b45309; font-weight: 500; margin-top: 6px;">
                                    ⚠️ This is currently the <strong>only active pilot number</strong> in the system. At least one pilot number must remain active at all times. To suspend this number, please activate another pilot number first.
                                </p>
                            <?php else : ?>
                                <select name="status" id="pilot_status" style="min-width: 160px;">
                                    <option value="1" <?php selected( $status, 1 ); ?>>Active (Accepting Calls)</option>
                                    <option value="0" <?php selected( $status, 0 ); ?>>Suspended (Calls Paused)</option>
                                </select>
                                <p class="description">Numbers are permanent and never deleted. Set status to <strong>Suspended</strong> whenever this line should not receive calls.</p>
                            <?php endif; ?>
                        </td>
                    </tr>

                    <!-- Is Default -->
                    <tr>
                        <th scope="row">Default / Fallback</th>
                        <td>
                            <label style="display: inline-flex; align-items: center; gap: 8px; cursor: pointer;">
                                <input type="checkbox" name="is_default" id="pilot_is_default" value="1" <?php checked( $is_default, 1 ); ?>>
                                <strong>Set as Default (Primary Fallback Number)</strong>
                            </label>
                            <p class="description">
                                The default number acts as the <strong>primary fallback helpline</strong>. Any QR code or call routing not explicitly mapped to a custom number will automatically route through this pilot number.
                            </p>
                        </td>
                    </tr>
                </table>

                <div style="margin-top: 25px; padding-top: 15px; border-top: 1px solid #dcdcde; display: flex; align-items: center; gap: 12px;">
                    <button type="submit" id="btn-save-pilot-number" class="button button-primary" style="padding: 6px 22px; font-size: 14px; height: 38px;">
                        <?php echo $pilot ? 'Update Pilot Number' : 'Save Pilot Number'; ?>
                    </button>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=qr-project-pilot-numbers' ) ); ?>" class="button button-secondary" style="height: 38px; line-height: 36px;">
                        Cancel
                    </a>
                </div>
            </form>
        </div>

        <!-- Right: Live Dial Preview & Validation Guidelines -->
        <div>
            <!-- Live Preview Card -->
            <div class="qr-card" style="padding: 20px; margin-bottom: 20px; background: #f8fafc; border: 1px solid #cbd5e1;">
                <h3 style="margin-top: 0; font-size: 14px; font-weight: 600; color: #1e293b; display: flex; align-items: center; gap: 6px;">
                    <span>📞</span> Live Call Patch Preview
                </h3>
                <div style="background: #ffffff; border: 1px dashed #94a3b8; border-radius: 6px; padding: 16px; margin: 12px 0; text-align: center;">
                    <div id="preview-type-badge" style="display: inline-block; font-size: 11px; font-weight: 600; text-transform: uppercase; padding: 2px 8px; border-radius: 4px; margin-bottom: 8px; background: #eef2ff; color: #4338ca;">
                        📱 Mobile
                    </div>
                    <div id="preview-formatted-number" style="font-family: monospace; font-size: 20px; font-weight: 700; color: #0f172a; word-break: break-all;">
                        <?php echo $pilot ? esc_html( $pilot->display_number ) : '+91 9876543210'; ?>
                    </div>
                    <div style="font-size: 11px; color: #64748b; margin-top: 6px;" id="preview-raw-number">
                        Dial String: <code><?php echo $pilot ? esc_html( $pilot->full_number ) : '+919876543210'; ?></code>
                    </div>
                </div>
                <p style="font-size: 12px; color: #64748b; margin: 0; line-height: 1.4;">
                    When callers scan a QR code and dial the base pilot number, they will enter the QR owner's unique extension code to be patched seamlessly.
                </p>
            </div>

            <!-- Guidelines Card -->
            <div class="qr-card" style="padding: 20px; border-left: 4px solid #3b82f6;">
                <h3 style="margin-top: 0; font-size: 13px; font-weight: 600; color: #1e293b;">
                    Validation Guidelines
                </h3>
                <ul style="margin: 8px 0 0 15px; padding: 0; font-size: 12px; color: #475569; line-height: 1.6;">
                    <li><strong>Country Code:</strong> Standard E.164 dial code (Default: <code>+91</code> India).</li>
                    <li><strong>Number Type:</strong> Select Mobile or Landline.</li>
                    <li><strong>STD Code:</strong> Required for landlines. Maximum <strong>5 numeric digits</strong> only.</li>
                    <li><strong>Phone Number:</strong> Minimum <strong>6 digits</strong>, maximum <strong>10 digits</strong> (numbers only).</li>
                    <li><strong>Non-digits:</strong> Spaces, hyphens, and letters are automatically stripped.</li>
                </ul>
            </div>
        </div>
    </div>
</div>
