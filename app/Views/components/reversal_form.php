<?php
/**
 * "Reverse as a mistake" card for treatments and vaccinations.
 *
 * @var string $action form URL
 * @var string $cost   medicine cost that will be returned to stock
 */
?>
<div class="card dfms-card border-danger-subtle mb-3">
    <div class="card-header"><h2 class="h6 mb-0 text-danger"><?= esc(lang('DFMS.health.reverse_title')) ?></h2></div>
    <div class="card-body">
        <p class="small text-body-secondary mb-2"><?= esc(lang('DFMS.health.reverse_hint')) ?></p>
        <?php if (\App\Libraries\Money::toPaise($cost) > 0): ?>
            <p class="small mb-2"><?= esc(lang('DFMS.health.reverse_value', [dfms_money($cost)])) ?></p>
        <?php endif; ?>
        <form action="<?= esc($action, 'attr') ?>" method="post" data-confirm="<?= esc(lang('DFMS.health.reverse_confirm'), 'attr') ?>">
            <?= csrf_field() ?>
            <label class="form-label small" for="reverse-reason"><?= esc(lang('DFMS.payable.reason')) ?> <span class="text-danger">*</span></label>
            <input class="form-control form-control-sm mb-2" id="reverse-reason" name="reason" maxlength="255" required>
            <button class="btn btn-outline-danger btn-sm" type="submit"><i class="bi bi-arrow-counterclockwise me-1" aria-hidden="true"></i><?= esc(lang('DFMS.health.reverse_title')) ?></button>
        </form>
    </div>
</div>
