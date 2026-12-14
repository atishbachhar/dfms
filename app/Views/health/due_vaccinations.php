<?php
/**
 * @var list<array<string, mixed>> $rows
 * @var int $ahead
 * @var string $today
 * @var bool $canCreate
 */
$rows    = is_array($rows ?? null) ? $rows : [];
$overdue = count(array_filter($rows, static fn ($r) => (string) $r['next_due_date'] < $today));
?>
<div class="card dfms-card">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h2 class="h6 mb-0"><?= esc(lang('DFMS.nav.due_reminders')) ?></h2>
            <div class="small text-body-secondary"><?= esc(lang('DFMS.health.due_hint', [$ahead])) ?></div>
        </div>
        <div class="d-flex align-items-center gap-2 small">
            <span class="badge text-bg-danger"><?= esc(lang('DFMS.health.overdue')) ?>: <?= $overdue ?></span>
            <span class="badge text-bg-warning"><?= esc(lang('DFMS.health.due_soon')) ?>: <?= count($rows) - $overdue ?></span>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle dfms-table mb-0" data-table-tools data-title="<?= esc((string) ($title ?? ''), 'attr') ?>">
            <thead>
                <tr>
                    <th scope="col"><?= esc(lang('DFMS.field.animal')) ?></th>
                    <th scope="col"><?= esc(lang('DFMS.field.vaccine')) ?></th>
                    <th scope="col"><?= esc(lang('DFMS.health.last_given')) ?></th>
                    <th scope="col"><?= esc(lang('DFMS.field.next_due_date')) ?></th>
                    <th scope="col"><?= esc(lang('DFMS.field.dose')) ?></th>
                    <th scope="col"><?= esc(lang('DFMS.field.status')) ?></th>
                    <?php if ($canCreate): ?><th scope="col" class="text-end" data-no-export></th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if ($rows === []): ?>
                    <tr><td colspan="<?= $canCreate ? 7 : 6 ?>" class="text-center text-body-secondary py-4"><?= esc(lang('DFMS.common.no_records')) ?></td></tr>
                <?php else: ?>
                    <?php foreach ($rows as $row): ?>
                        <?php $isOverdue = (string) $row['next_due_date'] < $today; ?>
                        <tr>
                            <td><?= esc((string) ($row['animal_code'] ?? '')) ?><?= ! empty($row['animal_name']) ? ' · ' . esc((string) $row['animal_name']) : '' ?></td>
                            <td><?= esc((string) ($row['vaccine_name'] ?? '-')) ?></td>
                            <td><?= esc(dfms_date((string) ($row['administered_at'] ?? ''))) ?></td>
                            <td class="<?= $isOverdue ? 'text-danger fw-semibold' : '' ?>"><?= esc(dfms_date((string) ($row['next_due_date'] ?? ''))) ?></td>
                            <td><?= esc((string) ($row['dose'] ?? '-')) ?></td>
                            <td><span class="badge <?= $isOverdue ? 'text-bg-danger' : 'text-bg-warning' ?>"><?= esc(lang($isOverdue ? 'DFMS.health.overdue' : 'DFMS.health.due_soon')) ?></span></td>
                            <?php if ($canCreate): ?>
                                <td class="text-end">
                                    <a class="btn btn-sm btn-outline-primary" href="<?= site_url('health/vaccinations/create?' . http_build_query(['animal_id' => (int) $row['animal_id'], 'vaccine_id' => (int) $row['vaccine_id'], 'return' => 'due'])) ?>">
                                        <i class="bi bi-plus-circle me-1" aria-hidden="true"></i><?= esc(lang('DFMS.health.record_dose')) ?>
                                    </a>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
