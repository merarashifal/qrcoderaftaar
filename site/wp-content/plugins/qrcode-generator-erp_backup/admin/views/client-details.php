<?php
if ( ! defined( 'ABSPATH' ) ) exit;
global $wpdb;

$client_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$client = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM wp_clients WHERE client_id = %d", $client_id ) );

if ( ! $client ) {
    echo "<h2>Client not found</h2>";
    exit;
}

// Get QR Counts
$total_qrs = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM wp_qr_codes WHERE client_id = %d", $client_id));
$active_qrs = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM wp_qr_codes WHERE client_id = %d AND status = 'activated'", $client_id));
$suspended_qrs = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM wp_qr_codes WHERE client_id = %d AND status = 'deactivated'", $client_id));
?>
<div class="wrap qr-erp-wrap">
    <h1 style="display:flex; justify-content:space-between; align-items:center;">
        Client Profile: <?php echo esc_html($client->client_name); ?>
        <div>
            <a href="<?php echo esc_url(qr_erp_get_url('clients', ['action'=>'edit', 'id'=>$client->client_id])); ?>" class="button button-primary">Edit Client</a>
            <?php if ( $client->status === 'active' ) : ?>
                <button class="button qr-toggle-client-btn" data-id="<?php echo $client->client_id; ?>" data-status="inactive" style="color:#b32d2e; border-color:#b32d2e;">Suspend</button>
            <?php else : ?>
                <button class="button qr-toggle-client-btn" data-id="<?php echo $client->client_id; ?>" data-status="active" style="color:#007cba; border-color:#007cba;">Reactivate</button>
            <?php endif; ?>
            <a href="<?php echo esc_url(qr_erp_get_url('clients')); ?>" class="button">Back to List</a>
        </div>
    </h1>

    <h2 class="nav-tab-wrapper qr-tabs-wrapper" style="margin-top: 20px; border-bottom: 1px solid #c3c4c7; padding-bottom:0;">
        <a href="#tab-profile" class="nav-tab nav-tab-active" onclick="switchClientTab('profile'); return false;">Profile Details</a>
        <a href="#tab-plans" class="nav-tab" onclick="switchClientTab('plans'); return false;">Associated Plans</a>
    </h2>

    <div id="tab-profile" class="client-tab-content active" style="display:block; margin-top:20px;">
        <div class="qr-profile-grid">
        <!-- Card 1: Overview -->
        <div class="qr-erp-card qr-profile-card">
            <h3><span class="dashicons dashicons-visibility"></span> Overview</h3>
            <ul class="qr-profile-list">
                <li><strong>Status:</strong> <span class="qr-erp-badge badge-<?php echo esc_attr( $client->status ); ?>"><?php echo ucfirst( esc_html( $client->status ) ); ?></span></li>
                <li><strong>QR Prefix:</strong> <?php echo esc_html($client->qr_id_prefix); ?></li>
                <li><strong>Client URL:</strong> <a href="<?php echo esc_attr($client->client_url); ?>" target="_blank"><?php echo esc_html($client->client_url); ?></a></li>
                <li><strong>Agreement:</strong> <?php echo esc_html($client->agreement_start_date); ?> to <?php echo esc_html($client->agreement_end_date); ?></li>
            </ul>
        </div>

        <!-- Card 2: Contact Person -->
        <div class="qr-erp-card qr-profile-card">
            <h3><span class="dashicons dashicons-businessman"></span> Contact Person</h3>
            <ul class="qr-profile-list">
                <li><strong>Name:</strong> <?php echo esc_html($client->contact_person_name); ?></li>
                <li><strong>Designation:</strong> <?php echo esc_html($client->contact_person_designation); ?></li>
                <li><strong>Email:</strong> <a href="mailto:<?php echo esc_attr($client->contact_person_email); ?>"><?php echo esc_html($client->contact_person_email); ?></a></li>
                <li><strong>Phone:</strong> <?php echo esc_html($client->contact_person_phone); ?></li>
            </ul>
        </div>

        <!-- Card 3: Address -->
        <div class="qr-erp-card qr-profile-card">
            <h3><span class="dashicons dashicons-location"></span> Location</h3>
            <p class="qr-profile-text">
                <?php echo esc_html($client->address_line1); ?><br>
                <?php if($client->address_line2) echo esc_html($client->address_line2) . '<br>'; ?>
                <?php echo esc_html($client->city . ', ' . $client->state . ' ' . $client->postal_code); ?><br>
                <?php echo esc_html($client->country); ?>
            </p>
        </div>

        <!-- Card 4: Taxation -->
        <div class="qr-erp-card qr-profile-card">
            <h3><span class="dashicons dashicons-media-text"></span> Tax & Legal</h3>
            <ul class="qr-profile-list">
                <li><strong>PAN:</strong> <?php echo esc_html($client->pan_number ?: 'N/A'); ?></li>
                <li><strong>GST:</strong> <?php echo esc_html($client->gst_number ?: 'N/A'); ?></li>
                <li><strong>VAT:</strong> <?php echo esc_html($client->vat_number ?: 'N/A'); ?></li>
                <li><strong>Tax ID:</strong> <?php echo esc_html($client->tax_id ?: 'N/A'); ?></li>
            </ul>
        </div>
    </div>

    <!-- Stats Boxes -->
    <div style="display: flex; gap: 20px; margin-bottom: 20px;">
        <div class="qr-erp-stat-box" id="btn-view-client-qrs" data-client-id="<?php echo $client->client_id; ?>" style="flex:1; background:#fff; padding:20px; text-align:center; border:1px solid #ccd0d4; border-radius:4px; cursor:pointer; box-shadow:0 1px 1px rgba(0,0,0,.04);">
            <h3 style="margin:0 0 10px; font-size:16px;">Total QRs Generated</h3>
            <span style="font-size:24px; font-weight:bold; color:#0073aa;"><?php echo absint($total_qrs); ?></span>
            <p style="margin:10px 0 0; font-size:12px; color:#666;">(Click to view details)</p>
        </div>
        <div class="qr-erp-stat-box" id="btn-view-active-qrs" style="flex:1; background:#fff; padding:20px; text-align:center; border:1px solid #ccd0d4; border-radius:4px; cursor:pointer; box-shadow:0 1px 1px rgba(0,0,0,.04);">
            <h3 style="margin:0 0 10px; font-size:16px;">Active QRs</h3>
            <span style="font-size:24px; font-weight:bold; color:#46b450;"><?php echo absint($active_qrs); ?></span>
            <p style="margin:10px 0 0; font-size:12px; color:#666;">(Click to view details)</p>
        </div>
        <div class="qr-erp-stat-box" id="btn-view-suspended-qrs" style="flex:1; background:#fff; padding:20px; text-align:center; border:1px solid #ccd0d4; border-radius:4px; cursor:pointer; box-shadow:0 1px 1px rgba(0,0,0,.04);">
            <h3 style="margin:0 0 10px; font-size:16px;">Suspended QRs</h3>
            <span style="font-size:24px; font-weight:bold; color:#dc3232;"><?php echo absint($suspended_qrs); ?></span>
            <p style="margin:10px 0 0; font-size:12px; color:#666;">(Click to view details)</p>
        </div>
    </div>
    </div> <!-- Close Profile Details Tab -->

    <!-- Associated Plans Tab -->
    <div id="tab-plans" class="client-tab-content" style="display:none; margin-top:20px;">
        <div class="qr-erp-card">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; padding:20px; padding-bottom:0;">
                <h3 style="margin:0;">Client Subscription Plans</h3>
                <button type="button" class="button button-primary" id="btn-assign-plan">Assign New Plan</button>
            </div>
            
            <table class="qr-erp-table" style="width:100%; text-align:left;">
                <thead>
                    <tr>
                        <th>Plan Name</th>
                        <th>Status</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Price Override</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $client_plans = $wpdb->get_results($wpdb->prepare("
                        SELECT cp.*, p.plan_name 
                        FROM wp_client_plans cp 
                        JOIN wp_plans p ON cp.plan_id = p.plan_id 
                        WHERE cp.client_id = %d 
                        ORDER BY cp.client_plan_id DESC
                    ", $client_id));
                    
                    if(empty($client_plans)): ?>
                        <tr><td colspan="6" style="text-align:center;">No plans associated yet.</td></tr>
                    <?php else: foreach($client_plans as $cplan): ?>
                        <tr>
                            <td><strong><?php echo esc_html($cplan->plan_name); ?></strong></td>
                            <td>
                                <?php if($cplan->status === 'active'): ?>
                                    <span style="color:#22543d; font-weight:bold; background:#c6f6d5; padding:2px 8px; border-radius:10px; font-size:11px;">Active</span>
                                <?php else: ?>
                                    <span style="color:#742a2a; font-weight:bold; background:#fed7d7; padding:2px 8px; border-radius:10px; font-size:11px;">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo esc_html($cplan->start_date ?: '-'); ?></td>
                            <td><?php echo esc_html($cplan->end_date ?: '-'); ?></td>
                            <td><?php echo $cplan->price_inr_override ? '₹'.esc_html($cplan->price_inr_override) : "-"; ?></td>
                            <td>
                                <button class="button btn-edit-cplan" data-cplan='<?php echo esc_attr(json_encode($cplan)); ?>'>Edit</button>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div> <!-- Close Plans Tab -->
</div> <!-- Close wrap -->

<!-- Modal for Assigning/Editing Plan -->
<div id="modal-assign-plan" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:99999;">
    <div style="background:#fff; width:500px; margin: 100px auto; padding:20px; border-radius:4px; box-shadow:0 4px 6px rgba(0,0,0,0.1);">
        <h2 id="modal-assign-title" style="margin-top:0;">Assign Plan</h2>
        <form id="form-assign-plan">
            <input type="hidden" name="action" value="qr_save_client_plan">
            <input type="hidden" name="security" value="<?php echo wp_create_nonce('qr_generate_nonce'); ?>">
            <input type="hidden" name="client_id" value="<?php echo $client_id; ?>">
            <input type="hidden" name="client_plan_id" id="inp_client_plan_id" value="0">
            
            <table class="form-table">
                <tr>
                    <th><label>Select Plan</label></th>
                    <td>
                        <select name="plan_id" id="inp_plan_id" required style="width:100%;">
                            <?php
                            $all_plans = $wpdb->get_results("SELECT plan_id, plan_name FROM wp_plans WHERE is_active = 1");
                            foreach($all_plans as $p) {
                                echo '<option value="'.$p->plan_id.'">'.esc_html($p->plan_name).'</option>';
                            }
                            ?>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th><label>Status</label></th>
                    <td>
                        <select name="status" id="inp_status" style="width:100%;">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th><label>Start Date</label></th>
                    <td><input type="date" name="start_date" id="inp_start_date" style="width:100%;"></td>
                </tr>
                <tr>
                    <th><label>End Date</label></th>
                    <td><input type="date" name="end_date" id="inp_end_date" style="width:100%;"></td>
                </tr>
                <tr>
                    <th><label>Price Override (INR)</label></th>
                    <td><input type="number" name="price_inr_override" id="inp_price_inr" style="width:100%;" placeholder="Leave blank to use default"></td>
                </tr>
                <tr>
                    <th><label>Notes</label></th>
                    <td><textarea name="notes" id="inp_notes" style="width:100%; height:60px;"></textarea></td>
                </tr>
            </table>
            <div style="margin-top:20px; text-align:right;">
                <button type="button" class="button" onclick="jQuery('#modal-assign-plan').hide();">Cancel</button>
                <button type="submit" class="button button-primary">Save Association</button>
            </div>
        </form>
    </div>
</div>

<script>
function switchClientTab(tabName) {
    jQuery(".nav-tab").removeClass("nav-tab-active");
    jQuery("a[href='#tab-"+tabName+"']").addClass("nav-tab-active");
    jQuery(".client-tab-content").hide();
    jQuery("#tab-"+tabName).show();
}

jQuery(document).ready(function($){
    $("#btn-assign-plan").on("click", function(){
        $("#form-assign-plan")[0].reset();
        $("#inp_client_plan_id").val("0");
        $("#modal-assign-title").text("Assign Plan to Client");
        $("#modal-assign-plan").show();
    });
    
    $(".btn-edit-cplan").on("click", function(){
        var cplan = $(this).data("cplan");
        $("#inp_client_plan_id").val(cplan.client_plan_id);
        $("#inp_plan_id").val(cplan.plan_id);
        $("#inp_status").val(cplan.status);
        $("#inp_start_date").val(cplan.start_date);
        $("#inp_end_date").val(cplan.end_date);
        $("#inp_price_inr").val(cplan.price_inr_override);
        $("#inp_notes").val(cplan.notes);
        $("#modal-assign-title").text("Edit Plan Association");
        $("#modal-assign-plan").show();
    });
    
    $("#form-assign-plan").on("submit", function(e){
        e.preventDefault();
        var data = $(this).serialize();
        $.post(ajaxurl, data, function(res){
            if(res.success){
                alert(res.data);
                window.location.reload();
            } else {
                alert(res.data || "Error saving plan association.");
            }
        });
    });
});
</script><!-- Modal for Client QRs -->
<div id="client-qrs-modal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.6); z-index:9999;">
    <div style="background:#fff; width:90%; max-width:1200px; margin:50px auto; padding:20px; border-radius:5px; max-height:85vh; overflow-y:auto; position:relative;">
        <span id="close-client-qrs-modal" style="position:absolute; top:15px; right:20px; font-size:24px; cursor:pointer; font-weight:bold;">&times;</span>
        <h2>QR Codes for <?php echo esc_html($client->client_name); ?></h2>
        
        <div style="background:#f9f9f9; padding:15px; border:1px solid #ddd; margin-bottom:15px;">
            <form id="client-qr-filter-form" style="display:flex; flex-wrap:wrap; gap:15px; align-items:flex-end;">
                <!-- We set action dynamically via JS for export, or via AJAX for filtering -->
                <input type="hidden" name="action" value="qr_get_client_qrs">
                <input type="hidden" name="security" value="<?php echo wp_create_nonce('qr_generate_nonce'); ?>">
                <input type="hidden" name="client_id" value="<?php echo $client->client_id; ?>">
                
                <label>
                    Status<br>
                    <select name="status" id="modal_filter_status">
                        <option value="">All</option>
                        <option value="generated">Generated</option>
                        <option value="activated">Activated</option>
                        <option value="deactivated">Suspended</option>
                    </select>
                </label>
                <label>
                    Code Number<br>
                    <input type="text" name="code_number" placeholder="RCCPL...">
                </label>
                <div style="border:1px solid #ddd; padding:10px; background:#fff;">
                    <strong>Date Generated</strong><br>
                    <input type="date" name="gen_start"> to <input type="date" name="gen_end">
                </div>
                <div style="border:1px solid #ddd; padding:10px; background:#fff;">
                    <strong>Date Activated</strong><br>
                    <input type="date" name="act_start"> to <input type="date" name="act_end">
                </div>
                <div style="border:1px solid #ddd; padding:10px; background:#fff;">
                    <strong>Date Suspended</strong><br>
                    <input type="date" name="susp_start"> to <input type="date" name="susp_end">
                </div>
                <button type="button" id="btn_modal_filter" class="button button-primary">Apply Filters</button>
                <button type="button" id="btn_modal_export_csv" class="button button-secondary">Export Excel</button>
                <button type="button" id="btn_modal_export_pdf" class="button button-secondary">Export PDF</button>
            </form>
        </div>

        <table class="qr-erp-table" style="width:100%; text-align:left;">
            <thead>
                <tr>
                    <th>Image</th>
                    <th>Code Number</th>
                    <th>Mapped Link</th>
                    <th>Status</th>
                    <th>Generated On</th>
                    <th>Activated On</th>
                    <th>Suspended On</th>
                </tr>
            </thead>
            <tbody id="client-qrs-tbody">
                <tr><td colspan="7">Loading...</td></tr>
            </tbody>
        </table>
    </div>
</div>

