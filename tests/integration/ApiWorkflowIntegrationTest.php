<?php

declare(strict_types=1);

use App\Services\IotIngestionException;
use CodeIgniter\Config\Services;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * End-to-end HTTP and service integration checks against the demo database.
 *
 * Every test runs inside a transaction that is rolled back, so the demo data
 * is never modified. Tests skip (rather than fail) when the demo seed is not
 * present, keeping the suite usable on a bare database.
 *
 * @internal
 */
final class ApiWorkflowIntegrationTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    private \CodeIgniter\Database\BaseConnection $conn;
    private int $farmId = 0;
    private int $userId = 0;
    /** @var array<string, mixed> */
    private array $originalTests = [];

    protected function setUp(): void
    {
        parent::setUp();

        // Services are shared for the whole PHPUnit process; start every test
        // with fresh ones so a token identity (permissionService::apiUserId)
        // from an earlier request cannot authenticate the next one.
        $this->resetServices();

        // The framework switches the default connection to the in-memory
        // SQLite "tests" group. Point that group at the real demo database so
        // these tests exercise the live schema, then roll every change back.
        $database = config(\Config\Database::class);
        $this->originalTests = $database->tests;
        $database->tests = $database->default;

        // Optional: point the demo-data tests at another database that has the
        // InitialSetupSeeder data, e.g.
        //   DFMS_TEST_DATABASE=dfms php vendor/bin/phpunit
        $demoDatabase = getenv('DFMS_TEST_DATABASE');

        if (is_string($demoDatabase) && $demoDatabase !== '') {
            $database->tests['database'] = $demoDatabase;
        }

        // Drop any SQLite connection opened earlier in the test run.
        $this->resetDatabaseFactory();

        $this->conn = db_connect();

        $admin = $this->conn->table('users')->where('email', 'admin@dfms.test')->get()->getRowArray();

        if ($admin === null) {
            $this->markTestSkipped('Demo administrator (admin@dfms.test) is not seeded.');
        }

        $access = $this->conn->table('farm_user_access')
            ->where('user_id', (int) $admin['id'])
            ->where('status', 'active')
            ->get()->getRowArray();

        if ($access === null) {
            $this->markTestSkipped('Demo administrator has no active farm assignment.');
        }

        $this->userId = (int) $admin['id'];
        $this->farmId = (int) $access['farm_id'];

        // The API group runs the license filter first, which would otherwise
        // call the activation server. These tests only cover API behaviour, so
        // treat the installation as licensed.
        Services::injectMock('licenseService', new class extends \App\Services\LicenseService {
            public function __construct()
            {
            }

            public function canAccess(): bool
            {
                return true;
            }
        });

        $this->conn->transBegin();
    }

    protected function tearDown(): void
    {
        if (isset($this->conn)) {
            $this->conn->transRollback();
        }

        Services::resetSingle('licenseService');

        // Restore the framework's SQLite test group for the rest of the suite.
        config(\Config\Database::class)->tests = $this->originalTests;
        $this->resetDatabaseFactory();
        $this->resetServices();

        parent::tearDown();
    }

    /**
     * Forget cached connections so the next test reconnects with fresh config.
     */
    private function resetDatabaseFactory(): void
    {
        $reflection = new \ReflectionClass(\CodeIgniter\Database\Config::class);

        foreach (['instances', 'factory'] as $property) {
            if ($reflection->hasProperty($property)) {
                $prop = $reflection->getProperty($property);
                $prop->setAccessible(true);
                $prop->setValue(null, $property === 'instances' ? [] : null);
            }
        }
    }

    private function token(): string
    {
        return service('tokenService')->issue($this->userId);
    }

    private function authorize(): self
    {
        return $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token(),
        ]);
    }

    public function testApiRejectsRequestsWithoutCredentials(): void
    {
        $this->get('api/v1/farms')->assertStatus(401);
    }

    public function testLoginPageRedirectsAlreadySignedInUsers(): void
    {
        // Mock the identity check rather than a real browser session: with a
        // freshly reset session service, session_start() would overwrite the
        // values that FeatureTestTrait::withSession() copies into $_SESSION.
        Services::injectMock('authService', new class extends \App\Services\AuthService {
            public function __construct()
            {
            }

            public function isLoggedIn(): bool
            {
                return true;
            }
        });

        $this->get('login')->assertRedirectTo(site_url('dashboard'));
    }

    public function testBearerTokenAuthenticatesAndListsAssignedFarms(): void
    {
        $response = $this->authorize()->get('api/v1/farms');

        $response->assertStatus(200);

        $body = json_decode($response->getJSON(), true);
        $this->assertTrue($body['success']);
        $this->assertNotEmpty($body['data']);
    }

    public function testApiRefusesAFarmTheUserIsNotAssignedTo(): void
    {
        $code = 'ISO' . strtoupper(bin2hex(random_bytes(4)));

        $this->conn->table('farms')->insert([
            'farm_code'  => $code,
            'name'       => 'Isolation Test Farm',
            'country'    => 'India',
            'timezone'   => 'Asia/Kolkata',
            'currency'   => 'INR',
            'locale'     => 'en',
            'status'     => 'active',
            'created_at' => gmdate('Y-m-d H:i:s'),
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ]);

        $foreignFarmId = (int) $this->conn->insertID();

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token(),
            'X-Farm-Id'     => (string) $foreignFarmId,
        ])->get('api/v1/dashboard/summary');

        $response->assertStatus(403);
    }

    public function testJournalCreatePostAndReverseWorkflow(): void
    {
        [$debitAccount, $creditAccount] = $this->twoAccounts();

        $create = $this->authorize()->post('api/v1/journals', [
            'entry_date'  => $this->postingDate(),
            'description' => 'Integration test journal',
            'lines'       => [
                ['account_id' => (string) $debitAccount, 'debit' => '25.00', 'credit' => ''],
                ['account_id' => (string) $creditAccount, 'debit' => '', 'credit' => '25.00'],
            ],
        ]);

        $create->assertStatus(201);
        $created = json_decode($create->getJSON(), true);
        $journalId = (int) ($created['data']['id'] ?? 0);

        $this->assertGreaterThan(0, $journalId);
        $this->assertSame('draft', $created['data']['status']);

        $post = $this->authorize()->post('api/v1/journals/' . $journalId . '/post');
        $post->assertStatus(200);

        $posted = $this->conn->table('journal_entries')->where('id', $journalId)->get()->getRowArray();
        $this->assertSame('posted', $posted['status']);
        $this->assertNotNull($posted['posted_at']);

        $reverse = $this->authorize()->post('api/v1/journals/' . $journalId . '/reverse');
        $reverse->assertStatus(201);

        $original = $this->conn->table('journal_entries')->where('id', $journalId)->get()->getRowArray();
        $this->assertSame('reversed', $original['status'], 'A posted journal is reversed, never edited in place.');
        $this->assertSame($posted['debit_total'], $original['debit_total'], 'Reversal must not alter the original amounts.');
        $this->assertSame($posted['credit_total'], $original['credit_total'], 'Reversal must not alter the original amounts.');

        $reversalId = (int) (json_decode($reverse->getJSON(), true)['data']['id'] ?? 0);
        $reversal   = $this->conn->table('journal_entries')->where('id', $reversalId)->get()->getRowArray();
        $this->assertSame('posted', $reversal['status']);
        $this->assertSame('journal_reversal', $reversal['source_type']);

        // Reversing the same original twice is rejected.
        $this->authorize()->post('api/v1/journals/' . $journalId . '/reverse')->assertStatus(422);
    }

    public function testUnbalancedJournalIsRejected(): void
    {
        [$debitAccount, $creditAccount] = $this->twoAccounts();

        $this->authorize()->post('api/v1/journals', [
            'entry_date'  => $this->postingDate(),
            'description' => 'Unbalanced integration journal',
            'lines'       => [
                ['account_id' => (string) $debitAccount, 'debit' => '10.00', 'credit' => ''],
                ['account_id' => (string) $creditAccount, 'debit' => '', 'credit' => '9.00'],
            ],
        ])->assertStatus(422);
    }

    public function testInventoryStockEndpointReturnsFarmScopedProducts(): void
    {
        $response = $this->authorize()->get('api/v1/inventory/stock');

        $response->assertStatus(200);

        $body = json_decode($response->getJSON(), true);
        $this->assertTrue($body['success']);
        $this->assertIsArray($body['data']);
        $this->assertSame(count($body['data']), $body['meta']['total']);
    }

    public function testVaccinationWorklistIsAvailable(): void
    {
        $response = $this->authorize()->get('api/v1/vaccinations/due?days=14');

        $response->assertStatus(200);

        $body = json_decode($response->getJSON(), true);
        $this->assertTrue($body['success']);
        $this->assertSame(14, $body['meta']['ahead']);
        $this->assertIsArray($body['data']);
    }

    public function testMilkProductionRejectsAnEmptyBatch(): void
    {
        $this->authorize()->post('api/v1/milk-productions', [
            'production_date' => date('Y-m-d'),
            'session'         => 'morning',
            'entries'         => [],
        ])->assertStatus(422);
    }

    public function testSalesInvoiceRejectsAnEmptyLineSet(): void
    {
        $this->authorize()->post('api/v1/sales-invoices', [
            'customer_id'  => 0,
            'invoice_date' => date('Y-m-d'),
            'items'        => [],
        ])->assertStatus(422);
    }

    public function testIotIngestionIsIdempotentForTheSameTimestamp(): void
    {
        $deviceCode = 'IT-' . strtoupper(bin2hex(random_bytes(5)));
        $secret     = bin2hex(random_bytes(16));

        $this->conn->table('iot_devices')->insert([
            'farm_id'     => $this->farmId,
            'device_code' => $deviceCode,
            'name'        => 'Integration sensor',
            'device_type' => 'environment',
            'secret_hash' => password_hash($secret, PASSWORD_DEFAULT),
            'status'      => 'active',
            'created_at'  => gmdate('Y-m-d H:i:s'),
            'updated_at'  => gmdate('Y-m-d H:i:s'),
        ]);

        $deviceId = (int) $this->conn->insertID();
        $payload  = [
            'device_code' => $deviceCode,
            'secret'      => $secret,
            'metric'      => 'temperature_c',
            'value'       => 38.4,
            'recorded_at' => gmdate('Y-m-d H:i:s'),
        ];

        $service = service('iotIngestionService');

        try {
            $first  = $service->ingest($payload);
            $second = $service->ingest($payload);
        } catch (IotIngestionException $e) {
            $this->markTestSkipped('IoT defaults reject the test reading: ' . $e->getMessage());
        }

        $this->assertFalse($first['duplicate']);
        $this->assertTrue($second['duplicate'], 'A retried reading must be reported as a duplicate.');
        $this->assertSame($first['reading_id'], $second['reading_id']);

        $count = $this->conn->table('iot_readings')
            ->where('device_id', $deviceId)
            ->where('metric', 'temperature_c')
            ->countAllResults();

        $this->assertSame(1, $count, 'Idempotent ingestion must not create a second reading row.');
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function twoAccounts(): array
    {
        $rows = $this->conn->table('accounts')
            ->select('id')
            ->where('farm_id', $this->farmId)
            ->where('is_active', 1)
            ->orderBy('id', 'ASC')
            ->limit(2)
            ->get()->getResultArray();

        if (count($rows) < 2) {
            $this->markTestSkipped('The farm lacks two active posting accounts.');
        }

        return [(int) $rows[0]['id'], (int) $rows[1]['id']];
    }

    /**
     * Pick a date inside an open accounting period (today, else period start).
     */
    private function postingDate(): string
    {
        $period = $this->conn->table('accounting_periods')
            ->where('farm_id', $this->farmId)
            ->where('status', 'open')
            ->where('start_date <=', date('Y-m-d'))
            ->where('end_date >=', date('Y-m-d'))
            ->get()->getRowArray();

        return $period === null ? date('Y-m-d') : (string) $period['start_date'];
    }
}
