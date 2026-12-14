/** Print page buttons; opens the print dialog once the page has loaded. */
(function () {
    'use strict';

    document.addEventListener('click', function (event) {
        var action = event.target && event.target.getAttribute('data-action');

        if (action === 'print') {
            window.print();
        } else if (action === 'close') {
            window.close();
        }
    });

    window.addEventListener('load', function () {
        setTimeout(function () { window.print(); }, 250);
    });
})();
