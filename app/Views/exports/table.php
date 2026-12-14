<?php
/**
 * Standalone printable table, also rendered to PDF by dompdf (keep CSS simple:
 * no flexbox/grid, no external assets).
 *
 * @var string $title
 * @var string $subtitle
 * @var list<string> $headers
 * @var list<list<int|float|string|null>> $rows
 * @var bool $forPrint
 */
$farm = function_exists('dfms_farm') ? (dfms_farm()['name'] ?? '') : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title><?= esc($title) ?></title>
    <style>
        @page { margin: 14mm 10mm; }
        body { font-family: "DejaVu Sans", "Segoe UI", Arial, sans-serif; font-size: 10px; color: #14211a; margin: 0; }
        .head { border-bottom: 2px solid #166534; padding-bottom: 6px; margin-bottom: 10px; }
        .head h1 { font-size: 16px; margin: 0 0 2px; color: #166534; }
        .head .meta { color: #5f6f66; font-size: 9px; }
        table { width: 100%; border-collapse: collapse; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        th { background: #e8f1ec; text-align: left; font-size: 9px; text-transform: uppercase; letter-spacing: .03em; padding: 5px 6px; border: 1px solid #cfdcd4; }
        td { padding: 4px 6px; border: 1px solid #e2e8e4; vertical-align: top; }
        tbody tr:nth-child(even) td { background: #f8faf9; }
        td.num { text-align: right; white-space: nowrap; }
        .empty { padding: 20px; text-align: center; color: #5f6f66; }
        .toolbar { padding: 10px 14px; background: #f4f7f5; border-bottom: 1px solid #e2e8e4; margin: -1px -1px 12px; }
        .toolbar button { font: inherit; font-size: 12px; padding: 5px 14px; border-radius: 6px; border: 1px solid #166534; background: #166534; color: #fff; cursor: pointer; }
        .toolbar button.alt { background: #fff; color: #166534; }
        .sheet { padding: <?= $forPrint ? '0 14px 14px' : '0' ?>; }
        @media print { .toolbar { display: none; } .sheet { padding: 0; } }
    </style>
</head>
<body>
<?php if ($forPrint): ?>
    <div class="toolbar">
        <button type="button" data-action="print"><?= esc(lang('DFMS.action.print')) ?></button>
        <button type="button" class="alt" data-action="close"><?= esc(lang('DFMS.action.close')) ?></button>
    </div>
<?php endif; ?>
<div class="sheet">
    <div class="head">
        <h1><?= esc($title) ?></h1>
        <div class="meta">
            <?= esc(trim($farm . ($subtitle !== '' ? ' · ' . $subtitle : ''), ' ·')) ?>
            <?= $farm !== '' || $subtitle !== '' ? ' · ' : '' ?><?= esc(lang('DFMS.list.generated', [date('d M Y H:i')])) ?>
            · <?= esc(lang('DFMS.list.records', [count($rows)])) ?>
        </div>
    </div>
    <table>
        <thead>
            <tr>
                <?php foreach ($headers as $header): ?><th><?= esc($header) ?></th><?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <?php if ($rows === []): ?>
                <tr><td class="empty" colspan="<?= max(1, count($headers)) ?>"><?= esc(lang('DFMS.common.no_records')) ?></td></tr>
            <?php endif; ?>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <?php foreach ($row as $cell): ?>
                        <?php if (is_int($cell) || is_float($cell)): ?>
                            <td class="num"><?= esc(is_float($cell) ? number_format($cell, fmod(round($cell * 1000), 10.0) !== 0.0 ? 3 : 2) : (string) $cell) ?></td>
                        <?php else: ?>
                            <td><?= esc((string) $cell) ?></td>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php if ($forPrint): ?>
    <script src="<?= base_url('assets/js/modules/print.js') ?>"></script>
<?php endif; ?>
</body>
</html>
