<?php
$rows    = is_array($rows ?? null) ? $rows : [];
$total   = (int) ($total ?? 0);
$page    = max(1, (int) ($page ?? 1));
$perPage = max(1, (int) ($perPage ?? 50));
$pages   = max(1, (int) ceil($total / $perPage));
?>
<div class="card dfms-card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div>
            <h2 class="h6 mb-0"><?= esc(lang('DFMS.admin.audit_title')) ?></h2>
            <p class="text-body-secondary small mb-0"><?= esc(lang('DFMS.admin.audit_subtitle')) ?></p>
        </div>
        <span class="text-body-secondary small"><?= esc(lang('DFMS.common.total_records')) ?>: <?= esc((string) $total) ?></span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle dfms-table mb-0" data-table-tools data-title="<?= esc((string) ($title ?? ''), 'attr') ?>">
            <thead>
                <tr>
                    <th scope="col"><?= esc(lang('DFMS.admin.audit_time')) ?></th>
                    <th scope="col"><?= esc(lang('DFMS.admin.audit_actor')) ?></th>
                    <th scope="col"><?= esc(lang('DFMS.admin.audit_action')) ?></th>
                    <th scope="col"><?= esc(lang('DFMS.admin.audit_entity')) ?></th>
                    <th scope="col"><?= esc(lang('DFMS.admin.audit_ip')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if ($rows === []): ?>
                    <tr><td colspan="5" class="text-center text-body-secondary py-4"><?= esc(lang('DFMS.admin.audit_empty')) ?></td></tr>
                <?php else: ?>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td><?= esc(dfms_date((string) ($row['created_at'] ?? ''), 'd M Y H:i:s')) ?></td>
                            <td><?= esc((string) ($row['actor_name'] ?? '-')) ?><div class="small text-body-secondary"><?= esc((string) ($row['farm_name'] ?? '')) ?></div></td>
                            <td><span class="badge text-bg-light"><?= esc((string) ($row['action'] ?? '')) ?></span></td>
                            <td><?= esc((string) ($row['entity_type'] ?? '')) ?> <?= esc((string) ($row['entity_id'] ?? '')) ?></td>
                            <td><?= esc((string) ($row['ip_address'] ?? '-')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($pages > 1): ?>
        <div class="dfms-list-footer">
            <span class="text-body-secondary small"><?= esc(lang('DFMS.component.page_of', ['page' => $page, 'pages' => $pages])) ?></span>
            <ul class="pagination pagination-sm mb-0">
                <li class="page-item<?= $page <= 1 ? ' disabled' : '' ?>"><a class="page-link" href="?page=<?= esc((string) ($page - 1), 'attr') ?>">&laquo;</a></li>
                <li class="page-item<?= $page >= $pages ? ' disabled' : '' ?>"><a class="page-link" href="?page=<?= esc((string) ($page + 1), 'attr') ?>">&raquo;</a></li>
            </ul>
        </div>
    <?php endif; ?>
</div>
