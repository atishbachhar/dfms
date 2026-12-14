<?php
$rows      = is_array($rows ?? null) ? $rows : [];
$canCreate = (bool) ($canCreate ?? false);
$canEdit   = (bool) ($canEdit ?? false);
$me        = (int) ($me ?? 0);
?>
<div class="card dfms-card">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h2 class="h6 mb-0"><?= esc(lang('DFMS.admin.users_title')) ?></h2>
            <p class="text-body-secondary small mb-0"><?= esc(lang('DFMS.admin.users_subtitle')) ?></p>
        </div>
        <?php if ($canCreate): ?>
            <a class="btn btn-primary btn-sm" href="<?= site_url('admin/users/create') ?>"><i class="bi bi-person-plus me-1" aria-hidden="true"></i><?= esc(lang('DFMS.admin.add_user')) ?></a>
        <?php endif; ?>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle dfms-table mb-0" data-table-tools data-title="<?= esc((string) ($title ?? ''), 'attr') ?>">
            <thead>
                <tr>
                    <th scope="col"><?= esc(lang('DFMS.field.name')) ?></th>
                    <th scope="col"><?= esc(lang('DFMS.field.email')) ?></th>
                    <th scope="col"><?= esc(lang('DFMS.field.phone')) ?></th>
                    <th scope="col"><?= esc(lang('DFMS.admin.user_role')) ?></th>
                    <th scope="col" class="text-end"><?= esc(lang('DFMS.admin.farm_access')) ?></th>
                    <th scope="col"><?= esc(lang('DFMS.admin.last_login')) ?></th>
                    <th scope="col"><?= esc(lang('DFMS.field.status')) ?></th>
                    <th scope="col" class="text-end" data-no-export><?= esc(lang('DFMS.action.actions')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if ($rows === []): ?>
                    <tr><td colspan="8" class="text-center text-body-secondary py-4"><?= esc(lang('DFMS.common.no_records')) ?></td></tr>
                <?php else: ?>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td>
                                <a class="fw-semibold text-decoration-none" href="<?= site_url('admin/users/' . (int) $row['id']) ?>"><?= esc((string) ($row['name'] ?? '')) ?></a>
                                <?php if ((int) $row['id'] === $me): ?><span class="badge text-bg-light border ms-1"><?= esc(lang('DFMS.user.you')) ?></span><?php endif; ?>
                            </td>
                            <td><?= esc((string) ($row['email'] ?? '')) ?></td>
                            <td><?= esc((string) ($row['phone'] ?? '-')) ?></td>
                            <td class="small"><?= esc((string) ($row['role_names'] ?? '—')) ?></td>
                            <td class="text-end"><span class="badge text-bg-light"><?= esc((string) (int) ($row['farm_count'] ?? 0)) ?></span></td>
                            <td><?= esc(dfms_date((string) ($row['last_login_at'] ?? ''), 'd M Y H:i')) ?></td>
                            <td><?= dfms_status((string) ($row['status'] ?? '')) ?></td>
                            <td class="text-end">
                                <a class="btn btn-sm btn-outline-secondary" href="<?= site_url('admin/users/' . (int) $row['id']) ?>" title="<?= esc(lang($canEdit ? 'DFMS.action.edit' : 'DFMS.action.view'), 'attr') ?>">
                                    <i class="bi <?= $canEdit ? 'bi-pencil' : 'bi-eye' ?>" aria-hidden="true"></i><span class="visually-hidden"><?= esc(lang($canEdit ? 'DFMS.action.edit' : 'DFMS.action.view')) ?></span>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
