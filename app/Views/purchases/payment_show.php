<?php
/**
 * @var array<string, mixed> $payment
 * @var list<array<string, mixed>> $allocations
 * @var string $unallocated
 * @var list<array<string, mixed>> $openBills
 * @var bool $canAllocate
 * @var bool $canCancel
 * @var string $balance
 */
$id        = (int) $payment['id'];
$cancelled = $payment['status'] === 'cancelled';
?>
<?php if ($cancelled): ?>
    <div class="alert alert-secondary d-flex gap-2">
        <i class="bi bi-x-octagon" aria-hidden="true"></i>
        <div>
            <?= esc(lang('DFMS.payable.cancelled_note')) ?>
            <?php if (! empty($payment['cancel_reason'])): ?><div class="small"><?= esc(lang('DFMS.payable.reason')) ?>: <?= esc((string) $payment['cancel_reason']) ?></div><?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3"><div class="card dfms-card h-100"><div class="card-body py-2">
        <div class="small text-body-secondary"><?= esc(lang('DFMS.field.supplier_id')) ?></div>
        <div class="fw-semibold"><?= esc((string) $payment['supplier_name']) ?></div>
        <div class="small text-body-secondary"><?= esc(lang('DFMS.payable.ledger_balance')) ?>: <?= esc(dfms_money($balance)) ?></div>
    </div></div></div>
    <div class="col-6 col-lg-3"><div class="card dfms-card h-100"><div class="card-body py-2">
        <div class="small text-body-secondary"><?= esc(lang('DFMS.field.amount')) ?></div>
        <div class="fs-5 fw-semibold"><?= esc(dfms_money($payment['amount'])) ?></div>
        <div class="small text-body-secondary"><?= esc(dfms_date((string) $payment['payment_date'])) ?> · <?= esc(lang('DFMS.status.' . $payment['payment_method'])) ?><?= ! empty($payment['reference_no']) ? ' · ' . esc((string) $payment['reference_no']) : '' ?></div>
    </div></div></div>
    <div class="col-6 col-lg-3"><div class="card dfms-card h-100"><div class="card-body py-2">
        <div class="small text-body-secondary"><?= esc(lang('DFMS.payable.unallocated')) ?></div>
        <div class="fs-5 fw-semibold<?= \App\Libraries\Money::toPaise($unallocated) > 0 ? ' text-warning-emphasis' : '' ?>"><?= esc(dfms_money($unallocated)) ?></div>
        <div class="small text-body-secondary"><?= esc(lang('DFMS.payable.unallocated_hint')) ?></div>
    </div></div></div>
    <div class="col-6 col-lg-3"><div class="card dfms-card h-100"><div class="card-body py-2">
        <div class="small text-body-secondary"><?= esc(lang('DFMS.field.status')) ?></div>
        <div class="fs-5"><?= dfms_status((string) $payment['status']) ?></div>
        <div class="small">
            <?php if (! empty($payment['journal_entry_id'])): ?><a href="<?= site_url('finance/journals/' . (int) $payment['journal_entry_id']) ?>"><?= esc((string) $payment['journal_no']) ?></a><?php endif; ?>
            <?php if (! empty($payment['reversal_journal_id'])): ?> · <a href="<?= site_url('finance/journals/' . (int) $payment['reversal_journal_id']) ?>"><?= esc((string) $payment['reversal_no']) ?></a><?php endif; ?>
        </div>
    </div></div></div>
</div>

<div class="card dfms-card mb-3">
    <div class="card-header"><h2 class="h6 mb-0"><?= esc(lang('DFMS.payable.bills_paid')) ?></h2></div>
    <div class="table-responsive">
        <table class="table table-hover align-middle dfms-table mb-0" data-table-tools data-select="false" data-title="<?= esc((string) $payment['payment_no'], 'attr') ?>">
            <thead>
                <tr>
                    <th><?= esc(lang('DFMS.field.grn_number')) ?></th>
                    <th><?= esc(lang('DFMS.field.supplier_invoice_no')) ?></th>
                    <th><?= esc(lang('DFMS.field.received_date')) ?></th>
                    <th class="text-end"><?= esc(lang('DFMS.field.bill_amount')) ?></th>
                    <th class="text-end"><?= esc(lang('DFMS.payable.open')) ?></th>
                    <th class="text-end"><?= esc(lang('DFMS.field.allocated_amount')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if ($allocations === []): ?>
                    <tr><td colspan="6" class="text-center text-body-secondary py-4"><?= esc(lang($cancelled ? 'DFMS.payable.allocations_released' : 'DFMS.payable.no_allocations')) ?></td></tr>
                <?php endif; ?>
                <?php foreach ($allocations as $a): ?>
                    <tr>
                        <td><a href="<?= site_url('purchases/goods-receipts/' . (int) $a['goods_receipt_id']) ?>"><?= esc((string) $a['grn_number']) ?></a></td>
                        <td><?= esc((string) ($a['supplier_invoice_no'] ?? '—')) ?></td>
                        <td><?= esc(dfms_date((string) $a['received_date'])) ?></td>
                        <td class="text-end"><?= esc(dfms_money($a['bill_amount'])) ?></td>
                        <td class="text-end"><?= esc(dfms_money(\App\Libraries\Money::fromPaise(\App\Libraries\Money::toPaise($a['bill_amount']) - \App\Libraries\Money::toPaise($a['paid_amount'])))) ?></td>
                        <td class="text-end fw-semibold"><?= esc(dfms_money($a['allocated_amount'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="row g-3">
    <?php if ($canAllocate): ?>
        <div class="col-12 col-xl-8">
            <div class="card dfms-card">
                <div class="card-header">
                    <h2 class="h6 mb-0"><?= esc(lang('DFMS.payable.allocate_remaining')) ?></h2>
                    <div class="small text-body-secondary"><?= esc(lang('DFMS.payable.allocate_remaining_hint', [dfms_money($unallocated)])) ?></div>
                </div>
                <?php if ($openBills === []): ?>
                    <div class="card-body text-body-secondary small"><?= esc(lang('DFMS.payable.no_open_bills')) ?></div>
                <?php else: ?>
                    <form action="<?= site_url('purchases/payments/' . $id . '/allocate') ?>" method="post">
                        <?= csrf_field() ?>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th><?= esc(lang('DFMS.field.grn_number')) ?></th>
                                        <th><?= esc(lang('DFMS.field.due_date')) ?></th>
                                        <th class="text-end"><?= esc(lang('DFMS.payable.open')) ?></th>
                                        <th class="text-end" style="width:150px"><?= esc(lang('DFMS.field.allocated_amount')) ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($openBills as $b): ?>
                                        <tr>
                                            <td><?= esc((string) $b['grn_number']) ?> <span class="small text-body-secondary"><?= esc((string) ($b['supplier_invoice_no'] ?? '')) ?></span></td>
                                            <td><?= esc(dfms_date((string) ($b['due_date'] ?? $b['received_date']))) ?></td>
                                            <td class="text-end"><?= esc(dfms_money($b['balance'])) ?></td>
                                            <td><input class="form-control form-control-sm text-end" type="number" min="0" step="0.01" max="<?= esc((string) $b['balance'], 'attr') ?>" name="allocations[<?= (int) $b['id'] ?>]"></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="card-body pt-2">
                            <button class="btn btn-primary btn-sm" type="submit"><i class="bi bi-link-45deg me-1" aria-hidden="true"></i><?= esc(lang('DFMS.payable.allocate')) ?></button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="col-12 <?= $canAllocate ? 'col-xl-4' : '' ?>">
        <?php if ($canCancel): ?>
            <div class="card dfms-card border-danger-subtle mb-3">
                <div class="card-header"><h2 class="h6 mb-0 text-danger"><?= esc(lang('DFMS.payable.cancel_payment')) ?></h2></div>
                <div class="card-body">
                    <p class="small text-body-secondary"><?= esc(lang('DFMS.payable.cancel_hint')) ?></p>
                    <form action="<?= site_url('purchases/payments/' . $id . '/cancel') ?>" method="post" data-confirm="<?= esc(lang('DFMS.payable.cancel_confirm'), 'attr') ?>">
                        <?= csrf_field() ?>
                        <label class="form-label small" for="reason"><?= esc(lang('DFMS.payable.reason')) ?> <span class="text-danger">*</span></label>
                        <input class="form-control form-control-sm mb-2" id="reason" name="reason" maxlength="255" required>
                        <button class="btn btn-outline-danger btn-sm" type="submit"><i class="bi bi-x-circle me-1" aria-hidden="true"></i><?= esc(lang('DFMS.payable.cancel_payment')) ?></button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-secondary" href="<?= site_url('purchases/payments') ?>"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i><?= esc(lang('DFMS.nav.supplier_payments')) ?></a>
            <a class="btn btn-outline-secondary" href="<?= site_url('purchases/payables') ?>"><?= esc(lang('DFMS.nav.payables')) ?></a>
        </div>
    </div>
</div>
