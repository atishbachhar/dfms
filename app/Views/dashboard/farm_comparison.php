<?php
$rows = is_array($rows ?? null) ? $rows : [];
?>
<div class="card dfms-card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h2 class="h6 mb-0"><?= esc(lang('DFMS.dashboard.performance')) ?></h2>
        <span class="text-body-secondary small"><?= esc(lang('DFMS.dashboard.summary_for')) ?> <?= esc(dfms_date(date('Y-m-d'), 'd M Y')) ?></span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle dfms-table mb-0" data-table-tools data-title="<?= esc((string) ($title ?? ''), 'attr') ?>">
            <thead>
                <tr>
                    <th scope="col"><?= esc(lang('DFMS.dashboard.farm_comparison')) ?></th>
                    <th scope="col" class="text-end"><?= esc(lang('DFMS.dashboard.active_animals')) ?></th>
                    <th scope="col" class="text-end"><?= esc(lang('DFMS.dashboard.production')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if ($rows === []): ?>
                    <tr><td colspan="3" class="text-center text-body-secondary py-4"><?= esc(lang('DFMS.common.no_records')) ?></td></tr>
                <?php else: ?>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td><?= esc((string) ($row['farm_name'] ?? '')) ?></td>
                            <td class="text-end"><?= esc((string) (int) ($row['animals_total'] ?? 0)) ?></td>
                            <td class="text-end"><?= esc(dfms_qty((float) ($row['milk_litres'] ?? 0))) ?> L</td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
