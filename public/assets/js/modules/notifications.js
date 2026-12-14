(function () {
    'use strict';

    const badge = document.querySelector('.dfms-notification-badge');
    if (!badge || !window.DFMS) {
        return;
    }

    function refresh() {
        window.DFMS.request('api/v1/notifications/unread-count').then(function (result) {
            if (!result.ok || !result.payload || !result.payload.data) {
                return;
            }

            const count = parseInt(result.payload.data.count || '0', 10);
            if (count > 0) {
                badge.textContent = count > 99 ? '99+' : String(count);
                badge.hidden = false;
            } else {
                badge.hidden = true;
            }
        }).catch(function () {
            // Keep the server-rendered badge on network errors.
        });
    }

    window.setInterval(refresh, 60000);
})();
