<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\MilkCollectionService;
use App\Services\MilkProductionService;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use DomainException;
use Throwable;

/**
 * Milk collection batch screens: create, allocate, measure, test, close.
 */
class MilkCollectionController extends BaseController
{
    public function create(): string
    {
        $this->requirePermission('milk.collection.create');
        $farmId = $this->requireFarm();

        $date    = (string) ($this->request->getGet('date') ?: date('Y-m-d'));
        $session = (string) ($this->request->getGet('session') ?: 'morning');

        if (! in_array($session, MilkProductionService::SESSIONS, true) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $date    = date('Y-m-d');
            $session = 'morning';
        }

        return $this->render('milk/collection_form', [
            'date'      => $date,
            'session'   => $session,
            'available' => $this->collections()->availableProductions($farmId, $date, $session),
        ], lang('DFMS.collection.new'), lang('DFMS.nav.collections'));
    }

    public function store(): RedirectResponse
    {
        $this->requirePermission('milk.collection.create');
        $farmId = $this->requireFarm();

        try {
            $id = $this->collections()->create(
                $farmId,
                (int) $this->auth()->id(),
                (string) $this->request->getPost('collection_date'),
                (string) $this->request->getPost('session'),
                (array) ($this->request->getPost('production_ids') ?? []),
            );
        } catch (DomainException $e) {
            return redirect()->back()->withInput()->with('errors', [$e->getMessage()]);
        } catch (Throwable $e) {
            log_message('error', 'Collection create failed: {message}', ['message' => $e->getMessage()]);

            return redirect()->back()->withInput()->with('errors', [lang('DFMS.message.action_failed')]);
        }

        $this->audit()->log('create', 'milk_collections', $id, null, null);
        dfms_flash(lang('DFMS.collection.created'), 'success');

        return redirect()->to(site_url('milk/collections/' . $id));
    }

    public function show(int $id): string
    {
        $this->requirePermission('milk.view');
        $farmId = $this->requireFarm();

        try {
            $detail = $this->collections()->detail($farmId, $id);
        } catch (DomainException) {
            throw PageNotFoundException::forPageNotFound(lang('DFMS.common.no_records'));
        }

        $header = $detail['header'];

        return $this->render('milk/collection_show', $detail + [
            'available' => $detail['isDraft'] ? $this->collections()->availableProductions($farmId, (string) $header['collection_date'], (string) $header['session']) : [],
            'rules'     => $this->collections()->rules($farmId),
            'canEdit'   => $this->permissions()->can('milk.collection.create'),
            'canTest'   => $this->permissions()->can('milk.quality.create'),
            'canClose'  => $this->permissions()->can('milk.collection.close'),
        ], (string) $header['collection_code'], lang('DFMS.nav.collections'));
    }

    public function allocate(int $id): RedirectResponse
    {
        return $this->act('milk.collection.create', $id, fn (int $farmId) => $this->collections()->allocate($farmId, $id, (array) ($this->request->getPost('production_ids') ?? [])), 'collection.allocated', 'allocate');
    }

    public function unallocate(int $id): RedirectResponse
    {
        return $this->act('milk.collection.create', $id, fn (int $farmId) => $this->collections()->unallocate($farmId, $id, (array) ($this->request->getPost('item_ids') ?? [])), 'collection.unallocated', 'unallocate');
    }

    public function measure(int $id): RedirectResponse
    {
        return $this->act('milk.collection.create', $id, fn (int $farmId) => $this->collections()->measure($farmId, $id, (string) $this->request->getPost('total_quantity_litre')), 'collection.measured', 'measure');
    }

    public function test(int $id): RedirectResponse
    {
        $this->requirePermission('milk.quality.create');
        $farmId = $this->requireFarm();

        try {
            $outcome = $this->collections()->recordTest($farmId, (int) $this->auth()->id(), $id, (array) $this->request->getPost());
        } catch (DomainException $e) {
            return redirect()->to($this->url($id))->withInput()->with('errors', [$e->getMessage()]);
        } catch (Throwable $e) {
            log_message('error', 'Quality test failed: {message}', ['message' => $e->getMessage()]);

            return redirect()->to($this->url($id))->withInput()->with('errors', [lang('DFMS.message.action_failed')]);
        }

        $this->audit()->log('test', 'milk_collections', $id, null, $outcome);

        if ($outcome['result'] === 'pass') {
            dfms_flash(lang('DFMS.collection.test_passed'), 'success');
        } else {
            dfms_flash(lang('DFMS.collection.test_failed') . ' ' . implode(' ', $outcome['failures']), 'warning');
        }

        return redirect()->to($this->url($id));
    }

    public function close(int $id): RedirectResponse
    {
        return $this->act('milk.collection.close', $id, fn (int $farmId) => $this->collections()->close(
            $farmId,
            (int) $this->auth()->id(),
            $id,
            (string) $this->request->getPost('accepted_quantity_litre'),
            (string) $this->request->getPost('rejected_quantity_litre'),
            (string) $this->request->getPost('reason'),
        ), 'collection.closed', 'close');
    }

    public function discard(int $id): RedirectResponse
    {
        $this->requirePermission('milk.collection.create');
        $farmId = $this->requireFarm();

        try {
            $this->collections()->discard($farmId, $id);
        } catch (DomainException $e) {
            return redirect()->to($this->url($id))->with('errors', [$e->getMessage()]);
        } catch (Throwable $e) {
            log_message('error', 'Collection discard failed: {message}', ['message' => $e->getMessage()]);

            return redirect()->to($this->url($id))->with('errors', [lang('DFMS.message.action_failed')]);
        }

        $this->audit()->log('delete', 'milk_collections', $id, null, null);
        dfms_flash(lang('DFMS.collection.discarded'), 'success');

        return redirect()->to(site_url('milk/collections'));
    }

    /**
     * Shared runner: permission, farm, domain errors back to the batch page.
     */
    private function act(string $permission, int $id, callable $work, string $successKey, string $auditAction): RedirectResponse
    {
        $this->requirePermission($permission);
        $farmId = $this->requireFarm();

        try {
            $work($farmId);
        } catch (DomainException $e) {
            return redirect()->to($this->url($id))->withInput()->with('errors', [$e->getMessage()]);
        } catch (Throwable $e) {
            log_message('error', 'Collection {action} failed: {message}', ['action' => $auditAction, 'message' => $e->getMessage()]);

            return redirect()->to($this->url($id))->withInput()->with('errors', [lang('DFMS.message.action_failed')]);
        }

        $this->audit()->log($auditAction, 'milk_collections', $id, null, null);
        dfms_flash(lang('DFMS.' . $successKey), 'success');

        return redirect()->to($this->url($id));
    }

    private function url(int $id): string
    {
        return site_url('milk/collections/' . $id);
    }

    private function collections(): MilkCollectionService
    {
        return service('milkCollectionService');
    }
}
