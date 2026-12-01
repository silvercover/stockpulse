(function () {
    'use strict';

    if (typeof silvercover_sms_stock_plugins_page === 'undefined') {
        return;
    }

    var config = silvercover_sms_stock_plugins_page;

    document.addEventListener('click', function (e) {
        var link = e.target.closest('a');
        if (!link) {
            return;
        }
        var href = link.getAttribute('href');
        if (!href) {
            return;
        }

        if (
            config.wc_active &&
            config.wc_plugin &&
            config.wc_warning &&
            href.indexOf('action=deactivate') !== -1 &&
            href.indexOf(encodeURIComponent(config.wc_plugin)) !== -1
        ) {
            if (!confirm(config.wc_warning)) {
                e.preventDefault();
                e.stopPropagation();
                return false;
            }
        }

        if (
            config.plugin_file &&
            config.uninstall_warning &&
            href.indexOf('action=delete-selected') !== -1 &&
            href.indexOf(encodeURIComponent(config.plugin_file)) !== -1
        ) {
            if (!confirm(config.uninstall_warning)) {
                e.preventDefault();
                e.stopPropagation();
                return false;
            }
        }
    }, true);

    var bulkForm = document.getElementById('bulk-action-form');
    if (bulkForm && config.plugin_file && config.uninstall_warning) {
        bulkForm.addEventListener('submit', function (e) {
            var action1 = document.querySelector('select[name="action"]');
            var action2 = document.querySelector('select[name="action2"]');
            var selectedAction = '';
            if (action1 && action1.value === 'delete-selected') {
                selectedAction = 'delete-selected';
            }
            if (action2 && action2.value === 'delete-selected') {
                selectedAction = 'delete-selected';
            }
            if (selectedAction !== 'delete-selected') {
                return;
            }

            var checkboxes = document.querySelectorAll('input[name="checked[]"]:checked');
            var ourPluginSelected = false;
            checkboxes.forEach(function (cb) {
                if (cb.value === config.plugin_file) {
                    ourPluginSelected = true;
                }
            });

            if (ourPluginSelected && !confirm(config.uninstall_warning)) {
                e.preventDefault();
                e.stopPropagation();
                return false;
            }
        });
    }
})();
