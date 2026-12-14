<?php
/**
 * @var array<string, mixed>       $grn
 * @var list<array<string, mixed>> $items
 * @var array<string, mixed>|null  $journal
 * @var list<array<string, mixed>> $journalLines
 * @var string $basePath
 */
?>
<div class="row g-3">
    <div class="col-12 col-xl-8">
        <div class="card dfms-card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="h6 mb-0"><?= esc(lang('DFMS.field.grn_number')) ?> <?= esc((string) $grn['grn_number']) ?></h2>
                <?= dfms_status((string) $grn['status']) ?>
            </div>
            <div class="card-body">
                <dl class="row small mb-3">
                    <dt class="col-sm-3"><?= esc(lang('DFMS.field.po_number')) ?></dt>
                    <dd class="col-sm-9"><?php if (! empty($grn['po_id'])): ?><a href="<?= site_url('purchases/orders/' . (int) $grn['po_id']) ?>"><?= esc((string) $grn['po_number']) ?></a><?php else: ?>&mdash;<?php endif; ?></dd>
                    <dt class="col-sm-3"><?= esc(lang('DFMS.field.supplier_id')) ?></dt><dd class="col-sm-9"><?= esc((string) ($grn['supplier_name'] ?? '')) ?></dd>
                    <dt class="col-sm-3"><?= esc(lang('DFMS.field.received_date')) ?></dt><dd class="col-sm-9"><?= esc(dfms_date((string) $grn['received_date'])) ?></dd>
                    <dt class="col-sm-3"><?= esc(lang('DFMS.field.received_by')) ?></dt><dd class="col-sm-9"><?= esc((string) ($grn['received_by_name'] ?? '')) ?></dd>
                    <?php if (! empty($grn['supplier_invoice_no'])): ?>
                        <dt class="col-sm-3"><?= esc(lang('DFMS.field.supplier_invoice_no')) ?></dt><dd class="col-sm-9"><?= esc((string) $grn['supplier_invoice_no']) ?></dd>
                    <?php endif; ?>
                    <?php if (! empty($grn['due_date'])): ?>
                        <dt class="col-sm-3"><?= esc(lang('DFMS.field.due_date')) ?></dt><dd class="col-sm-9"><?= esc(dfms_date((string) $grn['due_date'])) ?></dd>
                    <?php endif; ?>
                </dl>
                <?php
                $billPaise = \App\Libraries\Money::toPaise($grn['bill_amount'] ?? 0);
                $openPaise = $billPaise - \App\Libraries\Money::toPaise($grn['paid_amount'] ?? 0);
                ?>
                <?php if ($billPaise > 0): ?>
                    <div class="d-flex flex-wrap align-items-center gap-3 p-2 mb-3 rounded border bg-body-tertiary small">
                        <span><?= esc(lang('DFMS.field.bill_amount')) ?>: <strong><?= esc(dfms_money($grn['bill_amount'])) ?></strong></span>
                        <span><?= esc(lang('DFMS.field.paid_amount')) ?>: <strong><?= esc(dfms_money($grn['paid_amount'])) ?></strong></span>
                        <span><?= esc(lang('DFMS.payable.open')) ?>: <strong class="<?= $openPaise > 0 ? 'text-danger' : 'text-success' ?>"><?= esc(dfms_money(\App\Libraries\Money::fromPaise($openPaise))) ?></strong></span>
                        <?php if ($openPaise > 0 && dfms_can('purchase.payment.create')): ?>
                            <a class="btn btn-sm btn-primary ms-auto" href="<?= site_url('purchases/payments/create?' . http_build_query(['supplier_id' => (int) ($grn['supplier_id'] ?? 0), 'grn_id' => (int) $grn['id']])) ?>"><i class="bi bi-cash-coin me-1" aria-hidden="true"></i><?= esc(lang('DFMS.payable.pay_bill')) ?></a>
                        <?php elseif ($openPaise <= 0): ?>
                            <span class="badge text-bg-success ms-auto"><?= esc(lang('DFMS.status.paid')) ?></span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr>
                                <th><?= esc(lang('DFMS.nav.products')) ?></th>
                                <th><?= esc(lang('DFMS.field.batch_no')) ?></th>
                                <th><?= esc(lang('DFMS.field.expiry_date')) ?></th>
                                <th class="text-end"><?= esc(lang('DFMS.field.quantity')) ?></th>
                                <th class="text-end"><?= esc(lang('DFMS.field.unit_cost')) ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $item): ?>
                                <tr>
                                    <td><?= esc($item['product_name']) ?> <span class="small text-body-secondary"><?= esc($item['sku']) ?></span></td>
                                    <td><?= esc((string) ($item['batch_no'] ?? '')) ?></td>
                                    <td><?= $item['expiry_date'] ? esc(dfms_date((string) $item['expiry_date'])) : '&mdash;' ?></td>
                                    <td class="text-end"><?= esc(dfms_qty($item['quantity_received'])) ?> <?= esc($item['unit']) ?></td>
                                    <td class="text-end"><?= esc(dfms_money($item['unit_cost'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <?php if ($journal !== null): ?>
            <div class="card dfms-card mt-3">
                <div class="card-header"><h2 class="h6 mb-0"><?= esc(lang('DFMS.field.journal_no')) ?>
                    <a href="<?= site_url('finance/journals/' . (int) $journal['id']) ?>"><?= esc((string) $journal['journal_no']) ?></a></h2></div>
                <div class="card-body">
                    <table class="table table-sm mb-0">
                        <thead><tr><th><?= esc(lang('DFMS.field.account_id')) ?></th><th class="text-end"><?= esc(lang('DFMS.field.debit')) ?></th><th class="text-end"><?= esc(lang('DFMS.field.credit')) ?></th></tr></thead>
                        <tbody>
                            <?php foreach ($journalLines as $l): ?>
                                <tr><td><?= esc($l['account_code'] . ' ' . $l['account_name']) ?></td><td class="text-end"><?= (float) $l['debit'] > 0 ? esc(dfms_money($l['debit'])) : '' ?></td><td class="text-end"><?= (float) $l['credit'] > 0 ? esc(dfms_money($l['credit'])) : '' ?></td></tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>
    <div class="col-12 col-xl-4">
        <div class="card dfms-card">
            <div class="card-body d-grid gap-2">
                <a class="btn btn-outline-secondary" href="<?= site_url('inventory/stock') ?>"><i class="bi bi-boxes me-1" aria-hidden="true"></i><?= esc(lang('DFMS.inventory.stock_on_hand')) ?></a>
                <a class="btn btn-outline-secondary" href="<?= site_url($basePath) ?>"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i><?= esc(lang('DFMS.action.back')) ?></a>
            </div>
        </div>
    </div>
</div>
