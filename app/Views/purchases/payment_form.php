<?php
/**
 * @var list<array<string, mixed>> $suppliers
 * @var int $selectedSupplier
 * @var int $selectedBill
 * @var list<string> $methods
 */
$supplier = (string) (old('supplier_id') ?? ($selectedSupplier > 0 ? $selectedSupplier : ''));
$oldAlloc = old('allocations');
$mode     = (string) (old('allocation_mode') ?? ($selectedBill > 0 ? 'manual' : 'auto'));
?>
<?= view('components/form_errors') ?>

<form action="<?= site_url('purchases/payments') ?>" method="post" id="supplier-payment-form" novalidate
      data-bills-url="<?= esc(site_url('purchases/suppliers/__ID__/open-bills'), 'attr') ?>"
      data-preselect-bill="<?= (int) $selectedBill ?>"
      data-old-allocations="<?= esc(json_encode(is_array($oldAlloc) ? $oldAlloc : new stdClass()), 'attr') ?>"
      data-label-owed="<?= esc(lang('DFMS.payable.owed'), 'attr') ?>"
      data-label-advance="<?= esc(lang('DFMS.payable.advance_held'), 'attr') ?>"
      data-label-none="<?= esc(lang('DFMS.payable.no_open_bills'), 'attr') ?>"
      data-label-pick="<?= esc(lang('DFMS.payable.select_supplier_first'), 'attr') ?>">
    <?= csrf_field() ?>

    <div class="card dfms-card mb-3">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-12 col-md-6 col-xl-4">
                    <label class="form-label" for="supplier_id"><?= esc(lang('DFMS.field.supplier_id')) ?> <span class="text-danger">*</span></label>
                    <select class="form-select" id="supplier_id" name="supplier_id" required>
                        <option value=""><?= esc(lang('DFMS.common.select')) ?></option>
                        <?php foreach ($suppliers as $row): ?>
                            <option value="<?= (int) $row['id'] ?>"<?= $supplier === (string) $row['id'] ? ' selected' : '' ?>><?= esc($row['name'] . ' (' . $row['supplier_code'] . ')') ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-text" data-supplier-balance></div>
                </div>
                <div class="col-6 col-md-3 col-xl-2">
                    <label class="form-label" for="payment_date"><?= esc(lang('DFMS.field.payment_date')) ?> <span class="text-danger">*</span></label>
                    <input class="form-control" type="date" id="payment_date" name="payment_date" max="<?= date('Y-m-d') ?>" value="<?= esc((string) (old('payment_date') ?? date('Y-m-d')), 'attr') ?>" required>
                </div>
                <div class="col-6 col-md-3 col-xl-2">
                    <label class="form-label" for="amount"><?= esc(lang('DFMS.field.amount')) ?> <span class="text-danger">*</span></label>
                    <input class="form-control text-end" type="number" min="0.01" step="0.01" id="amount" name="amount" value="<?= esc((string) old('amount'), 'attr') ?>" required>
                    <button class="btn btn-link btn-sm p-0 mt-1" type="button" data-pay-all hidden><?= esc(lang('DFMS.payable.pay_all_open')) ?></button>
                </div>
                <div class="col-6 col-md-3 col-xl-2">
                    <label class="form-label" for="payment_method"><?= esc(lang('DFMS.field.payment_method')) ?> <span class="text-danger">*</span></label>
                    <select class="form-select" id="payment_method" name="payment_method" required>
                        <?php foreach ($methods as $method): ?>
                            <option value="<?= esc($method, 'attr') ?>"<?= (string) (old('payment_method') ?? 'bank') === $method ? ' selected' : '' ?>><?= esc(lang('DFMS.status.' . $method)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-md-3 col-xl-2">
                    <label class="form-label" for="reference_no"><?= esc(lang('DFMS.field.reference_no')) ?> <span class="text-danger" data-ref-required>*</span></label>
                    <input class="form-control" id="reference_no" name="reference_no" maxlength="100" value="<?= esc((string) old('reference_no'), 'attr') ?>" placeholder="<?= esc(lang('DFMS.payable.reference_hint'), 'attr') ?>">
                </div>
                <div class="col-12">
                    <label class="form-label" for="notes"><?= esc(lang('DFMS.field.notes')) ?></label>
                    <input class="form-control" id="notes" name="notes" maxlength="255" value="<?= esc((string) old('notes'), 'attr') ?>">
                </div>
            </div>
        </div>
    </div>

    <div class="card dfms-card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h2 class="h6 mb-0"><?= esc(lang('DFMS.payable.allocate_to_bills')) ?></h2>
            <div class="btn-group btn-group-sm" role="group" aria-label="<?= esc(lang('DFMS.payable.allocate_to_bills'), 'attr') ?>">
                <input type="radio" class="btn-check" name="allocation_mode" id="mode-auto" value="auto"<?= $mode === 'auto' ? ' checked' : '' ?>>
                <label class="btn btn-outline-secondary" for="mode-auto"><?= esc(lang('DFMS.payable.mode_auto')) ?></label>
                <input type="radio" class="btn-check" name="allocation_mode" id="mode-manual" value="manual"<?= $mode === 'manual' ? ' checked' : '' ?>>
                <label class="btn btn-outline-secondary" for="mode-manual"><?= esc(lang('DFMS.payable.mode_manual')) ?></label>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0" id="bill-table">
                <thead>
                    <tr>
                        <th><?= esc(lang('DFMS.field.grn_number')) ?></th>
                        <th><?= esc(lang('DFMS.field.supplier_invoice_no')) ?></th>
                        <th><?= esc(lang('DFMS.field.received_date')) ?></th>
                        <th><?= esc(lang('DFMS.field.due_date')) ?></th>
                        <th class="text-end"><?= esc(lang('DFMS.field.bill_amount')) ?></th>
                        <th class="text-end"><?= esc(lang('DFMS.payable.open')) ?></th>
                        <th class="text-end" style="width:150px"><?= esc(lang('DFMS.field.allocated_amount')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <tr data-empty><td colspan="7" class="text-body-tertiary py-3"><?= esc(lang('DFMS.payable.select_supplier_first')) ?></td></tr>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="6" class="text-end"><?= esc(lang('DFMS.payable.advance_left')) ?></th>
                        <th class="text-end" data-left>0.00</th>
                    </tr>
                </tfoot>
            </table>
        </div>
        <div class="card-footer small text-body-secondary"><?= esc(lang('DFMS.payable.allocation_note')) ?></div>
    </div>

    <div class="dfms-form-actions d-flex gap-2">
        <button class="btn btn-primary" type="submit"><i class="bi bi-check2 me-1" aria-hidden="true"></i><?= esc(lang('DFMS.payable.post_payment')) ?></button>
        <a class="btn btn-outline-secondary" href="<?= site_url('purchases/payments') ?>"><?= esc(lang('DFMS.action.cancel')) ?></a>
    </div>
</form>

<script src="<?= base_url('assets/js/modules/payables.js') ?>" defer></script>
