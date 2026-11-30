<?php
if ( ! defined( 'ABSPATH' ) ) exit;
global $wpdb;

$plan_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$plan_id) {
    echo '<div class="wrap"><h1>Invalid Plan ID</h1></div>';
    return;
}

$plan = $wpdb->get_row($wpdb->prepare("SELECT plan_name, duration_days FROM wp_plans WHERE plan_id = %d", $plan_id));
if (!$plan) {
    echo '<div class="wrap"><h1>Plan not found</h1></div>';
    return;
}
?>
<div class="wrap qr-erp-wrap">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
        <h1><a href="<?php echo esc_url(qr_erp_get_url('plans')); ?>" class="page-title-action" style="margin-left:0; margin-right:15px;">&larr; Back to Plans</a> Reports for Plan: <span style="color:#007cba;"><?php echo esc_html($plan->plan_name); ?></span></h1>
        
        <form id="form-export-plan-report" method="POST" action="<?php echo admin_url('admin-ajax.php'); ?>" target="_blank" style="margin:0;">
            <input type="hidden" name="action" value="qr_export_plan_report">
            <input type="hidden" name="report_type" id="export_report_type" value="summary">
            <input type="hidden" name="export_format" id="export_format" value="csv">
            <input type="hidden" name="plan_id" id="export_plan_id" value="<?php echo $plan_id; ?>">
            <input type="hidden" name="client_ids" id="export_client_ids" value="">
            
            <button type="button" class="button btn-export" data-format="csv">Export Excel (CSV)</button>
            <button type="button" class="button btn-export" data-format="pdf" style="margin-left:5px;">Export PDF</button>
        </form>
    </div>

    <!-- Tabs -->
    <h2 class="nav-tab-wrapper qr-tabs-wrapper" style="margin-top: 0; border-bottom: 1px solid #c3c4c7; padding-bottom:0;">
        <a href="#tab-summary" class="nav-tab nav-tab-active" onclick="switchReportTab('summary'); return false;">Summary by Client</a>
        <a href="#tab-detailed" class="nav-tab" onclick="switchReportTab('detailed'); return false;">Detailed QR List</a>
    </h2>

    <!-- Summary Tab -->
    <div id="tab-summary" class="report-tab-content active" style="display:block; margin-top:20px;">
        <div class="qr-erp-card">
            <div style="margin-bottom:15px;">
                <button type="button" class="button button-primary" id="btn-view-detailed">View Detailed Report for Selected Clients</button>
                <span style="color:#666; margin-left:10px;">(Check the boxes below and click this button to drill down)</span>
            </div>
            <div id="summary-content">
                <p>Loading clients...</p>
            </div>
        </div>
    </div>

    <!-- Detailed Tab -->
    <div id="tab-detailed" class="report-tab-content" style="display:none; margin-top:20px;">
        <div class="qr-erp-card">
            <div style="margin-bottom:15px;">
                <h3 style="margin:0; font-size:16px;" id="detailed-report-heading">Detailed QRs</h3>
                <p style="margin:5px 0 0 0; color:#666;">Showing results for the selected clients.</p>
            </div>
            <div id="detailed-content">
                <p>No clients selected yet. Please select clients from the Summary tab.</p>
            </div>
        </div>
    </div>

</div>

<script>
var currentPlanId = <?php echo $plan_id; ?>;
var currentDuration = <?php echo intval($plan->duration_days); ?>;

function switchReportTab(tabName) {
    jQuery(".nav-tab").removeClass("nav-tab-active");
    jQuery("a[href='#tab-"+tabName+"']").addClass("nav-tab-active");
    jQuery(".report-tab-content").hide();
    jQuery("#tab-"+tabName).show();
    jQuery("#export_report_type").val(tabName);
}

jQuery(document).ready(function($){
    
    // Load summary on init
    loadSummaryReport();

    function loadSummaryReport() {
        $.post(ajaxurl, {
            action: 'qr_plan_report_clients',
            plan_id: currentPlanId
        }, function(res) {
            if(res.success) {
                $("#summary-content").html(res.data.html);
                
                // Select All logic
                $("#select-all-clients").on("change", function(){
                    $(".client-checkbox").prop("checked", $(this).prop("checked"));
                    updateExportClientIds();
                });
                $(".client-checkbox").on("change", updateExportClientIds);
                
                // Clicking a client name goes to detailed report for JUST that client
                $(".link-client-details").on("click", function(e){
                    e.preventDefault();
                    var cid = $(this).data("client-id");
                    $(".client-checkbox").prop("checked", false); // uncheck all
                    $(".client-checkbox[value='"+cid+"']").prop("checked", true); // check this one
                    updateExportClientIds();
                    
                    switchReportTab('detailed');
                    loadDetailedReport();
                });
                
                updateExportClientIds();
            } else {
                $("#summary-content").html("<p style='color:red;'>Error loading data.</p>");
            }
        });
    }

    $("#btn-view-detailed").on("click", function(){
        if ($(".client-checkbox:checked").length === 0) {
            alert("Please select at least one client first.");
            return;
        }
        switchReportTab('detailed');
        loadDetailedReport();
    });

    function loadDetailedReport() {
        var selectedIds = $("#export_client_ids").val();
        $("#detailed-content").html("<p>Loading details...</p>");
        
        $.post(ajaxurl, {
            action: 'qr_plan_report_details',
            plan_id: currentPlanId,
            client_ids: selectedIds,
            duration: currentDuration
        }, function(res) {
            if(res.success) {
                $("#detailed-content").html(res.data.html);
            } else {
                $("#detailed-content").html("<p style='color:red;'>Error loading data.</p>");
            }
        });
    }

    function updateExportClientIds() {
        var ids = [];
        $(".client-checkbox:checked").each(function(){
            ids.push($(this).val());
        });
        $("#export_client_ids").val(ids.join(","));
    }

    $(".btn-export").on("click", function(){
        $("#export_format").val($(this).data("format"));
        if ($("#export_report_type").val() === "summary" && $(".client-checkbox:checked").length === 0) {
            // If summary view and none selected, let it pass empty (meaning ALL)
        }
        $("#form-export-plan-report").submit();
    });

    // Customer details modal logic
    $(document).on("click", ".view-customer-details-modal", function(e){
        e.preventDefault();
        var cid = $(this).data("customer-id");
        $("#customer-details-content").html("<p>Loading customer details...</p>");
        $("#customer-details-modal").show();
        
        $.post(ajaxurl, {
            action: 'qr_get_customer_qr_details',
            customer_id: cid
        }, function(res) {
            if(res.success) {
                $("#customer-details-content").html(res.data.html);
            } else {
                $("#customer-details-content").html("<p style='color:red;'>" + (res.data || "Error loading details.") + "</p>");
            }
        });
    });

    $("#close-customer-details-modal").on("click", function(){
        $("#customer-details-modal").hide();
    });
});
</script>

<!-- Customer Details Modal -->
<div id="customer-details-modal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.6); z-index:99999;">
    <div style="background:#fff; width:90%; max-width:800px; margin:50px auto; padding:20px; border-radius:5px; max-height:85vh; overflow-y:auto; position:relative;">
        <span id="close-customer-details-modal" style="position:absolute; top:15px; right:20px; font-size:24px; cursor:pointer; font-weight:bold;">&times;</span>
        <h2 style="margin-top:0; border-bottom:1px solid #ddd; padding-bottom:10px;">Customer QR History</h2>
        <div id="customer-details-content">
            <p>Loading...</p>
        </div>
    </div>
</div>
