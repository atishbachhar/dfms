<?php
/**
 * @var list<array<string, mixed>> $animals
 * @var list<array<string, mixed>> $staff
 * @var list<array<string, mixed>> $medicines
 * @var list<array<string, mixed>> $vaccines
 * @var int $animalId
 * @var int $vaccineId
 */
$selectedAnimal  = (string) (old('animal_id') ?? ($animalId > 0 ? $animalId : ''));
$selectedVaccine = (string) (old('vaccine_id') ?? ($vaccineId > 0 ? $vaccineId : ''));
$selectedMed     = (string) old('medicine_id');
$return          = (string) (old('return') ?? service('request')->getGet('return') ?? '');
?>
<?= view('components/form_errors') ?>

<div class="card dfms-card">
    <div class="card-body">
        <form action="<?= site_url('health/vaccinations') ?>" method="post" id="vaccination-form" novalidate
              data-health-i18n
              data-over-stock="<?= esc(lang('DFMS.health.over_stock'), 'attr') ?>"
              data-auto-due="<?= esc(lang('DFMS.health.auto_due'), 'attr') ?>"
              data-one-off="<?= esc(lang('DFMS.health.one_off'), 'attr') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="return" value="<?= esc($return === 'due' ? 'due' : '', 'attr') ?>">
            <div class="row g-3">
                <div class="col-12 col-md-4">
                    <label class="form-label" for="animal_id"><?= esc(lang('DFMS.field.animal_id')) ?> <span class="text-danger">*</span></label>
                    <select class="form-select" id="animal_id" name="animal_id" required>
                        <option value=""><?= esc(lang('DFMS.common.select')) ?></option>
                        <?php foreach ($animals as $a): ?>
                            <option value="<?= (int) $a['id'] ?>"<?= $selectedAnimal === (string) $a['id'] ? ' selected' : '' ?>><?= esc($a['animal_code'] . ($a['name'] ? ' · ' . $a['name'] : '')) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label" for="vaccine_id"><?= esc(lang('DFMS.field.vaccine')) ?> <span class="text-danger">*</span></label>
                    <select class="form-select" id="vaccine_id" name="vaccine_id" required>
                        <option value=""><?= esc(lang('DFMS.common.select')) ?></option>
                        <?php foreach ($vaccines as $v): ?>
                            <option value="<?= (int) $v['id'] ?>" data-interval="<?= (int) $v['recommended_interval_days'] ?>"<?= $selectedVaccine === (string) $v['id'] ? ' selected' : '' ?>><?= esc((string) $v['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label" for="administered_at"><?= esc(lang('DFMS.field.administered_at')) ?> <span class="text-danger">*</span></label>
                    <input class="form-control" type="date" id="administered_at" name="administered_at" max="<?= date('Y-m-d') ?>" value="<?= esc((string) (old('administered_at') ?? date('Y-m-d')), 'attr') ?>" required>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label" for="next_due_date"><?= esc(lang('DFMS.field.next_due_date')) ?></label>
                    <input class="form-control" type="date" id="next_due_date" name="next_due_date" value="<?= esc((string) old('next_due_date'), 'attr') ?>">
                    <div class="form-text" data-next-due-hint></div>
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label" for="dose"><?= esc(lang('DFMS.field.dose')) ?></label>
                    <input class="form-control" type="text" id="dose" name="dose" maxlength="80" value="<?= esc((string) old('dose'), 'attr') ?>" placeholder="<?= esc(lang('DFMS.health.dosage_hint'), 'attr') ?>">
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label" for="batch_no"><?= esc(lang('DFMS.field.batch_no')) ?></label>
                    <input class="form-control" type="text" id="batch_no" name="batch_no" maxlength="80" value="<?= esc((string) old('batch_no'), 'attr') ?>">
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label" for="administered_by"><?= esc(lang('DFMS.field.administered_by')) ?></label>
                    <select class="form-select" id="administered_by" name="administered_by">
                        <option value="">&mdash;</option>
                        <?php foreach ($staff as $e): ?>
                            <option value="<?= (int) $e['id'] ?>"<?= (string) old('administered_by') === (string) $e['id'] ? ' selected' : '' ?>><?= esc($e['name'] . ($e['designation'] ? ' · ' . $e['designation'] : '')) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <fieldset class="border rounded p-3 mt-4">
                <legend class="float-none w-auto px-2 fs-6 mb-0"><?= esc(lang('DFMS.health.vaccine_stock')) ?></legend>
                <div class="small text-body-secondary mb-3"><?= esc(lang('DFMS.health.vaccine_stock_hint')) ?></div>
                <div class="row g-3">
                    <div class="col-12 col-md-8">
                        <label class="form-label" for="medicine_id"><?= esc(lang('DFMS.health.stock_item')) ?></label>
                        <select class="form-select" id="medicine_id" name="medicine_id" data-medicine>
                            <option value="">&mdash; <?= esc(lang('DFMS.health.not_from_stock')) ?></option>
                            <?php foreach ($medicines as $m): ?>
                                <option value="<?= (int) $m['id'] ?>" data-unit="<?= esc((string) $m['unit'], 'attr') ?>" data-available="<?= esc((string) $m['available'], 'attr') ?>"<?= $selectedMed === (string) $m['id'] ? ' selected' : '' ?><?= (float) $m['available'] <= 0 && $selectedMed !== (string) $m['id'] ? ' disabled' : '' ?>>
                                    <?= esc($m['name'] . ' — ' . dfms_qty($m['available']) . ' ' . $m['unit'] . ' ' . lang('DFMS.feed.in_stock')) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="small mt-1" data-stock-note></div>
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label" for="quantity_used"><?= esc(lang('DFMS.health.quantity_used')) ?></label>
                        <div class="input-group">
                            <input class="form-control text-end" type="number" min="0.001" step="0.001" id="quantity_used" name="quantity_used" value="<?= esc((string) old('quantity_used'), 'attr') ?>" data-qty>
                            <span class="input-group-text" data-unit>—</span>
                        </div>
                    </div>
                </div>
            </fieldset>

            <div class="dfms-form-actions mt-4">
                <button class="btn btn-primary" type="submit"><i class="bi bi-check2 me-1" aria-hidden="true"></i><?= esc(lang('DFMS.health.save_vaccination')) ?></button>
                <a class="btn btn-outline-secondary" href="<?= site_url($return === 'due' ? 'health/vaccinations/due' : 'health/vaccinations') ?>"><?= esc(lang('DFMS.action.cancel')) ?></a>
            </div>
        </form>
    </div>
</div>

<script src="<?= base_url('assets/js/modules/health.js') ?>" defer></script>
