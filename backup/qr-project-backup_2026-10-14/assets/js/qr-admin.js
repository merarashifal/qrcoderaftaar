jQuery(document).ready(function($) {

    // 1. Save Plan AJAX
    $("#qr-plan-form").on("submit", function(e) {
        e.preventDefault();
        var $btn = $("#btn-save-plan");
        $btn.prop("disabled", true).text("Saving...");

        var formData = $(this).serialize() + "&action=qr_save_plan&security=" + qrAdmin.nonce;

        $.post(qrAdmin.ajaxurl, formData, function(response) {
            $btn.prop("disabled", false).text("Save Plan");
            if (response.success) {
                alert(response.data.message);
                window.location.href = "admin.php?page=qr-project-plans";
            } else {
                alert(response.data.message || "An error occurred.");
            }
        }).fail(function() {
            $btn.prop("disabled", false).text("Save Plan");
            alert("Network or server error.");
        });
    });

    // 2. Toggle Plan Status
    $(document).on("click", ".qr-toggle-plan-btn", function(e) {
        e.preventDefault();
        var planId = $(this).data("id");
        var status = $(this).data("status");
        var $btn = $(this);

        if (!confirm("Are you sure you want to change this plan's status?")) {
            return;
        }

        $btn.prop("disabled", true);

        $.post(qrAdmin.ajaxurl, {
            action: "qr_toggle_plan_status",
            security: qrAdmin.nonce,
            plan_id: planId,
            status: status
        }, function(response) {
            if (response.success) {
                location.reload();
            } else {
                alert(response.data.message || "An error occurred.");
                $btn.prop("disabled", false);
            }
        });
    });

    // 3. Delete Plan AJAX
    $(document).on("click", ".qr-delete-plan-btn", function(e) {
        e.preventDefault();
        var planId = $(this).data("id");
        var planName = $(this).data("name");

        if (!confirm("Are you sure you want to delete plan '" + planName + "'? This action cannot be undone.")) {
            return;
        }

        $.post(qrAdmin.ajaxurl, {
            action: "qr_delete_plan",
            security: qrAdmin.nonce,
            plan_id: planId
        }, function(response) {
            if (response.success) {
                alert(response.data.message);
                location.reload();
            } else {
                alert(response.data.message || "An error occurred.");
            }
        });
    });

    // 4. Save Client Details AJAX
    $("#qr-client-form").on("submit", function(e) {
        e.preventDefault();
        var $btn = $("#btn-save-client");
        $btn.prop("disabled", true).text("Saving...");

        var formData = $(this).serialize() + "&action=qr_save_client&security=" + qrAdmin.nonce;

        $.post(qrAdmin.ajaxurl, formData, function(response) {
            $btn.prop("disabled", false).text("Save Client Details");
            if (response.success) {
                alert(response.data.message);
                if (response.data.user_id) {
                    window.location.href = "admin.php?page=qr-project-clients&action=edit&id=" + response.data.user_id;
                } else {
                    window.location.href = "admin.php?page=qr-project-clients";
                }
            } else {
                alert(response.data.message || "An error occurred.");
            }
        }).fail(function() {
            $btn.prop("disabled", false).text("Save Client Details");
            alert("Network or server error.");
        });
    });

    // 5. Assign New Plan to Client AJAX
    $("#qr-assign-plan-form").on("submit", function(e) {
        e.preventDefault();
        var $btn = $("#btn-assign-plan");
        $btn.prop("disabled", true).text("Assigning...");

        var formData = $(this).serialize() + "&action=qr_assign_client_plan&security=" + qrAdmin.nonce;

        $.post(qrAdmin.ajaxurl, formData, function(response) {
            $btn.prop("disabled", false).text("+ Assign Plan");
            if (response.success) {
                alert(response.data.message);
                location.reload();
            } else {
                alert(response.data.message || "An error occurred.");
            }
        }).fail(function() {
            $btn.prop("disabled", false).text("+ Assign Plan");
            alert("Network or server error.");
        });
    });

    // 6. Toggle Mapped Plan Status AJAX
    $(document).on("click", ".qr-toggle-client-plan-btn", function(e) {
        e.preventDefault();
        var clientPlanId = $(this).data("id");
        var status = $(this).data("status");
        var $btn = $(this);

        $btn.prop("disabled", true);

        $.post(qrAdmin.ajaxurl, {
            action: "qr_toggle_client_plan_status",
            security: qrAdmin.nonce,
            client_plan_id: clientPlanId,
            status: status
        }, function(response) {
            if (response.success) {
                location.reload();
            } else {
                alert(response.data.message || "An error occurred.");
                $btn.prop("disabled", false);
            }
        });
    });

    // 7. Remove Mapped Plan from Client AJAX
    $(document).on("click", ".qr-remove-client-plan-btn", function(e) {
        e.preventDefault();
        var clientPlanId = $(this).data("id");
        var planName = $(this).data("name");

        if (!confirm("Are you sure you want to remove plan '" + planName + "' from this client?")) {
            return;
        }

        $.post(qrAdmin.ajaxurl, {
            action: "qr_remove_client_plan",
            security: qrAdmin.nonce,
            client_plan_id: clientPlanId
        }, function(response) {
            if (response.success) {
                alert(response.data.message);
                location.reload();
            } else {
                alert(response.data.message || "An error occurred.");
            }
        });
    });

    // 8. Toggle Client Status
    $(document).on("click", ".qr-toggle-client-btn", function(e) {
        e.preventDefault();
        var userId = $(this).data("id");
        var status = $(this).data("status");
        var $btn = $(this);

        if (!confirm("Are you sure you want to change this client's status?")) {
            return;
        }

        $btn.prop("disabled", true);

        $.post(qrAdmin.ajaxurl, {
            action: "qr_toggle_client_status",
            security: qrAdmin.nonce,
            user_id: userId,
            status: status
        }, function(response) {
            if (response.success) {
                location.reload();
            } else {
                alert(response.data.message || "An error occurred.");
                $btn.prop("disabled", false);
            }
        });
    });

    // 9. Delete Client AJAX
    $(document).on("click", ".qr-delete-client-btn", function(e) {
        e.preventDefault();
        var userId = $(this).data("id");
        var name = $(this).data("name");

        if (!confirm("Are you sure you want to delete client '" + name + "'? This will delete the user account and all mapped plan records permanently.")) {
            return;
        }

        $.post(qrAdmin.ajaxurl, {
            action: "qr_delete_client",
            security: qrAdmin.nonce,
            user_id: userId
        }, function(response) {
            if (response.success) {
                alert(response.data.message);
                location.reload();
            } else {
                alert(response.data.message || "An error occurred.");
            }
        });
    });

    // 10. Dynamic Plan Dropdown on Client Change (QR Generator)
    $("#qr_client_id").on("change", function() {
        var clientId = $(this).val();
        var $planSelect = $("#qr_plan_id");

        if (!clientId) {
            $planSelect.html('<option value="">-- Select Client First --</option>').prop("disabled", true);
            return;
        }

        $planSelect.html('<option value="">Loading plans...</option>').prop("disabled", true);

        $.post(qrAdmin.ajaxurl, {
            action: "qr_get_client_active_plans",
            security: qrAdmin.nonce,
            client_id: clientId
        }, function(response) {
            if (response.success && response.data.plans.length > 0) {
                var html = '<option value="">-- Select Active Plan --</option>';
                $.each(response.data.plans, function(idx, plan) {
                    html += '<option value="' + plan.plan_id + '">' + plan.plan_name + ' (' + plan.plan_code + ') — ₹' + parseFloat(plan.price_inr).toFixed(2) + '</option>';
                });
                $planSelect.html(html).prop("disabled", false);
                var preselect = $planSelect.data("preselect");
                if (preselect) {
                    $planSelect.val(preselect);
                }
            } else {
                $planSelect.html('<option value="">No active plans mapped for this client</option>').prop("disabled", true);
            }
        });
    });

    // Auto-trigger client change if preselected
    if ($("#qr_client_id").val()) {
        $("#qr_client_id").trigger("change");
    }

    // 11. Batch Generate QR Codes AJAX (In-page Notification without blocking alert)
    $("#qr-generator-form").on("submit", function(e) {
        e.preventDefault();
        var $btn = $("#btn-generate-qrcodes");
        $btn.prop("disabled", true).text("Generating QR Codes...");

        var formData = $(this).serialize() + "&action=qr_generate_qrcodes&security=" + qrAdmin.nonce;

        $.post(qrAdmin.ajaxurl, formData, function(response) {
            $btn.prop("disabled", false).text("⚡ Generate QR Codes");
            if (response.success) {
                var codes = response.data.codes;
                var ids_string = response.data.ids_string;

                // Update Export Links
                var pdfUrl   = "admin.php?action=qr_export_pdf&ids=" + ids_string + "&security=" + qrAdmin.nonce;
                var excelUrl = "admin.php?action=qr_export_excel&ids=" + ids_string + "&security=" + qrAdmin.nonce;

                $("#btn-export-pdf").attr("href", pdfUrl);
                $("#btn-export-excel").attr("href", excelUrl);

                $("#batch-count-display").text(codes.length);
                $("#batch-success-notice").html("<strong>✓ " + response.data.message + "</strong> You can view, download PNGs, or export to PDF/Excel below.").show();

                var html = "";
                $.each(codes, function(idx, item) {
                    var badgeStyle = item.is_bundle ? 'background:#e7f3fe; color:#0d6efd; border:1px solid #b6d4fe;' : 'background:#f8f9fa; color:#495057; border:1px solid #ccc;';
                    html += "<tr>";
                    html += '<td style="text-align:center;"><a href="' + item.qr_image_url + '" target="_blank"><img src="' + item.qr_image_url + '" alt="QR" style="width:55px; height:55px; border:1px solid #ccc; border-radius:4px; padding:2px; background:#fff;"></a></td>';
                    html += '<td><strong style="font-family:monospace; font-size:14px; color:#007cba;">' + item.unique_code + '</strong><br><span style="font-size:10px; padding:2px 6px; border-radius:3px; display:inline-block; margin-top:3px; ' + badgeStyle + '">' + (item.type_label || 'QR Code') + '</span></td>';
                    html += '<td><strong>' + item.client_name + '</strong><br><span style="font-size:11px; color:#646970;">' + item.client_email + '</span></td>';
                    html += '<td><span class="qr-badge badge-info">' + item.plan_name + '</span><br><span style="font-size:11px; color:#646970;">' + item.plan_code + '</span></td>';
                    html += '<td><a href="' + item.qr_url + '" target="_blank" style="font-size:11px; word-break:break-all;">' + item.qr_url + '</a></td>';
                    html += '<td>' + item.created_at + '</td>';
                    html += '<td><a href="' + item.qr_image_url + '" download="' + item.unique_code + '.png" class="button button-small button-secondary" target="_blank">Download PNG</a></td>';
                    html += "</tr>";
                });

                $("#batch-results-tbody").html(html);
                $("#qr-generated-results-card").show();
                $('html, body').animate({
                    scrollTop: $("#qr-generated-results-card").offset().top - 50
                }, 500);

            } else {
                alert(response.data.message || "An error occurred during QR generation.");
            }
        }).fail(function() {
            $btn.prop("disabled", false).text("⚡ Generate QR Codes");
            alert("Network or server error during QR generation.");
        });
    });

    // 12. Delete Single QR Code AJAX
    $(document).on("click", ".qr-delete-code-btn", function(e) {
        e.preventDefault();
        var qrId = $(this).data("id");
        var code = $(this).data("code");

        if (!confirm("Are you sure you want to delete QR code '" + code + "'?")) {
            return;
        }

        $.post(qrAdmin.ajaxurl, {
            action: "qr_delete_qrcode",
            security: qrAdmin.nonce,
            qr_id: qrId
        }, function(response) {
            if (response.success) {
                alert(response.data.message);
                location.reload();
            } else {
                alert(response.data.message || "An error occurred.");
            }
        });
    });

});
