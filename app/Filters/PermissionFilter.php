<?php

declare(strict_types=1);

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

/**
 * Routes declare required permissions as filter arguments, e.g.
 * $routes->get('animals', 'Web\AnimalController::index', ['filter' => 'dfms.permission:animals.view']);
 */
class PermissionFilter implements FilterInterface
{
    /**
     * @param list<string>|null $arguments
     */
    public function before(RequestInterface $request, $arguments = null): ?ResponseInterface
    {
        if (! is_array($arguments) || $arguments === []) {
            return null;
        }

        try {
            $permissions = service('permissionService');

            foreach ($arguments as $argument) {
                foreach (explode(',', (string) $argument) as $permission) {
                    $permission = trim($permission);

                    if ($permission !== '' && ! $permissions->can($permission)) {
                        return $this->deny($request, $permission);
                    }
                }
            }
        } catch (Throwable $e) {
            log_message('error', 'PermissionFilter failure: {message}', ['message' => $e->getMessage()]);
        }

        return null;
    }

    protected function deny(RequestInterface $request, string $permission): ResponseInterface
    {
        if (str_starts_with((string) $request->getUri()->getPath(), '/api/')) {
            return service('response')->setStatusCode(403)->setJSON([
                'success' => false,
                'message' => lang('DFMS.forbidden'),
                'errors'  => ['permission' => $permission],
                'data'    => [],
                'meta'    => null,
            ]);
        }

        return redirect()->to(site_url('dashboard'))->with('error', lang('DFMS.forbidden'));
    }

    /**
     * @param list<string>|null $arguments
     */
    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null): void
    {
        // Nothing to do.
    }
}
