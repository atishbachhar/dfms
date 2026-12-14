<?php
/**
 * @var list<array<string, mixed>> $rows
 * @var string $date
 * @var string $session
 * @var int $shedId
 * @var list<array<string, mixed>> $sheds
 * @var array<string, array{litres: float, animals: int}> $totals
 * @var string|null $error
 * @var float $maxLitre
 */
$old = old('entries');
$old = is_array($old) ? $old : [];
$sessions = ['morning' => 'bi-sunrise', 'evening' => 'bi-sunset', 'other' => 'bi-clock'];
?>
<?php if ($error !== null): ?>
    <div class="alert alert-warning"><?= esc($error) ?></div>
<?php endif; ?>

<div class="row g-3 mb-3">
    <?php foreach (['morning', 'evening'] as $s): ?>
        <div class="col-6 col-lg-3">
            <div class="card dfms-card h-100">
                <div class="card-body py-2">
                    <div class="small text-body-secondary"><?= esc(lang('DFMS.milk.session_' . $s)) ?> · <?= esc(dfms_date($date)) ?></div>
                    <div class="fs-5 fw-semibold"><?= esc(dfms_qty($totals[$s]['litres'] ?? 0)) ?> L</div>
                    <div class="small text-body-secondary"><?= esc(lang('DFMS.milk.animals_milked')) ?>: <?= (int) ($totals[$s]['animals'] ?? 0) ?></div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
    <div class="col-12 col-lg-6">
        <div class="card dfms-card h-100">
            <div class="card-body py-2">
                <form class="row g-2 align-items-end" method="get" action="<?= site_url('milk/production') ?>">
                    <div class="col-6 col-md-4">
                        <label class="form-label small mb-1" for="f-date"><?= esc(lang('DFMS.field.production_date')) ?></label>
                        <input class="form-control form-control-sm" type="date" id="f-date" name="date" max="<?= date('Y-m-d') ?>" value="<?= esc($date, 'attr') ?>">
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label small mb-1" for="f-session"><?= esc(lang('DFMS.field.session')) ?></label>
                        <select class="form-select form-select-sm" id="f-session" name="session">
                            <?php foreach (array_keys($sessions) as $s): ?>
                                <option value="<?= $s ?>"<?= $session === $s ? ' selected' : '' ?>><?= esc(lang('DFMS.milk.session_' . $s)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-8 col-md-3">
                        <label class="form-label small mb-1" for="f-shed"><?= esc(lang('DFMS.field.shed_id')) ?></label>
                        <select class="form-select form-select-sm" id="f-shed" name="shed_id">
                            <option value=""><?= esc(lang('DFMS.common.all')) ?></option>
                            <?php foreach ($sheds as $s): ?>
                                <option value="<?= (int) $s['id'] ?>"<?= $shedId === (int) $s['id'] ? ' selected' : '' ?>><?= esc((string) $s['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-4 col-md-2 d-grid">
                        <button class="btn btn-sm btn-outline-primary" type="submit"><?= esc(lang('DFMS.milk.load')) ?></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?= view('components/form_errors') ?>

<form id="milk-entry-form" method="post" action="<?= site_url('milk/production') ?>" data-max="<?= esc((string) $maxLitre, 'attr') ?>" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="production_date" value="<?= esc($date, 'attr') ?>">
    <input type="hidden" name="session" value="<?= esc($session, 'attr') ?>">
    <input type="hidden" name="shed_id" value="<?= $shedId ?: '' ?>">

    <div class="card dfms-card">
        <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
            <h2 class="h6 mb-0">
                <i class="bi <?= $sessions[$session] ?? 'bi-clock' ?> me-1" aria-hidden="true"></i>
                <?= esc(lang('DFMS.milk.session_' . $session)) ?> · <?= esc(dfms_date($date)) ?>
                <span class="text-body-secondary fw-normal">· <?= esc(lang('DFMS.milk.eligible_animals')) ?>: <?= count($rows) ?></span>
            </h2>
            <a class="btn btn-sm btn-outline-secondary" href="<?= site_url('milk/production/register') ?>"><i class="bi bi-journal-text me-1" aria-hidden="true"></i><?= esc(lang('DFMS.nav.production_register')) ?></a>
        </div>

        <?php if ($rows === []): ?>
            <div class="dfms-empty-state">
                <i class="bi bi-droplet dfms-empty-icon" aria-hidden="true"></i>
                <h3 class="h6"><?= esc(lang('DFMS.milk.no_eligible')) ?></h3>
                <p class="text-body-secondary mb-0"><?= esc(lang('DFMS.milk.no_eligible_hint')) ?></p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle dfms-table mb-0">
                    <thead>
                        <tr>
                            <th class="dfms-col-sl">#</th>
                            <th><?= esc(lang('DFMS.field.animal_id')) ?></th>
                            <th><?= esc(lang('DFMS.field.shed_id')) ?></th>
                            <th class="text-end"><?= esc(lang('DFMS.milk.avg_7d')) ?></th>
                            <th style="width: 150px"><?= esc(lang('DFMS.field.quantity_litre')) ?></th>
                            <th><?= esc(lang('DFMS.field.notes')) ?></th>
                            <th><?= esc(lang('DFMS.field.status')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $i => $row): ?>
                            <?php
                            $id    = (int) $row['id'];
                            $qty   = $old[$id]['quantity'] ?? ($row['quantity_litre'] !== null ? rtrim(rtrim((string) $row['quantity_litre'], '0'), '.') : '');
                            $notes = $old[$id]['notes'] ?? (string) ($row['notes'] ?? '');
                            ?>
                            <tr>
                                <td class="dfms-col-sl"><?= $i + 1 ?></td>
                                <td>
                                    <strong><?= esc((string) $row['animal_code']) ?></strong>
                                    <?php if (! empty($row['name'])): ?><span class="text-body-secondary"> · <?= esc((string) $row['name']) ?></span><?php endif; ?>
                                </td>
                                <td><?= esc((string) ($row['shed_name'] ?? '—')) ?></td>
                                <td class="text-end text-body-secondary"><?= $row['average'] !== null ? esc(number_format((float) $row['average'], 2)) : '&mdash;' ?></td>
                                <td>
                                    <input class="form-control form-control-sm text-end js-litre" type="number" inputmode="decimal" min="0" max="<?= esc((string) $maxLitre, 'attr') ?>" step="0.01"
                                           name="entries[<?= $id ?>][quantity]" value="<?= esc((string) $qty, 'attr') ?>" data-avg="<?= esc((string) ($row['average'] ?? ''), 'attr') ?>"
                                           aria-label="<?= esc(lang('DFMS.field.quantity_litre') . ' ' . $row['animal_code'], 'attr') ?>"<?= $row['locked'] ? ' readonly' : '' ?>>
                                </td>
                                <td>
                                    <input class="form-control form-control-sm" type="text" maxlength="255" name="entries[<?= $id ?>][notes]" value="<?= esc($notes, 'attr') ?>"
                                           aria-label="<?= esc(lang('DFMS.field.notes') . ' ' . $row['animal_code'], 'attr') ?>"<?= $row['locked'] ? ' readonly' : '' ?>>
                                </td>
                                <td>
                                    <?php if ($row['locked']): ?>
                                        <span class="badge text-bg-secondary" title="<?= esc(lang('DFMS.milk.locked_hint'), 'attr') ?>"><i class="bi bi-lock me-1" aria-hidden="true"></i><?= esc(lang('DFMS.milk.allocated')) ?></span>
                                    <?php elseif ($row['production_status'] !== null): ?>
                                        <?= dfms_status((string) $row['production_status']) ?>
                                    <?php else: ?>
                                        <span class="text-body-tertiary small"><?= esc(lang('DFMS.milk.not_recorded')) ?></span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr class="table-light">
                            <th colspan="4" class="text-end"><?= esc(lang('DFMS.milk.total_litres')) ?></th>
                            <th class="text-end"><span id="milk-total">0.00</span> L</th>
                            <th colspan="2" class="text-body-secondary small fw-normal"><?= esc(lang('DFMS.milk.animals_milked')) ?>: <span id="milk-count">0</span></th>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <div class="card-body border-top d-flex flex-wrap gap-2 align-items-center">
                <button class="btn btn-primary" type="submit"><i class="bi bi-check2-all me-1" aria-hidden="true"></i><?= esc(lang('DFMS.milk.save_production')) ?></button>
                <span class="small text-body-secondary"><?= esc(lang('DFMS.milk.entry_hint', [(string) $maxLitre])) ?></span>
            </div>
        <?php endif; ?>
    </div>
</form>
<script src="<?= base_url('assets/js/modules/milk.js') ?>" defer></script>
