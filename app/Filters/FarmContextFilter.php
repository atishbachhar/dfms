<?php

declare(strict_types=1);

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class FarmContextFilter implements FilterInterface
{
    /**
     * @param list<string>|null $arguments
     */
    public function before(RequestInterface $request, $arguments = null): ?ResponseInterface
    {
        $farm = service('farmContext')->farm();

        if ($farm !== null) {
            return null;
        }

        if (str_starts_with((string) $request->getUri()->getPath(), '/api/')) {
            return service('response')->setStatusCode(403)->setJSON([
                'success' => false,
                'message' => lang('DFMS.noFarmAccess'),
                'errors'  => [],
                'data'    => [],
                'meta'    => null,
            ]);
        }

        return redirect()->to(site_url('farms'))->with('error', lang('DFMS.noFarmAccess'));
    }

    /**
     * @param list<string>|null $arguments
     */
    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null): void
    {
        // Nothing to do.
    }
}
