<?php
/**
 * @var string $basePath
 * @var bool $isEdit
 * @var array<string, mixed> $config
 * @var list<array<string, mixed>> $fields
 * @var array<string, mixed>|null $row
 */
$fields   = is_array($fields ?? null) ? $fields : [];
$isEdit   = (bool) ($isEdit ?? false);
$basePath = trim((string) ($basePath ?? ''), '/');
$errors   = function_exists('session') ? (session()->getFlashdata('errors') ?? []) : [];
$errors   = is_array($errors) ? $errors : [];
$action   = $isEdit
    ? site_url($basePath . '/' . (int) ($row['id'] ?? 0))
    : site_url($basePath);
?>
<div class="card dfms-card">
    <div class="card-body">
        <?php if ($errors !== []): ?>
            <div class="alert alert-danger" role="alert">
                <strong><?= esc(lang('DFMS.common.error')) ?></strong>
                <ul class="mb-0 mt-1 ps-3">
                    <?php foreach ($errors as $error): ?><li><?= esc((string) $error) ?></li><?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form action="<?= esc($action, 'attr') ?>" method="post" enctype="multipart/form-data" novalidate>
            <?= csrf_field() ?>

            <div class="row g-3">
                <?php foreach ($fields as $field): ?>
                    <?php
                    $name     = (string) $field['name'];
                    $type     = (string) ($field['type'] ?? 'text');
                    $value    = $field['value'] ?? '';
                    $required = (bool) ($field['required'] ?? false);
                    $options  = is_array($field['options'] ?? null) ? $field['options'] : [];
                    $id       = 'field-' . preg_replace('/[^a-z0-9_]/i', '-', $name);
                    $col      = in_array($type, ['textarea', 'json'], true) ? 'col-12' : 'col-12 col-md-6 col-xl-4';
                    $hasError = array_key_exists($name, $errors);

                    if ($type === 'datetime-local' && is_string($value) && $value !== '') {
                        $value = date('Y-m-d\TH:i', strtotime($value));
                    }
                    ?>
                    <div class="<?= esc($col, 'attr') ?>">
                        <label class="form-label" for="<?= esc($id, 'attr') ?>">
                            <?= esc((string) $field['label']) ?><?= $required ? ' <span class="text-danger" aria-hidden="true">*</span>' : '' ?>
                        </label>

                        <?php if ($type === 'textarea' || $type === 'json'): ?>
                            <textarea class="form-control<?= $hasError ? ' is-invalid' : '' ?>" id="<?= esc($id, 'attr') ?>" name="<?= esc($name, 'attr') ?>" rows="<?= $type === 'json' ? 5 : 3 ?>"<?= $required ? ' required' : '' ?>><?= esc((string) $value) ?></textarea>
                        <?php elseif ($type === 'select'): ?>
                            <?php if ($options !== []): ?>
                                <select class="form-select<?= $hasError ? ' is-invalid' : '' ?>" id="<?= esc($id, 'attr') ?>" name="<?= esc($name, 'attr') ?>"<?= $required ? ' required' : '' ?>>
                                    <option value=""><?= esc(lang('DFMS.common.select')) ?></option>
                                    <?php foreach ($options as $optionValue => $optionLabel): ?>
                                        <option value="<?= esc((string) $optionValue, 'attr') ?>"<?= (string) $optionValue === (string) $value ? ' selected' : '' ?>><?= esc((string) $optionLabel) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            <?php else: ?>
                                <input class="form-control<?= $hasError ? ' is-invalid' : '' ?>" id="<?= esc($id, 'attr') ?>" name="<?= esc($name, 'attr') ?>" type="text" value="<?= esc((string) $value, 'attr') ?>"<?= $required ? ' required' : '' ?>>
                            <?php endif; ?>
                        <?php elseif ($type === 'checkbox'): ?>
                            <div class="form-check form-switch mt-2">
                                <input class="form-check-input" id="<?= esc($id, 'attr') ?>" name="<?= esc($name, 'attr') ?>" type="checkbox" value="1"<?= (int) $value === 1 ? ' checked' : '' ?>>
                                <label class="form-check-label" for="<?= esc($id, 'attr') ?>"><?= esc((string) $field['label']) ?></label>
                            </div>
                        <?php elseif ($type === 'date' || $type === 'datetime-local' || $type === 'time'): ?>
                            <input class="form-control<?= $hasError ? ' is-invalid' : '' ?>" id="<?= esc($id, 'attr') ?>" name="<?= esc($name, 'attr') ?>" type="<?= esc($type, 'attr') ?>" value="<?= esc((string) $value, 'attr') ?>"<?= $required ? ' required' : '' ?>>
                        <?php elseif ($type === 'number'): ?>
                            <input class="form-control<?= $hasError ? ' is-invalid' : '' ?>" id="<?= esc($id, 'attr') ?>" name="<?= esc($name, 'attr') ?>" type="number" step="any" value="<?= esc((string) $value, 'attr') ?>"<?= $required ? ' required' : '' ?>>
                        <?php elseif ($type === 'email'): ?>
                            <input class="form-control<?= $hasError ? ' is-invalid' : '' ?>" id="<?= esc($id, 'attr') ?>" name="<?= esc($name, 'attr') ?>" type="email" value="<?= esc((string) $value, 'attr') ?>"<?= $required ? ' required' : '' ?>>
                        <?php else: ?>
                            <input class="form-control<?= $hasError ? ' is-invalid' : '' ?>" id="<?= esc($id, 'attr') ?>" name="<?= esc($name, 'attr') ?>" type="text" value="<?= esc((string) $value, 'attr') ?>"<?= $required ? ' required' : '' ?>>
                        <?php endif; ?>

                        <?php if ($hasError): ?><div class="invalid-feedback d-block"><?= esc((string) $errors[$name]) ?></div><?php endif; ?>
                        <?php if (! empty($field['help'])): ?><div class="form-text"><?= esc((string) $field['help']) ?></div><?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="dfms-form-actions mt-4">
                <button class="btn btn-primary" type="submit">
                    <i class="bi bi-check2 me-1" aria-hidden="true"></i><?= esc($isEdit ? lang('DFMS.action.update') : lang('DFMS.action.save')) ?>
                </button>
                <a class="btn btn-outline-secondary" href="<?= site_url($basePath) ?>"><?= esc(lang('DFMS.action.cancel')) ?></a>
            </div>
        </form>
    </div>
</div>
