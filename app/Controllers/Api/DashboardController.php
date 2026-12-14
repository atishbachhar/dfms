<?php

declare(strict_types=1);

namespace App\Controllers\Api;

class DashboardController extends BaseApiController
{
    public function index()
    {
        $farmId = $this->farmId();

        if ($farmId === null) {
            return $this->failure(lang('DFMS.farms.no_access'), [], 403);
        }

        if (! $this->can('dashboard.view')) {
            return $this->failure(lang('DFMS.forbidden'), [], 403);
        }

        return $this->success(service('dashboardService')->summary($farmId, date('Y-m-d')));
    }
}
