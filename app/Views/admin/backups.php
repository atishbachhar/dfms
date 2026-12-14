<?php

use App\Libraries\Backup;

$files       = is_array($files ?? null) ? $files : [];
$isSuper     = (bool) ($isSuper ?? false);
$uploadLimit = (int) ($uploadLimit ?? 0);
?>
<div class="row g-3">
    <div class="col-12 col-xl-8">
        <div class="card dfms-card">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h2 class="h6 mb-0"><?= esc(lang('DFMS.backup.title')) ?></h2>
                    <p class="text-body-secondary small mb-0"><?= esc(lang('DFMS.backup.subtitle')) ?></p>
                </div>
                <form method="post" action="<?= site_url('admin/backups/create') ?>"
                      onsubmit="var b=this.querySelector('button');b.disabled=true;b.textContent=<?= esc(json_encode(lang('DFMS.backup.working')), 'attr') ?>;">
                    <?= csrf_field() ?>
                    <button class="btn btn-primary btn-sm" type="submit"><i class="bi bi-database-down me-1" aria-hidden="true"></i><?= esc(lang('DFMS.backup.create')) ?></button>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle dfms-table mb-0">
                    <thead>
                        <tr>
                            <th scope="col"><?= esc(lang('DFMS.backup.file')) ?></th>
                            <th scope="col"><?= esc(lang('DFMS.field.date')) ?></th>
                            <th scope="col" class="text-end"><?= esc(lang('DFMS.backup.size')) ?></th>
                            <th scope="col" class="text-end"><?= esc(lang('DFMS.action.actions')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($files === []): ?>
                            <tr><td colspan="4" class="text-center text-body-secondary py-4"><?= esc(lang('DFMS.backup.none')) ?></td></tr>
                        <?php endif; ?>
                        <?php foreach ($files as $f): ?>
                            <?php
                            $name = (string) $f['name'];
                            $icon = match (true) {
                                str_starts_with($name, Backup::SAFETY) => 'bi-shield-check text-success',
                                str_starts_with($name, Backup::AUTO)   => 'bi-clock-history',
                                str_starts_with($name, 'uploaded_')    => 'bi-upload',
                                default                                => 'bi-database',
                            };
                            ?>
                            <tr>
                                <td class="text-break"><i class="bi <?= $icon ?> me-1" aria-hidden="true"></i><?= esc($name) ?></td>
                                <td class="text-nowrap small"><?= esc(date('d M Y H:i', (int) $f['time'])) ?></td>
                                <td class="text-end text-nowrap small"><?= esc(Backup::sizeLabel((int) $f['size'])) ?></td>
                                <td class="text-end text-nowrap">
                                    <a class="btn btn-outline-secondary btn-sm" href="<?= site_url('admin/backups/download/' . rawurlencode($name)) ?>"
                                       title="<?= esc(lang('DFMS.backup.download'), 'attr') ?>" aria-label="<?= esc(lang('DFMS.backup.download') . ' ' . $name, 'attr') ?>"><i class="bi bi-download" aria-hidden="true"></i></a>
                                    <?php if ($isSuper): ?>
                                        <button class="btn btn-outline-warning btn-sm" type="button" data-restore-file="<?= esc($name, 'attr') ?>"
                                                data-restore-action="<?= esc(site_url('admin/backups/restore/' . rawurlencode($name)), 'attr') ?>">
                                            <i class="bi bi-arrow-counterclockwise me-1" aria-hidden="true"></i><?= esc(lang('DFMS.backup.restore')) ?>
                                        </button>
                                    <?php endif; ?>
                                    <form class="d-inline" method="post" action="<?= site_url('admin/backups/delete/' . rawurlencode($name)) ?>"
                                          onsubmit="return confirm(<?= esc(json_encode(lang('DFMS.backup.delete_confirm', [$name])), 'attr') ?>);">
                                        <?= csrf_field() ?>
                                        <button class="btn btn-outline-danger btn-sm" type="submit" title="<?= esc(lang('DFMS.action.delete'), 'attr') ?>"
                                                aria-label="<?= esc(lang('DFMS.action.delete') . ' ' . $name, 'attr') ?>"><i class="bi bi-trash3" aria-hidden="true"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-4 d-grid gap-3 align-content-start">
        <form class="card dfms-card" method="post" action="<?= site_url('admin/backups/upload') ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <div class="card-header"><h2 class="h6 mb-0"><?= esc(lang('DFMS.backup.upload')) ?></h2></div>
            <div class="card-body">
                <label class="form-label" for="backupFile"><?= esc(lang('DFMS.backup.upload_label')) ?></label>
                <input class="form-control mb-1" id="backupFile" type="file" name="backup" accept=".sql" required>
                <?php if ($uploadLimit > 0): ?>
                    <div class="form-text mb-2"><?= esc(lang('DFMS.backup.upload_limit', [Backup::sizeLabel($uploadLimit)])) ?></div>
                <?php endif; ?>
                <button class="btn btn-outline-primary btn-sm w-100" type="submit"><i class="bi bi-upload me-1" aria-hidden="true"></i><?= esc(lang('DFMS.backup.upload_button')) ?></button>
            </div>
        </form>

        <div class="card dfms-card">
            <div class="card-header"><h2 class="h6 mb-0"><?= esc(lang('DFMS.backup.automatic')) ?></h2></div>
            <div class="card-body small">
                <p class="mb-2"><?= esc(lang('DFMS.backup.automatic_hint')) ?></p>
                <code class="d-block text-break">0 2 * * * cd <?= esc(ROOTPATH) ?> &amp;&amp; php spark dfms:backup</code>
            </div>
        </div>

        <div class="alert alert-warning small mb-0" role="note">
            <i class="bi bi-exclamation-triangle me-1" aria-hidden="true"></i><?= esc(lang('DFMS.backup.restore_warning')) ?>
        </div>
    </div>
</div>

<?php if ($isSuper): ?>
<div class="modal fade" id="restoreModal" tabindex="-1" aria-labelledby="restoreModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="post" id="restoreForm" onsubmit="this.querySelector('[type=submit]').disabled=true;">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h2 class="modal-title h5 text-danger" id="restoreModalTitle"><i class="bi bi-exclamation-octagon me-1" aria-hidden="true"></i><?= esc(lang('DFMS.backup.restore')) ?></h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= esc(lang('DFMS.action.cancel'), 'attr') ?>"></button>
            </div>
            <div class="modal-body">
                <p><?= esc(lang('DFMS.backup.restore_confirm')) ?> <strong id="restoreName"></strong></p>
                <label class="form-label" for="restoreConfirm"><?= esc(lang('DFMS.backup.type_restore')) ?></label>
                <input class="form-control" id="restoreConfirm" name="confirm" autocomplete="off" required pattern="RESTORE">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal"><?= esc(lang('DFMS.action.cancel')) ?></button>
                <button type="submit" class="btn btn-danger"><?= esc(lang('DFMS.backup.restore')) ?></button>
            </div>
        </form>
    </div>
</div>
<script>
document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-restore-file]');
    if (!b) { return; }
    var form = document.getElementById('restoreForm');
    form.action = b.getAttribute('data-restore-action');
    form.elements['confirm'].value = '';
    document.getElementById('restoreName').textContent = b.getAttribute('data-restore-file');
    bootstrap.Modal.getOrCreateInstance(document.getElementById('restoreModal')).show();
});
</script>
<?php endif; ?>
