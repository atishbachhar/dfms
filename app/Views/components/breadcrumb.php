<?php
/**
 * Breadcrumb component.
 *
 * @var array<int, array{label: string, url?: string}> $items
 */
$items = isset($items) && is_array($items) ? $items : [];
$items = array_values(array_filter($items, static fn ($item): bool => is_array($item) && (string) ($item['label'] ?? '') !== ''));
?>
<?php if ($items !== []): ?>
    <nav aria-label="<?= esc(lang('DFMS.component.breadcrumb'), 'attr') ?>">
        <ol class="breadcrumb dfms-breadcrumb mb-1">
            <?php foreach ($items as $index => $item): ?>
                <?php $isLast = $index === count($items) - 1; ?>
                <li class="breadcrumb-item<?= $isLast ? ' active' : '' ?>"<?= $isLast ? ' aria-current="page"' : '' ?>>
                    <?php if (! $isLast && ! empty($item['url'])): ?>
                        <a href="<?= esc((string) $item['url'], 'attr') ?>"><?= esc((string) $item['label']) ?></a>
                    <?php else: ?>
                        <?= esc((string) $item['label']) ?>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ol>
    </nav>
<?php endif; ?>
