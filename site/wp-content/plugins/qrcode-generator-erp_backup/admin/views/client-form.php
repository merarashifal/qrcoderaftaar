<?php
if ( ! defined( 'ABSPATH' ) ) exit;
global $wpdb;

$action = $_GET['action'] ?? 'add';
$client_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$client = null;

if ( $action === 'edit' && $client_id ) {
    $client = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM wp_clients WHERE client_id = %d", $client_id ) );
}
?>
<div class="wrap qr-erp-wrap">
    <h1><?php echo $action === 'edit' ? 'Edit Client' : 'Add New Client'; ?></h1>
    <div class="qr-erp-card">
        <form id="qr-client-form">
            <input type="hidden" name="action" value="qr_save_client">
            <input type="hidden" name="security" value="<?php echo wp_create_nonce('qr_generate_nonce'); ?>">
            <input type="hidden" name="client_id" value="<?php echo $client_id; ?>">

            <table class="form-table">
                <!-- Basic Info -->
                <tr><th colspan="2"><h3>Basic Details</h3></th></tr>
                <tr>
                    <th><label>Client Name <span style="color:red;">*</span></label></th>
                    <td><input type="text" name="client_name" value="<?php echo esc_attr($client->client_name ?? ''); ?>" class="regular-text"  pattern="[A-Za-z\s]+" title="Only alphabets and spaces allowed" required></td>
                </tr>
                <tr>
                    <th><label>QR ID Prefix (3-5 chars) <span style="color:red;">*</span></label></th>
                    <td><input type="text" name="qr_id_prefix" value="<?php echo esc_attr($client->qr_id_prefix ?? ''); ?>" class="regular-text"  pattern="[A-Za-z0-9]{3,5}" title="3 to 5 alphanumeric characters. No spaces or special characters." required></td>
                </tr>
                <tr>
                    <th><label>Client URL <span style="color:red;">*</span></label></th>
                    <td><input type="text" name="client_url" value="<?php echo esc_attr($client->client_url ?? ''); ?>" class="regular-text" required></td>
                </tr>
                <tr>
                    <th><label>Agreement Start Date <span style="color:red;">*</span></label></th>
                    <td><input type="date" name="agreement_start_date" value="<?php echo esc_attr($client->agreement_start_date ?? date('Y-m-d')); ?>" class="regular-text" required></td>
                </tr>
                <tr>
                    <th><label>Agreement End Date</label></th>
                    <td><input type="date" name="agreement_end_date" value="<?php echo esc_attr($client->agreement_end_date ?? ''); ?>" class="regular-text" ></td>
                </tr>
                
                <!-- Contact Person -->
                <tr><th colspan="2"><h3>Contact Person</h3></th></tr>
                <tr>
                    <th><label>Contact Name</label></th>
                    <td><input type="text" name="contact_person_name" value="<?php echo esc_attr($client->contact_person_name ?? ''); ?>" class="regular-text" ></td>
                </tr>
                <tr>
                    <th><label>Designation</label></th>
                    <td><input type="text" name="contact_person_designation" value="<?php echo esc_attr($client->contact_person_designation ?? ''); ?>" class="regular-text"></td>
                </tr>
                <tr>
                    <th><label>Contact Email (Client Login ID) <span style="color:red;">*</span></label></th>
                    <td><input type="email" name="contact_person_email" value="<?php echo esc_attr($client->contact_person_email ?? ''); ?>" class="regular-text" required></td>
                </tr>
                <tr>
                    <th><label>Login Password <?php if($client_id == 0) echo '<span style="color:red;">*</span>'; ?></label></th>
                    <td>
                        <input type="password" name="client_password" value="" class="regular-text" <?php if($client_id == 0) echo 'required'; ?>>
                        <?php if($client_id > 0) echo '<p class="description">Leave blank to keep the current password.</p>'; ?>
                    </td>
                </tr>
                <tr>
                    <th><label>Contact Phone</label></th>
                    <td><input type="text" name="contact_person_phone" value="<?php echo esc_attr($client->contact_person_phone ?? ''); ?>" class="regular-text"  pattern="[0-9]{10}" title="Must be exactly 10 digits"></td>
                </tr>

                <!-- Address -->
                <tr><th colspan="2"><h3>Address</h3></th></tr>
                <tr>
                    <th><label>Address Line 1</label></th>
                    <td><input type="text" name="address_line1" value="<?php echo esc_attr($client->address_line1 ?? ''); ?>" class="regular-text" ></td>
                </tr>
                <tr>
                    <th><label>Address Line 2</label></th>
                    <td><input type="text" name="address_line2" value="<?php echo esc_attr($client->address_line2 ?? ''); ?>" class="regular-text"></td>
                </tr>
                <tr>
                    <th><label>City</label></th>
                    <td><input type="text" name="city" value="<?php echo esc_attr($client->city ?? ''); ?>" class="regular-text" ></td>
                </tr>
                <tr>
                    <th><label>State</label></th>
                    <td><input type="text" name="state" value="<?php echo esc_attr($client->state ?? ''); ?>" class="regular-text" ></td>
                </tr>
                <tr>
                    <th><label>Postal Code</label></th>
                    <td><input type="text" name="postal_code" value="<?php echo esc_attr($client->postal_code ?? ''); ?>" class="regular-text" ></td>
                </tr>
                <tr>
                    <th><label>Country</label></th>
                    <td><input type="text" name="country" value="<?php echo esc_attr($client->country ?? 'India'); ?>" class="regular-text" ></td>
                </tr>

                <!-- Taxation / Identifiers -->
                <tr><th colspan="2"><h3>Taxation Details</h3></th></tr>
                <tr>
                    <th><label>PAN Number</label></th>
                    <td><input type="text" name="pan_number" value="<?php echo esc_attr($client->pan_number ?? ''); ?>" class="regular-text"></td>
                </tr>
                <tr>
                    <th><label>GST Number</label></th>
                    <td><input type="text" name="gst_number" value="<?php echo esc_attr($client->gst_number ?? ''); ?>" class="regular-text"></td>
                </tr>
                <tr>
                    <th><label>VAT Number</label></th>
                    <td><input type="text" name="vat_number" value="<?php echo esc_attr($client->vat_number ?? ''); ?>" class="regular-text"></td>
                </tr>
                <tr>
                    <th><label>Tax ID</label></th>
                    <td><input type="text" name="tax_id" value="<?php echo esc_attr($client->tax_id ?? ''); ?>" class="regular-text"></td>
                </tr>

                <!-- Status -->
                <tr><th colspan="2"><h3>Status</h3></th></tr>
                <tr>
                    <th><label>Status</label></th>
                    <td>
                        <select name="status">
                            <option value="active" <?php echo (!$client || $client->status == 'active') ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo ($client && $client->status == 'inactive') ? 'selected' : ''; ?>>Inactive (Suspended)</option>
                        </select>
                    </td>
                </tr>
            </table>
            
            <p class="submit">
                <button type="submit" class="button button-primary">Save Client</button>
                <a href="<?php echo esc_url(qr_erp_get_url("clients")); ?>" class="button button-secondary">Cancel</a>
            </p>
        </form>
    </div>
</div>



