<?php
/**
 * @var list<array<string, mixed>> $customers
 * @var list<array<string, mixed>> $products
 * @var bool   $canDiscount
 * @var string $basePath
 */
$errors   = session()->getFlashdata('errors') ?? [];
$errors   = is_array($errors) ? $errors : [$errors];
$oldItems = old('items');
$oldItems = is_array($oldItems) && $oldItems !== [] ? array_values($oldItems) : [['product_id' => '', 'description' => '', 'quantity' => '', 'unit_rate' => '', 'discount' => '', 'tax_percent' => '0']];
$productOptions = static function (string $selected) use ($products): string {
    $html = '<option value="">' . esc(lang('DFMS.common.select')) . '</option>';
    foreach ($products as $product) {
        $html .= '<option value="' . (int) $product['id'] . '" data-rate="' . esc((string) $product['default_rate'], 'attr') . '" data-name="' . esc((string) $product['name'], 'attr') . '"'
            . ((string) $product['id'] === $selected ? ' selected' : '') . '>'
            . esc($product['name'] . ' (' . $product['unit'] . ')') . '</option>';
    }

    return $html;
};
?>
<div class="card dfms-card">
    <div class="card-body">
        <?php if ($errors !== []): ?>
            <div class="alert alert-danger" role="alert">
                <strong><?= esc(lang('DFMS.common.error')) ?></strong>
                <ul class="mb-0 mt-1 ps-3">
                    <?php foreach ($errors as $error): ?><li><?= esc((string) $error) ?></li><?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if ($customers === []): ?>
            <div class="alert alert-warning"><?= esc(lang('DFMS.sales.no_customers')) ?>
                <a href="<?= site_url('sales/customers/create') ?>"><?= esc(lang('DFMS.action.create')) ?></a>
            </div>
        <?php endif; ?>

        <form action="<?= site_url($basePath) ?>" method="post" id="invoice-form" novalidate>
            <?= csrf_field() ?>

            <div class="row g-3">
                <div class="col-12 col-md-6 col-xl-4">
                    <label class="form-label" for="customer_id"><?= esc(lang('DFMS.sales.bill_to')) ?> <span class="text-danger">*</span></label>
                    <select class="form-select" id="customer_id" name="customer_id" required>
                        <option value=""><?= esc(lang('DFMS.sales.select_customer')) ?></option>
                        <?php foreach ($customers as $customer): ?>
                            <option value="<?= (int) $customer['id'] ?>"<?= (string) old('customer_id') === (string) $customer['id'] ? ' selected' : '' ?>>
                                <?= esc($customer['name'] . ' (' . $customer['customer_code'] . ')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-md-3 col-xl-2">
                    <label class="form-label" for="invoice_date"><?= esc(lang('DFMS.field.invoice_date')) ?> <span class="text-danger">*</span></label>
                    <input class="form-control" type="date" id="invoice_date" name="invoice_date" value="<?= esc((string) (old('invoice_date') ?? date('Y-m-d')), 'attr') ?>" required>
                </div>
                <div class="col-6 col-md-3 col-xl-2">
                    <label class="form-label" for="due_date"><?= esc(lang('DFMS.field.due_date')) ?></label>
                    <input class="form-control" type="date" id="due_date" name="due_date" value="<?= esc((string) old('due_date'), 'attr') ?>">
                </div>
            </div>

            <h2 class="h6 mt-4"><?= esc(lang('DFMS.sales.line_items')) ?></h2>
            <div class="table-responsive">
                <table class="table table-sm align-middle" id="invoice-lines">
                    <thead>
                        <tr>
                            <th style="min-width:180px"><?= esc(lang('DFMS.nav.products')) ?></th>
                            <th style="min-width:180px"><?= esc(lang('DFMS.field.description')) ?></th>
                            <th class="text-end" style="width:110px"><?= esc(lang('DFMS.field.quantity')) ?></th>
                            <th class="text-end" style="width:120px"><?= esc(lang('DFMS.field.unit_rate')) ?></th>
                            <?php if ($canDiscount): ?><th class="text-end" style="width:110px"><?= esc(lang('DFMS.field.discount')) ?></th><?php endif; ?>
                            <th class="text-end" style="width:90px"><?= esc(lang('DFMS.field.tax_percent')) ?></th>
                            <th class="text-end" style="width:120px"><?= esc(lang('DFMS.field.line_total')) ?></th>
                            <th style="width:40px"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($oldItems as $i => $item): ?>
                            <tr class="invoice-line">
                                <td><select class="form-select form-select-sm js-product" name="items[<?= (int) $i ?>][product_id]"><?= $productOptions((string) ($item['product_id'] ?? '')) ?></select></td>
                                <td><input class="form-control form-control-sm js-description" name="items[<?= (int) $i ?>][description]" maxlength="255" value="<?= esc((string) ($item['description'] ?? ''), 'attr') ?>"></td>
                                <td><input class="form-control form-control-sm text-end js-qty" type="number" min="0" step="0.001" name="items[<?= (int) $i ?>][quantity]" value="<?= esc((string) ($item['quantity'] ?? ''), 'attr') ?>"></td>
                                <td><input class="form-control form-control-sm text-end js-rate" type="number" min="0" step="0.01" name="items[<?= (int) $i ?>][unit_rate]" value="<?= esc((string) ($item['unit_rate'] ?? ''), 'attr') ?>"></td>
                                <?php if ($canDiscount): ?>
                                    <td><input class="form-control form-control-sm text-end js-discount" type="number" min="0" step="0.01" name="items[<?= (int) $i ?>][discount]" value="<?= esc((string) ($item['discount'] ?? ''), 'attr') ?>"></td>
                                <?php endif; ?>
                                <td><input class="form-control form-control-sm text-end js-tax" type="number" min="0" max="100" step="0.001" name="items[<?= (int) $i ?>][tax_percent]" value="<?= esc((string) ($item['tax_percent'] ?? '0'), 'attr') ?>"></td>
                                <td class="text-end js-line-total">0.00</td>
                                <td><button class="btn btn-sm btn-outline-danger js-remove-line" type="button" aria-label="<?= esc(lang('DFMS.sales.remove_line'), 'attr') ?>"><i class="bi bi-x-lg" aria-hidden="true"></i></button></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <button class="btn btn-sm btn-outline-primary" type="button" id="add-line">
                <i class="bi bi-plus-lg me-1" aria-hidden="true"></i><?= esc(lang('DFMS.sales.add_line')) ?>
            </button>

            <div class="row justify-content-end mt-3">
                <div class="col-12 col-md-5 col-xl-4">
                    <table class="table table-sm mb-0">
                        <tr><th><?= esc(lang('DFMS.field.subtotal')) ?></th><td class="text-end" id="sum-subtotal">0.00</td></tr>
                        <?php if ($canDiscount): ?><tr><th><?= esc(lang('DFMS.field.discount_total')) ?></th><td class="text-end" id="sum-discount">0.00</td></tr><?php endif; ?>
                        <tr><th><?= esc(lang('DFMS.field.tax_total')) ?></th><td class="text-end" id="sum-tax">0.00</td></tr>
                        <tr class="fw-semibold"><th><?= esc(lang('DFMS.field.grand_total')) ?></th><td class="text-end" id="sum-grand">0.00</td></tr>
                    </table>
                    <div class="form-text"><?= esc(lang('DFMS.sales.totals_preview_note')) ?></div>
                </div>
            </div>

            <div class="dfms-form-actions mt-4">
                <button class="btn btn-primary" type="submit"<?= $customers === [] ? ' disabled' : '' ?>>
                    <i class="bi bi-check2 me-1" aria-hidden="true"></i><?= esc(lang('DFMS.sales.post_invoice')) ?>
                </button>
                <a class="btn btn-outline-secondary" href="<?= site_url($basePath) ?>"><?= esc(lang('DFMS.action.cancel')) ?></a>
            </div>
        </form>
    </div>
</div>

<script src="<?= base_url('assets/js/modules/sales.js') ?>" defer></script>
