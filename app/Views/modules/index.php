<?php
/**
 * @var array<string, mixed> $config
 * @var list<array<string, mixed>> $columns
 * @var list<array<string, mixed>> $rows
 * @var int $total
 * @var int $page
 * @var int $perPage
 * @var string $search
 * @var string $status
 * @var string $from
 * @var string $to
 * @var string $sort
 * @var string $dir
 * @var bool $canCreate
 * @var bool $canEdit
 * @var bool $canDelete
 * @var string $basePath
 * @var string|null $dateField
 * @var bool $hasStatus
 * @var string $createUrl
 */
$columns   = is_array($columns ?? null) ? $columns : [];
$rows      = is_array($rows ?? null) ? $rows : [];
$total     = (int) ($total ?? 0);
$page      = max(1, (int) ($page ?? 1));
$perPage   = max(1, (int) ($perPage ?? 25));
$pages     = max(1, (int) ceil($total / $perPage));
$basePath  = trim((string) ($basePath ?? ''), '/');
$dateField = is_string($dateField ?? null) ? $dateField : null;

$baseQuery = array_filter([
    'q'        => (string) ($search ?? ''),
    'status'   => (string) ($status ?? ''),
    'from'     => (string) ($from ?? ''),
    'to'       => (string) ($to ?? ''),
    'per_page' => (string) $perPage,
], static fn (string $value): bool => $value !== '');

$pageUrl = static function (int $target) use ($basePath, $baseQuery, $sort, $dir): string {
    $query = $baseQuery;
    if ((string) ($sort ?? 'id') !== 'id' || (string) ($dir ?? 'desc') !== 'desc') {
        $query['sort'] = (string) $sort;
        $query['dir']  = (string) $dir;
    }
    if ($target > 1) {
        $query['page'] = (string) $target;
    }

    return site_url($basePath) . ($query !== [] ? '?' . http_build_query($query) : '');
};

$sortUrl = static function (string $column) use ($basePath, $baseQuery, $sort, $dir): string {
    $next = ($sort === $column && $dir === 'asc') ? 'desc' : 'asc';

    return site_url($basePath) . '?' . http_build_query(array_merge($baseQuery, ['sort' => $column, 'dir' => $next]));
};

$formatCell = static function (array $column, array $row): string {
    $name = (string) $column['name'];
    $value = $row[$name . '_label'] ?? $row[$name] ?? '';
    $type = (string) ($column['type'] ?? 'text');

    if ($value === null || $value === '') {
        return '<span class="text-body-tertiary">&mdash;</span>';
    }

    if ($name === 'status') {
        return dfms_status((string) $value);
    }

    if (str_starts_with($name, 'is_')) {
        return (int) $value === 1
            ? '<span class="badge text-bg-success">' . esc(lang('DFMS.common.yes')) . '</span>'
            : '<span class="badge text-bg-secondary">' . esc(lang('DFMS.common.no')) . '</span>';
    }

    if ($type === 'lookup' || str_ends_with($name, '_id')) {
        return esc((string) $value);
    }

    if (str_contains($name, 'date') || str_ends_with($name, '_at')) {
        return esc(dfms_date((string) $value));
    }

    if (in_array($name, ['amount', 'grand_total', 'subtotal', 'total', 'balance_due', 'paid_total', 'unit_rate', 'unit_cost', 'cost', 'price', 'purchase_price', 'standard_rate', 'budget_amount', 'net_total', 'gross_total', 'deduction_total', 'tax_amount', 'line_total'], true)) {
        return esc(dfms_money((float) $value));
    }

    if (in_array($type, ['number', 'decimal'], true) && ! str_ends_with($name, '_id')) {
        return esc(dfms_qty((float) $value));
    }

    $text = (string) $value;

    return esc(strlen($text) > 90 ? substr($text, 0, 87) . '...' : $text);
};
$hasStatus = (bool) ($hasStatus ?? false);
$canDelete = (bool) ($canDelete ?? false);
$firstRow  = $total === 0 ? 0 : ($page - 1) * $perPage + 1;
$sortQuery = array_filter(['sort' => (string) ($sort ?? ''), 'dir' => (string) ($dir ?? '')], static fn (string $v): bool => $v !== '');

$exportUrl = static function (string $format) use ($basePath, $baseQuery, $sortQuery): string {
    $query = array_merge($baseQuery, $sortQuery, ['export' => $format]);
    unset($query['per_page']);

    return site_url($basePath) . '?' . http_build_query($query);
};
$statuses = ['active', 'inactive', 'draft', 'pending', 'submitted', 'approved', 'posted', 'paid', 'closed', 'cancelled', 'completed', 'void', 'rejected', 'open', 'resolved'];
?>
<div class="card dfms-card dfms-list" data-list>
    <div class="card-header dfms-list-toolbar">
        <div class="dfms-list-bar">
            <div class="dfms-list-tools">
                <a class="btn btn-sm btn-outline-secondary" href="<?= esc($exportUrl('print'), 'attr') ?>" target="_blank" rel="noopener" data-export-link title="<?= esc(lang('DFMS.list.export_selected_hint'), 'attr') ?>">
                    <i class="bi bi-printer me-1" aria-hidden="true"></i><?= esc(lang('DFMS.action.print')) ?>
                </a>
                <div class="dropdown">
                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-download me-1" aria-hidden="true"></i><?= esc(lang('DFMS.action.export')) ?>
                    </button>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="<?= esc($exportUrl('pdf'), 'attr') ?>" data-export-link><i class="bi bi-filetype-pdf me-2 text-danger" aria-hidden="true"></i><?= esc(lang('DFMS.list.export_pdf')) ?></a></li>
                        <li><a class="dropdown-item" href="<?= esc($exportUrl('xlsx'), 'attr') ?>" data-export-link><i class="bi bi-file-earmark-excel me-2 text-success" aria-hidden="true"></i><?= esc(lang('DFMS.list.export_xlsx')) ?></a></li>
                        <li><a class="dropdown-item" href="<?= esc($exportUrl('csv'), 'attr') ?>" data-export-link><i class="bi bi-filetype-csv me-2 text-primary" aria-hidden="true"></i><?= esc(lang('DFMS.list.export_csv')) ?></a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><span class="dropdown-item-text small text-body-secondary dfms-export-hint"><?= esc(lang('DFMS.list.export_selected_hint')) ?></span></li>
                    </ul>
                </div>
                <span class="dfms-list-count"><?= esc(lang('DFMS.list.records', [number_format($total)])) ?></span>
                <span class="dfms-list-selection d-none" data-selection>
                    <span data-selection-count></span>
                    <button class="btn btn-link btn-sm p-0 align-baseline" type="button" data-clear-selection><?= esc(lang('DFMS.action.clear_selection')) ?></button>
                </span>
            </div>

            <div class="dfms-list-actions">
                <?php if ($canDelete && $rows !== []): ?>
                    <form id="bulk-delete-form" class="d-none" action="<?= site_url($basePath . '/bulk-delete') ?>" method="post" data-confirm="<?= esc(lang('DFMS.list.confirm_bulk_delete'), 'attr') ?>" data-bulk-form>
                        <?= csrf_field() ?>
                        <button class="btn btn-sm btn-danger" type="submit">
                            <i class="bi bi-trash me-1" aria-hidden="true"></i><?= esc(lang('DFMS.list.delete_selected')) ?>
                        </button>
                    </form>
                <?php endif; ?>
                <?php if ($canCreate): ?>
                    <a class="btn btn-sm btn-primary" href="<?= esc((string) ($createUrl ?? site_url($basePath . '/create')), 'attr') ?>">
                        <i class="bi bi-plus-lg me-1" aria-hidden="true"></i><?= esc(lang('DFMS.module.add_record')) ?>
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <form class="dfms-list-filters" method="get" action="<?= site_url($basePath) ?>" role="search">
            <div class="dfms-filter dfms-filter-search">
                <label class="dfms-filter-label" for="list-q"><?= esc(lang('DFMS.list.search')) ?></label>
                <div class="dfms-list-search">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <input class="form-control form-control-sm" id="list-q" type="search" name="q" value="<?= esc((string) ($search ?? ''), 'attr') ?>" placeholder="<?= esc(lang('DFMS.module.search_hint'), 'attr') ?>">
                </div>
            </div>

            <?php if ($hasStatus): ?>
                <div class="dfms-filter">
                    <label class="dfms-filter-label" for="list-status"><?= esc(lang('DFMS.list.status')) ?></label>
                    <select class="form-select form-select-sm" id="list-status" name="status">
                        <option value=""><?= esc(lang('DFMS.common.all')) ?></option>
                        <?php foreach ($statuses as $option): ?>
                            <option value="<?= esc($option, 'attr') ?>"<?= (string) ($status ?? '') === $option ? ' selected' : '' ?>><?= esc(lang('DFMS.status.' . $option)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>

            <?php if ($dateField !== null): ?>
                <div class="dfms-filter dfms-filter-range">
                    <label class="dfms-filter-label" for="list-from"><?= esc(lang('DFMS.list.from')) ?> &ndash; <?= esc(lang('DFMS.list.to')) ?></label>
                    <div class="input-group input-group-sm">
                        <input class="form-control" id="list-from" type="date" name="from" value="<?= esc((string) ($from ?? ''), 'attr') ?>" aria-label="<?= esc(lang('DFMS.list.from'), 'attr') ?>">
                        <span class="input-group-text">&ndash;</span>
                        <input class="form-control" type="date" name="to" value="<?= esc((string) ($to ?? ''), 'attr') ?>" aria-label="<?= esc(lang('DFMS.list.to'), 'attr') ?>">
                    </div>
                </div>
            <?php endif; ?>

            <div class="dfms-filter dfms-filter-rows">
                <label class="dfms-filter-label" for="list-rows"><?= esc(lang('DFMS.list.rows')) ?></label>
                <select class="form-select form-select-sm" id="list-rows" name="per_page">
                    <?php foreach ([10, 25, 50, 100] as $size): ?>
                        <option value="<?= $size ?>"<?= $perPage === $size ? ' selected' : '' ?>><?= $size ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <?php if (($sort ?? 'id') !== 'id' || ($dir ?? 'desc') !== 'desc'): ?>
                <input type="hidden" name="sort" value="<?= esc((string) $sort, 'attr') ?>">
                <input type="hidden" name="dir" value="<?= esc((string) $dir, 'attr') ?>">
            <?php endif; ?>

            <div class="dfms-filter dfms-filter-buttons">
                <button class="btn btn-sm btn-primary" type="submit"><i class="bi bi-funnel me-1" aria-hidden="true"></i><?= esc(lang('DFMS.action.filter')) ?></button>
                <?php if (array_diff_key($baseQuery, ['per_page' => 1]) !== []): ?>
                    <a class="btn btn-sm btn-outline-secondary" href="<?= site_url($basePath) ?>"><i class="bi bi-x-lg me-1" aria-hidden="true"></i><?= esc(lang('DFMS.action.reset')) ?></a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <?php if ($rows === []): ?>
        <div class="dfms-empty-state">
            <i class="bi bi-inbox dfms-empty-icon" aria-hidden="true"></i>
            <h3 class="h6"><?= esc(lang('DFMS.common.no_records')) ?></h3>
            <p class="text-body-secondary mb-0"><?= esc(lang('DFMS.module.no_records_hint')) ?></p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle dfms-table mb-0">
                <thead>
                    <tr>
                        <th scope="col" class="dfms-col-check">
                            <input class="form-check-input" type="checkbox" data-select-all aria-label="<?= esc(lang('DFMS.action.select_all'), 'attr') ?>">
                        </th>
                        <th scope="col" class="dfms-col-sl"><?= esc(lang('DFMS.list.sl')) ?></th>
                        <?php foreach ($columns as $column): ?>
                            <?php $isSorted = (string) ($sort ?? '') === (string) $column['name']; ?>
                            <th scope="col" aria-sort="<?= $isSorted ? ($dir === 'asc' ? 'ascending' : 'descending') : 'none' ?>">
                                <a class="dfms-sort-link" href="<?= esc($sortUrl((string) $column['name']), 'attr') ?>">
                                    <?= esc((string) $column['label']) ?>
                                    <i class="bi <?= $isSorted ? 'bi-caret-' . ($dir === 'asc' ? 'up' : 'down') . '-fill' : 'bi-chevron-expand dfms-sort-idle' ?>" aria-hidden="true"></i>
                                </a>
                            </th>
                        <?php endforeach; ?>
                        <th scope="col" class="text-end"><?= esc(lang('DFMS.action.actions')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $index => $row): ?>
                        <?php $rowId = (int) ($row['id'] ?? 0); ?>
                        <tr>
                            <td class="dfms-col-check">
                                <input class="form-check-input" type="checkbox" name="ids[]" value="<?= $rowId ?>" form="bulk-delete-form" data-row-check aria-label="<?= esc(lang('DFMS.list.select_row', [$firstRow + $index]), 'attr') ?>">
                            </td>
                            <td class="dfms-col-sl"><?= $firstRow + $index ?></td>
                            <?php foreach ($columns as $column): ?>
                                <td><?= $formatCell($column, $row) ?></td>
                            <?php endforeach; ?>
                            <td class="text-end text-nowrap">
                                <div class="dfms-row-actions">
                                    <a class="btn btn-sm btn-light" href="<?= site_url($basePath . '/' . $rowId) ?>" title="<?= esc(lang('DFMS.action.view'), 'attr') ?>" aria-label="<?= esc(lang('DFMS.action.view'), 'attr') ?>">
                                        <i class="bi bi-eye" aria-hidden="true"></i>
                                    </a>
                                    <?php if ($canEdit): ?>
                                        <a class="btn btn-sm btn-light text-primary" href="<?= site_url($basePath . '/' . $rowId . '/edit') ?>" title="<?= esc(lang('DFMS.action.edit'), 'attr') ?>" aria-label="<?= esc(lang('DFMS.action.edit'), 'attr') ?>">
                                            <i class="bi bi-pencil" aria-hidden="true"></i>
                                        </a>
                                    <?php endif; ?>
                                    <?php if ($canDelete): ?>
                                        <form class="d-inline" action="<?= site_url($basePath . '/' . $rowId . '/delete') ?>" method="post" data-confirm="<?= esc(lang('DFMS.message.confirm_delete'), 'attr') ?>">
                                            <?= csrf_field() ?>
                                            <button class="btn btn-sm btn-light text-danger" type="submit" title="<?= esc(lang('DFMS.action.delete'), 'attr') ?>" aria-label="<?= esc(lang('DFMS.action.delete'), 'attr') ?>">
                                                <i class="bi bi-trash" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="dfms-list-footer">
            <span class="text-body-secondary small"><?= esc(lang('DFMS.list.showing', [$firstRow, min($page * $perPage, $total), number_format($total)])) ?></span>
            <?php if ($pages > 1): ?>
                <nav aria-label="<?= esc(lang('DFMS.common.page'), 'attr') ?>">
                    <ul class="pagination pagination-sm mb-0">
                        <li class="page-item<?= $page <= 1 ? ' disabled' : '' ?>">
                            <a class="page-link" href="<?= esc($pageUrl($page - 1), 'attr') ?>" aria-label="<?= esc(lang('DFMS.action.previous'), 'attr') ?>">&laquo;</a>
                        </li>
                        <?php if ($page > 3): ?>
                            <li class="page-item"><a class="page-link" href="<?= esc($pageUrl(1), 'attr') ?>">1</a></li>
                            <?php if ($page > 4): ?><li class="page-item disabled"><span class="page-link">&hellip;</span></li><?php endif; ?>
                        <?php endif; ?>
                        <?php for ($i = max(1, $page - 2); $i <= min($pages, $page + 2); $i++): ?>
                            <li class="page-item<?= $i === $page ? ' active' : '' ?>">
                                <a class="page-link" href="<?= esc($pageUrl($i), 'attr') ?>"<?= $i === $page ? ' aria-current="page"' : '' ?>><?= $i ?></a>
                            </li>
                        <?php endfor; ?>
                        <?php if ($page < $pages - 2): ?>
                            <?php if ($page < $pages - 3): ?><li class="page-item disabled"><span class="page-link">&hellip;</span></li><?php endif; ?>
                            <li class="page-item"><a class="page-link" href="<?= esc($pageUrl($pages), 'attr') ?>"><?= $pages ?></a></li>
                        <?php endif; ?>
                        <li class="page-item<?= $page >= $pages ? ' disabled' : '' ?>">
                            <a class="page-link" href="<?= esc($pageUrl($page + 1), 'attr') ?>" aria-label="<?= esc(lang('DFMS.action.next'), 'attr') ?>">&raquo;</a>
                        </li>
                    </ul>
                </nav>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>
