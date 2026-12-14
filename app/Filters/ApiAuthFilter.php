<?php

declare(strict_types=1);

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

/**
 * Token authentication for /api/v1 endpoints. Session-authenticated browsers
 * are also accepted so the admin UI can call the same endpoints.
 */
class ApiAuthFilter implements FilterInterface
{
    /**
     * @param list<string>|null $arguments
     */
    public function before(RequestInterface $request, $arguments = null): ?ResponseInterface
    {
        if (is_array($arguments) && in_array('anonymous', $arguments, true)) {
            return null;
        }

        try {
            if (service('authService')->isLoggedIn()) {
                return null;
            }

            $userId = service('tokenService')->userIdFromHeader($request->getHeaderLine('Authorization'));

            if ($userId !== null && db_connect()->table('users')->where(['id' => $userId, 'status' => 'active'])->countAllResults() > 0) {
                service('permissionService')->setApiUserId($userId);

                return null;
            }
        } catch (Throwable $e) {
            log_message('error', 'ApiAuthFilter failure: {message}', ['message' => $e->getMessage()]);
        }

        return service('response')->setStatusCode(401)->setJSON([
            'success' => false,
            'message' => lang('DFMS.unauthorized'),
            'errors'  => [],
            'data'    => [],
            'meta'    => null,
        ]);
    }

    /**
     * @param list<string>|null $arguments
     */
    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null): void
    {
        // Nothing to do.
    }
}
