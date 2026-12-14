<?php
/**
 * @var array<string, mixed> $run
 * @var list<array<string, mixed>> $items
 * @var list<array<string, mixed>> $journalLines
 * @var list<string> $methods
 * @var string $paymentDate
 * @var bool $canEdit
 * @var bool $canApprove
 * @var bool $canPost
 * @var bool $canPay
 * @var bool $canDiscard
 */
$id     = (int) $run['id'];
$status = (string) $run['status'];
$gross  = (float) $run['gross_total'];
$deduct = (float) $run['deduction_total'];
$net    = (float) $run['net_total'];
$allow  = 0.0;

foreach ($items as $item) {
    $allow += (float) $item['allowances'];
}
?>
<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3"><div class="card dfms-card h-100"><div class="card-body py-2">
        <div class="small text-body-secondary"><?= esc(lang('DFMS.field.period')) ?></div>
        <div class="fw-semibold"><?= esc(dfms_date((string) $run['period_start'])) ?> – <?= esc(dfms_date((string) $run['period_end'])) ?></div>
        <div class="small"><?= dfms_status($status) ?></div>
    </div></div></div>
    <div class="col-6 col-lg-3"><div class="card dfms-card h-100"><div class="card-body py-2">
        <div class="small text-body-secondary"><?= esc(lang('DFMS.field.gross_total')) ?></div>
        <div class="fs-5 fw-semibold"><?= esc(dfms_money($gross)) ?></div>
        <div class="small text-body-secondary"><?= esc(lang('DFMS.payroll.employees_count', [count($items)])) ?></div>
    </div></div></div>
    <div class="col-6 col-lg-3"><div class="card dfms-card h-100"><div class="card-body py-2">
        <div class="small text-body-secondary"><?= esc(lang('DFMS.field.deduction_total')) ?></div>
        <div class="fs-5 fw-semibold"><?= esc(dfms_money($deduct)) ?></div>
        <div class="small text-body-secondary"><?= esc(lang('DFMS.payroll.deductions_hint')) ?></div>
    </div></div></div>
    <div class="col-6 col-lg-3"><div class="card dfms-card h-100"><div class="card-body py-2">
        <div class="small text-body-secondary"><?= esc(lang('DFMS.field.net_total')) ?></div>
        <div class="fs-5 fw-semibold"><?= esc(dfms_money($net)) ?></div>
        <?php if (! empty($run['journal_entry_id'])): ?>
            <div class="small"><a href="<?= site_url('finance/journals/' . (int) $run['journal_entry_id']) ?>"><?= esc(lang('DFMS.payroll.journal')) ?></a></div>
        <?php endif; ?>
    </div></div></div>
</div>

<?php if ($status === 'posted'): ?>
    <div class="alert alert-info"><?= esc(lang('DFMS.payroll.posted_note')) ?></div>
<?php elseif ($status === 'paid'): ?>
    <div class="alert alert-success"><?= esc(lang('DFMS.payroll.paid_note')) ?></div>
<?php elseif ($status === 'approved'): ?>
    <div class="alert alert-primary"><?= esc(lang('DFMS.payroll.approved_note')) ?></div>
<?php endif; ?>

<div class="card dfms-card mb-3">
    <div class="card-header"><h2 class="h6 mb-0"><?= esc(lang('DFMS.payroll.register')) ?></h2></div>
    <?php if ($canEdit): ?>
        <form action="<?= site_url('employees/payroll/' . $id . '/items') ?>" method="post">
            <?= csrf_field() ?>
    <?php endif; ?>
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead>
                <tr>
                    <th><?= esc(lang('DFMS.field.employee_code')) ?></th>
                    <th><?= esc(lang('DFMS.field.name')) ?></th>
                    <th class="text-end"><?= esc(lang('DFMS.payroll.basic')) ?></th>
                    <th class="text-end" style="width:150px"><?= esc(lang('DFMS.payroll.allowances')) ?></th>
                    <th class="text-end" style="width:150px"><?= esc(lang('DFMS.payroll.deductions')) ?></th>
                    <th class="text-end"><?= esc(lang('DFMS.payroll.net')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if ($items === []): ?>
                    <tr><td colspan="6" class="text-center text-body-secondary py-4"><?= esc(lang('DFMS.common.no_records')) ?></td></tr>
                <?php endif; ?>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?= esc((string) ($item['employee_code'] ?? '')) ?></td>
                        <td>
                            <?= esc((string) ($item['employee_name'] ?? '')) ?>
                            <?php if (! empty($item['designation'])): ?><span class="small text-body-secondary"> · <?= esc((string) $item['designation']) ?></span><?php endif; ?>
                        </td>
                        <td class="text-end"><?= esc(dfms_money($item['basic_amount'])) ?></td>
                        <td class="text-end">
                            <?php if ($canEdit): ?>
                                <input class="form-control form-control-sm text-end" type="number" min="0" step="0.01"
                                       name="items[<?= (int) $item['employee_id'] ?>][allowances]"
                                       value="<?= esc((string) $item['allowances'], 'attr') ?>">
                            <?php else: ?>
                                <?= esc(dfms_money($item['allowances'])) ?>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <?php if ($canEdit): ?>
                                <input class="form-control form-control-sm text-end" type="number" min="0" step="0.01"
                                       name="items[<?= (int) $item['employee_id'] ?>][deductions]"
                                       value="<?= esc((string) $item['deductions'], 'attr') ?>">
                            <?php else: ?>
                                <?= esc(dfms_money($item['deductions'])) ?>
                            <?php endif; ?>
                        </td>
                        <td class="text-end fw-semibold"><?= esc(dfms_money($item['net_amount'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr class="fw-semibold">
                    <th colspan="2" class="text-end"><?= esc(lang('DFMS.common.total')) ?></th>
                    <td class="text-end"><?= esc(dfms_money($gross - $allow)) ?></td>
                    <td class="text-end"><?= esc(dfms_money($allow)) ?></td>
                    <td class="text-end"><?= esc(dfms_money($deduct)) ?></td>
                    <td class="text-end"><?= esc(dfms_money($net)) ?></td>
                </tr>
            </tfoot>
        </table>
    </div>
    <?php if ($canEdit): ?>
            <div class="card-body pt-2">
                <button class="btn btn-primary btn-sm" type="submit">
                    <i class="bi bi-save me-1" aria-hidden="true"></i><?= esc(lang('DFMS.payroll.save_items')) ?>
                </button>
            </div>
        </form>
    <?php endif; ?>
</div>

<?php if ($journalLines !== []): ?>
    <div class="card dfms-card mb-3">
        <div class="card-header"><h2 class="h6 mb-0"><?= esc(lang('DFMS.payroll.journal')) ?></h2></div>
        <div class="table-responsive">
            <table class="table table-sm mb-0">
                <thead>
                    <tr>
                        <th><?= esc(lang('DFMS.finance.account_line')) ?></th>
                        <th><?= esc(lang('DFMS.finance.line_description')) ?></th>
                        <th class="text-end"><?= esc(lang('DFMS.finance.total_debit')) ?></th>
                        <th class="text-end"><?= esc(lang('DFMS.finance.total_credit')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($journalLines as $line): ?>
                        <tr>
                            <td><?= esc((string) $line['account_code']) ?> — <?= esc((string) $line['account_name']) ?></td>
                            <td><?= esc((string) ($line['description'] ?? '')) ?></td>
                            <td class="text-end"><?= (float) $line['debit'] > 0 ? esc(dfms_money($line['debit'])) : '' ?></td>
                            <td class="text-end"><?= (float) $line['credit'] > 0 ? esc(dfms_money($line['credit'])) : '' ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-12 col-xl-8">
        <?php if ($canPay): ?>
            <div class="card dfms-card">
                <div class="card-header"><h2 class="h6 mb-0"><?= esc(lang('DFMS.payroll.record_payment')) ?></h2></div>
                <div class="card-body">
                    <form action="<?= site_url('employees/payroll/' . $id . '/pay') ?>" method="post">
                        <?= csrf_field() ?>
                        <div class="row g-3">
                            <div class="col-12 col-md-4">
                                <label class="form-label" for="payment_date"><?= esc(lang('DFMS.field.payment_date')) ?> <span class="text-danger">*</span></label>
                                <input class="form-control" type="date" id="payment_date" name="payment_date" value="<?= esc($paymentDate, 'attr') ?>" required>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label" for="payment_method"><?= esc(lang('DFMS.field.payment_method')) ?> <span class="text-danger">*</span></label>
                                <select class="form-select" id="payment_method" name="payment_method" required>
                                    <?php foreach ($methods as $method): ?>
                                        <option value="<?= esc($method, 'attr') ?>"><?= esc(lang('DFMS.status.' . $method)) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label" for="reference_no"><?= esc(lang('DFMS.field.reference_no')) ?></label>
                                <input class="form-control" id="reference_no" name="reference_no" maxlength="120">
                            </div>
                        </div>
                        <button class="btn btn-primary mt-3" type="submit">
                            <i class="bi bi-cash-stack me-1" aria-hidden="true"></i><?= esc(lang('DFMS.payroll.pay_salaries')) ?>
                        </button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div class="col-12 col-xl-4">
        <div class="card dfms-card">
            <div class="card-header"><h2 class="h6 mb-0"><?= esc(lang('DFMS.action.actions')) ?></h2></div>
            <div class="card-body d-grid gap-2">
                <?php if ($canApprove): ?>
                    <form action="<?= site_url('employees/payroll/' . $id . '/approve') ?>" method="post">
                        <?= csrf_field() ?>
                        <button class="btn btn-primary w-100" type="submit"><i class="bi bi-check2-circle me-1" aria-hidden="true"></i><?= esc(lang('DFMS.action.approve')) ?></button>
                    </form>
                <?php endif; ?>

                <?php if ($canPost): ?>
                    <form action="<?= site_url('employees/payroll/' . $id . '/post') ?>" method="post">
                        <?= csrf_field() ?>
                        <button class="btn btn-primary w-100" type="submit"><i class="bi bi-journal-check me-1" aria-hidden="true"></i><?= esc(lang('DFMS.payroll.post_journal')) ?></button>
                    </form>
                <?php endif; ?>

                <?php if ($canDiscard): ?>
                    <form action="<?= site_url('employees/payroll/' . $id . '/discard') ?>" method="post"
                          data-confirm="<?= esc(lang('DFMS.payroll.discard_confirm'), 'attr') ?>">
                        <?= csrf_field() ?>
                        <button class="btn btn-outline-danger w-100" type="submit"><i class="bi bi-trash me-1" aria-hidden="true"></i><?= esc(lang('DFMS.payroll.discard')) ?></button>
                    </form>
                <?php endif; ?>

                <a class="btn btn-outline-secondary" href="<?= site_url('employees/payroll') ?>">
                    <i class="bi bi-arrow-left me-1" aria-hidden="true"></i><?= esc(lang('DFMS.nav.payroll')) ?>
                </a>
            </div>
        </div>
    </div>
</div>
