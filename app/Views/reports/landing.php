<div class="row g-3">
    <?php
    $cards = [
        ['label' => lang('DFMS.nav.report_milk'), 'url' => site_url('reports/milk'), 'icon' => 'bi-droplet-half'],
        ['label' => lang('DFMS.nav.report_livestock'), 'url' => site_url('reports/livestock'), 'icon' => 'bi-piggy-bank'],
        ['label' => lang('DFMS.nav.report_health'), 'url' => site_url('reports/health'), 'icon' => 'bi-heart-pulse'],
        ['label' => lang('DFMS.nav.report_feed'), 'url' => site_url('reports/feed'), 'icon' => 'bi-basket'],
        ['label' => lang('DFMS.nav.report_inventory'), 'url' => site_url('reports/inventory'), 'icon' => 'bi-box-seam'],
        ['label' => lang('DFMS.nav.report_sales'), 'url' => site_url('reports/sales'), 'icon' => 'bi-receipt'],
        ['label' => lang('DFMS.nav.report_finance'), 'url' => site_url('reports/finance'), 'icon' => 'bi-cash-stack'],
        ['label' => lang('DFMS.nav.report_payroll'), 'url' => site_url('reports/payroll'), 'icon' => 'bi-people'],
    ];
    ?>
    <?php foreach ($cards as $card): ?>
        <div class="col-12 col-sm-6 col-xl-3">
            <a class="dfms-kpi-card dfms-kpi-primary" href="<?= esc($card['url'], 'attr') ?>">
                <span class="dfms-kpi-icon"><i class="bi <?= esc($card['icon'], 'attr') ?>" aria-hidden="true"></i></span>
                <span class="dfms-kpi-body">
                    <span class="dfms-kpi-label"><?= esc(lang('DFMS.reports.title')) ?></span>
                    <strong class="dfms-kpi-value"><?= esc($card['label']) ?></strong>
                </span>
                <i class="bi bi-arrow-up-right dfms-kpi-arrow" aria-hidden="true"></i>
            </a>
        </div>
    <?php endforeach; ?>
</div>
