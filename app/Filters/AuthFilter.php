<?php

declare(strict_types=1);

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

class AuthFilter implements FilterInterface
{
    /**
     * @param list<string>|null $arguments
     */
    public function before(RequestInterface $request, $arguments = null): ?ResponseInterface
    {
        if ($request instanceof IncomingRequest && $request->isCLI()) {
            return null;
        }

        try {
            if (service('authService')->isLoggedIn()) {
                return null;
            }

            // API clients may authenticate with a signed bearer token.
            if (str_starts_with((string) $request->getUri()->getPath(), '/api/')) {
                $userId = service('tokenService')->userIdFromHeader($request->getHeaderLine('Authorization'));

                if ($userId !== null) {
                    service('permissionService')->setApiUserId($userId);

                    return null;
                }

                return service('response')->setStatusCode(401)->setJSON([
                    'success' => false,
                    'message' => lang('DFMS.unauthorized'),
                    'errors'  => [],
                    'data'    => [],
                    'meta'    => null,
                ]);
            }

            $session = service('session');
            $session->set('redirect_uri', (string) current_url());

            return redirect()->to(site_url('login'))->with('error', lang('DFMS.loginRequired'));
        } catch (Throwable $e) {
            log_message('error', 'AuthFilter failure: {message}', ['message' => $e->getMessage()]);
        }

        return null;
    }

    /**
     * @param list<string>|null $arguments
     */
    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null): void
    {
        // Nothing to do.
    }
}
