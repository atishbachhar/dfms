<?php
/**
 * @var string $reportTitle
 * @var list<array{name: string, label: string, type: string}> $columns
 * @var list<array<string, mixed>> $rows
 * @var list<array{label: string, value: string}> $summary
 * @var string $from
 * @var string $to
 * @var bool $showRange
 */
$columns   = is_array($columns ?? null) ? $columns : [];
$rows      = is_array($rows ?? null) ? $rows : [];
$summary   = is_array($summary ?? null) ? $summary : [];
$from      = (string) ($from ?? date('Y-m-01'));
$to        = (string) ($to ?? date('Y-m-d'));
$showRange = (bool) ($showRange ?? true);

$format = static function (array $column, array $row): string {
    $name  = (string) $column['name'];
    $value = $row[$name] ?? '';
    $type  = (string) ($column['type'] ?? 'text');

    if ($value === null || $value === '') {
        return '<span class="text-body-tertiary">&mdash;</span>';
    }

    return match ($type) {
        'date'   => esc(dfms_date((string) $value)),
        'money'  => esc(dfms_money((float) $value)),
        'qty'    => esc(dfms_qty((float) $value)),
        'int'    => esc((string) (int) $value),
        'status' => dfms_status((string) $value),
        default  => esc((string) $value),
    };
};
?>
<div class="card dfms-card mb-3">
    <div class="card-body">
        <form class="dfms-list-filters" method="get" action="">
            <?php if ($showRange): ?>
                <div>
                    <label class="form-label small mb-1" for="from"><?= esc(lang('DFMS.reports.date_range')) ?></label>
                    <input class="form-control" id="from" name="from" type="date" value="<?= esc($from, 'attr') ?>">
                </div>
                <div>
                    <label class="form-label small mb-1" for="to">&nbsp;</label>
                    <input class="form-control" id="to" name="to" type="date" value="<?= esc($to, 'attr') ?>">
                </div>
            <?php endif; ?>
            <div class="align-self-end d-flex gap-2">
                <button class="btn btn-primary" type="submit">
                    <i class="bi bi-play-fill me-1" aria-hidden="true"></i><?= esc(lang('DFMS.reports.run_report')) ?>
                </button>
                <button class="btn btn-outline-secondary" type="button" onclick="window.print()">
                    <i class="bi bi-printer me-1" aria-hidden="true"></i><?= esc(lang('DFMS.action.print')) ?>
                </button>
            </div>
        </form>
    </div>
</div>

<?php if ($summary !== []): ?>
    <div class="row g-3 mb-3">
        <?php foreach ($summary as $item): ?>
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card dfms-card h-100">
                    <div class="card-body">
                        <span class="dfms-kpi-label d-block"><?= esc((string) $item['label']) ?></span>
                        <strong class="dfms-kpi-value"><?= esc((string) $item['value']) ?></strong>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="card dfms-card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h2 class="h6 mb-0"><?= esc($reportTitle) ?></h2>
        <span class="text-body-secondary small"><?= esc(lang('DFMS.common.total_records')) ?>: <?= esc((string) count($rows)) ?></span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle dfms-table mb-0" data-table-tools data-title="<?= esc((string) ($title ?? ''), 'attr') ?>">
            <thead>
                <tr>
                    <?php foreach ($columns as $column): ?>
                        <th scope="col"><?= esc((string) $column['label']) ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php if ($rows === []): ?>
                    <tr><td colspan="<?= esc((string) max(1, count($columns)), 'attr') ?>" class="text-center text-body-secondary py-4"><?= esc(lang('DFMS.reports.no_data')) ?></td></tr>
                <?php else: ?>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <?php foreach ($columns as $column): ?>
                                <td><?= $format($column, $row) ?></td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
