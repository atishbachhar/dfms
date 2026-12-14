<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\AuditService;
use App\Services\AuthService;
use App\Services\FarmContextService;
use App\Services\PermissionService;
use CodeIgniter\Controller;
use CodeIgniter\HTTP\CLIRequest;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Shared controller behaviour for all web and API controllers.
 */
abstract class BaseController extends Controller
{
    protected $helpers = ['form', 'url', 'text', 'number', 'dfms'];

    protected ?AuthService $auth = null;
    protected ?FarmContextService $farmContext = null;
    protected ?PermissionService $permissions = null;
    protected ?AuditService $audit = null;

    /** @var array<string, mixed> */
    protected array $viewData = [];

    /**
     * @param CLIRequest|IncomingRequest $request
     */
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger): void
    {
        parent::initController($request, $response, $logger);

        try {
            $locale = service('session')->get('locale');

            // The user's choice for this session, otherwise the active farm's language.
            if (! \Config\Regional::isLanguage(is_string($locale) ? $locale : null)) {
                $locale = $this->farms()->farm()['locale'] ?? null;
            }

            if (\Config\Regional::isLanguage(is_string($locale) ? $locale : null)) {
                $this->request->setLocale($locale);
            }
        } catch (Throwable) {
            // Session may not be available during CLI/early requests.
        }
    }

    protected function auth(): AuthService
    {
        return $this->auth ??= service('authService');
    }

    protected function farms(): FarmContextService
    {
        return $this->farmContext ??= service('farmContext');
    }

    protected function permissions(): PermissionService
    {
        return $this->permissions ??= service('permissionService');
    }

    protected function audit(): AuditService
    {
        return $this->audit ??= service('auditService');
    }

    protected function farmId(): ?int
    {
        return $this->farms()->farmId();
    }

    /**
     * Render a module view inside the main admin layout.
     *
     * @param array<string, mixed>       $data
     * @param array<int, array<string, mixed>>|string $breadcrumb
     */
    protected function render(string $view, array $data = [], string $title = '', array|string $breadcrumb = ''): string
    {
        $flash = dfms_alert();

        $user         = $this->auth()->user();
        $activeFarm   = $this->farms()->farm();
        $notifications = service('notificationService')->unreadForUser((int) ($this->auth()->id() ?? 0), (int) ($this->farmId() ?? 0));
        $locale       = (string) (service('session')->get('locale') ?? ($activeFarm['locale'] ?? 'en'));

        $data = array_merge([
            'title'             => $title !== '' ? $title : lang('DFMS.app.name'),
            'breadcrumb'        => $breadcrumb,
            'pageActions'       => '',
            'user'              => $user,
            'currentUser'       => $user,
            'farm'              => $activeFarm,
            'activeFarm'        => $activeFarm,
            'farms'             => $this->farms()->farms(),
            'alert'             => $flash,
            'notifications'     => $notifications,
            'notificationCount' => count($notifications),
            'locale'            => \Config\Regional::isLanguage($locale) ? $locale : 'en',
            'can'               => fn (string $permission): bool => $this->permissions()->can($permission),
        ], $data, $this->viewData);

        return view('layouts/main', array_merge($data, ['content' => view($view, $data)]));
    }

    /**
     * Render an authentication view inside the minimal layout.
     *
     * @param array<string, mixed> $data
     */
    protected function renderAuth(string $view, array $data = [], string $title = ''): string
    {
        return view('layouts/auth', array_merge([
            'title' => $title !== '' ? $title : lang('DFMS.app.name'),
            'alert' => dfms_alert(),
            'locale' => (string) (service('session')->get('locale') ?? 'en'),
        ], $data, ['view' => view($view, $data)]));
    }

    /**
     * Consistent API success envelope from the blueprint.
     *
     * @param mixed                    $data
     * @param array<string, mixed>|null $meta
     */
    protected function success(mixed $data = [], string $message = '', ?array $meta = null, int $status = 200): ResponseInterface
    {
        return $this->response->setStatusCode($status)->setJSON([
            'success' => true,
            'message' => $message,
            'data'    => $data,
            'errors'  => [],
            'meta'    => $meta,
        ]);
    }

    /**
     * @param array<string, mixed>|list<string>|string $errors
     */
    protected function failure(string $message, array|string $errors = [], int $status = 400): ResponseInterface
    {
        if (is_string($errors)) {
            $errors = ['error' => $errors];
        }

        return $this->response->setStatusCode($status)->setJSON([
            'success' => false,
            'message' => $message,
            'data'    => [],
            'errors'  => $errors,
            'meta'    => null,
        ]);
    }

    /**
     * Standard paginated API response.
     *
     * @param list<mixed> $rows
     */
    protected function paginated(array $rows, int $page, int $perPage, int $total): ResponseInterface
    {
        return $this->success($rows, '', [
            'page'     => $page,
            'per_page' => $perPage,
            'total'    => $total,
        ]);
    }

    protected function requirePermission(string $permission): void
    {
        if (! $this->permissions()->can($permission)) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException(lang('DFMS.forbidden'));
        }
    }

    /**
     * Active farm id, or 404 when the user has no farm context.
     */
    protected function requireFarm(): int
    {
        $farmId = $this->farmId();

        if ($farmId === null) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException(lang('DFMS.farms.no_access'));
        }

        return $farmId;
    }

    /**
     * Run a domain write and turn business-rule failures into a flash message.
     * Returns true on success.
     */
    protected function attempt(callable $work, string $successMessage, string $logLabel): bool
    {
        try {
            $work();
            dfms_flash($successMessage, 'success');

            return true;
        } catch (\DomainException|\InvalidArgumentException $e) {
            dfms_flash($e->getMessage(), 'danger');
        } catch (Throwable $e) {
            log_message('error', $logLabel . ' failed: {message}', ['message' => $e->getMessage()]);
            dfms_flash(lang('DFMS.message.action_failed'), 'danger');
        }

        return false;
    }

    /**
     * Verify a client-supplied id against the active farm before any read or
     * write. Prevents cross-farm IDOR.
     */
    protected function assertFarm(int $farmId): bool
    {
        return $this->farms()->assertFarmAccess($farmId);
    }
}
