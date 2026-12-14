<?php

declare(strict_types=1);

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class LicenseFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if ($request instanceof IncomingRequest && $request->isCLI()) {
            return null;
        }

        if (service('licenseService')->canAccess()) {
            return null;
        }

        $path     = trim((string) $request->getUri()->getPath(), '/');
        $basePath = trim((string) parse_url(base_url(), PHP_URL_PATH), '/');
        if ($basePath !== '' && ($path === $basePath || str_starts_with($path, $basePath . '/'))) {
            $path = ltrim(substr($path, strlen($basePath)), '/');
        }

        if ($path === 'api/v1' || str_starts_with($path, 'api/v1/')) {
            return service('response')->setStatusCode(402)->setJSON([
                'success' => false,
                'message' => 'A valid DFMS license is required.',
                'errors'  => [],
                'data'    => ['activation_url' => site_url('activate')],
                'meta'    => null,
            ]);
        }

        session()->set('license_redirect_to', current_url());

        return redirect()->to(site_url('activate'))->with('error', 'A valid DFMS license is required.');
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return $response;
    }
}
