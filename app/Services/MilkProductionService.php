<?php

declare(strict_types=1);

namespace App\Services;

use App\Libraries\Money;
use DomainException;

/**
 * Morning/evening milk yield entry for a whole herd in one sheet.
 *
 * One row per animal, date and session (unique key in the schema). Saving the
 * sheet inserts new yields and corrects existing ones, except yields already
 * allocated to a collection batch, which are locked.
 */
class MilkProductionService extends DocumentService
{
    public const SESSIONS = ['morning', 'evening', 'other'];

    /** Upper bound for one milking of one animal, to catch typing slips (e.g. 115 for 11.5). */
    public const MAX_LITRE = 60.0;

    /**
     * Animals to show on the sheet: lactating, active females, plus any animal
     * that already has a yield for this date and session.
     *
     * @return list<array<string, mixed>>
     */
    public function sheet(int $farmId, string $date, string $session, ?int $shedId = null): array
    {
        $date    = $this->date($date, 'production_date');
        $session = $this->session($session);

        $builder = $this->db->table('animals a')
            ->select('a.id, a.animal_code, a.name, a.lifecycle_stage, s.name AS shed_name, s.id AS shed_id,
                      mp.id AS production_id, mp.quantity_litre, mp.status AS production_status, mp.notes,
                      (SELECT COUNT(*) FROM milk_collection_items ci WHERE ci.production_id = mp.id) AS allocated')
            ->join('animal_shed_assignments sa', 'sa.animal_id = a.id AND sa.farm_id = a.farm_id AND sa.end_date IS NULL', 'left')
            ->join('sheds s', 's.id = sa.shed_id', 'left')
            ->join(
                'milk_productions mp',
                'mp.animal_id = a.id AND mp.farm_id = a.farm_id AND mp.production_date = ' . $this->db->escape($date)
                . ' AND mp.session = ' . $this->db->escape($session),
                'left',
            )
            ->where('a.farm_id', $farmId)
            ->groupStart()
                ->groupStart()
                    ->where('a.status', 'active')
                    ->where('a.gender', 'female')
                    ->where('a.lifecycle_stage', 'lactating')
                ->groupEnd()
                ->orWhere('mp.id IS NOT NULL', null, false)
            ->groupEnd();

        if ($shedId !== null && $shedId > 0) {
            $builder->where('sa.shed_id', $shedId);
        }

        $rows = $builder->orderBy('s.name', 'ASC')->orderBy('a.animal_code', 'ASC')->get()->getResultArray();

        // Recent average for the same session helps spot an unusual entry.
        $averages = $this->recentAverages($farmId, array_map(static fn (array $r): int => (int) $r['id'], $rows), $date, $session);

        foreach ($rows as &$row) {
            $row['average']  = $averages[(int) $row['id']] ?? null;
            $row['locked']   = (int) $row['allocated'] > 0;
        }
        unset($row);

        return $rows;
    }

    /**
     * Save a sheet. Blank quantities are skipped; an existing yield is updated
     * only when its value or note changed.
     *
     * @param array<int|string, array{quantity?: mixed, notes?: mixed}> $entries animal id => entry
     *
     * @return array{created: int, updated: int, unchanged: int}
     */
    public function save(int $farmId, ?int $userId, string $date, string $session, array $entries, bool $approve = false): array
    {
        $date    = $this->date($date, 'production_date');
        $session = $this->session($session);

        if ($date > date('Y-m-d')) {
            throw new DomainException(lang('DFMS.milk.error.future_date'));
        }

        $clean = [];
        $codes = $entries === [] ? [] : array_column(
            $this->db->table('animals')->select('id, animal_code')->where('farm_id', $farmId)
                ->whereIn('id', array_map('intval', array_keys($entries)))->get()->getResultArray(),
            'animal_code',
            'id',
        );

        foreach ($entries as $animalId => $entry) {
            $raw = trim((string) ($entry['quantity'] ?? ''));

            if ($raw === '') {
                continue;
            }

            if (! is_numeric($raw) || (float) $raw < 0) {
                throw new DomainException(lang('DFMS.milk.error.invalid_quantity', [$codes[(int) $animalId] ?? '#' . $animalId]));
            }

            if ((float) $raw > self::MAX_LITRE) {
                throw new DomainException(lang('DFMS.milk.error.too_high', [$raw, (string) self::MAX_LITRE]));
            }

            $clean[(int) $animalId] = [
                'quantity' => Money::fromMilli(Money::toMilli($raw)),
                'notes'    => trim((string) ($entry['notes'] ?? '')),
            ];
        }

        if ($clean === []) {
            throw new DomainException(lang('DFMS.milk.error.nothing_to_save'));
        }

        return $this->transaction(function () use ($farmId, $userId, $date, $session, $clean, $approve): array {
            $animals = $this->db->table('animals')
                ->select('id, animal_code, gender, status')
                ->where('farm_id', $farmId)
                ->whereIn('id', array_keys($clean))
                ->get()->getResultArray();
            $animals = array_column($animals, null, 'id');

            $existing = $this->db->query(
                'SELECT mp.*, (SELECT COUNT(*) FROM milk_collection_items ci WHERE ci.production_id = mp.id) AS allocated
                 FROM milk_productions mp
                 WHERE mp.farm_id = ? AND mp.production_date = ? AND mp.session = ? AND mp.animal_id IN ?
                 FOR UPDATE',
                [$farmId, $date, $session, array_keys($clean)],
            )->getResultArray();
            $existing = array_column($existing, null, 'animal_id');

            $now     = date('Y-m-d H:i:s');
            $status  = $approve ? 'approved' : 'submitted';
            $result  = ['created' => 0, 'updated' => 0, 'unchanged' => 0];

            foreach ($clean as $animalId => $entry) {
                $animal = $animals[$animalId] ?? null;
                $row    = $existing[$animalId] ?? null;

                // Unknown or cross-farm id: never trust the posted key.
                if ($animal === null) {
                    throw new DomainException(lang('DFMS.milk.error.unknown_animal', [(string) $animalId]));
                }

                if ($row === null) {
                    if ($animal['status'] !== 'active' || $animal['gender'] !== 'female') {
                        throw new DomainException(lang('DFMS.milk.error.not_eligible', [$animal['animal_code']]));
                    }

                    $this->db->table('milk_productions')->insert([
                        'farm_id'         => $farmId,
                        'animal_id'       => $animalId,
                        'production_date' => $date,
                        'session'         => $session,
                        'quantity_litre'  => $entry['quantity'],
                        'recorded_at'     => $now,
                        'recorded_by'     => $userId,
                        'status'          => $status,
                        'notes'           => $entry['notes'] !== '' ? $entry['notes'] : null,
                        'created_at'      => $now,
                        'updated_at'      => $now,
                    ]);
                    $result['created']++;

                    continue;
                }

                $same = Money::toMilli($row['quantity_litre']) === Money::toMilli($entry['quantity'])
                    && trim((string) $row['notes']) === $entry['notes'];

                if ($same) {
                    $result['unchanged']++;

                    continue;
                }

                if ((int) $row['allocated'] > 0) {
                    throw new DomainException(lang('DFMS.milk.error.locked', [$animal['animal_code']]));
                }

                $this->db->table('milk_productions')->where('id', (int) $row['id'])->update([
                    'quantity_litre' => $entry['quantity'],
                    'notes'          => $entry['notes'] !== '' ? $entry['notes'] : null,
                    'recorded_at'    => $now,
                    'recorded_by'    => $userId,
                    'status'         => $status,
                    'updated_at'     => $now,
                ]);
                $result['updated']++;
            }

            return $result;
        });
    }

    /**
     * Totals for one date: litres and animals per session.
     *
     * @return array<string, array{litres: float, animals: int}>
     */
    public function dayTotals(int $farmId, string $date): array
    {
        $rows = $this->db->table('milk_productions')
            ->select('session, SUM(quantity_litre) AS litres, COUNT(*) AS animals')
            ->where('farm_id', $farmId)->where('production_date', $date)
            ->groupBy('session')->get()->getResultArray();

        $totals = [];

        foreach ($rows as $row) {
            $totals[(string) $row['session']] = ['litres' => (float) $row['litres'], 'animals' => (int) $row['animals']];
        }

        return $totals;
    }

    private function session(string $session): string
    {
        if (! in_array($session, self::SESSIONS, true)) {
            throw new DomainException(lang('DFMS.milk.error.invalid_session'));
        }

        return $session;
    }

    /**
     * @param list<int> $animalIds
     *
     * @return array<int, float>
     */
    private function recentAverages(int $farmId, array $animalIds, string $date, string $session): array
    {
        if ($animalIds === []) {
            return [];
        }

        $rows = $this->db->table('milk_productions')
            ->select('animal_id, AVG(quantity_litre) AS avg_litre')
            ->where('farm_id', $farmId)
            ->where('session', $session)
            ->whereIn('animal_id', $animalIds)
            ->where('production_date <', $date)
            ->where('production_date >=', date('Y-m-d', strtotime($date . ' -7 days')))
            ->groupBy('animal_id')
            ->get()->getResultArray();

        $result = [];

        foreach ($rows as $row) {
            $result[(int) $row['animal_id']] = round((float) $row['avg_litre'], 2);
        }

        return $result;
    }
}
