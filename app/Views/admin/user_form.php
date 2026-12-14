<?php
/**
 * @var array{user: array<string, mixed>, access: list<array<string, mixed>>}|null $detail
 * @var list<array<string, mixed>> $farms
 * @var list<array<string, mixed>> $roles
 * @var bool $isSelf
 * @var bool $canEdit
 * @var bool $canDisable
 * @var int|null $activeFarm
 */
$isNew   = $detail === null;
$user    = $detail['user'] ?? [];
$current = [];
foreach ($detail['access'] ?? [] as $row) {
    $current[(int) $row['farm_id']] = $row;
}
$oldAccess  = old('access');
$oldDefault = old('default_farm');
$readOnly   = ! $canEdit;
$accessLock = $readOnly || $isSelf;
$field = static function (string $name) use ($user): string {
    $old = old($name);

    return (string) ($old ?? ($user[$name] ?? ''));
};

// The access row for a farm: from the failed submission, the saved access, or (new user) the active farm.
$row = static function (int $farmId) use ($oldAccess, $current, $isNew, $activeFarm): array {
    if (is_array($oldAccess)) {
        $r = $oldAccess[$farmId] ?? [];

        return ['enabled' => ! empty($r['enabled']), 'role_id' => (int) ($r['role_id'] ?? 0)];
    }

    if (isset($current[$farmId])) {
        return ['enabled' => $current[$farmId]['status'] === 'active', 'role_id' => (int) $current[$farmId]['role_id']];
    }

    return ['enabled' => $isNew && $farmId === (int) $activeFarm, 'role_id' => 0];
};
$defaultFarm = (string) ($oldDefault ?? (array_values(array_filter($current, static fn ($r) => (int) $r['is_default'] === 1))[0]['farm_id'] ?? $activeFarm));
$assignable  = array_map(static fn ($r) => (int) $r['id'], $roles);
?>
<?= view('components/form_errors') ?>

<div class="row g-3">
    <div class="col-12 col-xl-8">
        <form action="<?= site_url($isNew ? 'admin/users' : 'admin/users/' . (int) $user['id']) ?>" method="post" id="user-form" novalidate autocomplete="off">
            <?= csrf_field() ?>

            <div class="card dfms-card mb-3">
                <div class="card-header"><h2 class="h6 mb-0"><?= esc(lang('DFMS.user.section_account')) ?></h2></div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="name"><?= esc(lang('DFMS.field.name')) ?> <span class="text-danger">*</span></label>
                            <input class="form-control" id="name" name="name" maxlength="150" required value="<?= esc($field('name'), 'attr') ?>"<?= $readOnly ? ' disabled' : '' ?>>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="email"><?= esc(lang('DFMS.admin.user_email')) ?> <span class="text-danger">*</span></label>
                            <input class="form-control" id="email" name="email" type="email" maxlength="190" required autocomplete="off" value="<?= esc($field('email'), 'attr') ?>"<?= $readOnly ? ' disabled' : '' ?>>
                            <div class="form-text"><?= esc(lang('DFMS.user.email_hint')) ?></div>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="phone"><?= esc(lang('DFMS.farm.phone')) ?></label>
                            <input class="form-control" id="phone" name="phone" type="tel" maxlength="30" value="<?= esc($field('phone'), 'attr') ?>"<?= $readOnly ? ' disabled' : '' ?>>
                        </div>
                        <?php if (! $isNew): ?>
                            <div class="col-12 col-md-6">
                                <label class="form-label" for="status"><?= esc(lang('DFMS.admin.user_status')) ?></label>
                                <select class="form-select" id="status" name="status"<?= ! $canDisable || $isSelf ? ' disabled' : '' ?>>
                                    <?php foreach (\App\Services\UserService::STATUSES as $status): ?>
                                        <option value="<?= esc($status, 'attr') ?>"<?= $field('status') === $status ? ' selected' : '' ?>><?= esc(lang('DFMS.user.status_' . $status)) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if ($isSelf): ?>
                                    <div class="form-text"><?= esc(lang('DFMS.user.self_hint')) ?></div>
                                <?php elseif ($canDisable): ?>
                                    <div class="form-text"><?= esc(lang('DFMS.user.disable_hint')) ?></div>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <div class="col-12 col-md-6">
                                <label class="form-label" for="password"><?= esc(lang('DFMS.auth.password')) ?> <span class="text-danger">*</span></label>
                                <input class="form-control" id="password" name="password" type="password" minlength="8" maxlength="72" required autocomplete="new-password">
                                <div class="form-text"><?= esc(lang('DFMS.auth.password_hint')) ?></div>
                            </div>
                            <div class="col-12 col-md-6 offset-md-6">
                                <label class="form-label" for="password_confirm"><?= esc(lang('DFMS.user.password_confirm')) ?> <span class="text-danger">*</span></label>
                                <input class="form-control" id="password_confirm" name="password_confirm" type="password" minlength="8" maxlength="72" required autocomplete="new-password">
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="card dfms-card mb-3">
                <div class="card-header">
                    <h2 class="h6 mb-0"><?= esc(lang('DFMS.user.section_access')) ?></h2>
                    <div class="small text-body-secondary"><?= esc(lang($isSelf ? 'DFMS.user.self_access_hint' : 'DFMS.user.access_hint')) ?></div>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle dfms-table mb-0">
                        <thead>
                            <tr>
                                <th style="width:3rem"><span class="visually-hidden"><?= esc(lang('DFMS.user.access')) ?></span></th>
                                <th><?= esc(lang('DFMS.nav.farms')) ?></th>
                                <th style="min-width:14rem"><?= esc(lang('DFMS.admin.user_role')) ?></th>
                                <th class="text-center" style="width:7rem"><?= esc(lang('DFMS.admin.default_farm')) ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($farms === []): ?>
                                <tr><td colspan="4" class="text-center text-body-secondary py-4"><?= esc(lang('DFMS.common.no_records')) ?></td></tr>
                            <?php endif; ?>
                            <?php foreach ($farms as $farm): ?>
                                <?php
                                $fid  = (int) $farm['id'];
                                $r    = $row($fid);
                                // A role this administrator may not assign (e.g. Super Administrator) is shown but locked.
                                $lockedRole = $r['role_id'] > 0 && ! in_array($r['role_id'], $assignable, true);
                                $off  = $accessLock || $lockedRole;
                                ?>
                                <tr data-access-row class="<?= $r['enabled'] ? '' : 'text-body-secondary' ?>">
                                    <td>
                                        <input class="form-check-input" type="checkbox" name="access[<?= $fid ?>][enabled]" value="1" id="access-<?= $fid ?>" data-access-toggle<?= $r['enabled'] ? ' checked' : '' ?><?= $off ? ' disabled' : '' ?>>
                                    </td>
                                    <td>
                                        <label for="access-<?= $fid ?>" class="mb-0"><span class="fw-semibold"><?= esc((string) $farm['name']) ?></span> <span class="small text-body-secondary"><?= esc((string) $farm['farm_code']) ?></span></label>
                                        <?php if ($farm['status'] !== 'active'): ?><span class="badge text-bg-secondary ms-1"><?= esc(lang('DFMS.status.inactive')) ?></span><?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($lockedRole): ?>
                                            <span class="badge text-bg-secondary"><i class="bi bi-shield-lock me-1" aria-hidden="true"></i><?= esc((string) ($current[$fid]['role_name'] ?? '')) ?></span>
                                        <?php else: ?>
                                            <select class="form-select form-select-sm" name="access[<?= $fid ?>][role_id]" aria-label="<?= esc(lang('DFMS.admin.user_role') . ' · ' . $farm['name'], 'attr') ?>" data-access-role<?= $off || ! $r['enabled'] ? ' disabled' : '' ?>>
                                                <option value=""><?= esc(lang('DFMS.common.select')) ?></option>
                                                <?php foreach ($roles as $role): ?>
                                                    <option value="<?= (int) $role['id'] ?>"<?= $r['role_id'] === (int) $role['id'] ? ' selected' : '' ?>><?= esc((string) $role['name']) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <input class="form-check-input" type="radio" name="default_farm" value="<?= $fid ?>" aria-label="<?= esc(lang('DFMS.admin.default_farm') . ' · ' . $farm['name'], 'attr') ?>" data-access-default<?= $defaultFarm === (string) $fid ? ' checked' : '' ?><?= $off || ! $r['enabled'] ? ' disabled' : '' ?>>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="dfms-form-actions d-flex gap-2">
                <?php if (! $readOnly || $canDisable): ?>
                    <button class="btn btn-primary" type="submit"><i class="bi bi-check2 me-1" aria-hidden="true"></i><?= esc(lang($isNew ? 'DFMS.user.create' : 'DFMS.action.save')) ?></button>
                <?php endif; ?>
                <a class="btn btn-outline-secondary" href="<?= site_url('admin/users') ?>"><?= esc(lang('DFMS.action.back')) ?></a>
            </div>
        </form>
    </div>

    <?php if (! $isNew): ?>
        <div class="col-12 col-xl-4">
            <div class="card dfms-card mb-3">
                <div class="card-body">
                    <dl class="dfms-detail-list mb-0">
                        <dt><?= esc(lang('DFMS.admin.last_login')) ?></dt>
                        <dd><?= esc(dfms_date((string) ($user['last_login_at'] ?? ''), 'd M Y H:i')) ?></dd>
                        <dt><?= esc(lang('DFMS.user.created_at')) ?></dt>
                        <dd><?= esc(dfms_date((string) ($user['created_at'] ?? ''))) ?></dd>
                    </dl>
                </div>
            </div>

            <?php if ($canEdit): ?>
                <div class="card dfms-card">
                    <div class="card-header"><h2 class="h6 mb-0"><?= esc(lang('DFMS.admin.reset_password')) ?></h2></div>
                    <div class="card-body">
                        <form action="<?= site_url('admin/users/' . (int) $user['id'] . '/password') ?>" method="post" autocomplete="off" data-confirm="<?= esc(lang('DFMS.user.password_confirm_prompt'), 'attr') ?>">
                            <?= csrf_field() ?>
                            <div class="mb-3">
                                <label class="form-label" for="new_password"><?= esc(lang('DFMS.user.new_password')) ?></label>
                                <input class="form-control" id="new_password" name="new_password" type="password" minlength="8" maxlength="72" required autocomplete="new-password">
                                <div class="form-text"><?= esc(lang('DFMS.auth.password_hint')) ?></div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="new_password_confirm"><?= esc(lang('DFMS.user.password_confirm')) ?></label>
                                <input class="form-control" id="new_password_confirm" name="new_password_confirm" type="password" minlength="8" maxlength="72" required autocomplete="new-password">
                            </div>
                            <button class="btn btn-outline-primary" type="submit"><i class="bi bi-key me-1" aria-hidden="true"></i><?= esc(lang('DFMS.user.set_password')) ?></button>
                        </form>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<script src="<?= base_url('assets/js/modules/users.js') ?>" defer></script>
