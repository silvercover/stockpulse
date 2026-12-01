(function ($) {
    'use strict';

    $(document).ready(function () {

        /* =============================================================
        Row Actions — Submit via hidden form outside bulk form
        ============================================================= */

        // Create a hidden form for row actions (outside bulk form)
        if ($('.sp-row-action-btn').length) {
            var $hiddenForm = $('<form>', {
                method: 'post',
                id: 'sp-row-action-form',
                css: { display: 'none' }
            }).appendTo('body');

            $hiddenForm.append('<input type="hidden" name="sp_row_action" id="sp-ra-action">');
            $hiddenForm.append('<input type="hidden" name="sp_subscription_id" id="sp-ra-id">');
            $hiddenForm.append('<input type="hidden" name="_sp_nonce" id="sp-ra-nonce">');
        }

        $(document).on('click', '.sp-row-action-btn', function (e) {
            e.preventDefault();
            e.stopPropagation();

            var $btn = $(this);
            var action = $btn.data('action');
            var id = $btn.data('id');
            var nonce = $btn.data('nonce');
            var confirmMsg = $btn.data('confirm');

            if (confirmMsg && !confirm(confirmMsg)) {
                return false;
            }

            // Fill hidden form and submit
            $('#sp-ra-action').val(action);
            $('#sp-ra-id').val(id);
            $('#sp-ra-nonce').val(nonce);
            $('#sp-row-action-form').submit();
        });


        /* =============================================================
           1. Gateway Toggle — show/hide entire settings section
           ============================================================= */

        var $gateway = $('#sp-sms-gateway');

        function isSecretInputReady(selector) {
            var $input = $(selector);
            if (!$input.length) {
                return false;
            }
            if ($input.prop('disabled') && $input.attr('data-has-saved') === '1') {
                return true;
            }
            return $.trim($input.val() || '') !== '';
        }

        function hasGatewayCredentials(gateway) {
            if (gateway === 'kavenegar') {
                return isSecretInputReady('input[name="silvercover_sms_stock_kavenegar_api_key"]');
            }
            if (gateway === 'smsir') {
                return isSecretInputReady('input[name="silvercover_sms_stock_smsir_api_key"]');
            }
            if (gateway === 'melipayamak') {
                return isSecretInputReady('input[name="silvercover_sms_stock_melipayamak_username"]') &&
                    isSecretInputReady('input[name="silvercover_sms_stock_melipayamak_password"]');
            }
            if (gateway === 'twilio') {
                return isSecretInputReady('input[name="silvercover_sms_stock_twilio_account_sid"]') &&
                    isSecretInputReady('input[name="silvercover_sms_stock_twilio_auth_token"]');
            }
            if (gateway === 'vonage') {
                return isSecretInputReady('input[name="silvercover_sms_stock_vonage_api_key"]') &&
                    isSecretInputReady('input[name="silvercover_sms_stock_vonage_api_secret"]');
            }
            return true;
        }

        $(document).on('click', '.sp-edit-secret-btn', function () {
            var $btn = $(this);
            var $wrap = $btn.closest('.sp-secret-field-wrap');
            var $input = $wrap.find('.sp-secret-input');

            $input.prop('disabled', false).val('').focus();
            $btn.hide();
            updateTestButtonsState();
        });

        function updateTestButtonsState() {
            if (!$gateway.length) {
                return;
            }
            var ready = hasGatewayCredentials($gateway.val());
            $('#sp-test-connection, #sp-send-test-sms').prop('disabled', !ready);
        }

        function toggleGatewaySettings() {
            var selected = $gateway.val();

            // Hide all gateway settings
            $('.sp-gateway-settings').hide();

            // Show selected gateway settings
            $('.sp-settings-' + selected).show();

            // Clear stale test results and update button state
            $('#sp-test-connection-result, #sp-test-sms-result')
                .removeClass('sp-result-success sp-result-error')
                .text('');
            updateTestButtonsState();
        }

        if ($gateway.length) {
            $gateway.on('change', toggleGatewaySettings);
            $(
                'input[name="silvercover_sms_stock_kavenegar_api_key"], ' +
                'input[name="silvercover_sms_stock_smsir_api_key"], ' +
                'input[name="silvercover_sms_stock_melipayamak_username"], ' +
                'input[name="silvercover_sms_stock_melipayamak_password"], ' +
                'input[name="silvercover_sms_stock_twilio_account_sid"], ' +
                'input[name="silvercover_sms_stock_twilio_auth_token"], ' +
                'input[name="silvercover_sms_stock_vonage_api_key"], ' +
                'input[name="silvercover_sms_stock_vonage_api_secret"]'
            ).on('input change', updateTestButtonsState);
            toggleGatewaySettings();
        }

        /* =============================================================
           2. Send Mode Toggle — per gateway pattern/plain rows
           ============================================================= */

        // Kavenegar send mode
        var $kavSendMode = $('input[name="silvercover_sms_stock_kavenegar_send_mode"]');

        function toggleKavSendMode() {
            var mode = $('input[name="silvercover_sms_stock_kavenegar_send_mode"]:checked').val();

            if (mode === 'pattern') {
                $('.sp-kav-pattern-row').show();
                $('.sp-kav-plain-row').hide();
            } else {
                $('.sp-kav-pattern-row').hide();
                $('.sp-kav-plain-row').show();
            }
        }

        if ($kavSendMode.length) {
            $kavSendMode.on('change', toggleKavSendMode);
            toggleKavSendMode();
        }

        // SMS.ir send mode
        var $smsirSendMode = $('input[name="silvercover_sms_stock_smsir_send_mode"]');

        function toggleSmsirSendMode() {
            var mode = $('input[name="silvercover_sms_stock_smsir_send_mode"]:checked').val();

            if (mode === 'pattern') {
                $('.sp-smsir-pattern-row').show();
                $('.sp-smsir-plain-row').hide();
            } else {
                $('.sp-smsir-pattern-row').hide();
                $('.sp-smsir-plain-row').show();
            }
        }

        if ($smsirSendMode.length) {
            $smsirSendMode.on('change', toggleSmsirSendMode);
            toggleSmsirSendMode();
        }

        // MeliPayamak send mode
        var $meliSendMode = $('input[name="silvercover_sms_stock_melipayamak_send_mode"]');

        function toggleMeliSendMode() {
            var mode = $('input[name="silvercover_sms_stock_melipayamak_send_mode"]:checked').val();

            if (mode === 'pattern') {
                $('.sp-meli-pattern-row').show();
                $('.sp-meli-plain-row').hide();
            } else {
                $('.sp-meli-pattern-row').hide();
                $('.sp-meli-plain-row').show();
            }
        }

        if ($meliSendMode.length) {
            $meliSendMode.on('change', toggleMeliSendMode);
            toggleMeliSendMode();
        }

        /* =============================================================
           3. Test Connection
           ============================================================= */

        $('#sp-test-connection').on('click', function () {
            var $btn = $(this);
            var $result = $('#sp-test-connection-result');

            if (typeof silvercover_sms_stock_admin === 'undefined') {
                return;
            }

            var selectedGateway = $gateway.length ? $gateway.val() : '';
            var requestData = {
                action: 'silvercover_sms_stock_test_connection',
                nonce: silvercover_sms_stock_admin.nonce,
                gateway: selectedGateway
            };

            if (selectedGateway === 'kavenegar') {
                var $kavInput = $('input[name="silvercover_sms_stock_kavenegar_api_key"]');
                if (!$kavInput.prop('disabled') && $.trim($kavInput.val() || '') !== '') {
                    requestData.api_key = $.trim($kavInput.val());
                }
            } else if (selectedGateway === 'smsir') {
                var $smsirInput = $('input[name="silvercover_sms_stock_smsir_api_key"]');
                if (!$smsirInput.prop('disabled') && $.trim($smsirInput.val() || '') !== '') {
                    requestData.api_key = $.trim($smsirInput.val());
                }
            } else if (selectedGateway === 'melipayamak') {
                var $meliUserInput = $('input[name="silvercover_sms_stock_melipayamak_username"]');
                var $meliPassInput = $('input[name="silvercover_sms_stock_melipayamak_password"]');
                if (!$meliUserInput.prop('disabled') && $.trim($meliUserInput.val() || '') !== '') {
                    requestData.username = $.trim($meliUserInput.val());
                }
                if (!$meliPassInput.prop('disabled') && $.trim($meliPassInput.val() || '') !== '') {
                    requestData.password = $.trim($meliPassInput.val());
                }
            } else if (selectedGateway === 'twilio') {
                var $twilioSidInput = $('input[name="silvercover_sms_stock_twilio_account_sid"]');
                var $twilioTokenInput = $('input[name="silvercover_sms_stock_twilio_auth_token"]');
                if (!$twilioSidInput.prop('disabled') && $.trim($twilioSidInput.val() || '') !== '') {
                    requestData.account_sid = $.trim($twilioSidInput.val());
                }
                if (!$twilioTokenInput.prop('disabled') && $.trim($twilioTokenInput.val() || '') !== '') {
                    requestData.auth_token = $.trim($twilioTokenInput.val());
                }
            } else if (selectedGateway === 'vonage') {
                var $vonageKeyInput = $('input[name="silvercover_sms_stock_vonage_api_key"]');
                var $vonageSecretInput = $('input[name="silvercover_sms_stock_vonage_api_secret"]');
                if (!$vonageKeyInput.prop('disabled') && $.trim($vonageKeyInput.val() || '') !== '') {
                    requestData.api_key = $.trim($vonageKeyInput.val());
                }
                if (!$vonageSecretInput.prop('disabled') && $.trim($vonageSecretInput.val() || '') !== '') {
                    requestData.api_secret = $.trim($vonageSecretInput.val());
                }
            }

            $btn.prop('disabled', true);
            $result
                .removeClass('sp-result-success sp-result-error')
                .text(silvercover_sms_stock_admin.i18n.testing_connection);

            $.ajax({
                url: silvercover_sms_stock_admin.ajax_url,
                type: 'POST',
                data: requestData,
                success: function (response) {
                    if (response.success) {
                        $result.addClass('sp-result-success').text(response.data.message);
                    } else {
                        $result.addClass('sp-result-error').text(response.data.message);
                    }
                },
                error: function (xhr, status, error) {
                    $result.addClass('sp-result-error').text(
                        silvercover_sms_stock_admin.i18n.error + ': ' + (error || status)
                    );
                },
                complete: function () {
                    updateTestButtonsState();
                }
            });
        });

        /* =============================================================
           4. Send Test SMS
           ============================================================= */

        $('#sp-send-test-sms').on('click', function () {
            var $btn = $(this);
            var $result = $('#sp-test-sms-result');
            var $phone = $('#sp-test-phone');
            var phone = $phone.val().trim();

            if (typeof silvercover_sms_stock_admin === 'undefined') {
                return;
            }

            if (!phone) {
                $result
                    .removeClass('sp-result-success')
                    .addClass('sp-result-error')
                    .text(silvercover_sms_stock_admin.i18n.error + ': Phone number is required.');
                $phone.focus();
                return;
            }

            if (!/^(\+98|0)?9\d{9}$/.test(phone)) {
                $result
                    .removeClass('sp-result-success')
                    .addClass('sp-result-error')
                    .text(silvercover_sms_stock_admin.i18n.error + ': Invalid phone number format.');
                $phone.focus();
                return;
            }

            $btn.prop('disabled', true);
            $result
                .removeClass('sp-result-success sp-result-error')
                .text(silvercover_sms_stock_admin.i18n.sending_test_sms);

            $.ajax({
                url: silvercover_sms_stock_admin.ajax_url,
                type: 'POST',
                data: {
                    action: 'silvercover_sms_stock_send_test_sms',
                    nonce: silvercover_sms_stock_admin.nonce,
                    phone: phone,
                    gateway: $gateway.length ? $gateway.val() : ''
                },
                success: function (response) {
                    if (response.success) {
                        $result.addClass('sp-result-success').text(response.data.message);
                    } else {
                        $result.addClass('sp-result-error').text(response.data.message);
                    }
                },
                error: function (xhr, status, error) {
                    $result.addClass('sp-result-error').text(
                        silvercover_sms_stock_admin.i18n.error + ': ' + (error || status)
                    );
                },
                complete: function () {
                    updateTestButtonsState();
                }
            });
        });

        $('#sp-test-phone').on('keypress', function (e) {
            if (e.which === 13) {
                e.preventDefault();
                $('#sp-send-test-sms').trigger('click');
            }
        });

        /* =============================================================
           5. Live Preview — Settings Display Tab
           ============================================================= */

        var $previewBox = $('#sp-preview-box');
        var $previewHeading = $('#sp-preview-heading');
        var $previewDesc = $('#sp-preview-desc');
        var $previewBtn = $('#sp-preview-btn');

        if ($previewBox.length) {

            $('input[name="silvercover_sms_stock_heading_text"]').on('input', function () {
                $previewHeading.text($(this).val());
            });

            $('textarea[name="silvercover_sms_stock_description_text"]').on('input', function () {
                $previewDesc.text($(this).val());
            });

            $('input[name="silvercover_sms_stock_button_text"]').on('input', function () {
                $previewBtn.text($(this).val());
            });

            $('input[name="silvercover_sms_stock_btn_bg_color"]').on('input', function () {
                var color = $(this).val();
                $previewBtn.css('background-color', color);
                $(this).next('code').text(color);
            });

            $('input[name="silvercover_sms_stock_btn_text_color"]').on('input', function () {
                var color = $(this).val();
                $previewBtn.css('color', color);
                $(this).next('code').text(color);
            });

            $('input[name="silvercover_sms_stock_label_color"]').on('input', function () {
                var color = $(this).val();
                $previewHeading.css('color', color);
                $previewDesc.css('color', color);
                $(this).next('code').text(color);
            });

            $('input[name="silvercover_sms_stock_box_bg_color"]').on('input', function () {
                var color = $(this).val();
                $previewBox.css('background-color', color);
                $(this).next('code').text(color);
            });

            $('input[name="silvercover_sms_stock_btn_border_radius"]').on('input', function () {
                $previewBtn.css('border-radius', $(this).val() + 'px');
            });
        }

        /* =============================================================
           6. Settings Tab — Unsaved Changes Warning
           ============================================================= */

        var formChanged = false;

        $('.form-table input, .form-table select, .form-table textarea').on('change input', function () {
            formChanged = true;
        });

        $('form').on('submit', function () {
            formChanged = false;
        });

        $(window).on('beforeunload', function () {
            if (formChanged) {
                return silvercover_sms_stock_admin.i18n.confirm_delete || 'You have unsaved changes.';
            }
        });

        /* =============================================================
           7. Color Input — Sync with Code Display
           ============================================================= */

        $('input[type="color"]').each(function () {
            var $input = $(this);
            var $code = $input.next('code');

            if ($code.length) {
                $input.on('input change', function () {
                    $code.text($input.val());
                });
            }
        });

        /* =============================================================
           8. Confirm Dialogs for Dangerous Actions
           ============================================================= */

        $('#bulk-action-form').on('submit', function (e) {
            var action1 = $('select[name="action"]').val();
            var action2 = $('select[name="action2"]').val();
            var selected = action1 !== '-1' ? action1 : action2;

            if (selected === 'bulk_delete') {
                var checked = $('input[name="subscription_ids[]"]:checked').length;
                if (checked === 0) {
                    e.preventDefault();
                    alert(silvercover_sms_stock_admin.i18n.no_results || 'No items selected.');
                    return false;
                }
                if (!confirm(silvercover_sms_stock_admin.i18n.confirm_delete || 'Are you sure?')) {
                    e.preventDefault();
                    return false;
                }
            }

            if (selected === 'bulk_notify') {
                var checked2 = $('input[name="subscription_ids[]"]:checked').length;
                if (checked2 === 0) {
                    e.preventDefault();
                    alert(silvercover_sms_stock_admin.i18n.no_results || 'No items selected.');
                    return false;
                }
                if (!confirm(silvercover_sms_stock_admin.i18n.confirm_notify || 'Are you sure?')) {
                    e.preventDefault();
                    return false;
                }
            }
        });

        /* =============================================================
           9. Copy Shortcode to Clipboard
           ============================================================= */

        $(document).on('click', '.sp-copy-shortcode', function (e) {
            e.preventDefault();
            var $code = $(this).prev('code');
            if (!$code.length) {
                $code = $(this).closest('td').find('code').first();
            }

            var text = $code.text().trim();

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(function () {
                    var $btn = $(e.target);
                    var original = $btn.text();
                    $btn.text('✓ Copied!');
                    setTimeout(function () {
                        $btn.text(original);
                    }, 2000);
                });
            } else {
                var $temp = $('<textarea>');
                $('body').append($temp);
                $temp.val(text).select();
                document.execCommand('copy');
                $temp.remove();

                var $btn2 = $(e.target);
                var original2 = $btn2.text();
                $btn2.text('✓ Copied!');
                setTimeout(function () {
                    $btn2.text(original2);
                }, 2000);
            }
        });

        /* =============================================================
           10. Auto-dismiss Success Notices
           ============================================================= */

        $('.notice.notice-success.is-dismissible').each(function () {
            var $notice = $(this);
            setTimeout(function () {
                $notice.fadeOut(400, function () {
                    $(this).remove();
                });
            }, 5000);
        });

        /* =============================================================
           11. Search Box — Enter Key Support
           ============================================================= */

        $('#silvercover_sms_stock_search-search-input').on('keypress', function (e) {
            if (e.which === 13) {
                e.preventDefault();
                $(this).closest('form').find('#search-submit').trigger('click');
            }
        });

    });

})(jQuery);
