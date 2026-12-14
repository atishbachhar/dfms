<?php
/**
 * @var list<array<string, mixed>> $accounts
 * @var string $entryDate
 * @var string $periodStart
 * @var string $periodEnd
 * @var string $basePath
 * @var callable $can
 */
$errors    = session()->getFlashdata('errors') ?? [];
$errors    = is_array($errors) ? $errors : [$errors];
$oldLines  = old('lines');
$oldLines  = is_array($oldLines) && $oldLines !== [] ? array_values($oldLines) : [
    ['account_id' => '', 'debit' => '', 'credit' => '', 'description' => ''],
    ['account_id' => '', 'debit' => '', 'credit' => '', 'description' => ''],
];
$options = static function (string $selected) use ($accounts): string {
    $html = '<option value="">' . esc(lang('DFMS.finance.select_account')) . '</option>';
    foreach ($accounts as $account) {
        $html .= '<option value="' . (int) $account['id'] . '"'
            . ((string) $account['id'] === $selected ? ' selected' : '') . '>'
            . esc($account['account_code'] . ' — ' . $account['name'])
            . '</option>';
    }

    return $html;
};
?>
<div class="card dfms-card">
    <div class="card-header">
        <h2 class="h6 mb-0"><?= esc(lang('DFMS.finance.journal_title')) ?></h2>
        <div class="small text-body-secondary"><?= esc(lang('DFMS.finance.journal_subtitle')) ?></div>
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
            <div class="alert alert-warning"><?= esc(lang('DFMS.finance.no_accounts')) ?></div>
        <?php endif; ?>

        <form action="<?= site_url($basePath) ?>" method="post" id="journal-form" novalidate>
            <?= csrf_field() ?>

            <div class="row g-3">
                <div class="col-12 col-md-4">
                    <label class="form-label" for="entry_date"><?= esc(lang('DFMS.finance.entry_date')) ?> <span class="text-danger">*</span></label>
                    <input class="form-control" type="date" id="entry_date" name="entry_date"
                           min="<?= esc($periodStart, 'attr') ?>" max="<?= esc($periodEnd, 'attr') ?>"
                           value="<?= esc((string) (old('entry_date') ?? $entryDate), 'attr') ?>" required>
                    <div class="form-text"><?= esc(lang('DFMS.finance.period')) ?>: <?= esc(dfms_date($periodStart)) ?> – <?= esc(dfms_date($periodEnd)) ?></div>
                </div>
                <div class="col-12 col-md-8">
                    <label class="form-label" for="description"><?= esc(lang('DFMS.field.description')) ?> <span class="text-danger">*</span></label>
                    <input class="form-control" id="description" name="description" maxlength="255"
                           value="<?= esc((string) old('description'), 'attr') ?>" placeholder="<?= esc(lang('DFMS.finance.reference'), 'attr') ?>" required>
                </div>
            </div>

            <h2 class="h6 mt-4"><?= esc(lang('DFMS.finance.debit_credit')) ?></h2>
            <div class="table-responsive">
                <table class="table table-sm align-middle" id="journal-lines">
                    <thead>
                        <tr>
                            <th style="min-width:260px"><?= esc(lang('DFMS.finance.account_line')) ?></th>
                            <th style="min-width:180px"><?= esc(lang('DFMS.finance.line_description')) ?></th>
                            <th class="text-end" style="width:140px"><?= esc(lang('DFMS.finance.total_debit')) ?></th>
                            <th class="text-end" style="width:140px"><?= esc(lang('DFMS.finance.total_credit')) ?></th>
                            <th style="width:44px"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($oldLines as $i => $line): ?>
                            <tr class="journal-line">
                                <td><select class="form-select form-select-sm js-account" name="lines[<?= (int) $i ?>][account_id]"><?= $options((string) ($line['account_id'] ?? '')) ?></select></td>
                                <td><input class="form-control form-control-sm" name="lines[<?= (int) $i ?>][description]" maxlength="255" value="<?= esc((string) ($line['description'] ?? ''), 'attr') ?>"></td>
                                <td><input class="form-control form-control-sm text-end js-debit" type="number" min="0" step="0.01" name="lines[<?= (int) $i ?>][debit]" value="<?= esc((string) ($line['debit'] ?? ''), 'attr') ?>"></td>
                                <td><input class="form-control form-control-sm text-end js-credit" type="number" min="0" step="0.01" name="lines[<?= (int) $i ?>][credit]" value="<?= esc((string) ($line['credit'] ?? ''), 'attr') ?>"></td>
                                <td><button class="btn btn-sm btn-outline-danger js-remove-line" type="button" aria-label="<?= esc(lang('DFMS.finance.remove_line'), 'attr') ?>"><i class="bi bi-x-lg" aria-hidden="true"></i></button></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr class="fw-semibold">
                            <th colspan="2" class="text-end"><?= esc(lang('DFMS.common.total')) ?></th>
                            <td class="text-end" id="debit-total">0.00</td>
                            <td class="text-end" id="credit-total">0.00</td>
                            <td></td>
                        </tr>
                        <tr>
                            <td colspan="5" class="text-end">
                                <span id="balance-state" class="badge text-bg-secondary"><?= esc(lang('DFMS.finance.unbalanced')) ?></span>
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <button class="btn btn-sm btn-outline-primary" type="button" id="add-journal-line">
                <i class="bi bi-plus-lg me-1" aria-hidden="true"></i><?= esc(lang('DFMS.finance.add_account_line')) ?>
            </button>

            <div class="form-text mt-2"><?= esc(lang('DFMS.finance.balance_hint')) ?></div>

            <div class="dfms-form-actions mt-4">
                <button class="btn btn-outline-primary" type="submit" name="action" value="draft"<?= $accounts === [] ? ' disabled' : '' ?>>
                    <i class="bi bi-save me-1" aria-hidden="true"></i><?= esc(lang('DFMS.finance.save_draft')) ?>
                </button>
                <?php if ($can('finance.journal.post')): ?>
                    <button class="btn btn-primary" type="submit" name="action" value="post" disabled id="post-journal"<?= $accounts === [] ? ' disabled' : '' ?>>
                        <i class="bi bi-check2-circle me-1" aria-hidden="true"></i><?= esc(lang('DFMS.finance.post_journal')) ?>
                    </button>
                <?php endif; ?>
                <a class="btn btn-outline-secondary" href="<?= site_url($basePath) ?>"><?= esc(lang('DFMS.action.cancel')) ?></a>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    const table = document.getElementById('journal-lines');
    if (!table) { return; }

    const body = table.querySelector('tbody');
    const addButton = document.getElementById('add-journal-line');
    const debitTotal = document.getElementById('debit-total');
    const creditTotal = document.getElementById('credit-total');
    const state = document.getElementById('balance-state');
    const postButton = document.getElementById('post-journal');
    const balancedText = <?= json_encode(lang('DFMS.finance.balanced')) ?>;
    const unbalancedText = <?= json_encode(lang('DFMS.finance.unbalanced')) ?>;
    let nextIndex = body.querySelectorAll('tr').length;

    const optionHtml = <?= json_encode($options('')) ?>;

    function recalculate() {
        let debit = 0;
        let credit = 0;

        body.querySelectorAll('.js-debit').forEach(function (input) { debit += parseFloat(input.value || '0') || 0; });
        body.querySelectorAll('.js-credit').forEach(function (input) { credit += parseFloat(input.value || '0') || 0; });

        debitTotal.textContent = debit.toFixed(2);
        creditTotal.textContent = credit.toFixed(2);

        const balanced = debit > 0 && Math.abs(debit - credit) < 0.005;
        state.textContent = balanced ? balancedText : unbalancedText;
        state.className = 'badge text-bg-' + (balanced ? 'success' : 'secondary');

        if (postButton) {
            postButton.disabled = !balanced;
        }
    }

    function wire(row) {
        row.querySelectorAll('input').forEach(function (input) {
            input.addEventListener('input', recalculate);
        });
        row.querySelector('.js-remove-line')?.addEventListener('click', function () {
            if (body.querySelectorAll('tr').length > 2) {
                row.remove();
                recalculate();
            }
        });
    }

    body.querySelectorAll('tr').forEach(wire);

    addButton?.addEventListener('click', function () {
        const row = document.createElement('tr');
        row.className = 'journal-line';
        row.innerHTML =
            '<td><select class="form-select form-select-sm js-account" name="lines[' + nextIndex + '][account_id]">' + optionHtml + '</select></td>' +
            '<td><input class="form-control form-control-sm" name="lines[' + nextIndex + '][description]" maxlength="255"></td>' +
            '<td><input class="form-control form-control-sm text-end js-debit" type="number" min="0" step="0.01" name="lines[' + nextIndex + '][debit]"></td>' +
            '<td><input class="form-control form-control-sm text-end js-credit" type="number" min="0" step="0.01" name="lines[' + nextIndex + '][credit]"></td>' +
            '<td><button class="btn btn-sm btn-outline-danger js-remove-line" type="button" aria-label="<?= esc(lang('DFMS.finance.remove_line'), 'attr') ?>"><i class="bi bi-x-lg"></i></button></td>';
        nextIndex += 1;
        body.appendChild(row);
        wire(row);
        recalculate();
    });

    recalculate();
})();
</script>
