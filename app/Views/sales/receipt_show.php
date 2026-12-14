<?php
/**
 * @var array<string, mixed>       $payment
 * @var list<array<string, mixed>> $allocations
 * @var list<array<string, mixed>> $openInvoices
 * @var string $unallocated
 * @var bool   $canAllocate
 * @var string $basePath
 */
?>
<div class="row g-3">
    <div class="col-12 col-xl-8">
        <div class="card dfms-card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="h6 mb-0"><?= esc(lang('DFMS.field.receipt_no')) ?> <?= esc((string) $payment['receipt_no']) ?></h2>
                <?= dfms_status((string) $payment['status']) ?>
            </div>
            <div class="card-body">
                <dl class="row dfms-detail-list mb-0">
                    <dt class="col-sm-4"><?= esc(lang('DFMS.field.customer_id')) ?></dt><dd class="col-sm-8"><?= esc($payment['customer_name'] . ' (' . $payment['customer_code'] . ')') ?></dd>
                    <dt class="col-sm-4"><?= esc(lang('DFMS.field.payment_date')) ?></dt><dd class="col-sm-8"><?= esc(dfms_date((string) $payment['payment_date'])) ?></dd>
                    <dt class="col-sm-4"><?= esc(lang('DFMS.field.amount')) ?></dt><dd class="col-sm-8 fw-semibold"><?= esc(dfms_money($payment['amount'])) ?></dd>
                    <dt class="col-sm-4"><?= esc(lang('DFMS.field.payment_method')) ?></dt><dd class="col-sm-8"><?= esc(lang('DFMS.status.' . $payment['payment_method'])) ?></dd>
                    <dt class="col-sm-4"><?= esc(lang('DFMS.field.reference_no')) ?></dt><dd class="col-sm-8"><?= $payment['reference_no'] ? esc((string) $payment['reference_no']) : '&mdash;' ?></dd>
                    <dt class="col-sm-4"><?= esc(lang('DFMS.field.journal_no')) ?></dt>
                    <dd class="col-sm-8">
                        <?php if (! empty($payment['journal_entry_id'])): ?>
                            <a href="<?= site_url('finance/journals/' . (int) $payment['journal_entry_id']) ?>"><?= esc((string) $payment['journal_no']) ?></a>
                        <?php else: ?>&mdash;<?php endif; ?>
                    </dd>
                    <dt class="col-sm-4"><?= esc(lang('DFMS.sales.unallocated')) ?></dt><dd class="col-sm-8"><?= esc(dfms_money($unallocated)) ?></dd>
                </dl>
            </div>
        </div>

        <div class="card dfms-card mt-3">
            <div class="card-header"><h2 class="h6 mb-0"><?= esc(lang('DFMS.sales.allocations')) ?></h2></div>
            <div class="card-body">
                <?php if ($allocations === []): ?>
                    <p class="text-body-tertiary mb-0"><?= esc(lang('DFMS.common.no_records')) ?></p>
                <?php else: ?>
                    <table class="table table-sm mb-0">
                        <thead><tr><th><?= esc(lang('DFMS.field.invoice_no')) ?></th><th><?= esc(lang('DFMS.field.invoice_date')) ?></th><th><?= esc(lang('DFMS.field.status')) ?></th><th class="text-end"><?= esc(lang('DFMS.field.allocated_amount')) ?></th></tr></thead>
                        <tbody>
                            <?php foreach ($allocations as $row): ?>
                                <tr>
                                    <td><a href="<?= site_url('sales/invoices/' . (int) $row['invoice_id']) ?>"><?= esc((string) $row['invoice_no']) ?></a></td>
                                    <td><?= esc(dfms_date((string) $row['invoice_date'])) ?></td>
                                    <td><?= dfms_status((string) $row['status']) ?></td>
                                    <td class="text-end"><?= esc(dfms_money($row['allocated_amount'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($canAllocate && $openInvoices !== []): ?>
            <div class="card dfms-card mt-3">
                <div class="card-header"><h2 class="h6 mb-0"><?= esc(lang('DFMS.sales.allocate_to_invoices')) ?></h2></div>
                <div class="card-body">
                    <form action="<?= site_url($basePath . '/' . (int) $payment['id'] . '/allocate') ?>" method="post">
                        <?= csrf_field() ?>
                        <table class="table table-sm align-middle">
                            <thead><tr><th><?= esc(lang('DFMS.field.invoice_no')) ?></th><th><?= esc(lang('DFMS.field.invoice_date')) ?></th><th class="text-end"><?= esc(lang('DFMS.field.balance_due')) ?></th><th class="text-end" style="width:150px"><?= esc(lang('DFMS.field.allocated_amount')) ?></th></tr></thead>
                            <tbody>
                                <?php foreach ($openInvoices as $invoice): ?>
                                    <tr>
                                        <td><?= esc((string) $invoice['invoice_no']) ?></td>
                                        <td><?= esc(dfms_date((string) $invoice['invoice_date'])) ?></td>
                                        <td class="text-end"><?= esc(dfms_money($invoice['balance_due'])) ?></td>
                                        <td><input class="form-control form-control-sm text-end" type="number" min="0" step="0.01" max="<?= esc((string) $invoice['balance_due'], 'attr') ?>" name="allocations[<?= (int) $invoice['id'] ?>]"></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <button class="btn btn-primary" type="submit"><?= esc(lang('DFMS.sales.allocate')) ?></button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div class="col-12 col-xl-4">
        <div class="card dfms-card">
            <div class="card-body d-grid gap-2">
                <a class="btn btn-outline-secondary" href="<?= site_url('sales/invoices') ?>"><i class="bi bi-receipt me-1" aria-hidden="true"></i><?= esc(lang('DFMS.nav.invoices')) ?></a>
                <a class="btn btn-outline-secondary" href="<?= site_url($basePath) ?>"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i><?= esc(lang('DFMS.action.back')) ?></a>
            </div>
        </div>
    </div>
</div>
