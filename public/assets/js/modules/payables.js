/**
 * Supplier payment form: load open bills, oldest-first preview, manual
 * allocation, advance left. Preview only; the server re-checks everything.
 */
(function () {
    'use strict';

    var form = document.getElementById('supplier-payment-form');

    if (!form) {
        return;
    }

    var supplier = form.querySelector('#supplier_id');
    var amount = form.querySelector('#amount');
    var method = form.querySelector('#payment_method');
    var refStar = form.querySelector('[data-ref-required]');
    var body = form.querySelector('#bill-table tbody');
    var left = form.querySelector('[data-left]');
    var balance = form.querySelector('[data-supplier-balance]');
    var payAll = form.querySelector('[data-pay-all]');
    var preselect = parseInt(form.getAttribute('data-preselect-bill') || '0', 10);
    var oldAlloc = {};
    var bills = [];

    try {
        oldAlloc = JSON.parse(form.getAttribute('data-old-allocations') || '{}') || {};
    } catch (e) {
        oldAlloc = {};
    }

    function cents(v) {
        var n = parseFloat(v);
        return isFinite(n) ? Math.round(n * 100) : 0;
    }

    function fmt(c) {
        return (c / 100).toFixed(2);
    }

    function esc(s) {
        return String(s === null || s === undefined ? '' : s).replace(/[&<>"']/g, function (ch) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch];
        });
    }

    function mode() {
        var checked = form.querySelector('input[name="allocation_mode"]:checked');
        return checked ? checked.value : 'auto';
    }

    function inputs() {
        return Array.prototype.slice.call(body.querySelectorAll('input[data-alloc]'));
    }

    // Auto: show the oldest-first spread the server will apply; inputs read-only.
    function spread() {
        var rest = cents(amount.value);
        inputs().forEach(function (input) {
            var open = cents(input.getAttribute('max'));
            var take = Math.min(rest, open);
            input.value = take > 0 ? fmt(take) : '';
            rest -= Math.max(take, 0);
        });
    }

    function refresh() {
        var auto = mode() === 'auto';

        inputs().forEach(function (input) {
            input.readOnly = auto;
            // In auto mode nothing is posted per bill; the server allocates.
            input.disabled = auto;
        });

        if (auto) {
            spread();
        }

        var used = inputs().reduce(function (sum, input) { return sum + cents(input.value); }, 0);
        var rest = cents(amount.value) - used;
        left.textContent = fmt(rest);
        left.classList.toggle('text-danger', rest < 0);

        inputs().forEach(function (input) {
            input.classList.toggle('is-invalid', cents(input.value) > cents(input.getAttribute('max')));
        });

        refStar.hidden = method.value === 'cash';
    }

    function load() {
        var id = supplier.value;
        bills = [];
        balance.textContent = '';
        payAll.hidden = true;

        if (!id) {
            body.innerHTML = '<tr data-empty><td colspan="7" class="text-body-tertiary py-3">' + esc(form.getAttribute('data-label-pick')) + '</td></tr>';
            refresh();
            return;
        }

        fetch(form.getAttribute('data-bills-url').replace('__ID__', encodeURIComponent(id)), {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                var data = (res && res.data) || {};
                var bal = cents(data.balance);
                bills = data.bills || [];

                balance.textContent = bal >= 0
                    ? form.getAttribute('data-label-owed') + ': ' + fmt(bal)
                    : form.getAttribute('data-label-advance') + ': ' + fmt(-bal);
                balance.classList.toggle('text-danger', bal > 0);

                if (!bills.length) {
                    body.innerHTML = '<tr data-empty><td colspan="7" class="text-body-tertiary py-3">' + esc(form.getAttribute('data-label-none')) + '</td></tr>';
                    refresh();
                    return;
                }

                body.innerHTML = bills.map(function (b) {
                    var old = oldAlloc[b.id] !== undefined ? oldAlloc[b.id] : (preselect === parseInt(b.id, 10) ? b.balance : '');
                    var overdue = b.due_date && b.due_date < new Date().toISOString().slice(0, 10);
                    return '<tr>'
                        + '<td>' + esc(b.grn_number) + (b.po_number ? ' <span class="small text-body-secondary">' + esc(b.po_number) + '</span>' : '') + '</td>'
                        + '<td>' + esc(b.supplier_invoice_no || '—') + '</td>'
                        + '<td>' + esc(b.received_date) + '</td>'
                        + '<td' + (overdue ? ' class="text-danger fw-semibold"' : '') + '>' + esc(b.due_date || '—') + '</td>'
                        + '<td class="text-end">' + esc(b.bill_amount) + '</td>'
                        + '<td class="text-end">' + esc(b.balance) + '</td>'
                        + '<td><input class="form-control form-control-sm text-end" type="number" min="0" step="0.01" data-alloc'
                        + ' max="' + esc(b.balance) + '" name="allocations[' + parseInt(b.id, 10) + ']" value="' + esc(old) + '"></td>'
                        + '</tr>';
                }).join('');

                var total = bills.reduce(function (sum, b) { return sum + cents(b.balance); }, 0);
                payAll.hidden = total <= 0;
                payAll.setAttribute('data-total', fmt(total));

                if (preselect && !amount.value) {
                    var bill = bills.filter(function (b) { return parseInt(b.id, 10) === preselect; })[0];
                    if (bill) {
                        amount.value = bill.balance;
                    }
                }

                refresh();
            })
            .catch(function () {
                body.innerHTML = '<tr data-empty><td colspan="7" class="text-danger py-3">—</td></tr>';
            });
    }

    supplier.addEventListener('change', function () {
        preselect = 0;
        oldAlloc = {};
        load();
    });
    amount.addEventListener('input', refresh);
    method.addEventListener('change', refresh);
    body.addEventListener('input', refresh);
    Array.prototype.forEach.call(form.querySelectorAll('input[name="allocation_mode"]'), function (r) {
        r.addEventListener('change', refresh);
    });
    payAll.addEventListener('click', function () {
        amount.value = payAll.getAttribute('data-total');
        refresh();
    });

    load();
})();
