<?php
/**
 * @var list<array<string, mixed>> $recipes
 * @var list<array<string, mixed>> $sheds
 * @var list<array<string, mixed>> $plan
 * @var int $recipeId
 * @var int $shedId
 * @var int $headCount
 * @var string|null $planError
 * @var string $date
 * @var bool $canManage
 */
$allSufficient = $plan !== [] && array_filter($plan, static fn (array $p): bool => ! $p['sufficient']) === [];
?>
<div class="card dfms-card">
    <div class="card-body">
        <?php if ($recipes === []): ?>
            <div class="alert alert-info mb-0">
                <?= esc(lang('DFMS.feed.no_recipes')) ?>
                <?php if ($canManage): ?>
                    <a href="<?= site_url('feed/recipes/create') ?>"><?= esc(lang('DFMS.nav.ration_recipes')) ?></a> ·
                    <a href="<?= site_url('feed/recipe-items/create') ?>"><?= esc(lang('DFMS.nav.recipe_items')) ?></a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <form method="get" action="<?= site_url('feed/ration') ?>" class="row g-3 align-items-end">
                <div class="col-12 col-md-4">
                    <label class="form-label" for="recipe_id"><?= esc(lang('DFMS.field.recipe_id')) ?></label>
                    <select class="form-select" id="recipe_id" name="recipe_id" required>
                        <option value=""><?= esc(lang('DFMS.common.select')) ?></option>
                        <?php foreach ($recipes as $r): ?>
                            <option value="<?= (int) $r['id'] ?>"<?= $recipeId === (int) $r['id'] ? ' selected' : '' ?>><?= esc((string) $r['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-3">
                    <label class="form-label" for="shed_id"><?= esc(lang('DFMS.field.shed_id')) ?></label>
                    <select class="form-select" id="shed_id" name="shed_id" required>
                        <option value=""><?= esc(lang('DFMS.common.select')) ?></option>
                        <?php foreach ($sheds as $s): ?>
                            <option value="<?= (int) $s['id'] ?>"<?= $shedId === (int) $s['id'] ? ' selected' : '' ?>><?= esc($s['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label" for="head_count"><?= esc(lang('DFMS.feed.head_count')) ?></label>
                    <input class="form-control text-end" type="number" min="1" step="1" id="head_count" name="head_count" value="<?= $headCount > 0 ? $headCount : '' ?>" placeholder="<?= esc(lang('DFMS.feed.from_shed'), 'attr') ?>">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label" for="date"><?= esc(lang('DFMS.field.consumption_date')) ?></label>
                    <input class="form-control" type="date" id="date" name="date" max="<?= date('Y-m-d') ?>" value="<?= esc($date, 'attr') ?>">
                </div>
                <div class="col-12 col-md-1">
                    <button class="btn btn-outline-primary w-100" type="submit"><?= esc(lang('DFMS.feed.preview')) ?></button>
                </div>
            </form>
            <div class="form-text"><?= esc(lang('DFMS.feed.head_count_hint')) ?></div>

            <?php if ($planError !== null): ?>
                <div class="alert alert-warning mt-3 mb-0"><?= esc($planError) ?></div>
            <?php elseif ($plan !== []): ?>
                <div class="table-responsive mt-3">
                    <table class="table table-sm align-middle">
                        <thead>
                            <tr>
                                <th><?= esc(lang('DFMS.field.feed_product_id')) ?></th>
                                <th class="text-end"><?= esc(lang('DFMS.field.quantity_per_animal')) ?></th>
                                <th class="text-end"><?= esc(lang('DFMS.feed.total_needed')) ?></th>
                                <th class="text-end"><?= esc(lang('DFMS.feed.in_stock')) ?></th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($plan as $p): ?>
                                <tr<?= $p['sufficient'] ? '' : ' class="table-danger"' ?>>
                                    <td><?= esc($p['name']) ?> <span class="small text-body-secondary"><?= esc($p['sku']) ?></span></td>
                                    <td class="text-end"><?= esc(dfms_qty($p['per_animal'])) ?> <?= esc($p['unit']) ?></td>
                                    <td class="text-end fw-semibold"><?= esc(dfms_qty($p['quantity'])) ?> <?= esc($p['unit']) ?></td>
                                    <td class="text-end"><?= esc(dfms_qty($p['available'])) ?></td>
                                    <td><?= $p['sufficient'] ? '' : '<span class="badge text-bg-danger">' . esc(lang('DFMS.feed.short')) . '</span>' ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <form action="<?= site_url('feed/ration') ?>" method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="recipe_id" value="<?= $recipeId ?>">
                    <input type="hidden" name="shed_id" value="<?= $shedId ?>">
                    <input type="hidden" name="head_count" value="<?= $headCount ?>">
                    <input type="hidden" name="date" value="<?= esc($date, 'attr') ?>">
                    <button class="btn btn-primary" type="submit"<?= $allSufficient ? '' : ' disabled' ?>>
                        <i class="bi bi-check2 me-1" aria-hidden="true"></i><?= esc(lang('DFMS.feed.post_ration', [$headCount])) ?>
                    </button>
                    <?php if (! $allSufficient): ?><span class="text-danger small ms-2"><?= esc(lang('DFMS.feed.not_enough_stock')) ?></span><?php endif; ?>
                </form>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
