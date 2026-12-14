<?php

declare(strict_types=1);

namespace App\Commands;

use App\Libraries\Backup;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Throwable;

/**
 * Daily automatic backup: a full SQL dump in writable/backups (auto_backup_*.sql). Only the newest
 * --keep files (default 14) are kept; manual, uploaded and safety backups are never pruned.
 */
class DatabaseBackup extends BaseCommand
{
    public const DEFAULT_KEEP = 14;

    protected $group       = 'DFMS';
    protected $name        = 'dfms:backup';
    protected $description = 'Write a full database backup to writable/backups and prune old automatic backups.';
    protected $usage       = 'dfms:backup [--keep 14]';
    protected $options     = [
        '--keep' => 'How many automatic backups to keep (default 14).',
    ];

    public function run(array $params)
    {
        $keep = CLI::getOption('keep');
        $keep = $keep === null || $keep === true ? self::DEFAULT_KEEP : max(1, (int) $keep);

        try {
            $name = Backup::write(Backup::AUTO);
        } catch (Throwable $e) {
            CLI::error('Backup failed: ' . $e->getMessage());
            log_message('error', 'dfms:backup failed: ' . $e->getMessage());

            return EXIT_ERROR;
        }

        $removed = Backup::prune(Backup::AUTO, $keep);
        $size    = Backup::sizeLabel((int) filesize(Backup::dir() . $name));

        CLI::write(sprintf('Backup written: %s (%s). Old automatic backups removed: %d.', $name, $size, $removed), 'green');

        return EXIT_SUCCESS;
    }
}
