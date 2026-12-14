<?php

declare(strict_types=1);

namespace App\Controllers;

use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use DomainException;

class AdminController extends BaseController
{
    public function users(): string
    {
        $this->requirePermission('users.view');

        $rows = service('userService')->visibleUsers((int) $this->auth()->id());

        return $this->render('admin/users', [
            'rows'      => $rows,
            'canCreate' => $this->permissions()->can('users.create'),
            'canEdit'   => $this->permissions()->canAny(['users.edit', 'users.disable']),
            'me'        => (int) $this->auth()->id(),
        ], lang('DFMS.nav.users'), $this->adminBreadcrumb(lang('DFMS.nav.users')));
    }

    public function roles(): string
    {
        $this->requirePermission('roles.view');

        $rows = db_connect()->table('roles r')
            ->select('r.*, COUNT(rp.permission_id) AS permission_count')
            ->join('role_permissions rp', 'rp.role_id = r.id', 'left')
            ->groupBy('r.id')
            ->orderBy('r.name', 'ASC')
            ->get()->getResultArray();

        return $this->render('admin/roles', [
            'rows'      => $rows,
            'canManage' => $this->permissions()->can('roles.manage'),
            'locked'    => array_map('intval', array_column(db_connect()->table('role_permissions rp')->select('rp.role_id')
                ->join('permissions p', 'p.id = rp.permission_id', 'inner')->where('p.permission_key', '*')->get()->getResultArray(), 'role_id')),
        ], lang('DFMS.nav.roles_permissions'), $this->adminBreadcrumb(lang('DFMS.nav.roles_permissions')));
    }

    public function farmsList(): string
    {
        $this->requirePermission('farms.view');

        $rows = db_connect()->table('farms f')
            ->select('f.*, COUNT(DISTINCT a.id) AS animal_count, COUNT(DISTINCT fua.user_id) AS user_count')
            ->join('animals a', 'a.farm_id = f.id', 'left')
            ->join('farm_user_access fua', 'fua.farm_id = f.id AND fua.status = "active"', 'left')
            ->groupBy('f.id')
            ->orderBy('f.name', 'ASC')
            ->get()->getResultArray();

        return $this->render('admin/farms', [
            'rows'      => $rows,
            'canCreate' => $this->permissions()->can('farms.create'),
            'canEdit'   => $this->permissions()->can('farms.edit'),
        ], lang('DFMS.nav.farms'), $this->adminBreadcrumb(lang('DFMS.nav.farms')));
    }

    public function auditLogs(): string
    {
        $this->requirePermission('audit.view');

        $page    = max(1, (int) ($this->request->getGet('page') ?? 1));
        $perPage = 50;

        $builder = db_connect()->table('audit_logs al')
            ->select('al.*, u.name AS actor_name, f.name AS farm_name')
            ->join('users u', 'u.id = al.actor_user_id', 'left')
            ->join('farms f', 'f.id = al.farm_id', 'left');

        $farmId = $this->farmId();
        if ($farmId !== null) {
            $builder->where('al.farm_id', $farmId);
        }

        $total = (clone $builder)->countAllResults(false);
        $rows  = $builder->orderBy('al.created_at', 'DESC')
            ->limit($perPage, ($page - 1) * $perPage)
            ->get()->getResultArray();

        return $this->render('admin/audit_logs', [
            'rows' => $rows, 'total' => $total, 'page' => $page, 'perPage' => $perPage,
        ], lang('DFMS.nav.audit_logs'), $this->adminBreadcrumb(lang('DFMS.nav.audit_logs')));
    }

    // ---------------------------------------------------------------------
    // Roles
    // ---------------------------------------------------------------------

    public function roleForm(?int $id = null): string
    {
        $this->requirePermission($id === null ? 'roles.manage' : 'roles.view');

        $role = null;
        if ($id !== null) {
            try {
                $role = service('roleService')->role($id);
            } catch (DomainException) {
                throw PageNotFoundException::forPageNotFound();
            }
        }

        $title = $role === null ? lang('DFMS.admin.add_role') : lang('DFMS.admin.edit_role') . ' · ' . $role['name'];

        return $this->render('admin/role_form', [
            'role'      => $role,
            'modules'   => service('roleService')->permissionsByModule(),
            'canManage' => $this->permissions()->can('roles.manage') && ! ($role['locked'] ?? false),
        ], $title, [
            ['label' => lang('DFMS.nav.dashboard'), 'url' => site_url('dashboard')],
            ['label' => lang('DFMS.nav.roles_permissions'), 'url' => site_url('admin/roles')],
            ['label' => $title],
        ]);
    }

    public function roleSave(?int $id = null): RedirectResponse
    {
        $this->requirePermission('roles.manage');
        $savedId = 0;

        $ok = $this->attempt(function () use ($id, &$savedId): void {
            $savedId = service('roleService')->save(
                $id,
                (int) $this->auth()->id(),
                (string) $this->request->getPost('name'),
                (string) $this->request->getPost('description'),
                (array) ($this->request->getPost('permissions') ?? []),
            );
        }, lang($id === null ? 'DFMS.role.created' : 'DFMS.role.updated'), 'Role save');

        return $ok ? redirect()->to(site_url('admin/roles/' . $savedId)) : redirect()->back()->withInput();
    }

    public function roleDelete(int $id): RedirectResponse
    {
        $this->requirePermission('roles.manage');

        $ok = $this->attempt(fn () => service('roleService')->delete($id, (int) $this->auth()->id()), lang('DFMS.role.deleted'), 'Role delete');

        return redirect()->to(site_url($ok ? 'admin/roles' : 'admin/roles/' . $id));
    }

    // ---------------------------------------------------------------------
    // Farms
    // ---------------------------------------------------------------------

    public function farmForm(?int $id = null): string
    {
        $this->requirePermission($id === null ? 'farms.create' : 'farms.edit');

        $farm = null;
        if ($id !== null) {
            $farm = db_connect()->table('farms')->where('id', $id)->get()->getRowArray();

            if ($farm === null) {
                throw PageNotFoundException::forPageNotFound();
            }
        }

        $title = $farm === null ? lang('DFMS.admin.add_farm') : lang('DFMS.farm.edit') . ' · ' . $farm['name'];

        return $this->render('admin/farm_form', [
            'farm'      => $farm,
            'suggested' => $farm === null ? $this->nextFarmCode() : null,
            'active'    => $this->farmId(),
        ], $title, [
            ['label' => lang('DFMS.nav.dashboard'), 'url' => site_url('dashboard')],
            ['label' => lang('DFMS.nav.farms'), 'url' => site_url('admin/farms')],
            ['label' => $title],
        ]);
    }

    public function farmSave(?int $id = null): RedirectResponse
    {
        $this->requirePermission($id === null ? 'farms.create' : 'farms.edit');

        $data = [];
        foreach (['farm_code', 'name', 'legal_name', 'phone', 'email', 'address', 'city', 'state', 'country', 'postal_code', 'timezone', 'currency', 'locale', 'status', 'fiscal_start_month'] as $field) {
            $data[$field] = $this->request->getPost($field);
        }

        $ok = $this->attempt(function () use ($id, $data): void {
            $service = service('farmSetupService');

            if ($id === null) {
                $service->create((int) $this->auth()->id(), $data);
            } else {
                $service->update($id, (int) $this->auth()->id(), $data, $this->farmId());
            }
        }, lang($id === null ? 'DFMS.farm.created' : 'DFMS.message.updated'), 'Farm save');

        return $ok ? redirect()->to(site_url('admin/farms')) : redirect()->back()->withInput();
    }

    private function nextFarmCode(): string
    {
        $codes = array_column(db_connect()->table('farms')->select('farm_code')->like('farm_code', 'FRM-', 'after')->get()->getResultArray(), 'farm_code');
        $max   = 0;
        foreach ($codes as $code) {
            if (preg_match('/^FRM-(\d+)$/', (string) $code, $m)) {
                $max = max($max, (int) $m[1]);
            }
        }

        return sprintf('FRM-%03d', $max + 1);
    }

    /**
     * @return list<array{label: string, url?: string}>
     */
    private function adminBreadcrumb(string $label): array
    {
        return [
            ['label' => lang('DFMS.nav.dashboard'), 'url' => site_url('dashboard')],
            ['label' => lang('DFMS.nav.administration')],
            ['label' => $label],
        ];
    }
}
