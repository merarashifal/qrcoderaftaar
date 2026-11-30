<?php
if ( ! defined( 'ABSPATH' ) ) exit;
global $wpdb;

$action = $_GET['action'] ?? 'add';
$customer_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$customer = null;

if ( $action === 'edit' && $customer_id ) {
    $user = get_userdata( $customer_id );
    if ( $user ) {
        $customer = new stdClass();
        $customer->name = $user->display_name;
        $customer->email = $user->user_email;
        $customer->primary_mobile = get_user_meta( $customer_id, 'qr_primary_mobile', true );
        $customer->client_id = get_user_meta( $customer_id, 'qr_client_id', true );
        $customer->status = get_user_meta( $customer_id, 'qr_customer_status', true );
    }
}

$clients = $wpdb->get_results("SELECT client_id, client_name FROM wp_clients WHERE status = 'active'");
?>
<div class="wrap qr-erp-wrap">
    <h1><?php echo $action === 'edit' ? 'Edit Customer' : 'Add New Customer'; ?></h1>
    <div class="qr-erp-card">
        <form id="qr-customer-form">
            <input type="hidden" name="action" value="qr_save_customer">
            <input type="hidden" name="security" value="<?php echo wp_create_nonce('qr_generate_nonce'); ?>">
            <input type="hidden" name="customer_id" value="<?php echo $customer_id; ?>">

            <table class="form-table">
                <tr>
                    <th><label>Full Name <span style="color:red;">*</span></label></th>
                    <td><input type="text" name="name" value="<?php echo esc_attr($customer->name ?? ''); ?>" class="regular-text"  pattern="[A-Za-z\s]+" title="Only alphabets and spaces allowed" required></td>
                </tr>
                <tr>
                    <th><label>Mobile Number <span style="color:red;">*</span></label></th>
                    <td><input type="text" name="primary_mobile" value="<?php echo esc_attr($customer->primary_mobile ?? ''); ?>" class="regular-text"  pattern="[0-9]{10}" title="Must be exactly 10 digits" required></td>
                </tr>
                <tr>
                    <th><label>Email</label></th>
                    <td><input type="email" name="email" value="<?php echo esc_attr($customer->email ?? ''); ?>" class="regular-text"></td>
                </tr>
                <tr>
                    <th><label>Password <?php if($action !== 'edit') echo '<span style="color:red;">*</span>'; ?></label></th>
                    <td>
                        <input type="password" name="password" class="regular-text" <?php if($action !== 'edit') echo 'required'; ?>>
                        <?php if($action === 'edit'): ?>
                            <p class="description">Leave blank to keep the current password.</p>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <th><label>Assign to Client <span style="color:red;">*</span></label></th>
                    <td>
                        <select name="client_id" required>
                            <option value="">-- Select Client --</option>
                            <?php foreach($clients as $c): ?>
                                <option value="<?php echo $c->client_id; ?>" <?php echo ($customer && $customer->client_id == $c->client_id) ? 'selected' : ''; ?>>
                                    <?php echo esc_html($c->client_name); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th><label>Status</label></th>
                    <td>
                        <select name="status">
                            <option value="active" <?php echo ($customer && $customer->status == 'active') ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo ($customer && $customer->status == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                            <option value="suspended" <?php echo ($customer && $customer->status == 'suspended') ? 'selected' : ''; ?>>Suspended</option>
                        </select>
                    </td>
                </tr>
            </table>
            
            <p class="submit">
                <button type="submit" class="button button-primary">Save Customer</button>
                <a href="<?php echo esc_url(qr_erp_get_url("customers")); ?>" class="button button-secondary">Cancel</a>
            </p>
        </form>
    </div>
</div>



