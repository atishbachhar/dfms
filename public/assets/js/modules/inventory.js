/**
 * Inventory screens: purchase order line editor and stock issue batch picker.
 * Previews only; the server validates and recalculates everything on save.
 */
(function ($) {
    'use strict';

    if (!$) {
        return;
    }

    function cents(value) {
        var n = parseFloat(value);
        return isNaN(n) ? 0 : Math.round(n * 100);
    }

    function fmt(c) {
        return (c / 100).toFixed(2);
    }

    function esc(value) {
        return $('<div>').text(value == null ? '' : String(value)).html();
    }

    function initPurchaseOrder($form) {
        var $body = $form.find('#po-lines tbody');
        var nextIndex = $body.find('tr').length;

        function recalc() {
            var sub = 0, tax = 0;

            $body.find('tr').each(function () {
                var $r = $(this);
                var net = Math.round((parseFloat($r.find('.js-qty').val()) || 0) * cents($r.find('.js-rate').val()));
                var t = Math.round(net * (parseFloat($r.find('.js-tax').val()) || 0) / 100);

                $r.find('.js-line-total').text(fmt(net + t));
                sub += net;
                tax += t;
            });

            $('#sum-subtotal').text(fmt(sub));
            $('#sum-tax').text(fmt(tax));
            $('#sum-grand').text(fmt(sub + tax));
        }

        $form.find('.js-add-line').on('click', function () {
            var $row = $body.find('tr').first().clone();

            $row.find('input').val('');
            $row.find('.js-tax').val('0');
            $row.find('select').val('');
            $row.find('[name]').each(function () {
                this.name = this.name.replace(/items\[\d+\]/, 'items[' + nextIndex + ']');
            });
            nextIndex++;
            $body.append($row);
            recalc();
        });

        $body.on('click', '.js-remove-line', function () {
            if ($body.find('tr').length > 1) {
                $(this).closest('tr').remove();
                recalc();
            }
        });

        $body.on('input change', 'input', recalc);
        recalc();
    }

    function initIssue($form) {
        var urlTemplate = String($form.data('batches-url') || '');
        var oldBatch = String($form.data('old-batch') || '');
        var autoLabel = String($form.data('fefo-label') || '');
        var $product = $form.find('#product_id');
        var $batch = $form.find('#batch_id');

        function isWriteOff() {
            return $form.find('input[name="type"]:checked').val() === 'write_off';
        }

        function load(productId) {
            var today = new Date().toISOString().slice(0, 10);

            $batch.html('<option value="">' + esc(autoLabel) + '</option>');

            if (!productId) {
                return;
            }

            // Write-offs may target expired batches; normal issues never see them.
            $.getJSON(urlTemplate.replace('__ID__', encodeURIComponent(productId)) + (isWriteOff() ? '?all=1' : '')).done(function (res) {
                $.each((res && res.data) || [], function (_, b) {
                    var expired = b.expiry_date && b.expiry_date < today;
                    var label = b.batch_no + ' · ' + b.quantity_available + (b.expiry_date ? ' · exp ' + b.expiry_date : '') + (expired ? ' (EXPIRED)' : '') + ' · @' + b.unit_cost;
                    $batch.append('<option value="' + parseInt(b.id, 10) + '"' + (String(b.id) === oldBatch ? ' selected' : '') + '>' + esc(label) + '</option>');
                });
                oldBatch = '';
            });
        }

        $product.on('change', function () { load($(this).val()); });
        $form.on('change', 'input[name="type"]', function () { load($product.val()); });
        load($product.val());
    }

    $(function () {
        if ($('#po-form').length) {
            initPurchaseOrder($('#po-form'));
        }
        if ($('#issue-form').length) {
            initIssue($('#issue-form'));
        }
    });
})(window.jQuery);
