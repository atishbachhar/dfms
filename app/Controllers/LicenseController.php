<?php

declare(strict_types=1);

namespace App\Controllers;

class LicenseController extends BaseController
{
    public function status(): string
    {
        $this->requirePermission('settings.manage');

        return $this->render('license/status', [
            'licenseStatus' => service('licenseService')->status(),
            'canManage'     => true,
        ], 'License status', 'License status');
    }

    public function recheck()
    {
        $this->requirePermission('settings.manage');
        $status = service('licenseService')->status();
        $type   = $status['status'] === 'Active' ? 'success' : 'error';

        return redirect()->to(site_url('license/status'))->with($type, 'License status: ' . $status['status']);
    }

    public function deactivate()
    {
        $this->requirePermission('settings.manage');
        $result = service('licenseService')->deactivate();
        if (! ($result['ok'] ?? false)) {
            return redirect()->back()->with('error', (string) ($result['message'] ?? 'License deactivation failed.'));
        }

        return redirect()->to(site_url('activate'))->with('success', (string) ($result['message'] ?? 'License deactivated.'));
    }
}
