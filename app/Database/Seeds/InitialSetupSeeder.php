<?php

declare(strict_types=1);

namespace App\Database\Seeds;

use App\Services\FarmSetupService;
use CodeIgniter\Database\Seeder;
use DateTimeImmutable;
use DateTimeZone;
use Throwable;

/**
 * Creates a ready-to-use farm with demo masters, users and chart of accounts.
 *
 * The seeder is idempotent: existing rows are updated or skipped by natural
 * keys, so it is safe to run after RolePermissionSeeder on every environment.
 */
class InitialSetupSeeder extends Seeder
{
    private const DEMO_PASSWORD = 'Demo@12345';

    private string $now;

    public function run(): void
    {
        $this->now = gmdate('Y-m-d H:i:s');

        $farmId = $this->seedFarm();
        $roleIds = $this->roleIds();

        $this->seedUsers($farmId, $roleIds);
        $this->seedChartOfAccounts($farmId);
        $this->seedMasters($farmId);
        $this->seedAnimals($farmId);
        $this->seedSystemSettings();

        log_message('info', 'InitialSetupSeeder completed for farm {farmId}', ['farmId' => $farmId]);
    }

    private function seedFarm(): int
    {
        $existing = $this->db->table('farms')->where('farm_code', 'FRM-001')->get()->getRowArray();

        $payload = [
            'farm_code'   => 'FRM-001',
            'name'        => 'Green Valley Dairy',
            'legal_name'  => 'Green Valley Dairy LLP',
            'phone'       => '+91 90000 00001',
            'email'       => 'farm@dfms.test',
            'address'     => 'Survey 42, Village Khed, Taluka Shirur',
            'city'        => 'Pune',
            'state'       => 'Maharashtra',
            'country'     => 'India',
            'postal_code' => '412208',
            'timezone'    => 'Asia/Kolkata',
            'currency'    => 'INR',
            'locale'      => 'en',
            'status'      => 'active',
            'updated_at'  => $this->now,
        ];

        if ($existing === null) {
            $payload['created_at'] = $this->now;
            $this->db->table('farms')->insert($payload);

            $farmId = (int) $this->db->insertID();
        } else {
            $farmId = (int) $existing['id'];
            $this->db->table('farms')->where('id', $farmId)->update($payload);
        }

        $settings = [
            'milk' => [
                'sessions'              => ['morning', 'evening'],
                'default_unit'          => 'litre',
                'collection_tolerance'  => 2.0,
                'fat_rate_multiplier'   => 7.5,
                'snf_rate_multiplier'   => 2.5,
            ],
            'animals' => [
                'code_prefix'     => 'GV',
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
                'terms'          => 'Payment due within 15 days.',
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

        $settingsRow = $this->db->table('farm_settings')->where('farm_id', $farmId)->get()->getRowArray();

        if ($settingsRow === null) {
            $this->db->table('farm_settings')->insert([
                'farm_id'       => $farmId,
                'settings_json' => json_encode($settings, JSON_THROW_ON_ERROR),
                'created_at'    => $this->now,
                'updated_at'    => $this->now,
            ]);
        }

        return $farmId;
    }

    /**
     * @return array<string, int>
     */
    private function roleIds(): array
    {
        $roles = [];
        foreach ($this->db->table('roles')->get()->getResultArray() as $row) {
            $roles[(string) $row['name']] = (int) $row['id'];
        }

        return $roles;
    }

    /**
     * @param array<string, int> $roleIds
     */
    private function seedUsers(int $farmId, array $roleIds): void
    {
        $users = [
            ['Administrator', 'admin@dfms.test', 'Super Administrator', 1],
            ['Farm Owner', 'owner@dfms.test', 'Farm Owner', 0],
            ['Farm Manager', 'manager@dfms.test', 'Farm Manager', 0],
            ['Veterinarian', 'vet@dfms.test', 'Veterinarian', 0],
            ['Milk Operator', 'operator@dfms.test', 'Milk Operator', 0],
            ['Accountant', 'accountant@dfms.test', 'Accountant', 0],
        ];

        foreach ($users as [$name, $email, $roleName, $isDefault]) {
            $row = $this->db->table('users')->where('email', $email)->get()->getRowArray();

            if ($row === null) {
                $this->db->table('users')->insert([
                    'name'          => $name,
                    'email'         => $email,
                    'password_hash' => password_hash(self::DEMO_PASSWORD, PASSWORD_DEFAULT),
                    'status'        => 'active',
                    'created_at'    => $this->now,
                    'updated_at'    => $this->now,
                ]);
                $userId = (int) $this->db->insertID();
            } else {
                $userId = (int) $row['id'];
            }

            if (! isset($roleIds[$roleName])) {
                continue;
            }

            $access = $this->db->table('farm_user_access')
                ->where('farm_id', $farmId)
                ->where('user_id', $userId)
                ->get()->getRowArray();

            if ($access === null) {
                $this->db->table('farm_user_access')->insert([
                    'farm_id'    => $farmId,
                    'user_id'    => $userId,
                    'role_id'    => $roleIds[$roleName],
                    'is_default' => $isDefault,
                    'status'     => 'active',
                ]);
            }
        }
    }

    private function seedChartOfAccounts(int $farmId): void
    {
        // Same chart as every new farm gets (FarmSetupService).
        $groupIds = [];
        foreach (FarmSetupService::GROUPS as $name => $nature) {
            $row = $this->db->table('account_groups')->where('name', $name)->get()->getRowArray();

            if ($row === null) {
                $this->db->table('account_groups')->insert([
                    'name'   => $name,
                    'nature' => $nature,
                ]);
                $groupIds[$name] = (int) $this->db->insertID();
            } else {
                $groupIds[$name] = (int) $row['id'];
            }
        }

        foreach (FarmSetupService::ACCOUNTS as [$code, $name, $group, $type, $control]) {
            $exists = $this->db->table('accounts')
                ->where('farm_id', $farmId)
                ->where('account_code', $code)
                ->countAllResults();

            if ($exists === 0 && isset($groupIds[$group])) {
                $this->db->table('accounts')->insert([
                    'farm_id'            => $farmId,
                    'account_code'       => $code,
                    'name'               => $name,
                    'group_id'           => $groupIds[$group],
                    'account_type'       => $type,
                    'is_control_account' => $control,
                    'is_active'          => 1,
                    'created_at'         => $this->now,
                    'updated_at'         => $this->now,
                ]);
            }
        }

        $cash = $this->db->table('accounts')->where(['farm_id' => $farmId, 'account_code' => '1000'])->get()->getRowArray();
        $bank = $this->db->table('accounts')->where(['farm_id' => $farmId, 'account_code' => '1010'])->get()->getRowArray();

        foreach ([[$cash, 'Cash Counter', null, null], [$bank, 'Operating Bank', 'XXXX XXXX 4421', 'State Bank']] as [$account, $label, $masked, $bankName]) {
            if ($account === null) {
                continue;
            }

            $exists = $this->db->table('cash_bank_accounts')
                ->where('farm_id', $farmId)
                ->where('name', $label)
                ->countAllResults();

            if ($exists === 0) {
                $this->db->table('cash_bank_accounts')->insert([
                    'farm_id'               => $farmId,
                    'account_id'            => (int) $account['id'],
                    'name'                  => $label,
                    'account_number_masked' => $masked,
                    'bank_name'             => $bankName,
                    'is_active'             => 1,
                    'created_at'            => $this->now,
                    'updated_at'            => $this->now,
                ]);
            }
        }

        $today = new DateTimeImmutable('now', new DateTimeZone('Asia/Kolkata'));
        $year  = (int) $today->format('Y');
        $start = $today->format('m') >= '04'
            ? new DateTimeImmutable($year . '-04-01')
            : new DateTimeImmutable(($year - 1) . '-04-01');
        $end = $start->modify('+1 year -1 day');

        $fyName = 'FY ' . $start->format('Y') . '-' . substr((string) ((int) $start->format('Y') + 1), 2);

        $fy = $this->db->table('fiscal_years')
            ->where('farm_id', $farmId)
            ->where('name', $fyName)
            ->get()->getRowArray();

        if ($fy === null) {
            $this->db->table('fiscal_years')->insert([
                'farm_id'    => $farmId,
                'name'       => $fyName,
                'start_date' => $start->format('Y-m-d'),
                'end_date'   => $end->format('Y-m-d'),
                'status'     => 'open',
                'created_at' => $this->now,
                'updated_at' => $this->now,
            ]);
            $fiscalYearId = (int) $this->db->insertID();
        } else {
            $fiscalYearId = (int) $fy['id'];
        }

        for ($month = 0; $month < 12; $month++) {
            $periodStart = $start->modify('+' . $month . ' months');
            $periodEnd   = $periodStart->modify('+1 month -1 day');
            $name        = $periodStart->format('M Y');

            $exists = $this->db->table('accounting_periods')
                ->where('farm_id', $farmId)
                ->where('start_date', $periodStart->format('Y-m-d'))
                ->countAllResults();

            if ($exists === 0) {
                $this->db->table('accounting_periods')->insert([
                    'farm_id'        => $farmId,
                    'fiscal_year_id' => $fiscalYearId,
                    'period_name'    => $name,
                    'start_date'     => $periodStart->format('Y-m-d'),
                    'end_date'       => $periodEnd->format('Y-m-d'),
                    'status'         => 'open',
                    'created_at'     => $this->now,
                    'updated_at'     => $this->now,
                ]);
            }
        }
    }

    private function seedMasters(int $farmId): void
    {
        $breeds = [
            ['Holstein Friesian', 'cattle'], ['Jersey', 'cattle'], ['Sahiwal', 'cattle'],
            ['Gir', 'cattle'], ['Red Sindhi', 'cattle'], ['HF Crossbreed', 'cattle'],
            ['Murrah', 'buffalo'],
        ];
        foreach ($breeds as [$name, $species]) {
            if ($this->db->table('animal_breeds')->where('name', $name)->countAllResults() === 0) {
                $this->db->table('animal_breeds')->insert(['name' => $name, 'species' => $species, 'is_active' => 1]);
            }
        }

        foreach (['Calf', 'Heifer', 'Cow', 'Bull', 'Bullock'] as $name) {
            if ($this->db->table('animal_categories')->where('name', $name)->countAllResults() === 0) {
                $this->db->table('animal_categories')->insert(['name' => $name]);
            }
        }

        $breedIds    = array_column($this->db->table('animal_breeds')->get()->getResultArray(), 'id', 'name');
        $categoryIds = array_column($this->db->table('animal_categories')->get()->getResultArray(), 'id', 'name');

        $sheds = [
            ['SH-A', 'Milking Shed A', 60, 'milking'],
            ['SH-B', 'Milking Shed B', 40, 'milking'],
            ['SH-C', 'Dry and Heifer Shed', 35, 'housing'],
            ['SH-D', 'Calf Pen', 20, 'calf'],
        ];
        foreach ($sheds as [$code, $name, $capacity, $type]) {
            if ($this->db->table('sheds')->where(['farm_id' => $farmId, 'shed_code' => $code])->countAllResults() === 0) {
                $this->db->table('sheds')->insert([
                    'farm_id' => $farmId, 'shed_code' => $code, 'name' => $name,
                    'capacity' => $capacity, 'shed_type' => $type, 'status' => 'active',
                    'created_at' => $this->now, 'updated_at' => $this->now,
                ]);
            }
        }

        foreach ([['FMD', 'Foot and Mouth Disease', 180], ['HS', 'Haemorrhagic Septicaemia', 365], ['BQ', 'Black Quarter', 365], ['Brucellosis', 'Brucella abortus', 0]] as [$name, $manufacturer, $days]) {
            if ($this->db->table('vaccines')->where('name', $name)->countAllResults() === 0) {
                $this->db->table('vaccines')->insert([
                    'name' => $name, 'manufacturer' => $manufacturer,
                    'recommended_interval_days' => $days, 'is_active' => 1,
                ]);
            }
        }

        $feedCategories = ['Concentrate', 'Roughage', 'Mineral'];
        foreach ($feedCategories as $name) {
            if ($this->db->table('feed_categories')->where(['farm_id' => $farmId, 'name' => $name])->countAllResults() === 0) {
                $this->db->table('feed_categories')->insert(['farm_id' => $farmId, 'name' => $name, 'created_at' => $this->now, 'updated_at' => $this->now]);
            }
        }

        $feedCategoryIds = array_column($this->db->table('feed_categories')->where('farm_id', $farmId)->get()->getResultArray(), 'id', 'name');

        $feedProducts = [
            ['FEED-MZ', 'Maize Grain', 'Concentrate', 'kg', 22.00, 500],
            ['FEED-WB', 'Wheat Bran', 'Concentrate', 'kg', 18.00, 500],
            ['FEED-SM', 'Soybean Meal', 'Concentrate', 'kg', 42.00, 300],
            ['FEED-GF', 'Green Fodder', 'Roughage', 'kg', 4.00, 1000],
            ['FEED-MN', 'Mineral Mixture', 'Mineral', 'kg', 95.00, 50],
        ];
        foreach ($feedProducts as [$sku, $name, $category, $unit, $rate, $reorder]) {
            if ($this->db->table('feed_products')->where(['farm_id' => $farmId, 'sku' => $sku])->countAllResults() === 0) {
                $this->db->table('feed_products')->insert([
                    'farm_id' => $farmId, 'sku' => $sku, 'name' => $name,
                    'category_id' => $feedCategoryIds[$category] ?? 0, 'unit' => $unit,
                    'standard_rate' => $rate, 'reorder_level' => $reorder,
                    'created_at' => $this->now, 'updated_at' => $this->now,
                ]);
            }
        }

        $inventoryCategories = ['Medicines', 'Consumables', 'Equipment'];
        foreach ($inventoryCategories as $name) {
            if ($this->db->table('inventory_categories')->where(['farm_id' => $farmId, 'name' => $name])->countAllResults() === 0) {
                $this->db->table('inventory_categories')->insert(['farm_id' => $farmId, 'name' => $name, 'created_at' => $this->now, 'updated_at' => $this->now]);
            }
        }

        $inventoryCategoryIds = array_column($this->db->table('inventory_categories')->where('farm_id', $farmId)->get()->getResultArray(), 'id', 'name');

        $inventoryProducts = [
            ['INV-GLV', 'Milking Gloves', 'Consumables', 'box', 0, 450.00, 10],
            ['INV-SYR', 'Disposable Syringes', 'Consumables', 'box', 0, 320.00, 10],
            ['INV-IOD', 'Iodine Solution', 'Medicines', 'litre', 1, 650.00, 5],
            ['INV-LNR', 'Milking Liner', 'Equipment', 'piece', 0, 220.00, 20],
        ];
        foreach ($inventoryProducts as [$sku, $name, $category, $unit, $trackBatch, $cost, $reorder]) {
            if ($this->db->table('inventory_products')->where(['farm_id' => $farmId, 'sku' => $sku])->countAllResults() === 0) {
                $this->db->table('inventory_products')->insert([
                    'farm_id' => $farmId, 'sku' => $sku, 'name' => $name,
                    'category_id' => $inventoryCategoryIds[$category] ?? 0, 'unit' => $unit,
                    'track_batch' => $trackBatch, 'reorder_level' => $reorder, 'is_active' => 1,
                    'created_at' => $this->now, 'updated_at' => $this->now,
                ]);
            }
        }

        foreach ([['MED-OXY', 'Oxytetracycline 20%', 'ml'], ['MED-MLX', 'Meloxicam Injection', 'ml'], ['MED-CAL', 'Calcium Borogluconate', 'ml']] as [$sku, $name, $unit]) {
            if ($this->db->table('medicines')->where(['farm_id' => $farmId, 'sku' => $sku])->countAllResults() === 0) {
                $this->db->table('medicines')->insert([
                    'farm_id' => $farmId, 'sku' => $sku, 'name' => $name, 'unit' => $unit,
                    'reorder_level' => 5, 'is_active' => 1, 'created_at' => $this->now, 'updated_at' => $this->now,
                ]);
            }
        }

        if ($this->db->table('suppliers')->where(['farm_id' => $farmId, 'supplier_code' => 'SUP-001'])->countAllResults() === 0) {
            $this->db->table('suppliers')->insert([
                'farm_id' => $farmId, 'supplier_code' => 'SUP-001', 'name' => 'Agro Supplies Pune',
                'phone' => '+91 90000 00002', 'email' => 'sales@agrosupplies.test',
                'address' => 'Market Yard, Pune', 'tax_number' => '27ABCDE1234F1Z5',
                'status' => 'active', 'created_at' => $this->now, 'updated_at' => $this->now,
            ]);
        }

        foreach ([['CUS-001', 'City Dairy Retail', '+91 90000 00003'], ['CUS-002', 'Sunrise Cafe', '+91 90000 00004'], ['CUS-003', 'Walk-in Customer', null]] as [$code, $name, $phone]) {
            if ($this->db->table('customers')->where(['farm_id' => $farmId, 'customer_code' => $code])->countAllResults() === 0) {
                $this->db->table('customers')->insert([
                    'farm_id' => $farmId, 'customer_code' => $code, 'name' => $name, 'phone' => $phone,
                    'credit_limit' => 25000, 'opening_balance' => 0, 'status' => 'active',
                    'created_at' => $this->now, 'updated_at' => $this->now,
                ]);
            }
        }

        foreach ([['Cow Milk', 'litre', 45.00], ['Buffalo Milk', 'litre', 60.00], ['Curd', 'kg', 90.00]] as [$name, $unit, $rate]) {
            if ($this->db->table('milk_products')->where(['farm_id' => $farmId, 'name' => $name])->countAllResults() === 0) {
                $this->db->table('milk_products')->insert([
                    'farm_id' => $farmId, 'name' => $name, 'unit' => $unit,
                    'default_rate' => $rate, 'is_active' => 1,
                    'created_at' => $this->now, 'updated_at' => $this->now,
                ]);
            }
        }

        if ($this->db->table('delivery_routes')->where(['farm_id' => $farmId, 'route_code' => 'RT-01'])->countAllResults() === 0) {
            $this->db->table('delivery_routes')->insert([
                'farm_id' => $farmId, 'name' => 'City Morning Route', 'route_code' => 'RT-01',
                'is_active' => 1, 'created_at' => $this->now, 'updated_at' => $this->now,
            ]);
        }

        foreach ([['EMP-001', 'Ramesh Patil', 'Farm Supervisor', 28000], ['EMP-002', 'Suman Devi', 'Milking Operator', 18000]] as [$code, $name, $designation, $salary]) {
            if ($this->db->table('employees')->where(['farm_id' => $farmId, 'employee_code' => $code])->countAllResults() === 0) {
                $this->db->table('employees')->insert([
                    'farm_id' => $farmId, 'employee_code' => $code, 'name' => $name,
                    'designation' => $designation, 'joining_date' => '2024-04-01',
                    'employment_status' => 'active', 'salary_type' => 'monthly', 'basic_salary' => $salary,
                    'created_at' => $this->now, 'updated_at' => $this->now,
                ]);
            }
        }
    }

    private function seedAnimals(int $farmId): void
    {
        $breedIds    = array_column($this->db->table('animal_breeds')->where('is_active', 1)->get()->getResultArray(), 'id', 'name');
        $categoryIds = array_column($this->db->table('animal_categories')->get()->getResultArray(), 'id', 'name');
        $shed        = $this->db->table('sheds')->where(['farm_id' => $farmId, 'shed_code' => 'SH-A'])->get()->getRowArray();

        $animals = [
            ['GV-0001', 'Ganga', 'Holstein Friesian', 'Cow', 'female', '2019-06-12', 'lactating', 610.500],
            ['GV-0002', 'Lakshmi', 'Jersey', 'Cow', 'female', '2020-02-20', 'lactating', 430.000],
            ['GV-0003', 'Nandini', 'Gir', 'Cow', 'female', '2021-09-05', 'pregnant', 395.500],
            ['GV-0004', 'Kalu', 'Murrah', 'Bull', 'male', '2022-01-15', 'breeding_stock', 520.000],
            ['GV-0005', 'Chhoti', 'HF Crossbreed', 'Calf', 'female', '2025-08-10', 'calf', 95.000],
        ];

        $saved = [];
        foreach ($animals as [$code, $name, $breed, $category, $gender, $dob, $stage, $weight]) {
            $row = $this->db->table('animals')->where(['farm_id' => $farmId, 'animal_code' => $code])->get()->getRowArray();

            if ($row === null) {
                $this->db->table('animals')->insert([
                    'farm_id' => $farmId, 'animal_code' => $code, 'name' => $name,
                    'breed_id' => $breedIds[$breed] ?? 0, 'category_id' => $categoryIds[$category] ?? 0,
                    'gender' => $gender, 'date_of_birth' => $dob, 'current_weight' => $weight,
                    'status' => 'active', 'lifecycle_stage' => $stage,
                    'source' => 'born', 'notes' => 'Seeded demo animal.',
                    'created_at' => $this->now, 'updated_at' => $this->now,
                ]);
                $animalId = (int) $this->db->insertID();
            } else {
                $animalId = (int) $row['id'];
            }

            $saved[$code] = $animalId;

            if ($shed !== null && $this->db->table('animal_shed_assignments')->where(['animal_id' => $animalId, 'end_date' => null])->countAllResults() === 0) {
                $this->db->table('animal_shed_assignments')->insert([
                    'farm_id' => $farmId, 'animal_id' => $animalId, 'shed_id' => (int) $shed['id'],
                    'start_date' => '2026-01-01', 'created_at' => $this->now, 'updated_at' => $this->now,
                ]);
            }
        }

        // A few days of milk production so charts and dashboards are meaningful.
        $lactating = [$saved['GV-0001'] ?? null, $saved['GV-0002'] ?? null];
        for ($dayOffset = 6; $dayOffset >= 0; $dayOffset--) {
            $date = gmdate('Y-m-d', strtotime('-' . $dayOffset . ' days'));

            foreach ($lactating as $index => $animalId) {
                if ($animalId === null) {
                    continue;
                }

                foreach (['morning' => 11.5, 'evening' => 9.25] as $session => $base) {
                    $exists = $this->db->table('milk_productions')
                        ->where(['farm_id' => $farmId, 'animal_id' => $animalId, 'production_date' => $date, 'session' => $session])
                        ->countAllResults();

                    if ($exists === 0) {
                        $this->db->table('milk_productions')->insert([
                            'farm_id' => $farmId, 'animal_id' => $animalId,
                            'production_date' => $date, 'session' => $session,
                            'quantity_litre' => $base + ($index * 1.1) + (($dayOffset % 3) * 0.35),
                            'recorded_at' => $date . ' ' . ($session === 'morning' ? '07:30:00' : '17:30:00'),
                            'status' => 'approved', 'created_at' => $this->now, 'updated_at' => $this->now,
                        ]);
                    }
                }
            }
        }
    }

    private function seedSystemSettings(): void
    {
        $this->call(SystemSettingsSeeder::class);
    }
}
