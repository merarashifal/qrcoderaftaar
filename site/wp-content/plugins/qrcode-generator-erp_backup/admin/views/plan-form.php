<?php
if ( ! defined( 'ABSPATH' ) ) exit;
global $wpdb;

$action = $_GET['action'] ?? 'add';
$plan_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$plan = null;

$active_qrs = 0;
if ( $action === 'edit' && $plan_id ) {
    $plan = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM wp_plans WHERE plan_id = %d", $plan_id ) );
    $active_qrs = $wpdb->get_var( $wpdb->prepare("SELECT COUNT(*) FROM wp_qr_codes WHERE plan_id = %d AND status = 'activated'", $plan_id) );
}
?>
<div class="wrap qr-erp-wrap">
    <h1><?php echo $action === 'edit' ? 'Edit Plan' : 'Add New Plan'; ?></h1>
    
    <?php if ( $active_qrs > 0 ) : ?>
        <div class="notice notice-warning inline" style="margin-bottom:20px;">
            <p><strong>Note:</strong> This plan has <strong><?php echo $active_qrs; ?> active QR code(s)</strong>. To protect live associations, you can only edit the <strong>Plan Name</strong>. Code, Price, Duration, and Status have been locked.</p>
        </div>
    <?php endif; ?>

    <div class="qr-erp-card">
        <form id="qr-plan-form">
            <input type="hidden" name="action" value="qr_save_plan">
            <input type="hidden" name="security" value="<?php echo wp_create_nonce('qr_generate_nonce'); ?>">
            <input type="hidden" name="plan_id" value="<?php echo $plan_id; ?>">

            <table class="form-table">
                <tr>
                    <th><label>Plan Name <span style="color:red;">*</span></label></th>
                    <td><input type="text" name="plan_name" value="<?php echo esc_attr($plan->plan_name ?? ''); ?>" class="regular-text"  pattern="[A-Za-z0-9\s]+" title="Only alphanumeric characters and spaces allowed" required></td>
                </tr>
                <tr>
                    <th><label>Plan Code <span style="color:red;">*</span></label></th>
                    <td><input type="text" name="plan_code" value="<?php echo esc_attr($plan->plan_code ?? ''); ?>" class="regular-text" pattern="[A-Za-z0-9]+" title="Only alphanumeric characters without spaces allowed" required <?php echo $active_qrs > 0 ? 'readonly style="background:#f0f0f1;"' : ''; ?>></td>
                </tr>
                <tr>
                    <th><label>Price (INR) <span style="color:red;">*</span></label></th>
                    <td><input type="number" name="price_inr" value="<?php echo esc_attr($plan->price_inr ?? ''); ?>" class="regular-text" required <?php echo $active_qrs > 0 ? 'readonly style="background:#f0f0f1;"' : ''; ?>></td>
                </tr>
                <tr>
                    <th><label>Duration (Days) <span style="color:red;">*</span></label></th>
                    <td><input type="number" name="duration_days" value="<?php echo esc_attr($plan->duration_days ?? 30); ?>" class="regular-text" required <?php echo $active_qrs > 0 ? 'readonly style="background:#f0f0f1;"' : ''; ?>></td>
                </tr>
                <tr>
                    <th><label>Status</label></th>
                    <td>
                        <?php if ( $active_qrs > 0 ) : ?>
                            <input type="hidden" name="is_active" value="<?php echo esc_attr($plan->is_active ?? 1); ?>">
                            <select disabled style="background:#f0f0f1;">
                        <?php else : ?>
                            <select name="is_active">
                        <?php endif; ?>
                            <option value="1" <?php echo (!$plan || $plan->is_active == 1) ? 'selected' : ''; ?>>Active</option>
                            <option value="0" <?php echo ($plan && $plan->is_active == 0) ? 'selected' : ''; ?>>Suspended</option>
                        </select>
                    </td>
                </tr>
            </table>
            
            <p class="submit">
                <button type="submit" class="button button-primary">Save Plan</button>
                <a href="<?php echo esc_url(qr_erp_get_url("plans")); ?>" class="button button-secondary">Cancel</a>
            </p>
        </form>
    </div>
</div>


