<?php
/**
 * @var array<string, mixed> $record
 * @var bool $canReverse
 */
$id = (int) $record['id'];
?>
<?= view('components/reversal_notice', ['record' => $record, 'note' => lang('DFMS.health.vaccination_reversed_note')]) ?>

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3"><div class="card dfms-card h-100"><div class="card-body py-2">
        <div class="small text-body-secondary"><?= esc(lang('DFMS.field.animal_id')) ?></div>
        <div class="fs-6 fw-semibold"><a href="<?= site_url('animals/' . (int) $record['animal_id']) ?>"><?= esc((string) $record['animal_code']) ?></a></div>
        <div class="small text-body-secondary"><?= esc((string) ($record['animal_name'] ?? '')) ?></div>
    </div></div></div>
    <div class="col-6 col-lg-3"><div class="card dfms-card h-100"><div class="card-body py-2">
        <div class="small text-body-secondary"><?= esc(lang('DFMS.field.vaccine_id')) ?></div>
        <div class="fs-6 fw-semibold"><?= esc((string) ($record['vaccine_name'] ?? '—')) ?></div>
        <div class="small text-body-secondary"><?= esc(dfms_date((string) $record['administered_at'])) ?></div>
    </div></div></div>
    <div class="col-6 col-lg-3"><div class="card dfms-card h-100"><div class="card-body py-2">
        <div class="small text-body-secondary"><?= esc(lang('DFMS.field.status')) ?></div>
        <div class="fs-5"><?= dfms_status((string) $record['status']) ?></div>
        <?php if (! empty($record['next_due_date']) && $record['status'] !== 'cancelled'): ?>
            <div class="small text-body-secondary"><?= esc(lang('DFMS.field.next_due_date')) ?>: <?= esc(dfms_date((string) $record['next_due_date'])) ?></div>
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
            <div class="card-body">
                <dl class="dfms-detail-list mb-0">
                    <dt><?= esc(lang('DFMS.field.dose')) ?></dt>
                    <dd><?= esc((string) ($record['dose'] ?? '—')) ?></dd>
                    <dt><?= esc(lang('DFMS.field.batch_no')) ?></dt>
                    <dd><?= esc((string) ($record['batch_no'] ?? '—')) ?></dd>
                    <dt><?= esc(lang('DFMS.field.medicine_id')) ?></dt>
                    <dd>
                        <?php if (! empty($record['medicine_name'])): ?>
                            <?= esc((string) $record['medicine_name']) ?> · <?= esc(dfms_qty($record['quantity_used'])) ?> <?= esc((string) ($record['medicine_unit'] ?? '')) ?>
                        <?php else: ?>
                            <span class="text-body-secondary"><?= esc(lang('DFMS.health.no_stock_used')) ?></span>
                        <?php endif; ?>
                    </dd>
                    <dt><?= esc(lang('DFMS.field.administered_by')) ?></dt>
                    <dd><?= esc((string) ($record['administered_by_name'] ?? '—')) ?></dd>
                </dl>
            </div>
        </div>
    </div>
    <div class="col-12 col-xl-4">
        <?php if ($canReverse): ?>
            <?= view('components/reversal_form', ['action' => site_url('health/vaccinations/' . $id . '/reverse'), 'cost' => (string) $record['cost']]) ?>
        <?php endif; ?>
        <div class="d-flex gap-2 flex-wrap">
            <a class="btn btn-outline-secondary" href="<?= site_url('health/vaccinations') ?>"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i><?= esc(lang('DFMS.nav.vaccinations')) ?></a>
            <?php if (dfms_can('health.vaccination.create')): ?>
                <a class="btn btn-outline-primary" href="<?= site_url('health/vaccinations/create?animal_id=' . (int) $record['animal_id']) ?>"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i><?= esc(lang('DFMS.health.new_vaccination')) ?></a>
            <?php endif; ?>
        </div>
    </div>
</div>
