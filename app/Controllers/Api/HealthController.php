<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use DomainException;
use InvalidArgumentException;
use Throwable;

/**
 * Health treatments, vaccinations and the due-vaccination worklist.
 */
class HealthController extends BaseApiController
{
    public function treatment()
    {
        $farmId = $this->farmId();

        if ($farmId === null) {
            return $this->failure(lang('DFMS.farms.no_access'), [], 403);
        }

        if (! $this->can('health.create')) {
            return $this->failure(lang('DFMS.forbidden'), [], 403);
        }

        $input = $this->input();
        $lines = $this->lines($input['lines'] ?? []);

        try {
            $id = service('healthService')->recordTreatment($farmId, $this->userId(), $input, $lines);
        } catch (DomainException|InvalidArgumentException $e) {
            return $this->failure($e->getMessage(), [], 422);
        } catch (Throwable $e) {
            log_message('error', 'API health treatment failed: {message}', ['message' => $e->getMessage()]);

            return $this->failure(lang('DFMS.message.action_failed'), [], 500);
        }

        return $this->success($this->recordDetail('health_records', $farmId, $id), lang('DFMS.message.created'), null, 201);
    }

    public function vaccination()
    {
        $farmId = $this->farmId();

        if ($farmId === null) {
            return $this->failure(lang('DFMS.farms.no_access'), [], 403);
        }

        if (! $this->can('health.vaccination.create')) {
            return $this->failure(lang('DFMS.forbidden'), [], 403);
        }

        try {
            $id = service('healthService')->recordVaccination($farmId, $this->userId(), $this->input());
        } catch (DomainException|InvalidArgumentException $e) {
            return $this->failure($e->getMessage(), [], 422);
        } catch (Throwable $e) {
            log_message('error', 'API vaccination failed: {message}', ['message' => $e->getMessage()]);

            return $this->failure(lang('DFMS.message.action_failed'), [], 500);
        }

        return $this->success($this->recordDetail('vaccination_records', $farmId, $id), lang('DFMS.health.vaccination_saved'), null, 201);
    }

    public function due()
    {
        $farmId = $this->farmId();

        if ($farmId === null) {
            return $this->failure(lang('DFMS.farms.no_access'), [], 403);
        }

        if (! $this->can('health.view')) {
            return $this->failure(lang('DFMS.forbidden'), [], 403);
        }

        $setting = service('farmContext')->setting('notifications', [], $farmId);
        $ahead   = (int) ($this->request->getGet('days') ?? ($setting['vaccination_due_days'] ?? 7));
        $ahead   = max(0, min(90, $ahead));
        $rows    = service('healthService')->dueVaccinations($farmId, date('Y-m-d'), $ahead);

        return $this->success($rows, '', [
            'as_of' => date('Y-m-d'),
            'ahead' => $ahead,
            'total' => count($rows),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function recordDetail(string $table, int $farmId, int $id): array
    {
        $row = db_connect()->table($table)->where('farm_id', $farmId)->where('id', $id)->get()->getRowArray();

        return $row ?? ['id' => $id];
    }

    /**
     * @param mixed $raw
     *
     * @return list<array<string, mixed>>
     */
    private function lines(mixed $raw): array
    {
        if (! is_array($raw)) {
            return [];
        }

        $lines = [];

        foreach ($raw as $row) {
            if (is_array($row)) {
                $lines[] = $row;
            }
        }

        return $lines;
    }
}
