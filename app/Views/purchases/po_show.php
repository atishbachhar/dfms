<?php
/**
 * @var array<string, mixed>       $po
 * @var list<array<string, mixed>> $lines
 * @var list<array<string, mixed>> $receipts
 * @var bool $canApprove
 * @var bool $canCancel
 * @var bool $canReceive
 * @var string $basePath
 */
?>
<div class="row g-3">
    <div class="col-12 col-xl-8">
        <div class="card dfms-card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="h6 mb-0"><?= esc(lang('DFMS.field.po_number')) ?> <?= esc((string) $po['po_number']) ?></h2>
                <?= dfms_status((string) $po['status']) ?>
            </div>
            <div class="card-body">
                <dl class="row small mb-3">
                    <dt class="col-sm-3"><?= esc(lang('DFMS.field.supplier_id')) ?></dt><dd class="col-sm-9"><?= esc($po['supplier_name'] . ' (' . $po['supplier_code'] . ')') ?></dd>
                    <dt class="col-sm-3"><?= esc(lang('DFMS.field.order_date')) ?></dt><dd class="col-sm-9"><?= esc(dfms_date((string) $po['order_date'])) ?></dd>
                    <dt class="col-sm-3"><?= esc(lang('DFMS.field.expected_date')) ?></dt><dd class="col-sm-9"><?= $po['expected_date'] ? esc(dfms_date((string) $po['expected_date'])) : '&mdash;' ?></dd>
                    <dt class="col-sm-3"><?= esc(lang('DFMS.field.created_by')) ?></dt><dd class="col-sm-9"><?= esc((string) ($po['created_by_name'] ?? '')) ?></dd>
                </dl>
                <div class="table-responsive">
                    <table class="table table-sm align-middle">
                        <thead>
                            <tr>
                                <th><?= esc(lang('DFMS.nav.products')) ?></th>
                                <th class="text-end"><?= esc(lang('DFMS.field.quantity')) ?></th>
                                <th class="text-end"><?= esc(lang('DFMS.inventory.received')) ?></th>
                                <th class="text-end"><?= esc(lang('DFMS.inventory.remaining')) ?></th>
                                <th class="text-end"><?= esc(lang('DFMS.field.unit_rate')) ?></th>
                                <th class="text-end"><?= esc(lang('DFMS.field.tax_percent')) ?></th>
                                <th class="text-end"><?= esc(lang('DFMS.field.line_total')) ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($lines as $line): ?>
                                <tr>
                                    <td><?= esc($line['product_name']) ?> <span class="text-body-secondary small"><?= esc($line['sku']) ?></span></td>
                                    <td class="text-end"><?= esc(dfms_qty($line['quantity'])) ?> <?= esc($line['unit']) ?></td>
                                    <td class="text-end"><?= esc(dfms_qty($line['received_quantity'])) ?></td>
                                    <td class="text-end"><?= esc(dfms_qty($line['remaining_quantity'])) ?></td>
                                    <td class="text-end"><?= esc(dfms_money($line['unit_rate'])) ?></td>
                                    <td class="text-end"><?= esc(rtrim(rtrim((string) $line['tax_percent'], '0'), '.')) ?>%</td>
                                    <td class="text-end"><?= esc(dfms_money($line['line_total'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr><th colspan="6" class="text-end"><?= esc(lang('DFMS.field.subtotal')) ?></th><td class="text-end"><?= esc(dfms_money($po['subtotal'])) ?></td></tr>
                            <tr><th colspan="6" class="text-end"><?= esc(lang('DFMS.field.tax_total')) ?></th><td class="text-end"><?= esc(dfms_money($po['tax_total'])) ?></td></tr>
                            <tr class="fw-semibold"><th colspan="6" class="text-end"><?= esc(lang('DFMS.field.grand_total')) ?></th><td class="text-end"><?= esc(dfms_money($po['grand_total'])) ?></td></tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        <div class="card dfms-card mt-3">
            <div class="card-header"><h2 class="h6 mb-0"><?= esc(lang('DFMS.nav.goods_receipts')) ?></h2></div>
            <div class="card-body">
                <?php if ($receipts === []): ?>
                    <p class="text-body-tertiary mb-0"><?= esc(lang('DFMS.common.no_records')) ?></p>
                <?php else: ?>
                    <ul class="list-unstyled mb-0">
                        <?php foreach ($receipts as $r): ?>
                            <li><a href="<?= site_url('purchases/goods-receipts/' . (int) $r['id']) ?>"><?= esc($r['grn_number']) ?></a> · <?= esc(dfms_date((string) $r['received_date'])) ?> · <?= dfms_status((string) $r['status']) ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-4">
        <div class="card dfms-card">
            <div class="card-body d-grid gap-2">
                <?php if ($canApprove): ?>
                    <form action="<?= site_url($basePath . '/' . (int) $po['id'] . '/approve') ?>" method="post">
                        <?= csrf_field() ?>
                        <button class="btn btn-success w-100" type="submit"><i class="bi bi-check2-circle me-1" aria-hidden="true"></i><?= esc(lang('DFMS.inventory.approve_po')) ?></button>
                    </form>
                <?php endif; ?>
                <?php if ($canReceive): ?>
                    <a class="btn btn-primary" href="<?= site_url('purchases/goods-receipts/create?po=' . (int) $po['id']) ?>"><i class="bi bi-box-arrow-in-down me-1" aria-hidden="true"></i><?= esc(lang('DFMS.inventory.receive_goods')) ?></a>
                <?php endif; ?>
                <?php if ($canCancel): ?>
                    <form action="<?= site_url($basePath . '/' . (int) $po['id'] . '/cancel') ?>" method="post" data-confirm="<?= esc(lang('DFMS.inventory.confirm_cancel_po'), 'attr') ?>">
                        <?= csrf_field() ?>
                        <button class="btn btn-outline-danger w-100" type="submit"><i class="bi bi-x-circle me-1" aria-hidden="true"></i><?= esc(lang('DFMS.inventory.cancel_po')) ?></button>
                    </form>
                <?php endif; ?>
                <a class="btn btn-outline-secondary" href="<?= site_url($basePath) ?>"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i><?= esc(lang('DFMS.action.back')) ?></a>
            </div>
        </div>
    </div>
</div>
