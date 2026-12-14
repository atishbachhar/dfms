/**
 * User form: ticking a farm enables its role and default choice; the
 * default farm always points at a ticked farm.
 */
(function () {
    'use strict';

    var form = document.getElementById('user-form');

    if (!form) {
        return;
    }

    var rows = Array.prototype.slice.call(form.querySelectorAll('[data-access-row]'));

    function sync() {
        var firstOn = null;
        var defaultOn = false;

        rows.forEach(function (row) {
            var toggle = row.querySelector('[data-access-toggle]');
            var role = row.querySelector('[data-access-role]');
            var def = row.querySelector('[data-access-default]');
            var locked = toggle.hasAttribute('data-locked');
            var on = toggle.checked;

            if (locked) {
                return;
            }

            row.classList.toggle('text-body-secondary', !on);
            if (role) {
                role.disabled = !on;
                role.required = on;
            }
            if (def) {
                def.disabled = !on;
                if (!on && def.checked) {
                    def.checked = false;
                }
                if (on && def.checked) {
                    defaultOn = true;
                }
            }
            if (on && firstOn === null) {
                firstOn = def;
            }
        });

        if (!defaultOn && firstOn) {
            firstOn.checked = true;
        }
    }

    rows.forEach(function (row) {
        var toggle = row.querySelector('[data-access-toggle]');
        // Rows rendered disabled by the server (own account, read-only) stay as they are.
        if (toggle.disabled) {
            toggle.setAttribute('data-locked', '');
            return;
        }
        toggle.addEventListener('change', function () {
            sync();
            var role = row.querySelector('[data-access-role]');
            if (toggle.checked && role && !role.value) {
                role.focus();
            }
        });
    });

    sync();
})();
