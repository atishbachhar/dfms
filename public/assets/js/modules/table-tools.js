/**
 * Table tools.
 *
 * 1. Generic registers ([data-list]): row selection, bulk delete button and
 *    export/print links that carry the selected ids (server builds the file).
 * 2. Any other list table (table[data-table-tools]): adds SL and select
 *    columns plus a Print / Export bar. The rendered cells are posted to
 *    /table-export, which returns PDF, XLSX, CSV or a print page.
 */
(function () {
    'use strict';

    var L = (window.DFMS_I18N && window.DFMS_I18N.tableTools) || {};

    function t(key, fallback) {
        return L[key] || fallback;
    }

    function el(tag, attrs, html) {
        var node = document.createElement(tag);
        Object.keys(attrs || {}).forEach(function (k) { node.setAttribute(k, attrs[k]); });
        if (html !== undefined) { node.innerHTML = html; }
        return node;
    }

    function escapeHtml(value) {
        var div = document.createElement('div');
        div.textContent = value == null ? '' : String(value);
        return div.innerHTML;
    }

    /**
     * Wire a select-all checkbox and row checkboxes; calls onChange(checkedBoxes).
     */
    function bindSelection(table, onChange) {
        var all = table.querySelector('[data-select-all]');
        var rows = function () { return Array.prototype.slice.call(table.querySelectorAll('[data-row-check]')); };

        function update() {
            var boxes = rows();
            var checked = boxes.filter(function (b) { return b.checked; });

            boxes.forEach(function (b) {
                var tr = b.closest('tr');
                if (tr) { tr.classList.toggle('dfms-row-selected', b.checked); }
            });

            if (all) {
                all.checked = boxes.length > 0 && checked.length === boxes.length;
                all.indeterminate = checked.length > 0 && checked.length < boxes.length;
            }

            onChange(checked);
        }

        if (all) {
            all.addEventListener('change', function () {
                rows().forEach(function (b) { b.checked = all.checked; });
                update();
            });
        }

        table.addEventListener('change', function (event) {
            if (event.target && event.target.matches('[data-row-check]')) {
                update();
            }
        });

        // Click anywhere on a row's SL cell toggles it, handy on touch screens.
        table.addEventListener('click', function (event) {
            var cell = event.target.closest && event.target.closest('.dfms-col-sl');
            if (cell) {
                var box = cell.parentNode.querySelector('[data-row-check]');
                if (box) { box.checked = !box.checked; update(); }
            }
        });

        update();

        return {
            clear: function () { rows().forEach(function (b) { b.checked = false; }); update(); },
            checked: function () { return rows().filter(function (b) { return b.checked; }); }
        };
    }

    // ------------------------------------------------------------------
    // 1. Generic server-side registers
    // ------------------------------------------------------------------
    document.querySelectorAll('[data-list]').forEach(function (card) {
        var table = card.querySelector('table');
        var bulk = card.querySelector('[data-bulk-form]');
        var info = card.querySelector('[data-selection]');
        var count = card.querySelector('[data-selection-count]');
        var template = (count && count.dataset.template) || t('selected', '{0} selected');
        var ids = [];

        if (!table) {
            return;
        }

        var selection = bindSelection(table, function (checked) {
            ids = checked.map(function (b) { return b.value; });

            if (bulk) { bulk.classList.toggle('d-none', ids.length === 0); }
            if (info) { info.classList.toggle('d-none', ids.length === 0); }
            if (count) { count.textContent = template.replace('{0}', String(ids.length)); }
        });

        var clear = card.querySelector('[data-clear-selection]');
        if (clear) { clear.addEventListener('click', selection.clear); }

        // Export/print use the selection when there is one.
        card.querySelectorAll('[data-export-link]').forEach(function (link) {
            var base = link.getAttribute('href');

            link.addEventListener('click', function () {
                link.setAttribute('href', ids.length ? base + '&ids=' + encodeURIComponent(ids.join(',')) : base);
            });
        });
    });

    // ------------------------------------------------------------------
    // 2. Client tables
    // ------------------------------------------------------------------
    function cellValue(td) {
        if (td.hasAttribute('data-export')) {
            return td.getAttribute('data-export');
        }

        var text = (td.innerText || td.textContent || '').replace(/\s+/g, ' ').trim();

        // Right-aligned money/quantity cells become real numbers in spreadsheets.
        if (td.classList.contains('text-end')) {
            var plain = text.replace(/^(-?)\s*(₹|৳|$|Rs\.?|रू|AED)\s*/, '$1').replace(/,/g, '');
            if (/^-?\d+(\.\d+)?$/.test(plain)) {
                return parseFloat(plain);
            }
        }

        return text;
    }

    function submitExport(format, payload) {
        var form = el('form', {
            method: 'post',
            action: (window.DFMS && window.DFMS.url) ? window.DFMS.url('table-export') : 'table-export',
            target: format === 'print' ? '_blank' : '_self',
            class: 'd-none'
        });

        form.appendChild(el('input', { type: 'hidden', name: 'format', value: format }));
        var data = el('input', { type: 'hidden', name: 'payload' });
        data.value = JSON.stringify(payload);
        form.appendChild(data);
        document.body.appendChild(form);
        form.submit();
        setTimeout(function () { form.remove(); }, 1000);
    }

    function enhance(table) {
        if (table.dataset.toolsReady) {
            return;
        }
        table.dataset.toolsReady = '1';

        var headRow = table.tHead && table.tHead.rows[0];
        var selectable = table.dataset.select !== 'false';

        if (!headRow) {
            return;
        }

        // Header: [select] [SL] ...
        var slTh = el('th', { scope: 'col', class: 'dfms-col-sl' }, escapeHtml(t('sl', 'SL')));
        headRow.insertBefore(slTh, headRow.cells[0]);

        if (selectable) {
            var checkTh = el('th', { scope: 'col', class: 'dfms-col-check' });
            checkTh.appendChild(el('input', { class: 'form-check-input', type: 'checkbox', 'data-select-all': '', 'aria-label': t('selectAll', 'Select all') }));
            headRow.insertBefore(checkTh, slTh);
        }

        var n = 0;
        Array.prototype.forEach.call(table.tBodies, function (body) {
            Array.prototype.forEach.call(body.rows, function (tr) {
                var first = tr.cells[0];

                // Placeholder rows ("No records") just widen.
                if (tr.cells.length === 1 && first && first.colSpan > 1) {
                    first.colSpan += selectable ? 2 : 1;
                    tr.dataset.placeholder = '1';
                    return;
                }

                n++;
                tr.insertBefore(el('td', { class: 'dfms-col-sl' }, String(n)), first);

                if (selectable) {
                    var td = el('td', { class: 'dfms-col-check' });
                    td.appendChild(el('input', { class: 'form-check-input', type: 'checkbox', 'data-row-check': '', value: String(n), 'aria-label': t('selectRow', 'Select row') + ' ' + n }));
                    tr.insertBefore(td, tr.cells[0]);
                }
            });
        });

        Array.prototype.forEach.call(table.tFoot ? table.tFoot.rows : [], function (tr) {
            if (tr.cells[0]) { tr.cells[0].colSpan += selectable ? 2 : 1; }
        });

        // Toolbar
        var bar = el('div', { class: 'dfms-table-tools' });
        var countEl = el('span', { class: 'dfms-list-count' }, escapeHtml(t('records', '{0} records').replace('{0}', String(n))));
        var selEl = el('span', { class: 'dfms-list-selection d-none' });
        // Print/Export on the left, followed by the row count and selection.
        var actions = el('div', { class: 'dfms-list-tools' });
        actions.innerHTML =
            '<button type="button" class="btn btn-sm btn-outline-secondary" data-format="print"><i class="bi bi-printer me-1" aria-hidden="true"></i>' + escapeHtml(t('print', 'Print')) + '</button>' +
            '<div class="dropdown">' +
            '<button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false"><i class="bi bi-download me-1" aria-hidden="true"></i>' + escapeHtml(t('export', 'Export')) + '</button>' +
            '<ul class="dropdown-menu">' +
            '<li><button type="button" class="dropdown-item" data-format="pdf"><i class="bi bi-filetype-pdf me-2 text-danger" aria-hidden="true"></i>PDF</button></li>' +
            '<li><button type="button" class="dropdown-item" data-format="xlsx"><i class="bi bi-file-earmark-excel me-2 text-success" aria-hidden="true"></i>' + escapeHtml(t('xlsx', 'Excel (XLSX)')) + '</button></li>' +
            '<li><button type="button" class="dropdown-item" data-format="csv"><i class="bi bi-filetype-csv me-2 text-primary" aria-hidden="true"></i>CSV</button></li>' +
            '</ul></div>';

        actions.appendChild(countEl);
        actions.appendChild(selEl);
        bar.appendChild(actions);

        var wrapper = table.closest('.table-responsive') || table;
        wrapper.parentNode.insertBefore(bar, wrapper);

        var selection = selectable ? bindSelection(table, function (checked) {
            selEl.classList.toggle('d-none', checked.length === 0);
            selEl.textContent = t('selected', '{0} selected').replace('{0}', String(checked.length));
        }) : null;

        actions.addEventListener('click', function (event) {
            var button = event.target.closest('[data-format]');

            if (!button) {
                return;
            }

            var offset = selectable ? 1 : 0;
            var skip = {};
            var headers = [];

            Array.prototype.forEach.call(headRow.cells, function (th, i) {
                if (i < offset || th.hasAttribute('data-no-export') || (i === headRow.cells.length - 1 && th.textContent.trim() === '')) {
                    skip[i] = true;
                    return;
                }
                headers.push((th.innerText || th.textContent || '').replace(/\s+/g, ' ').trim());
            });

            var chosen = selection ? selection.checked().map(function (b) { return b.closest('tr'); }) : [];
            var rows = [];
            var source = chosen.length ? chosen : Array.prototype.slice.call(table.querySelectorAll('tbody tr')).filter(function (tr) {
                return !tr.dataset.placeholder && tr.offsetParent !== null;
            });

            source.forEach(function (tr, index) {
                var line = [];
                Array.prototype.forEach.call(tr.cells, function (td, i) {
                    if (skip[i]) { return; }
                    line.push(i === offset ? index + 1 : cellValue(td));
                });
                rows.push(line);
            });

            submitExport(button.dataset.format, {
                title: table.dataset.title || document.title.split('|')[0].trim(),
                subtitle: table.dataset.subtitle || '',
                headers: headers,
                rows: rows
            });
        });
    }

    document.querySelectorAll('table[data-table-tools]').forEach(enhance);
    window.DFMS_TABLE_TOOLS = { enhance: enhance };
})();
