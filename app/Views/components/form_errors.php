<?php
$dfmsErrors = session()->getFlashdata('errors') ?? [];
$dfmsErrors = is_array($dfmsErrors) ? $dfmsErrors : [$dfmsErrors];
?>
<?php if ($dfmsErrors !== []): ?>
    <div class="alert alert-danger" role="alert">
        <strong><?= esc(lang('DFMS.common.error')) ?></strong>
        <ul class="mb-0 mt-1 ps-3">
            <?php foreach ($dfmsErrors as $error): ?><li><?= esc((string) $error) ?></li><?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>
