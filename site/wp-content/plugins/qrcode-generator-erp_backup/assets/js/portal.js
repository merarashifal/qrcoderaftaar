jQuery(document).ready(function($) {
    // Tab Switching
    $('.qr-tab-btn').on('click', function() {
        $('.qr-tab-btn').removeClass('active');
        $(this).addClass('active');
        
        var target = $(this).data('target');
        $('.qr-tab-content').hide();
        $('#tab-' + target).show();
    });

    // Real-time filtering for Mobile numbers (only numbers allowed)
    $('input[name="mobile"], input[name="emergency"]').on('input', function() {
        this.value = this.value.replace(/[^0-9]/g, '');
        if (this.value.length > 10) {
            this.value = this.value.slice(0, 10);
        }
    });

    // Name input filtering (only letters, spaces, dots)
    $('#qr-signup-form input[name="name"]').on('input', function() {
        this.value = this.value.replace(/[^a-zA-Z\s\.]/g, '');
    });

    // We remove the aggressive blur alerts because they trigger on hidden autofilled forms by password managers.
    // HTML5 validation and form submit logic handles this gracefully.

    // Login Form Submit
    $('#qr-login-form').on('submit', function(e) {
        e.preventDefault();
        var btn = $(this).find('button[type="submit"]');
        var origText = btn.text();
        btn.text('Logging in...').prop('disabled', true);

        var data = $(this).serialize() + '&action=qr_customer_login&security=' + qr_portal_obj.nonce;

        $.post(qr_portal_obj.ajax_url, data, function(response) {
            if (response.success) {
                window.location.href = window.location.pathname + '?t=' + new Date().getTime(); // Bypass cache
            } else {
                alert(response.data);
                btn.text(origText).prop('disabled', false);
            }
        }).fail(function(xhr, status, error) {
            alert('An unexpected error occurred. ' + error);
            btn.text(origText).prop('disabled', false);
        });
    });

    // Signup Form OTP Request
    function requestSignupOtp(isResend) {
        var form = $('#qr-signup-form')[0];
        if (!form.checkValidity()) {
            form.reportValidity();
            return;
        }

        if ($('#qr-signup-form input[name="mobile"]').val().length !== 10 || $('#qr-signup-form input[name="emergency"]').val().length !== 10) {
            alert('Mobile numbers must be exactly 10 digits.');
            return;
        }

        var btn = $('#btn-request-signup-otp');
        var origText = btn.text();
        if (!isResend) {
            btn.text('Sending OTP...').prop('disabled', true);
        }

        var mobile = $('#qr-signup-form input[name="mobile"]').val();

        $.post(qr_portal_obj.ajax_url, {
            action: 'qr_generate_otp',
            security: qr_portal_obj.nonce,
            identifier: mobile,
            action_context: 'register'
        }, function(response) {
            if (response.success) {
                if (!isResend) {
                    btn.text(origText).prop('disabled', false).hide();
                    $('#signup-otp-group').slideDown();
                    $('#qr-signup-form input').not('[name="otp"]').prop('readonly', true).css('background', '#f8fafc');
                }
                startSignupResendTimer(response.data.attempts);
                
                if (response.data && response.data.otp) {
                    alert("TESTING MODE - Your OTP is: " + response.data.otp);
                }
            } else {
                var msg = (typeof response.data === 'object' && response.data.message) ? response.data.message : response.data;
                alert(msg);
                
                if (typeof response.data === 'object' && response.data.blocked) {
                    $('#qr-signup-form input[name="mobile"]').prop('disabled', true);
                    btn.prop('disabled', true);
                } else if (!isResend) {
                    btn.text(origText).prop('disabled', false);
                }
            }
        }).fail(function() {
            alert('Failed to send OTP.');
            if (!isResend) btn.text(origText).prop('disabled', false);
        });
    }

    var signupTimer;
    function startSignupResendTimer(attempts) {
        var $resendBtn = $('#btn-resend-signup-otp');
        if (signupTimer) clearInterval(signupTimer);

        $resendBtn.prop('disabled', true);
        var timeLeft = 30; // Default
        if (attempts === 2) timeLeft = 60;
        if (attempts >= 3) timeLeft = 120;

        $resendBtn.text('Resend (' + timeLeft + 's)');
        
        signupTimer = setInterval(function() {
            timeLeft--;
            if (timeLeft <= 0) {
                clearInterval(signupTimer);
                $resendBtn.prop('disabled', false).text('Resend OTP');
            } else {
                $resendBtn.text('Resend (' + timeLeft + 's)');
            }
        }, 1000);
    }

    $('#btn-request-signup-otp').on('click', function(e) {
        requestSignupOtp(false);
    });

    $('#btn-resend-signup-otp').on('click', function(e) {
        requestSignupOtp(true);
    });

    // Signup Form Submit (Verification)
    $('#qr-signup-form').on('submit', function(e) {
        e.preventDefault();
        
        var otpVal = $('#signup-otp-input').val();
        if (otpVal.trim() === '') {
            alert('Please enter the OTP.');
            return;
        }

        var btn = $('#btn-submit-signup');
        var origText = btn.text();
        btn.text('Verifying & Signing up...').prop('disabled', true);

        // serialize() works fine here; the inputs are readonly, not disabled.
        var data = $(this).serialize() + '&action=qr_customer_register&security=' + qr_portal_obj.nonce;

        $.post(qr_portal_obj.ajax_url, data, function(response) {
            if (response.success) {
                alert('Registration successful! You are now logged in.');
                window.location.reload();
            } else {
                alert(response.data);
                btn.text(origText).prop('disabled', false);
                if (response.data && response.data.indexOf('Maximum incorrect attempts reached') !== -1) {
                    $('#signup-otp-group').slideUp();
                    $('#signup-otp-input').val('');
                    $('#btn-request-signup-otp').show();
                    $('#qr-signup-form input').not('[name="otp"]').prop('readonly', false).css('background', '#fff');
                    if (signupTimer) clearInterval(signupTimer);
                }
            }
        }).fail(function(xhr, status, error) {
            alert('An unexpected error occurred. ' + error);
            btn.text(origText).prop('disabled', false);
        });
    });

    // Assign Form Submit
    $('#qr-assign-form').on('submit', function(e) {
        e.preventDefault();
        var btn = $(this).find('button[type="submit"]');
        var origText = btn.text();
        btn.text('Activating...').prop('disabled', true);

        var data = $(this).serialize() + '&action=qr_assign_inventory&security=' + qr_portal_obj.nonce;

        $.post(qr_portal_obj.ajax_url, data, function(response) {
            if (response.success) {
                alert(response.data);
                window.location.href = window.location.pathname + '?t=' + new Date().getTime(); // Reload to show Dashboard
            } else {
                alert(response.data);
                btn.text(origText).prop('disabled', false);
            }
        }).fail(function(xhr, status, error) {
            alert('An unexpected error occurred. ' + error);
            btn.text(origText).prop('disabled', false);
        });
    });

    // Profile Dashboard Logic
    var $profileForm = $('#qr-update-profile-form');
    if ($profileForm.length) {
        
        function cancelAllEdits() {
            $('.contact-update-group').each(function() {
                var $group = $(this);
                var fieldName = $group.data('field');
                var $input = $group.find('input[name="' + fieldName + '"]');
                $input.val($input.data('original'));
                $input.prop('readonly', true).css({'background':'#f8fafc', 'color':'#718096'});
                $group.find('.btn-save-contact, .btn-cancel-contact').hide();
                $group.find('.btn-edit-contact').show();
                $group.find('.otp-verification-box').slideUp();
                $group.find('.contact-msg').text('');
                $group.find('.contact-otp-input').val('');
                var timer = $group.find('.otp-verification-box').data('timer');
                if (timer) clearInterval(timer);
            });
        }

        // Handle individual contact edits
        $('.btn-edit-contact').on('click', function() {
            cancelAllEdits(); // Enforce one at a time
            
            var $group = $(this).closest('.contact-update-group');
            var fieldName = $group.data('field');
            var $input = $group.find('input[name="' + fieldName + '"]');
            
            $input.prop('readonly', false).css({'background':'#fff', 'color':'#1a202c'}).focus();
            $(this).hide();
            $group.find('.btn-save-contact, .btn-cancel-contact').show();
        });

        $('.btn-cancel-contact').on('click', function() {
            var $group = $(this).closest('.contact-update-group');
            var fieldName = $group.data('field');
            var $input = $group.find('input[name="' + fieldName + '"]');
            
            $input.val($input.data('original'));
            $input.prop('readonly', true).css({'background':'#f8fafc', 'color':'#718096'});
            $group.find('.btn-save-contact, .btn-cancel-contact').hide();
            $group.find('.btn-edit-contact').show();
            $group.find('.otp-verification-box').slideUp();
            $group.find('.contact-msg').text('');
            $group.find('.contact-otp-input').val('');
            
            var timer = $group.find('.otp-verification-box').data('timer');
            if (timer) clearInterval(timer);
        });

        $('.btn-save-contact').on('click', function() {
            var $group = $(this).closest('.contact-update-group');
            var fieldName = $group.data('field');
            var $input = $group.find('input[name="' + fieldName + '"]');
            
            if (!$input[0].checkValidity()) {
                $input[0].reportValidity();
                return;
            }

            if ($input.val() === String($input.data('original'))) {
                // No changes made
                $group.find('.btn-cancel-contact').click();
                return;
            }

            var btnSave = $(this);
            btnSave.prop('disabled', true).text('Checking...');

            // Generate OTP via AJAX
            function requestOtp(isResend) {
                $.post(qr_portal_obj.ajax_url, {
                    action: 'qr_generate_otp',
                    security: qr_portal_obj.nonce,
                    identifier: qr_portal_obj.customer_id,
                    action_context: 'edit_profile',
                    field_name: fieldName,
                    new_value: $input.val()
                }, function(response) {
                    if (response.success) {
                        if (!isResend) {
                            btnSave.prop('disabled', false).text('Save').hide();
                            $group.find('.btn-cancel-contact').hide();
                            $input.prop('readonly', true).css({'background':'#f8fafc', 'color':'#718096'});
                            $group.find('.otp-verification-box').slideDown();
                        }
                        startResendTimer(response.data.attempts);
                        
                        if (response.data && response.data.otp) {
                            alert("TESTING MODE - Your OTP is: " + response.data.otp);
                        }
                    } else {
                        var msg = (typeof response.data === 'object' && response.data.message) ? response.data.message : response.data;
                        alert(msg);
                        
                        if (typeof response.data === 'object' && response.data.blocked) {
                            $group.find('.btn-cancel-contact').click();
                            $input.prop('disabled', true);
                            $group.find('.btn-edit-contact').prop('disabled', true).hide();
                        } else if (!isResend) {
                            btnSave.prop('disabled', false).text('Save');
                        }
                    }
                }).fail(function() {
                    alert('An error occurred while requesting OTP.');
                    if (!isResend) btnSave.prop('disabled', false).text('Save');
                });
            }

            // Start 30s timer for resend
            var $otpBox = $group.find('.otp-verification-box');
            var $resendBtn = $otpBox.find('.btn-resend-otp');
            
            function startResendTimer(attempts) {
                $resendBtn.prop('disabled', true);
                var timeLeft = 30;
                if (attempts === 2) timeLeft = 60;
                if (attempts >= 3) timeLeft = 120;

                $resendBtn.text('Resend OTP (' + timeLeft + 's)');
                
                var timer = setInterval(function() {
                    timeLeft--;
                    if (timeLeft <= 0) {
                        clearInterval(timer);
                        $resendBtn.prop('disabled', false).text('Resend OTP');
                    } else {
                        $resendBtn.text('Resend OTP (' + timeLeft + 's)');
                    }
                }, 1000);
                $otpBox.data('timer', timer);
            }

            requestOtp(false);

            // Bind resend click only once per session
            $resendBtn.off('click').on('click', function() {
                var timer = $otpBox.data('timer');
                if (timer) clearInterval(timer);
                requestOtp(true);
            });
        });

        $('.btn-verify-otp').on('click', function() {
            var $group = $(this).closest('.contact-update-group');
            var fieldName = $group.data('field');
            var $input = $group.find('input[name="' + fieldName + '"]');
            var newValue = $input.val();
            var otpVal = $group.find('.contact-otp-input').val();
            var $msg = $group.find('.contact-msg');

            if (otpVal.trim() === '') {
                $msg.css('color', '#e53e3e').text('Please enter the OTP.');
                return;
            }

            var btn = $(this);
            var origText = btn.text();
            btn.text('Verifying...').prop('disabled', true);
            $msg.text('');

            var data = {
                action: 'qr_customer_update_profile',
                security: qr_portal_obj.nonce,
                requires_otp: 'true',
                otp: otpVal
            };
            data[fieldName] = newValue;

            $.post(qr_portal_obj.ajax_url, data, function(response) {
                btn.text(origText).prop('disabled', false);
                if (response.success) {
                    $msg.css('color', '#38a169').text('Contact details updated.');
                    $input.data('original', newValue);
                    
                    // Cleanup and reset UI
                    setTimeout(function() {
                        var timer = $group.find('.otp-verification-box').data('timer');
                        if (timer) clearInterval(timer);
                        $group.find('.otp-verification-box').slideUp();
                        $group.find('.contact-otp-input').val('');
                        $msg.text('');
                        $group.find('.btn-edit-contact').show();
                    }, 2000);
                } else {
                    $msg.css('color', '#e53e3e').text(response.data === 'Invalid OTP.' ? 'OTP not correct.' : response.data);
                    
                    if (response.data && response.data.indexOf('Maximum incorrect attempts reached') !== -1) {
                        setTimeout(function() {
                            $group.find('.btn-cancel-contact').click();
                        }, 3000);
                    }
                }
            }).fail(function() {
                btn.text(origText).prop('disabled', false);
                $msg.css('color', '#e53e3e').text('An error occurred.');
            });
        });

        // Main profile update (Name & Password only)
        $('#btn-update-profile').on('click', function(e) {
            e.preventDefault();
            
            var $name = $profileForm.find('input[name="name"]');
            var $pass = $profileForm.find('input[name="password"]');
            
            if (!$name[0].checkValidity()) {
                $name[0].reportValidity();
                return;
            }

            var btn = $(this);
            var origText = btn.text();
            btn.text('Updating...').prop('disabled', true);

            var data = {
                action: 'qr_customer_update_profile',
                security: qr_portal_obj.nonce,
                name: $name.val(),
                password: $pass.val()
            };

            $.post(qr_portal_obj.ajax_url, data, function(response) {
                if (response.success) {
                    alert('Profile updated successfully!');
                    window.location.reload();
                } else {
                    alert(response.data);
                    btn.text(origText).prop('disabled', false);
                }
            }).fail(function() {
                alert('An unexpected error occurred.');
                btn.text(origText).prop('disabled', false);
            });
        });

        // Suspend / Reactivate QR Codes
        $('.qr-btn-customer-suspend').on('click', function() {
            var btn = $(this);
            var actionType = btn.data('action');
            var qrId = btn.data('qr');
            
            if (!confirm('Are you sure you want to ' + actionType + ' this QR code?')) {
                return;
            }
            
            var origText = btn.text();
            btn.text('Processing...').prop('disabled', true);
            
            var data = {
                action: 'qr_customer_toggle_suspend',
                security: qr_portal_obj.nonce,
                qr_unique_id: qrId,
                toggle_action: actionType
            };
            
            $.post(qr_portal_obj.ajax_url, data, function(response) {
                if (response.success) {
                    alert(response.data);
                    window.location.reload();
                } else {
                    alert(response.data);
                    btn.text(origText).prop('disabled', false);
                }
            }).fail(function() {
                alert('An unexpected error occurred.');
                btn.text(origText).prop('disabled', false);
            });
        });
    }

    // Logout
    $('#qr-logout-btn').on('click', function(e) {
        e.preventDefault();
        $.post(qr_portal_obj.ajax_url, {
            action: 'qr_customer_logout',
            security: qr_portal_obj.nonce
        }, function() {
            window.location.reload();
        }).fail(function() {
            window.location.reload();
        });
    });
});
