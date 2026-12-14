<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\DashboardService;

class DashboardController extends BaseController
{
    public function index(): string
    {
        $this->requirePermission('dashboard.view');
        $farmId = $this->farmId();

        if ($farmId === null) {
            return $this->render('dashboard/no_farm', [], lang('DFMS.dashboard.title'), [
                ['label' => lang('DFMS.nav.dashboard')],
            ]);
        }

        $today   = date('Y-m-d');
        $service = service('dashboardService');
        $summary = $service instanceof DashboardService ? $service->summary($farmId, $today) : [];

        $alerts = db_connect()->table('iot_alerts')
            ->where('farm_id', $farmId)
            ->where('status', 'open')
            ->orderBy('triggered_at', 'DESC')
            ->limit(5)
            ->get()->getResultArray();

        return $this->render('dashboard/index', [
            'summary' => $summary,
            'alerts'  => $alerts,
        ], lang('DFMS.dashboard.title'), [
            ['label' => lang('DFMS.nav.dashboard'), 'url' => site_url('dashboard')],
            ['label' => lang('DFMS.nav.overview')],
        ]);
    }

    public function farmComparison(): string
    {
        $this->requirePermission('dashboard.view');
        $this->requirePermission('farms.view');

        $farms = $this->farms()->farms();
        $ids   = array_map(static fn (array $farm): int => (int) $farm['id'], $farms);
        $rows  = service('dashboardService')->farmComparison($ids, date('Y-m-d'));

        return $this->render('dashboard/farm_comparison', [
            'rows' => $rows,
            'farms' => $farms,
        ], lang('DFMS.dashboard.farm_comparison'), [
            ['label' => lang('DFMS.nav.dashboard'), 'url' => site_url('dashboard')],
            ['label' => lang('DFMS.dashboard.farm_comparison')],
        ]);
    }
}
