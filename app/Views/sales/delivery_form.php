<?php
/**
 * @var string $date
 * @var string $session
 * @var int $routeId
 * @var list<array<string, mixed>> $plan
 * @var string|null $error
 * @var list<array<string, mixed>> $routes
 * @var list<array<string, mixed>> $customers
 * @var list<array<string, mixed>> $products
 * @var array{accepted: int, delivered: int, available: int} $position
 * @var bool $limited
 */
use App\Libraries\Money;

$old = old('lines');
$old = is_array($old) ? array_values($old) : null;
$productUnits = array_column($products, 'unit', 'id');
$productRates = array_column($products, 'default_rate', 'id');

// Planned rows first, then any extra rows the user added before a failed save.
$rows = [];
foreach ($plan as $i => $p) {
    $rows[] = [
        'customer_id' => (int) $p['customer_id'], 'product_id' => (int) $p['product_id'], 'subscription_id' => (int) $p['subscription_id'],
        'customer'    => $p['customer_name'] . ' · ' . $p['customer_code'], 'product' => $p['product_name'], 'unit' => $p['unit'],
        'planned'     => (string) $p['quantity_per_day'],
        'delivered'   => $old[$i]['delivered_quantity'] ?? rtrim(rtrim((string) $p['quantity_per_day'], '0'), '.'),
        'rate'        => $old[$i]['unit_rate'] ?? (string) $p['default_rate'],
        'fixed'       => true,
    ];
}
foreach (array_slice($old ?? [], count($plan)) as $extra) {
    $rows[] = [
        'customer_id' => (int) ($extra['customer_id'] ?? 0), 'product_id' => (int) ($extra['product_id'] ?? 0), 'subscription_id' => 0,
        'customer' => '', 'product' => '', 'unit' => $productUnits[(int) ($extra['product_id'] ?? 0)] ?? '',
        'planned' => '0', 'delivered' => (string) ($extra['delivered_quantity'] ?? ''), 'rate' => (string) ($extra['unit_rate'] ?? ''), 'fixed' => false,
    ];
}
$productOptions = static function (int $selected) use ($products): string {
    $html = '<option value="">' . esc(lang('DFMS.common.select')) . '</option>';
    foreach ($products as $p) {
        $html .= '<option value="' . (int) $p['id'] . '" data-unit="' . esc((string) $p['unit'], 'attr') . '" data-rate="' . esc((string) $p['default_rate'], 'attr') . '"' . ($selected === (int) $p['id'] ? ' selected' : '') . '>' . esc($p['name'] . ' (' . $p['unit'] . ')') . '</option>';
    }
    return $html;
};
$customerOptions = static function (int $selected) use ($customers): string {
    $html = '<option value="">' . esc(lang('DFMS.common.select')) . '</option>';
    foreach ($customers as $c) {
        $html .= '<option value="' . (int) $c['id'] . '"' . ($selected === (int) $c['id'] ? ' selected' : '') . '>' . esc($c['name'] . ' · ' . $c['customer_code']) . '</option>';
    }
    return $html;
};
?>
<?php if ($error !== null): ?><div class="alert alert-warning"><?= esc($error) ?></div><?php endif; ?>
<?= view('components/form_errors') ?>

<div class="row g-3 mb-3">
    <div class="col-12 col-lg-7">
        <div class="card dfms-card h-100"><div class="card-body py-2">
            <form class="row g-2 align-items-end" method="get" action="<?= site_url('sales/deliveries/create') ?>">
                <div class="col-6 col-md-4">
                    <label class="form-label small mb-1" for="f-date"><?= esc(lang('DFMS.field.delivery_date')) ?></label>
                    <input class="form-control form-control-sm" type="date" id="f-date" name="date" max="<?= date('Y-m-d') ?>" value="<?= esc($date, 'attr') ?>">
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label small mb-1" for="f-session"><?= esc(lang('DFMS.field.session')) ?></label>
                    <select class="form-select form-select-sm" id="f-session" name="session">
                        <?php foreach (\App\Services\MilkProductionService::SESSIONS as $s): ?>
                            <option value="<?= $s ?>"<?= $session === $s ? ' selected' : '' ?>><?= esc(lang('DFMS.milk.session_' . $s)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-8 col-md-3">
                    <label class="form-label small mb-1" for="f-route"><?= esc(lang('DFMS.field.route_id')) ?></label>
                    <select class="form-select form-select-sm" id="f-route" name="route_id">
                        <option value=""><?= esc(lang('DFMS.common.all')) ?></option>
                        <?php foreach ($routes as $r): ?>
                            <option value="<?= (int) $r['id'] ?>"<?= $routeId === (int) $r['id'] ? ' selected' : '' ?>><?= esc((string) $r['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-4 col-md-2 d-grid">
                    <button class="btn btn-sm btn-outline-primary" type="submit"><?= esc(lang('DFMS.milk.load')) ?></button>
                </div>
            </form>
        </div></div>
    </div>
    <div class="col-12 col-lg-5">
        <div class="card dfms-card h-100"><div class="card-body py-2">
            <div class="small text-body-secondary"><?= esc(lang('DFMS.delivery.milk_available', [dfms_date($date)])) ?></div>
            <div class="fs-5 fw-semibold <?= $limited && $position['available'] <= 0 ? 'text-danger' : '' ?>"><?= esc(dfms_qty(Money::fromMilli(max(0, $position['available'])))) ?> L</div>
            <div class="small text-body-secondary">
                <?= esc(lang('DFMS.delivery.position', [dfms_qty(Money::fromMilli($position['accepted'])), dfms_qty(Money::fromMilli($position['delivered']))])) ?>
                <?php if (! $limited): ?> · <?= esc(lang('DFMS.delivery.limit_off')) ?><?php endif; ?>
            </div>
        </div></div>
    </div>
</div>

<form id="delivery-form" method="post" action="<?= site_url('sales/deliveries') ?>" data-available="<?= $limited ? esc(Money::fromMilli($position['available']), 'attr') : '' ?>" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="delivery_date" value="<?= esc($date, 'attr') ?>">
    <input type="hidden" name="session" value="<?= esc($session, 'attr') ?>">
    <input type="hidden" name="route_id" value="<?= $routeId ?: '' ?>">

    <div class="card dfms-card">
        <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
            <h2 class="h6 mb-0"><?= esc(lang('DFMS.delivery.sheet', [lang('DFMS.milk.session_' . $session), dfms_date($date)])) ?></h2>
            <span class="small text-body-secondary"><?= esc(lang('DFMS.delivery.planned_count', [count($plan)])) ?></span>
        </div>
        <div class="table-responsive">
            <table class="table table-sm align-middle dfms-table mb-0" id="delivery-lines">
                <thead>
                    <tr>
                        <th class="dfms-col-sl"><?= esc(lang('DFMS.list.sl')) ?></th>
                        <th><?= esc(lang('DFMS.field.customer_id')) ?></th>
                        <th><?= esc(lang('DFMS.field.product_id')) ?></th>
                        <th class="text-end"><?= esc(lang('DFMS.delivery.planned')) ?></th>
                        <th style="width: 130px"><?= esc(lang('DFMS.delivery.delivered')) ?></th>
                        <th style="width: 120px"><?= esc(lang('DFMS.field.unit_rate')) ?></th>
                        <th class="text-end"><?= esc(lang('DFMS.field.line_total')) ?></th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($rows === []): ?>
                        <tr class="js-empty"><td colspan="8" class="text-body-tertiary"><?= esc(lang('DFMS.delivery.nothing_planned')) ?></td></tr>
                    <?php endif; ?>
                    <?php foreach ($rows as $i => $row): ?>
                        <tr class="js-line" data-unit="<?= esc($row['unit'], 'attr') ?>">
                            <td class="dfms-col-sl js-sl"><?= $i + 1 ?></td>
                            <?php if ($row['fixed']): ?>
                                <td>
                                    <?= esc($row['customer']) ?>
                                    <input type="hidden" name="lines[<?= $i ?>][customer_id]" value="<?= $row['customer_id'] ?>">
                                    <input type="hidden" name="lines[<?= $i ?>][subscription_id]" value="<?= $row['subscription_id'] ?>">
                                </td>
                                <td>
                                    <?= esc($row['product']) ?>
                                    <input type="hidden" name="lines[<?= $i ?>][product_id]" value="<?= $row['product_id'] ?>">
                                </td>
                                <td class="text-end text-body-secondary"><?= esc(dfms_qty($row['planned'])) ?><input type="hidden" name="lines[<?= $i ?>][planned_quantity]" value="<?= esc($row['planned'], 'attr') ?>"></td>
                            <?php else: ?>
                                <td><select class="form-select form-select-sm" name="lines[<?= $i ?>][customer_id]"><?= $customerOptions($row['customer_id']) ?></select></td>
                                <td><select class="form-select form-select-sm js-product" name="lines[<?= $i ?>][product_id]"><?= $productOptions($row['product_id']) ?></select></td>
                                <td class="text-end text-body-tertiary">&mdash;</td>
                            <?php endif; ?>
                            <td><input class="form-control form-control-sm text-end js-qty" type="number" min="0" step="0.001" name="lines[<?= $i ?>][delivered_quantity]" value="<?= esc((string) $row['delivered'], 'attr') ?>"></td>
                            <td><input class="form-control form-control-sm text-end js-rate" type="number" min="0" step="0.01" name="lines[<?= $i ?>][unit_rate]" value="<?= esc((string) $row['rate'], 'attr') ?>"></td>
                            <td class="text-end js-total">0.00</td>
                            <td class="text-end"><?php if (! $row['fixed']): ?><button class="btn btn-sm btn-light text-danger js-remove" type="button" aria-label="<?= esc(lang('DFMS.action.remove_line'), 'attr') ?>"><i class="bi bi-x-lg" aria-hidden="true"></i></button><?php endif; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr class="table-light">
                        <th colspan="4" class="text-end"><?= esc(lang('DFMS.delivery.total_litres')) ?></th>
                        <th class="text-end"><span id="dl-litres">0.000</span> L</th>
                        <th class="text-end"><?= esc(lang('DFMS.field.amount')) ?></th>
                        <th class="text-end" id="dl-amount">0.00</th>
                        <th></th>
                    </tr>
                </tfoot>
            </table>
        </div>
        <template id="delivery-extra-row">
            <tr class="js-line" data-unit="">
                <td class="dfms-col-sl js-sl"></td>
                <td><select class="form-select form-select-sm" name="lines[__I__][customer_id]"><?= $customerOptions(0) ?></select></td>
                <td><select class="form-select form-select-sm js-product" name="lines[__I__][product_id]"><?= $productOptions(0) ?></select></td>
                <td class="text-end text-body-tertiary">&mdash;</td>
                <td><input class="form-control form-control-sm text-end js-qty" type="number" min="0" step="0.001" name="lines[__I__][delivered_quantity]"></td>
                <td><input class="form-control form-control-sm text-end js-rate" type="number" min="0" step="0.01" name="lines[__I__][unit_rate]"></td>
                <td class="text-end js-total">0.00</td>
                <td class="text-end"><button class="btn btn-sm btn-light text-danger js-remove" type="button" aria-label="<?= esc(lang('DFMS.action.remove_line'), 'attr') ?>"><i class="bi bi-x-lg" aria-hidden="true"></i></button></td>
            </tr>
        </template>
        <div class="card-body border-top">
            <div class="row g-2 align-items-center">
                <div class="col-12 col-md-6">
                    <input class="form-control form-control-sm" type="text" name="notes" maxlength="255" placeholder="<?= esc(lang('DFMS.field.notes'), 'attr') ?>" value="<?= esc((string) old('notes'), 'attr') ?>">
                </div>
                <div class="col-12 col-md-6 d-flex gap-2 justify-content-md-end">
                    <button class="btn btn-sm btn-outline-secondary" type="button" id="dl-add"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i><?= esc(lang('DFMS.delivery.add_customer')) ?></button>
                    <button class="btn btn-sm btn-primary" type="submit"><i class="bi bi-truck me-1" aria-hidden="true"></i><?= esc(lang('DFMS.delivery.save')) ?></button>
                </div>
            </div>
            <div class="small mt-2" id="dl-warning"></div>
            <div class="form-text"><?= esc(lang('DFMS.delivery.hint')) ?></div>
        </div>
    </div>
</form>
<script src="<?= base_url('assets/js/modules/deliveries.js') ?>" defer></script>
