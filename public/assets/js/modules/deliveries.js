/**
 * Delivery sheet: line totals, litres vs milk available, extra customer rows.
 * Preview only; the server recalculates and enforces every rule.
 */
(function () {
    'use strict';

    // Billing: select-all customers.
    var billAll = document.querySelector('[data-bill-all]');
    if (billAll) {
        var billRows = Array.prototype.slice.call(document.querySelectorAll('[data-bill-row]'));
        billAll.addEventListener('change', function () {
            billRows.forEach(function (c) { c.checked = billAll.checked; });
        });
        billRows.forEach(function (c) {
            c.addEventListener('change', function () {
                var n = billRows.filter(function (r) { return r.checked; }).length;
                billAll.checked = n === billRows.length;
                billAll.indeterminate = n > 0 && n < billRows.length;
            });
        });
    }

    var form = document.getElementById('delivery-form');

    if (!form) {
        return;
    }

    var body = form.querySelector('#delivery-lines tbody');
    var template = document.getElementById('delivery-extra-row');
    var available = form.dataset.available === '' ? null : parseFloat(form.dataset.available);
    var warning = document.getElementById('dl-warning');
    var next = body.querySelectorAll('tr.js-line').length;

    function cents(v) {
        var n = parseFloat(v);
        return isNaN(n) ? 0 : Math.round(n * 100);
    }

    function recalc() {
        var litres = 0, amount = 0;

        body.querySelectorAll('tr.js-line').forEach(function (tr, i) {
            var qty = parseFloat(tr.querySelector('.js-qty').value) || 0;
            var total = Math.round(qty * cents(tr.querySelector('.js-rate').value));

            tr.querySelector('.js-total').textContent = (total / 100).toFixed(2);
            tr.querySelector('.js-sl').textContent = String(i + 1);
            amount += total;

            if (tr.dataset.unit === 'litre') {
                litres += qty;
            }
        });

        document.getElementById('dl-litres').textContent = litres.toFixed(3);
        document.getElementById('dl-amount').textContent = (amount / 100).toFixed(2);

        var over = available !== null && litres > available + 1e-9;
        warning.className = 'small mt-2 ' + (over ? 'text-danger fw-semibold' : 'text-body-secondary');
        warning.textContent = available === null ? '' : litres.toFixed(3) + ' / ' + Math.max(0, available).toFixed(3) + ' L' + (over ? ' ⚠' : '');
    }

    document.getElementById('dl-add').addEventListener('click', function () {
        var empty = body.querySelector('.js-empty');
        if (empty) { empty.remove(); }

        var html = template.innerHTML.replace(/__I__/g, String(next++));
        body.insertAdjacentHTML('beforeend', html);
        recalc();
    });

    body.addEventListener('click', function (event) {
        var btn = event.target.closest('.js-remove');
        if (btn) {
            btn.closest('tr').remove();
            recalc();
        }
    });

    // Picking a product sets its unit and default rate.
    body.addEventListener('change', function (event) {
        if (event.target.classList.contains('js-product')) {
            var opt = event.target.selectedOptions[0];
            var tr = event.target.closest('tr');
            tr.dataset.unit = (opt && opt.dataset.unit) || '';
            var rate = tr.querySelector('.js-rate');
            if (opt && opt.dataset.rate && rate.value === '') {
                rate.value = opt.dataset.rate;
            }
        }
        recalc();
    });

    body.addEventListener('input', recalc);

    // Enter moves to the next quantity field.
    body.addEventListener('keydown', function (event) {
        if (event.key === 'Enter' && event.target.classList.contains('js-qty')) {
            event.preventDefault();
            var all = Array.prototype.slice.call(body.querySelectorAll('.js-qty'));
            var n = all[all.indexOf(event.target) + 1];
            if (n) { n.focus(); n.select(); }
        }
    });

    form.addEventListener('submit', function () {
        var btn = form.querySelector('button[type="submit"]');
        if (btn) { setTimeout(function () { btn.disabled = true; }, 0); }
    });

    recalc();
})();
