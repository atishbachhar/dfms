<?php
/**
 * @var list<array<string, mixed>> $suppliers
 * @var list<array<string, mixed>> $products
 * @var string $basePath
 */
$oldItems = old('items');
$oldItems = is_array($oldItems) && $oldItems !== [] ? array_values($oldItems) : [['product_id' => '', 'quantity' => '', 'unit_rate' => '', 'tax_percent' => '0']];
?>
<div class="card dfms-card">
    <div class="card-body">
        <?= view('components/form_errors') ?>

        <?php if ($suppliers === [] || $products === []): ?>
            <div class="alert alert-warning"><?= esc(lang('DFMS.inventory.po_prerequisites')) ?>
                <a href="<?= site_url('purchases/suppliers/create') ?>"><?= esc(lang('DFMS.nav.suppliers')) ?></a> ·
                <a href="<?= site_url('inventory/products/create') ?>"><?= esc(lang('DFMS.nav.products')) ?></a>
            </div>
        <?php endif; ?>

        <form action="<?= site_url($basePath) ?>" method="post" id="po-form" novalidate>
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-12 col-md-6 col-xl-4">
                    <label class="form-label" for="supplier_id"><?= esc(lang('DFMS.field.supplier_id')) ?> <span class="text-danger">*</span></label>
                    <select class="form-select" id="supplier_id" name="supplier_id" required>
                        <option value=""><?= esc(lang('DFMS.common.select')) ?></option>
                        <?php foreach ($suppliers as $s): ?>
                            <option value="<?= (int) $s['id'] ?>"<?= (string) old('supplier_id') === (string) $s['id'] ? ' selected' : '' ?>><?= esc($s['name'] . ' (' . $s['supplier_code'] . ')') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-md-3 col-xl-2">
                    <label class="form-label" for="order_date"><?= esc(lang('DFMS.field.order_date')) ?> <span class="text-danger">*</span></label>
                    <input class="form-control" type="date" id="order_date" name="order_date" value="<?= esc((string) (old('order_date') ?? date('Y-m-d')), 'attr') ?>" required>
                </div>
                <div class="col-6 col-md-3 col-xl-2">
                    <label class="form-label" for="expected_date"><?= esc(lang('DFMS.field.expected_date')) ?></label>
                    <input class="form-control" type="date" id="expected_date" name="expected_date" value="<?= esc((string) old('expected_date'), 'attr') ?>">
                </div>
            </div>

            <h2 class="h6 mt-4"><?= esc(lang('DFMS.sales.line_items')) ?></h2>
            <div class="table-responsive">
                <table class="table table-sm align-middle" id="po-lines">
                    <thead>
                        <tr>
                            <th style="min-width:220px"><?= esc(lang('DFMS.nav.products')) ?></th>
                            <th class="text-end" style="width:120px"><?= esc(lang('DFMS.field.quantity')) ?></th>
                            <th class="text-end" style="width:130px"><?= esc(lang('DFMS.field.unit_rate')) ?></th>
                            <th class="text-end" style="width:90px"><?= esc(lang('DFMS.field.tax_percent')) ?></th>
                            <th class="text-end" style="width:130px"><?= esc(lang('DFMS.field.line_total')) ?></th>
                            <th style="width:40px"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($oldItems as $i => $item): ?>
                            <tr>
                                <td>
                                    <select class="form-select form-select-sm" name="items[<?= (int) $i ?>][product_id]">
                                        <option value=""><?= esc(lang('DFMS.common.select')) ?></option>
                                        <?php foreach ($products as $p): ?>
                                            <option value="<?= (int) $p['id'] ?>"<?= (string) ($item['product_id'] ?? '') === (string) $p['id'] ? ' selected' : '' ?>><?= esc($p['name'] . ' · ' . $p['sku'] . ' (' . $p['unit'] . ')') ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td><input class="form-control form-control-sm text-end js-qty" type="number" min="0" step="0.001" name="items[<?= (int) $i ?>][quantity]" value="<?= esc((string) ($item['quantity'] ?? ''), 'attr') ?>"></td>
                                <td><input class="form-control form-control-sm text-end js-rate" type="number" min="0" step="0.01" name="items[<?= (int) $i ?>][unit_rate]" value="<?= esc((string) ($item['unit_rate'] ?? ''), 'attr') ?>"></td>
                                <td><input class="form-control form-control-sm text-end js-tax" type="number" min="0" max="100" step="0.001" name="items[<?= (int) $i ?>][tax_percent]" value="<?= esc((string) ($item['tax_percent'] ?? '0'), 'attr') ?>"></td>
                                <td class="text-end js-line-total">0.00</td>
                                <td><button class="btn btn-sm btn-outline-danger js-remove-line" type="button" aria-label="<?= esc(lang('DFMS.sales.remove_line'), 'attr') ?>"><i class="bi bi-x-lg" aria-hidden="true"></i></button></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <button class="btn btn-sm btn-outline-primary js-add-line" type="button"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i><?= esc(lang('DFMS.sales.add_line')) ?></button>

            <div class="row justify-content-end mt-3">
                <div class="col-12 col-md-5 col-xl-4">
                    <table class="table table-sm mb-0">
                        <tr><th><?= esc(lang('DFMS.field.subtotal')) ?></th><td class="text-end" id="sum-subtotal">0.00</td></tr>
                        <tr><th><?= esc(lang('DFMS.field.tax_total')) ?></th><td class="text-end" id="sum-tax">0.00</td></tr>
                        <tr class="fw-semibold"><th><?= esc(lang('DFMS.field.grand_total')) ?></th><td class="text-end" id="sum-grand">0.00</td></tr>
                    </table>
                    <div class="form-text"><?= esc(lang('DFMS.sales.totals_preview_note')) ?></div>
                </div>
            </div>

            <div class="dfms-form-actions mt-4">
                <button class="btn btn-primary" type="submit"><i class="bi bi-check2 me-1" aria-hidden="true"></i><?= esc(lang('DFMS.inventory.save_po')) ?></button>
                <a class="btn btn-outline-secondary" href="<?= site_url($basePath) ?>"><?= esc(lang('DFMS.action.cancel')) ?></a>
            </div>
        </form>
    </div>
</div>
<script src="<?= base_url('assets/js/modules/inventory.js') ?>" defer></script>
