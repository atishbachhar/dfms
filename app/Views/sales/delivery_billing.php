<?php
/**
 * @var string $from
 * @var string $to
 * @var list<array<string, mixed>> $rows
 * @var string $total
 * @var string|null $error
 * @var array{billed: list<array<string, mixed>>, failed: list<array<string, mixed>>}|null $result
 */
?>
<?php if ($error !== null): ?><div class="alert alert-warning"><?= esc($error) ?></div><?php endif; ?>
<?= view('components/form_errors') ?>

<?php if (is_array($result ?? null)): ?>
    <div class="card dfms-card mb-3">
        <div class="card-header"><h2 class="h6 mb-0"><?= esc(lang('DFMS.delivery.billing_result')) ?></h2></div>
        <ul class="list-group list-group-flush">
            <?php foreach ($result['billed'] as $b): ?>
                <li class="list-group-item d-flex justify-content-between">
                    <span><i class="bi bi-check-circle text-success me-1" aria-hidden="true"></i><?= esc((string) $b['customer']) ?></span>
                    <a href="<?= site_url('sales/invoices/' . (int) $b['invoice_id']) ?>"><?= esc((string) $b['invoice_no']) ?></a>
                </li>
            <?php endforeach; ?>
            <?php foreach ($result['failed'] as $f): ?>
                <li class="list-group-item">
                    <i class="bi bi-exclamation-triangle text-danger me-1" aria-hidden="true"></i><strong><?= esc((string) $f['customer']) ?></strong>: <?= esc((string) $f['error']) ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="card dfms-card mb-3">
    <div class="card-body py-2">
        <form class="row g-2 align-items-end" method="get" action="<?= site_url('sales/billing') ?>">
            <div class="col-6 col-md-3">
                <label class="form-label small mb-1" for="b-from"><?= esc(lang('DFMS.list.from')) ?></label>
                <input class="form-control form-control-sm" type="date" id="b-from" name="from" value="<?= esc($from, 'attr') ?>">
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label small mb-1" for="b-to"><?= esc(lang('DFMS.list.to')) ?></label>
                <input class="form-control form-control-sm" type="date" id="b-to" name="to" value="<?= esc($to, 'attr') ?>">
            </div>
            <div class="col-12 col-md-2 d-grid">
                <button class="btn btn-sm btn-outline-primary" type="submit"><?= esc(lang('DFMS.milk.load')) ?></button>
            </div>
        </form>
    </div>
</div>

<form method="post" action="<?= site_url('sales/billing') ?>" data-confirm="<?= esc(lang('DFMS.delivery.confirm_bill'), 'attr') ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="from" value="<?= esc($from, 'attr') ?>">
    <input type="hidden" name="to" value="<?= esc($to, 'attr') ?>">
    <div class="card dfms-card">
        <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
            <h2 class="h6 mb-0"><?= esc(lang('DFMS.delivery.unbilled_title', [dfms_date($from), dfms_date($to)])) ?></h2>
            <span class="small text-body-secondary"><?= esc(lang('DFMS.field.amount')) ?>: <strong><?= esc(dfms_money($total)) ?></strong></span>
        </div>
        <?php if ($rows === []): ?>
            <div class="dfms-empty-state">
                <i class="bi bi-receipt dfms-empty-icon" aria-hidden="true"></i>
                <h3 class="h6"><?= esc(lang('DFMS.delivery.nothing_unbilled')) ?></h3>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle dfms-table mb-0">
                    <thead>
                        <tr>
                            <th data-no-export class="dfms-col-check"><input class="form-check-input" type="checkbox" checked data-bill-all aria-label="<?= esc(lang('DFMS.action.select_all'), 'attr') ?>"></th>
                            <th><?= esc(lang('DFMS.field.customer_id')) ?></th>
                            <th><?= esc(lang('DFMS.delivery.period')) ?></th>
                            <th class="text-end"><?= esc(lang('DFMS.delivery.lines')) ?></th>
                            <th class="text-end"><?= esc(lang('DFMS.field.quantity')) ?></th>
                            <th class="text-end"><?= esc(lang('DFMS.field.amount')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $row): ?>
                            <tr>
                                <td class="dfms-col-check"><input class="form-check-input" type="checkbox" name="customer_ids[]" value="<?= (int) $row['customer_id'] ?>" checked data-bill-row aria-label="<?= esc((string) $row['customer_name'], 'attr') ?>"></td>
                                <td><?= esc($row['customer_name'] . ' · ' . $row['customer_code']) ?></td>
                                <td><?= esc(dfms_date((string) $row['first_date']) . ' – ' . dfms_date((string) $row['last_date'])) ?></td>
                                <td class="text-end"><?= (int) $row['line_count'] ?></td>
                                <td class="text-end"><?= esc(dfms_qty($row['quantity'])) ?></td>
                                <td class="text-end"><?= esc(dfms_money($row['amount'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="card-body border-top">
                <div class="row g-2 align-items-end">
                    <div class="col-6 col-md-3">
                        <label class="form-label small mb-1" for="b-inv"><?= esc(lang('DFMS.field.invoice_date')) ?></label>
                        <input class="form-control form-control-sm" type="date" id="b-inv" name="invoice_date" min="<?= esc($to, 'attr') ?>" value="<?= esc(max($to, date('Y-m-d')), 'attr') ?>">
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label small mb-1" for="b-due"><?= esc(lang('DFMS.field.due_date')) ?></label>
                        <input class="form-control form-control-sm" type="date" id="b-due" name="due_date" value="<?= esc(date('Y-m-d', strtotime(max($to, date('Y-m-d')) . ' +7 days')), 'attr') ?>">
                    </div>
                    <div class="col-12 col-md-6 text-md-end">
                        <button class="btn btn-primary" type="submit"><i class="bi bi-receipt me-1" aria-hidden="true"></i><?= esc(lang('DFMS.delivery.generate')) ?></button>
                    </div>
                </div>
                <div class="form-text"><?= esc(lang('DFMS.delivery.billing_hint')) ?></div>
            </div>
        <?php endif; ?>
    </div>
</form>
<script src="<?= base_url('assets/js/modules/deliveries.js') ?>" defer></script>
