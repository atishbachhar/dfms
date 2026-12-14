<?php

declare(strict_types=1);

use App\Libraries\Installer;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * The .env file written by the web installer (public/installer).
 *
 * @internal
 */
final class InstallerEnvTest extends CIUnitTestCase
{
    public function testKeepsSecretsAndQuotesValues(): void
    {
        $env = Installer::envFile(
            ['base_url' => 'https://farm.example/', 'db_host' => 'localhost', 'db_port' => 3306, 'db_name' => 'dfms', 'db_user' => 'u', 'db_pass' => "p'w"],
            'hex2bin:abcd',
            ['LICENSE_SERVER_URL' => 'https://license.example/api/v1', 'LICENSE_TOKEN_SECRET' => 'keepme'],
        );

        $this->assertStringContainsString('encryption.key = hex2bin:abcd', $env);
        $this->assertStringContainsString("LICENSE_TOKEN_SECRET = 'keepme'", $env);
        $this->assertStringContainsString("database.default.password = 'p\\'w'", $env);
        $this->assertStringContainsString('app.forceGlobalSecureRequests = true', $env);
        $this->assertStringContainsString("LICENSE_SERVER_URL = 'https://license.example/api/v1'", $env);
        $this->assertStringContainsString("LICENSE_PRODUCT_CODE = 'CI4_APP_DFMS'", $env);
        $this->assertStringContainsString("LICENSE_SUPPORT_EMAIL = 'info@shuddha.co.in'", $env);
        $this->assertStringContainsString('LICENSE_OFFLINE_GRACE_HOURS = 72', $env);
    }

    public function testGeneratesMissingSecrets(): void
    {
        $env = Installer::envFile(['base_url' => 'http://x/', 'db_host' => 'h', 'db_port' => 3306, 'db_name' => 'd', 'db_user' => 'u', 'db_pass' => ''], null, []);

        $this->assertMatchesRegularExpression('/encryption\.key = hex2bin:[0-9a-f]{64}/', $env);
        $this->assertMatchesRegularExpression("/LICENSE_TOKEN_SECRET = '[0-9a-f]{64}'/", $env);
        $this->assertStringContainsString('app.forceGlobalSecureRequests = false', $env);
    }

    public function testWritesAndKeepsTheApiSecret(): void
    {
        $options = ['base_url' => 'http://x/', 'db_host' => 'h', 'db_port' => 3306, 'db_name' => 'd', 'db_user' => 'u', 'db_pass' => ''];

        $generated = Installer::envFile($options, null, []);
        $this->assertMatchesRegularExpression("/app\.apiSecret = '[0-9a-f]{64}'/", $generated);

        $kept = Installer::envFile($options, null, [], 'keep-this-secret');
        $this->assertStringContainsString("app.apiSecret = 'keep-this-secret'", $kept);

        $file = tempnam(sys_get_temp_dir(), 'env');
        file_put_contents($file, $kept);

        try {
            $this->assertSame('keep-this-secret', Installer::existingValue($file, 'app.apiSecret'));
        } finally {
            unlink($file);
        }
    }

    public function testDefaultsToTheBuiltInLicenseServer(): void
    {
        $license = Installer::licenseSettings(sys_get_temp_dir() . '/no-such-env-' . bin2hex(random_bytes(4)));

        foreach (['LICENSE_SERVER_URL', 'LICENSE_PRODUCT_CODE', 'LICENSE_API_KEY', 'LICENSE_SUPPORT_EMAIL'] as $name) {
            if (getenv($name) === false || getenv($name) === '') {
                $this->assertSame(Installer::LICENSE_KEYS[$name], $license[$name], $name);
            }
        }
        $this->assertSame('https://license.shuddha.co.in/api/v1', Installer::LICENSE_KEYS['LICENSE_SERVER_URL']);
        $this->assertSame('CI4_APP_DFMS', Installer::LICENSE_KEYS['LICENSE_PRODUCT_CODE']);
    }

    public function testReadsValuesBackFromAnEnvFile(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'env');
        file_put_contents($file, Installer::envFile(
            ['base_url' => 'http://x/', 'db_host' => 'h', 'db_port' => 3306, 'db_name' => 'd', 'db_user' => 'u', 'db_pass' => ''],
            'hex2bin:1234',
            ['LICENSE_API_KEY' => "k'ey", 'LICENSE_TOKEN_SECRET' => 'sec'],
        ));

        try {
            $this->assertSame('hex2bin:1234', Installer::existingValue($file, 'encryption.key'));
            $this->assertSame('sec', Installer::existingValue($file, 'LICENSE_TOKEN_SECRET'));

            // Form input wins; otherwise the existing file's value is kept.
            $license = Installer::licenseSettings($file, ['LICENSE_SERVER_URL' => 'https://new.example/api/v1']);
            $this->assertSame('https://new.example/api/v1', $license['LICENSE_SERVER_URL']);
            $this->assertSame("k'ey", $license['LICENSE_API_KEY']);
            $this->assertSame('sec', $license['LICENSE_TOKEN_SECRET']);
        } finally {
            unlink($file);
        }
    }
}
