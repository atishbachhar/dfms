<?php
/**
 * @var list<array<string, mixed>> $products
 * @var list<array<string, mixed>> $accounts
 * @var int $selectedProduct
 */
$product = (string) (old('product_id') ?? ($selectedProduct > 0 ? $selectedProduct : ''));
?>
<div class="card dfms-card">
    <div class="card-body">
        <?= view('components/form_errors') ?>

        <form action="<?= site_url('inventory/issue') ?>" method="post" id="issue-form" novalidate
              data-batches-url="<?= esc(site_url('inventory/products/__ID__/batches'), 'attr') ?>"
              data-old-batch="<?= esc((string) old('batch_id'), 'attr') ?>"
              data-fefo-label="<?= esc(lang('DFMS.inventory.fefo_auto'), 'attr') ?>">
            <?= csrf_field() ?>
            <div class="row g-3">
                <?php if (! empty($canWriteOff)): ?>
                    <div class="col-12">
                        <div class="btn-group" role="group" aria-label="<?= esc(lang('DFMS.inventory.movement'), 'attr') ?>">
                            <input type="radio" class="btn-check" name="type" id="type-issue" value="issue"<?= old('type') !== 'write_off' ? ' checked' : '' ?>>
                            <label class="btn btn-outline-primary" for="type-issue"><?= esc(lang('DFMS.inventory.issue_to_use')) ?></label>
                            <input type="radio" class="btn-check" name="type" id="type-write-off" value="write_off"<?= old('type') === 'write_off' ? ' checked' : '' ?>>
                            <label class="btn btn-outline-danger" for="type-write-off"><?= esc(lang('DFMS.inventory.write_off')) ?></label>
                        </div>
                        <div class="form-text"><?= esc(lang('DFMS.inventory.write_off_hint')) ?></div>
                    </div>
                <?php endif; ?>
                <div class="col-12 col-md-6">
                    <label class="form-label" for="product_id"><?= esc(lang('DFMS.nav.products')) ?> <span class="text-danger">*</span></label>
                    <select class="form-select" id="product_id" name="product_id" required>
                        <option value=""><?= esc(lang('DFMS.common.select')) ?></option>
                        <?php foreach ($products as $p): ?>
                            <option value="<?= (int) $p['id'] ?>"<?= $product === (string) $p['id'] ? ' selected' : '' ?><?= (float) $p['on_hand'] <= 0 ? ' disabled' : '' ?>>
                                <?= esc($p['name'] . ' · ' . $p['sku'] . ' — ' . dfms_qty($p['on_hand']) . ' ' . $p['unit']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label" for="batch_id"><?= esc(lang('DFMS.field.batch_id')) ?></label>
                    <select class="form-select" id="batch_id" name="batch_id">
                        <option value=""><?= esc(lang('DFMS.inventory.fefo_auto')) ?></option>
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label" for="quantity"><?= esc(lang('DFMS.field.quantity')) ?> <span class="text-danger">*</span></label>
                    <input class="form-control text-end" type="number" min="0.001" step="0.001" id="quantity" name="quantity" value="<?= esc((string) old('quantity'), 'attr') ?>" required>
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label" for="issue_date"><?= esc(lang('DFMS.field.issue_date')) ?> <span class="text-danger">*</span></label>
                    <input class="form-control" type="date" id="issue_date" name="issue_date" max="<?= date('Y-m-d') ?>" value="<?= esc((string) (old('issue_date') ?? date('Y-m-d')), 'attr') ?>" required>
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label" for="expense_account_id"><?= esc(lang('DFMS.inventory.charge_to')) ?> <span class="text-danger">*</span></label>
                    <select class="form-select" id="expense_account_id" name="expense_account_id" required>
                        <option value=""><?= esc(lang('DFMS.common.select')) ?></option>
                        <?php foreach ($accounts as $a): ?>
                            <option value="<?= (int) $a['id'] ?>"<?= (string) old('expense_account_id') === (string) $a['id'] ? ' selected' : '' ?>><?= esc($a['account_code'] . ' ' . $a['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label" for="notes"><?= esc(lang('DFMS.field.notes')) ?> <span class="small text-body-secondary">(<?= esc(lang('DFMS.inventory.reason_required_for_write_off')) ?>)</span></label>
                    <input class="form-control" id="notes" name="notes" maxlength="150" value="<?= esc((string) old('notes'), 'attr') ?>">
                </div>
            </div>
            <div class="form-text mt-2"><?= esc(lang('DFMS.inventory.issue_note')) ?></div>

            <div class="dfms-form-actions mt-4">
                <button class="btn btn-primary" type="submit"><i class="bi bi-check2 me-1" aria-hidden="true"></i><?= esc(lang('DFMS.inventory.post_issue')) ?></button>
                <a class="btn btn-outline-secondary" href="<?= site_url('inventory/stock') ?>"><?= esc(lang('DFMS.action.cancel')) ?></a>
            </div>
        </form>
    </div>
</div>
<script src="<?= base_url('assets/js/modules/inventory.js') ?>" defer></script>
