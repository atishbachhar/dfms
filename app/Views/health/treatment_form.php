<?php
/**
 * @var list<array<string, mixed>> $animals
 * @var list<array<string, mixed>> $vets
 * @var list<array<string, mixed>> $medicines
 * @var list<string> $types
 * @var list<string> $statuses
 * @var int $animalId
 */
$oldLines = old('lines');
$lines    = is_array($oldLines) ? array_values(array_filter($oldLines, 'is_array')) : [];
if ($lines === []) {
    $lines = [[]];
}
$selectedAnimal = (string) (old('animal_id') ?? ($animalId > 0 ? $animalId : ''));
$hasStock       = array_filter($medicines, static fn ($m) => (float) $m['available'] > 0) !== [];

$medicineOptions = static function (string $selected) use ($medicines): string {
    $html = '<option value="">' . esc(lang('DFMS.common.select')) . '</option>';
    foreach ($medicines as $m) {
        $html .= '<option value="' . (int) $m['id'] . '" data-unit="' . esc((string) $m['unit'], 'attr') . '" data-available="' . esc((string) $m['available'], 'attr') . '"'
            . ($selected === (string) $m['id'] ? ' selected' : '')
            . ((float) $m['available'] <= 0 && $selected !== (string) $m['id'] ? ' disabled' : '') . '>'
            . esc($m['name'] . ' — ' . dfms_qty($m['available']) . ' ' . $m['unit'] . ' ' . lang('DFMS.feed.in_stock'))
            . '</option>';
    }

    return $html;
};

$lineRow = static function (int|string $i, array $line) use ($medicineOptions): string {
    $name = static fn (string $f): string => 'lines[' . $i . '][' . $f . ']';
    $val  = static fn (string $f): string => esc((string) ($line[$f] ?? ''), 'attr');

    return '<tr data-line>'
        . '<td><select class="form-select form-select-sm" name="' . $name('medicine_id') . '" data-medicine>' . $medicineOptions((string) ($line['medicine_id'] ?? '')) . '</select>'
        . '<div class="small text-body-secondary mt-1" data-stock-note></div></td>'
        . '<td><div class="input-group input-group-sm"><input class="form-control text-end" type="number" min="0.001" step="0.001" name="' . $name('quantity') . '" value="' . $val('quantity') . '" data-qty>'
        . '<span class="input-group-text" data-unit>—</span></div></td>'
        . '<td><input class="form-control form-control-sm" type="text" maxlength="100" name="' . $name('dosage') . '" value="' . $val('dosage') . '" placeholder="' . esc(lang('DFMS.health.dosage_hint'), 'attr') . '"></td>'
        . '<td><input class="form-control form-control-sm" type="text" maxlength="100" name="' . $name('frequency') . '" value="' . $val('frequency') . '" placeholder="' . esc(lang('DFMS.health.frequency_hint'), 'attr') . '"></td>'
        . '<td><input class="form-control form-control-sm text-end" type="number" min="0" max="365" step="1" name="' . $name('duration_days') . '" value="' . $val('duration_days') . '"></td>'
        . '<td class="text-end"><button class="btn btn-sm btn-outline-danger" type="button" data-remove-line aria-label="' . esc(lang('DFMS.action.delete'), 'attr') . '"><i class="bi bi-x-lg" aria-hidden="true"></i></button></td>'
        . '</tr>';
};
?>
<?= view('components/form_errors') ?>

<form action="<?= site_url('health') ?>" method="post" id="treatment-form" novalidate data-health-i18n data-over-stock="<?= esc(lang('DFMS.health.over_stock'), 'attr') ?>">
    <?= csrf_field() ?>
    <div class="card dfms-card mb-3">
        <div class="card-body">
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
                <div class="col-6 col-md-2">
                    <label class="form-label" for="record_date"><?= esc(lang('DFMS.field.record_date')) ?> <span class="text-danger">*</span></label>
                    <input class="form-control" type="date" id="record_date" name="record_date" max="<?= date('Y-m-d') ?>" value="<?= esc((string) (old('record_date') ?? date('Y-m-d')), 'attr') ?>" required>
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label" for="record_type"><?= esc(lang('DFMS.field.record_type')) ?> <span class="text-danger">*</span></label>
                    <select class="form-select" id="record_type" name="record_type" required>
                        <?php foreach ($types as $type): ?>
                            <option value="<?= esc($type, 'attr') ?>"<?= (string) (old('record_type') ?? 'illness') === $type ? ' selected' : '' ?>><?= esc(lang('DFMS.health.type_' . $type)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-3">
                    <label class="form-label" for="veterinarian_id"><?= esc(lang('DFMS.field.veterinarian_id')) ?></label>
                    <select class="form-select" id="veterinarian_id" name="veterinarian_id">
                        <option value="">&mdash;</option>
                        <?php foreach ($vets as $v): ?>
                            <option value="<?= (int) $v['id'] ?>"<?= (string) old('veterinarian_id') === (string) $v['id'] ? ' selected' : '' ?>><?= esc($v['name'] . ($v['designation'] ? ' · ' . $v['designation'] : '')) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label" for="symptoms"><?= esc(lang('DFMS.field.symptoms')) ?></label>
                    <textarea class="form-control" id="symptoms" name="symptoms" rows="2"><?= esc((string) old('symptoms')) ?></textarea>
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label" for="diagnosis"><?= esc(lang('DFMS.field.diagnosis')) ?></label>
                    <textarea class="form-control" id="diagnosis" name="diagnosis" rows="2"><?= esc((string) old('diagnosis')) ?></textarea>
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label" for="treatment"><?= esc(lang('DFMS.field.treatment')) ?></label>
                    <textarea class="form-control" id="treatment" name="treatment" rows="2"><?= esc((string) old('treatment')) ?></textarea>
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label" for="follow_up_date"><?= esc(lang('DFMS.field.follow_up_date')) ?></label>
                    <input class="form-control" type="date" id="follow_up_date" name="follow_up_date" value="<?= esc((string) old('follow_up_date'), 'attr') ?>">
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label" for="status"><?= esc(lang('DFMS.field.status')) ?></label>
                    <select class="form-select" id="status" name="status">
                        <?php foreach ($statuses as $status): ?>
                            <option value="<?= esc($status, 'attr') ?>"<?= (string) (old('status') ?? 'open') === $status ? ' selected' : '' ?>><?= esc(lang('DFMS.health.status_' . $status)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <div class="card dfms-card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h2 class="h6 mb-0"><?= esc(lang('DFMS.health.medicines_given')) ?></h2>
                <div class="small text-body-secondary"><?= esc(lang('DFMS.health.medicines_hint')) ?></div>
            </div>
            <button class="btn btn-sm btn-outline-primary" type="button" data-add-line><i class="bi bi-plus-lg me-1" aria-hidden="true"></i><?= esc(lang('DFMS.health.add_medicine')) ?></button>
        </div>
        <?php if (! $hasStock): ?>
            <div class="alert alert-warning m-3 mb-0 small"><?= esc(lang('DFMS.health.no_stock_hint')) ?></div>
        <?php endif; ?>
        <div class="table-responsive">
            <table class="table align-middle dfms-table mb-0" id="treatment-lines">
                <thead>
                    <tr>
                        <th style="min-width:16rem"><?= esc(lang('DFMS.field.medicine_id')) ?></th>
                        <th style="min-width:9rem"><?= esc(lang('DFMS.health.quantity_used')) ?></th>
                        <th style="min-width:9rem"><?= esc(lang('DFMS.field.dosage')) ?></th>
                        <th style="min-width:9rem"><?= esc(lang('DFMS.field.frequency')) ?></th>
                        <th style="width:7rem"><?= esc(lang('DFMS.field.duration_days')) ?></th>
                        <th style="width:3rem"></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($lines as $i => $line): ?>
                        <?= $lineRow($i, $line) ?>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <template id="treatment-line-template"><?= $lineRow('__i__', []) ?></template>
    </div>

    <div class="dfms-form-actions">
        <button class="btn btn-primary" type="submit"><i class="bi bi-check2 me-1" aria-hidden="true"></i><?= esc(lang('DFMS.health.save_treatment')) ?></button>
        <a class="btn btn-outline-secondary" href="<?= site_url('health') ?>"><?= esc(lang('DFMS.action.cancel')) ?></a>
    </div>
</form>

<script src="<?= base_url('assets/js/modules/health.js') ?>" defer></script>
