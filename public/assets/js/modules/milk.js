/**
 * Milk production entry sheet: live totals, unusual-yield warning, and
 * Enter-to-next-row so a whole herd can be keyed in without the mouse.
 */
(function () {
    'use strict';

    initCollectionSelect();
    initCloseForm();

    var form = document.getElementById('milk-entry-form');

    if (!form) {
        return;
    }

    var inputs = Array.prototype.slice.call(form.querySelectorAll('.js-litre'));
    var max = parseFloat(form.dataset.max || '0');
    var totalEl = document.getElementById('milk-total');
    var countEl = document.getElementById('milk-count');

    function check(input) {
        var v = parseFloat(input.value);
        var avg = parseFloat(input.dataset.avg || '');
        var off = false;

        if (!isNaN(v)) {
            off = (max > 0 && v > max) || v < 0;
            // Flag values far from this animal's recent average for the session.
            if (!off && !isNaN(avg) && avg > 0) {
                off = Math.abs(v - avg) / avg > 0.4;
            }
        }

        input.classList.toggle('is-warning', off);
    }

    function recalc() {
        var total = 0, count = 0;

        inputs.forEach(function (input) {
            var v = parseFloat(input.value);

            if (!isNaN(v) && v > 0) {
                total += v;
                count++;
            }
        });

        if (totalEl) { totalEl.textContent = total.toFixed(2); }
        if (countEl) { countEl.textContent = String(count); }
    }

    inputs.forEach(function (input, index) {
        input.addEventListener('input', function () { check(input); recalc(); });
        input.addEventListener('keydown', function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                var next = inputs.slice(index + 1).find(function (el) { return !el.readOnly; });

                if (next) {
                    next.focus();
                    next.select();
                } else {
                    form.querySelector('button[type="submit"]').focus();
                }
            }
        });
        check(input);
    });

    // Guard against a double submit on slow connections.
    form.addEventListener('submit', function () {
        var btn = form.querySelector('button[type="submit"]');

        if (btn) {
            setTimeout(function () { btn.disabled = true; }, 0);
        }
    });

    recalc();
    /** New batch: select-all and running total of the ticked production rows. */
    function initCollectionSelect() {
        var box = document.querySelector('[data-collection-select]');
        if (!box) { return; }

        var all = box.querySelector('[data-select-all]');
        var checks = Array.prototype.slice.call(box.querySelectorAll('[data-row-check]'));
        var out = box.querySelector('[data-selected-total]');

        function update() {
            var total = 0, n = 0;
            checks.forEach(function (c) {
                if (c.checked) { total += parseFloat(c.dataset.qty || '0'); n++; }
                c.closest('tr').classList.toggle('dfms-row-selected', c.checked);
            });
            if (out) { out.textContent = total.toFixed(3); }
            if (all) {
                all.checked = n === checks.length && n > 0;
                all.indeterminate = n > 0 && n < checks.length;
            }
        }

        if (all) {
            all.addEventListener('change', function () {
                checks.forEach(function (c) { c.checked = all.checked; });
                update();
            });
        }
        checks.forEach(function (c) { c.addEventListener('change', update); });
        update();
    }

    /** Close batch: live accepted + rejected vs measured check. */
    function initCloseForm() {
        var close = document.getElementById('close-form');
        if (!close) { return; }

        var measured = parseFloat(close.dataset.measured || '0');
        var tolerance = parseFloat(close.dataset.tolerance || '0');
        var acc = close.querySelector('[name="accepted_quantity_litre"]');
        var rej = close.querySelector('[name="rejected_quantity_litre"]');
        var out = close.querySelector('[data-reconcile]');

        function update() {
            var sum = (parseFloat(acc.value) || 0) + (parseFloat(rej.value) || 0);
            var diff = sum - measured;
            var ok = measured > 0 && Math.abs(diff) <= tolerance + 1e-9;

            out.className = 'small mt-2 fw-semibold ' + (ok ? 'text-success' : 'text-danger');
            out.textContent = sum.toFixed(3) + ' / ' + measured.toFixed(3) + ' L' + (ok ? ' ✓' : ' (' + (diff > 0 ? '+' : '') + diff.toFixed(3) + ')');
        }

        // Typing accepted fills rejected with the remainder (and vice versa stays manual).
        acc.addEventListener('input', function () {
            var a = parseFloat(acc.value);
            if (!isNaN(a) && measured > 0) {
                rej.value = Math.max(0, measured - a).toFixed(3);
            }
            update();
        });
        rej.addEventListener('input', update);
        update();
    }
})();
