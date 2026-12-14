<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\UserService;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use DomainException;

/**
 * Add and edit users, their farm access and roles, status and password.
 */
class UserAdminController extends BaseController
{
    public function form(?int $id = null): string
    {
        $me = (int) $this->auth()->id();

        if ($id === null) {
            $this->requirePermission('users.create');
            $detail = null;
        } else {
            $this->requireAny(['users.view', 'users.edit', 'users.disable']);

            try {
                $detail = $this->users()->user($me, $id);
            } catch (DomainException) {
                throw PageNotFoundException::forPageNotFound();
            }
        }

        $title = $detail === null ? lang('DFMS.admin.add_user') : lang('DFMS.admin.edit_user') . ' · ' . $detail['user']['name'];

        return $this->render('admin/user_form', [
            'detail'      => $detail,
            'farms'       => $this->users()->grantableFarms($me),
            'roles'       => $this->users()->assignableRoles($me),
            'isSelf'      => $id === $me,
            'canEdit'     => $id === null || $this->permissions()->can('users.edit'),
            'canDisable'  => $this->permissions()->can('users.disable'),
            'activeFarm'  => $this->farmId(),
        ], $title, [
            ['label' => lang('DFMS.nav.dashboard'), 'url' => site_url('dashboard')],
            ['label' => lang('DFMS.nav.users'), 'url' => site_url('admin/users')],
            ['label' => $title],
        ]);
    }

    public function save(?int $id = null): RedirectResponse
    {
        $me    = (int) $this->auth()->id();
        $savedId = $id ?? 0;

        if ($id === null) {
            $this->requirePermission('users.create');
        } else {
            $this->requireAny(['users.edit', 'users.disable']);
        }

        $canEdit = $id === null || $this->permissions()->can('users.edit');
        $access  = [];
        foreach ((array) ($this->request->getPost('access') ?? []) as $farmId => $row) {
            if (is_array($row)) {
                $access[] = [
                    'farm_id'    => (int) $farmId,
                    'enabled'    => ! empty($row['enabled']),
                    'role_id'    => (int) ($row['role_id'] ?? 0),
                    'is_default' => (string) $this->request->getPost('default_farm') === (string) $farmId,
                ];
            }
        }

        $ok = $this->attempt(function () use ($id, $me, $canEdit, $access, &$savedId): void {
            if ($id === null) {
                $savedId = $this->users()->create($me, [
                    'name'             => $this->request->getPost('name'),
                    'email'            => $this->request->getPost('email'),
                    'phone'            => $this->request->getPost('phone'),
                    'password'         => (string) $this->request->getPost('password'),
                    'password_confirm' => (string) $this->request->getPost('password_confirm'),
                ], $access);

                return;
            }

            $current = $this->users()->user($me, $id)['user'];

            // users.disable alone may only change the status.
            $data = $canEdit ? [
                'name'  => $this->request->getPost('name'),
                'email' => $this->request->getPost('email'),
                'phone' => $this->request->getPost('phone'),
            ] : ['name' => $current['name'], 'email' => $current['email'], 'phone' => $current['phone']];

            $data['status'] = $this->request->getPost('status') ?? $current['status'];

            $this->users()->update($me, $id, $data, $canEdit && $id !== $me ? $access : null, $this->permissions()->can('users.disable'));
        }, lang($id === null ? 'DFMS.user.created' : 'DFMS.user.updated'), 'User save');

        return $ok
            ? redirect()->to(site_url('admin/users/' . $savedId))
            : redirect()->back()->withInput();
    }

    public function password(int $id): RedirectResponse
    {
        $this->requirePermission('users.edit');

        $this->attempt(
            fn () => $this->users()->setPassword((int) $this->auth()->id(), $id, (string) $this->request->getPost('new_password'), (string) $this->request->getPost('new_password_confirm')),
            lang('DFMS.user.password_changed'),
            'User password',
        );

        return redirect()->to(site_url('admin/users/' . $id));
    }

    /**
     * @param list<string> $permissions
     */
    private function requireAny(array $permissions): void
    {
        if (! $this->permissions()->canAny($permissions)) {
            $this->requirePermission($permissions[0]);
        }
    }

    private function users(): UserService
    {
        return service('userService');
    }
}
