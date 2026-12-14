<?php $rows = is_array($rows ?? null) ? $rows : []; ?>
<div class="card dfms-card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h2 class="h6 mb-0"><?= esc(lang('DFMS.nav.notifications')) ?></h2>
        <?php if ($rows !== []): ?>
            <form action="<?= site_url('notifications/read-all') ?>" method="post">
                <?= csrf_field() ?>
                <button class="btn btn-sm btn-outline-secondary" type="submit"><?= esc(lang('DFMS.action.confirm')) ?></button>
            </form>
        <?php endif; ?>
    </div>
    <div class="list-group list-group-flush">
        <?php if ($rows === []): ?>
            <div class="dfms-empty-state">
                <i class="bi bi-bell-slash dfms-empty-icon" aria-hidden="true"></i>
                <p class="mb-0"><?= esc(lang('DFMS.common.no_records')) ?></p>
            </div>
        <?php else: ?>
            <?php foreach ($rows as $row): ?>
                <div class="list-group-item d-flex justify-content-between align-items-start gap-2<?= empty($row['read_at']) ? ' bg-light' : '' ?>">
                    <div>
                        <strong class="d-block"><?= esc((string) ($row['title'] ?? '')) ?></strong>
                        <span class="text-body-secondary small"><?= esc((string) ($row['message'] ?? '')) ?></span>
                        <span class="d-block text-body-tertiary small"><?= esc(dfms_date((string) ($row['created_at'] ?? ''), 'd M Y H:i')) ?></span>
                    </div>
                    <?php if (empty($row['read_at'])): ?>
                        <form action="<?= site_url('notifications/' . (int) ($row['id'] ?? 0) . '/read') ?>" method="post">
                            <?= csrf_field() ?>
                            <button class="btn btn-sm btn-outline-secondary" type="submit" aria-label="<?= esc(lang('DFMS.action.confirm'), 'attr') ?>"><i class="bi bi-check2" aria-hidden="true"></i></button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
