<?php
/**
 * @var array<string, mixed>|null $farm
 * @var string|null $suggested
 * @var int|null $active
 */
$isNew = $farm === null;
$value = static function (string $field, string $default = '') use ($farm): string {
    $old = old($field);

    return (string) ($old ?? ($farm[$field] ?? $default));
};
$timezones = DateTimeZone::listIdentifiers();
$months    = [];
for ($m = 1; $m <= 12; $m++) {
    $months[$m] = date('F', mktime(0, 0, 0, $m, 1));
}
?>
<?= view('components/form_errors') ?>

<form action="<?= site_url($isNew ? 'admin/farms' : 'admin/farms/' . (int) $farm['id']) ?>" method="post" novalidate>
    <?= csrf_field() ?>

    <div class="card dfms-card mb-3">
        <div class="card-header"><h2 class="h6 mb-0"><?= esc(lang('DFMS.farm.section_profile')) ?></h2></div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-12 col-md-3">
                    <label class="form-label" for="farm_code"><?= esc(lang('DFMS.admin.farm_code')) ?> <span class="text-danger">*</span></label>
                    <input class="form-control text-uppercase" id="farm_code" name="farm_code" maxlength="40" required pattern="[A-Za-z0-9][A-Za-z0-9-]{1,39}"
                           value="<?= esc($value('farm_code', (string) $suggested), 'attr') ?>">
                    <div class="form-text"><?= esc(lang('DFMS.farm.code_hint')) ?></div>
                </div>
                <div class="col-12 col-md-5">
                    <label class="form-label" for="name"><?= esc(lang('DFMS.settings.farm_name')) ?> <span class="text-danger">*</span></label>
                    <input class="form-control" id="name" name="name" maxlength="180" required value="<?= esc($value('name'), 'attr') ?>">
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label" for="legal_name"><?= esc(lang('DFMS.farm.legal_name')) ?></label>
                    <input class="form-control" id="legal_name" name="legal_name" maxlength="180" value="<?= esc($value('legal_name'), 'attr') ?>">
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label" for="phone"><?= esc(lang('DFMS.farm.phone')) ?></label>
                    <input class="form-control" id="phone" name="phone" type="tel" maxlength="30" value="<?= esc($value('phone'), 'attr') ?>">
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label" for="email"><?= esc(lang('DFMS.farm.email')) ?></label>
                    <input class="form-control" id="email" name="email" type="email" maxlength="190" value="<?= esc($value('email'), 'attr') ?>">
                </div>
                <?php if (! $isNew): ?>
                    <div class="col-12 col-md-4">
                        <label class="form-label" for="status"><?= esc(lang('DFMS.field.status')) ?></label>
                        <select class="form-select" id="status" name="status">
                            <?php foreach (\App\Services\FarmSetupService::STATUSES as $status): ?>
                                <option value="<?= esc($status, 'attr') ?>"<?= $value('status') === $status ? ' selected' : '' ?><?= $status === 'inactive' && (int) $farm['id'] === (int) $active ? ' disabled' : '' ?>><?= esc(lang('DFMS.status.' . $status)) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if ((int) $farm['id'] === (int) $active): ?>
                            <div class="form-text"><?= esc(lang('DFMS.farm.active_hint')) ?></div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="card dfms-card mb-3">
        <div class="card-header"><h2 class="h6 mb-0"><?= esc(lang('DFMS.farm.section_address')) ?></h2></div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label" for="address"><?= esc(lang('DFMS.farm.address')) ?></label>
                    <textarea class="form-control" id="address" name="address" rows="2" maxlength="2000"><?= esc($value('address')) ?></textarea>
                </div>
                <div class="col-12 col-md-3">
                    <label class="form-label" for="city"><?= esc(lang('DFMS.farm.city')) ?></label>
                    <input class="form-control" id="city" name="city" maxlength="100" value="<?= esc($value('city'), 'attr') ?>">
                </div>
                <div class="col-12 col-md-3">
                    <label class="form-label" for="state"><?= esc(lang('DFMS.farm.state')) ?></label>
                    <input class="form-control" id="state" name="state" maxlength="100" value="<?= esc($value('state'), 'attr') ?>">
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label" for="postal_code"><?= esc(lang('DFMS.farm.postal_code')) ?></label>
                    <input class="form-control" id="postal_code" name="postal_code" maxlength="20" value="<?= esc($value('postal_code'), 'attr') ?>">
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label" for="country"><?= esc(lang('DFMS.farm.country')) ?> <span class="text-danger">*</span></label>
                    <input class="form-control" id="country" name="country" maxlength="100" required value="<?= esc($value('country', 'India'), 'attr') ?>">
                </div>
            </div>
        </div>
    </div>

    <div class="card dfms-card mb-3">
        <div class="card-header"><h2 class="h6 mb-0"><?= esc(lang('DFMS.farm.section_regional')) ?></h2></div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-12 col-md-4">
                    <label class="form-label" for="currency"><?= esc(lang('DFMS.settings.currency')) ?> <span class="text-danger">*</span></label>
                    <select class="form-select" id="currency" name="currency" required>
                        <?php foreach (\Config\Regional::CURRENCIES as $code => [$symbol, $currencyName]): ?>
                            <option value="<?= esc($code, 'attr') ?>"<?= $value('currency', 'INR') === $code ? ' selected' : '' ?>><?= esc($code . ' · ' . trim($symbol) . ' · ' . $currencyName) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (! $isNew): ?>
                        <div class="form-text text-warning-emphasis"><?= esc(lang('DFMS.farm.currency_hint')) ?></div>
                    <?php endif; ?>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label" for="timezone"><?= esc(lang('DFMS.settings.timezone')) ?> <span class="text-danger">*</span></label>
                    <select class="form-select" id="timezone" name="timezone" required>
                        <?php foreach ($timezones as $zone): ?>
                            <option value="<?= esc($zone, 'attr') ?>"<?= $value('timezone', 'Asia/Kolkata') === $zone ? ' selected' : '' ?>><?= esc($zone) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label" for="locale"><?= esc(lang('DFMS.settings.language')) ?> <span class="text-danger">*</span></label>
                    <select class="form-select" id="locale" name="locale" required>
                        <?php foreach (\Config\Regional::LANGUAGES as $code => [$label, $english]): ?>
                            <option value="<?= esc($code, 'attr') ?>"<?= $value('locale', 'en') === $code ? ' selected' : '' ?>><?= esc($label . ($label !== $english ? ' · ' . $english : '')) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php if ($isNew): ?>
                    <div class="col-12 col-md-4">
                        <label class="form-label" for="fiscal_start_month"><?= esc(lang('DFMS.farm.fiscal_start_month')) ?></label>
                        <select class="form-select" id="fiscal_start_month" name="fiscal_start_month">
                            <?php foreach ($months as $m => $label): ?>
                                <option value="<?= $m ?>"<?= (int) (old('fiscal_start_month') ?? 4) === $m ? ' selected' : '' ?>><?= esc($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text"><?= esc(lang('DFMS.farm.fiscal_hint')) ?></div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php if ($isNew): ?>
        <div class="alert alert-light border small d-flex gap-2">
            <i class="bi bi-info-circle" aria-hidden="true"></i>
            <div><?= esc(lang('DFMS.farm.setup_hint')) ?></div>
        </div>
    <?php endif; ?>

    <div class="dfms-form-actions d-flex gap-2">
        <button class="btn btn-primary" type="submit"><i class="bi bi-check2 me-1" aria-hidden="true"></i><?= esc(lang($isNew ? 'DFMS.farm.create' : 'DFMS.action.save')) ?></button>
        <a class="btn btn-outline-secondary" href="<?= site_url('admin/farms') ?>"><?= esc(lang('DFMS.action.cancel')) ?></a>
    </div>
</form>
