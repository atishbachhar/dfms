<?php
/**
 * @var array<string, mixed> $reconciliation
 * @var array<string, mixed>|null $account
 * @var float $ledgerBalance
 * @var float $difference
 * @var string $basePath
 * @var bool $canReconcile
 * @var bool $canDiscard
 */
$id       = (int) $reconciliation['id'];
$balanced = abs($difference) < 0.005;
?>
<div class="row g-3 mb-3">
    <div class="col-12 col-lg-3">
        <div class="card dfms-card h-100"><div class="card-body py-2">
            <div class="small text-body-secondary"><?= esc(lang('DFMS.field.statement_date')) ?></div>
            <div class="fw-semibold"><?= esc(dfms_date((string) $reconciliation['statement_date'])) ?></div>
            <div class="small"><?= dfms_status((string) $reconciliation['status']) ?></div>
        </div></div>
    </div>
    <div class="col-12 col-lg-3">
        <div class="card dfms-card h-100"><div class="card-body py-2">
            <div class="small text-body-secondary"><?= esc(lang('DFMS.field.cash_bank_account')) ?></div>
            <div class="fw-semibold"><?= esc((string) ($account['name'] ?? '—')) ?></div>
            <div class="small text-body-secondary"><?= esc((string) ($account['bank_name'] ?? '')) ?><?= ! empty($account['account_number_masked']) ? ' · ' . esc((string) $account['account_number_masked']) : '' ?></div>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card dfms-card h-100"><div class="card-body py-2">
            <div class="small text-body-secondary"><?= esc(lang('DFMS.finance.ledger_balance')) ?></div>
            <div class="fs-5 fw-semibold"><?= esc(dfms_money($ledgerBalance)) ?></div>
            <div class="small text-body-secondary"><?= esc(lang('DFMS.finance.posted_to_date')) ?></div>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card dfms-card h-100"><div class="card-body py-2">
            <div class="small text-body-secondary"><?= esc(lang('DFMS.field.statement_closing_balance')) ?></div>
            <div class="fs-5 fw-semibold"><?= esc(dfms_money($reconciliation['statement_closing_balance'])) ?></div>
            <div class="small text-body-secondary"><?= esc(lang('DFMS.finance.statement_balance')) ?></div>
        </div></div>
    </div>
</div>

<div class="row g-3">
    <div class="col-12 col-xl-8">
        <div class="card dfms-card">
            <div class="card-header"><h2 class="h6 mb-0"><?= esc(lang('DFMS.finance.reconciliation_result')) ?></h2></div>
            <div class="card-body">
                <div class="d-flex flex-wrap align-items-center gap-3">
                    <span class="badge fs-6 text-bg-<?= $balanced ? 'success' : 'warning' ?>">
                        <?= esc(lang($balanced ? 'DFMS.finance.reconciliation_matches' : 'DFMS.finance.reconciliation_difference')) ?>
                    </span>
                    <span class="fs-5 fw-semibold"><?= esc(dfms_money($difference)) ?></span>
                </div>
                <p class="small text-body-secondary mt-3 mb-0"><?= esc(lang('DFMS.finance.reconciliation_difference_hint')) ?></p>
            </div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <tbody>
                        <tr>
                            <th><?= esc(lang('DFMS.finance.ledger_balance')) ?></th>
                            <td class="text-end"><?= esc(dfms_money($ledgerBalance)) ?></td>
                        </tr>
                        <tr>
                            <th><?= esc(lang('DFMS.field.statement_closing_balance')) ?></th>
                            <td class="text-end"><?= esc(dfms_money($reconciliation['statement_closing_balance'])) ?></td>
                        </tr>
                        <tr class="fw-semibold">
                            <th><?= esc(lang('DFMS.finance.reconciliation_difference')) ?></th>
                            <td class="text-end"><?= esc(dfms_money($difference)) ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-4">
        <div class="card dfms-card">
            <div class="card-header"><h2 class="h6 mb-0"><?= esc(lang('DFMS.action.actions')) ?></h2></div>
            <div class="card-body d-grid gap-2">
                <?php if ($canReconcile): ?>
                    <form action="<?= site_url($basePath . '/' . $id . '/reconcile') ?>" method="post">
                        <?= csrf_field() ?>
                        <button class="btn btn-primary w-100" type="submit">
                            <i class="bi bi-check2-circle me-1" aria-hidden="true"></i><?= esc(lang('DFMS.finance.mark_reconciled')) ?>
                        </button>
                    </form>
                <?php endif; ?>

                <?php if ($canDiscard): ?>
                    <form action="<?= site_url($basePath . '/' . $id . '/discard') ?>" method="post"
                          data-confirm="<?= esc(lang('DFMS.finance.discard_reconciliation_confirm'), 'attr') ?>">
                        <?= csrf_field() ?>
                        <button class="btn btn-outline-danger w-100" type="submit">
                            <i class="bi bi-trash me-1" aria-hidden="true"></i><?= esc(lang('DFMS.action.delete')) ?>
                        </button>
                    </form>
                <?php endif; ?>

                <?php if (! $canReconcile && ! $canDiscard): ?>
                    <p class="small text-body-secondary mb-0"><?= esc(lang('DFMS.finance.reconciliation_locked_note')) ?></p>
                <?php endif; ?>

                <a class="btn btn-outline-secondary" href="<?= site_url($basePath) ?>">
                    <i class="bi bi-arrow-left me-1" aria-hidden="true"></i><?= esc(lang('DFMS.nav.bank_reconciliation')) ?>
                </a>
            </div>
        </div>

        <?php if (! empty($reconciliation['reconciled_by_name'])): ?>
            <div class="card dfms-card mt-3">
                <div class="card-body py-2 small text-body-secondary">
                    <?= esc(lang('DFMS.finance.reconciled_by')) ?>:
                    <strong><?= esc((string) $reconciliation['reconciled_by_name']) ?></strong>
                    <?php if (! empty($reconciliation['updated_at'])): ?> · <?= esc((string) $reconciliation['updated_at']) ?><?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
