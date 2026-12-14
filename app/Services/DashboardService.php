<?php

declare(strict_types=1);

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use Config\Database;
use Throwable;

class DashboardService
{
    protected BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? Database::connect();
    }

    /**
     * Farm dashboard KPIs. Every aggregate is explicitly farm-scoped.
     *
     * @return array<string, mixed>
     */
    public function summary(int $farmId, string $date): array
    {
        $today = gmdate('Y-m-d');

        try {
            $animals = $this->db->table('animals')
                ->select('status, COUNT(*) AS total')
                ->where('farm_id', $farmId)
                ->groupBy('status')
                ->get()->getResultArray();

            $milkToday = $this->db->table('milk_productions')
                ->select('session, SUM(quantity_litre) AS litres')
                ->where('farm_id', $farmId)
                ->where('production_date', $date)
                ->groupBy('session')
                ->get()->getResultArray();

            $income = $this->db->table('sales_invoices')
                ->selectSum('grand_total', 'total')
                ->where('farm_id', $farmId)
                ->where("status IN ('posted','paid','partial')", null, false)
                ->where('invoice_date >=', date('Y-m-01', strtotime($date)))
                ->where('invoice_date <=', $date)
                ->get()->getRowArray();

            $expense = $this->db->table('expense_vouchers')
                ->selectSum('amount', 'total')
                ->where('farm_id', $farmId)
                ->where("status IN ('posted','paid')", null, false)
                ->where('voucher_date >=', date('Y-m-01', strtotime($date)))
                ->where('voucher_date <=', $date)
                ->get()->getRowArray();

            $alerts = $this->db->table('iot_alerts')
                ->where('farm_id', $farmId)
                ->where('status', 'open')
                ->countAllResults();

            $dueVaccinations = service('healthService')->dueVaccinationCount($farmId, $date);

            $lowStock = $this->db->query(
                'SELECT COUNT(*) AS total FROM (
                    SELECT ip.id, ip.reorder_level,
                           COALESCE(SUM(ib.quantity_available), 0) AS available
                    FROM inventory_products ip
                    LEFT JOIN inventory_batches ib
                        ON ib.product_id = ip.id AND ib.farm_id = ip.farm_id
                    WHERE ip.farm_id = ? AND ip.is_active = 1 AND ip.reorder_level > 0
                    GROUP BY ip.id, ip.reorder_level
                    HAVING available < ip.reorder_level
                ) low_stock',
                [$farmId],
            )->getRowArray();

            $trend = $this->db->table('milk_productions')
                ->select('production_date AS day, SUM(quantity_litre) AS litres')
                ->where('farm_id', $farmId)
                ->where('production_date >=', date('Y-m-d', strtotime('-6 days', strtotime($today))))
                ->where('production_date <=', $date)
                ->groupBy('production_date')
                ->orderBy('production_date', 'ASC')
                ->get()->getResultArray();

            $statusCounts = [];
            foreach ($animals as $row) {
                $statusCounts[$row['status']] = (int) $row['total'];
            }

            $sessions = ['morning' => 0.0, 'evening' => 0.0, 'other' => 0.0];
            foreach ($milkToday as $row) {
                $key = strtolower((string) $row['session']);
                $sessions[$key] = (float) $row['litres'];
            }

            return [
                'date'                 => $date,
                'animals_total'        => array_sum($statusCounts),
                'animals_by_status'    => $statusCounts,
                'milk_today_litres'    => round(array_sum($sessions), 3),
                'milk_by_session'      => $sessions,
                'income_month'         => round((float) ($income['total'] ?? 0), 2),
                'expense_month'        => round((float) ($expense['total'] ?? 0), 2),
                'open_iot_alerts'      => $alerts,
                'vaccinations_due'     => $dueVaccinations,
                'low_stock_items'      => (int) ($lowStock['total'] ?? 0),
                'milk_trend'           => $trend,
            ];
        } catch (Throwable $e) {
            log_message('error', 'Dashboard summary failed: {message}', ['message' => $e->getMessage()]);

            return [
                'date' => $date, 'animals_total' => 0, 'animals_by_status' => [],
                'milk_today_litres' => 0, 'milk_by_session' => [], 'income_month' => 0,
                'expense_month' => 0, 'open_iot_alerts' => 0, 'vaccinations_due' => 0,
                'low_stock_items' => 0, 'milk_trend' => [],
            ];
        }
    }

    /**
     * Cross-farm comparison for administrators. Only farms the user can access
     * are included by the caller.
     *
     * @param list<int> $farmIds
     *
     * @return list<array<string, mixed>>
     */
    public function farmComparison(array $farmIds, string $date): array
    {
        if ($farmIds === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($farmIds), '?'));

        return $this->db->query(
            "SELECT f.id AS farm_id, f.name AS farm_name,
                    (SELECT COUNT(*) FROM animals a WHERE a.farm_id = f.id) AS animals_total,
                    (SELECT COALESCE(SUM(mp.quantity_litre),0) FROM milk_productions mp WHERE mp.farm_id = f.id AND mp.production_date = ?) AS milk_litres
             FROM farms f
             WHERE f.id IN ({$placeholders})
             ORDER BY f.name ASC",
            array_merge([$date], $farmIds),
        )->getResultArray();
    }
}
