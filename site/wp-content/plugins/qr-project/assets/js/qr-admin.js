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

    // 13. Admin Toggle QR Code Status AJAX
    $(document).on("click", ".qr-admin-toggle-status-btn", function(e) {
        e.preventDefault();
        var qrId = $(this).data("id");
        var code = $(this).data("code");
        var targetStatus = $(this).data("status");
        var isBundle = $(this).data("is-bundle");

        var actionText = targetStatus === 'suspended' ? 'suspend' : 'reactivate';
        var confirmMsg = "Are you sure you want to " + actionText + " QR code '" + code + "'?";
        if (isBundle) {
            confirmMsg += "\n\nNote: Suspending/Reactivating this Master Bundle will also " + actionText + " all associated item QR codes in this pack.";
        }

        if (!confirm(confirmMsg)) {
            return;
        }

        var $btn = $(this);
        $btn.prop("disabled", true);

        $.post(qrAdmin.ajaxurl, {
            action: "qr_admin_toggle_qr_status",
            security: qrAdmin.nonce,
            qr_id: qrId,
            target_status: targetStatus
        }, function(response) {
            if (response.success) {
                alert(response.data.message);
                location.reload();
            } else {
                alert(response.data.message || "An error occurred.");
                $btn.prop("disabled", false);
            }
        }).fail(function() {
            alert("Network error occurred.");
            $btn.prop("disabled", false);
        });
    });
    // 14. Admin View QR Code Status Audit Trail AJAX
    $(document).on("click", ".qr-admin-view-audit-btn", function(e) {
        e.preventDefault();
        var qrId = $(this).data("id");
        var code = $(this).data("code");

        $("#admin-audit-modal-title").html("📜 Status Audit Trail &mdash; <code style='font-size:16px; color:#007cba;'>" + code + "</code>");
        $("#admin-audit-modal-body").html("<p style='text-align:center; padding:20px; color:#646970;'>Loading audit history...</p>");
        $("#admin-audit-modal").fadeIn(200);

        $.post(qrAdmin.ajaxurl, {
            action: "qr_get_status_logs",
            security: qrAdmin.nonce,
            qr_id: qrId
        }, function(response) {
            if (response.success) {
                var logs = response.data.logs;
                if (!logs || logs.length === 0) {
                    $("#admin-audit-modal-body").html("<div style='text-align:center; padding:30px; color:#646970;'><p style='font-size:15px;'>No status transition records found for this QR code.</p><p style='font-size:12px; color:#8c8f94;'>Status history is recorded whenever a QR is activated, suspended, or reactivated by Admin, Client, or Customer.</p></div>");
                    return;
                }

                var html = '<table class="wp-list-table widefat fixed striped" style="margin-top:10px; font-size:12px;">';
                html += '<thead><tr><th style="width:140px;">Date & Time</th><th style="width:100px;">Old Status</th><th style="width:110px;">New Status</th><th style="width:180px;">Changed By</th><th>Reason / Notation</th></tr></thead><tbody>';

                $.each(logs, function(idx, log) {
                    var newBadgeClass = (log.new_status === 'Activated') ? 'badge-active' : (log.new_status === 'Suspended' ? 'badge-suspended' : 'badge-info');
                    html += '<tr>';
                    html += '<td><code style="font-size:11px;">' + (log.date || log.created_at) + '</code></td>';
                    html += '<td><code>' + log.old_status + '</code></td>';
                    html += '<td><span class="qr-badge ' + newBadgeClass + '">' + log.new_status + '</span></td>';
                    html += '<td><strong>' + (log.actor_label || log.changed_by) + '</strong></td>';
                    html += '<td><em>' + (log.reason ? $('<div>').text(log.reason).html() : '—') + '</em></td>';
                    html += '</tr>';
                });

                html += '</tbody></table>';
                $("#admin-audit-modal-body").html(html);
            } else {
                $("#admin-audit-modal-body").html("<p style='color:#d63638; padding:15px; text-align:center;'>" + (response.data.message || "Failed to load audit logs.") + "</p>");
            }
        }).fail(function() {
            $("#admin-audit-modal-body").html("<p style='color:#d63638; padding:15px; text-align:center;'>Network or server error while fetching logs.</p>");
        });
    });

    // Close Admin Audit Modal
    $(document).on("click", "#admin-audit-modal-close, .admin-audit-modal-backdrop", function(e) {
        e.preventDefault();
        $("#admin-audit-modal").fadeOut(200);
    });

    // ==========================================
    // PILOT NUMBERS MANAGEMENT
    // ==========================================

    // Live preview updater for pilot number form
    function updatePilotPreview() {
        var countryCode = $("#pilot_country_code").val() || "+91";
        var numberType = $('input[name="number_type"]:checked').val() || "mobile";
        var stdCode = ($("#pilot_std_code").val() || "").replace(/[^0-9]/g, "");
        var phoneNumber = ($("#pilot_phone_number").val() || "").replace(/[^0-9]/g, "");

        if (numberType === "mobile") {
            $("#preview-type-badge").text("📱 Mobile").css({ background: "#eef2ff", color: "#4338ca" });
            var formatted = countryCode + " " + (phoneNumber || "XXXXXXXXXX");
            var raw = countryCode + (phoneNumber || "");
            $("#preview-formatted-number").text(formatted);
            $("#preview-raw-number code").text(raw);
        } else {
            $("#preview-type-badge").text("☎️ Landline").css({ background: "#fef3c7", color: "#b45309" });
            var formatted = countryCode + (stdCode ? " (" + stdCode + ") " : " ") + (phoneNumber || "XXXXXX");
            var raw = countryCode + stdCode + (phoneNumber || "");
            $("#preview-formatted-number").text(formatted);
            $("#preview-raw-number code").text(raw);
        }
    }

    // Toggle number type (mobile vs landline)
    $('input[name="number_type"]').on("change", function() {
        var val = $(this).val();
        if (val === "landline") {
            $("#pilot_std_row").slideDown(150);
            $("#pilot_std_code").prop("required", true);
        } else {
            $("#pilot_std_row").slideUp(150);
            $("#pilot_std_code").prop("required", false).val("");
        }
        updatePilotPreview();
    });

    // Country Code change updates country name & iso
    $("#pilot_country_code").on("change", function() {
        var $opt = $(this).find(":selected");
        $("#pilot_country_name").val($opt.data("name") || "India");
        $("#pilot_country_iso").val($opt.data("iso") || "IN");
        updatePilotPreview();
    });

    // Enforce numeric only and max length on STD code (max 5)
    $("#pilot_std_code").on("input paste", function() {
        var val = $(this).val().replace(/[^0-9]/g, "");
        if (val.length > 5) val = val.substring(0, 5);
        $(this).val(val);
        updatePilotPreview();
    });

    // Enforce numeric only and max length on Phone Number (max 10)
    $("#pilot_phone_number").on("input paste", function() {
        var val = $(this).val().replace(/[^0-9]/g, "");
        if (val.length > 10) val = val.substring(0, 10);
        $(this).val(val);
        updatePilotPreview();
    });

    // Form submit AJAX
    $(document).off("submit.qr_pilot_form").on("submit.qr_pilot_form", "#qr-pilot-number-form", function(e) {
        e.preventDefault();
        var $btn = $("#btn-save-pilot-number");
        var numberType = $('input[name="number_type"]:checked').val() || "mobile";
        var stdCode = ($("#pilot_std_code").val() || "").trim();
        var phoneNumber = ($("#pilot_phone_number").val() || "").trim();

        // Validation
        if (numberType === "landline") {
            if (!stdCode || !/^[0-9]+$/.test(stdCode)) {
                alert("Please enter a valid numeric STD code for the landline (max 5 digits).");
                $("#pilot_std_code").focus();
                return false;
            }
            if (stdCode.length > 5) {
                alert("STD code cannot exceed 5 numeric digits.");
                $("#pilot_std_code").focus();
                return false;
            }
        }

        if (!phoneNumber || !/^[0-9]+$/.test(phoneNumber)) {
            alert("Please enter a valid numeric phone number (digits only).");
            $("#pilot_phone_number").focus();
            return false;
        }

        if (phoneNumber.length < 6 || phoneNumber.length > 10) {
            alert("Phone number must be between 6 and 10 numeric digits. Currently: " + phoneNumber.length + " digits.");
            $("#pilot_phone_number").focus();
            return false;
        }

        $btn.prop("disabled", true).text("Saving...");

        var formData = $(this).serialize() + "&action=qr_save_pilot_number&security=" + qrAdmin.nonce;

        $.post(qrAdmin.ajaxurl, formData, function(response) {
            $btn.prop("disabled", false).text("Save Pilot Number");
            if (response.success) {
                alert(response.data.message);
                window.location.href = "admin.php?page=qr-project-pilot-numbers";
            } else {
                alert(response.data.message || "An error occurred.");
            }
        }).fail(function() {
            $btn.prop("disabled", false).text("Save Pilot Number");
            alert("Network or server error.");
        });

        return false;
    });

    // Toggle Pilot Number status (Suspend / Reactivate)
    $(document).off("click.qr_pilot_toggle").on("click.qr_pilot_toggle", ".qr-toggle-pilot-btn", function(e) {
        e.preventDefault();
        var pilotId = $(this).data("id");
        var targetStatus = $(this).data("target-status");
        var isSuspending = (targetStatus === 0 || targetStatus === "0");

        var promptMsg = isSuspending 
            ? "Are you sure you want to suspend this pilot number? Incoming calls will not be patched to this line while suspended." 
            : "Reactivate this pilot number?";

        if (!confirm(promptMsg)) {
            return false;
        }

        var $btn = $(this);
        $btn.prop("disabled", true).text(isSuspending ? "Suspending..." : "Reactivating...");

        $.post(qrAdmin.ajaxurl, {
            action: "qr_toggle_pilot_number_status",
            security: qrAdmin.nonce,
            pilot_id: pilotId,
            target_status: targetStatus
        }, function(response) {
            if (response.success) {
                location.reload();
            } else {
                alert(response.data.message || "An error occurred.");
                $btn.prop("disabled", false).text(isSuspending ? "Suspend" : "Reactivate");
            }
        }).fail(function() {
            alert("Network or server error.");
            $btn.prop("disabled", false).text(isSuspending ? "Suspend" : "Reactivate");
        });
        return false;
    });

    // Set Default Pilot Number
    $(document).off("click.qr_pilot_default").on("click.qr_pilot_default", ".qr-set-default-pilot-btn", function(e) {
        e.preventDefault();
        var pilotId = $(this).data("id");
        var $btn = $(this);

        if (!confirm("Set this pilot number as the primary default fallback gateway?")) {
            return false;
        }

        $btn.prop("disabled", true).text("Setting...");

        $.post(qrAdmin.ajaxurl, {
            action: "qr_set_default_pilot_number",
            security: qrAdmin.nonce,
            pilot_id: pilotId
        }, function(response) {
            if (response.success) {
                location.reload();
            } else {
                alert(response.data.message || "An error occurred.");
                $btn.prop("disabled", false).text("Make Default");
            }
        }).fail(function() {
            alert("Network or server error.");
            $btn.prop("disabled", false).text("Make Default");
        });
        return false;
    });

});
