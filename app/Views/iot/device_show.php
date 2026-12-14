<?php
/**
 * @var array<string, mixed> $device
 * @var list<array<string, mixed>> $readings
 * @var list<array<string, mixed>> $alerts
 * @var int $readingCount
 * @var int $openAlerts
 * @var array<string, string>|null $newSecret
 * @var string $basePath
 */
$id = (int) $device['id'];
?>
<?php if (is_array($newSecret) && ! empty($newSecret['secret'])): ?>
    <div class="alert alert-warning">
        <h2 class="h6"><?= esc(lang('DFMS.iot.secret_once')) ?></h2>
        <p class="mb-2"><?= esc(lang('DFMS.iot.secret_once_hint')) ?></p>
        <div class="row g-2">
            <div class="col-12 col-md-5">
                <div class="small text-body-secondary"><?= esc(lang('DFMS.field.device_code')) ?></div>
                <code class="fs-6"><?= esc((string) $newSecret['device_code']) ?></code>
            </div>
            <div class="col-12 col-md-7">
                <div class="small text-body-secondary"><?= esc(lang('DFMS.iot.device_secret')) ?></div>
                <code class="fs-6 text-break"><?= esc((string) $newSecret['secret']) ?></code>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3">
        <div class="card dfms-card h-100"><div class="card-body py-2">
            <div class="small text-body-secondary"><?= esc(lang('DFMS.field.status')) ?></div>
            <div class="fw-semibold"><?= dfms_status((string) $device['status']) ?></div>
            <div class="small text-body-secondary"><?= esc(lang('DFMS.iot.type.' . (string) $device['device_type'])) ?></div>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card dfms-card h-100"><div class="card-body py-2">
            <div class="small text-body-secondary"><?= esc(lang('DFMS.iot.readings_count')) ?></div>
            <div class="fs-5 fw-semibold"><?= number_format($readingCount) ?></div>
            <a class="small" href="<?= site_url('iot/readings') ?>"><?= esc(lang('DFMS.nav.live_readings')) ?></a>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card dfms-card h-100"><div class="card-body py-2">
            <div class="small text-body-secondary"><?= esc(lang('DFMS.iot.open_alerts')) ?></div>
            <div class="fs-5 fw-semibold"><?= number_format($openAlerts) ?></div>
            <a class="small" href="<?= site_url('iot/alerts') ?>"><?= esc(lang('DFMS.nav.alerts')) ?></a>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card dfms-card h-100"><div class="card-body py-2">
            <div class="small text-body-secondary"><?= esc(lang('DFMS.iot.last_seen')) ?></div>
            <div class="fw-semibold"><?= ! empty($device['last_seen_at']) ? esc(dfms_date((string) $device['last_seen_at'], 'd M Y H:i')) : esc(lang('DFMS.iot.never')) ?></div>
        </div></div>
    </div>
</div>

<div class="row g-3">
    <div class="col-12 col-xl-8">
        <div class="card dfms-card mb-3">
            <div class="card-header"><h2 class="h6 mb-0"><?= esc(lang('DFMS.iot.latest_readings')) ?></h2></div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead>
                        <tr>
                            <th><?= esc(lang('DFMS.iot.metric')) ?></th>
                            <th class="text-end"><?= esc(lang('DFMS.field.value')) ?></th>
                            <th><?= esc(lang('DFMS.iot.reading_time')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($readings === []): ?>
                            <tr><td colspan="3" class="text-center text-body-secondary py-4"><?= esc(lang('DFMS.iot.no_readings')) ?></td></tr>
                        <?php endif; ?>
                        <?php foreach ($readings as $reading): ?>
                            <tr>
                                <td><?= esc((string) $reading['metric']) ?></td>
                                <td class="text-end"><?= esc(dfms_qty($reading['value'])) ?> <?= esc((string) $reading['unit']) ?></td>
                                <td><?= esc(dfms_date((string) $reading['recorded_at'], 'd M Y H:i')) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card dfms-card">
            <div class="card-header"><h2 class="h6 mb-0"><?= esc(lang('DFMS.nav.alerts')) ?></h2></div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead>
                        <tr>
                            <th><?= esc(lang('DFMS.iot.metric')) ?></th>
                            <th><?= esc(lang('DFMS.field.status')) ?></th>
                            <th><?= esc(lang('DFMS.field.message')) ?></th>
                            <th><?= esc(lang('DFMS.iot.reading_time')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($alerts === []): ?>
                            <tr><td colspan="4" class="text-center text-body-secondary py-4"><?= esc(lang('DFMS.iot.no_alerts')) ?></td></tr>
                        <?php endif; ?>
                        <?php foreach ($alerts as $alert): ?>
                            <tr>
                                <td><?= esc((string) $alert['alert_type']) ?></td>
                                <td><?= dfms_status((string) $alert['status']) ?></td>
                                <td class="small"><?= esc((string) $alert['message']) ?></td>
                                <td class="small"><?= esc(dfms_date((string) $alert['triggered_at'], 'd M Y H:i')) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-4">
        <div class="card dfms-card">
            <div class="card-header"><h2 class="h6 mb-0"><?= esc(lang('DFMS.action.actions')) ?></h2></div>
            <div class="card-body d-grid gap-2">
                <dl class="row small mb-2">
                    <dt class="col-5"><?= esc(lang('DFMS.field.device_code')) ?></dt>
                    <dd class="col-7"><code><?= esc((string) $device['device_code']) ?></code></dd>
                    <dt class="col-5"><?= esc(lang('DFMS.field.device_type')) ?></dt>
                    <dd class="col-7"><?= esc(lang('DFMS.iot.type.' . (string) $device['device_type'])) ?></dd>
                    <dt class="col-5"><?= esc(lang('DFMS.field.created_at')) ?></dt>
                    <dd class="col-7"><?= esc(dfms_date((string) $device['created_at'], 'd M Y H:i')) ?></dd>
                </dl>

                <?php if (dfms_can('iot.manage')): ?>
                    <form action="<?= site_url($basePath . '/' . $id . '/rotate') ?>" method="post"
                          data-confirm="<?= esc(lang('DFMS.iot.rotate_confirm'), 'attr') ?>">
                        <?= csrf_field() ?>
                        <button class="btn btn-primary w-100" type="submit">
                            <i class="bi bi-arrow-repeat me-1" aria-hidden="true"></i><?= esc(lang('DFMS.iot.rotate_secret')) ?>
                        </button>
                    </form>
                <?php endif; ?>

                <a class="btn btn-outline-secondary" href="<?= site_url($basePath) ?>">
                    <i class="bi bi-arrow-left me-1" aria-hidden="true"></i><?= esc(lang('DFMS.nav.devices')) ?>
                </a>
            </div>
        </div>
    </div>
</div>
