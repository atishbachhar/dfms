/**
 * Treatment and vaccination forms: medicine rows, unit and stock hints.
 * Preview only; the server checks stock and every rule again.
 */
(function () {
    'use strict';

    var source = document.querySelector('[data-health-i18n]');
    var i18n = {
        overStock: source ? source.getAttribute('data-over-stock') : 'More than in stock',
        autoDue: source ? source.getAttribute('data-auto-due') : 'Blank: due on',
        oneOff: source ? source.getAttribute('data-one-off') : ''
    };

    function fmt(n) {
        return (Math.round(n * 1000) / 1000).toLocaleString(undefined, { maximumFractionDigits: 3 });
    }

    // Unit label and "more than in stock" warning for one medicine + quantity pair.
    function bindPair(select, qty, unitEl, noteEl) {
        function update() {
            var opt = select.options[select.selectedIndex];
            var unit = opt && opt.value ? opt.getAttribute('data-unit') : '';
            var available = opt && opt.value ? parseFloat(opt.getAttribute('data-available') || '0') : 0;
            var wanted = parseFloat(qty.value || '0');

            if (unitEl) {
                unitEl.textContent = unit || '—';
            }

            var over = opt && opt.value && wanted > available + 1e-9;
            qty.classList.toggle('is-invalid', !!over);

            if (noteEl) {
                noteEl.textContent = over ? (i18n.overStock || 'More than in stock') + ' (' + fmt(available) + ' ' + unit + ')' : '';
                noteEl.classList.toggle('text-danger', !!over);
            }
        }

        select.addEventListener('change', update);
        qty.addEventListener('input', update);
        update();
    }

    // Treatment: repeatable medicine rows.
    var form = document.getElementById('treatment-form');

    if (form) {
        var body = form.querySelector('#treatment-lines tbody');
        var template = document.getElementById('treatment-line-template');
        var next = body.querySelectorAll('[data-line]').length;

        var bindRow = function (row) {
            bindPair(row.querySelector('[data-medicine]'), row.querySelector('[data-qty]'), row.querySelector('[data-unit]'), row.querySelector('[data-stock-note]'));
        };

        Array.prototype.forEach.call(body.querySelectorAll('[data-line]'), bindRow);

        form.querySelector('[data-add-line]').addEventListener('click', function () {
            var holder = document.createElement('tbody');
            holder.innerHTML = template.innerHTML.replace(/__i__/g, String(next++));
            var row = holder.firstElementChild;
            body.appendChild(row);
            bindRow(row);
            row.querySelector('[data-medicine]').focus();
        });

        body.addEventListener('click', function (e) {
            var btn = e.target.closest('[data-remove-line]');
            if (!btn) {
                return;
            }
            var row = btn.closest('[data-line]');
            if (body.querySelectorAll('[data-line]').length > 1) {
                row.remove();
            } else {
                row.querySelectorAll('input').forEach(function (input) { input.value = ''; });
                row.querySelector('select').value = '';
                row.querySelector('select').dispatchEvent(new Event('change'));
            }
        });
    }

    // Vaccination: optional stock item, next due date from the vaccine interval.
    var vform = document.getElementById('vaccination-form');

    if (vform) {
        var med = vform.querySelector('[data-medicine]');
        if (med) {
            bindPair(med, vform.querySelector('[data-qty]'), vform.querySelector('[data-unit]'), vform.querySelector('[data-stock-note]'));
        }

        var vaccine = vform.querySelector('#vaccine_id');
        var given = vform.querySelector('#administered_at');
        var hint = vform.querySelector('[data-next-due-hint]');

        var showHint = function () {
            var opt = vaccine.options[vaccine.selectedIndex];
            var days = opt && opt.value ? parseInt(opt.getAttribute('data-interval') || '0', 10) : 0;

            if (!hint) {
                return;
            }

            if (!opt || !opt.value || !given.value) {
                hint.textContent = '';
                return;
            }

            if (days <= 0) {
                hint.textContent = i18n.oneOff || '';
                return;
            }

            var d = new Date(given.value + 'T00:00:00');
            d.setDate(d.getDate() + days);
            var iso = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
            hint.textContent = (i18n.autoDue || 'Blank: due on') + ' ' + iso;
        };

        vaccine.addEventListener('change', showHint);
        given.addEventListener('change', showHint);
        showHint();
    }
})();
