<?php
// Append HTML and JS to clients.php

$content = <<<EOT

</div>
<!-- Client Plan Summary Modal -->
<div id="client-drilldown-modal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.6); z-index:99999;">
    <div style="background:#fff; width:90%; max-width:1100px; margin:50px auto; padding:20px; border-radius:5px; max-height:85vh; overflow-y:auto; position:relative;">
        <span id="close-drilldown-modal" style="position:absolute; top:15px; right:20px; font-size:24px; cursor:pointer; font-weight:bold;">&times;</span>
        <h2 id="drilldown-modal-title" style="margin-top:0; border-bottom:1px solid #ddd; padding-bottom:10px;">Client Plan Summary</h2>
        <div id="drilldown-modal-content">
            <p>Loading...</p>
        </div>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    // Open Summary Modal
    $(document).on("click", ".view-client-plan-summary", function(e) {
        e.preventDefault();
        var clientId = $(this).data("client-id");
        
        $("#drilldown-modal-title").text("Client Plan Summary");
        $("#drilldown-modal-content").html("<p>Loading...</p>");
        $("#client-drilldown-modal").show();
        
        $.post(ajaxurl, {
            action: 'qr_get_client_plan_summary',
            client_id: clientId,
            security: '<?php echo wp_create_nonce("qr_generate_nonce"); ?>'
        }, function(res) {
            if (res.success) {
                $("#drilldown-modal-content").html(res.data.html);
            } else {
                $("#drilldown-modal-content").html("<p style='color:red;'>Error loading data.</p>");
            }
        });
    });

    // Drill down to detailed QR list
    $(document).on("click", ".view-client-qr-details", function(e) {
        e.preventDefault();
        var clientId = $(this).data("client-id");
        var planId = $(this).data("plan-id");
        var filter = $(this).data("filter");
        
        $("#drilldown-modal-title").html('<a href="#" class="view-client-plan-summary" data-client-id="'+clientId+'" style="margin-right:15px; text-decoration:none;">&larr; Back to Summary</a> Detailed QR List (' + filter + ')');
        $("#drilldown-modal-content").html("<p>Loading details...</p>");
        
        $.post(ajaxurl, {
            action: 'qr_get_client_qr_details',
            client_id: clientId,
            plan_id: planId,
            filter: filter,
            security: '<?php echo wp_create_nonce("qr_generate_nonce"); ?>'
        }, function(res) {
            if (res.success) {
                $("#drilldown-modal-content").html(res.data.html);
            } else {
                $("#drilldown-modal-content").html("<p style='color:red;'>Error loading data.</p>");
            }
        });
    });

    $("#close-drilldown-modal").on("click", function() {
        $("#client-drilldown-modal").hide();
    });
});
</script>
EOT;

$file = 'c:/xampp/htdocs/QRCode/wp-content/plugins/qrcode-generator-erp/admin/views/clients.php';
// Remove </div> from the end if it exists, so we can append cleanly
$current = file_get_contents($file);
$current = preg_replace('/<\/div>\s*$/', '', $current);
file_put_contents($file, $current . "\n" . $content);
echo "Appended";
