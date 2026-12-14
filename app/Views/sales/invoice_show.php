<?php
/**
 * @var array<string, mixed>       $invoice
 * @var list<array<string, mixed>> $items
 * @var list<array<string, mixed>> $payments
 * @var string $balance
 * @var bool   $canCancel
 * @var bool   $canReceive
 * @var string $basePath
 */
?>
<div class="row g-3">
    <div class="col-12 col-xl-8">
        <div class="card dfms-card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="h6 mb-0"><?= esc(lang('DFMS.sales.invoice')) ?> <?= esc((string) $invoice['invoice_no']) ?></h2>
                <?= dfms_status((string) $invoice['status']) ?>
            </div>
            <div class="card-body">
                <div class="row g-3 mb-3">
                    <div class="col-sm-6">
                        <div class="text-body-secondary small"><?= esc(lang('DFMS.sales.bill_to')) ?></div>
                        <div class="fw-semibold"><?= esc((string) $invoice['customer_name']) ?> <span class="text-body-secondary">(<?= esc((string) $invoice['customer_code']) ?>)</span></div>
                        <?php if (! empty($invoice['customer_phone'])): ?><div><?= esc((string) $invoice['customer_phone']) ?></div><?php endif; ?>
                        <?php if (! empty($invoice['customer_address'])): ?><div class="small"><?= nl2br(esc((string) $invoice['customer_address'])) ?></div><?php endif; ?>
                    </div>
                    <div class="col-sm-6">
                        <dl class="row mb-0 small">
                            <dt class="col-6"><?= esc(lang('DFMS.field.invoice_date')) ?></dt><dd class="col-6"><?= esc(dfms_date((string) $invoice['invoice_date'])) ?></dd>
                            <dt class="col-6"><?= esc(lang('DFMS.field.due_date')) ?></dt><dd class="col-6"><?= $invoice['due_date'] ? esc(dfms_date((string) $invoice['due_date'])) : '&mdash;' ?></dd>
                            <dt class="col-6"><?= esc(lang('DFMS.field.journal_no')) ?></dt>
                            <dd class="col-6">
                                <?php if (! empty($invoice['journal_entry_id'])): ?>
                                    <a href="<?= site_url('finance/journals/' . (int) $invoice['journal_entry_id']) ?>"><?= esc((string) $invoice['journal_no']) ?></a>
                                <?php else: ?>&mdash;<?php endif; ?>
                            </dd>
                        </dl>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-sm align-middle">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th><?= esc(lang('DFMS.field.description')) ?></th>
                                <th class="text-end"><?= esc(lang('DFMS.field.quantity')) ?></th>
                                <th class="text-end"><?= esc(lang('DFMS.field.unit_rate')) ?></th>
                                <th class="text-end"><?= esc(lang('DFMS.field.discount')) ?></th>
                                <th class="text-end"><?= esc(lang('DFMS.field.tax_percent')) ?></th>
                                <th class="text-end"><?= esc(lang('DFMS.field.line_total')) ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $n => $item): ?>
                                <tr>
                                    <td><?= $n + 1 ?></td>
                                    <td><?= esc((string) $item['description']) ?></td>
                                    <td class="text-end"><?= esc(dfms_qty($item['quantity'])) ?></td>
                                    <td class="text-end"><?= esc(dfms_money($item['unit_rate'])) ?></td>
                                    <td class="text-end"><?= esc(dfms_money($item['discount'])) ?></td>
                                    <td class="text-end"><?= esc(rtrim(rtrim((string) $item['tax_percent'], '0'), '.')) ?>%</td>
                                    <td class="text-end"><?= esc(dfms_money($item['line_total'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr><th colspan="6" class="text-end"><?= esc(lang('DFMS.field.subtotal')) ?></th><td class="text-end"><?= esc(dfms_money($invoice['subtotal'])) ?></td></tr>
                            <tr><th colspan="6" class="text-end"><?= esc(lang('DFMS.field.discount_total')) ?></th><td class="text-end">-<?= esc(dfms_money($invoice['discount_total'])) ?></td></tr>
                            <tr><th colspan="6" class="text-end"><?= esc(lang('DFMS.field.tax_total')) ?></th><td class="text-end"><?= esc(dfms_money($invoice['tax_total'])) ?></td></tr>
                            <tr class="fw-semibold"><th colspan="6" class="text-end"><?= esc(lang('DFMS.field.grand_total')) ?></th><td class="text-end"><?= esc(dfms_money($invoice['grand_total'])) ?></td></tr>
                            <tr><th colspan="6" class="text-end"><?= esc(lang('DFMS.field.paid_total')) ?></th><td class="text-end"><?= esc(dfms_money($invoice['paid_total'])) ?></td></tr>
                            <tr class="fw-semibold"><th colspan="6" class="text-end"><?= esc(lang('DFMS.field.balance_due')) ?></th><td class="text-end"><?= esc(dfms_money($invoice['balance_due'])) ?></td></tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        <div class="card dfms-card mt-3">
            <div class="card-header"><h2 class="h6 mb-0"><?= esc(lang('DFMS.nav.receipts')) ?></h2></div>
            <div class="card-body">
                <?php if ($payments === []): ?>
                    <p class="text-body-tertiary mb-0"><?= esc(lang('DFMS.common.no_records')) ?></p>
                <?php else: ?>
                    <table class="table table-sm mb-0">
                        <thead><tr><th><?= esc(lang('DFMS.field.receipt_no')) ?></th><th><?= esc(lang('DFMS.field.payment_date')) ?></th><th><?= esc(lang('DFMS.field.payment_method')) ?></th><th class="text-end"><?= esc(lang('DFMS.field.allocated_amount')) ?></th></tr></thead>
                        <tbody>
                            <?php foreach ($payments as $payment): ?>
                                <tr>
                                    <td><a href="<?= site_url('sales/receipts/' . (int) $payment['payment_id']) ?>"><?= esc((string) $payment['receipt_no']) ?></a></td>
                                    <td><?= esc(dfms_date((string) $payment['payment_date'])) ?></td>
                                    <td><?= esc(lang('DFMS.status.' . $payment['payment_method'])) ?></td>
                                    <td class="text-end"><?= esc(dfms_money($payment['allocated_amount'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-4">
        <div class="card dfms-card">
            <div class="card-body d-grid gap-2">
                <div class="d-flex justify-content-between">
                    <span class="text-body-secondary"><?= esc(lang('DFMS.sales.customer_balance')) ?></span>
                    <span class="fw-semibold"><?= esc(dfms_money($balance)) ?></span>
                </div>
                <?php if ($canReceive): ?>
                    <a class="btn btn-primary" href="<?= site_url('sales/receipts/create?customer_id=' . (int) $invoice['customer_id'] . '&invoice_id=' . (int) $invoice['id']) ?>">
                        <i class="bi bi-cash-coin me-1" aria-hidden="true"></i><?= esc(lang('DFMS.sales.add_payment')) ?>
                    </a>
                <?php endif; ?>
                <button class="btn btn-outline-secondary" type="button" onclick="window.print()">
                    <i class="bi bi-printer me-1" aria-hidden="true"></i><?= esc(lang('DFMS.sales.print')) ?>
                </button>
                <?php if ($canCancel): ?>
                    <form action="<?= site_url($basePath . '/' . (int) $invoice['id'] . '/cancel') ?>" method="post" data-confirm="<?= esc(lang('DFMS.sales.confirm_cancel'), 'attr') ?>">
                        <?= csrf_field() ?>
                        <button class="btn btn-outline-danger w-100" type="submit"><i class="bi bi-x-circle me-1" aria-hidden="true"></i><?= esc(lang('DFMS.sales.cancel_invoice')) ?></button>
                    </form>
                <?php endif; ?>
                <a class="btn btn-outline-secondary" href="<?= site_url($basePath) ?>"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i><?= esc(lang('DFMS.action.back')) ?></a>
            </div>
        </div>
    </div>
</div>
