<?php
/**
 * @var array<string, mixed> $journal
 * @var list<array<string, mixed>> $lines
 * @var array<string, mixed>|null $reversal
 * @var array<string, mixed>|null $original
 * @var string $basePath
 * @var bool $canPost
 * @var bool $canReverse
 */
$id      = (int) $journal['id'];
$debit   = 0.0;
$credit  = 0.0;

foreach ($lines as $line) {
    $debit  += (float) $line['debit'];
    $credit += (float) $line['credit'];
}
?>
<div class="row g-3">
    <div class="col-12 col-xl-8">
        <div class="card dfms-card">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h2 class="h6 mb-0"><?= esc(lang('DFMS.finance.journal_title')) ?> <?= esc((string) $journal['journal_no']) ?></h2>
                    <div class="small text-body-secondary"><?= esc(dfms_date((string) $journal['entry_date'])) ?></div>
                </div>
                <?= dfms_status((string) $journal['status']) ?>
            </div>
            <div class="card-body">
                <?php if ($journal['status'] === 'reversed'): ?>
                    <div class="alert alert-secondary d-flex gap-2">
                        <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                        <div>
                            <?= esc(lang('DFMS.finance.reversed_note')) ?>
                            <?php if ($reversal !== null): ?>
                                — <a href="<?= site_url($basePath . '/' . (int) $reversal['id']) ?>"><?= esc((string) $reversal['journal_no']) ?></a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($journal['source_type'] === 'journal_reversal' && $original !== null): ?>
                    <div class="alert alert-info d-flex gap-2">
                        <i class="bi bi-link-45deg" aria-hidden="true"></i>
                        <div><?= esc(lang('DFMS.finance.reversal_of')) ?>
                            <a href="<?= site_url($basePath . '/' . (int) $original['id']) ?>"><?= esc((string) $original['journal_no']) ?></a>
                        </div>
                    </div>
                <?php endif; ?>

                <dl class="row dfms-detail-list mb-0">
                    <dt class="col-sm-4"><?= esc(lang('DFMS.field.description')) ?></dt>
                    <dd class="col-sm-8"><?= esc((string) $journal['description']) ?></dd>
                    <dt class="col-sm-4"><?= esc(lang('DFMS.finance.reference')) ?></dt>
                    <dd class="col-sm-8"><?= esc((string) ($journal['source_type'] ?? '—')) ?></dd>
                    <dt class="col-sm-4"><?= esc(lang('DFMS.field.created_at')) ?></dt>
                    <dd class="col-sm-8"><?= esc((string) ($journal['created_by_name'] ?? '—')) ?> · <?= esc((string) ($journal['created_at'] ?? '—')) ?></dd>
                    <?php if (! empty($journal['posted_at'])): ?>
                        <dt class="col-sm-4"><?= esc(lang('DFMS.status.posted')) ?></dt>
                        <dd class="col-sm-8"><?= esc((string) ($journal['posted_by_name'] ?? '—')) ?> · <?= esc((string) $journal['posted_at']) ?></dd>
                    <?php endif; ?>
                </dl>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th><?= esc(lang('DFMS.finance.account_line')) ?></th>
                            <th><?= esc(lang('DFMS.finance.line_description')) ?></th>
                            <th class="text-end"><?= esc(lang('DFMS.finance.total_debit')) ?></th>
                            <th class="text-end"><?= esc(lang('DFMS.finance.total_credit')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($lines as $line): ?>
                            <tr>
                                <td>
                                    <?= esc((string) $line['account_code']) ?> — <?= esc((string) $line['account_name']) ?>
                                </td>
                                <td><?= esc((string) ($line['description'] ?? '')) ?></td>
                                <td class="text-end"><?= (float) $line['debit'] > 0 ? esc(dfms_money($line['debit'])) : '' ?></td>
                                <td class="text-end"><?= (float) $line['credit'] > 0 ? esc(dfms_money($line['credit'])) : '' ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr class="fw-semibold">
                            <th colspan="2" class="text-end"><?= esc(lang('DFMS.common.total')) ?></th>
                            <td class="text-end"><?= esc(dfms_money($debit)) ?></td>
                            <td class="text-end"><?= esc(dfms_money($credit)) ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-4">
        <div class="card dfms-card">
            <div class="card-header"><h2 class="h6 mb-0"><?= esc(lang('DFMS.action.actions')) ?></h2></div>
            <div class="card-body d-grid gap-2">
                <?php if ($canPost): ?>
                    <form action="<?= site_url($basePath . '/' . $id . '/post') ?>" method="post">
                        <?= csrf_field() ?>
                        <button class="btn btn-primary w-100" type="submit">
                            <i class="bi bi-check2-circle me-1" aria-hidden="true"></i><?= esc(lang('DFMS.finance.post_journal')) ?>
                        </button>
                    </form>
                <?php endif; ?>

                <?php if ($canReverse): ?>
                    <form action="<?= site_url($basePath . '/' . $id . '/reverse') ?>" method="post"
                          data-confirm="<?= esc(lang('DFMS.finance.reverse_confirm'), 'attr') ?>">
                        <?= csrf_field() ?>
                        <button class="btn btn-outline-danger w-100" type="submit">
                            <i class="bi bi-arrow-counterclockwise me-1" aria-hidden="true"></i><?= esc(lang('DFMS.finance.reverse_journal')) ?>
                        </button>
                    </form>
                <?php endif; ?>

                <?php if (! $canPost && ! $canReverse): ?>
                    <p class="small text-body-secondary mb-0"><?= esc(lang('DFMS.finance.no_actions')) ?></p>
                <?php endif; ?>

                <a class="btn btn-outline-secondary" href="<?= site_url($basePath) ?>">
                    <i class="bi bi-arrow-left me-1" aria-hidden="true"></i><?= esc(lang('DFMS.nav.journals')) ?>
                </a>
            </div>
        </div>

        <div class="card dfms-card mt-3">
            <div class="card-header"><h2 class="h6 mb-0"><?= esc(lang('DFMS.finance.balance_indicator')) ?></h2></div>
            <div class="card-body">
                <?php $balanced = abs($debit - $credit) < 0.005 && $debit > 0; ?>
                <span class="badge text-bg-<?= $balanced ? 'success' : 'danger' ?>">
                    <?= esc(lang($balanced ? 'DFMS.finance.balanced' : 'DFMS.finance.unbalanced')) ?>
                </span>
                <div class="small text-body-secondary mt-2"><?= esc(lang('DFMS.finance.balance_hint')) ?></div>
            </div>
        </div>
    </div>
</div>
