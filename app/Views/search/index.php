<?php
$results = is_array($results ?? null) ? $results : [];
$paths   = is_array($paths ?? null) ? $paths : [];
$labels  = [
    'animals'   => lang('DFMS.nav.animals'),
    'customers' => lang('DFMS.nav.customers'),
    'invoices'  => lang('DFMS.nav.invoices'),
    'employees' => lang('DFMS.nav.employees'),
];
?>
<div class="card dfms-card mb-3">
    <div class="card-body">
        <form method="get" action="<?= site_url('search') ?>" class="dfms-list-search">
            <i class="bi bi-search" aria-hidden="true"></i>
            <input class="form-control" type="search" name="q" value="<?= esc((string) ($term ?? ''), 'attr') ?>" placeholder="<?= esc(lang('DFMS.common.search_placeholder'), 'attr') ?>" autofocus>
        </form>
    </div>
</div>

<?php if ((string) ($term ?? '') === ''): ?>
    <div class="card dfms-card"><div class="card-body text-body-secondary"><?= esc(lang('DFMS.common.search_placeholder')) ?></div></div>
<?php elseif ($results === []): ?>
    <div class="card dfms-card"><div class="card-body text-body-secondary"><?= esc(lang('DFMS.common.no_records')) ?></div></div>
<?php else: ?>
    <?php foreach ($results as $group => $items): ?>
        <?php if ($items === []) { continue; } ?>
        <div class="card dfms-card mb-3">
            <div class="card-header"><h2 class="h6 mb-0"><?= esc($labels[$group] ?? $group) ?></h2></div>
            <div class="list-group list-group-flush">
                <?php foreach ($items as $item): ?>
                    <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center" href="<?= site_url(($paths[$group] ?? '') . '/' . (int) ($item['id'] ?? 0)) ?>">
                        <span>
                            <strong class="d-block"><?= esc((string) ($item['title'] ?? '')) ?></strong>
                            <small class="text-body-secondary"><?= esc((string) ($item['subtitle'] ?? '')) ?></small>
                        </span>
                        <i class="bi bi-chevron-right" aria-hidden="true"></i>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>
