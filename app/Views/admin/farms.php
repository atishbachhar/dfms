<?php
$rows      = is_array($rows ?? null) ? $rows : [];
$canCreate = (bool) ($canCreate ?? false);
$canEdit   = (bool) ($canEdit ?? false);
?>
<div class="card dfms-card">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h2 class="h6 mb-0"><?= esc(lang('DFMS.admin.farms_title')) ?></h2>
            <p class="text-body-secondary small mb-0"><?= esc(lang('DFMS.admin.farms_subtitle')) ?></p>
        </div>
        <?php if ($canCreate): ?>
            <a class="btn btn-primary btn-sm" href="<?= site_url('admin/farms/create') ?>"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i><?= esc(lang('DFMS.admin.add_farm')) ?></a>
        <?php endif; ?>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle dfms-table mb-0" data-table-tools data-title="<?= esc((string) ($title ?? ''), 'attr') ?>">
            <thead>
                <tr>
                    <th scope="col"><?= esc(lang('DFMS.admin.farm_code')) ?></th>
                    <th scope="col"><?= esc(lang('DFMS.field.name')) ?></th>
                    <th scope="col"><?= esc(lang('DFMS.settings.currency')) ?></th>
                    <th scope="col"><?= esc(lang('DFMS.settings.timezone')) ?></th>
                    <th scope="col" class="text-end"><?= esc(lang('DFMS.dashboard.active_animals')) ?></th>
                    <th scope="col" class="text-end"><?= esc(lang('DFMS.admin.farm_access')) ?></th>
                    <th scope="col"><?= esc(lang('DFMS.field.status')) ?></th>
                    <?php if ($canEdit): ?><th scope="col" class="text-end" data-no-export><?= esc(lang('DFMS.action.actions')) ?></th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if ($rows === []): ?>
                    <tr><td colspan="<?= $canEdit ? 8 : 7 ?>" class="text-center text-body-secondary py-4"><?= esc(lang('DFMS.common.no_records')) ?></td></tr>
                <?php else: ?>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td><?= esc((string) ($row['farm_code'] ?? '')) ?></td>
                            <td><strong><?= esc((string) ($row['name'] ?? '')) ?></strong><div class="small text-body-secondary"><?= esc((string) ($row['city'] ?? '')) ?></div></td>
                            <td><?= esc((string) ($row['currency'] ?? '')) ?> <span class="text-body-secondary small"><?= esc(trim(\Config\Regional::symbol((string) ($row['currency'] ?? '')))) ?> · <?= esc(\Config\Regional::LANGUAGES[$row['locale'] ?? 'en'][0] ?? (string) ($row['locale'] ?? '')) ?></span></td>
                            <td><?= esc((string) ($row['timezone'] ?? '')) ?></td>
                            <td class="text-end"><?= esc((string) (int) ($row['animal_count'] ?? 0)) ?></td>
                            <td class="text-end"><?= esc((string) (int) ($row['user_count'] ?? 0)) ?></td>
                            <td><?= dfms_status((string) ($row['status'] ?? '')) ?></td>
                            <?php if ($canEdit): ?>
                                <td class="text-end">
                                    <a class="btn btn-sm btn-outline-secondary" href="<?= site_url('admin/farms/' . (int) $row['id']) ?>" title="<?= esc(lang('DFMS.action.edit'), 'attr') ?>"><i class="bi bi-pencil" aria-hidden="true"></i><span class="visually-hidden"><?= esc(lang('DFMS.action.edit')) ?></span></a>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
