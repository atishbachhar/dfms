<?php

/**
 * DFMS web installer (CodeIgniter 4).
 *
 * SWITCHED OFF while this folder has any name other than "installer". To use it on a new server, keep (or rename) the
 * folder as public/installer and open  https://your-site/installer/  in the browser.
 * After a successful install it locks itself (writable/installed.lock); rename the folder to public/installer_off
 * (or delete it) afterwards.
 *
 * Steps: 1 requirements → 2 database and site address → 3 farm and first Super Administrator, or a backup to restore →
 * 4 install (.env with the built-in license server settings, tables, roles and permissions, settings, the farm and
 * its chart of accounts — or the restored backup brought up to this version).
 * An existing DFMS database is detected and only upgraded (after a safety backup): its farms, logins and data are kept.
 */

declare(strict_types=1);

$PUBLIC = dirname(__DIR__);
$ROOT   = dirname($PUBLIC);
$ENV    = $ROOT . DIRECTORY_SEPARATOR . '.env';
$LOCK   = $ROOT . '/writable/installed.lock';

// ------------------------------------------------------------------ switched off unless the folder is "installer"
if (basename(__DIR__) !== 'installer') {
    http_response_code(404);
    exit('Not Found');
}

header('X-Robots-Tag: noindex');
header('X-Frame-Options: DENY');
header('Cache-Control: no-store');
session_name('dfms_installer');
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Strict']);
$S = &$_SESSION;
$S['csrf'] ??= bin2hex(random_bytes(16));

$h    = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$post = static fn (string $k): string => trim((string) ($_POST[$k] ?? ''));

// Language and currency lists shared with the application (Config\Regional), read without starting CodeIgniter.
// When the libraries are missing (step 1 reports it) a minimal list is used.
$LANGUAGES  = ['en' => ['English', 'English', 'ltr']];
$CURRENCIES = ['INR' => ['₹', 'Indian Rupee']];
if (is_file($ROOT . '/vendor/autoload.php') && is_file($ROOT . '/system/Config/BaseConfig.php')) {
    try {
        require_once $ROOT . '/vendor/autoload.php';
        if (! class_exists(\CodeIgniter\Config\BaseConfig::class)) {
            require_once $ROOT . '/system/Config/BaseConfig.php';
        }
        require_once $ROOT . '/app/Config/Regional.php';
        $LANGUAGES  = \Config\Regional::LANGUAGES;
        $CURRENCIES = \Config\Regional::CURRENCIES;
    } catch (Throwable) {
        // keep the minimal lists
    }
}

// ------------------------------------------------------------------ requirements
function requirements(string $root): array
{
    $rows   = [];
    $rows[] = ['PHP 8.2 or newer (this server: ' . PHP_VERSION . ')', version_compare(PHP_VERSION, '8.2', '>=')];
    foreach (['intl', 'mbstring', 'mysqli', 'json', 'curl', 'openssl', 'fileinfo', 'gd'] as $e) {
        $rows[] = ['PHP extension: ' . $e, extension_loaded($e)];
    }
    $rows[] = ['Libraries present (vendor/ folder — upload it or run "composer install --no-dev")', is_file($root . '/vendor/autoload.php')];
    $rows[] = ['CodeIgniter framework present (system/ folder)', is_file($root . '/system/Boot.php')];
    $rows[] = ['Project folder can hold the settings file (.env)', is_file($root . '/.env') ? is_writable($root . '/.env') && is_writable($root) : is_writable($root)];
    foreach (['writable', 'writable/cache', 'writable/logs', 'writable/session', 'writable/uploads', 'writable/backups'] as $d) {
        $p      = $root . '/' . $d;
        $rows[] = ['Writable folder: ' . $d, is_dir($p) ? is_writable($p) : is_writable(dirname($p))];
    }

    return $rows;
}

/** writable/backups (created when missing, closed to the web like the app does). */
function backupsDir(string $root): string
{
    $dir = $root . '/writable/backups/';
    if (! is_dir($dir)) {
        @mkdir($dir, 0775, true);
        @file_put_contents($dir . 'index.html', '');
        @file_put_contents($dir . '.htaccess', "Require all denied\n");
    }

    return $dir;
}

/** DFMS backup files already on the server, newest first. */
function backupFiles(string $root): array
{
    $files = [];
    foreach (glob(backupsDir($root) . '*.sql') ?: [] as $f) {
        if (preg_match(\App\Libraries\Backup::FILE_PATTERN, basename($f)) === 1) {
            $files[basename($f)] = (int) filemtime($f);
        }
    }
    arsort($files);

    return $files;
}

/** The largest upload PHP accepts, in bytes. */
function uploadLimit(): int
{
    $bytes = static function (string $v): int {
        $n = (int) $v;

        return match (strtolower(substr(trim($v), -1))) {
            'g' => $n * 1024 ** 3, 'm' => $n * 1024 ** 2, 'k' => $n * 1024, default => $n,
        };
    };
    $limits = array_filter([$bytes((string) ini_get('upload_max_filesize')), $bytes((string) ini_get('post_max_size'))]);

    return $limits === [] ? 0 : min($limits);
}

/**
 * .env must be readable by the web server and by the user who runs `php spark` from cron. When the installer (the web
 * server user) is not the owner of the project folder, a private 0640 file would lock that user out, so 0644 is used.
 */
function envMode(string $root): int
{
    $me = function_exists('posix_geteuid') ? posix_geteuid() : null;

    return $me !== null && @fileowner($root) !== $me ? 0644 : 0640;
}

require_once $ROOT . '/app/Libraries/Backup.php';

/** Site address from this request: everything before /installer (and /public, if it shows). */
function guessBaseUrl(): string
{
    $https = (! empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $path  = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
    $path  = preg_replace('#/(public/)?installer(/.*)?$#', '/', $path) ?: '/';

    return ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $path;
}

/** Tables this application's migrations create (plus the migrations table itself). */
function installerTables(string $root): array
{
    $names = ['migrations'];
    foreach (glob($root . '/app/Database/Migrations/*.php') ?: [] as $file) {
        $source = @file_get_contents($file);
        if ($source === false) {
            return [];
        }
        preg_match_all('/createTable\(\s*[\'"]([^\'"]+)[\'"]/i', $source, $m);
        $names = array_merge($names, $m[1]);
    }

    return array_values(array_unique($names));
}

/** An interrupted earlier install: every table present belongs to this application. */
function isPartialInstallation(array $tableNames, string $root): bool
{
    if (! in_array('migrations', $tableNames, true)) {
        return false;
    }
    $known = installerTables($root);

    return $known !== [] && array_diff($tableNames, $known) === [];
}

/** Connects (creating the database when it is missing and the user may); returns [mysqli|null, error, existing DFMS?]. */
function connect(array $d, string $root): array
{
    mysqli_report(MYSQLI_REPORT_OFF);
    $m = @mysqli_connect($d['db_host'], $d['db_user'], $d['db_pass'], '', (int) $d['db_port']);
    if (! $m) {
        return [null, 'Cannot connect to MySQL: ' . mysqli_connect_error(), false];
    }
    if (! @$m->select_db($d['db_name'])) {
        if (! @$m->query('CREATE DATABASE `' . $d['db_name'] . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci') || ! $m->select_db($d['db_name'])) {
            $message = 'The database "' . $d['db_name'] . '" does not exist and could not be created (' . $m->error . '). Create it in your hosting panel first.';
            $m->close();

            return [null, $message, false];
        }
    }
    $tables = $m->query('SHOW TABLES');
    if (! $tables) {
        $message = 'Could not inspect the selected database (' . $m->error . ').';
        $m->close();

        return [null, $message, false];
    }
    $tableNames = [];
    while ($row = $tables->fetch_row()) {
        $tableNames[] = (string) $row[0];
    }
    $tables->free();

    $existing = false;
    if (in_array('users', $tableNames, true) && in_array('farms', $tableNames, true)) {
        $c        = $m->query('SELECT COUNT(*) AS n FROM `users`');
        $existing = $c && (int) $c->fetch_assoc()['n'] > 0;
    }
    if (! $existing && $tableNames !== [] && ! isPartialInstallation($tableNames, $root)) {
        $m->close();

        return [null, 'This database already contains other tables. Choose an empty database for a new installation, or an existing DFMS database to upgrade.', false];
    }

    return [$m, '', $existing];
}

// ------------------------------------------------------------------ request
$step  = (int) ($_GET['step'] ?? 1);
$error = '';
if (is_file($LOCK) && $step !== 5) {
    $step = 0; // already installed
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ! hash_equals($S['csrf'], (string) ($_POST['csrf'] ?? ''))) {
    $error                     = 'The form expired. Please try again.';
    $_SERVER['REQUEST_METHOD'] = 'GET';
}

if ($step === 2 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $d = ['db_host' => $post('db_host') ?: 'localhost', 'db_port' => (int) ($post('db_port') ?: 3306), 'db_name' => $post('db_name'), 'db_user' => $post('db_user'),
        'db_pass' => (string) ($_POST['db_pass'] ?? ''), 'base_url' => rtrim($post('base_url'), '/') . '/'];
    if (! preg_match('/^[A-Za-z0-9_$-]{1,64}$/', $d['db_name'])) {
        $error = 'Database name: letters, numbers, _ $ - only.';
    } elseif ($d['db_user'] === '') {
        $error = 'Enter the database user.';
    } elseif (! filter_var($d['base_url'], FILTER_VALIDATE_URL) || ! preg_match('#^https?://#', $d['base_url'])) {
        $error = 'Enter the site address, for example https://example.com/';
    } else {
        [$m, $err, $existing] = connect($d, $ROOT);
        if ($m) {
            $m->close();
            $S['db']       = $d;
            $S['existing'] = $existing;
            $S['db_form']  = array_diff_key($d, ['db_pass' => 1]);
            header('Location: ?step=3');
            exit;
        }
        $error = $err;
    }
    $S['db_form'] = array_diff_key($d, ['db_pass' => 1]);
}

if ($step === 3 && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($S['db'])) {
    $a = [
        'farm_code'   => strtoupper($post('farm_code')), 'farm_name' => $post('farm_name'), 'farm_email' => $post('farm_email'), 'farm_phone' => $post('farm_phone'),
        'address'     => $post('address'), 'city' => $post('city'), 'state' => $post('state'), 'country' => $post('country'), 'postal_code' => $post('postal_code'),
        'timezone'    => $post('timezone'), 'currency' => strtoupper($post('currency')), 'locale' => $post('locale'), 'fiscal_start_month' => (int) $post('fiscal_start_month'),
        'admin_name'  => $post('admin_name'), 'admin_email' => strtolower($post('admin_email')), 'admin_phone' => $post('admin_phone'),
        'admin_password' => (string) ($_POST['admin_password'] ?? ''), 'allow_registration' => ! empty($_POST['allow_registration']), 'demo' => ! empty($_POST['demo']),
        'mode'        => empty($S['existing']) && $post('mode') === 'restore' ? 'restore' : 'new',
        'restore_file' => '', 'old_key' => $post('old_key'), 'old_secret' => $post('old_secret'),
    ];
    if ($a['mode'] === 'restore') {
        // A backup already in writable/backups, or one uploaded now.
        $upload = $_FILES['restore_upload'] ?? null;
        if (is_array($upload) && ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            if ($upload['error'] === UPLOAD_ERR_INI_SIZE || $upload['error'] === UPLOAD_ERR_FORM_SIZE) {
                $error = 'The file is larger than this server accepts. Copy it into writable/backups with FTP or the file manager instead, then choose it from the list.';
            } elseif ($upload['error'] !== UPLOAD_ERR_OK || strtolower(pathinfo((string) $upload['name'], PATHINFO_EXTENSION)) !== 'sql') {
                $error = 'Choose a .sql backup file.';
            } else {
                $name = \App\Libraries\Backup::uploadName((string) $upload['name']);
                if (! @move_uploaded_file((string) $upload['tmp_name'], backupsDir($ROOT) . $name)) {
                    $error = 'The uploaded file could not be saved in writable/backups.';
                } else {
                    $a['restore_file'] = $name;
                }
            }
        } else {
            $a['restore_file'] = $post('restore_file');
        }
        $path = $a['restore_file'] !== '' && preg_match(\App\Libraries\Backup::FILE_PATTERN, $a['restore_file']) === 1 ? backupsDir($ROOT) . $a['restore_file'] : '';
        if ($error !== '') {
            // keep the upload message
        } elseif ($path === '' || ! is_file($path)) {
            $error = 'Choose a backup from the list or upload one.';
        } elseif (! \App\Libraries\Backup::isDfmsBackup($path)) {
            $error = 'This file is not a DFMS backup (it does not create the users, farms and roles tables).';
        } elseif ($a['old_key'] !== '' && ! preg_match('#^(hex2bin:[0-9a-fA-F]{32,128}|base64:[A-Za-z0-9+/=]{16,})$#', $a['old_key'])) {
            $error = 'The encryption key looks wrong: it starts with hex2bin: or base64:.';
        } elseif ($a['old_secret'] !== '' && ! preg_match('#^[A-Za-z0-9+/=_-]{16,256}$#', $a['old_secret'])) {
            $error = 'The LICENSE_TOKEN_SECRET looks wrong: copy the value without quotes.';
        }
    } elseif (empty($S['existing'])) {
        if (! preg_match('/^[A-Z0-9][A-Z0-9-]{1,39}$/', $a['farm_code'])) {
            $error = 'Farm code: 2–40 letters, numbers or dashes, for example FRM-001.';
        } elseif ($a['demo'] && $a['farm_code'] === 'FRM-001') {
            $error = 'FRM-001 is used by the demo farm. Choose another farm code or untick the demo data.';
        } elseif ($a['farm_name'] === '' || mb_strlen($a['farm_name']) > 180) {
            $error = 'Enter the farm name (up to 180 characters).';
        } elseif ($a['country'] === '') {
            $error = 'Enter the country.';
        } elseif ($a['farm_email'] !== '' && ! filter_var($a['farm_email'], FILTER_VALIDATE_EMAIL)) {
            $error = 'The farm email is not valid.';
        } elseif (! in_array($a['timezone'], DateTimeZone::listIdentifiers(), true)) {
            $error = 'Choose a time zone.';
        } elseif (! isset($CURRENCIES[$a['currency']])) {
            $error = 'Choose a currency.';
        } elseif (! isset($LANGUAGES[$a['locale']])) {
            $error = 'Choose a language.';
        } elseif ($a['fiscal_start_month'] < 1 || $a['fiscal_start_month'] > 12) {
            $error = 'Choose the month the financial year starts.';
        } elseif ($a['admin_name'] === '') {
            $error = 'Enter the administrator\'s name.';
        } elseif (! filter_var($a['admin_email'], FILTER_VALIDATE_EMAIL)) {
            $error = 'Enter a valid administrator email (it is the login).';
        } elseif (strlen($a['admin_password']) < 8 || ! preg_match('/[A-Za-z]/', $a['admin_password']) || ! preg_match('/\d/', $a['admin_password'])) {
            $error = 'The password needs at least 8 characters with letters and numbers.';
        } elseif ($a['admin_password'] !== (string) ($_POST['admin_password2'] ?? '')) {
            $error = 'The two passwords are different.';
        }
    }
    $S['admin_form'] = array_diff_key($a, ['admin_password' => 1, 'old_key' => 1, 'old_secret' => 1]);
    if ($error === '') {
        $S['admin'] = $a;
        header('Location: ?step=4');
        exit;
    }
}

$log = [];
if ($step === 4 && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($S['db'], $S['admin'])) {
    @set_time_limit(0);
    ignore_user_abort(true);
    $d = $S['db'];
    $a = $S['admin'];
    [$m, $err] = connect($d, $ROOT);
    if (! $m) {
        $error = $err;
    } else {
        $m->close();
        require_once $ROOT . '/app/Libraries/Installer.php';

        // 1. .env — the old one is kept as .env.before-install-<date>; its encryption key and license settings are reused.
        //    Without an old file the built-in license server defaults (Installer::LICENSE_KEYS) are written.
        //    When restoring, the old server's secrets (if given) are used, so its stored license stays readable.
        $restore = ($a['mode'] ?? 'new') === 'restore';
        $key     = ($a['old_key'] ?? '') !== '' ? $a['old_key'] : \App\Libraries\Installer::existingValue($ENV, 'encryption.key');
        $license = \App\Libraries\Installer::licenseSettings($ENV, ($a['old_secret'] ?? '') !== '' ? ['LICENSE_TOKEN_SECRET' => $a['old_secret']] : []);
        // Keep the API signing secret so tokens issued before an upgrade stay valid.
        $apiSecret = (string) (\App\Libraries\Installer::existingValue($ENV, 'app.apiSecret') ?? '');
        if ($apiSecret === '') {
            $apiSecret = (string) (getenv('app.apiSecret') ?: '');
        }
        if (is_file($ENV)) {
            @copy($ENV, $ENV . '.before-install-' . date('Ymd-His'));
        }
        if (@file_put_contents($ENV, \App\Libraries\Installer::envFile($d, $key, $license, $apiSecret)) === false) {
            $error = 'Could not write ' . $ENV . '. Make the project folder writable and try again.';
        } else {
            @chmod($ENV, envMode($ROOT));
            $log[] = 'Settings file (.env) written' . ($key ? ' with the ' . (($a['old_key'] ?? '') !== '' ? "old server's" : 'existing') . ' encryption key.' : ' with a new encryption key.');

            // 2. Start CodeIgniter on the new .env and build the database. The installer's session stays open: CodeIgniter's
            //    session service then does not start a second one (Session::start() returns early).
            $existing = (bool) $S['existing'];
            try {
                define('FCPATH', $PUBLIC . DIRECTORY_SEPARATOR);
                chdir(FCPATH);
                require $ROOT . '/app/Config/Paths.php';
                $paths = new Config\Paths();
                require $paths->systemDirectory . '/Boot.php';
                require __DIR__ . '/boot.php';
                InstallerBoot::start($paths);
                if ($restore) {
                    $log      = array_merge($log, \App\Libraries\Installer::restore(backupsDir($ROOT) . $a['restore_file']));
                    $log      = array_merge($log, \App\Libraries\Installer::setup(['restored' => true], true));
                    $existing = true;
                } else {
                    $log = array_merge($log, \App\Libraries\Installer::setup($a, $existing));
                }
                file_put_contents($LOCK, json_encode(['installed_at' => date('c'), 'existing_database' => $existing, 'restored_from' => $restore ? $a['restore_file'] : null, 'database' => $d['db_name']]) . "\n");
                $S['done'] = ['log' => $log, 'base' => $d['base_url'], 'email' => $a['admin_email'] ?? '', 'existing' => $existing, 'restored' => $restore,
                    'license_kept' => $restore && ($a['old_secret'] ?? '') !== ''];
                unset($S['db'], $S['admin'], $S['db_form'], $S['admin_form']);
                header('Location: ?step=5');
                exit;
            } catch (Throwable $e) {
                $error = 'Install stopped: ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . '). Fix the cause and press Install again — finished steps are skipped.';
            }
        }
    }
}

if ($step === 5 && empty($S['done'])) {
    $step = is_file($LOCK) ? 0 : 1;
}
if (in_array($step, [3, 4], true) && empty($S['db'])) {
    $step = 2;
}
if ($step === 4 && empty($S['admin'])) {
    $step = 3;
}
$reqs  = requirements($ROOT);
$reqOk = ! in_array(false, array_column($reqs, 1), true);
if ($step >= 2 && $step <= 4 && ! $reqOk) {
    $step = 1;
}
$df = $S['db_form'] ?? ['db_host' => 'localhost', 'db_port' => 3306, 'db_name' => '', 'db_user' => '', 'base_url' => guessBaseUrl()];
$af = ($S['admin_form'] ?? []) + [
    'farm_code' => 'FRM-001', 'farm_name' => '', 'farm_email' => '', 'farm_phone' => '', 'address' => '', 'city' => '', 'state' => '', 'country' => 'India',
    'postal_code' => '', 'timezone' => 'Asia/Kolkata', 'currency' => 'INR', 'locale' => 'en', 'fiscal_start_month' => 4,
    'admin_name' => '', 'admin_email' => '', 'admin_phone' => '', 'allow_registration' => false, 'demo' => false,
    'mode' => 'new', 'restore_file' => '',
];
$titles    = [1 => 'Requirements', 2 => 'Database', 3 => 'Farm & admin', 4 => 'Install'];
$months    = [1 => 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
    <title>DFMS Installer</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <style>body{background:#eef3ee}.wrap{max-width:800px}.steps .badge{font-weight:500}.req li{display:flex;justify-content:space-between;gap:1rem}.brand{color:#2f6b3a}</style>
</head>
<body>
<div class="wrap mx-auto px-3 py-4">
    <h1 class="h3 mb-1 brand">Dairy Farm Management System — Installer</h1>
    <p class="text-secondary mb-3">Sets up this copy of DFMS on this server.</p>
    <?php if ($step >= 1 && $step <= 4): ?>
        <div class="steps d-flex flex-wrap gap-2 mb-3"><?php foreach ($titles as $n => $t): ?>
            <span class="badge rounded-pill <?= $n === $step ? 'text-bg-success' : ($n < $step ? 'text-bg-secondary' : 'text-bg-light border') ?>"><?= $n ?>. <?= $h($t) ?></span><?php endforeach ?></div>
    <?php endif ?>
    <?php if ($error): ?><div class="alert alert-danger"><?= $h($error) ?></div><?php endif ?>

    <div class="card shadow-sm"><div class="card-body p-4">
    <?php if ($step === 0): ?>
        <h2 class="h5">Already installed</h2>
        <p>This site was installed on <?= $h(json_decode((string) @file_get_contents($LOCK), true)['installed_at'] ?? '') ?>. The installer is locked.</p>
        <?php if (! is_file($ENV)): ?>
            <div class="alert alert-danger">The settings file <code>.env</code> is missing, so the site cannot start. Restore it from your backup
                (or from <code>.env.before-install-…</code> in the project folder). It must contain the original <code>encryption.key</code> and
                <code>LICENSE_TOKEN_SECRET</code>. Only if no copy exists, delete <code>writable/installed.lock</code> and run the installer again
                on the same database: it is detected and upgraded without changing data, but the license must then be activated again.</div>
        <?php endif ?>
        <p class="mb-0">Rename the folder <code>public/installer</code> to <code>public/installer_off</code> (or delete it). To run it again on purpose,
            delete <code>writable/installed.lock</code> first.</p>

    <?php elseif ($step === 1): ?>
        <h2 class="h5">1. Requirements</h2>
        <ul class="list-group req mb-3">
            <?php foreach ($reqs as [$label, $ok]): ?><li class="list-group-item"><span><?= $h($label) ?></span><span class="<?= $ok ? 'text-success' : 'text-danger fw-semibold' ?>"><?= $ok ? '✓' : '✗ fix this' ?></span></li><?php endforeach ?>
        </ul>
        <?php if (is_file($ENV)): ?><div class="alert alert-warning">A settings file (<code>.env</code>) already exists. It will be saved as <code>.env.before-install-…</code> and replaced;
            its encryption key and license settings are kept.</div><?php endif ?>
        <div class="text-end"><?php if ($reqOk): ?><a class="btn btn-success" href="?step=2">Next</a><?php else: ?><a class="btn btn-outline-secondary" href="?step=1">Check again</a><?php endif ?></div>

    <?php elseif ($step === 2): ?>
        <h2 class="h5">2. Database and site address</h2>
        <p class="text-secondary small">For a new installation, use an empty MySQL / MariaDB database. An existing DFMS database can be selected for an in-place upgrade;
            its farms, logins and data are kept.</p>
        <form method="post" action="?step=2" class="row g-3" autocomplete="off">
            <input type="hidden" name="csrf" value="<?= $h($S['csrf']) ?>">
            <div class="col-md-8"><label class="form-label" for="h">Database host</label><input class="form-control" id="h" name="db_host" value="<?= $h($df['db_host']) ?>" required></div>
            <div class="col-md-4"><label class="form-label" for="p">Port</label><input class="form-control" id="p" name="db_port" type="number" value="<?= $h($df['db_port']) ?>" required></div>
            <div class="col-md-4"><label class="form-label" for="n">Database name</label><input class="form-control" id="n" name="db_name" value="<?= $h($df['db_name']) ?>" required></div>
            <div class="col-md-4"><label class="form-label" for="u">User</label><input class="form-control" id="u" name="db_user" value="<?= $h($df['db_user']) ?>" required></div>
            <div class="col-md-4"><label class="form-label" for="pw">Password</label><input class="form-control" id="pw" name="db_pass" type="password"></div>
            <div class="col-12"><label class="form-label" for="b">Site address</label><input class="form-control" id="b" name="base_url" value="<?= $h($df['base_url']) ?>" required>
                <div class="form-text">The address people will open, ending with <code>/</code>. Use <code>https://</code> when the site has a certificate.</div></div>
            <div class="col-12 d-flex justify-content-between"><a class="btn btn-light" href="?step=1">Back</a><button class="btn btn-success">Test and continue</button></div>
        </form>

    <?php elseif ($step === 3): ?>
        <h2 class="h5">3. Farm and administrator — or restore a backup</h2>
        <form method="post" action="?step=3" class="row g-3" autocomplete="off" enctype="multipart/form-data">
            <input type="hidden" name="csrf" value="<?= $h($S['csrf']) ?>">
            <?php if (! empty($S['existing'])): ?>
                <div class="col-12"><div class="alert alert-info mb-0">This database already holds a DFMS installation. It will only be <b>upgraded</b>: missing tables,
                    permissions and settings are added; farms, logins and data are not changed. Log in with your existing account afterwards.</div></div>
            <?php else: $backups = backupFiles($ROOT); $limit = uploadLimit(); ?>
            <div class="col-12">
                <div class="btn-group w-100" role="radiogroup" aria-label="Installation type">
                    <input type="radio" class="btn-check" name="mode" id="modeNew" value="new" <?= $af['mode'] !== 'restore' ? 'checked' : '' ?>>
                    <label class="btn btn-outline-success" for="modeNew">New installation</label>
                    <input type="radio" class="btn-check" name="mode" id="modeRestore" value="restore" <?= $af['mode'] === 'restore' ? 'checked' : '' ?>>
                    <label class="btn btn-outline-success" for="modeRestore">Restore a backup (move from another server)</label>
                </div>
            </div>

            <fieldset class="col-12" id="restoreFields"><div class="row g-3">
                <div class="col-12"><div class="alert alert-info small mb-0">The backup's farms, users and data are loaded into this empty database and brought up to this
                    version. Log in afterwards with an account from the backup. Make a backup on the old server under <b>Administration › Backup &amp; restore</b>.</div></div>
                <?php if ($backups !== []): ?>
                <div class="col-12"><label class="form-label" for="rf">Backup already on this server <span class="text-secondary">(in writable/backups)</span></label>
                    <select class="form-select" id="rf" name="restore_file"><option value="">— choose —</option>
                        <?php foreach ($backups as $name => $time): ?><option value="<?= $h($name) ?>" <?= $name === $af['restore_file'] ? 'selected' : '' ?>><?= $h($name . ' (' . date('d M Y H:i', $time) . ')') ?></option><?php endforeach ?>
                    </select></div>
                <?php endif ?>
                <div class="col-12"><label class="form-label" for="ru"><?= $backups !== [] ? 'Or upload a backup file' : 'Backup file' ?> (.sql)</label>
                    <input class="form-control" id="ru" name="restore_upload" type="file" accept=".sql">
                    <div class="form-text"><?= $limit > 0 ? 'Largest upload this server accepts: ' . $h(\App\Libraries\Backup::sizeLabel($limit)) . '. ' : '' ?>For a larger file, copy it into
                        <code>writable/backups</code> with FTP or the file manager and reload this page.</div></div>
                <div class="col-12"><div class="fw-semibold mt-1">Secrets from the old server <span class="text-secondary fw-normal">(optional)</span></div>
                    <div class="form-text">Copy these two values from the old server's <code>.env</code> so the stored license keeps working. Without them the
                        license must be activated again at <code>/activate</code>.</div></div>
                <div class="col-md-6"><label class="form-label" for="ok"><code>encryption.key</code></label>
                    <input class="form-control font-monospace" id="ok" name="old_key" placeholder="hex2bin:…" autocomplete="off"></div>
                <div class="col-md-6"><label class="form-label" for="os"><code>LICENSE_TOKEN_SECRET</code></label>
                    <input class="form-control font-monospace" id="os" name="old_secret" type="password" autocomplete="off"></div>
            </div></fieldset>

            <fieldset class="col-12" id="newFields"><div class="row g-3">
            <div class="col-12 fw-semibold">First farm</div>
            <div class="col-md-4"><label class="form-label" for="fc">Farm code</label><input class="form-control text-uppercase" id="fc" name="farm_code" maxlength="40" value="<?= $h($af['farm_code']) ?>" required></div>
            <div class="col-md-8"><label class="form-label" for="fn">Farm name</label><input class="form-control" id="fn" name="farm_name" maxlength="180" value="<?= $h($af['farm_name']) ?>" required></div>
            <div class="col-md-6"><label class="form-label" for="fe">Farm email</label><input class="form-control" id="fe" name="farm_email" type="email" value="<?= $h($af['farm_email']) ?>"></div>
            <div class="col-md-6"><label class="form-label" for="fp">Farm phone</label><input class="form-control" id="fp" name="farm_phone" maxlength="30" value="<?= $h($af['farm_phone']) ?>"></div>
            <div class="col-12"><label class="form-label" for="ad">Address</label><input class="form-control" id="ad" name="address" value="<?= $h($af['address']) ?>"></div>
            <div class="col-md-3"><label class="form-label" for="ci">City</label><input class="form-control" id="ci" name="city" maxlength="100" value="<?= $h($af['city']) ?>"></div>
            <div class="col-md-3"><label class="form-label" for="st">State</label><input class="form-control" id="st" name="state" maxlength="100" value="<?= $h($af['state']) ?>"></div>
            <div class="col-md-3"><label class="form-label" for="co">Country</label><input class="form-control" id="co" name="country" maxlength="100" value="<?= $h($af['country']) ?>" required></div>
            <div class="col-md-3"><label class="form-label" for="pc">Postal code</label><input class="form-control" id="pc" name="postal_code" maxlength="20" value="<?= $h($af['postal_code']) ?>"></div>
            <div class="col-md-6"><label class="form-label" for="tz">Time zone</label><select class="form-select" id="tz" name="timezone">
                <?php foreach (DateTimeZone::listIdentifiers() as $tz): ?><option <?= $tz === $af['timezone'] ? 'selected' : '' ?>><?= $h($tz) ?></option><?php endforeach ?></select></div>
            <div class="col-md-6"><label class="form-label" for="cu">Currency</label><select class="form-select" id="cu" name="currency">
                <?php foreach ($CURRENCIES as $code => [$sym, $name]): ?><option value="<?= $h($code) ?>" <?= $code === $af['currency'] ? 'selected' : '' ?>><?= $h($code . ' — ' . $name) ?></option><?php endforeach ?></select></div>
            <div class="col-md-6"><label class="form-label" for="lo">Language</label><select class="form-select" id="lo" name="locale">
                <?php foreach ($LANGUAGES as $code => [$native, $english]): ?><option value="<?= $h($code) ?>" <?= $code === $af['locale'] ? 'selected' : '' ?>><?= $h($english . ' (' . $native . ')') ?></option><?php endforeach ?></select></div>
            <div class="col-md-6"><label class="form-label" for="fy">Financial year starts in</label><select class="form-select" id="fy" name="fiscal_start_month">
                <?php foreach ($months as $n => $name): ?><option value="<?= $n ?>" <?= $n === (int) $af['fiscal_start_month'] ? 'selected' : '' ?>><?= $h($name) ?></option><?php endforeach ?></select></div>

            <div class="col-12"><hr class="my-1"><div class="fw-semibold">Super Administrator login</div></div>
            <div class="col-md-6"><label class="form-label" for="an">Full name</label><input class="form-control" id="an" name="admin_name" maxlength="150" value="<?= $h($af['admin_name']) ?>" required></div>
            <div class="col-md-6"><label class="form-label" for="aph">Mobile <span class="text-secondary">(optional)</span></label><input class="form-control" id="aph" name="admin_phone" maxlength="30" value="<?= $h($af['admin_phone']) ?>"></div>
            <div class="col-12"><label class="form-label" for="ae">Email (the login)</label><input class="form-control" id="ae" name="admin_email" type="email" maxlength="190" value="<?= $h($af['admin_email']) ?>" required></div>
            <div class="col-md-6"><label class="form-label" for="ap">Password</label><input class="form-control" id="ap" name="admin_password" type="password" minlength="8" required autocomplete="new-password">
                <div class="form-text">At least 8 characters, letters and numbers.</div></div>
            <div class="col-md-6"><label class="form-label" for="ap2">Password again</label><input class="form-control" id="ap2" name="admin_password2" type="password" minlength="8" required autocomplete="new-password"></div>
            <div class="col-12"><label class="form-check"><input class="form-check-input" type="checkbox" name="allow_registration" value="1" <?= $af['allow_registration'] ? 'checked' : '' ?>>
                Allow public sign-up on the login page. Leave unticked so only administrators add users (you can change this later in Settings).</label></div>
            <div class="col-12"><label class="form-check"><input class="form-check-input" type="checkbox" name="demo" value="1" <?= $af['demo'] ? 'checked' : '' ?>>
                Also add a <b>demo farm</b> (Green Valley Dairy, FRM-001) with sample animals, masters and demo logins (password <code>Demo@12345</code>).
                For evaluation only — do not tick on a live site.</label></div>
            </div></fieldset>
            <?php endif ?>
            <div class="col-12 d-flex justify-content-between"><a class="btn btn-light" href="?step=2">Back</a><button class="btn btn-success">Continue</button></div>
        </form>
        <script>
        (function () {
            var restore = document.getElementById('modeRestore');
            if (!restore) { return; }
            function show() {
                var on = restore.checked;
                ['restoreFields', 'newFields'].forEach(function (id) {
                    var f = document.getElementById(id), active = (id === 'restoreFields') === on;
                    f.disabled = !active;      // disabled fields are neither validated nor sent
                    f.hidden = !active;
                });
            }
            document.querySelectorAll('input[name=mode]').forEach(function (r) { r.addEventListener('change', show); });
            show();
        })();
        </script>

    <?php elseif ($step === 4): $d = $S['db']; $a = $S['admin']; ?>
        <h2 class="h5">4. Install</h2>
        <table class="table table-sm mb-3"><tbody>
            <tr><th class="text-secondary fw-normal">Site address</th><td><?= $h($d['base_url']) ?></td></tr>
            <tr><th class="text-secondary fw-normal">Database</th><td><?= $h($d['db_name'] . ' on ' . $d['db_host'] . ':' . $d['db_port']) ?></td></tr>
            <tr><th class="text-secondary fw-normal">What happens</th><td><?php if (! empty($S['existing'])): ?>Upgrade the existing installation. A safety backup is taken first; nothing is deleted or changed<?php elseif (($a['mode'] ?? '') === 'restore'): ?>
                Restore the backup <b><?= $h($a['restore_file']) ?></b> into this database and bring it up to this version<?= ($a['old_secret'] ?? '') !== '' ? '' : ' (the license will need to be activated again)' ?><?php else: ?>
                New installation: all tables, roles and permissions, farm <?= $h($a['farm_name'] . ' (' . $a['farm_code'] . ')') ?>, Super Administrator <?= $h($a['admin_email']) ?><?= $a['demo'] ? ', plus the demo farm' : '' ?><?php endif ?></td></tr>        </tbody></table>
        <p class="small text-secondary">This takes up to a minute. Do not close the page.</p>
        <form method="post" action="?step=4" onsubmit="this.querySelector('button').disabled=true;this.querySelector('button').textContent='Installing…'">
            <input type="hidden" name="csrf" value="<?= $h($S['csrf']) ?>">
            <div class="d-flex justify-content-between"><a class="btn btn-light" href="?step=3">Back</a><button class="btn btn-success">Install</button></div>
        </form>

    <?php elseif ($step === 5): $done = $S['done']; ?>
        <h2 class="h5 text-success">Installed</h2>
        <ul><?php foreach ($done['log'] as $l): ?><li><?= $h($l) ?></li><?php endforeach ?></ul>
        <div class="alert alert-warning"><b>Now rename the folder</b> <code>public/installer</code> to <code>public/installer_off</code> (or delete it).
            The installer is locked either way.</div>
        <p>Next steps:</p>
        <ol>
            <li>Activate the license with the license key you received. Until it is active, every page of the site opens the
                activation page<?= ! empty($done['license_kept']) ? ' (the license was carried over from the backup, so this may already be done)' : '' ?>.</li>
            <li>Then log in with <?= ! empty($done['restored']) ? 'an account from the backup' : ($done['existing'] ? 'your existing account' : $h($done['email'])) ?>.</li>
            <li>Schedule the daily jobs from cron (see <code>docs/OPERATIONS.md</code>):<br>
                <code>0 2 * * * cd <?= $h($ROOT) ?> &amp;&amp; php spark dfms:backup</code><br>
                <code>0 6 * * * cd <?= $h($ROOT) ?> &amp;&amp; php spark dfms:reminders</code></li>
            <li>Back up <code>.env</code>: its <code>encryption.key</code> and <code>LICENSE_TOKEN_SECRET</code> must never change.</li>
        </ol>
        <a class="btn btn-success" href="<?= $h($done['base'] . 'activate') ?>">Activate the license</a>
        <?php unset($S['done']); ?>
    <?php endif ?>
    </div></div>
</div>
</body>
</html>
