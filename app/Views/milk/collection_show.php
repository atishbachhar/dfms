<?php
/**
 * @var array<string, mixed> $header
 * @var list<array<string, mixed>> $items
 * @var list<array<string, mixed>> $tests
 * @var list<array<string, mixed>> $rejections
 * @var list<array<string, mixed>> $available
 * @var array<string, float|null> $rules
 * @var array<string, mixed>|null $latest
 * @var string $allocated
 * @var bool $isDraft
 * @var bool $canEdit
 * @var bool $canTest
 * @var bool $canClose
 */
$id        = (int) $header['id'];
$measured  = (float) $header['total_quantity_litre'];
$alloc     = (float) $allocated;
$variance  = $measured > 0 ? $measured - $alloc : null;
$varPct    = ($variance !== null && $alloc > 0) ? abs($variance) * 100 / $alloc : null;
$varOk     = $varPct === null || $rules['allocation_tolerance_percent'] === null || $varPct <= $rules['allocation_tolerance_percent'];
$base      = site_url('milk/collections/' . $id);
$fmtRule   = static fn ($v): string => $v === null ? '—' : rtrim(rtrim(number_format((float) $v, 3), '0'), '.');
?>
<?= view('components/form_errors') ?>

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3">
        <div class="card dfms-card h-100"><div class="card-body py-2">
            <div class="small text-body-secondary"><?= esc(lang('DFMS.field.status')) ?></div>
            <div class="fs-5"><?= dfms_status((string) $header['status']) ?></div>
            <div class="small text-body-secondary"><?= esc(lang('DFMS.milk.session_' . $header['session'])) ?> · <?= esc(dfms_date((string) $header['collection_date'])) ?></div>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card dfms-card h-100"><div class="card-body py-2">
            <div class="small text-body-secondary"><?= esc(lang('DFMS.milk.allocation_total')) ?></div>
            <div class="fs-5 fw-semibold"><?= esc(dfms_qty($alloc)) ?> L</div>
            <div class="small text-body-secondary"><?= esc(lang('DFMS.milk.animals_milked')) ?>: <?= count($items) ?></div>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card dfms-card h-100"><div class="card-body py-2">
            <div class="small text-body-secondary"><?= esc(lang('DFMS.milk.measured_volume')) ?></div>
            <div class="fs-5 fw-semibold"><?= $measured > 0 ? esc(dfms_qty($measured)) . ' L' : '<span class="text-body-tertiary">&mdash;</span>' ?></div>
            <div class="small <?= $varOk ? 'text-body-secondary' : 'text-danger fw-semibold' ?>">
                <?= esc(lang('DFMS.milk.variance')) ?>: <?= $variance === null ? '&mdash;' : esc(($variance >= 0 ? '+' : '') . dfms_qty($variance) . ' L' . ($varPct !== null ? ' (' . number_format($varPct, 2) . '%)' : '')) ?>
            </div>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card dfms-card h-100"><div class="card-body py-2">
            <div class="small text-body-secondary"><?= esc(lang('DFMS.milk.quality_result')) ?></div>
            <div class="fs-5">
                <?php if ($latest === null): ?>
                    <span class="text-body-tertiary"><?= esc(lang('DFMS.collection.not_tested')) ?></span>
                <?php else: ?>
                    <span class="badge text-bg-<?= $latest['result'] === 'pass' ? 'success' : 'danger' ?>"><?= esc(lang('DFMS.collection.result_' . $latest['result'])) ?></span>
                <?php endif; ?>
            </div>
            <?php if (! $isDraft): ?>
                <div class="small text-body-secondary"><?= esc(lang('DFMS.milk.accepted')) ?> <?= esc(dfms_qty($header['accepted_quantity_litre'])) ?> · <?= esc(lang('DFMS.milk.rejected')) ?> <?= esc(dfms_qty($header['rejected_quantity_litre'])) ?></div>
            <?php endif; ?>
        </div></div>
    </div>
</div>

<?php if (! $isDraft): ?>
    <div class="alert alert-secondary d-flex align-items-center gap-2"><i class="bi bi-lock" aria-hidden="true"></i><?= esc(lang('DFMS.collection.closed_note')) ?></div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-12 col-xl-7">
        <!-- Allocation -->
        <div class="card dfms-card mb-3">
            <div class="card-header"><h2 class="h6 mb-0"><?= esc(lang('DFMS.milk.allocation_grid')) ?></h2></div>
            <form method="post" action="<?= $base ?>/unallocate" id="unallocate-form" data-confirm="<?= esc(lang('DFMS.collection.confirm_remove'), 'attr') ?>">
                <?= csrf_field() ?>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle dfms-table mb-0">
                        <thead>
                            <tr>
                                <?php if ($isDraft && $canEdit): ?><th class="dfms-col-check"></th><?php endif; ?>
                                <th class="dfms-col-sl"><?= esc(lang('DFMS.list.sl')) ?></th>
                                <th><?= esc(lang('DFMS.field.animal_id')) ?></th>
                                <th class="text-end"><?= esc(lang('DFMS.field.quantity_litre')) ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($items === []): ?>
                                <tr><td colspan="4" class="text-body-tertiary"><?= esc(lang('DFMS.collection.no_items')) ?></td></tr>
                            <?php endif; ?>
                            <?php foreach ($items as $i => $item): ?>
                                <tr>
                                    <?php if ($isDraft && $canEdit): ?>
                                        <td class="dfms-col-check"><input class="form-check-input" type="checkbox" name="item_ids[]" value="<?= (int) $item['id'] ?>" aria-label="<?= esc((string) $item['animal_code'], 'attr') ?>"></td>
                                    <?php endif; ?>
                                    <td class="dfms-col-sl"><?= $i + 1 ?></td>
                                    <td><?= esc((string) $item['animal_code']) ?><?= $item['animal_name'] ? ' <span class="text-body-secondary">· ' . esc((string) $item['animal_name']) . '</span>' : '' ?></td>
                                    <td class="text-end"><?= esc(dfms_qty($item['quantity_litre'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php if ($isDraft && $canEdit && $items !== []): ?>
                    <div class="card-body border-top py-2">
                        <button class="btn btn-sm btn-outline-danger" type="submit"><i class="bi bi-dash-circle me-1" aria-hidden="true"></i><?= esc(lang('DFMS.collection.remove_selected')) ?></button>
                    </div>
                <?php endif; ?>
            </form>

            <?php if ($isDraft && $canEdit && $available !== []): ?>
                <form method="post" action="<?= $base ?>/allocate" class="border-top">
                    <?= csrf_field() ?>
                    <div class="card-body py-2">
                        <div class="small fw-semibold mb-2"><?= esc(lang('DFMS.collection.add_more', [count($available)])) ?></div>
                        <div class="d-flex flex-wrap gap-2 mb-2">
                            <?php foreach ($available as $row): ?>
                                <label class="dfms-chip-check">
                                    <input class="form-check-input me-1" type="checkbox" name="production_ids[]" value="<?= (int) $row['id'] ?>">
                                    <?= esc($row['animal_code'] . ' · ' . dfms_qty($row['quantity_litre']) . ' L') ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <button class="btn btn-sm btn-outline-primary" type="submit"><i class="bi bi-plus-circle me-1" aria-hidden="true"></i><?= esc(lang('DFMS.action.allocate')) ?></button>
                    </div>
                </form>
            <?php endif; ?>
        </div>

        <!-- Quality tests -->
        <div class="card dfms-card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="h6 mb-0"><?= esc(lang('DFMS.milk.quality_title')) ?></h2>
                <span class="small text-body-secondary">
                    <?= esc(lang('DFMS.collection.rules_summary', [
                        $fmtRule($rules['min_fat_percent']), $fmtRule($rules['min_snf_percent']),
                        $fmtRule($rules['min_acidity']), $fmtRule($rules['max_acidity']),
                    ])) ?>
                </span>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle dfms-table mb-0">
                    <thead>
                        <tr>
                            <th><?= esc(lang('DFMS.field.tested_at')) ?></th>
                            <th class="text-end"><?= esc(lang('DFMS.field.fat_percent')) ?></th>
                            <th class="text-end"><?= esc(lang('DFMS.field.snf_percent')) ?></th>
                            <th class="text-end"><?= esc(lang('DFMS.field.temperature_c')) ?></th>
                            <th class="text-end"><?= esc(lang('DFMS.field.acidity')) ?></th>
                            <th><?= esc(lang('DFMS.field.adulteration_status')) ?></th>
                            <th><?= esc(lang('DFMS.field.result')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($tests === []): ?>
                            <tr><td colspan="7" class="text-body-tertiary"><?= esc(lang('DFMS.collection.not_tested')) ?></td></tr>
                        <?php endif; ?>
                        <?php foreach ($tests as $t): ?>
                            <tr>
                                <td><?= esc(dfms_date((string) $t['tested_at'], 'd M Y H:i')) ?><div class="small text-body-secondary"><?= esc((string) ($t['tester'] ?? '')) ?></div></td>
                                <td class="text-end"><?= $t['fat_percent'] !== null ? esc($fmtRule($t['fat_percent'])) : '&mdash;' ?></td>
                                <td class="text-end"><?= $t['snf_percent'] !== null ? esc($fmtRule($t['snf_percent'])) : '&mdash;' ?></td>
                                <td class="text-end"><?= $t['temperature_c'] !== null ? esc($fmtRule($t['temperature_c'])) : '&mdash;' ?></td>
                                <td class="text-end"><?= $t['acidity'] !== null ? esc($fmtRule($t['acidity'])) : '&mdash;' ?></td>
                                <td><?= esc(lang('DFMS.collection.adulteration_' . ($t['adulteration_status'] ?: 'not_tested'))) ?></td>
                                <td><span class="badge text-bg-<?= $t['result'] === 'pass' ? 'success' : 'danger' ?>"><?= esc(lang('DFMS.collection.result_' . $t['result'])) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($isDraft && $canTest): ?>
                <form method="post" action="<?= $base ?>/test" class="card-body border-top" novalidate>
                    <?= csrf_field() ?>
                    <div class="row g-2 align-items-end">
                        <?php foreach (['fat_percent' => '0.01', 'snf_percent' => '0.01', 'temperature_c' => '0.1', 'acidity' => '0.001'] as $field => $step): ?>
                            <div class="col-6 col-md-2">
                                <label class="form-label small mb-1" for="q-<?= $field ?>"><?= esc(lang('DFMS.field.' . $field)) ?></label>
                                <input class="form-control form-control-sm text-end" type="number" step="<?= $step ?>" min="0" id="q-<?= $field ?>" name="<?= $field ?>" value="<?= esc((string) old($field), 'attr') ?>">
                            </div>
                        <?php endforeach; ?>
                        <div class="col-8 col-md-2">
                            <label class="form-label small mb-1" for="q-adult"><?= esc(lang('DFMS.field.adulteration_status')) ?></label>
                            <select class="form-select form-select-sm" id="q-adult" name="adulteration_status">
                                <?php foreach (\App\Services\MilkCollectionService::ADULTERATION as $a): ?>
                                    <option value="<?= $a ?>"<?= (old('adulteration_status') ?? 'negative') === $a ? ' selected' : '' ?>><?= esc(lang('DFMS.collection.adulteration_' . $a)) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-4 col-md-2 d-grid">
                            <button class="btn btn-sm btn-outline-primary" type="submit"><?= esc(lang('DFMS.collection.record_test')) ?></button>
                        </div>
                    </div>
                    <div class="form-text"><?= esc(lang('DFMS.collection.test_hint')) ?></div>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-12 col-xl-5">
        <?php if ($isDraft && $canEdit): ?>
            <div class="card dfms-card mb-3">
                <div class="card-header"><h2 class="h6 mb-0"><?= esc(lang('DFMS.milk.measured_volume')) ?></h2></div>
                <form method="post" action="<?= $base ?>/measure" class="card-body">
                    <?= csrf_field() ?>
                    <div class="input-group">
                        <input class="form-control text-end" type="number" step="0.001" min="0" name="total_quantity_litre" value="<?= $measured > 0 ? esc((string) $header['total_quantity_litre'], 'attr') : '' ?>" placeholder="<?= esc(dfms_qty($alloc), 'attr') ?>" aria-label="<?= esc(lang('DFMS.milk.measured_volume'), 'attr') ?>">
                        <span class="input-group-text">L</span>
                        <button class="btn btn-outline-primary" type="submit"><?= esc(lang('DFMS.action.save')) ?></button>
                    </div>
                    <div class="form-text"><?= esc(lang('DFMS.collection.measure_hint', [$fmtRule($rules['allocation_tolerance_percent'])])) ?></div>
                </form>
            </div>
        <?php endif; ?>

        <?php if ($isDraft && $canClose): ?>
            <div class="card dfms-card mb-3">
                <div class="card-header"><h2 class="h6 mb-0"><?= esc(lang('DFMS.milk.close_batch')) ?></h2></div>
                <form method="post" action="<?= $base ?>/close" class="card-body" id="close-form" data-measured="<?= esc((string) $measured, 'attr') ?>" data-tolerance="<?= esc((string) ($rules['reconcile_tolerance_litre'] ?? 0), 'attr') ?>" data-confirm="<?= esc(lang('DFMS.collection.confirm_close'), 'attr') ?>">
                    <?= csrf_field() ?>
                    <?php $failed = ($latest['result'] ?? null) === 'fail'; ?>
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label small mb-1" for="c-acc"><?= esc(lang('DFMS.milk.accepted')) ?> (L)</label>
                            <input class="form-control text-end" type="number" step="0.001" min="0" id="c-acc" name="accepted_quantity_litre" value="<?= esc((string) (old('accepted_quantity_litre') ?? ($failed ? '0' : ($measured > 0 ? $header['total_quantity_litre'] : ''))), 'attr') ?>">
                        </div>
                        <div class="col-6">
                            <label class="form-label small mb-1" for="c-rej"><?= esc(lang('DFMS.milk.rejected')) ?> (L)</label>
                            <input class="form-control text-end" type="number" step="0.001" min="0" id="c-rej" name="rejected_quantity_litre" value="<?= esc((string) (old('rejected_quantity_litre') ?? ($failed && $measured > 0 ? $header['total_quantity_litre'] : '0')), 'attr') ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label small mb-1" for="c-reason"><?= esc(lang('DFMS.milk.reject_reason')) ?></label>
                            <input class="form-control" type="text" maxlength="255" id="c-reason" name="reason" value="<?= esc((string) (old('reason') ?? ''), 'attr') ?>">
                        </div>
                    </div>
                    <div class="small mt-2" data-reconcile></div>
                    <div class="form-text"><?= esc(lang('DFMS.milk.reconcile_note')) ?> <?= esc(lang('DFMS.collection.tolerance', [$fmtRule($rules['reconcile_tolerance_litre'])])) ?></div>
                    <button class="btn btn-primary mt-3" type="submit"><i class="bi bi-lock me-1" aria-hidden="true"></i><?= esc(lang('DFMS.milk.close_batch')) ?></button>
                </form>
            </div>
        <?php endif; ?>

        <?php if ($rejections !== []): ?>
            <div class="card dfms-card mb-3">
                <div class="card-header"><h2 class="h6 mb-0"><?= esc(lang('DFMS.milk.rejections_title')) ?></h2></div>
                <ul class="list-group list-group-flush">
                    <?php foreach ($rejections as $r): ?>
                        <li class="list-group-item d-flex justify-content-between">
                            <span><?= esc((string) $r['reason']) ?><br><span class="small text-body-secondary"><?= esc(dfms_date((string) $r['rejected_at'], 'd M Y H:i')) ?></span></span>
                            <strong><?= esc(dfms_qty($r['quantity_litre'])) ?> L</strong>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="d-flex gap-2">
            <a class="btn btn-outline-secondary" href="<?= site_url('milk/collections') ?>"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i><?= esc(lang('DFMS.action.back')) ?></a>
            <?php if ($isDraft && $canEdit): ?>
                <form method="post" action="<?= $base ?>/discard" data-confirm="<?= esc(lang('DFMS.collection.confirm_discard'), 'attr') ?>">
                    <?= csrf_field() ?>
                    <button class="btn btn-outline-danger" type="submit"><i class="bi bi-trash me-1" aria-hidden="true"></i><?= esc(lang('DFMS.collection.discard')) ?></button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>
<script src="<?= base_url('assets/js/modules/milk.js') ?>" defer></script>
