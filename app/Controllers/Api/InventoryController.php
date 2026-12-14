<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use DomainException;
use InvalidArgumentException;
use Throwable;

/**
 * Inventory stock on hand and the goods-receipt posting workflow.
 */
class InventoryController extends BaseApiController
{
    public function stock()
    {
        $farmId = $this->farmId();

        if ($farmId === null) {
            return $this->failure(lang('DFMS.farms.no_access'), [], 403);
        }

        if (! $this->can('inventory.view')) {
            return $this->failure(lang('DFMS.forbidden'), [], 403);
        }

        $db = db_connect();

        $products = $db->table('inventory_products p')
            ->select('p.id, p.sku, p.name, p.unit, p.reorder_level,
                COALESCE(SUM(b.quantity_available), 0) AS available')
            ->join('inventory_batches b', 'b.product_id = p.id AND b.farm_id = p.farm_id', 'left')
            ->where('p.farm_id', $farmId)
            ->where('p.is_active', 1)
            ->groupBy('p.id, p.sku, p.name, p.unit, p.reorder_level')
            ->orderBy('p.name', 'ASC')
            ->get()->getResultArray();

        $batches = $db->table('inventory_batches')
            ->select('id, product_id, batch_no, quantity_available, unit_cost, expiry_date')
            ->where('farm_id', $farmId)
            ->where('quantity_available >', 0)
            ->orderBy('expiry_date IS NULL', '', false)
            ->orderBy('expiry_date', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()->getResultArray();

        $grouped = [];

        foreach ($batches as $batch) {
            $grouped[(int) $batch['product_id']][] = $batch;
        }

        foreach ($products as &$product) {
            $product['batches'] = $grouped[(int) $product['id']] ?? [];
            $product['below_reorder'] = (float) $product['available'] <= (float) $product['reorder_level'];
        }
        unset($product);

        return $this->success($products, '', ['total' => count($products)]);
    }

    public function createGoodsReceipt()
    {
        $farmId = $this->farmId();

        if ($farmId === null) {
            return $this->failure(lang('DFMS.farms.no_access'), [], 403);
        }

        if (! $this->can('inventory.grn.post')) {
            return $this->failure(lang('DFMS.forbidden'), [], 403);
        }

        $input = $this->input();
        $items = is_array($input['items'] ?? null) ? array_values(array_filter($input['items'], 'is_array')) : [];

        if ($items === []) {
            return $this->failure(lang('DFMS.inventory.error.nothing_received'), [], 422);
        }

        try {
            $id = service('inventoryService')->postGoodsReceipt($farmId, $this->userId(), $input, $items);
        } catch (DomainException|InvalidArgumentException $e) {
            return $this->failure($e->getMessage(), [], 422);
        } catch (Throwable $e) {
            log_message('error', 'API goods receipt failed: {message}', ['message' => $e->getMessage()]);

            return $this->failure(lang('DFMS.message.action_failed'), [], 500);
        }

        return $this->success($this->goodsReceiptDetail($farmId, $id), lang('DFMS.message.created'), null, 201);
    }

    /**
     * Post a goods receipt. GRNs are created and posted atomically by
     * InventoryService, so a posted GRN is returned idempotently. As a
     * convenience for clients that only know the purchase order, an id that
     * is not a GRN is treated as a purchase order id when the body carries
     * the receipt lines.
     */
    public function postGoodsReceipt(int $id)
    {
        $farmId = $this->farmId();

        if ($farmId === null) {
            return $this->failure(lang('DFMS.farms.no_access'), [], 403);
        }

        if (! $this->can('inventory.grn.post')) {
            return $this->failure(lang('DFMS.forbidden'), [], 403);
        }

        $grn = $this->farmRow('goods_receipts', $id, $farmId);

        if ($grn !== null) {
            if ($grn['status'] === 'posted') {
                return $this->success($this->goodsReceiptDetail($farmId, $id), lang('DFMS.api.receipt_already_posted'));
            }

            return $this->failure(lang('DFMS.api.receipt_not_postable'), [], 409);
        }

        $po = $this->farmRow('purchase_orders', $id, $farmId);

        if ($po === null) {
            return $this->failure(lang('DFMS.common.no_records'), [], 404);
        }

        $input = $this->input();
        $items = is_array($input['items'] ?? null) ? array_values(array_filter($input['items'], 'is_array')) : [];

        if ($items === []) {
            return $this->failure(lang('DFMS.inventory.error.nothing_received'), [], 422);
        }

        $input['purchase_order_id'] = $id;

        try {
            $grnId = service('inventoryService')->postGoodsReceipt($farmId, $this->userId(), $input, $items);
        } catch (DomainException|InvalidArgumentException $e) {
            return $this->failure($e->getMessage(), [], 422);
        } catch (Throwable $e) {
            log_message('error', 'API goods receipt post failed: {message}', ['message' => $e->getMessage()]);

            return $this->failure(lang('DFMS.message.action_failed'), [], 500);
        }

        return $this->success($this->goodsReceiptDetail($farmId, $grnId), lang('DFMS.api.receipt_posted'), null, 201);
    }

    /**
     * @return array<string, mixed>
     */
    private function goodsReceiptDetail(int $farmId, int $id): array
    {
        $db = db_connect();

        $grn = $db->table('goods_receipts g')
            ->select('g.*, s.name AS supplier_name')
            ->join('suppliers s', 's.id = g.supplier_id AND s.farm_id = g.farm_id', 'left')
            ->where('g.farm_id', $farmId)->where('g.id', $id)
            ->get()->getRowArray();

        if ($grn === null) {
            return ['id' => $id];
        }

        $grn['items'] = $db->table('goods_receipt_items i')
            ->select('i.*, p.sku, p.name AS product_name')
            ->join('inventory_products p', 'p.id = i.product_id AND p.farm_id = i.farm_id', 'left')
            ->where('i.farm_id', $farmId)->where('i.goods_receipt_id', $id)
            ->orderBy('i.id', 'ASC')->get()->getResultArray();

        return $grn;
    }
}
