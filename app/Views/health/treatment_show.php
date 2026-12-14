<?php
/**
 * @var array<string, mixed> $record
 * @var list<array<string, mixed>> $lines
 * @var list<string> $statuses
 * @var bool $canEdit
 * @var bool $canReverse
 * @var bool $reversed
 */
$id = (int) $record['id'];
?>
<?= view('components/reversal_notice', ['record' => $record, 'note' => lang('DFMS.health.treatment_reversed_note')]) ?>
<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3"><div class="card dfms-card h-100"><div class="card-body py-2">
        <div class="small text-body-secondary"><?= esc(lang('DFMS.field.animal_id')) ?></div>
        <div class="fs-6 fw-semibold"><a href="<?= site_url('animals/' . (int) $record['animal_id']) ?>"><?= esc((string) $record['animal_code']) ?></a></div>
        <div class="small text-body-secondary"><?= esc((string) ($record['animal_name'] ?? '')) ?></div>
    </div></div></div>
    <div class="col-6 col-lg-3"><div class="card dfms-card h-100"><div class="card-body py-2">
        <div class="small text-body-secondary"><?= esc(lang('DFMS.field.record_date')) ?></div>
        <div class="fs-6 fw-semibold"><?= esc(dfms_date((string) $record['record_date'])) ?></div>
        <div class="small text-body-secondary"><?= esc(lang('DFMS.health.type_' . $record['record_type'])) ?></div>
    </div></div></div>
    <div class="col-6 col-lg-3"><div class="card dfms-card h-100"><div class="card-body py-2">
        <div class="small text-body-secondary"><?= esc(lang('DFMS.field.status')) ?></div>
        <div class="fs-5"><?= dfms_status((string) $record['status']) ?></div>
        <?php if (! empty($record['follow_up_date'])): ?>
            <div class="small text-body-secondary"><?= esc(lang('DFMS.field.follow_up_date')) ?>: <?= esc(dfms_date((string) $record['follow_up_date'])) ?></div>
        <?php endif; ?>
    </div></div></div>
    <div class="col-6 col-lg-3"><div class="card dfms-card h-100"><div class="card-body py-2">
        <div class="small text-body-secondary"><?= esc(lang('DFMS.health.medicine_cost')) ?></div>
        <div class="fs-5 fw-semibold"><?= esc(dfms_money($record['cost'])) ?></div>
        <?php if (! empty($record['journal_entry_id'])): ?>
            <div class="small"><a href="<?= site_url('finance/journals/' . (int) $record['journal_entry_id']) ?>"><?= esc((string) ($record['journal_no'] ?? lang('DFMS.health.journal'))) ?></a></div>
        <?php endif; ?>
    </div></div></div>
</div>

<div class="row g-3">
    <div class="col-12 col-xl-8">
        <div class="card dfms-card mb-3">
            <div class="card-header"><h2 class="h6 mb-0"><?= esc(lang('DFMS.health.medicines_given')) ?></h2></div>
            <div class="table-responsive">
                <table class="table table-hover align-middle dfms-table mb-0" data-table-tools data-select="false" data-title="<?= esc((string) ($title ?? ''), 'attr') ?>">
                    <thead>
                        <tr>
                            <th><?= esc(lang('DFMS.field.medicine_id')) ?></th>
                            <th class="text-end"><?= esc(lang('DFMS.health.quantity_used')) ?></th>
                            <th><?= esc(lang('DFMS.field.dosage')) ?></th>
                            <th><?= esc(lang('DFMS.field.frequency')) ?></th>
                            <th class="text-end"><?= esc(lang('DFMS.field.duration_days')) ?></th>
                            <th class="text-end"><?= esc(lang('DFMS.field.unit_cost')) ?></th>
                            <th class="text-end"><?= esc(lang('DFMS.field.line_cost')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($lines === []): ?>
                            <tr><td colspan="7" class="text-center text-body-secondary py-4"><?= esc(lang('DFMS.health.no_medicines')) ?></td></tr>
                        <?php endif; ?>
                        <?php foreach ($lines as $line): ?>
                            <tr>
                                <td><?= esc((string) $line['medicine_name']) ?> <span class="text-body-secondary small"><?= esc((string) $line['sku']) ?></span></td>
                                <td class="text-end"><?= esc(dfms_qty($line['quantity'])) ?> <?= esc((string) $line['unit']) ?></td>
                                <td><?= esc((string) $line['dosage']) ?></td>
                                <td><?= esc((string) $line['frequency']) ?></td>
                                <td class="text-end"><?= esc($line['duration_days'] === null ? '—' : (string) $line['duration_days']) ?></td>
                                <td class="text-end"><?= esc(dfms_money($line['unit_cost'])) ?></td>
                                <td class="text-end"><?= esc(dfms_money($line['line_cost'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card dfms-card mb-3">
            <div class="card-body">
                <dl class="dfms-detail-list mb-0">
                    <dt><?= esc(lang('DFMS.field.symptoms')) ?></dt>
                    <dd><?= nl2br(esc((string) ($record['symptoms'] ?? '—'))) ?></dd>
                    <dt><?= esc(lang('DFMS.field.diagnosis')) ?></dt>
                    <dd><?= nl2br(esc((string) ($record['diagnosis'] ?? '—'))) ?></dd>
                    <dt><?= esc(lang('DFMS.field.treatment')) ?></dt>
                    <dd><?= nl2br(esc((string) ($record['treatment'] ?? '—'))) ?></dd>
                    <dt><?= esc(lang('DFMS.field.veterinarian_id')) ?></dt>
                    <dd><?= esc((string) ($record['veterinarian_name'] ?? '—')) ?></dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-4">
        <?php if ($canEdit): ?>
            <div class="card dfms-card mb-3">
                <div class="card-header"><h2 class="h6 mb-0"><?= esc(lang('DFMS.health.update_progress')) ?></h2></div>
                <div class="card-body">
                    <form action="<?= site_url('health/' . $id . '/progress') ?>" method="post">
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label class="form-label" for="status"><?= esc(lang('DFMS.field.status')) ?></label>
                            <select class="form-select" id="status" name="status">
                                <?php foreach ($statuses as $status): ?>
                                    <option value="<?= esc($status, 'attr') ?>"<?= (string) $record['status'] === $status ? ' selected' : '' ?>><?= esc(lang('DFMS.health.status_' . $status)) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="follow_up_date"><?= esc(lang('DFMS.field.follow_up_date')) ?></label>
                            <input class="form-control" type="date" id="follow_up_date" name="follow_up_date" min="<?= esc((string) $record['record_date'], 'attr') ?>" value="<?= esc((string) ($record['follow_up_date'] ?? ''), 'attr') ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="treatment"><?= esc(lang('DFMS.field.treatment')) ?></label>
                            <textarea class="form-control" id="treatment" name="treatment" rows="3"><?= esc((string) ($record['treatment'] ?? '')) ?></textarea>
                        </div>
                        <button class="btn btn-primary" type="submit"><i class="bi bi-check2 me-1" aria-hidden="true"></i><?= esc(lang('DFMS.action.save')) ?></button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
        <?php if ($canReverse): ?>
            <?= view('components/reversal_form', ['action' => site_url('health/' . $id . '/reverse'), 'cost' => (string) $record['cost']]) ?>
        <?php endif; ?>
        <div class="d-flex gap-2 flex-wrap">
            <a class="btn btn-outline-secondary" href="<?= site_url('health') ?>"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i><?= esc(lang('DFMS.nav.health_records')) ?></a>
            <?php if (dfms_can('health.create')): ?>
                <a class="btn btn-outline-primary" href="<?= site_url('health/create?animal_id=' . (int) $record['animal_id']) ?>"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i><?= esc(lang('DFMS.health.new_treatment')) ?></a>
            <?php endif; ?>
        </div>
    </div>
</div>
