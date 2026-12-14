<?php
/**
 * @var array<string, mixed>|null  $po
 * @var list<array<string, mixed>> $lines
 * @var list<array<string, mixed>> $openOrders
 * @var string $basePath
 */
$oldItems = old('items');
$oldItems = is_array($oldItems) ? array_values($oldItems) : [];
?>
<div class="card dfms-card">
    <div class="card-body">
        <?= view('components/form_errors') ?>

        <form method="get" action="<?= site_url($basePath . '/create') ?>" class="row g-2 align-items-end mb-4">
            <div class="col-12 col-md-6 col-xl-5">
                <label class="form-label" for="po"><?= esc(lang('DFMS.nav.purchase_orders')) ?></label>
                <select class="form-select" id="po" name="po" onchange="this.form.submit()">
                    <option value=""><?= esc(lang('DFMS.inventory.select_po')) ?></option>
                    <?php foreach ($openOrders as $o): ?>
                        <option value="<?= (int) $o['id'] ?>"<?= $po !== null && (int) $po['id'] === (int) $o['id'] ? ' selected' : '' ?>>
                            <?= esc($o['po_number'] . ' · ' . $o['supplier_name'] . ' · ' . dfms_date((string) $o['order_date']) . ' (' . lang('DFMS.status.' . $o['status']) . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <noscript><div class="col-auto"><button class="btn btn-outline-primary" type="submit"><?= esc(lang('DFMS.action.view')) ?></button></div></noscript>
        </form>

        <?php if ($openOrders === []): ?>
            <div class="alert alert-info mb-0"><?= esc(lang('DFMS.inventory.no_open_po')) ?> <a href="<?= site_url('purchases/orders/create') ?>"><?= esc(lang('DFMS.inventory.new_po')) ?></a></div>
        <?php elseif ($po === null): ?>
            <p class="text-body-tertiary mb-0"><?= esc(lang('DFMS.inventory.select_po_hint')) ?></p>
        <?php else: ?>
            <form action="<?= site_url($basePath) ?>" method="post" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="purchase_order_id" value="<?= (int) $po['id'] ?>">

                <div class="row g-3 mb-3">
                    <div class="col-12 col-md-6"><div class="text-body-secondary small"><?= esc(lang('DFMS.field.supplier_id')) ?></div><div class="fw-semibold"><?= esc((string) $po['supplier_name']) ?></div></div>
                    <div class="col-6 col-md-3">
                        <label class="form-label" for="received_date"><?= esc(lang('DFMS.field.received_date')) ?> <span class="text-danger">*</span></label>
                        <input class="form-control" type="date" id="received_date" name="received_date" max="<?= date('Y-m-d') ?>" value="<?= esc((string) (old('received_date') ?? date('Y-m-d')), 'attr') ?>" required>
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label" for="supplier_invoice_no"><?= esc(lang('DFMS.field.supplier_invoice_no')) ?></label>
                        <input class="form-control" id="supplier_invoice_no" name="supplier_invoice_no" maxlength="80" value="<?= esc((string) old('supplier_invoice_no'), 'attr') ?>">
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label" for="due_date"><?= esc(lang('DFMS.field.due_date')) ?></label>
                        <input class="form-control" type="date" id="due_date" name="due_date" value="<?= esc((string) old('due_date'), 'attr') ?>">
                        <div class="form-text"><?= esc(lang('DFMS.payable.due_hint')) ?></div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-sm align-middle">
                        <thead>
                            <tr>
                                <th><?= esc(lang('DFMS.nav.products')) ?></th>
                                <th class="text-end"><?= esc(lang('DFMS.inventory.remaining')) ?></th>
                                <th class="text-end" style="width:120px"><?= esc(lang('DFMS.inventory.receiving_now')) ?></th>
                                <th class="text-end" style="width:130px"><?= esc(lang('DFMS.field.unit_cost')) ?></th>
                                <th style="width:150px"><?= esc(lang('DFMS.field.batch_no')) ?></th>
                                <th style="width:160px"><?= esc(lang('DFMS.field.expiry_date')) ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($lines as $i => $line): ?>
                                <?php
                                $old      = $oldItems[$i] ?? [];
                                $tracked  = (int) $line['track_batch'] === 1;
                                $done     = \App\Libraries\Money::toMilli($line['remaining_quantity']) === 0;
                                ?>
                                <tr<?= $done ? ' class="text-body-tertiary"' : '' ?>>
                                    <td>
                                        <input type="hidden" name="items[<?= (int) $i ?>][po_item_id]" value="<?= (int) $line['id'] ?>">
                                        <?= esc($line['product_name']) ?> <span class="small text-body-secondary"><?= esc($line['sku']) ?></span>
                                        <?php if ($tracked): ?><span class="badge text-bg-warning ms-1"><?= esc(lang('DFMS.inventory.batch_tracked')) ?></span><?php endif; ?>
                                    </td>
                                    <td class="text-end"><?= esc(dfms_qty($line['remaining_quantity'])) ?> <?= esc($line['unit']) ?></td>
                                    <td><input class="form-control form-control-sm text-end" type="number" min="0" step="0.001" max="<?= esc((string) $line['remaining_quantity'], 'attr') ?>" name="items[<?= (int) $i ?>][quantity]" value="<?= esc((string) ($old['quantity'] ?? ($done ? '' : $line['remaining_quantity'])), 'attr') ?>"<?= $done ? ' disabled' : '' ?>></td>
                                    <td><input class="form-control form-control-sm text-end" type="number" min="0" step="0.01" name="items[<?= (int) $i ?>][unit_cost]" value="<?= esc((string) ($old['unit_cost'] ?? $line['unit_rate']), 'attr') ?>"<?= $done ? ' disabled' : '' ?>></td>
                                    <td><input class="form-control form-control-sm" maxlength="80" name="items[<?= (int) $i ?>][batch_no]" value="<?= esc((string) ($old['batch_no'] ?? ''), 'attr') ?>" placeholder="<?= $tracked ? esc(lang('DFMS.inventory.required'), 'attr') : esc(lang('DFMS.inventory.auto'), 'attr') ?>"<?= $done ? ' disabled' : '' ?>></td>
                                    <td><input class="form-control form-control-sm" type="date" name="items[<?= (int) $i ?>][expiry_date]" value="<?= esc((string) ($old['expiry_date'] ?? ''), 'attr') ?>"<?= $done ? ' disabled' : '' ?><?= $tracked ? ' required' : '' ?>></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="form-text"><?= esc(lang('DFMS.inventory.grn_note')) ?></div>

                <div class="dfms-form-actions mt-4">
                    <button class="btn btn-primary" type="submit"><i class="bi bi-check2 me-1" aria-hidden="true"></i><?= esc(lang('DFMS.inventory.post_grn')) ?></button>
                    <a class="btn btn-outline-secondary" href="<?= site_url('purchases/orders/' . (int) $po['id']) ?>"><?= esc(lang('DFMS.action.cancel')) ?></a>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>
