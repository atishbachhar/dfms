<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\InventoryService;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use DomainException;
use InvalidArgumentException;
use Throwable;

/**
 * Purchase orders: entry with lines, approval and cancellation.
 * Listing stays on the generic ResourceController.
 */
class PurchaseOrderController extends BaseController
{
    private const BASE = 'purchases/orders';

    public function create(): string
    {
        $this->requirePermission('purchase.create');
        $farmId = $this->requireFarm();
        $db     = db_connect();

        return $this->render('purchases/po_form', [
            'suppliers' => $db->table('suppliers')->select('id, supplier_code, name')
                ->where('farm_id', $farmId)->where('status', 'active')->orderBy('name')->get()->getResultArray(),
            'products'  => $db->table('inventory_products')->select('id, sku, name, unit')
                ->where('farm_id', $farmId)->where('is_active', 1)->orderBy('name')->get()->getResultArray(),
            'basePath'  => self::BASE,
        ], lang('DFMS.inventory.new_po'), lang('DFMS.nav.purchase_orders'));
    }

    public function store(): RedirectResponse
    {
        $this->requirePermission('purchase.create');
        $farmId = $this->requireFarm();
        $items  = $this->request->getPost('items');

        try {
            $poId = $this->inventory()->createPurchaseOrder($farmId, (int) $this->auth()->id(), [
                'supplier_id'   => $this->request->getPost('supplier_id'),
                'order_date'    => (string) $this->request->getPost('order_date'),
                'expected_date' => (string) $this->request->getPost('expected_date'),
            ], is_array($items) ? array_values($items) : []);
        } catch (DomainException|InvalidArgumentException $e) {
            return redirect()->back()->withInput()->with('errors', [$e->getMessage()]);
        } catch (Throwable $e) {
            log_message('error', 'PO creation failed: {message}', ['message' => $e->getMessage()]);

            return redirect()->back()->withInput()->with('errors', [lang('DFMS.message.action_failed')]);
        }

        dfms_flash(lang('DFMS.inventory.po_saved'), 'success');

        return redirect()->to(site_url(self::BASE . '/' . $poId));
    }

    public function show(int $id): string
    {
        $this->requirePermission('purchase.view');
        $farmId = $this->requireFarm();
        $db     = db_connect();

        $po = $db->table('purchase_orders o')
            ->select('o.*, s.name AS supplier_name, s.supplier_code, u.name AS created_by_name')
            ->join('suppliers s', 's.id = o.supplier_id AND s.farm_id = o.farm_id', 'left')
            ->join('users u', 'u.id = o.created_by', 'left')
            ->where('o.farm_id', $farmId)->where('o.id', $id)
            ->get()->getRowArray();

        if ($po === null) {
            throw PageNotFoundException::forPageNotFound(lang('DFMS.common.no_records'));
        }

        $receipts = $db->table('goods_receipts')->select('id, grn_number, received_date, status')
            ->where('farm_id', $farmId)->where('purchase_order_id', $id)->orderBy('received_date')
            ->get()->getResultArray();

        $can = $this->permissions();

        return $this->render('purchases/po_show', [
            'po'         => $po,
            'lines'      => $this->inventory()->orderLines($farmId, $id),
            'receipts'   => $receipts,
            'canApprove' => $po['status'] === 'draft' && $can->can('purchase.approve'),
            'canCancel'  => in_array($po['status'], ['draft', 'approved'], true) && $can->can('purchase.approve'),
            'canReceive' => in_array($po['status'], ['approved', 'partial'], true) && $can->can('inventory.grn.post'),
            'basePath'   => self::BASE,
        ], (string) $po['po_number'], lang('DFMS.nav.purchase_orders'));
    }

    public function approve(int $id): RedirectResponse
    {
        $this->requirePermission('purchase.approve');
        $farmId = $this->requireFarm();

        $this->attempt(
            fn () => $this->inventory()->approvePurchaseOrder($farmId, $id, (int) $this->auth()->id()),
            lang('DFMS.inventory.po_approved'),
            'PO approval',
        );

        return redirect()->to(site_url(self::BASE . '/' . $id));
    }

    public function cancel(int $id): RedirectResponse
    {
        $this->requirePermission('purchase.approve');
        $farmId = $this->requireFarm();

        $this->attempt(
            fn () => $this->inventory()->cancelPurchaseOrder($farmId, $id, (int) $this->auth()->id()),
            lang('DFMS.inventory.po_cancelled'),
            'PO cancel',
        );

        return redirect()->to(site_url(self::BASE . '/' . $id));
    }

    private function inventory(): InventoryService
    {
        return service('inventoryService');
    }
}
