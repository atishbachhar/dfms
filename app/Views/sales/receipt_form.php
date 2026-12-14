<?php
/**
 * @var list<array<string, mixed>> $customers
 * @var int    $selectedCustomer
 * @var int    $selectedInvoice
 * @var string $basePath
 */
$errors   = session()->getFlashdata('errors') ?? [];
$errors   = is_array($errors) ? $errors : [$errors];
$customer = (string) (old('customer_id') ?? ($selectedCustomer > 0 ? $selectedCustomer : ''));
$oldAlloc = old('allocations');
$methods  = ['cash', 'bank', 'upi', 'cheque'];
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

        <form action="<?= site_url($basePath) ?>" method="post" id="receipt-form" novalidate
              data-open-invoices-url="<?= esc(site_url('sales/customers/__ID__/open-invoices'), 'attr') ?>"
              data-outstanding-label="<?= esc(lang('DFMS.sales.outstanding'), 'attr') ?>"
              data-preselect-invoice="<?= (int) $selectedInvoice ?>"
              data-old-allocations="<?= esc(json_encode(is_array($oldAlloc) ? $oldAlloc : new stdClass()), 'attr') ?>">
            <?= csrf_field() ?>

            <div class="row g-3">
                <div class="col-12 col-md-6 col-xl-4">
                    <label class="form-label" for="customer_id"><?= esc(lang('DFMS.field.customer_id')) ?> <span class="text-danger">*</span></label>
                    <select class="form-select" id="customer_id" name="customer_id" required>
                        <option value=""><?= esc(lang('DFMS.sales.select_customer')) ?></option>
                        <?php foreach ($customers as $row): ?>
                            <option value="<?= (int) $row['id'] ?>"<?= $customer === (string) $row['id'] ? ' selected' : '' ?>><?= esc($row['name'] . ' (' . $row['customer_code'] . ')') ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-text" id="customer-balance"></div>
                </div>
                <div class="col-6 col-md-3 col-xl-2">
                    <label class="form-label" for="payment_date"><?= esc(lang('DFMS.field.payment_date')) ?> <span class="text-danger">*</span></label>
                    <input class="form-control" type="date" id="payment_date" name="payment_date" value="<?= esc((string) (old('payment_date') ?? date('Y-m-d')), 'attr') ?>" required>
                </div>
                <div class="col-6 col-md-3 col-xl-2">
                    <label class="form-label" for="amount"><?= esc(lang('DFMS.field.amount')) ?> <span class="text-danger">*</span></label>
                    <input class="form-control text-end" type="number" min="0.01" step="0.01" id="amount" name="amount" value="<?= esc((string) old('amount'), 'attr') ?>" required>
                </div>
                <div class="col-6 col-md-3 col-xl-2">
                    <label class="form-label" for="payment_method"><?= esc(lang('DFMS.field.payment_method')) ?> <span class="text-danger">*</span></label>
                    <select class="form-select" id="payment_method" name="payment_method" required>
                        <?php foreach ($methods as $method): ?>
                            <option value="<?= esc($method, 'attr') ?>"<?= (string) (old('payment_method') ?? 'cash') === $method ? ' selected' : '' ?>><?= esc(lang('DFMS.status.' . $method)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-md-3 col-xl-2">
                    <label class="form-label" for="reference_no"><?= esc(lang('DFMS.field.reference_no')) ?></label>
                    <input class="form-control" id="reference_no" name="reference_no" maxlength="100" value="<?= esc((string) old('reference_no'), 'attr') ?>">
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center mt-4">
                <h2 class="h6 mb-0"><?= esc(lang('DFMS.sales.allocate_to_invoices')) ?></h2>
                <button class="btn btn-sm btn-outline-secondary" type="button" id="auto-allocate"><?= esc(lang('DFMS.sales.auto_allocate')) ?></button>
            </div>
            <div class="table-responsive mt-2">
                <table class="table table-sm align-middle" id="allocation-table">
                    <thead>
                        <tr>
                            <th><?= esc(lang('DFMS.field.invoice_no')) ?></th>
                            <th><?= esc(lang('DFMS.field.invoice_date')) ?></th>
                            <th><?= esc(lang('DFMS.field.due_date')) ?></th>
                            <th class="text-end"><?= esc(lang('DFMS.field.grand_total')) ?></th>
                            <th class="text-end"><?= esc(lang('DFMS.field.balance_due')) ?></th>
                            <th class="text-end" style="width:150px"><?= esc(lang('DFMS.field.allocated_amount')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="js-empty"><td colspan="6" class="text-body-tertiary"><?= esc(lang('DFMS.sales.select_customer_first')) ?></td></tr>
                    </tbody>
                    <tfoot>
                        <tr><th colspan="5" class="text-end"><?= esc(lang('DFMS.sales.unallocated')) ?></th><th class="text-end" id="unallocated">0.00</th></tr>
                    </tfoot>
                </table>
            </div>
            <div class="form-text"><?= esc(lang('DFMS.sales.unallocated_note')) ?></div>

            <div class="dfms-form-actions mt-4">
                <button class="btn btn-primary" type="submit"><i class="bi bi-check2 me-1" aria-hidden="true"></i><?= esc(lang('DFMS.sales.post_receipt')) ?></button>
                <a class="btn btn-outline-secondary" href="<?= site_url($basePath) ?>"><?= esc(lang('DFMS.action.cancel')) ?></a>
            </div>
        </form>
    </div>
</div>

<script src="<?= base_url('assets/js/modules/sales.js') ?>" defer></script>
