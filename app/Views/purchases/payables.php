<?php
/**
 * @var list<array<string, mixed>> $rows amounts in paise
 * @var bool $canPay
 */
use App\Libraries\Money;

$buckets = ['current' => 'payable.age_current', 'd1_30' => 'payable.age_1_30', 'd31_60' => 'payable.age_31_60', 'd61_90' => 'payable.age_61_90', 'd90_plus' => 'payable.age_90_plus'];
$totals  = array_fill_keys(array_merge(array_keys($buckets), ['open', 'advance', 'net']), 0);
foreach ($rows as $row) {
    foreach ($totals as $key => $_) {
        $totals[$key] += $row[$key];
    }
}
$money = static fn (int $paise): string => $paise === 0 ? '—' : dfms_money(Money::fromPaise($paise));
?>
<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3"><div class="card dfms-card h-100"><div class="card-body py-2">
        <div class="small text-body-secondary"><?= esc(lang('DFMS.payable.total_open')) ?></div>
        <div class="fs-5 fw-semibold"><?= esc(dfms_money(Money::fromPaise($totals['open']))) ?></div>
    </div></div></div>
    <div class="col-6 col-lg-3"><div class="card dfms-card h-100"><div class="card-body py-2">
        <div class="small text-body-secondary"><?= esc(lang('DFMS.payable.overdue')) ?></div>
        <div class="fs-5 fw-semibold text-danger"><?= esc(dfms_money(Money::fromPaise($totals['open'] - $totals['current']))) ?></div>
    </div></div></div>
    <div class="col-6 col-lg-3"><div class="card dfms-card h-100"><div class="card-body py-2">
        <div class="small text-body-secondary"><?= esc(lang('DFMS.payable.advances')) ?></div>
        <div class="fs-5 fw-semibold"><?= esc(dfms_money(Money::fromPaise($totals['advance']))) ?></div>
    </div></div></div>
    <div class="col-6 col-lg-3"><div class="card dfms-card h-100"><div class="card-body py-2">
        <div class="small text-body-secondary"><?= esc(lang('DFMS.payable.net_payable')) ?></div>
        <div class="fs-5 fw-semibold"><?= esc(dfms_money(Money::fromPaise($totals['net']))) ?></div>
    </div></div></div>
</div>

<div class="card dfms-card">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h2 class="h6 mb-0"><?= esc(lang('DFMS.payable.by_supplier')) ?></h2>
            <div class="small text-body-secondary"><?= esc(lang('DFMS.payable.ageing_hint')) ?></div>
        </div>
        <?php if ($canPay): ?>
            <a class="btn btn-primary btn-sm" href="<?= site_url('purchases/payments/create') ?>"><i class="bi bi-cash-coin me-1" aria-hidden="true"></i><?= esc(lang('DFMS.payable.new_payment')) ?></a>
        <?php endif; ?>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle dfms-table mb-0" data-table-tools data-select="false" data-title="<?= esc((string) ($title ?? ''), 'attr') ?>">
            <thead>
                <tr>
                    <th><?= esc(lang('DFMS.field.supplier_id')) ?></th>
                    <th class="text-end"><?= esc(lang('DFMS.payable.bills')) ?></th>
                    <?php foreach ($buckets as $label): ?><th class="text-end"><?= esc(lang('DFMS.' . $label)) ?></th><?php endforeach; ?>
                    <th class="text-end"><?= esc(lang('DFMS.payable.advances')) ?></th>
                    <th class="text-end"><?= esc(lang('DFMS.payable.net_payable')) ?></th>
                    <?php if ($canPay): ?><th class="text-end" data-no-export></th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if ($rows === []): ?>
                    <tr><td colspan="<?= $canPay ? 10 : 9 ?>" class="text-center text-body-secondary py-4"><?= esc(lang('DFMS.payable.nothing_owed')) ?></td></tr>
                <?php endif; ?>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><span class="fw-semibold"><?= esc((string) $row['name']) ?></span> <span class="small text-body-secondary"><?= esc((string) $row['supplier_code']) ?></span></td>
                        <td class="text-end"><?= (int) $row['bills'] ?></td>
                        <?php foreach (array_keys($buckets) as $key): ?>
                            <td class="text-end<?= $key !== 'current' && $row[$key] > 0 ? ' text-danger' : '' ?>"><?= esc($money($row[$key])) ?></td>
                        <?php endforeach; ?>
                        <td class="text-end"><?= esc($money($row['advance'])) ?></td>
                        <td class="text-end fw-semibold"><?= esc(dfms_money(Money::fromPaise($row['net']))) ?></td>
                        <?php if ($canPay): ?>
                            <td class="text-end">
                                <?php if ($row['open'] > 0): ?>
                                    <a class="btn btn-sm btn-outline-primary" href="<?= site_url('purchases/payments/create?supplier_id=' . (int) $row['supplier_id']) ?>"><?= esc(lang('DFMS.payable.pay')) ?></a>
                                <?php endif; ?>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <?php if ($rows !== []): ?>
                <tfoot>
                    <tr class="fw-semibold">
                        <td><?= esc(lang('DFMS.common.total')) ?></td>
                        <td></td>
                        <?php foreach (array_keys($buckets) as $key): ?><td class="text-end"><?= esc($money($totals[$key])) ?></td><?php endforeach; ?>
                        <td class="text-end"><?= esc($money($totals['advance'])) ?></td>
                        <td class="text-end"><?= esc(dfms_money(Money::fromPaise($totals['net']))) ?></td>
                        <?php if ($canPay): ?><td></td><?php endif; ?>
                    </tr>
                </tfoot>
            <?php endif; ?>
        </table>
    </div>
</div>
