jQuery(document).ready(function($) {
    // Basic UI Setup
    $('#qr_client_id').on('change', function() {
        var clientId = $(this).val();
        var $planSelect = $('#qr_plan_id');
        
        $planSelect.empty();
        
        if (!clientId) {
            $planSelect.append('<option value="">-- Select a Client First --</option>');
            $planSelect.prop('disabled', true);
            return;
        }

        if (typeof qrClientPlansMap !== 'undefined' && qrClientPlansMap[clientId] && qrClientPlansMap[clientId].length > 0) {
            $planSelect.append('<option value="">-- Select Plan --</option>');
            qrClientPlansMap[clientId].forEach(function(plan) {
                $planSelect.append('<option value="' + plan.plan_id + '">' + plan.plan_name + '</option>');
            });
            $planSelect.prop('disabled', false);
        } else {
            $planSelect.append('<option value="">-- No Active Plans Found --</option>');
            $planSelect.prop('disabled', true);
        }
    });

    $('#qr_plan_id').on('change', function() {
        var price = $(this).find(':selected').data('price');
        $('#qr_plan_price').text(price ? '?' + price : '');
    });

    // Generate QRs Logic
    $('#qr-generate-form').on('submit', function(e) {
        e.preventDefault();
        
        var form = $(this);
        var btn = form.find('button[type="submit"]');
        var originalText = btn.text();
        
        btn.text('Generating...').prop('disabled', true);
        
        var formData = form.serialize() + '&action=generate_qr_code&security=' + qr_ajax_obj.nonce;

        $.post(qr_ajax_obj.ajax_url, formData, function(response) {
            btn.text(originalText).prop('disabled', false);
            if (response.success) {
                var tbody = $('#qr-results-body');
                tbody.empty();
                
                var generatedIds = [];
                response.data.forEach(function(qr) {
                    generatedIds.push(qr.id);
                    var tr = '<tr>';
                    tr += '<td><img src="' + qr.url + '" width="80"></td>';
                    tr += '<td>' + qr.unique_id + '</td>';
                    tr += '<td>' + qr.value + '</td>';
                    tr += '</tr>';
                    tbody.append(tr);
                });

                if (generatedIds.length > 0) {
                    var pdfUrl = qr_ajax_obj.ajax_url + '?action=qr_export_pdf&security=' + qr_ajax_obj.nonce + '&ids=' + generatedIds.join(',');
                    $('#qr_download_pdf_btn').attr('href', pdfUrl);
                }

                $('.qr-preview-placeholder').hide();
                $('#qr-results-container').addClass('has-results').show();
                $('#qr-results-content').show();
            } else {
                alert('Error: ' + response.data);
            }
        }).fail(function() {
            btn.text(originalText).prop('disabled', false);
            alert('An unexpected error occurred.');
        });
    });

    // Toggle logic for CRUD
    $('.qr-toggle-client-btn').on('click', function(e) {
        e.preventDefault();
        var id = $(this).data('id');
        var status = $(this).data('status');
        if(!confirm('Are you sure you want to ' + (status === 'inactive' ? 'suspend' : 'reactivate') + ' this client?')) return;
        $.post(qr_ajax_obj.ajax_url, { action: 'qr_toggle_client', security: qr_ajax_obj.nonce, id: id, status: status }, function(res) {
            if(res.success) location.reload(); else alert('Error updating status');
        });
    });

    $('.qr-toggle-plan-btn').on('click', function(e) {
        e.preventDefault();
        var id = $(this).data('id');
        var status = $(this).data('status');
        if(!confirm('Are you sure you want to ' + (status == 0 ? 'suspend' : 'reactivate') + ' this plan?')) return;
        $.post(qr_ajax_obj.ajax_url, { action: 'qr_toggle_plan', security: qr_ajax_obj.nonce, id: id, status: status }, function(res) {
            if(res.success) location.reload(); else alert('Error updating status');
        });
    });

    $('.qr-toggle-cust-btn').on('click', function(e) {
        e.preventDefault();
        var id = $(this).data('id');
        var status = $(this).data('status');
        if(!confirm('Are you sure you want to ' + (status === 'suspended' ? 'suspend' : 'reactivate') + ' this customer?')) return;
        $.post(qr_ajax_obj.ajax_url, { action: 'qr_toggle_customer', security: qr_ajax_obj.nonce, id: id, status: status }, function(res) {
            if(res.success) location.reload(); else alert('Error updating status');
        });
    });

    // Real-time format validation on blur
    $('#qr-client-form, #qr-plan-form, #qr-customer-form').on('blur', 'input, select', function() {
        var $el = $(this);
        var domEl = $el[0];
        
        $el.next('.qr-error-msg').remove();
        $el.css('border-color', '');

        // Only show error if they typed something invalid or left a required field empty
        if (!domEl.checkValidity()) {
            // Use custom title if available, otherwise fallback to standard HTML5 message
            var errorMsg = domEl.title || domEl.validationMessage || 'Invalid input.';
            $el.css('border-color', 'red');
            $el.after('<span class="qr-error-msg" style="color:red; font-size:12px; display:block; margin-top:4px;">' + errorMsg + '</span>');
        }
    });

    // Clear visual errors immediately when the user starts typing to fix it
    $('#qr-client-form, #qr-plan-form, #qr-customer-form').on('input', 'input, select', function() {
        var $el = $(this);
        $el.next('.qr-error-msg').remove();
        $el.css('border-color', '');
    });

    // Save Handlers
    $('#qr-client-form, #qr-plan-form, #qr-customer-form').on('submit', function(e) {
        e.preventDefault();
        var form = $(this);
        var btn = form.find('button[type="submit"]');
        btn.prop('disabled', true).text('Saving...');
        
        $.post(qr_ajax_obj.ajax_url, form.serialize(), function(res) {
            if(res.success) {
                alert('Saved successfully!');
                window.location.href = form.find('.button-secondary').attr('href');
            } else {
                alert(res.data ? res.data : 'Error saving data.');
                btn.prop('disabled', false).text('Save');
            }
        });
    });

    // Client Profile QR Modal Logic
    var $qrModal = $('#client-qrs-modal');
    
    function fetchClientQRs() {
        var tbody = $('#client-qrs-tbody');
        tbody.html('<tr><td colspan="7">Loading...</td></tr>');
        
        // Ensure action is correct for fetching
        $('#client-qr-filter-form input[name="action"]').val('qr_get_client_qrs');
        
        $.post(qr_ajax_obj.ajax_url, $('#client-qr-filter-form').serialize(), function(res) {
            if (res.success) {
                var html = '';
                if (res.data.length === 0) {
                    html = '<tr><td colspan="7">No QR codes found.</td></tr>';
                } else {
                    res.data.forEach(function(qr) {
                        html += '<tr>';
                        html += '<td><img src="' + qr.qr_code_file_url + '" width="50" style="border:1px solid #ccc;"></td>';
                        html += '<td>' + qr.unique_id + '</td>';
                        html += '<td><a href="' + qr.qr_code_value + '" target="_blank">Link</a></td>';
                        html += '<td><span class="qr-erp-badge badge-' + (qr.status == 'deactivated' ? 'inactive' : qr.status) + '">' + qr.status + '</span></td>';
                        html += '<td>' + (qr.date_created ? qr.date_created : '-') + '</td>';
                        html += '<td>' + (qr.date_activated ? qr.date_activated : '-') + '</td>';
                        html += '<td>' + (qr.date_deactivated ? qr.date_deactivated : '-') + '</td>';
                        html += '</tr>';
                    });
                }
                tbody.html(html);
            } else {
                tbody.html('<tr><td colspan="7">Error loading data.</td></tr>');
            }
        });
    }

    $('#btn-view-client-qrs').on('click', function() {
        $('#modal_filter_status').val(''); // Reset to all
        $qrModal.fadeIn();
        fetchClientQRs();
    });
    
    $('#btn-view-active-qrs').on('click', function() {
        $('#modal_filter_status').val('activated');
        $qrModal.fadeIn();
        fetchClientQRs();
    });
    
    $('#btn-view-suspended-qrs').on('click', function() {
        $('#modal_filter_status').val('deactivated');
        $qrModal.fadeIn();
        fetchClientQRs();
    });

    $('#close-client-qrs-modal').on('click', function() {
        $qrModal.fadeOut();
    });

    $('#btn_modal_filter').on('click', function() {
        fetchClientQRs();
    });
    
    $('#btn_modal_export_csv').on('click', function() {
        $('#client-qr-filter-form input[name="action"]').val('qr_export_modal_csv');
        var qs = $('#client-qr-filter-form').serialize();
        window.location.href = qr_ajax_obj.ajax_url + '?' + qs;
    });

    $('#btn_modal_export_pdf').on('click', function() {
        $('#client-qr-filter-form input[name="action"]').val('qr_export_modal_pdf');
        var qs = $('#client-qr-filter-form').serialize();
        window.location.href = qr_ajax_obj.ajax_url + '?' + qs;
    });
});
