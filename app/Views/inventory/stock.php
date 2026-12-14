<?php
/**
 * @var list<array<string, mixed>> $rows
 * @var list<array<string, mixed>> $mismatches
 * @var bool $canIssue
 */
$total = 0;
foreach ($rows as $row) {
    $total += \App\Libraries\Money::toPaise($row['value']);
}
?>
<?php if ($mismatches !== []): ?>
    <div class="alert alert-danger">
        <strong><?= esc(lang('DFMS.inventory.ledger_mismatch')) ?></strong>
        <?php foreach ($mismatches as $m): ?>
            <div class="small"><?= esc($m['sku'] . ' ' . $m['name'] . ': ledger ' . $m['ledger_balance'] . ' / batches ' . $m['batch_balance']) ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="card dfms-card">
    <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <h2 class="h6 mb-0"><?= esc(lang('DFMS.inventory.stock_on_hand')) ?> · <?= esc(lang('DFMS.inventory.total_value')) ?> <?= esc(dfms_money(\App\Libraries\Money::fromPaise($total))) ?></h2>
        <div class="d-flex gap-2">
            <a class="btn btn-sm btn-outline-secondary" href="<?= site_url('inventory/stock-ledger') ?>"><i class="bi bi-journal-text me-1" aria-hidden="true"></i><?= esc(lang('DFMS.nav.stock_ledger')) ?></a>
            <?php if (! empty($canAdjust)): ?>
                <a class="btn btn-sm btn-outline-primary" href="<?= site_url('inventory/opening') ?>"><i class="bi bi-box-arrow-in-down me-1" aria-hidden="true"></i><?= esc(lang('DFMS.inventory.opening_stock')) ?></a>
            <?php endif; ?>
            <?php if ($canIssue): ?>
                <a class="btn btn-sm btn-primary" href="<?= site_url('inventory/issue') ?>"><i class="bi bi-box-arrow-up me-1" aria-hidden="true"></i><?= esc(lang('DFMS.inventory.issue_stock')) ?></a>
            <?php endif; ?>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle dfms-table mb-0" data-table-tools data-title="<?= esc((string) ($title ?? ''), 'attr') ?>">
                <thead>
                    <tr>
                        <th><?= esc(lang('DFMS.field.sku')) ?></th>
                        <th><?= esc(lang('DFMS.field.name')) ?></th>
                        <th class="text-end"><?= esc(lang('DFMS.inventory.on_hand')) ?></th>
                        <th class="text-end"><?= esc(lang('DFMS.field.reorder_level')) ?></th>
                        <th><?= esc(lang('DFMS.inventory.next_expiry')) ?></th>
                        <th class="text-end"><?= esc(lang('DFMS.inventory.value')) ?></th>
                        <th data-no-export></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($rows === []): ?>
                        <tr><td colspan="7" class="text-body-tertiary"><?= esc(lang('DFMS.common.no_records')) ?></td></tr>
                    <?php endif; ?>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td><?= esc((string) $row['sku']) ?></td>
                            <td>
                                <?= esc((string) $row['name']) ?>
                                <?php if ($row['low_stock']): ?><span class="badge text-bg-warning ms-1"><?= esc(lang('DFMS.inventory.low_stock')) ?></span><?php endif; ?>
                                <?php if ((float) $row['expired'] > 0): ?><span class="badge text-bg-danger ms-1"><?= esc(lang('DFMS.inventory.expired_qty', [dfms_qty($row['expired'])])) ?></span><?php endif; ?>
                            </td>
                            <td class="text-end"><?= esc(dfms_qty($row['on_hand'])) ?> <?= esc((string) $row['unit']) ?></td>
                            <td class="text-end"><?= esc(dfms_qty($row['reorder_level'])) ?></td>
                            <td><?= $row['next_expiry'] ? esc(dfms_date((string) $row['next_expiry'])) : '&mdash;' ?></td>
                            <td class="text-end"><?= esc(dfms_money($row['value'])) ?></td>
                            <td class="text-end">
                                <?php if ($canIssue && (float) $row['on_hand'] > 0): ?>
                                    <a class="btn btn-sm btn-outline-primary" href="<?= site_url('inventory/issue?product_id=' . (int) $row['id']) ?>"><?= esc(lang('DFMS.inventory.issue')) ?></a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
