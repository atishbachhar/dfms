/**
 * Sales screens: invoice line editor and receipt allocation.
 *
 * Everything here is a preview/convenience. The server recalculates invoice
 * totals and validates every allocation on save.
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

    // -----------------------------------------------------------------
    // Invoice form
    // -----------------------------------------------------------------
    function initInvoiceForm($form) {
        var $body = $form.find('#invoice-lines tbody');
        var nextIndex = $body.find('tr').length;

        function recalc() {
            var sub = 0, disc = 0, tax = 0;

            $body.find('tr').each(function () {
                var $r = $(this);
                var qty = parseFloat($r.find('.js-qty').val()) || 0;
                var gross = Math.round(qty * cents($r.find('.js-rate').val()));
                var d = cents($r.find('.js-discount').val());
                var t = Math.round((gross - d) * (parseFloat($r.find('.js-tax').val()) || 0) / 100);

                $r.find('.js-line-total').text(fmt(gross - d + t));
                sub += gross;
                disc += d;
                tax += t;
            });

            $('#sum-subtotal').text(fmt(sub));
            $('#sum-discount').text(fmt(disc));
            $('#sum-tax').text(fmt(tax));
            $('#sum-grand').text(fmt(sub - disc + tax));
        }

        $form.find('#add-line').on('click', function () {
            var $row = $body.find('tr').first().clone();

            $row.find('input').val('');
            $row.find('.js-tax').val('0');
            $row.find('select').val('');
            $row.find('.js-line-total').text('0.00');
            $row.find('[name]').each(function () {
                this.name = this.name.replace(/items\[\d+\]/, 'items[' + nextIndex + ']');
            });
            nextIndex++;
            $body.append($row);
            $row.find('.js-product').trigger('focus');
        });

        $body.on('click', '.js-remove-line', function () {
            if ($body.find('tr').length > 1) {
                $(this).closest('tr').remove();
                recalc();
            }
        });

        $body.on('change', '.js-product', function () {
            var $opt = $(this).find(':selected');
            var $row = $(this).closest('tr');

            if ($opt.val()) {
                if (!$row.find('.js-rate').val()) {
                    $row.find('.js-rate').val($opt.data('rate'));
                }
                if (!$row.find('.js-description').val()) {
                    $row.find('.js-description').val($opt.data('name'));
                }
            }
            recalc();
        });

        $body.on('input change', 'input', recalc);
        recalc();
    }

    // -----------------------------------------------------------------
    // Receipt form
    // -----------------------------------------------------------------
    function initReceiptForm($form) {
        var urlTemplate = String($form.data('open-invoices-url') || '');
        var preselect = parseInt($form.data('preselect-invoice'), 10) || 0;
        var oldAllocations = $form.data('old-allocations') || {};
        var $customer = $form.find('#customer_id');
        var $amount = $form.find('#amount');
        var $body = $form.find('#allocation-table tbody');
        var $balance = $form.find('#customer-balance');
        var emptyRow = $body.html();

        function allocatedCents() {
            var total = 0;
            $body.find('.js-allocation').each(function () {
                total += cents($(this).val());
            });
            return total;
        }

        function updateUnallocated() {
            var left = cents($amount.val()) - allocatedCents();
            $('#unallocated').text(fmt(left)).toggleClass('text-danger', left < 0);
        }

        function load(customerId) {
            $balance.text('');

            if (!customerId) {
                $body.html(emptyRow);
                updateUnallocated();
                return;
            }

            $.getJSON(urlTemplate.replace('__ID__', encodeURIComponent(customerId)))
                .done(function (res) {
                    var data = (res && res.data) || {};
                    var invoices = data.invoices || [];
                    var rows = '';

                    if (data.balance !== undefined) {
                        $balance.text(String($form.data('outstanding-label') || '') + ': ' + data.balance);
                    }

                    if (!invoices.length) {
                        $body.html('<tr class="js-empty"><td colspan="6" class="text-body-tertiary">—</td></tr>');
                        updateUnallocated();
                        return;
                    }

                    $.each(invoices, function (_, inv) {
                        var old = oldAllocations[inv.id] !== undefined ? oldAllocations[inv.id] : '';
                        rows += '<tr>'
                            + '<td>' + esc(inv.invoice_no) + '</td>'
                            + '<td>' + esc(inv.invoice_date) + '</td>'
                            + '<td>' + esc(inv.due_date || '—') + '</td>'
                            + '<td class="text-end">' + esc(inv.grand_total) + '</td>'
                            + '<td class="text-end js-balance" data-cents="' + cents(inv.balance_due) + '">' + esc(inv.balance_due) + '</td>'
                            + '<td><input class="form-control form-control-sm text-end js-allocation" type="number" min="0" step="0.01"'
                            + ' max="' + esc(inv.balance_due) + '" name="allocations[' + parseInt(inv.id, 10) + ']" value="' + esc(old) + '"'
                            + ' data-invoice="' + parseInt(inv.id, 10) + '"></td>'
                            + '</tr>';
                    });

                    $body.html(rows);

                    if (preselect) {
                        var $target = $body.find('.js-allocation[data-invoice="' + preselect + '"]');
                        if ($target.length && !$target.val()) {
                            var bal = $target.closest('tr').find('.js-balance').data('cents');
                            $target.val(fmt(bal));
                            if (!$amount.val()) {
                                $amount.val(fmt(bal));
                            }
                        }
                        preselect = 0;
                    }

                    oldAllocations = {};
                    updateUnallocated();
                })
                .fail(function () {
                    $body.html(emptyRow);
                });
        }

        // Oldest-first allocation of the receipt amount.
        $form.find('#auto-allocate').on('click', function () {
            var left = cents($amount.val());

            $body.find('.js-allocation').each(function () {
                var bal = parseInt($(this).closest('tr').find('.js-balance').data('cents'), 10) || 0;
                var take = Math.max(0, Math.min(bal, left));
                $(this).val(take > 0 ? fmt(take) : '');
                left -= take;
            });
            updateUnallocated();
        });

        $customer.on('change', function () { load($(this).val()); });
        $amount.on('input', updateUnallocated);
        $body.on('input', '.js-allocation', updateUnallocated);

        load($customer.val());
    }

    $(function () {
        var $invoice = $('#invoice-form');
        var $receipt = $('#receipt-form');

        if ($invoice.length) {
            initInvoiceForm($invoice);
        }
        if ($receipt.length) {
            initReceiptForm($receipt);
        }
    });
})(window.jQuery);
