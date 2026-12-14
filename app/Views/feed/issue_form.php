<?php
/**
 * @var list<array<string, mixed>> $products
 * @var list<array<string, mixed>> $sheds
 * @var list<array<string, mixed>> $animals
 */
?>
<div class="card dfms-card">
    <div class="card-body">
        <?= view('components/form_errors') ?>

        <form action="<?= site_url('feed/consumption') ?>" method="post" novalidate>
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <label class="form-label" for="feed_product_id"><?= esc(lang('DFMS.field.feed_product_id')) ?> <span class="text-danger">*</span></label>
                    <select class="form-select" id="feed_product_id" name="feed_product_id" required>
                        <option value=""><?= esc(lang('DFMS.common.select')) ?></option>
                        <?php foreach ($products as $p): ?>
                            <option value="<?= (int) $p['id'] ?>"<?= (string) old('feed_product_id') === (string) $p['id'] ? ' selected' : '' ?><?= (float) $p['available'] <= 0 ? ' disabled' : '' ?>>
                                <?= esc($p['name'] . ' · ' . $p['sku'] . ' — ' . dfms_qty($p['available']) . ' ' . $p['unit'] . ' ' . lang('DFMS.feed.in_stock')) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (array_filter($products, static fn ($p) => (float) $p['available'] > 0) === []): ?>
                        <div class="form-text text-warning"><?= esc(lang('DFMS.feed.no_stock_hint')) ?></div>
                    <?php endif; ?>
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label" for="quantity"><?= esc(lang('DFMS.field.quantity')) ?> <span class="text-danger">*</span></label>
                    <input class="form-control text-end" type="number" min="0.001" step="0.001" id="quantity" name="quantity" value="<?= esc((string) old('quantity'), 'attr') ?>" required>
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label" for="consumption_date"><?= esc(lang('DFMS.field.consumption_date')) ?> <span class="text-danger">*</span></label>
                    <input class="form-control" type="date" id="consumption_date" name="consumption_date" max="<?= date('Y-m-d') ?>" value="<?= esc((string) (old('consumption_date') ?? date('Y-m-d')), 'attr') ?>" required>
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label" for="shed_id"><?= esc(lang('DFMS.field.shed_id')) ?></label>
                    <select class="form-select" id="shed_id" name="shed_id">
                        <option value="">&mdash;</option>
                        <?php foreach ($sheds as $s): ?>
                            <option value="<?= (int) $s['id'] ?>"<?= (string) old('shed_id') === (string) $s['id'] ? ' selected' : '' ?>><?= esc($s['name'] . ' (' . $s['shed_code'] . ')') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label" for="animal_id"><?= esc(lang('DFMS.field.animal_id')) ?></label>
                    <select class="form-select" id="animal_id" name="animal_id">
                        <option value="">&mdash;</option>
                        <?php foreach ($animals as $a): ?>
                            <option value="<?= (int) $a['id'] ?>"<?= (string) old('animal_id') === (string) $a['id'] ? ' selected' : '' ?>><?= esc($a['animal_code'] . ($a['name'] ? ' · ' . $a['name'] : '')) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-text mt-2"><?= esc(lang('DFMS.feed.issue_note')) ?></div>

            <div class="dfms-form-actions mt-4">
                <button class="btn btn-primary" type="submit"><i class="bi bi-check2 me-1" aria-hidden="true"></i><?= esc(lang('DFMS.feed.post_issue')) ?></button>
                <a class="btn btn-outline-secondary" href="<?= site_url('feed/ration') ?>"><i class="bi bi-diagram-3 me-1" aria-hidden="true"></i><?= esc(lang('DFMS.feed.issue_ration')) ?></a>
                <a class="btn btn-outline-secondary" href="<?= site_url('feed/consumption') ?>"><?= esc(lang('DFMS.action.cancel')) ?></a>
            </div>
        </form>
    </div>
</div>
