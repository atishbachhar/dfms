<?php
$redirectUri = (string) ($redirectUri ?? '');
?>
<div class="dfms-auth-card">
    <div class="text-center mb-4">
        <div class="dfms-auth-icon" aria-hidden="true"><i class="bi bi-shield-lock"></i></div>
        <h1 class="h3 mb-1"><?= esc(lang('DFMS.auth.login_title')) ?></h1>
        <p class="text-body-secondary mb-0"><?= esc(lang('DFMS.auth.login_subtitle')) ?></p>
    </div>

    <form action="<?= site_url('login') ?>" method="post" novalidate>
        <?= csrf_field() ?>
        <?php if ($redirectUri !== ''): ?>
            <input type="hidden" name="redirect_uri" value="<?= esc($redirectUri, 'attr') ?>">
        <?php endif; ?>

        <div class="mb-3">
            <label class="form-label" for="email"><?= esc(lang('DFMS.auth.email')) ?></label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-envelope" aria-hidden="true"></i></span>
                <input class="form-control" id="email" name="email" type="email" value="<?= esc(old('email'), 'attr') ?>" placeholder="name@example.com" autocomplete="username" required autofocus>
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label" for="password"><?= esc(lang('DFMS.auth.password')) ?></label>
            <?php /* "Forgot password?" link hidden until a /forgot-password route exists. */ ?>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-lock" aria-hidden="true"></i></span>
                <input class="form-control" id="password" name="password" type="password" placeholder="&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;" autocomplete="current-password" required>
                <button class="btn dfms-pw-toggle" type="button" data-dfms-toggle-password="password" aria-pressed="false" aria-label="<?= esc(lang('DFMS.auth.password'), 'attr') ?>">
                    <i class="bi bi-eye" aria-hidden="true"></i>
                </button>
            </div>
        </div>

        <div class="form-check mb-4">
            <input class="form-check-input" id="remember" name="remember" type="checkbox" value="1">
            <label class="form-check-label" for="remember"><?= esc(lang('DFMS.auth.remember_me')) ?></label>
        </div>

        <button class="btn btn-primary w-100" type="submit">
            <i class="bi bi-box-arrow-in-right me-1" aria-hidden="true"></i><?= esc(lang('DFMS.auth.sign_in')) ?>
        </button>
    </form>

    <?php if (dfms_registration_enabled()): ?>
        <p class="text-center text-body-secondary mt-4 mb-0">
            <?= esc(lang('DFMS.auth.dont_have_account')) ?>
            <a href="<?= site_url('register') ?>"><?= esc(lang('DFMS.auth.create_account')) ?></a>
        </p>
    <?php endif; ?>

</div>
