<?php

declare(strict_types=1);

namespace App\Database\Seeds;

use App\Services\FarmSetupService;
use CodeIgniter\Database\Seeder;
use RuntimeException;
use Throwable;

/**
 * Realistic, idempotent demo data for screenshots, demos and load checks.
 *
 * Run after InitialSetupSeeder:
 *   php spark db:seed DemoDataSeeder
 *
 * What it adds:
 *  - a second farm (Riverbend Dairy) to exercise tenant isolation
 *  - ~140 extra animals with shed assignments
 *  - 45 days of morning/evening milk production
 *  - demo customers, suppliers, employees and stock batches
 *  - a handful of posted journals
 *  - multi-role staff logins (manager, vet, milk, store, accounts)
 *
 * Every generated row carries a stable natural key or demo marker, so running
 * the seeder twice does not duplicate data. Milk history is replaced (only the
 * rows this seeder owns) so re-runs stay deterministic.
 */
class DemoDataSeeder extends Seeder
{
    private const DEMO_PASSWORD = 'Demo@12345';
    private const SECOND_FARM_CODE = 'FRM-002';
    private const MILK_NOTE = 'Seeded demo history';

    private string $now;

    /** @var list<string> */
    private array $cowNames = [
        'Ganga', 'Lakshmi', 'Nandini', 'Gauri', 'Radha', 'Sita', 'Kamla', 'Bindiya',
        'Sundari', 'Meera', 'Kaveri', 'Tulsi', 'Champa', 'Rani', 'Pooja', 'Shanti',
        'Bhavani', 'Durga', 'Gita', 'Indira', 'Jamuna', 'Krishna', 'Lalita', 'Malti',
        'Neelam', 'Pari', 'Rekha', 'Saraswati', 'Tara', 'Usha', 'Vandana', 'Yamuna',
        'Zara', 'Anjali', 'Basanti', 'Chandni', 'Damini', 'Esha', 'Falguni', 'Heena',
    ];

    /** @var list<string> */
    private array $bullNames = [
        'Kalu', 'Raja', 'Bahadur', 'Sheru', 'Mohan', 'Arjun', 'Veer', 'Sultan',
        'Tiger', 'Badal', 'Kishan', 'Rustam', 'Nagrajan', 'Prakash', 'Dara',
    ];

    public function run(): void
    {
        $this->now = gmdate('Y-m-d H:i:s');

        $farmId = $this->primaryFarmId();
        $adminId = $this->adminUserId();

        if ($adminId === 0) {
            throw new RuntimeException('DemoDataSeeder needs the admin@dfms.test user from InitialSetupSeeder.');
        }

        $secondFarmId = $this->ensureSecondFarm($adminId);

        $this->ensureSheds($farmId);
        $this->ensureAnimals($farmId, 140, 'GV-D');
        $this->seedMilkHistory($farmId, 45);

        $this->seedCustomers($farmId, 12, 'CUS-D');
        $this->seedSuppliers($farmId, 4, 'SUP-D');
        $this->seedEmployees($farmId, 8, 'EMP-D');
        $this->seedStockBatches($farmId);
        $this->seedJournals($farmId);

        $this->seedStaffLogins($farmId, $secondFarmId);

        if ($secondFarmId > 0) {
            $this->ensureSheds($secondFarmId);
            $this->ensureAnimals($secondFarmId, 30, 'RB-D');
            $this->seedMilkHistory($secondFarmId, 21);
            $this->seedCustomers($secondFarmId, 5, 'CUS-R');
        }

        log_message('info', 'DemoDataSeeder completed for farms {farmId} and {secondFarmId}', [
            'farmId'       => $farmId,
            'secondFarmId' => $secondFarmId,
        ]);
    }

    private function primaryFarmId(): int
    {
        $farm = $this->db->table('farms')->where('farm_code', 'FRM-001')->get()->getRowArray();

        if ($farm === null) {
            throw new RuntimeException('Run InitialSetupSeeder first: FRM-001 does not exist.');
        }

        return (int) $farm['id'];
    }

    private function adminUserId(): int
    {
        $user = $this->db->table('users')->where('email', 'admin@dfms.test')->get()->getRowArray();

        return $user === null ? 0 : (int) $user['id'];
    }

    /**
     * Create a second, independently seeded farm for isolation demos.
     */
    private function ensureSecondFarm(int $adminId): int
    {
        $existing = $this->db->table('farms')->where('farm_code', self::SECOND_FARM_CODE)->get()->getRowArray();

        if ($existing !== null) {
            return (int) $existing['id'];
        }

        try {
            /** @var FarmSetupService $setup */
            $setup = service('farmSetupService');

            return $setup->create($adminId, [
                'farm_code'         => self::SECOND_FARM_CODE,
                'name'              => 'Riverbend Dairy',
                'legal_name'        => 'Riverbend Dairy Pvt Ltd',
                'phone'             => '+91 90000 00002',
                'email'             => 'riverbend@dfms.test',
                'address'           => 'Plot 7, River Road, Taluka Haveli',
                'city'              => 'Pune',
                'state'             => 'Maharashtra',
                'country'           => 'India',
                'postal_code'       => '411045',
                'timezone'          => 'Asia/Kolkata',
                'currency'          => 'INR',
                'locale'            => 'en',
                'fiscal_start_month' => 4,
            ]);
        } catch (Throwable $e) {
            log_message('warning', 'DemoDataSeeder could not create FRM-002: {message}', ['message' => $e->getMessage()]);

            return 0;
        }
    }

    private function ensureSheds(int $farmId): void
    {
        $sheds = [
            ['SH-A', 'Milking Shed A', 80, 'milking'],
            ['SH-B', 'Milking Shed B', 60, 'milking'],
            ['SH-C', 'Dry and Heifer Shed', 50, 'housing'],
            ['SH-D', 'Calf Pen', 30, 'calf'],
        ];

        foreach ($sheds as [$code, $name, $capacity, $type]) {
            $exists = $this->db->table('sheds')
                ->where(['farm_id' => $farmId, 'shed_code' => $code])
                ->countAllResults();

            if ($exists === 0) {
                $this->db->table('sheds')->insert([
                    'farm_id'    => $farmId,
                    'shed_code'  => $code,
                    'name'       => $name,
                    'capacity'   => $capacity,
                    'shed_type'  => $type,
                    'status'     => 'active',
                    'created_at' => $this->now,
                    'updated_at' => $this->now,
                ]);
            }
        }
    }

    /**
     * Add a deterministic herd, skipping animals whose code already exists.
     */
    private function ensureAnimals(int $farmId, int $count, string $prefix): void
    {
        $breeds = array_column(
            $this->db->table('animal_breeds')->where('is_active', 1)->get()->getResultArray(),
            'id',
            'name',
        );
        $categories = array_column(
            $this->db->table('animal_categories')->get()->getResultArray(),
            'id',
            'name',
        );

        if ($breeds === [] || $categories === []) {
            throw new RuntimeException('Animal breeds and categories must be seeded before demo animals.');
        }

        $breedNames = array_keys($breeds);
        $sheds = array_column(
            $this->db->table('sheds')->where('farm_id', $farmId)->get()->getResultArray(),
            'id',
            'shed_code',
        );

        mt_srand(20261209 + $farmId);

        for ($i = 1; $i <= $count; $i++) {
            $code = sprintf('%s%03d', $prefix, $i);

            if ($this->db->table('animals')->where(['farm_id' => $farmId, 'animal_code' => $code])->countAllResults() > 0) {
                continue;
            }

            $roll = $i % 10;
            $isCalf = $roll === 8 || $roll === 9;
            $isBull = ! $isCalf && $roll === 7;
            $isHeifer = ! $isCalf && ! $isBull && $roll >= 4;

            if ($isCalf) {
                $category = 'Calf';
                $gender = $roll === 9 ? 'male' : 'female';
                $stage = 'calf';
                $ageDays = mt_rand(30, 300);
                $weight = mt_rand(45, 140) + mt_rand(0, 999) / 1000;
                $shedCode = 'SH-D';
            } elseif ($isBull) {
                $category = 'Bull';
                $gender = 'male';
                $stage = 'breeding_stock';
                $ageDays = mt_rand(900, 2400);
                $weight = mt_rand(420, 700) + mt_rand(0, 999) / 1000;
                $shedCode = 'SH-C';
            } elseif ($isHeifer) {
                $category = 'Heifer';
                $gender = 'female';
                $stage = 'heifer';
                $ageDays = mt_rand(400, 800);
                $weight = mt_rand(220, 380) + mt_rand(0, 999) / 1000;
                $shedCode = 'SH-C';
            } else {
                $category = 'Cow';
                $gender = 'female';
                $stage = $roll === 0 ? 'dry' : ($roll === 1 ? 'pregnant' : 'lactating');
                $ageDays = mt_rand(900, 2600);
                $weight = mt_rand(360, 620) + mt_rand(0, 999) / 1000;
                $shedCode = $roll % 2 === 0 ? 'SH-A' : 'SH-B';
            }

            $dob = gmdate('Y-m-d', strtotime('-' . $ageDays . ' days'));
            $name = $isBull
                ? $this->bullNames[$i % count($this->bullNames)]
                : $this->cowNames[$i % count($this->cowNames)] . ' ' . $i;

            $breed = $breedNames[$i % count($breedNames)];

            $this->db->table('animals')->insert([
                'farm_id'           => $farmId,
                'animal_code'       => $code,
                'rfid_tag'          => 'RFID-' . $farmId . '-' . str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                'name'              => $name,
                'breed_id'          => (int) $breeds[$breed],
                'category_id'       => (int) ($categories[$category] ?? 0),
                'gender'            => $gender,
                'date_of_birth'     => $dob,
                'color'             => ['Black', 'Brown', 'White', 'Grey', 'Spotted'][$i % 5],
                'source'            => $i % 11 === 0 ? 'purchased' : 'born',
                'purchase_date'     => $i % 11 === 0 ? gmdate('Y-m-d', strtotime('-' . mt_rand(60, 400) . ' days')) : null,
                'purchase_price'    => $i % 11 === 0 ? mt_rand(25000, 65000) : null,
                'current_weight'    => $weight,
                'status'            => 'active',
                'lifecycle_stage'   => $stage,
                'notes'             => 'Seeded demo animal.',
                'created_at'        => $this->now,
                'updated_at'        => $this->now,
            ]);

            $animalId = (int) $this->db->insertID();
            $shedId = (int) ($sheds[$shedCode] ?? reset($sheds));

            if ($shedId > 0) {
                $this->db->table('animal_shed_assignments')->insert([
                    'farm_id'    => $farmId,
                    'animal_id'  => $animalId,
                    'shed_id'    => $shedId,
                    'start_date' => gmdate('Y-m-d', strtotime('-' . mt_rand(30, 200) . ' days')),
                    'created_at' => $this->now,
                    'updated_at' => $this->now,
                ]);
            }
        }
    }

    /**
     * Replace this seeder's milk history with fresh deterministic rows.
     */
    private function seedMilkHistory(int $farmId, int $days): void
    {
        $this->db->table('milk_productions')
            ->where('farm_id', $farmId)
            ->where('notes', self::MILK_NOTE)
            ->delete();

        $lactating = $this->db->table('animals')
            ->select('id')
            ->where('farm_id', $farmId)
            ->where('status', 'active')
            ->where('lifecycle_stage', 'lactating')
            ->orderBy('id', 'ASC')
            ->limit(90)
            ->get()->getResultArray();

        if ($lactating === []) {
            return;
        }

        // Respect rows owned by other seeders (the unique key is
        // farm + animal + date + session, so those combinations are skipped).
        $existing = [];

        foreach ($this->db->table('milk_productions')
            ->select('animal_id, production_date, session')
            ->where('farm_id', $farmId)
            ->get()->getResultArray() as $row) {
            $existing[$row['animal_id'] . '|' . $row['production_date'] . '|' . $row['session']] = true;
        }

        mt_srand(77231 + $farmId);

        $rows = [];

        for ($offset = $days; $offset >= 1; $offset--) {
            $date = gmdate('Y-m-d', strtotime('-' . $offset . ' days'));

            foreach ($lactating as $animal) {
                $base = mt_rand(60, 165) / 10;

                foreach (['morning' => 1.0, 'evening' => 0.86] as $session => $factor) {
                    if (isset($existing[$animal['id'] . '|' . $date . '|' . $session])) {
                        continue;
                    }

                    $quantity = round($base * $factor + mt_rand(-8, 12) / 10, 3);

                    if ($quantity < 1.5) {
                        $quantity = 1.5;
                    }

                    $rows[] = [
                        'farm_id'         => $farmId,
                        'animal_id'       => (int) $animal['id'],
                        'production_date' => $date,
                        'session'         => $session,
                        'quantity_litre'  => $quantity,
                        'recorded_at'     => $date . ($session === 'morning' ? ' 07:30:00' : ' 17:30:00'),
                        'status'          => 'approved',
                        'notes'           => self::MILK_NOTE,
                        'created_at'      => $this->now,
                        'updated_at'      => $this->now,
                    ];

                    if (count($rows) >= 500) {
                        $this->db->table('milk_productions')->insertBatch($rows);
                        $rows = [];
                    }
                }
            }
        }

        if ($rows !== []) {
            $this->db->table('milk_productions')->insertBatch($rows);
        }
    }

    private function seedCustomers(int $farmId, int $count, string $prefix): void
    {
        $names = [
            'Morning Fresh Cafe', 'City Dairy Retail', 'Sunrise Bakery', 'Green Leaf Hotel',
            'Village General Store', 'Anand Milk Bar', 'Sunrise Cafe', 'Shree Sweet Shop',
            'River View Resort', 'Farmers Market Co-op', 'Little Stars School', 'Metro Grocery',
            'Hilltop Restaurant', 'Nandan Sweets', 'Riverside Hospital',
        ];

        for ($i = 1; $i <= $count; $i++) {
            $code = sprintf('%s%02d', $prefix, $i);

            if ($this->db->table('customers')->where(['farm_id' => $farmId, 'customer_code' => $code])->countAllResults() > 0) {
                continue;
            }

            $this->db->table('customers')->insert([
                'farm_id'         => $farmId,
                'customer_code'   => $code,
                'name'            => $names[($i - 1) % count($names)],
                'phone'           => '+91 98' . str_pad((string) (10000000 + $farmId * 1000 + $i), 8, '0', STR_PAD_LEFT),
                'email'           => strtolower($prefix) . $i . '@example.test',
                'address'         => 'Market Road, Pune',
                'credit_limit'    => 25000 + ($i % 4) * 5000,
                'opening_balance' => 0,
                'status'          => 'active',
                'created_at'      => $this->now,
                'updated_at'      => $this->now,
            ]);
        }
    }

    private function seedSuppliers(int $farmId, int $count, string $prefix): void
    {
        $names = [
            'Agro Supplies Pune', 'Deccan Feed Traders', 'Bharat Veterinary Depot',
            'Sahyadri Fodder Co', 'Pune Farm Equipment',
        ];

        for ($i = 1; $i <= $count; $i++) {
            $code = sprintf('%s%02d', $prefix, $i);

            if ($this->db->table('suppliers')->where(['farm_id' => $farmId, 'supplier_code' => $code])->countAllResults() > 0) {
                continue;
            }

            $this->db->table('suppliers')->insert([
                'farm_id'      => $farmId,
                'supplier_code' => $code,
                'name'         => $names[($i - 1) % count($names)],
                'phone'        => '+91 90' . str_pad((string) (20000000 + $i), 8, '0', STR_PAD_LEFT),
                'email'        => strtolower($prefix) . $i . '@example.test',
                'address'      => 'Industrial Estate, Pune',
                'tax_number'   => '27AABCU' . (1000 + $i) . 'D1Z' . $i,
                'status'       => 'active',
                'created_at'   => $this->now,
                'updated_at'   => $this->now,
            ]);
        }
    }

    private function seedEmployees(int $farmId, int $count, string $prefix): void
    {
        $roles = [
            ['Ramesh Patil', 'Farm Supervisor', 28000],
            ['Suman Devi', 'Milking Operator', 18000],
            ['Arun Kale', 'Milking Operator', 17500],
            ['Pooja More', 'Veterinary Assistant', 24000],
            ['Sandeep Jadhav', 'Feed Store Keeper', 19000],
            ['Meena Shinde', 'Calf Caretaker', 16000],
            ['Vijay Pawar', 'Driver', 17000],
            ['Rupa Deshmukh', 'Accounts Assistant', 22000],
        ];

        for ($i = 1; $i <= $count; $i++) {
            $code = sprintf('%s%02d', $prefix, $i);

            if ($this->db->table('employees')->where(['farm_id' => $farmId, 'employee_code' => $code])->countAllResults() > 0) {
                continue;
            }

            [$name, $designation, $salary] = $roles[($i - 1) % count($roles)];

            $this->db->table('employees')->insert([
                'farm_id'           => $farmId,
                'employee_code'     => $code,
                'name'              => $name,
                'phone'             => '+91 88' . str_pad((string) (30000000 + $i), 8, '0', STR_PAD_LEFT),
                'email'             => strtolower($prefix) . $i . '@example.test',
                'designation'       => $designation,
                'joining_date'      => gmdate('Y-m-d', strtotime('-' . (200 + $i * 30) . ' days')),
                'employment_status' => 'active',
                'salary_type'       => 'monthly',
                'basic_salary'      => $salary,
                'created_at'        => $this->now,
                'updated_at'        => $this->now,
            ]);
        }
    }

    private function seedStockBatches(int $farmId): void
    {
        $products = $this->db->table('inventory_products')
            ->where('farm_id', $farmId)
            ->where('is_active', 1)
            ->get()->getResultArray();

        foreach ($products as $index => $product) {
            $batchNo = 'DEMO-' . $product['sku'];

            if ($this->db->table('inventory_batches')->where(['farm_id' => $farmId, 'batch_no' => $batchNo])->countAllResults() > 0) {
                continue;
            }

            $received = 200 + $index * 25;

            $this->db->table('inventory_batches')->insert([
                'farm_id'            => $farmId,
                'product_id'         => (int) $product['id'],
                'batch_no'           => $batchNo,
                'expiry_date'        => gmdate('Y-m-d', strtotime('+' . (120 + $index * 20) . ' days')),
                'quantity_received'  => $received,
                'quantity_available' => $received,
                'unit_cost'          => 20 + $index * 7.5,
                'created_at'         => $this->now,
                'updated_at'         => $this->now,
            ]);
        }
    }

    /**
     * Post a few opening-style journals so the finance screens have history.
     */
    private function seedJournals(int $farmId): void
    {
        $accounts = array_column(
            $this->db->table('accounts')->where('farm_id', $farmId)->get()->getResultArray(),
            'id',
            'account_code',
        );

        if (! isset($accounts['1000'], $accounts['4000'], $accounts['1200'], $accounts['6000'], $accounts['6200'], $accounts['1010'], $accounts['6400'])) {
            return;
        }

        $accounting = service('accountingService');
        $today = new \DateTimeImmutable('now', new \DateTimeZone('Asia/Kolkata'));

        $entries = [
            ['Milk route sales settlement', '1000', '4000', 48500.00],
            ['Feed stock consumption', '6000', '1200', 18250.00],
            ['Monthly salary accrual', '6200', '1000', 31000.00],
            ['Milk transport charges', '6400', '1010', 4200.00],
        ];

        foreach ($entries as $index => [$label, $debitCode, $creditCode, $amount]) {
            $description = '[DEMO] ' . $label;
            $date = $today->modify('-' . (10 + $index * 7) . ' days')->format('Y-m-d');

            $exists = $this->db->table('journal_entries')
                ->where('farm_id', $farmId)->where('description', $description)
                ->countAllResults();

            if ($exists > 0) {
                continue;
            }

            $accounting->postSimple($farmId, $date, $description, [
                ['account_id' => (int) $accounts[$debitCode], 'debit' => $amount, 'description' => $label],
                ['account_id' => (int) $accounts[$creditCode], 'credit' => $amount, 'description' => $label],
            ], 'demo_seed', null);
        }
    }

    /**
     * Create one login per operational role and grant farm access.
     */
    private function seedStaffLogins(int $farmId, int $secondFarmId): void
    {
        $roles = array_column($this->db->table('roles')->get()->getResultArray(), 'id', 'name');

        $staff = [
            ['Farm Manager', 'manager@dfms.test'],
            ['Veterinarian', 'vet@dfms.test'],
            ['Milk Operator', 'milk@dfms.test'],
            ['Store Manager', 'store@dfms.test'],
            ['Accountant', 'accounts@dfms.test'],
        ];

        $passwordHash = password_hash(self::DEMO_PASSWORD, PASSWORD_DEFAULT);

        foreach ($staff as [$roleName, $email]) {
            $roleId = (int) ($roles[$roleName] ?? 0);

            if ($roleId === 0) {
                continue;
            }

            $user = $this->db->table('users')->where('email', $email)->get()->getRowArray();

            if ($user === null) {
                $this->db->table('users')->insert([
                    'name'          => ucwords(str_replace(['.', '@dfms'], [' ', ''], explode('@', $email)[0])),
                    'email'         => $email,
                    'phone'         => null,
                    'password_hash' => $passwordHash,
                    'status'        => 'active',
                    'created_at'    => $this->now,
                    'updated_at'    => $this->now,
                ]);
                $userId = (int) $this->db->insertID();
            } else {
                $userId = (int) $user['id'];
            }

            $this->grantAccess($farmId, $userId, $roleId);

            // The manager also helps at the second farm, for multi-farm demos.
            if ($secondFarmId > 0 && $roleName === 'Farm Manager') {
                $this->grantAccess($secondFarmId, $userId, $roleId);
            }
        }
    }

    private function grantAccess(int $farmId, int $userId, int $roleId): void
    {
        $exists = $this->db->table('farm_user_access')
            ->where(['farm_id' => $farmId, 'user_id' => $userId])
            ->countAllResults();

        if ($exists === 0) {
            $this->db->table('farm_user_access')->insert([
                'farm_id'    => $farmId,
                'user_id'    => $userId,
                'role_id'    => $roleId,
                'is_default' => 0,
                'status'     => 'active',
            ]);
        }
    }
}
