<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\HealthService;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use DomainException;

/**
 * Treatments and vaccinations. Medicines given are taken from stock and
 * posted to Veterinary Expense by HealthService.
 */
class HealthController extends BaseController
{
    public function treatmentForm(): string
    {
        $this->requirePermission('health.create');
        $farmId = $this->requireFarm();

        return $this->render('health/treatment_form', [
            'animals'   => $this->animals($farmId),
            'vets'      => $this->employees($farmId),
            'medicines' => $this->health()->medicinesWithStock($farmId),
            'types'     => HealthService::RECORD_TYPES,
            'statuses'  => HealthService::STATUSES,
            'animalId'  => (int) ($this->request->getGet('animal_id') ?? 0),
        ], lang('DFMS.health.new_treatment'), [
            ['label' => lang('DFMS.nav.dashboard'), 'url' => site_url('dashboard')],
            ['label' => lang('DFMS.nav.health_records'), 'url' => site_url('health')],
            ['label' => lang('DFMS.health.new_treatment')],
        ]);
    }

    public function storeTreatment(): RedirectResponse
    {
        $this->requirePermission('health.create');
        $farmId = $this->requireFarm();
        $id     = 0;

        $lines = [];
        foreach ((array) ($this->request->getPost('lines') ?? []) as $line) {
            if (is_array($line)) {
                $lines[] = $line;
            }
        }

        $ok = $this->attempt(function () use ($farmId, $lines, &$id): void {
            $id = $this->health()->recordTreatment($farmId, (int) $this->auth()->id(), [
                'animal_id'       => $this->request->getPost('animal_id'),
                'record_date'     => (string) $this->request->getPost('record_date'),
                'record_type'     => (string) $this->request->getPost('record_type'),
                'symptoms'        => $this->request->getPost('symptoms'),
                'diagnosis'       => $this->request->getPost('diagnosis'),
                'treatment'       => $this->request->getPost('treatment'),
                'veterinarian_id' => $this->request->getPost('veterinarian_id'),
                'follow_up_date'  => $this->request->getPost('follow_up_date'),
                'status'          => (string) $this->request->getPost('status'),
            ], $lines);
        }, lang('DFMS.health.treatment_saved'), 'Treatment');

        return $ok
            ? redirect()->to(site_url('health/' . $id))
            : redirect()->back()->withInput();
    }

    public function show(int $id): string
    {
        $this->requirePermission('health.view');
        $farmId = $this->requireFarm();

        try {
            $detail = $this->health()->treatment($farmId, $id);
        } catch (DomainException) {
            throw PageNotFoundException::forPageNotFound();
        }

        $title = lang('DFMS.health.treatment') . ' · ' . ($detail['record']['animal_code'] ?? '');

        return $this->render('health/treatment_show', $detail + [
            'statuses'   => HealthService::STATUSES,
            'reversed'   => $detail['record']['status'] === HealthService::REVERSED,
            'canEdit'    => $detail['record']['status'] !== HealthService::REVERSED && $this->permissions()->can('health.edit'),
            'canReverse' => $detail['record']['status'] !== HealthService::REVERSED && $this->permissions()->can('health.reverse'),
        ], $title, [
            ['label' => lang('DFMS.nav.dashboard'), 'url' => site_url('dashboard')],
            ['label' => lang('DFMS.nav.health_records'), 'url' => site_url('health')],
            ['label' => $title],
        ]);
    }

    public function progress(int $id): RedirectResponse
    {
        $this->requirePermission('health.edit');
        $farmId = $this->requireFarm();

        $this->attempt(fn () => $this->health()->updateTreatment($farmId, $id, [
            'status'         => (string) $this->request->getPost('status'),
            'follow_up_date' => $this->request->getPost('follow_up_date'),
            'treatment'      => $this->request->getPost('treatment'),
        ]), lang('DFMS.message.updated'), 'Treatment progress');

        return redirect()->to(site_url('health/' . $id));
    }

    public function reverse(int $id): RedirectResponse
    {
        $this->requirePermission('health.reverse');
        $farmId = $this->requireFarm();

        $this->attempt(
            fn () => $this->health()->reverseTreatment($farmId, (int) $this->auth()->id(), $id, (string) $this->request->getPost('reason')),
            lang('DFMS.health.treatment_reversed'),
            'Treatment reversal',
        );

        return redirect()->to(site_url('health/' . $id));
    }

    public function showVaccination(int $id): string
    {
        $this->requirePermission('health.view');
        $farmId = $this->requireFarm();

        try {
            $record = $this->health()->vaccination($farmId, $id);
        } catch (DomainException) {
            throw PageNotFoundException::forPageNotFound();
        }

        $title = lang('DFMS.health.vaccination') . ' · ' . ($record['animal_code'] ?? '');

        return $this->render('health/vaccination_show', [
            'record'     => $record,
            'canReverse' => $record['status'] !== 'cancelled' && $this->permissions()->can('health.reverse'),
        ], $title, [
            ['label' => lang('DFMS.nav.dashboard'), 'url' => site_url('dashboard')],
            ['label' => lang('DFMS.nav.vaccinations'), 'url' => site_url('health/vaccinations')],
            ['label' => $title],
        ]);
    }

    public function reverseVaccination(int $id): RedirectResponse
    {
        $this->requirePermission('health.reverse');
        $farmId = $this->requireFarm();

        $this->attempt(
            fn () => $this->health()->reverseVaccination($farmId, (int) $this->auth()->id(), $id, (string) $this->request->getPost('reason')),
            lang('DFMS.health.vaccination_reversed'),
            'Vaccination reversal',
        );

        return redirect()->to(site_url('health/vaccinations/' . $id));
    }

    public function vaccinationForm(): string
    {
        $this->requirePermission('health.vaccination.create');
        $farmId = $this->requireFarm();

        return $this->render('health/vaccination_form', [
            'animals'   => $this->animals($farmId),
            'staff'     => $this->employees($farmId),
            'medicines' => $this->health()->medicinesWithStock($farmId),
            'vaccines'  => db_connect()->table('vaccines')->select('id, name, recommended_interval_days')
                ->where('is_active', 1)->orderBy('name')->get()->getResultArray(),
            'animalId'  => (int) ($this->request->getGet('animal_id') ?? 0),
            'vaccineId' => (int) ($this->request->getGet('vaccine_id') ?? 0),
        ], lang('DFMS.health.new_vaccination'), [
            ['label' => lang('DFMS.nav.dashboard'), 'url' => site_url('dashboard')],
            ['label' => lang('DFMS.nav.vaccinations'), 'url' => site_url('health/vaccinations')],
            ['label' => lang('DFMS.health.new_vaccination')],
        ]);
    }

    public function storeVaccination(): RedirectResponse
    {
        $this->requirePermission('health.vaccination.create');
        $farmId = $this->requireFarm();

        $data = [];
        foreach (['animal_id', 'vaccine_id', 'administered_at', 'batch_no', 'dose', 'next_due_date', 'administered_by', 'medicine_id', 'quantity_used'] as $field) {
            $data[$field] = $this->request->getPost($field);
        }

        $ok = $this->attempt(
            fn () => $this->health()->recordVaccination($farmId, (int) $this->auth()->id(), $data),
            lang('DFMS.health.vaccination_saved'),
            'Vaccination',
        );

        if (! $ok) {
            return redirect()->back()->withInput();
        }

        return $this->request->getPost('return') === 'due'
            ? redirect()->to(site_url('health/vaccinations/due'))
            : redirect()->to(site_url('health/vaccinations'));
    }

    public function dueVaccinations(): string
    {
        $this->requirePermission('health.view');
        $farmId = $this->requireFarm();

        $ahead = (int) (service('farmContext')->setting('notifications', [], $farmId)['vaccination_due_days'] ?? 7);
        $ahead = max(0, min(90, $ahead));

        return $this->render('health/due_vaccinations', [
            'rows'      => $this->health()->dueVaccinations($farmId, date('Y-m-d'), $ahead),
            'ahead'     => $ahead,
            'today'     => date('Y-m-d'),
            'canCreate' => $this->permissions()->can('health.vaccination.create'),
        ], lang('DFMS.nav.due_reminders'), [
            ['label' => lang('DFMS.nav.dashboard'), 'url' => site_url('dashboard')],
            ['label' => lang('DFMS.nav.health_records'), 'url' => site_url('health')],
            ['label' => lang('DFMS.nav.due_reminders')],
        ]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function animals(int $farmId): array
    {
        return db_connect()->table('animals')->select('id, animal_code, name')
            ->where('farm_id', $farmId)->where('status', 'active')->orderBy('animal_code')->get()->getResultArray();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function employees(int $farmId): array
    {
        return db_connect()->table('employees')->select('id, employee_code, name, designation')
            ->where('farm_id', $farmId)->where('employment_status', 'active')->orderBy('name')->get()->getResultArray();
    }

    private function health(): HealthService
    {
        return service('healthService');
    }
}
