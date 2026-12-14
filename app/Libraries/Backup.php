<?php

declare(strict_types=1);

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use RuntimeException;
use Throwable;

/**
 * Database backups: full SQL dumps (structure + data) kept in writable/backups, outside the website.
 *
 * Used by Administration › Backup & restore (BackupController), the daily `php spark dfms:backup` command and the web
 * installer (restore a backup while installing on a new server).
 */
class Backup
{
    /** Safe file names only: no paths, no hidden files. */
    public const FILE_PATTERN = '/^[A-Za-z0-9][A-Za-z0-9_.-]{0,119}\.sql$/';

    /** Prefixes of the files written by DFMS. */
    public const MANUAL = 'dfms_backup';
    public const AUTO   = 'auto_backup';
    public const SAFETY = 'before_restore';

    /** Tables a file must create to count as a DFMS backup. */
    private const REQUIRED_TABLES = ['users', 'farms', 'roles'];

    public static function dir(): string
    {
        $dir = WRITEPATH . 'backups' . DIRECTORY_SEPARATOR;
        if (! is_dir($dir)) {
            // Same rights as the other writable/ folders, so both the web server and cron can write here.
            @mkdir($dir, 0775, true);
            @file_put_contents($dir . 'index.html', '');
            @file_put_contents($dir . '.htaccess', "Require all denied\n");
        }

        return $dir;
    }

    /**
     * Writes a full SQL dump and returns the file name.
     */
    public static function write(string $prefix = self::MANUAL, ?BaseConnection $db = null): string
    {
        @set_time_limit(900);
        $db ??= db_connect();
        $name = $prefix . '_' . date('Y-m-d_H-i-s') . '.sql';
        $path = self::dir() . $name;
        $fh   = @fopen($path, 'wb');

        if ($fh === false) {
            throw new RuntimeException('Cannot write ' . $path . '. Make writable/backups writable by the web server.');
        }

        try {
            fwrite($fh, "-- DFMS database backup\n-- Created " . date('c') . "\n-- Database " . $db->getDatabase() . "\n"
                . "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n\n");

            foreach ($db->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->getResultArray() as $t) {
                $table  = str_replace('`', '', (string) reset($t));
                $create = $db->query('SHOW CREATE TABLE `' . $table . '`')->getRowArray();
                fwrite($fh, "DROP TABLE IF EXISTS `{$table}`;\n" . $create['Create Table'] . ";\n\n");

                $offset = 0;
                while (true) {
                    $rows = $db->query('SELECT * FROM `' . $table . '` LIMIT 500 OFFSET ' . $offset)->getResultArray();
                    if ($rows === []) {
                        break;
                    }
                    $cols = '`' . implode('`,`', array_keys($rows[0])) . '`';
                    $vals = [];
                    foreach ($rows as $r) {
                        $vals[] = '(' . implode(',', array_map(static fn ($v) => $v === null ? 'NULL' : $db->escape((string) $v), $r)) . ')';
                    }
                    fwrite($fh, "INSERT INTO `{$table}` ({$cols}) VALUES\n" . implode(",\n", $vals) . ";\n");
                    $offset += 500;
                }
                fwrite($fh, "\n");
            }

            fwrite($fh, "SET FOREIGN_KEY_CHECKS=1;\n");
        } catch (Throwable $e) {
            fclose($fh);
            @unlink($path);

            throw $e;
        }

        fclose($fh);

        return $name;
    }

    /**
     * Backup files, newest first.
     *
     * @return list<array{name: string, size: int, time: int}>
     */
    public static function files(): array
    {
        $files = [];
        foreach (glob(self::dir() . '*.sql') ?: [] as $f) {
            if (preg_match(self::FILE_PATTERN, basename($f)) === 1) {
                $files[] = ['name' => basename($f), 'size' => (int) filesize($f), 'time' => (int) filemtime($f)];
            }
        }
        usort($files, static fn (array $a, array $b): int => $b['time'] <=> $a['time']);

        return $files;
    }

    /** Full path of a backup file, or null when the name is not safe or the file does not exist. */
    public static function path(string $file): ?string
    {
        if (preg_match(self::FILE_PATTERN, $file) !== 1) {
            return null;
        }
        $path = self::dir() . $file;

        return is_file($path) ? $path : null;
    }

    /** A name for an uploaded file: uploaded_<date>_<cleaned original name>.sql */
    public static function uploadName(string $clientName): string
    {
        $base = preg_replace('/[^A-Za-z0-9_-]+/', '_', pathinfo($clientName, PATHINFO_FILENAME)) ?: 'backup';

        return 'uploaded_' . date('Y-m-d_H-i-s') . '_' . substr(trim($base, '_-') ?: 'backup', 0, 60) . '.sql';
    }

    /** Deletes the oldest "{prefix}_*.sql" files beyond $keep. Returns how many were removed. */
    public static function prune(string $prefix, int $keep): int
    {
        $files = glob(self::dir() . $prefix . '_*.sql') ?: [];
        rsort($files); // names carry the date, newest first
        $n = 0;
        foreach (array_slice($files, max(0, $keep)) as $f) {
            $n += (int) @unlink($f);
        }

        return $n;
    }

    /** Does the file look like a DFMS backup (it creates the core tables)? */
    public static function isDfmsBackup(string $path): bool
    {
        $sql = @file_get_contents($path);
        if ($sql === false) {
            return false;
        }
        foreach (self::REQUIRED_TABLES as $table) {
            if (preg_match('/CREATE TABLE\s+(IF NOT EXISTS\s+)?`?' . $table . '`?\s*\(/i', $sql) !== 1) {
                return false;
            }
        }

        return true;
    }

    /**
     * Replaces the database contents with a backup file. Returns the number of statements run.
     * The caller takes a safety backup first when there is data worth keeping.
     */
    public static function restore(string $path, ?BaseConnection $db = null): int
    {
        @set_time_limit(1800);
        $db ??= db_connect();

        if (! self::isDfmsBackup($path)) {
            throw new RuntimeException('This file is not a DFMS backup (it does not create the users, farms and roles tables).');
        }

        $done = 0;
        $db->query('SET FOREIGN_KEY_CHECKS=0');

        try {
            foreach (self::splitSql((string) file_get_contents($path)) as $stmt) {
                $db->query($stmt);
                $done++;
            }
        } catch (Throwable $e) {
            throw new RuntimeException('Restore stopped after ' . $done . ' statements: ' . $e->getMessage(), 0, $e);
        } finally {
            $db->query('SET FOREIGN_KEY_CHECKS=1');
        }

        return $done;
    }

    /**
     * Splits an SQL dump into statements (handles quoted strings and comments, including mysqldump's).
     *
     * @return list<string>
     */
    public static function splitSql(string $sql): array
    {
        $out = [];
        $buf = '';
        $len = strlen($sql);
        $q   = null;
        for ($i = 0; $i < $len; $i++) {
            $c = $sql[$i];
            if ($q !== null) {
                $buf .= $c;
                if ($c === '\\' && $q !== '`') {
                    $buf .= $sql[++$i] ?? '';
                } elseif ($c === $q) {
                    $q = null;
                }

                continue;
            }
            if ($c === "'" || $c === '"' || $c === '`') {
                $q = $c;
                $buf .= $c;
            } elseif ($c === '-' && ($sql[$i + 1] ?? '') === '-' && in_array($sql[$i + 2] ?? "\n", [' ', "\n", "\r", "\t"], true)) {
                $i = ($nl = strpos($sql, "\n", $i)) === false ? $len : $nl;
            } elseif ($c === '#') {
                $i = ($nl = strpos($sql, "\n", $i)) === false ? $len : $nl;
            } elseif ($c === '/' && ($sql[$i + 1] ?? '') === '*') {
                $end = strpos($sql, '*/', $i + 2);
                $i   = $end === false ? $len : $end + 1;
            } elseif ($c === ';') {
                if (trim($buf) !== '') {
                    $out[] = trim($buf);
                }
                $buf = '';
            } else {
                $buf .= $c;
            }
        }
        if (trim($buf) !== '') {
            $out[] = trim($buf);
        }

        return $out;
    }

    public static function sizeLabel(int $bytes): string
    {
        foreach (['B', 'KB', 'MB', 'GB'] as $unit) {
            if ($bytes < 1024 || $unit === 'GB') {
                return ($unit === 'B' ? $bytes : number_format($bytes, 1)) . ' ' . $unit;
            }
            $bytes /= 1024;
        }

        return (string) $bytes;
    }
}
