<?php
$user = is_array($user ?? null) ? $user : [];
$errors = function_exists('session') ? (session()->getFlashdata('errors') ?? []) : [];
?>
<div class="row g-3">
    <div class="col-12 col-xl-7">
        <div class="card dfms-card">
            <div class="card-header"><h2 class="h6 mb-0"><?= esc(lang('DFMS.component.profile')) ?></h2></div>
            <div class="card-body">
                <form action="<?= site_url('profile') ?>" method="post" novalidate>
                    <?= csrf_field() ?>
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="name"><?= esc(lang('DFMS.auth.name')) ?></label>
                            <input class="form-control" id="name" name="name" type="text" value="<?= esc((string) (old('name') ?: ($user['name'] ?? '')), 'attr') ?>" required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="email"><?= esc(lang('DFMS.auth.email')) ?></label>
                            <input class="form-control" id="email" name="email" type="email" value="<?= esc((string) (old('email') ?: ($user['email'] ?? '')), 'attr') ?>" required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="phone"><?= esc(lang('DFMS.auth.phone')) ?></label>
                            <input class="form-control" id="phone" name="phone" type="tel" value="<?= esc((string) (old('phone') ?: ($user['phone'] ?? '')), 'attr') ?>">
                        </div>
                    </div>
                    <div class="mt-4">
                        <button class="btn btn-primary" type="submit"><?= esc(lang('DFMS.action.save')) ?></button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-5">
        <div class="card dfms-card">
            <div class="card-header"><h2 class="h6 mb-0"><?= esc(lang('DFMS.auth.password')) ?></h2></div>
            <div class="card-body">
                <form action="<?= site_url('profile/password') ?>" method="post" novalidate>
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label" for="current_password"><?= esc(lang('DFMS.auth.password')) ?></label>
                        <input class="form-control" id="current_password" name="current_password" type="password" autocomplete="current-password" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password"><?= esc(lang('DFMS.auth.password')) ?></label>
                        <input class="form-control" id="password" name="password" type="password" autocomplete="new-password" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password_confirm"><?= esc(lang('DFMS.auth.confirm_password')) ?></label>
                        <input class="form-control" id="password_confirm" name="password_confirm" type="password" autocomplete="new-password" required>
                    </div>
                    <button class="btn btn-outline-primary" type="submit"><?= esc(lang('DFMS.action.update')) ?></button>
                </form>
            </div>
        </div>
    </div>
</div>
