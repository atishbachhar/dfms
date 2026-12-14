<?php
/**
 * @var list<array<string, mixed>> $products
 */
?>
<div class="card dfms-card">
    <div class="card-body">
        <?= view('components/form_errors') ?>
        <p class="text-body-secondary"><?= esc(lang('DFMS.inventory.opening_intro')) ?></p>

        <form action="<?= site_url('inventory/opening') ?>" method="post" novalidate>
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <label class="form-label" for="product_id"><?= esc(lang('DFMS.nav.products')) ?> <span class="text-danger">*</span></label>
                    <select class="form-select" id="product_id" name="product_id" required>
                        <option value=""><?= esc(lang('DFMS.common.select')) ?></option>
                        <?php foreach ($products as $p): ?>
                            <option value="<?= (int) $p['id'] ?>"<?= (string) old('product_id') === (string) $p['id'] ? ' selected' : '' ?>>
                                <?= esc($p['name'] . ' · ' . $p['sku'] . ' (' . $p['unit'] . ')' . ((int) $p['track_batch'] === 1 ? ' — ' . lang('DFMS.inventory.batch_tracked') : '')) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label" for="entry_date"><?= esc(lang('DFMS.field.entry_date')) ?> <span class="text-danger">*</span></label>
                    <input class="form-control" type="date" id="entry_date" name="entry_date" max="<?= date('Y-m-d') ?>" value="<?= esc((string) (old('entry_date') ?? date('Y-m-d')), 'attr') ?>" required>
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label" for="quantity"><?= esc(lang('DFMS.field.quantity')) ?> <span class="text-danger">*</span></label>
                    <input class="form-control text-end" type="number" min="0.001" step="0.001" id="quantity" name="quantity" value="<?= esc((string) old('quantity'), 'attr') ?>" required>
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label" for="unit_cost"><?= esc(lang('DFMS.field.unit_cost')) ?> <span class="text-danger">*</span></label>
                    <input class="form-control text-end" type="number" min="0.01" step="0.01" id="unit_cost" name="unit_cost" value="<?= esc((string) old('unit_cost'), 'attr') ?>" required>
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label" for="batch_no"><?= esc(lang('DFMS.field.batch_no')) ?></label>
                    <input class="form-control" id="batch_no" name="batch_no" maxlength="80" value="<?= esc((string) old('batch_no'), 'attr') ?>" placeholder="<?= esc(lang('DFMS.inventory.auto'), 'attr') ?>">
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label" for="expiry_date"><?= esc(lang('DFMS.field.expiry_date')) ?></label>
                    <input class="form-control" type="date" id="expiry_date" name="expiry_date" value="<?= esc((string) old('expiry_date'), 'attr') ?>">
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label" for="notes"><?= esc(lang('DFMS.field.notes')) ?></label>
                    <input class="form-control" id="notes" name="notes" maxlength="150" value="<?= esc((string) old('notes'), 'attr') ?>">
                </div>
            </div>
            <div class="form-text mt-2"><?= esc(lang('DFMS.inventory.opening_note')) ?></div>

            <div class="dfms-form-actions mt-4">
                <button class="btn btn-primary" type="submit"><i class="bi bi-check2 me-1" aria-hidden="true"></i><?= esc(lang('DFMS.inventory.post_opening')) ?></button>
                <button class="btn btn-outline-primary" type="submit" name="add_another" value="1"><?= esc(lang('DFMS.inventory.post_and_add_another')) ?></button>
                <a class="btn btn-outline-secondary" href="<?= site_url('inventory/stock') ?>"><?= esc(lang('DFMS.action.cancel')) ?></a>
            </div>
        </form>
    </div>
</div>
