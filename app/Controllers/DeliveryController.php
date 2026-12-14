<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Libraries\Money;
use App\Services\DeliveryService;
use App\Services\MilkProductionService;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use DomainException;
use Throwable;

/**
 * Milk delivery sheet, delivery detail and delivery billing.
 */
class DeliveryController extends BaseController
{
    public function create(): string
    {
        $this->requirePermission('sales.delivery.create');
        $farmId = $this->requireFarm();
        $db     = db_connect();

        $date    = (string) ($this->request->getGet('date') ?: date('Y-m-d'));
        $session = (string) ($this->request->getGet('session') ?: (date('H') < 14 ? 'morning' : 'evening'));
        $routeId = (int) ($this->request->getGet('route_id') ?? 0);
        $error   = null;
        $plan    = [];

        if (! in_array($session, MilkProductionService::SESSIONS, true)) {
            $session = 'morning';
        }

        try {
            $plan = $this->deliveries()->plan($farmId, $date, $routeId ?: null);
        } catch (DomainException $e) {
            $error = $e->getMessage();
            $date  = date('Y-m-d');
        }

        return $this->render('sales/delivery_form', [
            'date'      => $date,
            'session'   => $session,
            'routeId'   => $routeId,
            'plan'      => $plan,
            'error'     => $error,
            'routes'    => $db->table('delivery_routes')->select('id, name, route_code')->where(['farm_id' => $farmId, 'is_active' => 1])->orderBy('name')->get()->getResultArray(),
            'customers' => $db->table('customers')->select('id, name, customer_code')->where(['farm_id' => $farmId, 'status' => 'active'])->orderBy('name')->get()->getResultArray(),
            'products'  => $db->table('milk_products')->select('id, name, unit, default_rate')->where(['farm_id' => $farmId, 'is_active' => 1])->orderBy('name')->get()->getResultArray(),
            'position'  => $this->deliveries()->milkPosition($farmId, $date),
            'limited'   => $this->deliveries()->limitToAccepted($farmId),
        ], lang('DFMS.delivery.new'), lang('DFMS.nav.deliveries'));
    }

    public function store(): RedirectResponse
    {
        $this->requirePermission('sales.delivery.create');
        $farmId = $this->requireFarm();

        try {
            $id = $this->deliveries()->record($farmId, (int) $this->auth()->id(), [
                'delivery_date' => (string) $this->request->getPost('delivery_date'),
                'session'       => (string) $this->request->getPost('session'),
                'route_id'      => $this->request->getPost('route_id'),
                'notes'         => (string) $this->request->getPost('notes'),
            ], array_values((array) ($this->request->getPost('lines') ?? [])));
        } catch (DomainException $e) {
            return redirect()->back()->withInput()->with('errors', [$e->getMessage()]);
        } catch (Throwable $e) {
            log_message('error', 'Delivery record failed: {message}', ['message' => $e->getMessage()]);

            return redirect()->back()->withInput()->with('errors', [lang('DFMS.message.action_failed')]);
        }

        $this->audit()->log('create', 'milk_deliveries', $id, null, null);
        dfms_flash(lang('DFMS.delivery.recorded'), 'success');

        return redirect()->to(site_url('sales/deliveries/' . $id));
    }

    public function show(int $id): string
    {
        $this->requirePermission('sales.view');
        $farmId = $this->requireFarm();

        try {
            $detail = $this->deliveries()->detail($farmId, $id);
        } catch (DomainException) {
            throw PageNotFoundException::forPageNotFound(lang('DFMS.common.no_records'));
        }

        return $this->render('sales/delivery_show', $detail + [
            'canCancel' => $this->permissions()->can('sales.delivery.create'),
        ], (string) $detail['header']['delivery_no'], lang('DFMS.nav.deliveries'));
    }

    public function cancel(int $id): RedirectResponse
    {
        $this->requirePermission('sales.delivery.create');
        $farmId = $this->requireFarm();

        if ($this->attempt(fn () => $this->deliveries()->cancel($farmId, $id), lang('DFMS.delivery.cancelled'), 'Delivery cancel')) {
            $this->audit()->log('cancel', 'milk_deliveries', $id, null, null);
        }

        return redirect()->to(site_url('sales/deliveries/' . $id));
    }

    public function billingForm(): string
    {
        $this->requirePermission('sales.invoice.create');
        $farmId = $this->requireFarm();

        $from = (string) ($this->request->getGet('from') ?: date('Y-m-01'));
        $to   = (string) ($this->request->getGet('to') ?: date('Y-m-d'));
        $rows = [];
        $error = null;

        try {
            $rows = $this->deliveries()->unbilled($farmId, $from, $to);
        } catch (DomainException $e) {
            $error = $e->getMessage();
        }

        $total = 0;
        foreach ($rows as $row) {
            $total += Money::toPaise($row['amount']);
        }

        return $this->render('sales/delivery_billing', [
            'from'   => $from,
            'to'     => $to,
            'rows'   => $rows,
            'total'  => Money::fromPaise($total),
            'error'  => $error,
            'result' => session()->getFlashdata('billing_result'),
        ], lang('DFMS.delivery.billing'), lang('DFMS.nav.deliveries'));
    }

    public function bill(): RedirectResponse
    {
        $this->requirePermission('sales.invoice.create');
        $farmId = $this->requireFarm();

        $from = (string) $this->request->getPost('from');
        $to   = (string) $this->request->getPost('to');
        $back = site_url('sales/billing') . '?' . http_build_query(['from' => $from, 'to' => $to]);
        $due  = trim((string) $this->request->getPost('due_date'));

        try {
            $result = $this->deliveries()->bill(
                $farmId,
                (int) $this->auth()->id(),
                $from,
                $to,
                (string) $this->request->getPost('invoice_date'),
                $due !== '' ? $due : null,
                (array) ($this->request->getPost('customer_ids') ?? []),
            );
        } catch (DomainException $e) {
            return redirect()->to($back)->with('errors', [$e->getMessage()]);
        } catch (Throwable $e) {
            log_message('error', 'Delivery billing failed: {message}', ['message' => $e->getMessage()]);

            return redirect()->to($back)->with('errors', [lang('DFMS.message.action_failed')]);
        }

        $this->audit()->log('bill', 'milk_deliveries', null, null, ['from' => $from, 'to' => $to, 'billed' => count($result['billed']), 'failed' => count($result['failed'])]);
        dfms_flash(lang('DFMS.delivery.billed', [count($result['billed']), count($result['failed'])]), $result['failed'] === [] ? 'success' : 'warning');

        return redirect()->to($back)->with('billing_result', $result);
    }

    private function deliveries(): DeliveryService
    {
        return service('deliveryService');
    }
}
