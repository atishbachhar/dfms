(function () {
    'use strict';

    const body = document.body;
    const baseUrl = body.dataset.baseUrl || '/';
    const locale = body.dataset.locale || 'en';

    function csrfToken() {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    function csrfHeader() {
        const meta = document.querySelector('meta[name="csrf-header"]');
        return meta ? meta.getAttribute('content') : 'X-CSRF-TOKEN';
    }

    // Sidebar collapse state persists per browser.
    const sidebarToggle = document.getElementById('dfmsSidebarToggle');
    if (sidebarToggle) {
        const stored = window.localStorage.getItem('dfms.sidebar.collapsed');
        if (stored === '1') {
            body.classList.add('dfms-sidebar-collapsed');
            sidebarToggle.setAttribute('aria-expanded', 'false');
        }

        sidebarToggle.addEventListener('click', function () {
            const collapsed = body.classList.toggle('dfms-sidebar-collapsed');
            sidebarToggle.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            window.localStorage.setItem('dfms.sidebar.collapsed', collapsed ? '1' : '0');
        });
    }

    // Farm switcher submits immediately after a verified selection.
    document.querySelectorAll('[data-farm-select]').forEach(function (select) {
        select.addEventListener('change', function () {
            if (select.form) {
                select.form.submit();
            }
        });
    });

    // Confirmation prompts for destructive actions.
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            const message = form.getAttribute('data-confirm') || 'Are you sure?';

            if (window.Swal) {
                event.preventDefault();
                window.Swal.fire({
                    title: message,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'OK',
                    cancelButtonText: 'Cancel',
                    confirmButtonColor: '#b91c1c'
                }).then(function (result) {
                    if (result.isConfirmed) {
                        form.dataset.confirmed = '1';
                        form.submit();
                    }
                });
            } else if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });

    // Keep CSRF tokens fresh for AJAX clients.
    window.DFMS = {
        baseUrl: baseUrl,
        locale: locale,
        csrfToken: csrfToken,
        csrfHeader: csrfHeader,
        url: function (path) {
            return baseUrl.replace(/\/$/, '') + '/' + String(path).replace(/^\//, '');
        },
        request: function (path, options) {
            const settings = Object.assign({ method: 'GET', headers: {} }, options || {});
            settings.headers = Object.assign({
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }, settings.headers);

            if (settings.method && settings.method.toUpperCase() !== 'GET') {
                settings.headers[csrfHeader()] = csrfToken();
            }

            return fetch(window.DFMS.url(path), settings).then(function (response) {
                return response.json().then(function (payload) {
                    return { ok: response.ok, status: response.status, payload: payload };
                }).catch(function () {
                    return { ok: response.ok, status: response.status, payload: null };
                });
            });
        }
    };

    // Bootstrap tooltips (opt-in via data-bs-toggle="tooltip").
    if (window.bootstrap) {
        document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (element) {
            new window.bootstrap.Tooltip(element);
        });
    }

    // Mark unsaved form changes to warn before leaving.
    let dirty = false;
    document.querySelectorAll('form[data-dirty-check]').forEach(function (form) {
        form.addEventListener('input', function () { dirty = true; });
        form.addEventListener('submit', function () { dirty = false; });
    });
    window.addEventListener('beforeunload', function (event) {
        if (!dirty) {
            return;
        }
        event.preventDefault();
        event.returnValue = '';
    });
})();
