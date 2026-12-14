<?php $status = is_array($licenseStatus ?? null) ? $licenseStatus : []; ?>
<div class="row g-3">
    <div class="col-12 col-xl-8">
        <div class="card dfms-card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="h6 mb-0">License status</h2>
                <span class="badge <?= ($status['status'] ?? '') === 'Active' ? 'text-bg-success' : 'text-bg-warning' ?>">
                    <?= esc((string) ($status['status'] ?? 'Not Activated')) ?>
                </span>
            </div>
            <div class="card-body">
                <?php if (! empty($status['message'])): ?>
                    <div class="alert alert-info" role="status"><?= esc((string) $status['message']) ?></div>
                <?php endif; ?>
                <dl class="row dfms-detail-list">
                    <dt class="col-sm-4">Product</dt><dd class="col-sm-8"><?= esc((string) ($status['product_code'] ?? 'DFMS')) ?></dd>
                    <dt class="col-sm-4">Domain</dt><dd class="col-sm-8"><?= esc((string) ($status['domain'] ?? '')) ?></dd>
                    <dt class="col-sm-4">Installation ID</dt><dd class="col-sm-8"><code><?= esc((string) ($status['installation_id'] ?? '')) ?></code></dd>
                    <dt class="col-sm-4">Activated</dt><dd class="col-sm-8"><?= esc((string) ($status['activated_at'] ?? '—')) ?></dd>
                    <dt class="col-sm-4">Expires</dt><dd class="col-sm-8"><?= esc((string) ($status['expires_at'] ?? '—')) ?></dd>
                    <dt class="col-sm-4">Last verified</dt><dd class="col-sm-8"><?= esc((string) ($status['last_verified_at'] ?? '—')) ?></dd>
                </dl>
                <?php if (! empty($canManage)): ?>
                    <div class="d-flex flex-wrap gap-2 mt-3">
                        <form method="post" action="<?= site_url('license/status/recheck') ?>">
                            <?= csrf_field() ?>
                            <button class="btn btn-outline-primary" type="submit">Recheck license</button>
                        </form>
                        <?php if (($status['status'] ?? '') === 'Active'): ?>
                            <form method="post" action="<?= site_url('license/deactivate') ?>"
                                  onsubmit="return confirm('Deactivate the DFMS license on this installation?');">
                                <?= csrf_field() ?>
                                <button class="btn btn-outline-danger" type="submit">Deactivate</button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
