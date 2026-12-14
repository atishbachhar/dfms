<div class="dfms-auth-card">
    <div class="text-center mb-4">
        <div class="dfms-auth-icon" aria-hidden="true"><i class="bi bi-person-plus"></i></div>
        <h1 class="h3 mb-1"><?= esc(lang('DFMS.auth.register_title')) ?></h1>
        <p class="text-body-secondary mb-0"><?= esc(lang('DFMS.auth.register_subtitle')) ?></p>
    </div>

    <form action="<?= site_url('register') ?>" method="post" novalidate>
        <?= csrf_field() ?>

        <div class="mb-3">
            <label class="form-label" for="name"><?= esc(lang('DFMS.auth.name')) ?></label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-person" aria-hidden="true"></i></span>
                <input class="form-control" id="name" name="name" type="text" value="<?= esc(old('name'), 'attr') ?>" autocomplete="name" required autofocus>
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label" for="email"><?= esc(lang('DFMS.auth.email')) ?></label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-envelope" aria-hidden="true"></i></span>
                <input class="form-control" id="email" name="email" type="email" value="<?= esc(old('email'), 'attr') ?>" placeholder="name@example.com" autocomplete="email" required>
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label" for="phone"><?= esc(lang('DFMS.auth.phone')) ?></label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-telephone" aria-hidden="true"></i></span>
                <input class="form-control" id="phone" name="phone" type="tel" value="<?= esc(old('phone'), 'attr') ?>" autocomplete="tel">
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label" for="password"><?= esc(lang('DFMS.auth.password')) ?></label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-lock" aria-hidden="true"></i></span>
                <input class="form-control" id="password" name="password" type="password" autocomplete="new-password" aria-describedby="password-hint" required>
                <button class="btn dfms-pw-toggle" type="button" data-dfms-toggle-password="password" aria-pressed="false" aria-label="<?= esc(lang('DFMS.auth.password'), 'attr') ?>">
                    <i class="bi bi-eye" aria-hidden="true"></i>
                </button>
            </div>
            <div class="form-text" id="password-hint"><?= esc(lang('DFMS.auth.password_hint')) ?></div>
        </div>

        <div class="mb-3">
            <label class="form-label" for="password_confirm"><?= esc(lang('DFMS.auth.confirm_password')) ?></label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-lock-fill" aria-hidden="true"></i></span>
                <input class="form-control" id="password_confirm" name="password_confirm" type="password" autocomplete="new-password" required>
                <button class="btn dfms-pw-toggle" type="button" data-dfms-toggle-password="password_confirm" aria-pressed="false" aria-label="<?= esc(lang('DFMS.auth.confirm_password'), 'attr') ?>">
                    <i class="bi bi-eye" aria-hidden="true"></i>
                </button>
            </div>
        </div>

        <div class="form-check mb-4">
            <input class="form-check-input" id="terms" name="terms" type="checkbox" value="1" required>
            <label class="form-check-label" for="terms"><?= esc(lang('DFMS.auth.agree_terms')) ?></label>
        </div>

        <button class="btn btn-primary w-100" type="submit">
            <i class="bi bi-person-plus me-1" aria-hidden="true"></i><?= esc(lang('DFMS.auth.create_account')) ?>
        </button>
    </form>

    <p class="text-center text-body-secondary mt-4 mb-0">
        <?= esc(lang('DFMS.auth.already_have_account')) ?>
        <a href="<?= site_url('login') ?>"><?= esc(lang('DFMS.auth.sign_in')) ?></a>
    </p>
</div>
