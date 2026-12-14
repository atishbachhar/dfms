<?php
$rows      = is_array($rows ?? null) ? $rows : [];
$canManage = (bool) ($canManage ?? false);
$locked    = is_array($locked ?? null) ? $locked : [];
?>
<div class="card dfms-card">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h2 class="h6 mb-0"><?= esc(lang('DFMS.admin.roles_title')) ?></h2>
            <p class="text-body-secondary small mb-0"><?= esc(lang('DFMS.admin.roles_subtitle')) ?></p>
        </div>
        <?php if ($canManage): ?>
            <a class="btn btn-primary btn-sm" href="<?= site_url('admin/roles/create') ?>"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i><?= esc(lang('DFMS.admin.add_role')) ?></a>
        <?php endif; ?>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle dfms-table mb-0" data-table-tools data-title="<?= esc((string) ($title ?? ''), 'attr') ?>">
            <thead>
                <tr>
                    <th scope="col"><?= esc(lang('DFMS.admin.role_name')) ?></th>
                    <th scope="col"><?= esc(lang('DFMS.field.name')) ?></th>
                    <th scope="col" class="text-end"><?= esc(lang('DFMS.admin.permission_count')) ?></th>
                    <th scope="col" class="text-end" data-no-export><?= esc(lang('DFMS.action.actions')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if ($rows === []): ?>
                    <tr><td colspan="4" class="text-center text-body-secondary py-4"><?= esc(lang('DFMS.common.no_records')) ?></td></tr>
                <?php else: ?>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <?php $isLocked = in_array((int) $row['id'], $locked, true); ?>
                            <td>
                                <a class="fw-semibold text-decoration-none" href="<?= site_url('admin/roles/' . (int) $row['id']) ?>"><?= esc((string) ($row['name'] ?? '')) ?></a>
                                <?php if ($isLocked): ?><span class="badge text-bg-secondary ms-1"><i class="bi bi-shield-lock me-1" aria-hidden="true"></i><?= esc(lang('DFMS.role.all_access')) ?></span><?php endif; ?>
                            </td>
                            <td><?= esc((string) ($row['description'] ?? '-')) ?></td>
                            <td class="text-end"><span class="badge text-bg-light"><?= $isLocked ? esc(lang('DFMS.role.all_access')) : esc((string) (int) ($row['permission_count'] ?? 0)) ?></span></td>
                            <td class="text-end">
                                <a class="btn btn-sm btn-outline-secondary" href="<?= site_url('admin/roles/' . (int) $row['id']) ?>">
                                    <i class="bi <?= $canManage && ! $isLocked ? 'bi-sliders' : 'bi-eye' ?> me-1" aria-hidden="true"></i><?= esc(lang($canManage && ! $isLocked ? 'DFMS.role.manage_permissions' : 'DFMS.action.view')) ?>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
