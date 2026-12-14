<?php

declare(strict_types=1);

namespace App\Libraries;

use App\Database\Seeds\InitialSetupSeeder;
use App\Database\Seeds\RolePermissionSeeder;
use App\Database\Seeds\SystemSettingsSeeder;
use App\Services\FarmSetupService;
use Config\Database;
use RuntimeException;

/**
 * The work behind the web installer (public/installer/index.php): the .env file, then — with CodeIgniter running on
 * that .env — tables, roles and permissions, built-in settings, the first farm and the first Super Administrator.
 *
 * Works on an empty database (new installation) and on an existing DFMS database (upgrade: only missing tables,
 * permissions and settings are added; logins, farms and data are left alone).
 */
class Installer
{
    /** Marks a finished install (in writable/); the installer refuses to run while it exists. */
    public const LOCK = 'installed.lock';

    /**
     * .env license settings. A value already in an existing .env (or the server environment) is kept; otherwise these
     * defaults — the Shuddha license server — are written. LICENSE_TOKEN_SECRET is generated per installation.
     */
    public const LICENSE_KEYS = [
        'LICENSE_SERVER_URL'            => 'https://license.shuddha.co.in/api/v1',
        'LICENSE_PRODUCT_CODE'          => 'CI4_APP_DFMS',
        'LICENSE_API_KEY'               => 'lk_IuW2LRtoI8oBXM0zFtA4KAiKALkut1LoV7bgQQndme0',
        'LICENSE_TOKEN_SECRET'          => '',
        'LICENSE_TOKEN_PUBLIC_KEY'      => '',
        'LICENSE_OFFLINE_GRACE_HOURS'   => '72',
        'LICENSE_VERIFICATION_INTERVAL' => '24',
        'LICENSE_CONNECT_TIMEOUT'       => '10',
        'LICENSE_RESPONSE_TIMEOUT'      => '20',
        'LICENSE_SUPPORT_EMAIL'         => 'info@shuddha.co.in',
        'LICENSE_SUPPORT_URL'           => '',
    ];

    /**
     * Contents of .env.
     *
     * @param array<string, mixed>  $o         base_url, db_host, db_port, db_name, db_user, db_pass
     * @param string|null           $key       existing encryption.key to keep (stored secrets stay readable)
     * @param array<string, string> $license   LICENSE_* values; a missing LICENSE_TOKEN_SECRET is generated
     * @param string|null           $apiSecret existing app.apiSecret to keep; a missing one is generated
     */
    public static function envFile(array $o, ?string $key, array $license, ?string $apiSecret = null): string
    {
        $key       = $key ?: 'hex2bin:' . bin2hex(random_bytes(32));
        $apiSecret = $apiSecret ?: bin2hex(random_bytes(32));
        $q         = static fn (string $v): string => "'" . str_replace(['\\', "'"], ['\\\\', "\\'"], $v) . "'";

        $license += self::LICENSE_KEYS;
        if ($license['LICENSE_TOKEN_SECRET'] === '') {
            $license['LICENSE_TOKEN_SECRET'] = bin2hex(random_bytes(32));
        }

        $lines = [
            '# Written by the web installer on ' . date('Y-m-d H:i') . '. See docs/OPERATIONS.md.',
            '',
            'CI_ENVIRONMENT = production',
            '',
            'app.baseURL = ' . $q((string) $o['base_url']),
            "app.indexPage = ''",
            'app.forceGlobalSecureRequests = ' . (str_starts_with((string) $o['base_url'], 'https://') ? 'true' : 'false'),
            '',
            '# Signs bearer tokens for the versioned REST API; never expose it to clients.',
            'app.apiSecret = ' . $q($apiSecret),
            '',
            'database.default.hostname = ' . $q((string) $o['db_host']),
            'database.default.database = ' . $q((string) $o['db_name']),
            'database.default.username = ' . $q((string) $o['db_user']),
            'database.default.password = ' . $q((string) $o['db_pass']),
            'database.default.DBDriver = MySQLi',
            'database.default.DBPrefix =',
            'database.default.port = ' . (int) $o['db_port'],
            '',
            '# Never change these two once the site is in use: they decrypt the stored license key and activation token.',
            'encryption.key = ' . $key,
            'LICENSE_TOKEN_SECRET = ' . $q($license['LICENSE_TOKEN_SECRET']),
            '',
        ];

        foreach ($license as $name => $value) {
            if ($name === 'LICENSE_TOKEN_SECRET') {
                continue;
            }
            $lines[] = $name . ' = ' . (ctype_digit($value) ? $value : $q($value));
        }

        $lines[] = '';
        $lines[] = 'logger.threshold = 4';
        $lines[] = '';

        return implode("\n", $lines);
    }

    /** A value from an existing .env file (quotes removed), or null. */
    public static function existingValue(string $envPath, string $name): ?string
    {
        if (! is_file($envPath)) {
            return null;
        }

        foreach (file($envPath, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
            if (! preg_match('/^\s*' . preg_quote($name, '/') . '\s*=\s*(.*?)\s*$/', $line, $m)) {
                continue;
            }

            $value = $m[1];
            if (strlen($value) >= 2 && ($value[0] === "'" || $value[0] === '"') && substr($value, -1) === $value[0]) {
                $value = stripslashes(substr($value, 1, -1));
            }

            return $value;
        }

        return null;
    }

    /**
     * LICENSE_* values: $form input (if any) wins, then an existing .env, then the server environment, then the defaults.
     *
     * @param array<string, string> $form
     *
     * @return array<string, string>
     */
    public static function licenseSettings(string $envPath, array $form = []): array
    {
        $out = [];
        foreach (self::LICENSE_KEYS as $name => $default) {
            $value = trim((string) ($form[$name] ?? ''));
            if ($value === '') {
                $value = self::existingValue($envPath, $name) ?? '';
            }
            if ($value === '') {
                $value = (string) (getenv($name) ?: '');
            }
            $out[$name] = $value !== '' ? $value : $default;
        }

        return $out;
    }

    /** Does the database already hold a DFMS installation (at least one login)? */
    public static function hasInstallation(): bool
    {
        $db = db_connect();

        return $db->tableExists('users', false) && $db->table('users')->countAllResults() > 0;
    }

    /**
     * Builds / updates the database.
     *
     * @param array<string, mixed> $o (new installation only) farm_code, farm_name, farm_email, farm_phone, address, city,
     *                                state, country, postal_code, timezone, currency, locale, fiscal_start_month,
     *                                admin_name, admin_email, admin_phone, admin_password, allow_registration (bool),
     *                                demo (bool)
     *
     * @param bool|null $existing upgrade only; null = detect. The installer passes what it found before the first attempt,
     *                            so a retry after an interrupted new install still creates the farm (every step is
     *                            idempotent).
     *
     * @return list<string> what was done
     */
    public static function setup(array $o, ?bool $existing = null): array
    {
        helper(['dfms']);
        $log      = [];
        $existing ??= self::hasInstallation();

        // An upgrade changes a database that holds real data: take a safety backup first (not needed right after a
        // restore, whose source file is itself the backup).
        if ($existing && empty($o['restored'])) {
            $safety = Backup::write('before_upgrade');
            $log[]  = 'Safety backup of the existing database: writable/backups/' . $safety . '.';
        }

        $runner = service('migrations');
        $runner->setNamespace('App')->latest();
        $log[] = 'Tables: ' . count(db_connect()->listTables()) . ' in the database.';

        $seeder = Database::seeder();
        $seeder->setSilent(true)->call(RolePermissionSeeder::class);
        $log[] = 'Roles and permissions brought up to date.';

        $seeder->setSilent(true)->call(SystemSettingsSeeder::class);
        $log[] = 'Built-in settings and notification templates checked.';

        if ($existing) {
            $log[] = ! empty($o['restored'])
                ? 'Restored data brought up to this version: its farms, logins and data were kept.'
                : 'Existing installation kept: its farms, logins and data were not changed.';
        } else {
            $userId = self::createAdmin($o);
            $log[]  = 'Super Administrator login created: ' . $o['admin_email'] . '.';

            $farmId = self::createFarm($userId, $o);
            if ($farmId <= 0) {
                throw new RuntimeException('The farm could not be created.');
            }
            $log[]  ='Farm "' . $o['farm_name'] . '" created with its chart of accounts, fiscal year and categories.';

            self::saveSetting('allow_registration', ! empty($o['allow_registration']) ? '1' : '0');
            self::saveSetting('default_locale', (string) $o['locale']);
            $log[] = 'Public sign-up ' . (! empty($o['allow_registration']) ? 'enabled.' : 'disabled (only administrators add users).');

            if (! empty($o['demo'])) {
                $seeder->setSilent(true)->call(InitialSetupSeeder::class);
                self::grantSuperAdmin($userId, (int) db_connect()->table('farms')->where('farm_code', 'FRM-001')->get()->getRow('id'), false);
                $log[] = 'Demo farm "Green Valley Dairy" (FRM-001) added with sample data and demo logins (password Demo@12345). Disable or delete the demo users before going live.';
            }
        }

        cache()->clean();

        return $log;
    }

    /**
     * Loads a DFMS backup into the (empty) database while installing on a new server. Run setup($o + ['restored' =>
     * true], true) afterwards to bring the restored data up to this version.
     *
     * @return list<string> what was done
     */
    public static function restore(string $path): array
    {
        $count = Backup::restore($path);

        return ['Backup ' . basename($path) . ' restored (' . $count . ' statements).'];
    }

    /** The first Super Administrator login (an existing user with that email gets the new password). */
    private static function createAdmin(array $o): int
    {
        $db   = db_connect();
        $now  = gmdate('Y-m-d H:i:s');
        $hash = password_hash((string) $o['admin_password'], PASSWORD_DEFAULT);
        $row  = $db->table('users')->where('email', $o['admin_email'])->get()->getRowArray();

        if ($row !== null) {
            $db->table('users')->where('id', $row['id'])->update(['password_hash' => $hash, 'status' => 'active', 'updated_at' => $now]);

            return (int) $row['id'];
        }

        $db->table('users')->insert([
            'name'          => $o['admin_name'],
            'email'         => $o['admin_email'],
            'phone'         => ($o['admin_phone'] ?? '') !== '' ? $o['admin_phone'] : null,
            'password_hash' => $hash,
            'status'        => 'active',
            'created_at'    => $now,
            'updated_at'    => $now,
        ]);

        return (int) $db->insertID();
    }

    /** The first farm, through the same service the Farms screen uses; the admin is Super Administrator on it. */
    private static function createFarm(int $userId, array $o): int
    {
        $db       = db_connect();
        $existing = $db->table('farms')->where('farm_code', strtoupper((string) $o['farm_code']))->get()->getRowArray();

        if ($existing !== null) {
            // A retry after an interrupted install: the farm is already there.
            $farmId = (int) $existing['id'];
        } else {
            $farmId = (new FarmSetupService($db))->create($userId, [
                'farm_code'          => $o['farm_code'],
                'name'               => $o['farm_name'],
                'legal_name'         => $o['farm_name'],
                'phone'              => $o['farm_phone'],
                'email'              => $o['farm_email'],
                'address'            => $o['address'],
                'city'               => $o['city'],
                'state'              => $o['state'],
                'country'            => $o['country'],
                'postal_code'        => $o['postal_code'],
                'timezone'           => $o['timezone'],
                'currency'           => $o['currency'],
                'locale'             => $o['locale'],
                'fiscal_start_month' => (int) $o['fiscal_start_month'],
            ]);
        }

        self::grantSuperAdmin($userId, $farmId, true);

        return $farmId;
    }

    private static function grantSuperAdmin(int $userId, int $farmId, bool $default): void
    {
        if ($farmId <= 0) {
            return;
        }

        $db    = db_connect();
        $super = (int) ($db->table('roles')->where('name', 'Super Administrator')->get()->getRow('id') ?? 0);

        if ($super === 0) {
            throw new RuntimeException('The Super Administrator role is missing.');
        }

        $access = $db->table('farm_user_access')->where(['farm_id' => $farmId, 'user_id' => $userId])->get()->getRowArray();
        $data   = ['role_id' => $super, 'status' => 'active', 'is_default' => $default ? 1 : 0];

        if ($access === null) {
            $db->table('farm_user_access')->insert($data + ['farm_id' => $farmId, 'user_id' => $userId]);
        } else {
            $db->table('farm_user_access')->where('id', $access['id'])->update($data);
        }
    }

    private static function saveSetting(string $key, string $value): void
    {
        $db = db_connect();
        $db->table('system_settings')->where('setting_key', $key)->update([
            'setting_value' => $value,
            'updated_at'    => gmdate('Y-m-d H:i:s'),
        ]);
    }
}
