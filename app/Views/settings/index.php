<?php
$settings = is_array($settings ?? null) ? $settings : [];
$farm     = is_array($farm ?? null) ? $farm : [];
$ui       = is_array($settings['ui'] ?? null) ? $settings['ui'] : [];
$notify   = is_array($settings['notifications'] ?? null) ? $settings['notifications'] : [];
$inventory = is_array($settings['inventory'] ?? null) ? $settings['inventory'] : [];

$timezones = \DateTimeZone::listIdentifiers();
$dateFormats = ['d M Y', 'd/m/Y', 'Y-m-d', 'm/d/Y'];
$currencies = \Config\Regional::CURRENCIES;
?>
<div class="row g-3">
    <div class="col-12 col-xl-9">
        <form action="<?= site_url('settings') ?>" method="post" novalidate>
            <?= csrf_field() ?>
            <div class="card dfms-card mb-3">
                <div class="card-header"><h2 class="h6 mb-0"><?= esc(lang('DFMS.settings.farm_profile')) ?></h2></div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="farm_name"><?= esc(lang('DFMS.settings.farm_name')) ?></label>
                            <input class="form-control" id="farm_name" name="farm_name" type="text" value="<?= esc((string) (old('farm_name') ?: ($farm['name'] ?? '')), 'attr') ?>" required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="timezone"><?= esc(lang('DFMS.settings.timezone')) ?></label>
                            <select class="form-select" id="timezone" name="timezone">
                                <?php foreach ($timezones as $zone): ?>
                                    <option value="<?= esc($zone, 'attr') ?>"<?= (string) ($farm['timezone'] ?? '') === $zone ? ' selected' : '' ?>><?= esc($zone) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label" for="currency"><?= esc(lang('DFMS.settings.currency')) ?></label>
                            <select class="form-select" id="currency" name="currency">
                                <?php foreach ($currencies as $currency => [$symbol, $currencyName]): ?>
                                    <option value="<?= esc($currency, 'attr') ?>"<?= (string) ($farm['currency'] ?? '') === $currency ? ' selected' : '' ?>><?= esc($currency . ' · ' . trim($symbol) . ' · ' . $currencyName) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label" for="locale"><?= esc(lang('DFMS.settings.language')) ?></label>
                            <select class="form-select" id="locale" name="locale">
                                <?php foreach (\Config\Regional::LANGUAGES as $code => [$label]): ?>
                                    <option value="<?= esc($code, 'attr') ?>"<?= (string) ($farm['locale'] ?? '') === $code ? ' selected' : '' ?>><?= esc($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label" for="date_format"><?= esc(lang('DFMS.settings.date_format')) ?></label>
                            <select class="form-select" id="date_format" name="date_format">
                                <?php foreach ($dateFormats as $format): ?>
                                    <option value="<?= esc($format, 'attr') ?>"<?= (string) ($ui['date_format'] ?? '') === $format ? ' selected' : '' ?>><?= esc($format) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card dfms-card mb-3">
                <div class="card-header"><h2 class="h6 mb-0"><?= esc(lang('DFMS.settings.preferences')) ?></h2></div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-12 col-md-4">
                            <label class="form-label" for="per_page"><?= esc(lang('DFMS.component.rows_per_page')) ?></label>
                            <input class="form-control" id="per_page" name="per_page" type="number" min="5" max="200" value="<?= esc((string) ($ui['per_page'] ?? 25), 'attr') ?>">
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label" for="expiry_warning"><?= esc(lang('DFMS.settings.expiry_warning')) ?></label>
                            <input class="form-control" id="expiry_warning" name="expiry_warning" type="number" min="0" max="365" value="<?= esc((string) ($inventory['expiry_warning'] ?? 30), 'attr') ?>">
                        </div>
                        <div class="col-12 col-md-4 d-flex align-items-end">
                            <div class="w-100">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" id="low_stock_alerts" name="low_stock_alerts" type="checkbox" value="1"<?= ! empty($notify['low_stock_alerts']) ? ' checked' : '' ?>>
                                    <label class="form-check-label" for="low_stock_alerts"><?= esc(lang('DFMS.settings.low_stock_alerts')) ?></label>
                                </div>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" id="daily_digest" name="daily_digest" type="checkbox" value="1"<?= ! empty($notify['daily_digest']) ? ' checked' : '' ?>>
                                    <label class="form-check-label" for="daily_digest"><?= esc(lang('DFMS.settings.daily_digest')) ?></label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <?php $milkRules = \App\Services\MilkCollectionService::mergeRules(is_array($settings['milk'] ?? null) ? $settings['milk'] : []); ?>
            <div class="card dfms-card mb-3">
                <div class="card-header">
                    <h2 class="h6 mb-0"><?= esc(lang('DFMS.settings.milk_quality')) ?></h2>
                    <div class="small text-body-secondary"><?= esc(lang('DFMS.settings.milk_quality_hint')) ?></div>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <?php foreach (\App\Services\MilkCollectionService::DEFAULT_RULES as $key => $default): ?>
                            <div class="col-6 col-md-3">
                                <label class="form-label small" for="milk_<?= $key ?>"><?= esc(lang('DFMS.settings.' . $key)) ?></label>
                                <input class="form-control" id="milk_<?= $key ?>" name="milk[<?= $key ?>]" type="number" step="0.001" min="0"
                                       value="<?= esc($milkRules[$key] === null ? '' : (string) $milkRules[$key], 'attr') ?>">
                            </div>
                        <?php endforeach; ?>
                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input" id="limit_sales_to_accepted" name="limit_sales_to_accepted" type="checkbox" value="1"<?= ! array_key_exists('limit_sales_to_accepted', (array) ($settings['milk'] ?? [])) || ! empty($settings['milk']['limit_sales_to_accepted']) ? ' checked' : '' ?>>
                                <label class="form-check-label" for="limit_sales_to_accepted"><?= esc(lang('DFMS.settings.limit_sales_to_accepted')) ?></label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <?php if (service('permissionService')->isSuperAdmin()): ?>
                <div class="card dfms-card mb-3">
                    <div class="card-header">
                        <h2 class="h6 mb-0"><i class="bi bi-person-lock me-1" aria-hidden="true"></i><?= esc(lang('DFMS.settings.user_access')) ?></h2>
                        <div class="small text-body-secondary"><?= esc(lang('DFMS.settings.user_access_hint')) ?></div>
                    </div>
                    <div class="card-body">
                        <input type="hidden" name="allow_registration" value="0">
                        <div class="form-check form-switch">
                            <input class="form-check-input" id="allow_registration" name="allow_registration" type="checkbox" value="1" role="switch" aria-describedby="allow_registration_help"<?= dfms_registration_enabled() ? ' checked' : '' ?>>
                            <label class="form-check-label fw-semibold" for="allow_registration"><?= esc(lang('DFMS.settings.allow_registration')) ?></label>
                        </div>
                        <div class="form-text" id="allow_registration_help"><?= esc(lang('DFMS.settings.allow_registration_help')) ?></div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (dfms_can('settings.manage')): ?>
                <button class="btn btn-primary" type="submit"><i class="bi bi-check2 me-1" aria-hidden="true"></i><?= esc(lang('DFMS.action.save')) ?></button>
            <?php endif; ?>
        </form>
    </div>

    <div class="col-12 col-xl-3">
        <div class="card dfms-card">
            <div class="card-header"><h2 class="h6 mb-0"><?= esc(lang('DFMS.component.current_farm')) ?></h2></div>
            <div class="card-body">
                <dl class="dfms-detail-list mb-0">
                    <dt><?= esc(lang('DFMS.settings.farm_code')) ?></dt>
                    <dd><?= esc((string) ($farm['farm_code'] ?? '-')) ?></dd>
                    <dt><?= esc(lang('DFMS.settings.timezone')) ?></dt>
                    <dd><?= esc((string) ($farm['timezone'] ?? '-')) ?></dd>
                    <dt><?= esc(lang('DFMS.settings.currency')) ?></dt>
                    <dd><?= esc((string) ($farm['currency'] ?? '-')) ?></dd>
                </dl>
            </div>
        </div>
        <?php if (dfms_can('settings.manage')): ?>
            <div class="card dfms-card mt-3">
                <div class="card-header"><h2 class="h6 mb-0">License</h2></div>
                <div class="card-body">
                    <p class="text-body-secondary small">View activation status or manage this installation's license.</p>
                    <a class="btn btn-outline-primary btn-sm" href="<?= site_url('license/status') ?>">License status</a>
                </div>
            </div>
            <div class="card dfms-card mt-3">
                <div class="card-header"><h2 class="h6 mb-0"><?= esc(lang('DFMS.backup.title')) ?></h2></div>
                <div class="card-body">
                    <p class="text-body-secondary small"><?= esc(lang('DFMS.backup.subtitle')) ?></p>
                    <a class="btn btn-outline-primary btn-sm" href="<?= site_url('admin/backups') ?>"><?= esc(lang('DFMS.backup.open')) ?></a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
