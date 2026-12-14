<?php
/**
 * @var string $basePath
 * @var list<array<string, mixed>> $fields
 * @var array<string, mixed> $row
 * @var bool $canEdit
 */
$fields   = is_array($fields ?? null) ? $fields : [];
$row      = is_array($row ?? null) ? $row : [];
$basePath = trim((string) ($basePath ?? ''), '/');
$canEdit  = (bool) ($canEdit ?? false);
?>
<div class="row g-3">
    <div class="col-12 col-xl-8">
        <div class="card dfms-card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="h6 mb-0"><?= esc(lang('DFMS.action.view')) ?></h2>
                <?php if ($canEdit): ?>
                    <a class="btn btn-sm btn-primary" href="<?= site_url($basePath . '/' . (int) ($row['id'] ?? 0) . '/edit') ?>">
                        <i class="bi bi-pencil me-1" aria-hidden="true"></i><?= esc(lang('DFMS.action.edit')) ?>
                    </a>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <dl class="row dfms-detail-list mb-0">
                    <?php foreach ($fields as $field): ?>
                        <?php
                        $name  = (string) $field['name'];
                        $value = $row[$name . '_label'] ?? $row[$name] ?? '';
                        ?>
                        <dt class="col-sm-4"><?= esc((string) $field['label']) ?></dt>
                        <dd class="col-sm-8">
                            <?php if ($name === 'status' && $value !== ''): ?>
                                <?= dfms_status((string) $value) ?>
                            <?php elseif (str_starts_with($name, 'is_')): ?>
                                <?= (int) $value === 1 ? esc(lang('DFMS.common.yes')) : esc(lang('DFMS.common.no')) ?>
                            <?php elseif ($value === null || $value === ''): ?>
                                <span class="text-body-tertiary">&mdash;</span>
                            <?php elseif (str_contains($name, 'date') || str_ends_with($name, '_at')): ?>
                                <?= esc(dfms_date((string) $value)) ?>
                            <?php else: ?>
                                <?= nl2br(esc((string) $value)) ?>
                            <?php endif; ?>
                        </dd>
                    <?php endforeach; ?>
                </dl>
            </div>
        </div>
    </div>
    <div class="col-12 col-xl-4">
        <div class="card dfms-card">
            <div class="card-body">
                <a class="btn btn-outline-secondary w-100" href="<?= site_url($basePath) ?>">
                    <i class="bi bi-arrow-left me-1" aria-hidden="true"></i><?= esc(lang('DFMS.action.back')) ?>
                </a>
            </div>
        </div>
    </div>
</div>
