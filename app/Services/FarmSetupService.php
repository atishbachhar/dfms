<?php

declare(strict_types=1);

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use Config\Regional;
use DateTimeImmutable;
use DateTimeZone;
use DomainException;
use Throwable;

/**
 * Creates and edits farms. A new farm is made ready to use in one
 * transaction: default settings, chart of accounts with cash and bank,
 * the current fiscal year with monthly periods, stock and feed categories,
 * and access for the user who created it.
 */
class FarmSetupService
{
    public const STATUSES = ['active', 'inactive'];

    /** Settings a new farm starts with (same shape as the demo farm). */
    public const DEFAULT_SETTINGS = [
        'milk' => [
            'sessions'     => ['morning', 'evening'],
            'default_unit' => 'litre',
        ],
        'animals' => [
            'weaning_days'    => 60,
            'gestation_days'  => 283,
            'heat_cycle_days' => 21,
        ],
        'inventory' => [
            'valuation'      => 'fifo',
            'expiry_warning' => 30,
        ],
        'sales' => [
            'invoice_prefix' => 'INV',
            'tax_percent'    => 0,
        ],
        'notifications' => [
            'vaccination_due_days' => 7,
            'low_stock_alerts'     => true,
            'daily_digest'         => true,
        ],
        'ui' => [
            'date_format' => 'd M Y',
            'per_page'    => 25,
        ],
    ];

    /** Account groups: name => nature. The one chart of accounts (also used by InitialSetupSeeder). */
    public const GROUPS = [
        'Assets'             => 'asset',
        'Liabilities'        => 'liability',
        'Equity'             => 'equity',
        'Income'             => 'income',
        'Cost of Sales'      => 'cost_of_sales',
        'Operating Expenses' => 'expense',
    ];

    /** [code, name, group, type, control account] — codes the services rely on. */
    public const ACCOUNTS = [
        ['1000', 'Cash in Hand', 'Assets', 'asset', 1],
        ['1010', 'Bank Account', 'Assets', 'asset', 1],
        ['1100', 'Accounts Receivable', 'Assets', 'asset', 1],
        ['1200', 'Inventory', 'Assets', 'asset', 1],
        ['1300', 'Livestock', 'Assets', 'asset', 0],
        ['1400', 'Input Tax Credit', 'Assets', 'asset', 1],
        ['1500', 'Farm Equipment', 'Assets', 'asset', 0],
        ['2000', 'Accounts Payable', 'Liabilities', 'liability', 1],
        ['2100', 'Customer Advances', 'Liabilities', 'liability', 0],
        ['2200', 'Tax Payable', 'Liabilities', 'liability', 1],
        ['3000', 'Owner Equity', 'Equity', 'equity', 0],
        ['4000', 'Milk Sales', 'Income', 'income', 0],
        ['4100', 'Animal Sales', 'Income', 'income', 0],
        ['4200', 'Other Income', 'Income', 'income', 0],
        ['5000', 'Cost of Goods Sold', 'Cost of Sales', 'cost_of_sales', 0],
        ['6000', 'Feed Expense', 'Operating Expenses', 'expense', 0],
        ['6100', 'Veterinary Expense', 'Operating Expenses', 'expense', 0],
        ['6200', 'Salaries and Wages', 'Operating Expenses', 'expense', 0],
        ['6300', 'Utilities', 'Operating Expenses', 'expense', 0],
        ['6400', 'Transport', 'Operating Expenses', 'expense', 0],
        ['6500', 'Repairs and Maintenance', 'Operating Expenses', 'expense', 0],
        ['6600', 'Other Expenses', 'Operating Expenses', 'expense', 0],
    ];

    private const FEED_CATEGORIES      = ['Concentrate', 'Roughage', 'Mineral'];
    private const INVENTORY_CATEGORIES = ['Medicines', 'Consumables', 'Equipment', 'Feed'];

    /** Editable farm columns. */
    private const FIELDS = ['farm_code', 'name', 'legal_name', 'phone', 'email', 'address', 'city', 'state', 'country', 'postal_code', 'timezone', 'currency', 'locale'];

    protected BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Create a farm and everything it needs, and give the creator access.
     *
     * @param array<string, mixed> $data farm fields + fiscal_start_month (1-12)
     */
    public function create(int $userId, array $data): int
    {
        $farm       = $this->clean($data);
        $startMonth = (int) ($data['fiscal_start_month'] ?? 4);

        if ($startMonth < 1 || $startMonth > 12) {
            throw new DomainException(lang('DFMS.farm.error.fiscal_month'));
        }

        $roleId = $this->creatorRole($userId);

        $this->db->transException(true)->transStart();

        try {
            $now = gmdate('Y-m-d H:i:s');

            if ($this->db->table('farms')->where('farm_code', $farm['farm_code'])->countAllResults() > 0) {
                throw new DomainException(lang('DFMS.farm.error.code_taken'));
            }

            $this->db->table('farms')->insert($farm + ['status' => 'active', 'created_at' => $now, 'updated_at' => $now]);
            $farmId = (int) $this->db->insertID();

            $this->db->table('farm_settings')->insert([
                'farm_id'       => $farmId,
                'settings_json' => json_encode(self::DEFAULT_SETTINGS + ['finance' => ['fiscal_start_month' => $startMonth]], JSON_THROW_ON_ERROR),
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);

            $this->chartOfAccounts($farmId, $now);
            $this->fiscalYear($farmId, $startMonth, $farm['timezone'], $now);

            foreach (self::FEED_CATEGORIES as $name) {
                $this->db->table('feed_categories')->insert(['farm_id' => $farmId, 'name' => $name, 'created_at' => $now, 'updated_at' => $now]);
            }

            foreach (self::INVENTORY_CATEGORIES as $name) {
                $this->db->table('inventory_categories')->insert(['farm_id' => $farmId, 'name' => $name, 'created_at' => $now, 'updated_at' => $now]);
            }

            $this->db->table('farm_user_access')->insert([
                'farm_id'    => $farmId,
                'user_id'    => $userId,
                'role_id'    => $roleId,
                'is_default' => 0,
                'status'     => 'active',
            ]);

            service('auditService')->log('create', 'farms', $farmId, null, $farm, $farmId, $userId);

            $this->db->transComplete();
        } catch (Throwable $e) {
            $this->db->transRollback();

            throw $e;
        } finally {
            $this->db->transException(false);
        }

        service('permissionService')->clearCache($userId);
        service('farmContext')->clearCache();

        return $farmId;
    }

    /**
     * @param array<string, mixed> $data farm fields + status
     */
    public function update(int $farmId, int $userId, array $data, ?int $activeFarmId): void
    {
        $before = $this->db->table('farms')->where('id', $farmId)->get()->getRowArray();

        if ($before === null) {
            throw new DomainException(lang('DFMS.farm.error.not_found'));
        }

        $farm   = $this->clean($data);
        $status = (string) ($data['status'] ?? $before['status']);

        if (! in_array($status, self::STATUSES, true)) {
            throw new DomainException(lang('DFMS.farm.error.status'));
        }

        if ($status === 'inactive' && $farmId === $activeFarmId) {
            throw new DomainException(lang('DFMS.farm.error.deactivate_active'));
        }

        if ($this->db->table('farms')->where('farm_code', $farm['farm_code'])->where('id !=', $farmId)->countAllResults() > 0) {
            throw new DomainException(lang('DFMS.farm.error.code_taken'));
        }

        $after = $farm + ['status' => $status];
        $this->db->table('farms')->where('id', $farmId)->update($after + ['updated_at' => gmdate('Y-m-d H:i:s')]);

        service('auditService')->log('update', 'farms', $farmId, array_intersect_key($before, $after), $after, $farmId, $userId);
        service('farmContext')->clearCache();
    }

    /**
     * Validate and normalise farm fields.
     *
     * @param array<string, mixed> $data
     *
     * @return array<string, string|null>
     */
    private function clean(array $data): array
    {
        $out = [];
        foreach (self::FIELDS as $field) {
            $value       = trim((string) ($data[$field] ?? ''));
            $out[$field] = $value === '' ? null : $value;
        }

        $out['farm_code'] = strtoupper((string) $out['farm_code']);

        if (! preg_match('/^[A-Z0-9][A-Z0-9-]{1,39}$/', $out['farm_code'])) {
            throw new DomainException(lang('DFMS.farm.error.code'));
        }

        if ($out['name'] === null || mb_strlen($out['name']) > 180) {
            throw new DomainException(lang('DFMS.farm.error.name'));
        }

        if ($out['country'] === null) {
            throw new DomainException(lang('DFMS.farm.error.country'));
        }

        if ($out['email'] !== null && filter_var($out['email'], FILTER_VALIDATE_EMAIL) === false) {
            throw new DomainException(lang('DFMS.farm.error.email'));
        }

        if (! in_array((string) $out['timezone'], DateTimeZone::listIdentifiers(), true)) {
            throw new DomainException(lang('DFMS.farm.error.timezone'));
        }

        $out['currency'] = strtoupper((string) $out['currency']);

        if (! Regional::isCurrency($out['currency'])) {
            throw new DomainException(lang('DFMS.farm.error.currency'));
        }

        if (! Regional::isLanguage($out['locale'])) {
            throw new DomainException(lang('DFMS.farm.error.locale'));
        }

        foreach (['legal_name' => 180, 'phone' => 30, 'email' => 190, 'city' => 100, 'state' => 100, 'country' => 100, 'postal_code' => 20, 'address' => 2000] as $field => $max) {
            if ($out[$field] !== null && mb_strlen($out[$field]) > $max) {
                throw new DomainException(lang('DFMS.farm.error.too_long', [lang('DFMS.farm.' . $field)]));
            }
        }

        return $out;
    }

    /**
     * The creator gets the same role they hold today (Super Administrator stays
     * Super Administrator); otherwise Farm Owner.
     */
    private function creatorRole(int $userId): int
    {
        $super = $this->db->table('farm_user_access fua')->select('fua.role_id')
            ->join('roles r', 'r.id = fua.role_id', 'inner')
            ->where('fua.user_id', $userId)->where('fua.status', 'active')->where('r.name', 'Super Administrator')
            ->get()->getRowArray();

        if ($super !== null) {
            return (int) $super['role_id'];
        }

        $owner = $this->db->table('roles')->where('name', 'Farm Owner')->get()->getRowArray();

        if ($owner === null) {
            throw new DomainException(lang('DFMS.farm.error.no_owner_role'));
        }

        return (int) $owner['id'];
    }

    private function chartOfAccounts(int $farmId, string $now): void
    {
        $groupIds = [];
        foreach (self::GROUPS as $name => $nature) {
            $row = $this->db->table('account_groups')->where('name', $name)->get()->getRowArray();

            if ($row === null) {
                $this->db->table('account_groups')->insert(['name' => $name, 'nature' => $nature]);
                $groupIds[$name] = (int) $this->db->insertID();
            } else {
                $groupIds[$name] = (int) $row['id'];
            }
        }

        $ids = [];
        foreach (self::ACCOUNTS as [$code, $name, $group, $type, $control]) {
            $this->db->table('accounts')->insert([
                'farm_id'            => $farmId,
                'account_code'       => $code,
                'name'               => $name,
                'group_id'           => $groupIds[$group],
                'account_type'       => $type,
                'is_control_account' => $control,
                'is_active'          => 1,
                'created_at'         => $now,
                'updated_at'         => $now,
            ]);
            $ids[$code] = (int) $this->db->insertID();
        }

        foreach ([['1000', 'Cash Counter'], ['1010', 'Operating Bank']] as [$code, $label]) {
            $this->db->table('cash_bank_accounts')->insert([
                'farm_id'    => $farmId,
                'account_id' => $ids[$code],
                'name'       => $label,
                'is_active'  => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    /**
     * The fiscal year containing today (in the farm's timezone), with 12 open monthly periods.
     */
    private function fiscalYear(int $farmId, int $startMonth, string $timezone, string $now): void
    {
        $today = new DateTimeImmutable('now', new DateTimeZone($timezone));
        $year  = (int) $today->format('Y');

        if ((int) $today->format('n') < $startMonth) {
            $year--;
        }

        $start = new DateTimeImmutable(sprintf('%04d-%02d-01', $year, $startMonth));
        $end   = $start->modify('+1 year -1 day');
        $name  = $startMonth === 1
            ? 'FY ' . $start->format('Y')
            : 'FY ' . $start->format('Y') . '-' . $end->format('y');

        $this->db->table('fiscal_years')->insert([
            'farm_id'    => $farmId,
            'name'       => $name,
            'start_date' => $start->format('Y-m-d'),
            'end_date'   => $end->format('Y-m-d'),
            'status'     => 'open',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $fiscalYearId = (int) $this->db->insertID();

        for ($month = 0; $month < 12; $month++) {
            $periodStart = $start->modify('+' . $month . ' months');

            $this->db->table('accounting_periods')->insert([
                'farm_id'        => $farmId,
                'fiscal_year_id' => $fiscalYearId,
                'period_name'    => $periodStart->format('M Y'),
                'start_date'     => $periodStart->format('Y-m-d'),
                'end_date'       => $periodStart->modify('+1 month -1 day')->format('Y-m-d'),
                'status'         => 'open',
                'created_at'     => $now,
                'updated_at'     => $now,
            ]);
        }
    }
}
