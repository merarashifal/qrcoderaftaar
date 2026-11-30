<?php
$file = 'c:/xampp/htdocs/QRCode/wp-content/plugins/qrcode-generator-erp/admin/views/clients.php';
$content = file_get_contents($file);

// Cut off the old script
$pos = strpos($content, '<script>');
$content = substr($content, 0, $pos);

$script = <<<'EOT'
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
        }).done(function(res) {
            if (res.success) {
                $("#drilldown-modal-content").html(res.data.html);
            } else {
                $("#drilldown-modal-content").html("<p style='color:red;'>Error loading data.</p>");
            }
        }).fail(function(xhr) {
            $("#drilldown-modal-content").html("<p style='color:red;'>AJAX Error: " + xhr.status + " - " + xhr.statusText + "</p>");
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
        }).done(function(res) {
            if (res.success) {
                $("#drilldown-modal-content").html(res.data.html);
            } else {
                $("#drilldown-modal-content").html("<p style='color:red;'>Error loading data.</p>");
            }
        }).fail(function(xhr) {
            $("#drilldown-modal-content").html("<p style='color:red;'>AJAX Error: " + xhr.status + " - " + xhr.statusText + "</p>");
        });
    });

    $("#close-drilldown-modal").on("click", function() {
        $("#client-drilldown-modal").hide();
    });
});
</script>
EOT;

file_put_contents($file, $content . $script);
echo "Script successfully restored and fixed!\n";
