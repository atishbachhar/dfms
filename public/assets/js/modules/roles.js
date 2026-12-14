/**
 * Role form: select a whole module, select / clear all, search, counters.
 */
(function () {
    'use strict';

    var form = document.getElementById('role-form');

    if (!form) {
        return;
    }

    var modules = Array.prototype.slice.call(form.querySelectorAll('[data-perm-module]'));
    var counter = form.querySelector('[data-perm-count]');
    var total = counter ? counter.getAttribute('data-total') : '0';

    function boxes(scope) {
        return Array.prototype.slice.call(scope.querySelectorAll('input[data-perm]'));
    }

    function refresh() {
        var all = 0;

        modules.forEach(function (module) {
            var items = boxes(module);
            var on = items.filter(function (b) { return b.checked; }).length;
            var toggle = module.querySelector('[data-module-toggle]');
            var badge = module.querySelector('[data-module-count]');

            all += on;
            toggle.checked = items.length > 0 && on === items.length;
            toggle.indeterminate = on > 0 && on < items.length;
            badge.textContent = on + '/' + items.length;
            module.firstElementChild.classList.toggle('is-active', on > 0);
        });

        if (counter) {
            counter.textContent = all + ' / ' + total;
        }
    }

    modules.forEach(function (module) {
        module.querySelector('[data-module-toggle]').addEventListener('change', function (e) {
            boxes(module).forEach(function (b) {
                if (!b.disabled) {
                    b.checked = e.target.checked;
                }
            });
            refresh();
        });
    });

    form.addEventListener('change', function (e) {
        if (e.target.matches('input[data-perm]')) {
            refresh();
        }
    });

    Array.prototype.forEach.call(form.querySelectorAll('[data-perm-all]'), function (btn) {
        btn.addEventListener('click', function () {
            var on = btn.getAttribute('data-perm-all') === '1';
            boxes(form).forEach(function (b) {
                if (!b.disabled) {
                    b.checked = on;
                }
            });
            refresh();
        });
    });

    var search = form.querySelector('[data-perm-search]');
    if (search) {
        search.addEventListener('input', function () {
            var q = search.value.trim().toLowerCase();

            modules.forEach(function (module) {
                var shown = 0;
                Array.prototype.forEach.call(module.querySelectorAll('[data-perm-item]'), function (item) {
                    var match = q === '' || item.getAttribute('data-search').indexOf(q) !== -1;
                    item.classList.toggle('d-none', !match);
                    shown += match ? 1 : 0;
                });
                var moduleMatch = q !== '' && module.querySelector('[data-module-toggle] + label').textContent.toLowerCase().indexOf(q) !== -1;
                if (moduleMatch) {
                    Array.prototype.forEach.call(module.querySelectorAll('[data-perm-item]'), function (item) { item.classList.remove('d-none'); });
                }
                module.classList.toggle('d-none', shown === 0 && !moduleMatch);
            });
        });
    }

    refresh();
})();
