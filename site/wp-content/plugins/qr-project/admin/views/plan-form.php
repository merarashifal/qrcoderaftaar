<?php
if ( ! defined( 'ABSPATH' ) ) exit;

$plan_id = isset( $_GET['id'] ) ? intval( $_GET['id'] ) : 0;
$plan    = null;

if ( $plan_id > 0 ) {
    $plan = QR_Project_Plans::get_plan( $plan_id );
}
?>
<div class="wrap qr-wrap">
    <h1><?php echo $plan ? 'Edit Plan: ' . esc_html( $plan->plan_name ) : 'Add New Plan'; ?></h1>

    <div class="qr-card" style="max-width: 700px; margin-top: 20px;">
        <form id="qr-plan-form">
            <input type="hidden" name="plan_id" value="<?php echo $plan_id; ?>">

            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><label for="plan_name">Plan Name <span class="required">*</span></label></th>
                    <td>
                        <input type="text" name="plan_name" id="plan_name" class="regular-text" value="<?php echo esc_attr( $plan->plan_name ?? '' ); ?>" required placeholder="e.g. Premium Monthly">
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="plan_code">Plan Code <span class="required">*</span></label></th>
                    <td>
                        <input type="text" name="plan_code" id="plan_code" class="regular-text" value="<?php echo esc_attr( $plan->plan_code ?? '' ); ?>" required placeholder="e.g. PREM30" style="text-transform: uppercase;">
                        <p class="description">Unique code string used internally and for API references.</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="price_inr">Price (INR) <span class="required">*</span></label></th>
                    <td>
                        <input type="number" step="0.01" min="0" name="price_inr" id="price_inr" class="regular-text" value="<?php echo esc_attr( $plan->price_inr ?? '0.00' ); ?>" required placeholder="e.g. 999.00">
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="duration_days">Plan Validity (Days) <span class="required">*</span></label></th>
                    <td>
                        <input type="number" min="1" name="duration_days" id="duration_days" class="regular-text" value="<?php echo esc_attr( $plan->duration_days ?? '30' ); ?>" required placeholder="e.g. 30">
                        <p class="description">Number of days this subscription plan remains active.</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="bundle_quantity">QR Codes in Bundle <span class="required">*</span></label></th>
                    <td>
                        <input type="number" min="1" name="bundle_quantity" id="bundle_quantity" class="regular-text" value="<?php echo esc_attr( $plan->bundle_quantity ?? '1' ); ?>" required placeholder="e.g. 5">
                        <p class="description">Number of item QR codes provided in a bundle pack under this plan.</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="is_active">Status</label></th>
                    <td>
                        <select name="is_active" id="is_active">
                            <option value="1" <?php selected( $plan->is_active ?? 1, 1 ); ?>>Active</option>
                            <option value="0" <?php selected( $plan->is_active ?? 1, 0 ); ?>>Suspended</option>
                        </select>
                    </td>
                </tr>
            </table>

            <p class="submit">
                <button type="submit" class="button button-primary" id="btn-save-plan">Save Plan</button>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=qr-project-plans' ) ); ?>" class="button button-secondary">Cancel</a>
            </p>
        </form>
    </div>
</div>
