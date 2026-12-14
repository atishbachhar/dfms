<?php

declare(strict_types=1);

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use Config\Database;
use DateTimeImmutable;
use DateTimeZone;
use Throwable;

/**
 * Generates the recurring operational reminders described in the blueprint:
 * low stock, expiring batches, overdue customer invoices, vaccinations due and
 * offline IoT devices.
 *
 * One aggregated notification per farm, type and day is created so a cron run
 * every few minutes never floods the inbox. Pass $force to bypass the daily
 * dedupe (useful for a manual re-run or a test).
 */
class FarmReminderService
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? Database::connect();
    }

    /**
     * @return array<string, array<string, int>>
     */
    public function runAll(?int $farmId = null, ?string $today = null, int $days = 7, int $offlineMinutes = 120, bool $force = false): array
    {
        $today = $today ?? date('Y-m-d');
        $days  = max(0, $days);

        $builder = $this->db->table('farms')->select('id, name')->where('status', 'active');

        if ($farmId !== null) {
            $builder->where('id', $farmId);
        }

        $results = [];

        foreach ($builder->orderBy('id', 'ASC')->get()->getResultArray() as $farm) {
            $id = (int) $farm['id'];

            $results[(string) $farm['name']] = $this->runForFarm($id, $today, $days, $offlineMinutes, $force);
        }

        return $results;
    }

    /**
     * @return array<string, int>
     */
    public function runForFarm(int $farmId, string $today, int $days = 7, int $offlineMinutes = 120, bool $force = false): array
    {
        $counts = [
            'low_stock'       => 0,
            'expiring_batches'=> 0,
            'overdue_invoices'=> 0,
            'vaccinations_due'=> 0,
            'devices_offline' => 0,
            'notifications'   => 0,
        ];

        try {
            $counts['low_stock']        = $this->lowStock($farmId, $today, $force) ? 1 : 0;
            $counts['expiring_batches'] = $this->expiringBatches($farmId, $today, $days, $force) ? 1 : 0;
            $counts['overdue_invoices'] = $this->overdueInvoices($farmId, $today, $force) ? 1 : 0;
            $counts['vaccinations_due'] = $this->vaccinationsDue($farmId, $today, $days, $force) ? 1 : 0;
            $counts['devices_offline']  = $this->devicesOffline($farmId, $today, $offlineMinutes, $force) ? 1 : 0;
        } catch (Throwable $e) {
            log_message('error', 'Farm reminders failed for farm {farm}: {message}', [
                'farm'    => $farmId,
                'message' => $e->getMessage(),
            ]);
        }

        $counts['notifications'] = $counts['low_stock'] + $counts['expiring_batches']
            + $counts['overdue_invoices'] + $counts['vaccinations_due'] + $counts['devices_offline'];

        return $counts;
    }

    private function lowStock(int $farmId, string $today, bool $force): bool
    {
        $rows = $this->db->query(
            'SELECT ip.name, ip.unit, ip.reorder_level,
                    COALESCE(SUM(ib.quantity_available), 0) AS available
             FROM inventory_products ip
             LEFT JOIN inventory_batches ib
                 ON ib.product_id = ip.id AND ib.farm_id = ip.farm_id
             WHERE ip.farm_id = ? AND ip.is_active = 1 AND ip.reorder_level > 0
             GROUP BY ip.id, ip.name, ip.unit, ip.reorder_level
             HAVING available < ip.reorder_level
             ORDER BY ip.name ASC',
            [$farmId],
        )->getResultArray();

        if ($rows === []) {
            return false;
        }

        $names = array_map(static fn (array $row): string => (string) $row['name'], array_slice($rows, 0, 5));

        return $this->notifyOnce($farmId, 'reminder.low_stock', $today, $force, [
            'title'   => lang('DFMS.reminder.low_stock_title'),
            'message' => lang('DFMS.reminder.low_stock_message', [count($rows), implode(', ', $names)]),
            'data'    => ['count' => count($rows), 'products' => $names],
        ]);
    }

    private function expiringBatches(int $farmId, string $today, int $days, bool $force): bool
    {
        $until = date('Y-m-d', strtotime($today . ' +' . max(0, $days) . ' days'));

        $row = $this->db->query(
            'SELECT COUNT(*) AS batches, MIN(expiry_date) AS earliest
             FROM inventory_batches
             WHERE farm_id = ? AND quantity_available > 0
               AND expiry_date IS NOT NULL AND expiry_date <= ?',
            [$farmId, $until],
        )->getRowArray();

        $count = (int) ($row['batches'] ?? 0);

        if ($count === 0) {
            return false;
        }

        return $this->notifyOnce($farmId, 'reminder.expiring_batches', $today, $force, [
            'title'   => lang('DFMS.reminder.expiring_title'),
            'message' => lang('DFMS.reminder.expiring_message', [$count, $days, (string) ($row['earliest'] ?? '')]),
            'data'    => ['count' => $count, 'earliest' => $row['earliest'] ?? null],
        ]);
    }

    private function overdueInvoices(int $farmId, string $today, bool $force): bool
    {
        $row = $this->db->query(
            "SELECT COUNT(*) AS invoices, COALESCE(SUM(balance_due), 0) AS outstanding
             FROM sales_invoices
             WHERE farm_id = ? AND status IN ('posted', 'partial')
               AND balance_due > 0 AND due_date IS NOT NULL AND due_date < ?",
            [$farmId, $today],
        )->getRowArray();

        $count = (int) ($row['invoices'] ?? 0);

        if ($count === 0) {
            return false;
        }

        return $this->notifyOnce($farmId, 'reminder.overdue_invoices', $today, $force, [
            'title'   => lang('DFMS.reminder.overdue_title'),
            'message' => lang('DFMS.reminder.overdue_message', [$count, number_format((float) ($row['outstanding'] ?? 0), 2, '.', '')]),
            'data'    => ['count' => $count, 'outstanding' => (float) ($row['outstanding'] ?? 0)],
        ]);
    }

    private function vaccinationsDue(int $farmId, string $today, int $days, bool $force): bool
    {
        $count = service('healthService')->dueVaccinationCount($farmId, $today, $days);

        if ($count === 0) {
            return false;
        }

        return $this->notifyOnce($farmId, 'reminder.vaccinations_due', $today, $force, [
            'title'   => lang('DFMS.reminder.vaccination_title'),
            'message' => lang('DFMS.reminder.vaccination_message', [$count, $days]),
            'data'    => ['count' => $count, 'ahead_days' => $days],
        ]);
    }

    private function devicesOffline(int $farmId, string $today, int $offlineMinutes, bool $force): bool
    {
        $cutoff = date('Y-m-d H:i:s', strtotime($today . ' -' . max(1, $offlineMinutes) . ' minutes'));

        $count = $this->db->table('iot_devices')
            ->where('farm_id', $farmId)
            ->where('status', 'active')
            ->where('COALESCE(last_seen_at, created_at) <', $cutoff)
            ->countAllResults();

        if ($count === 0) {
            return false;
        }

        return $this->notifyOnce($farmId, 'reminder.iot_offline', $today, $force, [
            'title'   => lang('DFMS.reminder.iot_offline_title'),
            'message' => lang('DFMS.reminder.iot_offline_message', [$count, $offlineMinutes]),
            'data'    => ['count' => $count, 'offline_minutes' => $offlineMinutes],
        ]);
    }

    /**
     * @param array{title: string, message: string, data: array<string, mixed>} $notification
     */
    private function notifyOnce(int $farmId, string $type, string $today, bool $force, array $notification): bool
    {
        if (! $force && $this->alreadyNotified($farmId, $type, $today)) {
            return false;
        }

        service('notificationService')->notify(
            $farmId,
            null,
            $type,
            $notification['title'],
            $notification['message'],
            $notification['data'] + ['date' => $today],
        );

        return true;
    }

    private function alreadyNotified(int $farmId, string $type, string $today): bool
    {
        // Notifications store UTC timestamps, so convert local midnight to UTC
        // before deciding whether this farm already has today's reminder.
        $localMidnight = new DateTimeImmutable($today . ' 00:00:00', new DateTimeZone(date_default_timezone_get()));
        $utcMidnight   = $localMidnight->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');

        return $this->db->table('notifications')
            ->where('farm_id', $farmId)
            ->where('type', $type)
            ->where('created_at >=', $utcMidnight)
            ->countAllResults() > 0;
    }
}
