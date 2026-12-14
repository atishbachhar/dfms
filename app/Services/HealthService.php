<?php

declare(strict_types=1);

namespace App\Services;

use App\Libraries\Money;
use CodeIgniter\Database\BaseConnection;
use DomainException;

/**
 * Treatments and vaccinations that use medicines from stock.
 *
 * Every medicine is a batch-tracked stock item (medicines.inventory_product_id).
 * Medicine given in a treatment or vaccination is taken from stock at batch
 * cost (earliest expiry first, expired batches never used) and posted
 * Dr Veterinary Expense / Cr Inventory. The record carries the cost.
 *
 * A record entered by mistake is reversed, never deleted: the medicine goes
 * back to the batches it came from at the same cost and the journal is
 * reversed (dated the day of the reversal).
 */
class HealthService extends DocumentService
{
    public const VET_EXPENSE_CODE = '6100';

    public const RECORD_TYPES = ['illness', 'injury', 'treatment', 'checkup', 'deworming', 'surgery', 'other'];

    public const STATUSES = ['open', 'treated', 'closed'];

    public const MAX_LINES = 20;

    /** Status of a treatment reversed as a mistake (not one of the progress STATUSES). */
    public const REVERSED = 'reversed';

    protected InventoryService $inventory;

    public function __construct(?BaseConnection $db = null, ?AccountingService $accounting = null, ?InventoryService $inventory = null)
    {
        parent::__construct($db, $accounting);
        $this->inventory = $inventory ?? service('inventoryService');
    }

    // ---------------------------------------------------------------------
    // Stock link
    // ---------------------------------------------------------------------

    /**
     * Ensure a medicine has its stock item; idempotent. Returns the inventory product id.
     */
    public function linkToStock(int $farmId, int $medicineId): int
    {
        $medicine = $this->db->table('medicines')->where('farm_id', $farmId)->where('id', $medicineId)->get()->getRowArray();

        if ($medicine === null) {
            throw new DomainException(lang('DFMS.health.error.medicine_not_found'));
        }

        if (! empty($medicine['inventory_product_id'])) {
            return (int) $medicine['inventory_product_id'];
        }

        $now      = gmdate('Y-m-d H:i:s');
        $existing = $this->db->table('inventory_products')
            ->where(['farm_id' => $farmId, 'sku' => $medicine['sku'], 'unit' => $medicine['unit']])
            ->get()->getRowArray();

        $free = $existing !== null
            && $this->db->table('medicines')->where('inventory_product_id', $existing['id'])->countAllResults() === 0
            && $this->db->table('feed_products')->where('inventory_product_id', $existing['id'])->countAllResults() === 0;

        if ($free) {
            $stockId = (int) $existing['id'];
        } else {
            $sku = (string) $medicine['sku'];

            if ($this->db->table('inventory_products')->where(['farm_id' => $farmId, 'sku' => $sku])->countAllResults() > 0) {
                $sku = mb_substr($sku, 0, 55) . '-MED';
            }

            $this->db->table('inventory_products')->insert([
                'farm_id'       => $farmId,
                'sku'           => $sku,
                'name'          => $medicine['name'],
                'category_id'   => $this->medicineCategory($farmId, $now),
                'unit'          => $medicine['unit'],
                'track_batch'   => 1,
                'reorder_level' => $medicine['reorder_level'] ?? '0.000',
                'is_active'     => 1,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
            $stockId = (int) $this->db->insertID();
        }

        $this->db->table('medicines')->where('id', $medicineId)->update(['inventory_product_id' => $stockId, 'updated_at' => $now]);

        return $stockId;
    }

    /**
     * Active medicines with their usable (non-expired) stock.
     *
     * @return list<array<string, mixed>>
     */
    public function medicinesWithStock(int $farmId): array
    {
        $rows = $this->db->table('medicines')->select('id, sku, name, unit, inventory_product_id')
            ->where('farm_id', $farmId)->where('is_active', 1)->orderBy('name')->get()->getResultArray();

        foreach ($rows as &$row) {
            if (empty($row['inventory_product_id'])) {
                $row['inventory_product_id'] = $this->linkToStock($farmId, (int) $row['id']);
            }
        }
        unset($row);

        $usable = $this->inventory->usableStock($farmId, array_map(static fn (array $r): int => (int) $r['inventory_product_id'], $rows));

        foreach ($rows as &$row) {
            $row['available'] = Money::fromMilli($usable[(int) $row['inventory_product_id']] ?? 0);
        }
        unset($row);

        return $rows;
    }

    // ---------------------------------------------------------------------
    // Treatments
    // ---------------------------------------------------------------------

    /**
     * Record a health record with the medicines given.
     *
     * @param array<string, mixed>             $data  animal_id, record_date, record_type, symptoms, diagnosis, treatment, veterinarian_id, follow_up_date, status
     * @param list<array<string, mixed>>       $lines medicine_id, quantity, dosage, frequency, duration_days
     *
     * @return int health record id
     */
    public function recordTreatment(int $farmId, int $userId, array $data, array $lines): int
    {
        $date = $this->date((string) ($data['record_date'] ?? ''), 'record_date');
        $this->inventory->assertNotFuture($date);

        $animalId = $this->activeAnimal($farmId, (int) ($data['animal_id'] ?? 0));
        $type     = (string) ($data['record_type'] ?? '');
        $status   = (string) ($data['status'] ?? 'open');

        if (! in_array($type, self::RECORD_TYPES, true)) {
            throw new DomainException(lang('DFMS.health.error.record_type'));
        }

        if (! in_array($status, self::STATUSES, true)) {
            throw new DomainException(lang('DFMS.health.error.status'));
        }

        $followUp = $this->followUp($data['follow_up_date'] ?? null, $date);
        $vetId    = $this->employee($farmId, (int) ($data['veterinarian_id'] ?? 0));
        $lines    = $this->treatmentLines($farmId, $lines);
        $accounts = $lines === [] ? [] : $this->expenseAccounts($farmId);

        return $this->transaction(function () use ($farmId, $userId, $date, $animalId, $type, $status, $followUp, $vetId, $lines, $accounts, $data): int {
            $now = gmdate('Y-m-d H:i:s');

            $this->db->table('health_records')->insert([
                'farm_id'         => $farmId,
                'animal_id'       => $animalId,
                'record_date'     => $date,
                'record_type'     => $type,
                'symptoms'        => $this->text($data['symptoms'] ?? null),
                'diagnosis'       => $this->text($data['diagnosis'] ?? null),
                'treatment'       => $this->text($data['treatment'] ?? null),
                'veterinarian_id' => $vetId,
                'follow_up_date'  => $followUp,
                'status'          => $status,
                'cost'            => '0.00',
                'created_at'      => $now,
                'updated_at'      => $now,
            ]);
            $recordId = (int) $this->db->insertID();
            $total    = 0;
            $names    = [];

            foreach ($lines as $line) {
                $this->db->table('health_record_medicines')->insert([
                    'farm_id'          => $farmId,
                    'health_record_id' => $recordId,
                    'medicine_id'      => $line['medicine_id'],
                    'dosage'           => $line['dosage'],
                    'frequency'        => $line['frequency'],
                    'duration_days'    => $line['duration_days'],
                    'quantity'         => Money::fromMilli($line['quantity']),
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ]);
                $lineId = (int) $this->db->insertID();

                $result = $this->inventory->consumeStock($farmId, $userId, $line['product'], $line['quantity'], $date, [
                    'type'           => 'medicine_issue',
                    'reference_type' => 'health_record',
                    'reference_id'   => $recordId,
                ]);

                $this->db->table('health_record_medicines')->where('id', $lineId)->update([
                    'unit_cost' => Money::fromPaise(Money::divRound($result['value'] * 1000, $line['quantity'])),
                    'line_cost' => Money::fromPaise($result['value']),
                ]);

                $total  += $result['value'];
                $names[] = $line['name'];
            }

            $journalId = $this->postJournal($farmId, $userId, $date, $total, $accounts, 'Treatment ' . $this->animalCode($animalId), $names, 'health_record', $recordId);

            $this->db->table('health_records')->where('id', $recordId)->update([
                'cost'             => Money::fromPaise($total),
                'journal_entry_id' => $journalId,
            ]);

            service('auditService')->log('create', 'health_records', $recordId, null, [
                'animal_id' => $animalId, 'medicines' => count($lines), 'cost' => Money::fromPaise($total), 'journal_id' => $journalId,
            ], $farmId);

            return $recordId;
        });
    }

    /**
     * Progress a treatment (status, follow-up date, notes). Medicines and cost never change here.
     */
    public function updateTreatment(int $farmId, int $recordId, array $data): void
    {
        $status = (string) ($data['status'] ?? '');

        if (! in_array($status, self::STATUSES, true)) {
            throw new DomainException(lang('DFMS.health.error.status'));
        }

        $this->transaction(function () use ($farmId, $recordId, $status, $data): void {
            $record   = $this->lockRow('health_records', $farmId, $recordId);

            if ($record === null) {
                throw new DomainException(lang('DFMS.health.error.record_not_found'));
            }

            if ($record['status'] === self::REVERSED) {
                throw new DomainException(lang('DFMS.health.error.reversed_locked'));
            }

            $followUp = $this->followUp($data['follow_up_date'] ?? null, (string) $record['record_date']);
            $after    = [
                'status'         => $status,
                'follow_up_date' => $followUp,
                'treatment'      => $this->text($data['treatment'] ?? $record['treatment']),
                'updated_at'     => gmdate('Y-m-d H:i:s'),
            ];

            $this->db->table('health_records')->where('id', $recordId)->update($after);
            service('auditService')->log('update', 'health_records', $recordId, array_intersect_key($record, $after), $after, $farmId);
        });
    }

    /**
     * Health record with animal, vet and medicine lines.
     *
     * @return array{record: array<string, mixed>, lines: list<array<string, mixed>>}
     */
    public function treatment(int $farmId, int $recordId): array
    {
        $record = $this->db->table('health_records h')
            ->select('h.*, a.animal_code, a.name AS animal_name, e.name AS veterinarian_name, j.journal_no, rj.journal_no AS reversal_no, ru.name AS reversed_by_name')
            ->join('animals a', 'a.id = h.animal_id AND a.farm_id = h.farm_id', 'left')
            ->join('employees e', 'e.id = h.veterinarian_id AND e.farm_id = h.farm_id', 'left')
            ->join('journal_entries j', 'j.id = h.journal_entry_id', 'left')
            ->join('journal_entries rj', 'rj.id = h.reversal_journal_id', 'left')
            ->join('users ru', 'ru.id = h.reversed_by', 'left')
            ->where('h.farm_id', $farmId)->where('h.id', $recordId)
            ->get()->getRowArray();

        if ($record === null) {
            throw new DomainException(lang('DFMS.health.error.record_not_found'));
        }

        $lines = $this->db->table('health_record_medicines l')
            ->select('l.*, m.name AS medicine_name, m.sku, m.unit')
            ->join('medicines m', 'm.id = l.medicine_id', 'left')
            ->where('l.farm_id', $farmId)->where('l.health_record_id', $recordId)
            ->orderBy('l.id')->get()->getResultArray();

        return ['record' => $record, 'lines' => $lines];
    }

    // ---------------------------------------------------------------------
    // Reversal of mistakes
    // ---------------------------------------------------------------------

    /**
     * Reverse a treatment recorded by mistake: medicine back to stock,
     * vet expense journal reversed, record marked reversed (kept for audit).
     */
    public function reverseTreatment(int $farmId, int $userId, int $recordId, string $reason): void
    {
        $reason = $this->reversalReason($reason);

        $this->transaction(function () use ($farmId, $userId, $recordId, $reason): void {
            $record = $this->lockRow('health_records', $farmId, $recordId);

            if ($record === null) {
                throw new DomainException(lang('DFMS.health.error.record_not_found'));
            }

            if ($record['status'] === self::REVERSED || $record['reversed_at'] !== null) {
                throw new DomainException(lang('DFMS.health.error.already_reversed'));
            }

            $this->undo($farmId, $userId, 'health_records', 'health_record', $record, self::REVERSED, $reason);
        });
    }

    /**
     * Reverse a vaccination recorded by mistake. It is marked cancelled, so
     * the animal's earlier vaccination (if any) drives the due list again.
     */
    public function reverseVaccination(int $farmId, int $userId, int $recordId, string $reason): void
    {
        $reason = $this->reversalReason($reason);

        $this->transaction(function () use ($farmId, $userId, $recordId, $reason): void {
            $record = $this->lockRow('vaccination_records', $farmId, $recordId);

            if ($record === null) {
                throw new DomainException(lang('DFMS.health.error.vaccination_not_found'));
            }

            if ($record['status'] === 'cancelled' || $record['reversed_at'] !== null) {
                throw new DomainException(lang('DFMS.health.error.already_reversed'));
            }

            $this->undo($farmId, $userId, 'vaccination_records', 'vaccination_record', $record, 'cancelled', $reason);
        });
    }

    /**
     * Vaccination record with animal, vaccine, medicine and journals.
     *
     * @return array<string, mixed>
     */
    public function vaccination(int $farmId, int $recordId): array
    {
        $record = $this->db->table('vaccination_records vr')
            ->select('vr.*, a.animal_code, a.name AS animal_name, v.name AS vaccine_name, m.name AS medicine_name, m.unit AS medicine_unit,
                      e.name AS administered_by_name, j.journal_no, rj.journal_no AS reversal_no, ru.name AS reversed_by_name')
            ->join('animals a', 'a.id = vr.animal_id AND a.farm_id = vr.farm_id', 'left')
            ->join('vaccines v', 'v.id = vr.vaccine_id', 'left')
            ->join('medicines m', 'm.id = vr.medicine_id', 'left')
            ->join('employees e', 'e.id = vr.administered_by AND e.farm_id = vr.farm_id', 'left')
            ->join('journal_entries j', 'j.id = vr.journal_entry_id', 'left')
            ->join('journal_entries rj', 'rj.id = vr.reversal_journal_id', 'left')
            ->join('users ru', 'ru.id = vr.reversed_by', 'left')
            ->where('vr.farm_id', $farmId)->where('vr.id', $recordId)
            ->get()->getRowArray();

        if ($record === null) {
            throw new DomainException(lang('DFMS.health.error.vaccination_not_found'));
        }

        return $record;
    }

    private function reversalReason(string $reason): string
    {
        $reason = mb_substr(trim($reason), 0, 255);

        if ($reason === '') {
            throw new DomainException(lang('DFMS.health.error.reason_required'));
        }

        return $reason;
    }

    /**
     * Return the record's medicine to stock, reverse its journal and mark it.
     *
     * @param array<string, mixed> $record locked row
     */
    private function undo(int $farmId, int $userId, string $table, string $referenceType, array $record, string $status, string $reason): void
    {
        $recordId = (int) $record['id'];
        $value    = $this->returnStock($farmId, $userId, $referenceType, $recordId);

        if ($value !== Money::toPaise($record['cost'] ?? 0)) {
            // Stock history no longer matches the cost posted: refuse rather than unbalance the books.
            throw new DomainException(lang('DFMS.health.error.reversal_mismatch'));
        }

        $reversalId = $this->reverseCostJournal($record['journal_entry_id'] ?? null, $userId);
        $now        = gmdate('Y-m-d H:i:s');
        $after      = [
            'status'              => $status,
            'reversed_at'         => $now,
            'reversed_by'         => $userId,
            'reversal_reason'     => $reason,
            'reversal_journal_id' => $reversalId,
            'updated_at'          => $now,
        ];

        $this->db->table($table)->where('id', $recordId)->update($after);
        service('auditService')->log('reverse', $table, $recordId, ['status' => $record['status']], $after + ['stock_value_returned' => Money::fromPaise($value)], $farmId, $userId);
    }

    /**
     * Put medicine taken for a record back into the same batches at the same
     * cost, with a "medicine_return" ledger row each. Returns the value in paise.
     */
    private function returnStock(int $farmId, int $userId, string $referenceType, int $referenceId): int
    {
        $issues = $this->db->table('stock_transactions')
            ->where(['farm_id' => $farmId, 'reference_type' => $referenceType, 'reference_id' => $referenceId, 'transaction_type' => 'medicine_issue'])
            ->where('quantity_out >', 0)
            ->orderBy('id')->get()->getResultArray();

        $now   = gmdate('Y-m-d H:i:s');
        $value = 0;

        foreach ($issues as $issue) {
            $qty   = Money::toMilli($issue['quantity_out']);
            $cost  = Money::toPaise($issue['unit_cost']);
            $batch = $this->lockRow('inventory_batches', $farmId, (int) $issue['batch_id']);

            if ($batch === null) {
                throw new DomainException(lang('DFMS.health.error.batch_missing'));
            }

            $this->db->table('inventory_batches')->where('id', $batch['id'])->update([
                'quantity_available' => Money::fromMilli(Money::toMilli($batch['quantity_available']) + $qty),
                'updated_at'         => $now,
            ]);

            $this->db->table('stock_transactions')->insert([
                'farm_id'          => $farmId,
                'product_id'       => (int) $issue['product_id'],
                'batch_id'         => (int) $batch['id'],
                'transaction_date' => date('Y-m-d') . ' ' . gmdate('H:i:s'),
                'transaction_type' => 'medicine_return',
                'quantity_in'      => Money::fromMilli($qty),
                'quantity_out'     => '0.000',
                'unit_cost'        => Money::fromPaise($cost),
                'reference_type'   => $referenceType,
                'reference_id'     => $referenceId,
                'created_by'       => $userId,
                'created_at'       => $now,
                'updated_at'       => $now,
            ]);

            $value += Money::extend($qty, $cost);
        }

        return $value;
    }

    /**
     * Reverse the vet expense journal. When someone already reversed it in
     * finance, link that reversal instead of reversing twice.
     */
    private function reverseCostJournal(mixed $journalId, int $userId): ?int
    {
        $journalId = (int) ($journalId ?? 0);

        if ($journalId <= 0) {
            return null;
        }

        $journal = $this->db->table('journal_entries')->where('id', $journalId)->get()->getRowArray();

        if ($journal !== null && $journal['status'] === 'reversed') {
            $existing = $this->db->table('journal_entries')->select('id')
                ->where(['source_type' => 'journal_reversal', 'source_id' => $journalId])->orderBy('id', 'DESC')->get()->getRow();

            return $existing === null ? null : (int) $existing->id;
        }

        return $this->accounting->reverseJournal($journalId, $userId);
    }

    // ---------------------------------------------------------------------
    // Vaccinations
    // ---------------------------------------------------------------------

    /**
     * Record a vaccination. The vaccine stock item (a medicine) and quantity are
     * optional; when given, stock is consumed and the cost posted. A blank next
     * due date follows the vaccine's recommended interval.
     *
     * @param array<string, mixed> $data animal_id, vaccine_id, administered_at, batch_no, dose, next_due_date, administered_by, medicine_id, quantity_used
     *
     * @return int vaccination record id
     */
    public function recordVaccination(int $farmId, int $userId, array $data): int
    {
        $date = $this->date((string) ($data['administered_at'] ?? ''), 'administered_at');
        $this->inventory->assertNotFuture($date);

        $animalId = $this->activeAnimal($farmId, (int) ($data['animal_id'] ?? 0));
        $vaccine  = $this->db->table('vaccines')->where('id', (int) ($data['vaccine_id'] ?? 0))->where('is_active', 1)->get()->getRowArray();

        if ($vaccine === null) {
            throw new DomainException(lang('DFMS.health.error.vaccine_not_found'));
        }

        $nextDue = trim((string) ($data['next_due_date'] ?? ''));

        if ($nextDue !== '') {
            $nextDue = $this->date($nextDue, 'next_due_date');

            if ($nextDue <= $date) {
                throw new DomainException(lang('DFMS.health.error.next_due_before'));
            }
        } else {
            $nextDue = self::nextDueDate($date, (int) $vaccine['recommended_interval_days']);
        }

        $byId       = $this->employee($farmId, (int) ($data['administered_by'] ?? 0));
        $medicineId = (int) ($data['medicine_id'] ?? 0);
        $qtyRaw     = trim((string) ($data['quantity_used'] ?? ''));
        $line       = null;

        if ($medicineId > 0 || $qtyRaw !== '') {
            [$line] = $this->treatmentLines($farmId, [['medicine_id' => $medicineId, 'quantity' => $qtyRaw, 'dosage' => (string) ($data['dose'] ?? '')]], false);
        }

        $accounts = $line === null ? [] : $this->expenseAccounts($farmId);

        return $this->transaction(function () use ($farmId, $userId, $date, $animalId, $vaccine, $nextDue, $byId, $line, $accounts, $data): int {
            $now = gmdate('Y-m-d H:i:s');

            $this->db->table('vaccination_records')->insert([
                'farm_id'         => $farmId,
                'animal_id'       => $animalId,
                'vaccine_id'      => (int) $vaccine['id'],
                'administered_at' => $date,
                'batch_no'        => $this->text($data['batch_no'] ?? null, 80),
                'dose'            => $this->text($data['dose'] ?? null, 80),
                'medicine_id'     => $line['medicine_id'] ?? null,
                'quantity_used'   => $line === null ? null : Money::fromMilli($line['quantity']),
                'cost'            => '0.00',
                'next_due_date'   => $nextDue,
                'administered_by' => $byId,
                'status'          => 'completed',
                'created_at'      => $now,
                'updated_at'      => $now,
            ]);
            $recordId  = (int) $this->db->insertID();
            $value     = 0;
            $journalId = null;

            if ($line !== null) {
                $value = $this->inventory->consumeStock($farmId, $userId, $line['product'], $line['quantity'], $date, [
                    'type'           => 'medicine_issue',
                    'reference_type' => 'vaccination_record',
                    'reference_id'   => $recordId,
                ])['value'];

                $journalId = $this->postJournal($farmId, $userId, $date, $value, $accounts, 'Vaccination ' . $vaccine['name'] . ' ' . $this->animalCode($animalId), [$line['name']], 'vaccination_record', $recordId);
            }

            $this->db->table('vaccination_records')->where('id', $recordId)->update([
                'cost'             => Money::fromPaise($value),
                'journal_entry_id' => $journalId,
            ]);

            service('auditService')->log('create', 'vaccination_records', $recordId, null, [
                'animal_id' => $animalId, 'vaccine_id' => (int) $vaccine['id'], 'next_due_date' => $nextDue, 'cost' => Money::fromPaise($value),
            ], $farmId);

            return $recordId;
        });
    }

    /**
     * Next due date from the vaccine interval; null when the vaccine is one-off (interval 0).
     */
    public static function nextDueDate(string $administeredAt, int $intervalDays): ?string
    {
        if ($intervalDays <= 0) {
            return null;
        }

        return date('Y-m-d', strtotime($administeredAt . ' +' . $intervalDays . ' days'));
    }

    /**
     * Vaccinations falling due: per animal and vaccine only the latest dose
     * counts, so a dose given since clears the reminder. Active animals only.
     *
     * @return list<array<string, mixed>>
     */
    public function dueVaccinations(int $farmId, string $onDate, int $aheadDays = 0): array
    {
        return $this->dueQuery($farmId, $onDate, $aheadDays)
            ->select('vr.id, vr.animal_id, vr.vaccine_id, vr.administered_at, vr.dose, vr.next_due_date, a.animal_code, a.name AS animal_name, v.name AS vaccine_name')
            ->orderBy('vr.next_due_date', 'ASC')->orderBy('a.animal_code', 'ASC')
            ->get()->getResultArray();
    }

    public function dueVaccinationCount(int $farmId, string $onDate, int $aheadDays = 0): int
    {
        return $this->dueQuery($farmId, $onDate, $aheadDays)->countAllResults();
    }

    // ---------------------------------------------------------------------
    // Internals
    // ---------------------------------------------------------------------

    private function dueQuery(int $farmId, string $onDate, int $aheadDays): \CodeIgniter\Database\BaseBuilder
    {
        $until = date('Y-m-d', strtotime($onDate . ' +' . max(0, $aheadDays) . ' days'));

        return $this->db->table('vaccination_records vr')
            ->join('animals a', 'a.id = vr.animal_id AND a.farm_id = vr.farm_id', 'inner')
            ->join('vaccines v', 'v.id = vr.vaccine_id', 'left')
            ->where('vr.farm_id', $farmId)
            ->where('vr.status !=', 'cancelled')
            ->where('vr.next_due_date IS NOT NULL', null, false)
            ->where('vr.next_due_date <=', $until)
            ->where('a.status', 'active')
            ->where('NOT EXISTS (SELECT 1 FROM vaccination_records v2 WHERE v2.farm_id = vr.farm_id AND v2.animal_id = vr.animal_id'
                . ' AND v2.vaccine_id = vr.vaccine_id AND v2.status <> \'cancelled\''
                . ' AND (v2.administered_at > vr.administered_at OR (v2.administered_at = vr.administered_at AND v2.id > vr.id)))', null, false);
    }

    /**
     * Validate medicine lines; merges nothing, keeps order. Blank rows are skipped.
     *
     * @param list<array<string, mixed>> $lines
     *
     * @return list<array{medicine_id: int, quantity: int, dosage: string, frequency: string, duration_days: int|null, product: array<string, mixed>, name: string}>
     */
    private function treatmentLines(int $farmId, array $lines, bool $requireDosage = true): array
    {
        $clean = [];

        foreach ($lines as $line) {
            $medicineId = (int) ($line['medicine_id'] ?? 0);
            $qtyRaw     = trim((string) ($line['quantity'] ?? ''));

            if ($medicineId === 0 && $qtyRaw === '') {
                continue;
            }

            $medicine = $this->db->table('medicines')->where('farm_id', $farmId)->where('id', $medicineId)->where('is_active', 1)->get()->getRowArray();

            if ($medicine === null) {
                throw new DomainException(lang('DFMS.health.error.medicine_not_found'));
            }

            if (! is_numeric($qtyRaw) || (float) $qtyRaw <= 0) {
                throw new DomainException(lang('DFMS.health.error.quantity', [$medicine['name']]));
            }

            $dosage = trim((string) ($line['dosage'] ?? ''));

            if ($requireDosage && $dosage === '') {
                throw new DomainException(lang('DFMS.health.error.dosage', [$medicine['name']]));
            }

            $duration = trim((string) ($line['duration_days'] ?? ''));

            if ($duration !== '' && (! ctype_digit($duration) || (int) $duration > 365)) {
                throw new DomainException(lang('DFMS.health.error.duration', [$medicine['name']]));
            }

            $product = $this->inventory->product($farmId, $this->linkToStock($farmId, $medicineId));

            if (strcasecmp((string) $product['unit'], (string) $medicine['unit']) !== 0) {
                throw new DomainException(lang('DFMS.health.error.unit_mismatch', [$medicine['name'], $medicine['unit'], $product['unit']]));
            }

            $clean[] = [
                'medicine_id'   => $medicineId,
                'quantity'      => Money::toMilli($qtyRaw),
                'dosage'        => mb_substr($dosage, 0, 100),
                'frequency'     => mb_substr(trim((string) ($line['frequency'] ?? '')), 0, 100),
                'duration_days' => $duration === '' ? null : (int) $duration,
                'product'       => $product,
                'name'          => (string) $medicine['name'],
            ];
        }

        if (count($clean) > self::MAX_LINES) {
            throw new DomainException(lang('DFMS.health.error.too_many_lines', [self::MAX_LINES]));
        }

        return $clean;
    }

    /**
     * @param array<string, int> $accounts
     * @param list<string>       $names
     */
    private function postJournal(int $farmId, int $userId, string $date, int $total, array $accounts, string $description, array $names, string $sourceType, int $sourceId): ?int
    {
        if ($total <= 0) {
            return null;
        }

        $journalId = $this->accounting->createJournal($farmId, $date, mb_substr($description, 0, 255), [
            ['account_id' => $accounts['vet'], 'debit' => Money::fromPaise($total), 'description' => mb_substr(implode(', ', $names), 0, 255)],
            ['account_id' => $accounts['inventory'], 'credit' => Money::fromPaise($total), 'description' => mb_substr($description, 0, 255)],
        ], $sourceType, $sourceId, $userId);
        $this->accounting->postJournal($journalId, $userId);

        return $journalId;
    }

    /**
     * @return array<string, int>
     */
    private function expenseAccounts(int $farmId): array
    {
        return $this->accountsByCode($farmId, ['vet' => self::VET_EXPENSE_CODE, 'inventory' => InventoryService::ACCOUNT_CODES['inventory']]);
    }

    private function activeAnimal(int $farmId, int $animalId): int
    {
        if ($animalId <= 0 || $this->db->table('animals')->where('farm_id', $farmId)->where('id', $animalId)->where('status', 'active')->countAllResults() === 0) {
            throw new DomainException(lang('DFMS.health.error.animal_not_found'));
        }

        return $animalId;
    }

    private function animalCode(int $animalId): string
    {
        return (string) ($this->db->table('animals')->select('animal_code')->where('id', $animalId)->get()->getRow()->animal_code ?? '');
    }

    private function employee(int $farmId, int $employeeId): ?int
    {
        if ($employeeId <= 0) {
            return null;
        }

        if ($this->db->table('employees')->where('farm_id', $farmId)->where('id', $employeeId)->countAllResults() === 0) {
            throw new DomainException(lang('DFMS.health.error.employee_not_found'));
        }

        return $employeeId;
    }

    private function followUp(mixed $value, string $recordDate): ?string
    {
        $value = trim((string) ($value ?? ''));

        if ($value === '') {
            return null;
        }

        $value = $this->date($value, 'follow_up_date');

        if ($value < $recordDate) {
            throw new DomainException(lang('DFMS.health.error.follow_up_before'));
        }

        return $value;
    }

    private function text(mixed $value, int $max = 5000): ?string
    {
        $value = trim((string) ($value ?? ''));

        return $value === '' ? null : mb_substr($value, 0, $max);
    }

    private function medicineCategory(int $farmId, string $now): int
    {
        $row = $this->db->table('inventory_categories')->where(['farm_id' => $farmId, 'name' => 'Medicines'])->get()->getRowArray();

        if ($row !== null) {
            return (int) $row['id'];
        }

        $this->db->table('inventory_categories')->insert(['farm_id' => $farmId, 'name' => 'Medicines', 'created_at' => $now, 'updated_at' => $now]);

        return (int) $this->db->insertID();
    }
}
