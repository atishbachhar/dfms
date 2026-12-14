<?php
/**
 * @var string $periodStart
 * @var string $periodEnd
 * @var list<array<string, mixed>> $employees
 */
$errors = session()->getFlashdata('errors') ?? [];
$errors = is_array($errors) ? $errors : [$errors];
?>
<div class="card dfms-card">
    <div class="card-header">
        <h2 class="h6 mb-0"><?= esc(lang('DFMS.payroll.new_run')) ?></h2>
        <div class="small text-body-secondary"><?= esc(lang('DFMS.payroll.new_run_hint')) ?></div>
    </div>
    <div class="card-body">
        <?php if ($errors !== []): ?>
            <div class="alert alert-danger" role="alert">
                <strong><?= esc(lang('DFMS.common.error')) ?></strong>
                <ul class="mb-0 mt-1 ps-3">
                    <?php foreach ($errors as $error): ?><li><?= esc((string) $error) ?></li><?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if ($employees === []): ?>
            <div class="alert alert-warning">
                <?= esc(lang('DFMS.payroll.error.no_employees')) ?>
                <a href="<?= site_url('employees/create') ?>"><?= esc(lang('DFMS.payroll.add_employee')) ?></a>
            </div>
        <?php endif; ?>

        <form action="<?= site_url('employees/payroll') ?>" method="post" novalidate>
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-12 col-md-4">
                    <label class="form-label" for="period_start"><?= esc(lang('DFMS.field.period_start')) ?> <span class="text-danger">*</span></label>
                    <input class="form-control" type="date" id="period_start" name="period_start" required
                           value="<?= esc((string) (old('period_start') ?? $periodStart), 'attr') ?>">
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label" for="period_end"><?= esc(lang('DFMS.field.period_end')) ?> <span class="text-danger">*</span></label>
                    <input class="form-control" type="date" id="period_end" name="period_end" required
                           value="<?= esc((string) (old('period_end') ?? $periodEnd), 'attr') ?>">
                </div>
            </div>

            <p class="small text-body-secondary mt-3">
                <?= esc(lang('DFMS.payroll.calculation_note')) ?>
            </p>

            <div class="dfms-form-actions mt-4">
                <button class="btn btn-primary" type="submit"<?= $employees === [] ? ' disabled' : '' ?>>
                    <i class="bi bi-calculator me-1" aria-hidden="true"></i><?= esc(lang('DFMS.payroll.generate')) ?>
                </button>
                <a class="btn btn-outline-secondary" href="<?= site_url('employees/payroll') ?>"><?= esc(lang('DFMS.action.cancel')) ?></a>
            </div>
        </form>
    </div>
</div>

<div class="card dfms-card mt-3">
    <div class="card-header"><h2 class="h6 mb-0"><?= esc(lang('DFMS.payroll.active_employees')) ?> (<?= count($employees) ?>)</h2></div>
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead>
                <tr>
                    <th><?= esc(lang('DFMS.field.employee_code')) ?></th>
                    <th><?= esc(lang('DFMS.field.name')) ?></th>
                    <th><?= esc(lang('DFMS.field.designation')) ?></th>
                    <th><?= esc(lang('DFMS.field.salary_type')) ?></th>
                    <th class="text-end"><?= esc(lang('DFMS.field.basic_salary')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if ($employees === []): ?>
                    <tr><td colspan="5" class="text-center text-body-secondary py-4"><?= esc(lang('DFMS.common.no_records')) ?></td></tr>
                <?php endif; ?>
                <?php foreach ($employees as $employee): ?>
                    <tr>
                        <td><?= esc((string) $employee['employee_code']) ?></td>
                        <td><?= esc((string) $employee['name']) ?></td>
                        <td><?= esc((string) ($employee['designation'] ?? '—')) ?></td>
                        <td><?= esc(lang('DFMS.status.' . ((string) ($employee['salary_type'] ?? 'monthly')))) ?></td>
                        <td class="text-end"><?= esc(dfms_money($employee['basic_salary'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
