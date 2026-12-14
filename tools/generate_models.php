<?php

declare(strict_types=1);

/**
 * One-off generator: rebuilds app/Models/*Model.php from the live schema.
 * Run once with `php tools/generate_models.php`, then delete if desired.
 */

$root = dirname(__DIR__);

// Minimal .env reader: parse_ini_file() chokes on passwords with symbols.
$db     = [];
$section = '';
foreach (file($root . '/.env', FILE_IGNORE_NEW_LINES) as $line) {
    $line = trim($line);

    if ($line === '' || str_starts_with($line, '#') || str_starts_with($line, ';')) {
        continue;
    }

    if (preg_match('/^\[(.+)]$/', $line, $m)) {
        $section = strtolower(trim($m[1]));

        continue;
    }

    if (! str_contains($line, '=')) {
        continue;
    }

    [$key, $value] = explode('=', $line, 2);
    $key   = trim($key);
    $value = trim($value);

    if (strlen($value) >= 2 && ($value[0] === "'" || $value[0] === '"') && $value[0] === substr($value, -1)) {
        $value = substr($value, 1, -1);
    }

    if (preg_match('/^database\.([^.]+)\.(.+)$/', $key, $m)) {
        if ($m[1] === 'default') {
            $db[$m[2]] = $value;
        }

        continue;
    }
}

$host = $db['hostname'] ?? 'localhost';
$user = $db['username'] ?? 'root';
$pass = $db['password'] ?? '';
$name = $db['database'] ?? 'dfms';
$port = (int) ($db['port'] ?? 3306);

$mysqli = new mysqli($host, $user, $pass, $name, $port);
$mysqli->set_charset('utf8mb4');

$tables = [];
$res    = $mysqli->query('SHOW TABLES');
while ($row = $res->fetch_array()) {
    $tables[] = $row[0];
}

function studly(string $value): string
{
    return str_replace(' ', '', ucwords(str_replace('_', ' ', $value)));
}

function snake(string $value): string
{
    return strtolower((string) preg_replace('/(?<!^)[A-Z]/', '_$0', $value));
}

function scalar_quote(string $value): string
{
    return "'" . addslashes($value) . "'";
}

$modelsDir = $root . '/app/Models';
$written   = 0;

foreach ($tables as $table) {
    if ($table === 'migrations') {
        continue;
    }

    $class = studly($table) . 'Model';
    $file  = $modelsDir . '/' . $class . '.php';

    $columns = [];
    $colRes  = $mysqli->query("SHOW COLUMNS FROM `{$table}`");
    while ($col = $colRes->fetch_assoc()) {
        $columns[$col['Field']] = $col;
    }

    $timestamps = isset($columns['created_at']) || isset($columns['updated_at']);
    $hasFarm    = isset($columns['farm_id']);

    $allowed = [];
    $rules   = [];
    $search  = [];

    foreach ($columns as $field => $col) {
        if ($field === 'id' || $field === 'created_at' || $field === 'updated_at' || $field === 'deleted_at') {
            continue;
        }

        $allowed[] = $field;
        $type      = strtolower($col['Type']);
        $nullable  = $col['Null'] === 'YES';
        $default   = $col['Default'];
        $required  = ! $nullable && $default === null && $col['Extra'] !== 'auto_increment';

        $fieldRules = [];
        if ($required) {
            $fieldRules[] = 'required';
        } else {
            $fieldRules[] = 'permit_empty';
        }

        if (preg_match('/^(tinyint|smallint|mediumint|int|bigint)/', $type)) {
            $fieldRules[] = 'integer';
        } elseif (preg_match('/^(decimal|float|double)/', $type)) {
            $fieldRules[] = 'numeric';
        } elseif (str_starts_with($type, 'date') || str_starts_with($type, 'datetime') || str_starts_with($type, 'timestamp')) {
            $fieldRules[] = 'valid_date';
        } elseif (preg_match('/^varchar\((\d+)\)/', $type, $m)) {
            $fieldRules[] = 'max_length[' . $m[1] . ']';
        } elseif (str_starts_with($type, 'char(')) {
            $fieldRules[] = 'max_length[10]';
        } elseif (str_starts_with($type, 'json')) {
            $fieldRules[] = 'valid_json';
        }

        if ($field === 'email' || str_ends_with($field, '_email')) {
            $fieldRules[] = 'valid_email';
        }

        if ($field === 'gender' && $table === 'animals') {
            $fieldRules[] = 'in_list[male,female,unknown]';
        }

        $rules[$field] = implode('|', $fieldRules);

        if (preg_match('/^(varchar|char|text)/', $type) && ! str_ends_with($field, '_json')) {
            $search[] = $field;
        }
    }

    $search = array_slice($search, 0, 6);

    $lines   = [];
    $lines[] = '<?php';
    $lines[] = '';
    $lines[] = 'declare(strict_types=1);';
    $lines[] = '';
    $lines[] = 'namespace App\Models;';
    $lines[] = '';
    $lines[] = '/**';
    $lines[] = ' * Generated from the database schema; keep in sync with migrations.';
    $lines[] = ' */';
    $lines[] = 'class ' . $class . ' extends BaseModel';
    $lines[] = '{';
    $lines[] = '    protected $table = ' . scalar_quote($table) . ';';
    $lines[] = '';
    $lines[] = '    protected $farmScoped = ' . ($hasFarm ? 'true' : 'false') . ';';
    $lines[] = '';
    if ($hasFarm || ! $timestamps) {
        // Explicit timestamp flags for join/ledger tables without both columns.
    }
    if (! isset($columns['created_at'])) {
        $lines[] = "    protected \$createdField = '';";
    }
    if (! isset($columns['updated_at'])) {
        $lines[] = "    protected \$updatedField = '';";
    }
    if (! $timestamps) {
        $lines[] = '    protected $useTimestamps = false;';
    }
    if ($lines[count($lines) - 1] !== '') {
        $lines[] = '';
    }
    $lines[] = '    protected $allowedFields = [';
    foreach ($allowed as $field) {
        $lines[] = '        ' . scalar_quote($field) . ',';
    }
    $lines[] = '    ];';
    $lines[] = '';
    $lines[] = '    /**';
    $lines[] = '     * @var array<string, string>';
    $lines[] = '     */';
    $lines[] = '    protected $validationRules = [';
    foreach ($rules as $field => $rule) {
        $lines[] = '        ' . scalar_quote($field) . ' => ' . scalar_quote($rule) . ',';
    }
    $lines[] = '    ];';
    $lines[] = '';
    $lines[] = '    /**';
    $lines[] = '     * @var list<string>';
    $lines[] = '     */';
    $lines[] = '    protected $searchable = [';
    foreach ($search as $field) {
        $lines[] = '        ' . scalar_quote($field) . ',';
    }
    $lines[] = '    ];';
    $lines[] = '}';
    $lines[] = '';

    file_put_contents($file, implode("\n", $lines));
    $written++;
}

echo "Generated {$written} models.\n";
