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
 * Goods receipt (GRN) entry against an approved purchase order, and view.
 */
class GoodsReceiptController extends BaseController
{
    private const BASE = 'purchases/goods-receipts';

    public function create(): string
    {
        $this->requirePermission('inventory.grn.post');
        $farmId = $this->requireFarm();
        $db     = db_connect();
        $poId   = (int) ($this->request->getGet('po') ?? old('purchase_order_id') ?? 0);
        $po     = null;
        $lines  = [];

        if ($poId > 0) {
            $po = $db->table('purchase_orders o')
                ->select('o.*, s.name AS supplier_name')
                ->join('suppliers s', 's.id = o.supplier_id AND s.farm_id = o.farm_id', 'left')
                ->where('o.farm_id', $farmId)->where('o.id', $poId)->whereIn('o.status', ['approved', 'partial'])
                ->get()->getRowArray();

            $lines = $po === null ? [] : $this->inventory()->orderLines($farmId, $poId);
        }

        return $this->render('purchases/grn_form', [
            'po'         => $po,
            'lines'      => $lines,
            'openOrders' => $db->table('purchase_orders o')
                ->select('o.id, o.po_number, o.order_date, o.status, s.name AS supplier_name')
                ->join('suppliers s', 's.id = o.supplier_id AND s.farm_id = o.farm_id', 'left')
                ->where('o.farm_id', $farmId)->whereIn('o.status', ['approved', 'partial'])
                ->orderBy('o.order_date')->get()->getResultArray(),
            'basePath'   => self::BASE,
        ], lang('DFMS.inventory.new_grn'), lang('DFMS.nav.goods_receipts'));
    }

    public function store(): RedirectResponse
    {
        $this->requirePermission('inventory.grn.post');
        $farmId = $this->requireFarm();
        $items  = $this->request->getPost('items');

        try {
            $grnId = $this->inventory()->postGoodsReceipt($farmId, (int) $this->auth()->id(), [
                'purchase_order_id' => $this->request->getPost('purchase_order_id'),
                'received_date'     => (string) $this->request->getPost('received_date'),
                'supplier_invoice_no' => (string) $this->request->getPost('supplier_invoice_no'),
                'due_date'          => (string) $this->request->getPost('due_date'),
            ], is_array($items) ? array_values($items) : []);
        } catch (DomainException|InvalidArgumentException $e) {
            return redirect()->back()->withInput()->with('errors', [$e->getMessage()]);
        } catch (Throwable $e) {
            log_message('error', 'GRN posting failed: {message}', ['message' => $e->getMessage()]);

            return redirect()->back()->withInput()->with('errors', [lang('DFMS.message.action_failed')]);
        }

        dfms_flash(lang('DFMS.inventory.grn_posted'), 'success');

        return redirect()->to(site_url(self::BASE . '/' . $grnId));
    }

    public function show(int $id): string
    {
        $this->requirePermission('purchase.view');
        $farmId = $this->requireFarm();
        $db     = db_connect();

        $grn = $db->table('goods_receipts g')
            ->select('g.*, o.po_number, o.id AS po_id, s.name AS supplier_name, u.name AS received_by_name')
            ->join('purchase_orders o', 'o.id = g.purchase_order_id AND o.farm_id = g.farm_id', 'left')
            ->join('suppliers s', 's.id = o.supplier_id AND s.farm_id = o.farm_id', 'left')
            ->join('users u', 'u.id = g.received_by', 'left')
            ->where('g.farm_id', $farmId)->where('g.id', $id)
            ->get()->getRowArray();

        if ($grn === null) {
            throw PageNotFoundException::forPageNotFound(lang('DFMS.common.no_records'));
        }

        $items = $db->table('goods_receipt_items i')
            ->select('i.*, p.sku, p.name AS product_name, p.unit, b.batch_no, b.expiry_date')
            ->join('inventory_products p', 'p.id = i.product_id AND p.farm_id = i.farm_id', 'inner')
            ->join('inventory_batches b', 'b.id = i.batch_id', 'left')
            ->where('i.farm_id', $farmId)->where('i.goods_receipt_id', $id)->orderBy('i.id')
            ->get()->getResultArray();

        $journal = $db->table('journal_entries')->select('id, journal_no, status')
            ->where('farm_id', $farmId)->where('source_type', 'goods_receipt')->where('source_id', $id)
            ->get()->getRowArray();

        return $this->render('purchases/grn_show', [
            'grn'          => $grn,
            'items'        => $items,
            'journal'      => $journal,
            'journalLines' => $journal === null ? [] : $this->inventory()->journalLines($farmId, (int) $journal['id']),
            'basePath'     => self::BASE,
        ], (string) $grn['grn_number'], lang('DFMS.nav.goods_receipts'));
    }

    private function inventory(): InventoryService
    {
        return service('inventoryService');
    }
}
