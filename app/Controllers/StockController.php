<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\InventoryService;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use DomainException;
use InvalidArgumentException;
use Throwable;

/**
 * Stock on hand and stock issue.
 */
class StockController extends BaseController
{
    public function index(): string
    {
        $this->requirePermission('inventory.view');
        $farmId = $this->requireFarm();

        return $this->render('inventory/stock', [
            'rows'       => $this->inventory()->stockOnHand($farmId),
            'mismatches' => $this->inventory()->reconcile($farmId),
            'canIssue'   => $this->permissions()->can('inventory.manage'),
            'canAdjust'  => $this->permissions()->can('inventory.adjust'),
        ], lang('DFMS.inventory.stock_on_hand'), lang('DFMS.nav.inventory_purchase'));
    }

    public function issueForm(): string
    {
        $this->requirePermission('inventory.manage');
        $farmId = $this->requireFarm();

        $products = array_values(array_filter(
            $this->inventory()->stockOnHand($farmId),
            static fn (array $row): bool => (int) $row['is_active'] === 1,
        ));

        return $this->render('inventory/issue_form', [
            'products'        => $products,
            'accounts'        => $this->inventory()->issueAccounts($farmId),
            'selectedProduct' => (int) ($this->request->getGet('product_id') ?? 0),
            'canWriteOff'     => $this->permissions()->can('inventory.adjust'),
        ], lang('DFMS.inventory.issue_stock'), lang('DFMS.nav.inventory_purchase'));
    }

    public function issue(): RedirectResponse
    {
        $this->requirePermission('inventory.manage');
        $farmId = $this->requireFarm();
        $type   = (string) ($this->request->getPost('type') ?? 'issue');

        if ($type === 'write_off') {
            $this->requirePermission('inventory.adjust');
        }

        try {
            $this->inventory()->issueStock($farmId, (int) $this->auth()->id(), [
                'product_id'         => $this->request->getPost('product_id'),
                'quantity'           => (string) $this->request->getPost('quantity'),
                'issue_date'         => (string) $this->request->getPost('issue_date'),
                'expense_account_id' => $this->request->getPost('expense_account_id'),
                'batch_id'           => $this->request->getPost('batch_id'),
                'notes'              => (string) $this->request->getPost('notes'),
                'type'               => $type,
            ]);
        } catch (DomainException|InvalidArgumentException $e) {
            return redirect()->back()->withInput()->with('errors', [$e->getMessage()]);
        } catch (Throwable $e) {
            log_message('error', 'Stock issue failed: {message}', ['message' => $e->getMessage()]);

            return redirect()->back()->withInput()->with('errors', [lang('DFMS.message.action_failed')]);
        }

        dfms_flash(lang('DFMS.inventory.issue_posted'), 'success');

        return redirect()->to(site_url('inventory/stock'));
    }

    public function openingForm(): string
    {
        $this->requirePermission('inventory.adjust');
        $farmId = $this->requireFarm();

        return $this->render('inventory/opening_form', [
            'products' => db_connect()->table('inventory_products')->select('id, sku, name, unit, track_batch')
                ->where('farm_id', $farmId)->where('is_active', 1)->orderBy('name')->get()->getResultArray(),
        ], lang('DFMS.inventory.opening_stock'), lang('DFMS.nav.inventory_purchase'));
    }

    public function opening(): RedirectResponse
    {
        $this->requirePermission('inventory.adjust');
        $farmId = $this->requireFarm();

        try {
            $this->inventory()->recordOpeningStock($farmId, (int) $this->auth()->id(), [
                'product_id'  => $this->request->getPost('product_id'),
                'quantity'    => (string) $this->request->getPost('quantity'),
                'unit_cost'   => (string) $this->request->getPost('unit_cost'),
                'entry_date'  => (string) $this->request->getPost('entry_date'),
                'batch_no'    => (string) $this->request->getPost('batch_no'),
                'expiry_date' => (string) $this->request->getPost('expiry_date'),
                'notes'       => (string) $this->request->getPost('notes'),
            ]);
        } catch (DomainException|InvalidArgumentException $e) {
            return redirect()->back()->withInput()->with('errors', [$e->getMessage()]);
        } catch (Throwable $e) {
            log_message('error', 'Opening stock failed: {message}', ['message' => $e->getMessage()]);

            return redirect()->back()->withInput()->with('errors', [lang('DFMS.message.action_failed')]);
        }

        dfms_flash(lang('DFMS.inventory.opening_posted'), 'success');

        return redirect()->to(site_url($this->request->getPost('add_another') ? 'inventory/opening' : 'inventory/stock'));
    }

    /**
     * JSON: available batches for a product (issue form helper).
     */
    public function batches(int $productId): ResponseInterface
    {
        $this->requirePermission('inventory.view');

        $includeExpired = $this->request->getGet('all') === '1' && $this->permissions()->can('inventory.adjust');

        return $this->success($this->inventory()->availableBatches($this->requireFarm(), $productId, $includeExpired));
    }

    private function inventory(): InventoryService
    {
        return service('inventoryService');
    }
}
