<?php
/**
 * Alert / flash message component.
 *
 * @var string      $type        success|danger|warning|info
 * @var string      $message
 * @var bool|null   $dismissible
 */
$type = (string) ($type ?? 'info');
$type = in_array($type, ['success', 'danger', 'warning', 'info', 'primary', 'secondary'], true) ? $type : 'info';
$message = (string) ($message ?? '');
$dismissible = (bool) ($dismissible ?? true);

if ($message === '') {
    return;
}

$icons = [
    'success'   => 'bi-check-circle-fill',
    'danger'    => 'bi-exclamation-octagon-fill',
    'warning'   => 'bi-exclamation-triangle-fill',
    'info'      => 'bi-info-circle-fill',
    'primary'   => 'bi-info-circle-fill',
    'secondary' => 'bi-info-circle-fill',
];
?>
<div class="alert alert-<?= esc($type, 'attr') ?> dfms-alert d-flex align-items-start gap-2<?= $dismissible ? ' alert-dismissible fade show' : '' ?>" role="alert">
    <i class="bi <?= esc($icons[$type], 'attr') ?> dfms-alert-icon" aria-hidden="true"></i>
    <div class="flex-grow-1"><?= esc($message) ?></div>
    <?php if ($dismissible): ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="<?= esc(lang('DFMS.component.dismiss'), 'attr') ?>"></button>
    <?php endif; ?>
</div>
