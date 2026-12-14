<?php
/**
 * @var array<string, mixed>|null $role
 * @var array<string, list<array<string, mixed>>> $modules
 * @var bool $canManage
 */
$isNew    = $role === null;
$locked   = (bool) ($role['locked'] ?? false);
$oldPerms = old('permissions');
$selected = is_array($oldPerms)
    ? array_map('intval', $oldPerms)
    : array_map('intval', (array) ($role['permission_ids'] ?? []));
$disabled = $canManage ? '' : ' disabled';
$total    = array_sum(array_map('count', $modules));

$moduleLabel = static function (string $module): string {
    $label = lang('DFMS.role.module_' . $module);

    return $label === 'DFMS.role.module_' . $module ? ucwords(str_replace(['_', '.'], ' ', $module)) : $label;
};

$permissionLabel = static function (array $permission): string {
    $label = lang('DFMS.perm.' . $permission['permission_key']);

    if ($label !== 'DFMS.perm.' . $permission['permission_key']) {
        return $label;
    }

    if (! empty($permission['description'])) {
        return (string) $permission['description'];
    }

    $parts = explode('.', (string) $permission['permission_key']);
    array_shift($parts);

    return ucfirst(str_replace('_', ' ', implode(' ', $parts)));
};
?>
<?= view('components/form_errors') ?>

<?php if ($locked): ?>
    <div class="alert alert-info d-flex gap-2 align-items-start">
        <i class="bi bi-shield-lock" aria-hidden="true"></i>
        <div><?= esc(lang('DFMS.role.locked_hint')) ?></div>
    </div>
<?php endif; ?>

<form action="<?= site_url($isNew ? 'admin/roles' : 'admin/roles/' . (int) $role['id']) ?>" method="post" id="role-form" novalidate>
    <?= csrf_field() ?>

    <div class="card dfms-card mb-3">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-12 col-md-4">
                    <label class="form-label" for="name"><?= esc(lang('DFMS.admin.role_name')) ?> <span class="text-danger">*</span></label>
                    <input class="form-control" id="name" name="name" maxlength="80" required value="<?= esc((string) (old('name') ?? ($role['name'] ?? '')), 'attr') ?>"<?= $disabled ?>>
                </div>
                <div class="col-12 col-md-8">
                    <label class="form-label" for="description"><?= esc(lang('DFMS.field.description')) ?></label>
                    <input class="form-control" id="description" name="description" maxlength="255" value="<?= esc((string) (old('description') ?? ($role['description'] ?? '')), 'attr') ?>"<?= $disabled ?>>
                </div>
            </div>
            <?php if (! $isNew): ?>
                <div class="small text-body-secondary mt-2"><?= esc(lang('DFMS.role.user_count', [(int) $role['user_count']])) ?></div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card dfms-card mb-3">
        <div class="card-header dfms-role-toolbar">
            <div>
                <h2 class="h6 mb-0"><?= esc(lang('DFMS.admin.role_permissions')) ?></h2>
                <div class="small text-body-secondary"><?= esc(lang('DFMS.role.permissions_hint')) ?></div>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="badge text-bg-light border" data-perm-count data-total="<?= (int) $total ?>"><?= count($selected) ?> / <?= (int) $total ?></span>
                <div class="input-group input-group-sm dfms-role-search">
                    <span class="input-group-text"><i class="bi bi-search" aria-hidden="true"></i></span>
                    <input class="form-control" type="search" data-perm-search placeholder="<?= esc(lang('DFMS.role.search_permissions'), 'attr') ?>" aria-label="<?= esc(lang('DFMS.role.search_permissions'), 'attr') ?>">
                </div>
                <?php if ($canManage): ?>
                    <button class="btn btn-sm btn-outline-primary" type="button" data-perm-all="1"><i class="bi bi-check2-all me-1" aria-hidden="true"></i><?= esc(lang('DFMS.role.select_all')) ?></button>
                    <button class="btn btn-sm btn-outline-secondary" type="button" data-perm-all="0"><i class="bi bi-x-lg me-1" aria-hidden="true"></i><?= esc(lang('DFMS.role.clear_all')) ?></button>
                <?php endif; ?>
            </div>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <?php foreach ($modules as $module => $permissions): ?>
                    <?php
                    $ids     = array_map(static fn ($p): int => (int) $p['id'], $permissions);
                    $checked = count(array_intersect($ids, $selected));
                    $slug    = preg_replace('/[^a-z0-9_-]/', '-', strtolower($module));
                    ?>
                    <div class="col-12 col-md-6 col-xxl-4" data-perm-module>
                        <div class="dfms-perm-module<?= $checked > 0 ? ' is-active' : '' ?>">
                            <div class="dfms-perm-module-head">
                                <div class="form-check mb-0">
                                    <input class="form-check-input" type="checkbox" id="module-<?= esc($slug, 'attr') ?>" data-module-toggle<?= $checked === count($ids) && $ids !== [] ? ' checked' : '' ?><?= $disabled ?>>
                                    <label class="form-check-label fw-semibold" for="module-<?= esc($slug, 'attr') ?>"><?= esc($moduleLabel((string) $module)) ?></label>
                                </div>
                                <span class="badge rounded-pill text-bg-light border" data-module-count><?= $checked ?>/<?= count($ids) ?></span>
                            </div>
                            <div class="dfms-perm-list">
                                <?php foreach ($permissions as $permission): ?>
                                    <?php $pid = (int) $permission['id']; ?>
                                    <div class="form-check" data-perm-item data-search="<?= esc(strtolower($permission['permission_key'] . ' ' . $permissionLabel($permission)), 'attr') ?>">
                                        <input class="form-check-input" type="checkbox" name="permissions[]" value="<?= $pid ?>" id="perm-<?= $pid ?>" data-perm<?= in_array($pid, $selected, true) ? ' checked' : '' ?><?= $disabled ?>>
                                        <label class="form-check-label" for="perm-<?= $pid ?>">
                                            <?= esc($permissionLabel($permission)) ?>
                                            <code class="d-block small text-body-secondary"><?= esc((string) $permission['permission_key']) ?></code>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="dfms-form-actions d-flex flex-wrap gap-2">
        <?php if ($canManage): ?>
            <button class="btn btn-primary" type="submit"><i class="bi bi-check2 me-1" aria-hidden="true"></i><?= esc(lang('DFMS.action.save')) ?></button>
        <?php endif; ?>
        <a class="btn btn-outline-secondary" href="<?= site_url('admin/roles') ?>"><?= esc(lang('DFMS.action.back')) ?></a>
        <?php if ($canManage && ! $isNew): ?>
            <button class="btn btn-outline-danger ms-auto" type="submit" form="role-delete-form"<?= (int) $role['user_count'] > 0 ? ' disabled title="' . esc(lang('DFMS.role.error.in_use'), 'attr') . '"' : '' ?>>
                <i class="bi bi-trash me-1" aria-hidden="true"></i><?= esc(lang('DFMS.action.delete')) ?>
            </button>
        <?php endif; ?>
    </div>
</form>

<?php if ($canManage && ! $isNew): ?>
    <form id="role-delete-form" action="<?= site_url('admin/roles/' . (int) $role['id'] . '/delete') ?>" method="post" class="d-none" data-confirm="<?= esc(lang('DFMS.role.delete_confirm'), 'attr') ?>">
        <?= csrf_field() ?>
    </form>
<?php endif; ?>

<script src="<?= base_url('assets/js/modules/roles.js') ?>" defer></script>
