<?php
/**
 * @var array<string, mixed> $summary
 * @var list<array<string, mixed>> $alerts
 */
$summary   = is_array($summary ?? null) ? $summary : [];
$alerts    = is_array($alerts ?? null) ? $alerts : [];
$farmName  = (string) (dfms_farm()['name'] ?? '');
$bySession = is_array($summary['milk_by_session'] ?? null) ? $summary['milk_by_session'] : [];
$trend     = is_array($summary['milk_trend'] ?? null) ? $summary['milk_trend'] : [];

$cards = [
    [
        'label' => lang('DFMS.dashboard.kpi_animals'),
        'value' => (string) (int) ($summary['animals_total'] ?? 0),
        'icon'  => 'bi-piggy-bank',
        'tone'  => 'primary',
        'url'   => site_url('animals'),
        'hint'  => lang('DFMS.dashboard.total_animals'),
    ],
    [
        'label' => lang('DFMS.dashboard.kpi_milk_today'),
        'value' => dfms_qty((float) ($summary['milk_today_litres'] ?? 0)) . ' L',
        'icon'  => 'bi-droplet-half',
        'tone'  => 'info',
        'url'   => site_url('milk/production/register'),
        'hint'  => lang('DFMS.dashboard.morning') . ' ' . dfms_qty((float) ($bySession['morning'] ?? 0)) . ' / ' . lang('DFMS.dashboard.evening') . ' ' . dfms_qty((float) ($bySession['evening'] ?? 0)),
    ],
    [
        'label' => lang('DFMS.dashboard.kpi_income_month'),
        'value' => dfms_money((float) ($summary['income_month'] ?? 0)),
        'icon'  => 'bi-cash-coin',
        'tone'  => 'success',
        'url'   => site_url('reports/finance'),
        'hint'  => lang('DFMS.dashboard.this_month'),
    ],
    [
        'label' => lang('DFMS.dashboard.kpi_alerts'),
        'value' => (string) (int) ($summary['open_iot_alerts'] ?? 0),
        'icon'  => 'bi-exclamation-triangle',
        'tone'  => 'warning',
        'url'   => site_url('iot/alerts'),
        'hint'  => lang('DFMS.dashboard.needs_attention'),
    ],
];
?>
<div class="dfms-dashboard">
    <div class="dfms-welcome mb-4">
        <div>
            <h2 class="h4 mb-1"><?= esc(lang('DFMS.dashboard.welcome')) ?><?= $farmName !== '' ? ', ' . esc($farmName) : '' ?></h2>
            <p class="text-body-secondary mb-0"><?= esc(lang('DFMS.dashboard.subtitle')) ?></p>
        </div>
        <div class="dfms-welcome-date">
            <i class="bi bi-calendar3" aria-hidden="true"></i>
            <span><?= esc(dfms_date(date('Y-m-d'), 'd M Y')) ?></span>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <?php foreach ($cards as $card): ?>
            <div class="col-12 col-sm-6 col-xl-3">
                <a class="dfms-kpi-card dfms-kpi-<?= esc($card['tone'], 'attr') ?>" href="<?= esc($card['url'], 'attr') ?>">
                    <span class="dfms-kpi-icon"><i class="bi <?= esc($card['icon'], 'attr') ?>" aria-hidden="true"></i></span>
                    <span class="dfms-kpi-body">
                        <span class="dfms-kpi-label"><?= esc($card['label']) ?></span>
                        <strong class="dfms-kpi-value"><?= esc($card['value']) ?></strong>
                        <small class="dfms-kpi-hint"><?= esc($card['hint']) ?></small>
                    </span>
                    <i class="bi bi-arrow-up-right dfms-kpi-arrow" aria-hidden="true"></i>
                </a>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-12 col-xl-8">
            <div class="card dfms-card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="h6 mb-0"><?= esc(lang('DFMS.dashboard.milk_trend')) ?></h3>
                    <span class="text-body-secondary small"><?= esc(lang('DFMS.dashboard.last_7_days')) ?></span>
                </div>
                <div class="card-body">
                    <?php if ($trend === []): ?>
                        <p class="text-body-secondary mb-0"><?= esc(lang('DFMS.dashboard.no_data')) ?></p>
                    <?php else: ?>
                        <div class="dfms-chart" style="height: 280px;">
                            <canvas id="milkTrendChart" aria-label="<?= esc(lang('DFMS.dashboard.milk_trend'), 'attr') ?>" role="img"></canvas>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-12 col-xl-4">
            <div class="card dfms-card h-100">
                <div class="card-header"><h3 class="h6 mb-0"><?= esc(lang('DFMS.dashboard.income_expense')) ?></h3></div>
                <div class="card-body">
                    <div class="dfms-chart" style="height: 280px;">
                        <canvas id="incomeExpenseChart" aria-label="<?= esc(lang('DFMS.dashboard.income_expense'), 'attr') ?>" role="img"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-12 col-xl-7">
            <div class="card dfms-card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="h6 mb-0"><?= esc(lang('DFMS.dashboard.animal_status')) ?></h3>
                    <a class="small" href="<?= site_url('animals') ?>"><?= esc(lang('DFMS.action.view_all')) ?></a>
                </div>
                <div class="card-body">
                    <?php $statusCounts = is_array($summary['animals_by_status'] ?? null) ? $summary['animals_by_status'] : []; ?>
                    <?php if ($statusCounts === []): ?>
                        <p class="text-body-secondary mb-0"><?= esc(lang('DFMS.dashboard.no_data')) ?></p>
                    <?php else: ?>
                        <div class="dfms-status-grid">
                            <?php foreach ($statusCounts as $status => $count): ?>
                                <div class="dfms-status-chip">
                                    <?= dfms_status((string) $status) ?>
                                    <strong><?= esc((string) (int) $count) ?></strong>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-12 col-xl-5">
            <div class="card dfms-card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="h6 mb-0"><?= esc(lang('DFMS.dashboard.recent_alerts')) ?></h3>
                    <a class="small" href="<?= site_url('iot/alerts') ?>"><?= esc(lang('DFMS.action.view_all')) ?></a>
                </div>
                <div class="card-body p-0">
                    <?php if ($alerts === []): ?>
                        <p class="text-body-secondary p-3 mb-0"><?= esc(lang('DFMS.dashboard.no_alerts')) ?></p>
                    <?php else: ?>
                        <ul class="list-group list-group-flush">
                            <?php foreach ($alerts as $alert): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-start gap-2">
                                    <div>
                                        <strong class="d-block"><?= esc((string) ($alert['alert_type'] ?? '')) ?></strong>
                                        <span class="small text-body-secondary"><?= esc((string) ($alert['message'] ?? '')) ?></span>
                                    </div>
                                    <?= dfms_status((string) ($alert['status'] ?? 'open')) ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="card dfms-card mt-4">
        <div class="card-header"><h3 class="h6 mb-0"><?= esc(lang('DFMS.dashboard.quick_actions')) ?></h3></div>
        <div class="card-body dfms-quick-actions">
            <?php if (dfms_can('animals.create')): ?>
                <a class="btn btn-outline-primary" href="<?= site_url('animals/create') ?>"><i class="bi bi-plus-circle me-1" aria-hidden="true"></i><?= esc(lang('DFMS.dashboard.add_animal')) ?></a>
            <?php endif; ?>
            <?php if (dfms_can('milk.create')): ?>
                <a class="btn btn-outline-primary" href="<?= site_url('milk/production') ?>"><i class="bi bi-droplet me-1" aria-hidden="true"></i><?= esc(lang('DFMS.dashboard.record_milk')) ?></a>
            <?php endif; ?>
            <?php if (dfms_can('sales.create')): ?>
                <a class="btn btn-outline-primary" href="<?= site_url('sales/invoices/create') ?>"><i class="bi bi-receipt me-1" aria-hidden="true"></i><?= esc(lang('DFMS.dashboard.new_invoice')) ?></a>
            <?php endif; ?>
            <a class="btn btn-outline-secondary" href="<?= site_url('reports/milk') ?>"><i class="bi bi-file-earmark-bar-graph me-1" aria-hidden="true"></i><?= esc(lang('DFMS.dashboard.view_reports')) ?></a>
        </div>
    </div>
</div>

<?php if ($trend !== []): ?>
<script>
window.DFMS_DASHBOARD = {
    milkTrend: {
        labels: <?= json_encode(array_map(static fn (array $row): string => date('d M', strtotime((string) $row['day'])), $trend), JSON_UNESCAPED_UNICODE) ?>,
        values: <?= json_encode(array_map(static fn (array $row): float => round((float) $row['litres'], 3), $trend), JSON_UNESCAPED_UNICODE) ?>
    },
    incomeExpense: {
        labels: [<?= json_encode(lang('DFMS.dashboard.income'), JSON_UNESCAPED_UNICODE) ?>, <?= json_encode(lang('DFMS.dashboard.expense'), JSON_UNESCAPED_UNICODE) ?>],
        values: [<?= json_encode(round((float) ($summary['income_month'] ?? 0), 2)) ?>, <?= json_encode(round((float) ($summary['expense_month'] ?? 0), 2)) ?>]
    },
    labels: {
        litres: <?= json_encode(lang('DFMS.dashboard.litres'), JSON_UNESCAPED_UNICODE) ?>
    }
};
</script>
<?php endif; ?>
