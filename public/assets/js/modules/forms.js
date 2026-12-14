(function () {
    'use strict';

    // Auto-dismiss success flashes so the page stays tidy.
    document.querySelectorAll('.dfms-alert.alert-success, .dfms-alert.alert-info').forEach(function (alert) {
        window.setTimeout(function () {
            if (window.bootstrap && window.bootstrap.Alert) {
                window.bootstrap.Alert.getOrCreateInstance(alert).close();
            }
        }, 6000);
    });

    // Prevent double-submitting a form while a request is in flight.
    document.querySelectorAll('form').forEach(function (form) {
        form.addEventListener('submit', function () {
            const submit = form.querySelector('button[type="submit"]');
            if (!submit || submit.dataset.submitting === '1') {
                return;
            }
            submit.dataset.submitting = '1';
            window.setTimeout(function () {
                submit.disabled = true;
                submit.classList.add('disabled');
            }, 10);
        });
    });

    // Basic dependent-select helper: add data-lookup-url to populate options.
    document.querySelectorAll('select[data-lookup-url]').forEach(function (select) {
        select.addEventListener('change', function () {
            const target = document.querySelector(select.dataset.lookupTarget || '');
            if (!target || !select.value) {
                return;
            }

            window.DFMS.request(select.dataset.lookupUrl + '?id=' + encodeURIComponent(select.value)).then(function (result) {
                if (!result.ok || !result.payload || !result.payload.data) {
                    return;
                }
                target.innerHTML = '';
                (result.payload.data || []).forEach(function (item) {
                    const option = document.createElement('option');
                    option.value = item.id;
                    option.textContent = item.label;
                    target.appendChild(option);
                });
            });
        });
    });
})();
