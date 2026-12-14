<?php
/**
 * @var string $date
 * @var string $session
 * @var list<array<string, mixed>> $available
 */
$oldIds = array_map('intval', (array) (old('production_ids') ?? []));
$total  = 0.0;
foreach ($available as $row) {
    $total += (float) $row['quantity_litre'];
}
?>
<?= view('components/form_errors') ?>

<div class="card dfms-card mb-3">
    <div class="card-body py-2">
        <form class="row g-2 align-items-end" method="get" action="<?= site_url('milk/collections/create') ?>">
            <div class="col-6 col-md-3">
                <label class="form-label small mb-1" for="f-date"><?= esc(lang('DFMS.field.collection_date')) ?></label>
                <input class="form-control form-control-sm" type="date" id="f-date" name="date" max="<?= date('Y-m-d') ?>" value="<?= esc($date, 'attr') ?>">
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label small mb-1" for="f-session"><?= esc(lang('DFMS.field.session')) ?></label>
                <select class="form-select form-select-sm" id="f-session" name="session">
                    <?php foreach (\App\Services\MilkProductionService::SESSIONS as $s): ?>
                        <option value="<?= $s ?>"<?= $session === $s ? ' selected' : '' ?>><?= esc(lang('DFMS.milk.session_' . $s)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-2 d-grid">
                <button class="btn btn-sm btn-outline-primary" type="submit"><?= esc(lang('DFMS.milk.load')) ?></button>
            </div>
        </form>
    </div>
</div>

<form method="post" action="<?= site_url('milk/collections') ?>" data-collection-select>
    <?= csrf_field() ?>
    <input type="hidden" name="collection_date" value="<?= esc($date, 'attr') ?>">
    <input type="hidden" name="session" value="<?= esc($session, 'attr') ?>">

    <div class="card dfms-card">
        <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
            <h2 class="h6 mb-0"><?= esc(lang('DFMS.collection.available_title', [lang('DFMS.milk.session_' . $session), dfms_date($date)])) ?></h2>
            <span class="small text-body-secondary"><?= esc(lang('DFMS.collection.selected_total')) ?>: <strong data-selected-total>0.000</strong> L</span>
        </div>

        <?php if ($available === []): ?>
            <div class="dfms-empty-state">
                <i class="bi bi-droplet dfms-empty-icon" aria-hidden="true"></i>
                <h3 class="h6"><?= esc(lang('DFMS.collection.none_available')) ?></h3>
                <p class="text-body-secondary mb-3"><?= esc(lang('DFMS.collection.none_available_hint')) ?></p>
                <a class="btn btn-sm btn-outline-primary" href="<?= site_url('milk/production?date=' . rawurlencode($date) . '&session=' . rawurlencode($session)) ?>"><?= esc(lang('DFMS.nav.production_entry')) ?></a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle dfms-table mb-0">
                    <thead>
                        <tr>
                            <th class="dfms-col-check"><input class="form-check-input" type="checkbox" data-select-all checked aria-label="<?= esc(lang('DFMS.action.select_all'), 'attr') ?>"></th>
                            <th class="dfms-col-sl"><?= esc(lang('DFMS.list.sl')) ?></th>
                            <th><?= esc(lang('DFMS.field.animal_id')) ?></th>
                            <th><?= esc(lang('DFMS.field.status')) ?></th>
                            <th class="text-end"><?= esc(lang('DFMS.field.quantity_litre')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($available as $i => $row): ?>
                            <tr>
                                <td class="dfms-col-check">
                                    <input class="form-check-input" type="checkbox" name="production_ids[]" value="<?= (int) $row['id'] ?>" data-row-check data-qty="<?= esc((string) $row['quantity_litre'], 'attr') ?>"
                                        <?= $oldIds === [] || in_array((int) $row['id'], $oldIds, true) ? 'checked' : '' ?> aria-label="<?= esc((string) $row['animal_code'], 'attr') ?>">
                                </td>
                                <td class="dfms-col-sl"><?= $i + 1 ?></td>
                                <td><strong><?= esc((string) $row['animal_code']) ?></strong><?= $row['animal_name'] ? ' <span class="text-body-secondary">· ' . esc((string) $row['animal_name']) . '</span>' : '' ?></td>
                                <td><?= dfms_status((string) $row['status']) ?></td>
                                <td class="text-end"><?= esc(dfms_qty($row['quantity_litre'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr class="table-light">
                            <th colspan="4" class="text-end"><?= esc(lang('DFMS.milk.total_litres')) ?></th>
                            <th class="text-end"><?= esc(dfms_qty($total)) ?></th>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <div class="card-body border-top d-flex gap-2">
                <button class="btn btn-primary" type="submit"><i class="bi bi-box-seam me-1" aria-hidden="true"></i><?= esc(lang('DFMS.collection.create_batch')) ?></button>
                <a class="btn btn-outline-secondary" href="<?= site_url('milk/collections') ?>"><?= esc(lang('DFMS.action.cancel')) ?></a>
            </div>
        <?php endif; ?>
    </div>
</form>
<script src="<?= base_url('assets/js/modules/milk.js') ?>" defer></script>
