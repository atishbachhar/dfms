<?php
/**
 * @var array<string, mixed> $header
 * @var list<array<string, mixed>> $items
 * @var bool $billed
 * @var bool $canCancel
 */
$id = (int) $header['id'];
?>
<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3"><div class="card dfms-card h-100"><div class="card-body py-2">
        <div class="small text-body-secondary"><?= esc(lang('DFMS.field.status')) ?></div>
        <div class="fs-5"><?= dfms_status((string) $header['status']) ?></div>
    </div></div></div>
    <div class="col-6 col-lg-3"><div class="card dfms-card h-100"><div class="card-body py-2">
        <div class="small text-body-secondary"><?= esc(lang('DFMS.field.delivery_date')) ?></div>
        <div class="fs-6 fw-semibold"><?= esc(dfms_date((string) $header['delivery_date'])) ?> · <?= esc(lang('DFMS.milk.session_' . $header['session'])) ?></div>
        <div class="small text-body-secondary"><?= esc((string) ($header['route_name'] ?? lang('DFMS.delivery.no_route'))) ?></div>
    </div></div></div>
    <div class="col-6 col-lg-3"><div class="card dfms-card h-100"><div class="card-body py-2">
        <div class="small text-body-secondary"><?= esc(lang('DFMS.field.total_quantity')) ?></div>
        <div class="fs-5 fw-semibold"><?= esc(dfms_qty($header['total_quantity'])) ?></div>
    </div></div></div>
    <div class="col-6 col-lg-3"><div class="card dfms-card h-100"><div class="card-body py-2">
        <div class="small text-body-secondary"><?= esc(lang('DFMS.field.amount')) ?></div>
        <div class="fs-5 fw-semibold"><?= esc(dfms_money($header['total_amount'])) ?></div>
    </div></div></div>
</div>

<div class="card dfms-card mb-3">
    <div class="table-responsive">
        <table class="table table-hover align-middle dfms-table mb-0" data-table-tools data-select="false" data-title="<?= esc((string) $header['delivery_no'], 'attr') ?>">
            <thead>
                <tr>
                    <th><?= esc(lang('DFMS.field.customer_id')) ?></th>
                    <th><?= esc(lang('DFMS.field.product_id')) ?></th>
                    <th class="text-end"><?= esc(lang('DFMS.delivery.planned')) ?></th>
                    <th class="text-end"><?= esc(lang('DFMS.delivery.delivered')) ?></th>
                    <th class="text-end"><?= esc(lang('DFMS.field.unit_rate')) ?></th>
                    <th class="text-end"><?= esc(lang('DFMS.field.line_total')) ?></th>
                    <th><?= esc(lang('DFMS.delivery.invoice')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?= esc($item['customer_name'] . ' · ' . $item['customer_code']) ?></td>
                        <td><?= esc((string) $item['product_name']) ?></td>
                        <td class="text-end text-body-secondary"><?= esc(dfms_qty($item['planned_quantity'])) ?></td>
                        <td class="text-end<?= (float) $item['delivered_quantity'] < (float) $item['planned_quantity'] ? ' text-warning-emphasis fw-semibold' : '' ?>"><?= esc(dfms_qty($item['delivered_quantity'])) ?> <?= esc((string) $item['unit']) ?></td>
                        <td class="text-end"><?= esc(dfms_money($item['unit_rate'])) ?></td>
                        <td class="text-end"><?= esc(dfms_money($item['line_total'])) ?></td>
                        <td>
                            <?php if ($item['invoice_id'] !== null): ?>
                                <a href="<?= site_url('sales/invoices/' . (int) $item['invoice_id']) ?>"><?= esc((string) $item['invoice_no']) ?></a>
                            <?php else: ?>
                                <span class="text-body-tertiary small"><?= esc(lang('DFMS.delivery.unbilled')) ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if (! empty($header['notes'])): ?>
        <div class="card-body border-top small"><?= esc((string) $header['notes']) ?></div>
    <?php endif; ?>
</div>

<div class="d-flex gap-2">
    <a class="btn btn-outline-secondary" href="<?= site_url('sales/deliveries') ?>"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i><?= esc(lang('DFMS.action.back')) ?></a>
    <?php if ($canCancel && $header['status'] === 'confirmed' && ! $billed): ?>
        <form method="post" action="<?= site_url('sales/deliveries/' . $id . '/cancel') ?>" data-confirm="<?= esc(lang('DFMS.delivery.confirm_cancel'), 'attr') ?>">
            <?= csrf_field() ?>
            <button class="btn btn-outline-danger" type="submit"><i class="bi bi-x-circle me-1" aria-hidden="true"></i><?= esc(lang('DFMS.delivery.cancel')) ?></button>
        </form>
    <?php elseif ($billed): ?>
        <span class="small text-body-secondary align-self-center"><?= esc(lang('DFMS.delivery.billed_note')) ?></span>
    <?php endif; ?>
</div>
