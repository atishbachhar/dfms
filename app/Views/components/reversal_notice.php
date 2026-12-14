<?php
/**
 * Banner for a health record reversed as a mistake.
 *
 * @var array<string, mixed> $record reversed_at, reversed_by_name, reversal_reason, reversal_journal_id, reversal_no
 * @var string $note
 */
if (empty($record['reversed_at'])) {
    return;
}
?>
<div class="alert alert-secondary d-flex gap-2" role="status">
    <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
    <div>
        <div><?= esc($note) ?></div>
        <div class="small">
            <?= esc(dfms_date(substr((string) $record['reversed_at'], 0, 10))) ?>
            <?php if (! empty($record['reversed_by_name'])): ?> · <?= esc((string) $record['reversed_by_name']) ?><?php endif; ?>
            <?php if (! empty($record['reversal_journal_id'])): ?> · <a href="<?= site_url('finance/journals/' . (int) $record['reversal_journal_id']) ?>"><?= esc((string) ($record['reversal_no'] ?? lang('DFMS.health.journal'))) ?></a><?php endif; ?>
        </div>
        <?php if (! empty($record['reversal_reason'])): ?>
            <div class="small"><?= esc(lang('DFMS.payable.reason')) ?>: <?= esc((string) $record['reversal_reason']) ?></div>
        <?php endif; ?>
    </div>
</div>
