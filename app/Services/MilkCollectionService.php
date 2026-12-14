<?php

declare(strict_types=1);

namespace App\Services;

use App\Libraries\Money;
use DomainException;

/**
 * Milk collection batches: allocate production rows, measure the batch,
 * test quality, then reconcile accepted/rejected volume and close.
 *
 * A closed batch is immutable. Every write locks the batch row first, so two
 * users cannot allocate the same production or close the batch twice.
 * Quantities are handled in milli-litres (integers) to avoid float drift.
 */
class MilkCollectionService extends DocumentService
{
    public const PREFIX = 'MC';

    /** Farm settings under settings_json.milk override these. */
    public const DEFAULT_RULES = [
        'min_fat_percent'          => 3.2,
        'min_snf_percent'          => 8.3,
        'max_temperature_c'        => null,  // off: fresh milk is warm at the farm
        'min_acidity'              => 0.10,
        'max_acidity'              => 0.18,
        'reconcile_tolerance_litre' => 0.5,  // accepted + rejected vs measured
        'allocation_tolerance_percent' => 3.0, // measured vs allocated production
    ];

    public const ADULTERATION = ['negative', 'positive', 'not_tested'];

    // ------------------------------------------------------------------
    // Rules (pure, unit-tested)
    // ------------------------------------------------------------------

    /**
     * @return array<string, float|null>
     */
    public function rules(int $farmId): array
    {
        $custom = service('farmContext')->setting('milk', [], $farmId);

        return self::mergeRules(is_array($custom) ? $custom : []);
    }

    /**
     * @param array<string, mixed> $custom
     *
     * @return array<string, float|null>
     */
    public static function mergeRules(array $custom): array
    {
        $rules = self::DEFAULT_RULES;

        foreach ($rules as $key => $default) {
            if (array_key_exists($key, $custom)) {
                $value        = $custom[$key];
                $rules[$key]  = ($value === null || $value === '') ? null : (float) $value;
            }
        }

        return $rules;
    }

    /**
     * Apply acceptance rules to one test. Missing readings are not failures,
     * except adulteration, which must be tested negative to pass.
     *
     * @param array<string, float|null>  $rules
     * @param array<string, mixed>       $test  fat_percent, snf_percent, temperature_c, acidity, adulteration_status
     *
     * @return array{result: string, failures: list<string>}
     */
    public static function evaluate(array $rules, array $test): array
    {
        $failures = [];
        $num      = static fn (string $k): ?float => isset($test[$k]) && $test[$k] !== '' ? (float) $test[$k] : null;

        $fat = $num('fat_percent');
        $snf = $num('snf_percent');
        $tmp = $num('temperature_c');
        $acd = $num('acidity');

        if ($rules['min_fat_percent'] !== null && $fat !== null && $fat < $rules['min_fat_percent']) {
            $failures[] = lang('DFMS.collection.fail.fat', [$fat, $rules['min_fat_percent']]);
        }

        if ($rules['min_snf_percent'] !== null && $snf !== null && $snf < $rules['min_snf_percent']) {
            $failures[] = lang('DFMS.collection.fail.snf', [$snf, $rules['min_snf_percent']]);
        }

        if ($rules['max_temperature_c'] !== null && $tmp !== null && $tmp > $rules['max_temperature_c']) {
            $failures[] = lang('DFMS.collection.fail.temperature', [$tmp, $rules['max_temperature_c']]);
        }

        if ($acd !== null && (($rules['min_acidity'] !== null && $acd < $rules['min_acidity']) || ($rules['max_acidity'] !== null && $acd > $rules['max_acidity']))) {
            $failures[] = lang('DFMS.collection.fail.acidity', [$acd, (string) $rules['min_acidity'], (string) $rules['max_acidity']]);
        }

        $adulteration = (string) ($test['adulteration_status'] ?? 'not_tested');

        if ($adulteration !== 'negative') {
            $failures[] = lang($adulteration === 'positive' ? 'DFMS.collection.fail.adulterated' : 'DFMS.collection.fail.adulteration_untested');
        }

        return ['result' => $failures === [] ? 'pass' : 'fail', 'failures' => $failures];
    }

    /**
     * Reconciliation for closing. All quantities in milli-litres.
     *
     * @param array<string, float|null> $rules
     *
     * @return list<string> problems; empty when the batch can close
     */
    public static function closeProblems(array $rules, int $allocated, int $measured, int $accepted, int $rejected, ?string $latestResult): array
    {
        $problems = [];

        if ($allocated <= 0) {
            $problems[] = lang('DFMS.collection.error.no_items');
        }

        if ($measured <= 0) {
            $problems[] = lang('DFMS.collection.error.no_measurement');
        }

        if ($accepted < 0 || $rejected < 0) {
            $problems[] = lang('DFMS.collection.error.negative');
        }

        if ($latestResult === null) {
            $problems[] = lang('DFMS.collection.error.no_test');
        } elseif ($latestResult === 'fail' && $accepted > 0) {
            $problems[] = lang('DFMS.collection.error.failed_test_accepted');
        }

        $tolerance = Money::toMilli($rules['reconcile_tolerance_litre'] ?? 0);

        if ($measured > 0 && abs($accepted + $rejected - $measured) > $tolerance) {
            $problems[] = lang('DFMS.collection.error.not_reconciled', [
                Money::fromMilli($accepted + $rejected), Money::fromMilli($measured), Money::fromMilli($tolerance),
            ]);
        }

        if ($allocated > 0 && $measured > 0 && $rules['allocation_tolerance_percent'] !== null) {
            $variance = abs($measured - $allocated) * 100 / $allocated;

            if ($variance > $rules['allocation_tolerance_percent'] + 1e-9) {
                $problems[] = lang('DFMS.collection.error.allocation_variance', [
                    number_format($variance, 2), (string) $rules['allocation_tolerance_percent'],
                ]);
            }
        }

        return $problems;
    }

    // ------------------------------------------------------------------
    // Reads
    // ------------------------------------------------------------------

    /**
     * Production rows for a date/session not yet in any batch.
     *
     * @return list<array<string, mixed>>
     */
    public function availableProductions(int $farmId, string $date, string $session): array
    {
        return $this->db->table('milk_productions mp')
            ->select('mp.id, mp.quantity_litre, mp.status, a.animal_code, a.name AS animal_name')
            ->join('animals a', 'a.id = mp.animal_id', 'inner')
            ->join('milk_collection_items ci', 'ci.production_id = mp.id', 'left')
            ->where('mp.farm_id', $farmId)
            ->where('mp.production_date', $date)
            ->where('mp.session', $session)
            ->where('mp.status !=', 'rejected')
            ->where('ci.id', null)
            ->orderBy('a.animal_code')
            ->get()->getResultArray();
    }

    /**
     * Everything the batch screen needs.
     *
     * @return array<string, mixed>
     */
    public function detail(int $farmId, int $collectionId): array
    {
        $header = $this->db->table('milk_collections')->where(['id' => $collectionId, 'farm_id' => $farmId])->get()->getRowArray();

        if ($header === null) {
            throw new DomainException(lang('DFMS.collection.error.not_found'));
        }

        $items = $this->db->table('milk_collection_items ci')
            ->select('ci.id, ci.production_id, ci.quantity_litre, a.animal_code, a.name AS animal_name')
            ->join('milk_productions mp', 'mp.id = ci.production_id', 'inner')
            ->join('animals a', 'a.id = mp.animal_id', 'inner')
            ->where('ci.collection_id', $collectionId)->where('ci.farm_id', $farmId)
            ->orderBy('a.animal_code')->get()->getResultArray();

        $tests = $this->db->table('milk_quality_tests t')
            ->select('t.*, u.name AS tester')
            ->join('users u', 'u.id = t.tested_by', 'left')
            ->where('t.collection_id', $collectionId)->where('t.farm_id', $farmId)
            ->orderBy('t.tested_at', 'DESC')->orderBy('t.id', 'DESC')->get()->getResultArray();

        $rejections = $this->db->table('milk_rejections')
            ->where(['collection_id' => $collectionId, 'farm_id' => $farmId])
            ->orderBy('id')->get()->getResultArray();

        $allocated = array_sum(array_map(static fn (array $i): int => Money::toMilli($i['quantity_litre']), $items));

        return [
            'header'     => $header,
            'items'      => $items,
            'tests'      => $tests,
            'rejections' => $rejections,
            'allocated'  => Money::fromMilli($allocated),
            'latest'     => $tests[0] ?? null,
            'isDraft'    => $header['status'] === 'draft',
        ];
    }

    // ------------------------------------------------------------------
    // Writes
    // ------------------------------------------------------------------

    /**
     * @param list<int|string> $productionIds
     */
    public function create(int $farmId, ?int $userId, string $date, string $session, array $productionIds): int
    {
        $date    = $this->date($date, 'collection_date');
        $session = $this->session($session);

        if ($date > date('Y-m-d')) {
            throw new DomainException(lang('DFMS.collection.error.future_date'));
        }

        return $this->transaction(function () use ($farmId, $userId, $date, $session, $productionIds): int {
            $now = date('Y-m-d H:i:s');

            $this->db->table('milk_collections')->insert([
                'farm_id'                 => $farmId,
                'collection_code'         => $this->nextNumber($farmId, 'milk_collections', 'collection_code', self::PREFIX, $date),
                'collection_date'         => $date,
                'session'                 => $session,
                'total_quantity_litre'    => 0,
                'accepted_quantity_litre' => 0,
                'rejected_quantity_litre' => 0,
                'status'                  => 'draft',
                'created_by'              => $userId,
                'created_at'              => $now,
                'updated_at'              => $now,
            ]);
            $id = (int) $this->db->insertID();

            if ($productionIds !== []) {
                $this->allocateLocked($farmId, $this->lockDraft($farmId, $id), $productionIds);
            }

            return $id;
        });
    }

    /**
     * @param list<int|string> $productionIds
     */
    public function allocate(int $farmId, int $collectionId, array $productionIds): int
    {
        if ($productionIds === []) {
            throw new DomainException(lang('DFMS.collection.error.nothing_selected'));
        }

        return $this->transaction(fn (): int => $this->allocateLocked($farmId, $this->lockDraft($farmId, $collectionId), $productionIds));
    }

    /**
     * @param list<int|string> $itemIds
     */
    public function unallocate(int $farmId, int $collectionId, array $itemIds): int
    {
        $itemIds = $this->ids($itemIds);

        if ($itemIds === []) {
            throw new DomainException(lang('DFMS.collection.error.nothing_selected'));
        }

        return $this->transaction(function () use ($farmId, $collectionId, $itemIds): int {
            $this->lockDraft($farmId, $collectionId);

            $this->db->table('milk_collection_items')
                ->where('collection_id', $collectionId)->where('farm_id', $farmId)
                ->whereIn('id', $itemIds)->delete();

            return $this->db->affectedRows();
        });
    }

    public function measure(int $farmId, int $collectionId, string $litres): void
    {
        $milli = $this->quantity($litres, 'measured_volume');

        if ($milli <= 0) {
            throw new DomainException(lang('DFMS.collection.error.no_measurement'));
        }

        $this->transaction(function () use ($farmId, $collectionId, $milli): void {
            $this->lockDraft($farmId, $collectionId);

            $this->db->table('milk_collections')->where('id', $collectionId)->update([
                'total_quantity_litre' => Money::fromMilli($milli),
                'updated_at'           => date('Y-m-d H:i:s'),
            ]);
        });
    }

    /**
     * Record a quality test; the result comes from the farm's rules, never
     * from the client.
     *
     * @param array<string, mixed> $input
     *
     * @return array{result: string, failures: list<string>}
     */
    public function recordTest(int $farmId, ?int $userId, int $collectionId, array $input): array
    {
        $reading = [];

        foreach (['fat_percent' => [0, 15], 'snf_percent' => [0, 15], 'temperature_c' => [-5, 60], 'acidity' => [0, 1]] as $field => [$min, $max]) {
            $raw = trim((string) ($input[$field] ?? ''));

            if ($raw === '') {
                $reading[$field] = null;

                continue;
            }

            if (! is_numeric($raw) || (float) $raw < $min || (float) $raw > $max) {
                throw new DomainException(lang('DFMS.collection.error.reading_range', [lang('DFMS.field.' . $field), $min, $max]));
            }

            $reading[$field] = round((float) $raw, 3);
        }

        $adulteration = (string) ($input['adulteration_status'] ?? 'not_tested');

        if (! in_array($adulteration, self::ADULTERATION, true)) {
            throw new DomainException(lang('DFMS.collection.error.adulteration_value'));
        }

        if ($reading['fat_percent'] === null && $reading['snf_percent'] === null) {
            throw new DomainException(lang('DFMS.collection.error.fat_or_snf'));
        }

        $reading['adulteration_status'] = $adulteration;
        $outcome = self::evaluate($this->rules($farmId), $reading);

        $this->transaction(function () use ($farmId, $userId, $collectionId, $reading, $outcome): void {
            $this->lockDraft($farmId, $collectionId);
            $now = date('Y-m-d H:i:s');

            $this->db->table('milk_quality_tests')->insert($reading + [
                'farm_id'       => $farmId,
                'collection_id' => $collectionId,
                'tested_at'     => $now,
                'result'        => $outcome['result'],
                'tested_by'     => $userId,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
        });

        return $outcome;
    }

    /**
     * Reconcile and close. Rejected volume is written to milk_rejections.
     */
    public function close(int $farmId, ?int $userId, int $collectionId, string $accepted, string $rejected, string $reason): void
    {
        $acceptedMilli = $this->quantity($accepted, 'accepted_quantity_litre');
        $rejectedMilli = $this->quantity($rejected, 'rejected_quantity_litre');
        $reason        = trim($reason);

        if ($rejectedMilli > 0 && $reason === '') {
            throw new DomainException(lang('DFMS.collection.error.reason_required'));
        }

        $this->transaction(function () use ($farmId, $userId, $collectionId, $acceptedMilli, $rejectedMilli, $reason): void {
            $header = $this->lockDraft($farmId, $collectionId);

            $allocated = (int) round((float) ($this->db->table('milk_collection_items')
                ->selectSum('quantity_litre', 'q')->where('collection_id', $collectionId)->where('farm_id', $farmId)
                ->get()->getRowArray()['q'] ?? 0) * 1000);

            $latest = $this->db->table('milk_quality_tests')->select('result')
                ->where('collection_id', $collectionId)->where('farm_id', $farmId)
                ->orderBy('tested_at', 'DESC')->orderBy('id', 'DESC')->limit(1)->get()->getRowArray();

            $problems = self::closeProblems(
                $this->rules($farmId),
                $allocated,
                Money::toMilli($header['total_quantity_litre']),
                $acceptedMilli,
                $rejectedMilli,
                $latest['result'] ?? null,
            );

            if ($problems !== []) {
                throw new DomainException(implode(' ', $problems));
            }

            $now = date('Y-m-d H:i:s');

            if ($rejectedMilli > 0) {
                $this->db->table('milk_rejections')->insert([
                    'farm_id'        => $farmId,
                    'collection_id'  => $collectionId,
                    'quantity_litre' => Money::fromMilli($rejectedMilli),
                    'reason'         => mb_substr($reason, 0, 255),
                    'rejected_at'    => $now,
                    'approved_by'    => $userId,
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ]);
            }

            $this->db->table('milk_collections')->where('id', $collectionId)->update([
                'accepted_quantity_litre' => Money::fromMilli($acceptedMilli),
                'rejected_quantity_litre' => Money::fromMilli($rejectedMilli),
                'status'                  => 'closed',
                'updated_at'              => $now,
            ]);
        });
    }

    /**
     * Discard a draft batch: its allocations are released and its tests removed.
     */
    public function discard(int $farmId, int $collectionId): void
    {
        $this->transaction(function () use ($farmId, $collectionId): void {
            $this->lockDraft($farmId, $collectionId);
            $this->db->table('milk_quality_tests')->where(['collection_id' => $collectionId, 'farm_id' => $farmId])->delete();
            $this->db->table('milk_collection_items')->where(['collection_id' => $collectionId, 'farm_id' => $farmId])->delete();
            $this->db->table('milk_collections')->where(['id' => $collectionId, 'farm_id' => $farmId])->delete();
        });
    }

    // ------------------------------------------------------------------
    // Internals
    // ------------------------------------------------------------------

    /**
     * @return array<string, mixed>
     */
    private function lockDraft(int $farmId, int $collectionId): array
    {
        $header = $this->lockRow('milk_collections', $farmId, $collectionId);

        if ($header === null) {
            throw new DomainException(lang('DFMS.collection.error.not_found'));
        }

        if ($header['status'] !== 'draft') {
            throw new DomainException(lang('DFMS.collection.error.closed'));
        }

        return $header;
    }

    /**
     * @param array<string, mixed> $header locked draft
     * @param list<int|string>     $productionIds
     */
    private function allocateLocked(int $farmId, array $header, array $productionIds): int
    {
        $ids = $this->ids($productionIds);

        if ($ids === []) {
            throw new DomainException(lang('DFMS.collection.error.nothing_selected'));
        }

        $rows = $this->db->query(
            'SELECT mp.id, mp.quantity_litre, mp.production_date, mp.session, mp.status, a.animal_code,
                    (SELECT COUNT(*) FROM milk_collection_items ci WHERE ci.production_id = mp.id) AS taken
             FROM milk_productions mp JOIN animals a ON a.id = mp.animal_id
             WHERE mp.farm_id = ? AND mp.id IN ? FOR UPDATE',
            [$farmId, $ids],
        )->getResultArray();

        if (count($rows) !== count($ids)) {
            throw new DomainException(lang('DFMS.collection.error.unknown_production'));
        }

        $now = date('Y-m-d H:i:s');

        foreach ($rows as $row) {
            if ($row['production_date'] !== $header['collection_date'] || $row['session'] !== $header['session']) {
                throw new DomainException(lang('DFMS.collection.error.wrong_session', [$row['animal_code']]));
            }

            if ($row['status'] === 'rejected') {
                throw new DomainException(lang('DFMS.collection.error.rejected_production', [$row['animal_code']]));
            }

            if ((int) $row['taken'] > 0) {
                throw new DomainException(lang('DFMS.collection.error.already_allocated', [$row['animal_code']]));
            }

            $this->db->table('milk_collection_items')->insert([
                'farm_id'        => $farmId,
                'collection_id'  => (int) $header['id'],
                'production_id'  => (int) $row['id'],
                'quantity_litre' => $row['quantity_litre'],
                'created_at'     => $now,
                'updated_at'     => $now,
            ]);
        }

        return count($rows);
    }

    /**
     * @param list<int|string> $ids
     *
     * @return list<int>
     */
    private function ids(array $ids): array
    {
        return array_values(array_unique(array_filter(array_map('intval', $ids), static fn (int $id): bool => $id > 0)));
    }

    private function quantity(string $value, string $field): int
    {
        $value = trim($value);

        if ($value === '') {
            return 0;
        }

        if (! is_numeric($value) || (float) $value < 0 || (float) $value > 100000) {
            throw new DomainException(lang('DFMS.collection.error.invalid_quantity', [lang('DFMS.field.' . $field)]));
        }

        return Money::toMilli($value);
    }

    private function session(string $session): string
    {
        if (! in_array($session, MilkProductionService::SESSIONS, true)) {
            throw new DomainException(lang('DFMS.milk.error.invalid_session'));
        }

        return $session;
    }
}
