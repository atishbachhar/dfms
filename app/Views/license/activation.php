<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#166534">
    <title>Activate DFMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= base_url('assets/css/app.css') ?>" rel="stylesheet">
</head>
<body class="dfms-auth-body">
<main class="dfms-auth-shell">
    <div class="dfms-auth-wrap" style="width: min(520px, 100%)">
        <a class="dfms-auth-brand" href="<?= site_url('login') ?>">
            <span class="dfms-brand-mark dfms-brand-mark-lg" aria-hidden="true"><i class="bi bi-droplet-fill"></i></span>
            <span><strong>DFMS</strong></span>
        </a>

        <section class="dfms-auth-panel-inner">
            <div class="dfms-auth-card">
                <div class="text-center mb-4">
                    <div class="dfms-auth-icon" aria-hidden="true"><i class="bi bi-key"></i></div>
                    <h1 class="h3 mb-1">Activate DFMS</h1>
                    <p class="text-body-secondary mb-0">Enter a valid product license to continue.</p>
                </div>

                <?php if (! empty($error)): ?>
                    <div class="alert alert-danger" role="alert"><?= esc($error) ?></div>
                <?php endif; ?>
                <?php if (! empty($success)): ?>
                    <div class="alert alert-success" role="status"><?= esc($success) ?></div>
                <?php endif; ?>
                <?php if (! empty($status['message'])): ?>
                    <div class="alert alert-warning" role="status"><?= esc($status['message']) ?></div>
                <?php endif; ?>

                <dl class="dfms-license-meta row small mb-4">
                    <dt class="col-5">Status</dt><dd class="col-7"><?= esc((string) ($status['status'] ?? 'Not Activated')) ?></dd>
                    <dt class="col-5">Product</dt><dd class="col-7"><?= esc((string) ($status['product_code'] ?? 'DFMS')) ?></dd>
                    <dt class="col-5">Installation ID</dt><dd class="col-7"><code class="text-break"><?= esc((string) ($status['installation_id'] ?? '')) ?></code></dd>
                    <dt class="col-5">Domain</dt><dd class="col-7 text-break"><?= esc((string) ($status['domain'] ?? '')) ?></dd>
                </dl>

                <form method="post" action="<?= site_url('activate') ?>">
                    <?= csrf_field() ?>
                    <label class="form-label" for="license_key">License key</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-key" aria-hidden="true"></i></span>
                        <input class="form-control" id="license_key" name="license_key" type="text"
                               value="<?= esc(old('license_key'), 'attr') ?>" maxlength="255" autocomplete="off" required autofocus>
                    </div>
                    <button class="btn btn-primary w-100 mt-4" type="submit">
                        <i class="bi bi-patch-check me-1" aria-hidden="true"></i>Activate license
                    </button>
                </form>

                <?php if (! empty($config->supportUrl)): ?>
                    <p class="small text-center mt-4 mb-0"><a href="<?= esc($config->supportUrl, 'attr') ?>" rel="noopener" target="_blank">Contact support</a></p>
                <?php endif; ?>
            </div>
        </section>

        <small class="dfms-auth-copy">&copy; <?= esc(date('Y')) ?> DFMS</small>
    </div>
    <?= view('components/photo_credit') ?>
</main>
</body>
</html>
