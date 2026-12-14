<?php

declare(strict_types=1);

namespace App\Controllers;

use Config\License;

class ActivationController extends BaseController
{
    public function index()
    {
        $license = service('licenseService');
        $status  = $license->status();

        if ($status['status'] === 'Active') {
            $target = session()->get('license_redirect_to');
            session()->remove('license_redirect_to');

            return redirect()->to(is_string($target) && str_starts_with($target, base_url())
                ? $target
                : site_url('dashboard'));
        }

        return view('license/activation', [
            'status'  => $status,
            'config'  => config(License::class),
            'error'   => session()->getFlashdata('error'),
            'success' => session()->getFlashdata('success'),
        ]);
    }

    public function activate()
    {
        $licenseKey = trim((string) $this->request->getPost('license_key'));
        if ($licenseKey === '') {
            return redirect()->back()->withInput()->with('error', 'License key is required.');
        }

        $result = service('licenseService')->activate($licenseKey);
        if (! ($result['ok'] ?? false)) {
            return redirect()->back()->withInput()->with('error', (string) ($result['message'] ?? 'License activation failed.'));
        }

        $target = session()->get('license_redirect_to');
        session()->remove('license_redirect_to');
        if (! is_string($target) || ! str_starts_with($target, base_url())) {
            $target = site_url('dashboard');
        }

        return redirect()->to($target)->with('success', 'License activated successfully.');
    }
}
