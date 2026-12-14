<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use DomainException;
use InvalidArgumentException;
use Throwable;

/**
 * Milk production, collection batch and quality-test workflows.
 */
class MilkController extends BaseApiController
{
    public function createProduction()
    {
        $farmId = $this->farmId();

        if ($farmId === null) {
            return $this->failure(lang('DFMS.farms.no_access'), [], 403);
        }

        if (! $this->can('milk.create')) {
            return $this->failure(lang('DFMS.forbidden'), [], 403);
        }

        $input   = $this->input();
        $entries = $this->entries($input['entries'] ?? []);

        if ($entries === []) {
            return $this->failure(lang('DFMS.milk.error.nothing_to_save'), [], 422);
        }

        try {
            $result = service('milkProductionService')->save(
                $farmId,
                $this->userId(),
                (string) ($input['production_date'] ?? date('Y-m-d')),
                (string) ($input['session'] ?? 'morning'),
                $entries,
                filter_var($input['approve'] ?? false, FILTER_VALIDATE_BOOLEAN),
            );
        } catch (DomainException|InvalidArgumentException $e) {
            return $this->failure($e->getMessage(), [], 422);
        } catch (Throwable $e) {
            log_message('error', 'API milk production failed: {message}', ['message' => $e->getMessage()]);

            return $this->failure(lang('DFMS.message.action_failed'), [], 500);
        }

        return $this->success($result, lang('DFMS.api.production_saved'), null, 201);
    }

    public function createCollection()
    {
        $farmId = $this->farmId();

        if ($farmId === null) {
            return $this->failure(lang('DFMS.farms.no_access'), [], 403);
        }

        if (! $this->can('milk.collection.create')) {
            return $this->failure(lang('DFMS.forbidden'), [], 403);
        }

        $input = $this->input();

        try {
            $id = service('milkCollectionService')->create(
                $farmId,
                $this->userId(),
                (string) ($input['collection_date'] ?? date('Y-m-d')),
                (string) ($input['session'] ?? 'morning'),
                (array) ($input['production_ids'] ?? []),
            );
        } catch (DomainException|InvalidArgumentException $e) {
            return $this->failure($e->getMessage(), [], 422);
        } catch (Throwable $e) {
            log_message('error', 'API milk collection failed: {message}', ['message' => $e->getMessage()]);

            return $this->failure(lang('DFMS.message.action_failed'), [], 500);
        }

        return $this->success($this->collectionDetail($farmId, $id), lang('DFMS.collection.created'), null, 201);
    }

    public function closeCollection(int $id)
    {
        $farmId = $this->farmId();

        if ($farmId === null) {
            return $this->failure(lang('DFMS.farms.no_access'), [], 403);
        }

        if (! $this->can('milk.collection.close')) {
            return $this->failure(lang('DFMS.forbidden'), [], 403);
        }

        $input = $this->input();

        try {
            service('milkCollectionService')->close(
                $farmId,
                $this->userId(),
                $id,
                (string) ($input['accepted_quantity_litre'] ?? '0'),
                (string) ($input['rejected_quantity_litre'] ?? '0'),
                (string) ($input['reason'] ?? ''),
            );
        } catch (DomainException|InvalidArgumentException $e) {
            return $this->failure($e->getMessage(), [], 422);
        } catch (Throwable $e) {
            log_message('error', 'API milk collection close failed: {message}', ['message' => $e->getMessage()]);

            return $this->failure(lang('DFMS.message.action_failed'), [], 500);
        }

        return $this->success($this->collectionDetail($farmId, $id), lang('DFMS.collection.closed'));
    }

    public function qualityTest()
    {
        $farmId = $this->farmId();

        if ($farmId === null) {
            return $this->failure(lang('DFMS.farms.no_access'), [], 403);
        }

        if (! $this->can('milk.quality.create')) {
            return $this->failure(lang('DFMS.forbidden'), [], 403);
        }

        $input        = $this->input();
        $collectionId = (int) ($input['collection_id'] ?? 0);

        if ($collectionId <= 0) {
            return $this->failure(lang('DFMS.api.collection_required'), [], 422);
        }

        try {
            $outcome = service('milkCollectionService')->recordTest($farmId, $this->userId(), $collectionId, $input);
        } catch (DomainException|InvalidArgumentException $e) {
            return $this->failure($e->getMessage(), [], 422);
        } catch (Throwable $e) {
            log_message('error', 'API milk quality test failed: {message}', ['message' => $e->getMessage()]);

            return $this->failure(lang('DFMS.message.action_failed'), [], 500);
        }

        $test = db_connect()->table('milk_quality_tests')
            ->where('farm_id', $farmId)->where('collection_id', $collectionId)
            ->orderBy('id', 'DESC')->limit(1)->get()->getRowArray();

        return $this->success(['outcome' => $outcome, 'test' => $test], lang('DFMS.api.test_recorded'), null, 201);
    }

    /**
     * @return array<string, mixed>
     */
    private function collectionDetail(int $farmId, int $id): array
    {
        try {
            return service('milkCollectionService')->detail($farmId, $id);
        } catch (Throwable) {
            return ['id' => $id];
        }
    }

    /**
     * Accept either a map of animal id => quantity/notes or a list of rows.
     *
     * @param mixed $raw
     *
     * @return array<int, array{quantity: mixed, notes: string}>
     */
    private function entries(mixed $raw): array
    {
        if (! is_array($raw)) {
            return [];
        }

        $out = [];

        if (array_is_list($raw)) {
            foreach ($raw as $row) {
                if (! is_array($row)) {
                    continue;
                }

                $animalId = (int) ($row['animal_id'] ?? 0);

                if ($animalId <= 0) {
                    continue;
                }

                $out[$animalId] = [
                    'quantity' => $row['quantity'] ?? $row['quantity_litre'] ?? '',
                    'notes'    => (string) ($row['notes'] ?? ''),
                ];
            }

            return $out;
        }

        foreach ($raw as $animalId => $row) {
            $id = (int) $animalId;

            if ($id <= 0) {
                continue;
            }

            if (is_array($row)) {
                $out[$id] = [
                    'quantity' => $row['quantity'] ?? $row['quantity_litre'] ?? '',
                    'notes'    => (string) ($row['notes'] ?? ''),
                ];
            } else {
                $out[$id] = ['quantity' => $row, 'notes' => ''];
            }
        }

        return $out;
    }
}
