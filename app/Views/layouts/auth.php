<?php
$locale = (string) ($locale ?? 'en');
if (! \Config\Regional::isLanguage($locale)) {
    $locale = 'en';
}

$flash = [];
if (isset($alert) && is_array($alert)) {
    $flash[] = ['type' => (string) ($alert['type'] ?? 'info'), 'message' => (string) ($alert['message'] ?? '')];
}

if (function_exists('session')) {
    $session = session();
    foreach (['success', 'error', 'warning', 'info'] as $type) {
        $value = $session->getFlashdata($type);
        if ($value !== null && $value !== '') {
            $flash[] = ['type' => $type === 'error' ? 'danger' : $type, 'message' => (string) $value];
        }
    }
}

$errors = function_exists('session') ? (session()->getFlashdata('errors') ?? []) : [];
?>
<!DOCTYPE html>
<html lang="<?= esc($locale, 'attr') ?>" dir="<?= esc(\Config\Regional::direction($locale), 'attr') ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?= esc(lang('DFMS.app.tagline'), 'attr') ?>">
    <meta name="theme-color" content="#166534">
    <meta name="csrf-token" content="<?= function_exists('csrf_hash') ? esc(csrf_hash(), 'attr') : '' ?>">
    <title><?= esc((string) ($title ?? lang('DFMS.app.name'))) ?> &middot; <?= esc(lang('DFMS.app.short_name')) ?></title>
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap<?= \Config\Regional::direction($locale) === 'rtl' ? '.rtl' : '' ?>.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= base_url('assets/css/app.css') ?>" rel="stylesheet">
</head>
<body class="dfms-auth-body" data-base-url="<?= esc(base_url(), 'attr') ?>">
<main class="dfms-auth-shell">
    <div class="dfms-auth-topbar dropdown">
        <button class="btn btn-sm dfms-auth-lang dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
            <i class="bi bi-translate me-1" aria-hidden="true"></i><?= esc(strtoupper($locale)) ?>
        </button>
        <ul class="dropdown-menu dropdown-menu-end">
            <?php foreach (\Config\Regional::LANGUAGES as $code => [$label]): ?>
                <li><a class="dropdown-item<?= $locale === $code ? ' active' : '' ?>" href="<?= site_url('language/' . $code) ?>" lang="<?= esc($code, 'attr') ?>"><?= esc($label) ?></a></li>
            <?php endforeach; ?>
        </ul>
    </div>

    <div class="dfms-auth-wrap">
        <a class="dfms-auth-brand" href="<?= site_url('/') ?>">
            <span class="dfms-brand-mark dfms-brand-mark-lg" aria-hidden="true"><i class="bi bi-droplet-fill"></i></span>
            <span>
                <strong><?= esc(lang('DFMS.app.short_name')) ?></strong>
                <small><?= esc(lang('DFMS.app.name')) ?></small>
            </span>
        </a>

        <section class="dfms-auth-panel-inner">
            <?php foreach ($flash as $item): ?>
                <?= view('components/alert', ['type' => $item['type'], 'message' => $item['message'], 'dismissible' => true]) ?>
            <?php endforeach; ?>

            <?php if (is_array($errors) && $errors !== []): ?>
                <div class="alert alert-danger" role="alert">
                    <ul class="mb-0 ps-3">
                        <?php foreach ($errors as $error): ?>
                            <li><?= esc((string) $error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?= isset($view) && is_string($view) ? $view : ($this->renderSection('content')) ?>
        </section>

        <small class="dfms-auth-copy">&copy; <?= esc(date('Y')) ?> <?= esc(lang('DFMS.app.name')) ?></small>
    </div>
    <?= view('components/photo_credit') ?>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= base_url('assets/js/app.js') ?>"></script>
<script>
document.querySelectorAll('[data-dfms-toggle-password]').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var input = document.getElementById(btn.getAttribute('data-dfms-toggle-password'));
        if (!input) { return; }
        var show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.setAttribute('aria-pressed', show ? 'true' : 'false');
        var icon = btn.querySelector('i');
        if (icon) { icon.className = show ? 'bi bi-eye-slash' : 'bi bi-eye'; }
    });
});
document.querySelectorAll('[data-dfms-fill-demo]').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var email = document.getElementById('email');
        var password = document.getElementById('password');
        if (email) { email.value = btn.getAttribute('data-email') || ''; }
        if (password) { password.value = btn.getAttribute('data-password') || ''; password.focus(); }
    });
});
</script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
