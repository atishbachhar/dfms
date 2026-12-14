(function () {
    'use strict';

    // Server-rendered tables keep server-side pagination and filtering. This
    // module only enables client-side sorting/search where explicitly opted in.
    document.querySelectorAll('table[data-datatable]').forEach(function (table) {
        if (!window.jQuery || !window.jQuery.fn.DataTable) {
            return;
        }

        const options = {
            pageLength: parseInt(table.dataset.pageLength || '25', 10),
            lengthMenu: [10, 25, 50, 100],
            order: [],
            language: {
                search: '',
                searchPlaceholder: table.dataset.searchPlaceholder || 'Search',
                lengthMenu: '_MENU_',
                info: '',
                infoEmpty: '',
                zeroRecords: table.dataset.emptyText || 'No records found',
                paginate: { previous: '&laquo;', next: '&raquo;' }
            },
            dom: 'rtip'
        };

        window.jQuery(table).DataTable(options);
    });
})();
