<?php

declare(strict_types=1);

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Generates the recurring farm reminders (low stock, expiring batches, overdue
 * invoices, vaccinations due, offline IoT devices).
 *
 * Suggested cron entry (every 15 minutes):
 *   php spark dfms:reminders
 */
class FarmReminders extends BaseCommand
{
    protected $group       = 'DFMS';
    protected $name        = 'dfms:reminders';
    protected $description = 'Generate low-stock, expiry, overdue, vaccination and IoT offline notifications.';
    protected $usage       = 'dfms:reminders [--farm id] [--days 7] [--offline-minutes 120] [--force]';

    protected $options = [
        '--farm'            => 'Only run for this farm id.',
        '--days'            => 'Look-ahead window in days for expiries and vaccinations (default 7).',
        '--offline-minutes' => 'Minutes without a reading before a device is considered offline (default 120).',
        '--force'           => 'Ignore the once-per-day dedupe and create notifications again.',
    ];

    public function run(array $params)
    {
        $farmId        = CLI::getOption('farm');
        $days          = CLI::getOption('days');
        $offline       = CLI::getOption('offline-minutes');
        $force         = CLI::getOption('force') !== null;

        $farmId  = $farmId === null ? null : (int) $farmId;
        $days    = $days === null ? 7 : max(0, (int) $days);
        $offline = $offline === null ? 120 : max(1, (int) $offline);

        $results = service('farmReminderService')->runAll($farmId, date('Y-m-d'), $days, $offline, $force);

        if ($results === []) {
            CLI::write('No active farms matched.', 'yellow');

            return EXIT_SUCCESS;
        }

        $total = 0;

        foreach ($results as $farm => $counts) {
            $total += $counts['notifications'];

            CLI::write(sprintf(
                '%s: %d notification(s) [stock %d, expiry %d, overdue %d, vaccination %d, offline %d]',
                $farm,
                $counts['notifications'],
                $counts['low_stock'],
                $counts['expiring_batches'],
                $counts['overdue_invoices'],
                $counts['vaccinations_due'],
                $counts['devices_offline'],
            ), $counts['notifications'] > 0 ? 'green' : 'light_gray');
        }

        CLI::write(sprintf('Done. %d notification(s) created.', $total), 'green');

        return EXIT_SUCCESS;
    }
}
