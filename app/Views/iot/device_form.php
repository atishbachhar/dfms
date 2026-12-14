<?php
/**
 * @var list<string> $types
 * @var list<string> $statuses
 * @var array<string, mixed>|null $device
 * @var string $basePath
 */
$errors = session()->getFlashdata('errors') ?? [];
$errors = is_array($errors) ? $errors : [$errors];
?>
<div class="row g-3">
    <div class="col-12 col-xl-8">
        <div class="card dfms-card">
            <div class="card-header">
                <h2 class="h6 mb-0"><?= esc(lang('DFMS.iot.register_device')) ?></h2>
                <div class="small text-body-secondary"><?= esc(lang('DFMS.iot.device_registration_hint')) ?></div>
            </div>
            <div class="card-body">
                <?php if ($errors !== []): ?>
                    <div class="alert alert-danger" role="alert">
                        <strong><?= esc(lang('DFMS.common.error')) ?></strong>
                        <ul class="mb-0 mt-1 ps-3">
                            <?php foreach ($errors as $error): ?><li><?= esc((string) $error) ?></li><?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form action="<?= site_url($basePath) ?>" method="post" novalidate>
                    <?= csrf_field() ?>
                    <div class="row g-3">
                        <div class="col-12 col-md-4">
                            <label class="form-label" for="device_code"><?= esc(lang('DFMS.field.device_code')) ?> <span class="text-danger">*</span></label>
                            <input class="form-control" id="device_code" name="device_code" maxlength="80" required
                                   value="<?= esc((string) old('device_code'), 'attr') ?>" placeholder="SENSOR-001">
                        </div>
                        <div class="col-12 col-md-8">
                            <label class="form-label" for="name"><?= esc(lang('DFMS.field.name')) ?> <span class="text-danger">*</span></label>
                            <input class="form-control" id="name" name="name" maxlength="120" required
                                   value="<?= esc((string) old('name'), 'attr') ?>">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="device_type"><?= esc(lang('DFMS.field.device_type')) ?> <span class="text-danger">*</span></label>
                            <select class="form-select" id="device_type" name="device_type" required>
                                <?php foreach ($types as $type): ?>
                                    <option value="<?= esc($type, 'attr') ?>"<?= old('device_type') === $type ? ' selected' : '' ?>>
                                        <?= esc(lang('DFMS.iot.type.' . $type)) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="status"><?= esc(lang('DFMS.field.status')) ?> <span class="text-danger">*</span></label>
                            <select class="form-select" id="status" name="status" required>
                                <?php foreach ($statuses as $status): ?>
                                    <option value="<?= esc($status, 'attr') ?>"<?= old('status', 'active') === $status ? ' selected' : '' ?>>
                                        <?= esc(lang('DFMS.status.' . $status)) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-text mt-3"><?= esc(lang('DFMS.iot.device_registration_note')) ?></div>

                    <div class="dfms-form-actions mt-4">
                        <button class="btn btn-primary" type="submit">
                            <i class="bi bi-plus-lg me-1" aria-hidden="true"></i><?= esc(lang('DFMS.iot.register_device')) ?>
                        </button>
                        <a class="btn btn-outline-secondary" href="<?= site_url($basePath) ?>"><?= esc(lang('DFMS.action.cancel')) ?></a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
