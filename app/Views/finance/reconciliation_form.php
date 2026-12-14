<?php
/**
 * @var list<array<string, mixed>> $accounts
 * @var string $statementDate
 * @var string $basePath
 */
$errors = session()->getFlashdata('errors') ?? [];
$errors = is_array($errors) ? $errors : [$errors];
?>
<div class="card dfms-card">
    <div class="card-header">
        <h2 class="h6 mb-0"><?= esc(lang('DFMS.finance.reconciliation_new')) ?></h2>
        <div class="small text-body-secondary"><?= esc(lang('DFMS.finance.reconciliation_hint')) ?></div>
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

        <?php if ($accounts === []): ?>
            <div class="alert alert-warning">
                <?= esc(lang('DFMS.finance.error.no_bank_accounts')) ?>
                <a href="<?= site_url('finance/cash-bank/create') ?>"><?= esc(lang('DFMS.finance.add_bank_account')) ?></a>
            </div>
        <?php endif; ?>

        <form action="<?= site_url($basePath) ?>" method="post" novalidate>
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-12 col-md-5">
                    <label class="form-label" for="cash_bank_account_id"><?= esc(lang('DFMS.field.cash_bank_account')) ?> <span class="text-danger">*</span></label>
                    <select class="form-select" id="cash_bank_account_id" name="cash_bank_account_id" required>
                        <option value=""><?= esc(lang('DFMS.finance.select_account')) ?></option>
                        <?php foreach ($accounts as $account): ?>
                            <option value="<?= (int) $account['id'] ?>"<?= (string) old('cash_bank_account_id') === (string) $account['id'] ? ' selected' : '' ?>>
                                <?= esc((string) $account['name']) ?><?= ! empty($account['account_number_masked']) ? ' · ' . esc((string) $account['account_number_masked']) : '' ?><?= ! empty($account['account_code']) ? ' · ' . esc((string) $account['account_code']) : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label" for="statement_date"><?= esc(lang('DFMS.field.statement_date')) ?> <span class="text-danger">*</span></label>
                    <input class="form-control" type="date" id="statement_date" name="statement_date" required
                           max="<?= esc(date('Y-m-d'), 'attr') ?>"
                           value="<?= esc((string) (old('statement_date') ?? $statementDate), 'attr') ?>">
                </div>
                <div class="col-12 col-md-3">
                    <label class="form-label" for="statement_closing_balance"><?= esc(lang('DFMS.field.statement_closing_balance')) ?> <span class="text-danger">*</span></label>
                    <input class="form-control text-end" type="number" step="0.01" id="statement_closing_balance"
                           name="statement_closing_balance" required
                           value="<?= esc((string) old('statement_closing_balance'), 'attr') ?>">
                </div>
            </div>

            <div class="dfms-form-actions mt-4">
                <button class="btn btn-primary" type="submit"<?= $accounts === [] ? ' disabled' : '' ?>>
                    <i class="bi bi-save me-1" aria-hidden="true"></i><?= esc(lang('DFMS.finance.save_reconciliation')) ?>
                </button>
                <a class="btn btn-outline-secondary" href="<?= site_url($basePath) ?>"><?= esc(lang('DFMS.action.cancel')) ?></a>
            </div>
        </form>
    </div>
</div>
