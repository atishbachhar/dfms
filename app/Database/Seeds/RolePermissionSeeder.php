<?php

declare(strict_types=1);

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    /**
     * @var list<string>
     */
    private array $catalogue = [
        'dashboard.view',
        'farms.view', 'farms.create', 'farms.edit', 'farms.delete', 'farms.switch',
        'users.view', 'users.create', 'users.edit', 'users.disable',
        'roles.view', 'roles.manage',
        'animals.view', 'animals.create', 'animals.edit', 'animals.archive', 'animals.transfer', 'animals.sell', 'animals.death.record',
        'milk.view', 'milk.create', 'milk.edit', 'milk.approve', 'milk.collection.create', 'milk.collection.close', 'milk.quality.create',
        'health.view', 'health.create', 'health.edit', 'health.vaccination.create', 'health.reverse',
        'breeding.view', 'breeding.create', 'breeding.edit',
        'feed.view', 'feed.create', 'feed.manage',
        'inventory.view', 'inventory.manage', 'inventory.adjust', 'inventory.grn.post',
        'purchase.view', 'purchase.create', 'purchase.approve',
        'sales.view', 'sales.invoice.create', 'sales.invoice.approve', 'sales.payment.create', 'sales.discount.approve', 'sales.delivery.create',
        'finance.view', 'finance.account.manage', 'finance.journal.create', 'finance.journal.post', 'finance.journal.reverse', 'finance.period.close', 'finance.report.view',
        'employees.view', 'employees.manage', 'attendance.manage', 'payroll.process', 'payroll.approve',
        'reports.milk.view', 'reports.livestock.view', 'reports.health.view', 'reports.inventory.view', 'reports.finance.view', 'reports.export',
        'iot.view', 'iot.manage', 'iot.ingest',
        'settings.view', 'settings.manage', 'audit.view',
    ];

    /**
     * @var array<string, list<string>>
     */
    private array $roles = [
        'Super Administrator' => ['*'],
        'Farm Owner' => [
            'dashboard.view', 'farms.view', 'farms.switch', 'users.view',
            'animals.view', 'animals.create', 'animals.edit', 'animals.transfer', 'animals.sell', 'animals.death.record',
            'milk.view', 'milk.create', 'milk.approve',
            'health.view', 'health.create', 'health.reverse', 'breeding.view', 'breeding.create',
            'feed.view', 'feed.create', 'inventory.view', 'purchase.view', 'sales.view',
            'sales.invoice.create', 'sales.delivery.create', 'sales.payment.create', 'finance.view', 'finance.report.view',
            'employees.view', 'reports.milk.view', 'reports.livestock.view', 'reports.health.view',
            'reports.inventory.view', 'reports.finance.view', 'reports.export', 'iot.view',
        ],
        'Farm Manager' => [
            'dashboard.view', 'animals.view', 'animals.create', 'animals.edit', 'animals.transfer',
            'milk.view', 'milk.create', 'milk.approve', 'health.view', 'health.create',
            'breeding.view', 'breeding.create', 'feed.view', 'feed.create', 'inventory.view',
            'purchase.view', 'sales.view', 'sales.invoice.create', 'sales.delivery.create', 'employees.view',
            'reports.milk.view', 'reports.livestock.view',
        ],
        'Veterinarian' => [
            'animals.view', 'health.view', 'health.create', 'health.edit',
            'health.vaccination.create', 'health.reverse', 'breeding.view', 'breeding.create',
        ],
        'Milk Operator' => [
            'animals.view', 'milk.view', 'milk.create',
            'milk.collection.create', 'milk.quality.create',
        ],
        'Store Manager' => [
            'inventory.view', 'inventory.manage', 'inventory.adjust', 'inventory.grn.post',
            'purchase.view', 'purchase.create', 'feed.view', 'feed.create',
        ],
        'Accountant' => [
            'sales.view', 'sales.payment.create', 'finance.view', 'finance.account.manage',
            'finance.journal.create', 'finance.journal.post', 'finance.report.view',
            'reports.finance.view', 'reports.export',
        ],
        'Employee' => ['dashboard.view'],
    ];

    public function run(): void
    {
        $now = gmdate('Y-m-d H:i:s');

        // Permission catalogue (idempotent).
        $allKeys = array_merge($this->catalogue, ['*']);

        foreach ($allKeys as $key) {
            $exists = $this->db->table('permissions')->where('permission_key', $key)->countAllResults();

            if ($exists === 0) {
                $this->db->table('permissions')->insert([
                    'permission_key' => $key,
                    'module'         => $key === '*' ? 'system' : explode('.', $key)[0],
                    'description'    => $key === '*' ? 'Installation-wide super administrator access' : null,
                ]);
            }
        }

        $permissionIds = [];
        foreach ($this->db->table('permissions')->get()->getResultArray() as $row) {
            $permissionIds[$row['permission_key']] = (int) $row['id'];
        }

        foreach ($this->roles as $roleName => $permissions) {
            $role = $this->db->table('roles')->where('name', $roleName)->get()->getRowArray();

            if ($role === null) {
                $this->db->table('roles')->insert([
                    'name'        => $roleName,
                    'description' => $roleName . ' default role',
                ]);
                $roleId = (int) $this->db->insertID();
            } else {
                $roleId = (int) $role['id'];
            }

            foreach ($permissions as $permissionKey) {
                if (! isset($permissionIds[$permissionKey])) {
                    continue;
                }

                $exists = $this->db->table('role_permissions')
                    ->where('role_id', $roleId)
                    ->where('permission_id', $permissionIds[$permissionKey])
                    ->countAllResults();

                if ($exists === 0) {
                    $this->db->table('role_permissions')->insert([
                        'role_id'       => $roleId,
                        'permission_id' => $permissionIds[$permissionKey],
                    ]);
                }
            }
        }

        log_message('info', 'RolePermissionSeeder completed at {now}', ['now' => $now]);
    }
}
