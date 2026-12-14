<?php
/**
 * DFMS main admin layout.
 *
 * Supported data:
 * - $title / $pageTitle : page heading
 * - $breadcrumb         : array of ['label' => ..., 'url' => ...]
 * - $content            : rendered HTML (optional)
 * - $view               : view name to render (optional)
 * - $pageActions        : HTML or array of action definitions
 * - $scripts            : inline script HTML appended after app scripts
 * - $farms, $activeFarm, $currentUser, $notifications, $notificationCount, $locale
 *
 * Child views may also use $this->extend('layouts/main') with the sections
 * title, breadcrumb, pageActions, content and scripts.
 */

if (! function_exists('dfms_can')) {
    /**
     * Fallback permission helper until the real authorization helper lands.
     * Navigation stays usable instead of fataling when the helper is absent.
     */
    function dfms_can(string $permission): bool
    {
        return true;
    }
}

$dfmsCanAny = static function (array $permissions): bool {
    if ($permissions === []) {
        return true;
    }

    foreach ($permissions as $permission) {
        if (dfms_can($permission)) {
            return true;
        }
    }

    return false;
};

$dfmsRead = static function ($value, string $key, $default = null) {
    if (is_array($value)) {
        return $value[$key] ?? $default;
    }

    if (is_object($value)) {
        return $value->{$key} ?? $default;
    }

    return $default;
};

$dfmsLocale = $locale ?? 'en';
if (! \Config\Regional::isLanguage($dfmsLocale)) {
    $dfmsLocale = 'en';
}

$dfmsCurrentPath = trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
$dfmsBasePath    = trim((string) parse_url(base_url('/'), PHP_URL_PATH), '/');
if ($dfmsBasePath !== '' && str_starts_with($dfmsCurrentPath, $dfmsBasePath)) {
    $dfmsCurrentPath = trim(substr($dfmsCurrentPath, strlen($dfmsBasePath)), '/');
}

$dfmsNav = [
    [
        'label'       => 'nav.dashboard',
        'icon'        => 'bi-speedometer2',
        'permissions' => ['dashboard.view'],
        'children'    => [
            ['label' => 'nav.overview', 'icon' => 'bi-grid-1x2', 'url' => 'dashboard', 'permissions' => ['dashboard.view']],
            ['label' => 'nav.farm_comparison', 'icon' => 'bi-bar-chart-line', 'url' => 'dashboard/farm-comparison', 'permissions' => ['dashboard.view', 'farms.view']],
        ],
    ],
    [
        'label'       => 'nav.livestock',
        'icon'        => 'bi-piggy-bank',
        'permissions' => ['animals.view'],
        'children'    => [
            ['label' => 'nav.animals', 'icon' => 'bi-list-ul', 'url' => 'animals', 'permissions' => ['animals.view']],
            ['label' => 'nav.breeds', 'icon' => 'bi-tags', 'url' => 'breeds', 'permissions' => ['animals.view']],
            ['label' => 'nav.categories', 'icon' => 'bi-collection', 'url' => 'categories', 'permissions' => ['animals.view']],
            ['label' => 'nav.sheds', 'icon' => 'bi-house-door', 'url' => 'sheds', 'permissions' => ['animals.view', 'farms.view']],
            ['label' => 'nav.transfers', 'icon' => 'bi-arrow-left-right', 'url' => 'transfers', 'permissions' => ['animals.transfer', 'animals.view']],
            ['label' => 'nav.weight_records', 'icon' => 'bi-speedometer', 'url' => 'weights', 'permissions' => ['animals.view']],
            ['label' => 'nav.lifecycle_events', 'icon' => 'bi-calendar-event', 'url' => 'events', 'permissions' => ['animals.view']],
        ],
    ],
    [
        'label'       => 'nav.milk',
        'icon'        => 'bi-droplet-half',
        'permissions' => ['milk.view'],
        'children'    => [
            ['label' => 'nav.production_entry', 'icon' => 'bi-pencil-square', 'url' => 'milk/production', 'permissions' => ['milk.create']],
            ['label' => 'nav.production_register', 'icon' => 'bi-journal-text', 'url' => 'milk/production/register', 'permissions' => ['milk.view']],
            ['label' => 'nav.collections', 'icon' => 'bi-box-seam', 'url' => 'milk/collections', 'permissions' => ['milk.view', 'milk.collection.create']],
            ['label' => 'nav.quality_tests', 'icon' => 'bi-clipboard-check', 'url' => 'milk/quality', 'permissions' => ['milk.view', 'milk.quality.create']],
            ['label' => 'nav.rejections', 'icon' => 'bi-x-octagon', 'url' => 'milk/rejections', 'permissions' => ['milk.view']],
        ],
    ],
    [
        'label'       => 'nav.health',
        'icon'        => 'bi-heart-pulse',
        'permissions' => ['health.view'],
        'children'    => [
            ['label' => 'nav.health_records', 'icon' => 'bi-clipboard2-pulse', 'url' => 'health', 'permissions' => ['health.view']],
            ['label' => 'nav.vaccinations', 'icon' => 'bi-capsule', 'url' => 'health/vaccinations', 'permissions' => ['health.view', 'health.vaccination.create']],
            ['label' => 'nav.due_reminders', 'icon' => 'bi-bell', 'url' => 'health/vaccinations/due', 'permissions' => ['health.view']],
            ['label' => 'nav.medicines', 'icon' => 'bi-prescription2', 'url' => 'health/medicines', 'permissions' => ['health.view', 'inventory.view']],
        ],
    ],
    [
        'label'       => 'nav.breeding',
        'icon'        => 'bi-gender-ambiguous',
        'permissions' => ['breeding.view'],
        'children'    => [
            ['label' => 'nav.heat_records', 'icon' => 'bi-thermometer-half', 'url' => 'breeding/heat', 'permissions' => ['breeding.view', 'breeding.create']],
            ['label' => 'nav.insemination', 'icon' => 'bi-eyedropper', 'url' => 'breeding/insemination', 'permissions' => ['breeding.view', 'breeding.create']],
            ['label' => 'nav.pregnancy', 'icon' => 'bi-heart', 'url' => 'breeding/pregnancy', 'permissions' => ['breeding.view', 'breeding.create']],
            ['label' => 'nav.calving', 'icon' => 'bi-egg', 'url' => 'breeding/calving', 'permissions' => ['breeding.view', 'breeding.create']],
        ],
    ],
    [
        'label'       => 'nav.feed',
        'icon'        => 'bi-basket',
        'permissions' => ['feed.view'],
        'children'    => [
            ['label' => 'nav.feed_products', 'icon' => 'bi-bag', 'url' => 'feed/products', 'permissions' => ['feed.view']],
            ['label' => 'nav.feed_issue', 'icon' => 'bi-box-arrow-up', 'url' => 'feed/consumption/create', 'permissions' => ['feed.create']],
            ['label' => 'nav.ration_issue', 'icon' => 'bi-diagram-3', 'url' => 'feed/ration', 'permissions' => ['feed.create']],
            ['label' => 'nav.consumption', 'icon' => 'bi-arrow-down-circle', 'url' => 'feed/consumption', 'permissions' => ['feed.view', 'feed.create']],
            ['label' => 'nav.ration_recipes', 'icon' => 'bi-journal-richtext', 'url' => 'feed/recipes', 'permissions' => ['feed.view', 'feed.manage']],
            ['label' => 'nav.recipe_items', 'icon' => 'bi-list-check', 'url' => 'feed/recipe-items', 'permissions' => ['feed.view', 'feed.manage']],
        ],
    ],
    [
        'label'       => 'nav.inventory_purchase',
        'icon'        => 'bi-boxes',
        'permissions' => ['inventory.view', 'purchase.view'],
        'children'    => [
            ['label' => 'nav.stock_on_hand', 'icon' => 'bi-boxes', 'url' => 'inventory/stock', 'permissions' => ['inventory.view']],
            ['label' => 'nav.issue_stock', 'icon' => 'bi-box-arrow-up', 'url' => 'inventory/issue', 'permissions' => ['inventory.manage']],
            ['label' => 'nav.opening_stock', 'icon' => 'bi-box-arrow-in-down', 'url' => 'inventory/opening', 'permissions' => ['inventory.adjust']],
            ['label' => 'nav.products', 'icon' => 'bi-box', 'url' => 'inventory/products', 'permissions' => ['inventory.view']],
            ['label' => 'nav.stock_ledger', 'icon' => 'bi-journal-bookmark', 'url' => 'inventory/stock-ledger', 'permissions' => ['inventory.view']],
            ['label' => 'nav.batches', 'icon' => 'bi-layers', 'url' => 'inventory/batches', 'permissions' => ['inventory.view']],
            ['label' => 'nav.suppliers', 'icon' => 'bi-truck', 'url' => 'purchases/suppliers', 'permissions' => ['purchase.view']],
            ['label' => 'nav.purchase_orders', 'icon' => 'bi-file-earmark-text', 'url' => 'purchases/orders', 'permissions' => ['purchase.view']],
            ['label' => 'nav.goods_receipts', 'icon' => 'bi-inbox', 'url' => 'purchases/goods-receipts', 'permissions' => ['purchase.view']],
            ['label' => 'nav.supplier_payments', 'icon' => 'bi-cash-coin', 'url' => 'purchases/payments', 'permissions' => ['purchase.view']],
            ['label' => 'nav.payables', 'icon' => 'bi-hourglass-split', 'url' => 'purchases/payables', 'permissions' => ['purchase.view']],
        ],
    ],
    [
        'label'       => 'nav.sales',
        'icon'        => 'bi-receipt',
        'permissions' => ['sales.view'],
        'children'    => [
            ['label' => 'nav.customers', 'icon' => 'bi-people', 'url' => 'sales/customers', 'permissions' => ['sales.view']],
            ['label' => 'nav.milk_products', 'icon' => 'bi-cup-straw', 'url' => 'sales/products', 'permissions' => ['sales.view']],
            ['label' => 'nav.deliveries', 'icon' => 'bi-truck', 'url' => 'sales/deliveries', 'permissions' => ['sales.view', 'sales.delivery.create']],
            ['label' => 'nav.delivery_billing', 'icon' => 'bi-receipt-cutoff', 'url' => 'sales/billing', 'permissions' => ['sales.invoice.create']],
            ['label' => 'nav.invoices', 'icon' => 'bi-file-earmark-ruled', 'url' => 'sales/invoices', 'permissions' => ['sales.view']],
            ['label' => 'nav.receipts', 'icon' => 'bi-cash-coin', 'url' => 'sales/receipts', 'permissions' => ['sales.view', 'sales.payment.create']],
            ['label' => 'nav.routes', 'icon' => 'bi-signpost-split', 'url' => 'sales/routes', 'permissions' => ['sales.view']],
            ['label' => 'nav.route_stops', 'icon' => 'bi-geo-alt', 'url' => 'sales/route-stops', 'permissions' => ['sales.view']],
            ['label' => 'nav.subscriptions', 'icon' => 'bi-arrow-repeat', 'url' => 'sales/subscriptions', 'permissions' => ['sales.view']],
        ],
    ],
    [
        'label'       => 'nav.finance',
        'icon'        => 'bi-calculator',
        'permissions' => ['finance.view'],
        'children'    => [
            ['label' => 'nav.chart_of_accounts', 'icon' => 'bi-diagram-3', 'url' => 'finance/accounts', 'permissions' => ['finance.view']],
            ['label' => 'nav.journals', 'icon' => 'bi-journal-text', 'url' => 'finance/journals', 'permissions' => ['finance.view', 'finance.journal.create']],
            ['label' => 'nav.cash_bank', 'icon' => 'bi-bank', 'url' => 'finance/cash-bank', 'permissions' => ['finance.view']],
            ['label' => 'nav.bank_reconciliation', 'icon' => 'bi-check2-square', 'url' => 'finance/reconciliations', 'permissions' => ['finance.view']],
            ['label' => 'nav.expenses', 'icon' => 'bi-wallet2', 'url' => 'finance/expenses', 'permissions' => ['finance.view']],
            ['label' => 'nav.budgets', 'icon' => 'bi-pie-chart', 'url' => 'finance/budgets', 'permissions' => ['finance.view']],
            ['label' => 'nav.trial_balance', 'icon' => 'bi-list-check', 'url' => 'finance/reports/trial-balance', 'permissions' => ['finance.report.view', 'finance.view']],
            ['label' => 'nav.profit_loss', 'icon' => 'bi-graph-up-arrow', 'url' => 'finance/reports/profit-loss', 'permissions' => ['finance.report.view', 'finance.view']],
            ['label' => 'nav.balance_sheet', 'icon' => 'bi-file-bar-graph', 'url' => 'finance/reports/balance-sheet', 'permissions' => ['finance.report.view', 'finance.view']],
        ],
    ],
    [
        'label'       => 'nav.employees',
        'icon'        => 'bi-person-badge',
        'permissions' => ['employees.view'],
        'children'    => [
            ['label' => 'nav.employees', 'icon' => 'bi-people', 'url' => 'employees', 'permissions' => ['employees.view']],
            ['label' => 'nav.attendance', 'icon' => 'bi-calendar-check', 'url' => 'employees/attendance', 'permissions' => ['employees.view', 'attendance.manage']],
            ['label' => 'nav.payroll', 'icon' => 'bi-cash-stack', 'url' => 'employees/payroll', 'permissions' => ['employees.view', 'payroll.process']],
        ],
    ],
    [
        'label'       => 'nav.iot',
        'icon'        => 'bi-broadcast',
        'permissions' => ['iot.view'],
        'children'    => [
            ['label' => 'nav.devices', 'icon' => 'bi-cpu', 'url' => 'iot/devices', 'permissions' => ['iot.view']],
            ['label' => 'nav.live_readings', 'icon' => 'bi-activity', 'url' => 'iot/readings', 'permissions' => ['iot.view']],
            ['label' => 'nav.alerts', 'icon' => 'bi-exclamation-triangle', 'url' => 'iot/alerts', 'permissions' => ['iot.view']],
        ],
    ],
    [
        'label'       => 'nav.reports',
        'icon'        => 'bi-file-earmark-bar-graph',
        'permissions' => ['reports.milk.view', 'reports.livestock.view', 'reports.health.view', 'reports.inventory.view', 'reports.finance.view'],
        'children'    => [
            ['label' => 'nav.report_milk', 'icon' => 'bi-droplet', 'url' => 'reports/milk', 'permissions' => ['reports.milk.view']],
            ['label' => 'nav.report_livestock', 'icon' => 'bi-piggy-bank', 'url' => 'reports/livestock', 'permissions' => ['reports.livestock.view']],
            ['label' => 'nav.report_health', 'icon' => 'bi-heart-pulse', 'url' => 'reports/health', 'permissions' => ['reports.health.view']],
            ['label' => 'nav.report_feed', 'icon' => 'bi-basket', 'url' => 'reports/feed', 'permissions' => ['reports.inventory.view']],
            ['label' => 'nav.report_inventory', 'icon' => 'bi-boxes', 'url' => 'reports/inventory', 'permissions' => ['reports.inventory.view']],
            ['label' => 'nav.report_sales', 'icon' => 'bi-receipt', 'url' => 'reports/sales', 'permissions' => ['reports.finance.view', 'sales.view']],
            ['label' => 'nav.report_finance', 'icon' => 'bi-cash-coin', 'url' => 'reports/finance', 'permissions' => ['reports.finance.view']],
            ['label' => 'nav.report_payroll', 'icon' => 'bi-person-badge', 'url' => 'reports/payroll', 'permissions' => ['payroll.process', 'reports.finance.view']],
        ],
    ],
    [
        'label'       => 'nav.administration',
        'icon'        => 'bi-gear',
        'permissions' => ['users.view', 'roles.view', 'farms.view', 'settings.view', 'audit.view'],
        'children'    => [
            ['label' => 'nav.users', 'icon' => 'bi-person-gear', 'url' => 'admin/users', 'permissions' => ['users.view']],
            ['label' => 'nav.roles_permissions', 'icon' => 'bi-shield-lock', 'url' => 'admin/roles', 'permissions' => ['roles.view']],
            ['label' => 'nav.farms', 'icon' => 'bi-buildings', 'url' => 'admin/farms', 'permissions' => ['farms.view']],
            ['label' => 'nav.settings', 'icon' => 'bi-sliders', 'url' => 'settings', 'permissions' => ['settings.view']],
            ['label' => 'nav.backups', 'icon' => 'bi-database-down', 'url' => 'admin/backups', 'permissions' => ['settings.manage']],
            ['label' => 'nav.audit_logs', 'icon' => 'bi-clock-history', 'url' => 'admin/audit-logs', 'permissions' => ['audit.view']],
        ],
    ],
];

$dfmsTitle = $title ?? ($pageTitle ?? '');
if (is_string($dfmsTitle) && trim($dfmsTitle) === '') {
    $dfmsTitle = $this->renderSection('title');
}
$dfmsTitle = is_string($dfmsTitle) ? trim($dfmsTitle) : '';
if ($dfmsTitle === '') {
    $dfmsTitle = lang('DFMS.app.name');
}

$dfmsFarms = is_array($farms ?? null) ? $farms : [];
$dfmsActiveFarmId = (string) ($dfmsRead($activeFarm ?? null, 'id', '') ?? '');
$dfmsActiveFarmName = (string) ($dfmsRead($activeFarm ?? null, 'name', '') ?? '');

$dfmsUser = is_array($currentUser ?? null) || is_object($currentUser ?? null) ? $currentUser : [];
$dfmsUserName = (string) ($dfmsRead($dfmsUser, 'name', lang('DFMS.component.profile')) ?? '');
$dfmsUserEmail = (string) ($dfmsRead($dfmsUser, 'email', '') ?? '');
$dfmsInitials = static function (string $name): string {
    $parts = preg_split('/\s+/u', trim($name)) ?: [];
    $first = $parts[0] ?? '?';
    $last  = count($parts) > 1 ? (string) end($parts) : '';
    $pick  = static function (string $value): string {
        return function_exists('mb_substr') ? mb_substr($value, 0, 1, 'UTF-8') : substr($value, 0, 1);
    };

    return strtoupper($pick($first) . $pick($last));
};

$dfmsNotifications = is_array($notifications ?? null) ? $notifications : [];
$dfmsNotificationCount = (int) ($notificationCount ?? count($dfmsNotifications));

$dfmsRenderActions = static function ($actions): string {
    if (is_string($actions)) {
        return $actions;
    }

    if (! is_array($actions)) {
        return '';
    }

    $html = '';
    foreach ($actions as $action) {
        if (! is_array($action)) {
            continue;
        }
        $label = (string) ($action['label'] ?? '');
        $url   = (string) ($action['url'] ?? '#');
        $class = (string) ($action['class'] ?? 'btn btn-primary');
        $icon  = (string) ($action['icon'] ?? '');
        $html .= '<a class="' . esc($class, 'attr') . '" href="' . esc($url, 'attr') . '">';
        if ($icon !== '') {
            $html .= '<i class="bi ' . esc($icon, 'attr') . ' me-1" aria-hidden="true"></i>';
        }
        $html .= esc($label) . '</a> ';
    }

    return $html;
};

$dfmsActionHtml = '';
if (isset($pageActions)) {
    $dfmsActionHtml = $dfmsRenderActions($pageActions);
}
if (trim($dfmsActionHtml) === '') {
    $dfmsActionHtml = $this->renderSection('pageActions');
}

$dfmsContentHtml = '';
if (isset($content) && is_string($content) && $content !== '') {
    $dfmsContentHtml = $content;
} elseif (isset($view) && is_string($view) && $view !== '') {
    $dfmsContentHtml = $this->include($view);
} else {
    $dfmsContentHtml = $this->renderSection('content');
}

$dfmsBreadcrumbHtml = '';
if (isset($breadcrumb) && is_array($breadcrumb) && $breadcrumb !== []) {
    $dfmsBreadcrumbHtml = view('components/breadcrumb', [
        'items' => $breadcrumb,
    ]);
} else {
    $dfmsBreadcrumbHtml = $this->renderSection('breadcrumb');
}

if (trim($dfmsBreadcrumbHtml) === '') {
    $dfmsBreadcrumbHtml = view('components/breadcrumb', [
        'items' => [
            ['label' => lang('DFMS.nav.dashboard'), 'url' => site_url('dashboard')],
            ['label' => $dfmsTitle],
        ],
    ]);
}

$dfmsFlash = [];
if (function_exists('session')) {
    $session = session();
    foreach (['success', 'error', 'warning', 'info'] as $type) {
        $value = $session->getFlashdata($type);
        if ($value !== null && $value !== '') {
            $dfmsFlash[] = ['type' => $type === 'error' ? 'danger' : $type, 'message' => $value];
        }
    }

    // Message set with dfms_flash(), read by BaseController::render() as $alert.
    $dfmsAlert = is_array($alert ?? null) ? $alert : null;
    if ($dfmsAlert !== null && (string) ($dfmsAlert['message'] ?? '') !== '') {
        $dfmsFlash[] = ['type' => (string) $dfmsAlert['type'], 'message' => (string) $dfmsAlert['message']];
    }
}
?>
<!DOCTYPE html>
<html lang="<?= esc($dfmsLocale, 'attr') ?>" dir="<?= esc(\Config\Regional::direction($dfmsLocale), 'attr') ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?= esc(lang('DFMS.app.tagline'), 'attr') ?>">
    <meta name="theme-color" content="#166534">
    <meta name="csrf-token" content="<?= function_exists('csrf_hash') ? esc(csrf_hash(), 'attr') : '' ?>">
    <meta name="csrf-header" content="X-CSRF-TOKEN">
    <title><?= esc($dfmsTitle) ?> &middot; <?= esc(lang('DFMS.app.short_name')) ?></title>

    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap<?= \Config\Regional::direction($dfmsLocale) === 'rtl' ? '.rtl' : '' ?>.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    <link href="<?= base_url('assets/css/app.css') ?>" rel="stylesheet">
    <?= $this->renderSection('styles') ?>
</head>
<body class="dfms-body" data-base-url="<?= esc(base_url(), 'attr') ?>" data-locale="<?= esc($dfmsLocale, 'attr') ?>">
<a class="dfms-skip-link" href="#dfms-main-content"><?= esc(lang('DFMS.component.skip_to_content')) ?></a>

<div class="dfms-app">
    <aside class="dfms-sidebar d-none d-lg-flex flex-column" id="dfmsSidebar" aria-label="<?= esc(lang('DFMS.component.main_navigation'), 'attr') ?>">
        <?php
        $renderSidebar = static function (string $prefix) use ($dfmsNav, $dfmsCurrentPath, $dfmsCanAny, $dfmsLocale): void {
            $groupIndex = 0;
            ?>
            <div class="dfms-sidebar-brand">
                <a class="dfms-brand" href="<?= site_url('dashboard') ?>">
                    <span class="dfms-brand-mark" aria-hidden="true"><i class="bi bi-droplet-fill"></i></span>
                    <span class="dfms-brand-text">
                        <strong><?= esc(lang('DFMS.app.short_name')) ?></strong>
                        <small><?= esc(lang('DFMS.app.name')) ?></small>
                    </span>
                </a>
                <button class="btn btn-sm btn-icon d-lg-none ms-auto" type="button" data-bs-dismiss="offcanvas" aria-label="<?= esc(lang('DFMS.component.close'), 'attr') ?>">
                    <i class="bi bi-x-lg" aria-hidden="true"></i>
                </button>
            </div>
            <nav class="dfms-sidebar-nav flex-grow-1">
                <?php foreach ($dfmsNav as $group): ?>
                    <?php
                    $visibleChildren = [];
                    foreach ($group['children'] as $child) {
                        if ($dfmsCanAny($child['permissions'] ?? [])) {
                            $visibleChildren[] = $child;
                        }
                    }
                    if ($visibleChildren === [] && ! $dfmsCanAny($group['permissions'] ?? [])) {
                        continue;
                    }

                    $isGroupActive = false;
                    foreach ($visibleChildren as $child) {
                        $candidate = trim((string) ($child['url'] ?? ''), '/');
                        if ($candidate !== '' && ($dfmsCurrentPath === $candidate || str_starts_with($dfmsCurrentPath, $candidate . '/'))) {
                            $isGroupActive = true;
                            break;
                        }
                    }

                    $collapseId = 'dfms-nav-' . $prefix . '-' . $groupIndex;
                    ?>
                    <div class="dfms-nav-group<?= $isGroupActive ? ' is-active' : '' ?>">
                        <button class="dfms-nav-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#<?= esc($collapseId, 'attr') ?>" aria-expanded="<?= $isGroupActive ? 'true' : 'false' ?>" aria-controls="<?= esc($collapseId, 'attr') ?>">
                            <span class="dfms-nav-icon"><i class="bi <?= esc($group['icon'], 'attr') ?>" aria-hidden="true"></i></span>
                            <span class="dfms-nav-label"><?= esc(lang('DFMS.' . $group['label'])) ?></span>
                            <i class="bi bi-chevron-down dfms-nav-chevron" aria-hidden="true"></i>
                        </button>
                        <div class="collapse<?= $isGroupActive ? ' show' : '' ?>" id="<?= esc($collapseId, 'attr') ?>">
                            <ul class="dfms-subnav list-unstyled mb-0">
                                <?php foreach ($visibleChildren as $child): ?>
                                    <?php
                                    $candidate = trim((string) ($child['url'] ?? ''), '/');
                                    $isActive  = $dfmsCurrentPath === $candidate || str_starts_with($dfmsCurrentPath, $candidate . '/');
                                    ?>
                                    <li>
                                        <a class="dfms-subnav-link<?= $isActive ? ' active' : '' ?>" href="<?= site_url($child['url']) ?>"<?= $isActive ? ' aria-current="page"' : '' ?>>
                                            <i class="bi <?= esc($child['icon'] ?? 'bi-circle', 'attr') ?>" aria-hidden="true"></i>
                                            <span><?= esc(lang('DFMS.' . $child['label'])) ?></span>
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                    <?php $groupIndex++; ?>
                <?php endforeach; ?>
            </nav>
            <div class="dfms-sidebar-footer">
                <span class="badge rounded-pill text-bg-light"><?= esc(lang('DFMS.app.version')) ?> <?= esc($dfmsLocale === 'en' ? '1.0.0' : '1.0.0') ?></span>
            </div>
            <?php
        };
        $renderSidebar('desktop');
        ?>
    </aside>

    <div class="offcanvas offcanvas-start dfms-offcanvas" tabindex="-1" id="dfmsMobileSidebar" aria-labelledby="dfmsMobileSidebarLabel">
        <div class="offcanvas-header visually-hidden">
            <h2 class="offcanvas-title" id="dfmsMobileSidebarLabel"><?= esc(lang('DFMS.component.main_navigation')) ?></h2>
        </div>
        <div class="offcanvas-body p-0 d-flex flex-column">
            <?php $renderSidebar('mobile'); ?>
        </div>
    </div>

    <div class="dfms-main">
        <header class="dfms-header">
            <div class="dfms-header-left">
                <button class="btn btn-icon d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#dfmsMobileSidebar" aria-controls="dfmsMobileSidebar" aria-label="<?= esc(lang('DFMS.component.toggle_navigation'), 'attr') ?>">
                    <i class="bi bi-list fs-4" aria-hidden="true"></i>
                </button>
                <button class="btn btn-icon d-none d-lg-inline-flex" type="button" id="dfmsSidebarToggle" aria-controls="dfmsSidebar" aria-expanded="true" aria-label="<?= esc(lang('DFMS.component.toggle_navigation'), 'attr') ?>">
                    <i class="bi bi-layout-sidebar-inset" aria-hidden="true"></i>
                </button>

                <form class="dfms-global-search d-none d-md-flex" role="search" action="<?= site_url('search') ?>" method="get">
                    <label class="visually-hidden" for="dfmsGlobalSearch"><?= esc(lang('DFMS.component.search')) ?></label>
                    <span class="dfms-search-icon" aria-hidden="true"><i class="bi bi-search"></i></span>
                    <input class="form-control" id="dfmsGlobalSearch" type="search" name="q" maxlength="120" autocomplete="off" placeholder="<?= esc(lang('DFMS.common.search_placeholder'), 'attr') ?>">
                </form>
            </div>

            <div class="dfms-header-right">
                <?php if ($dfmsFarms !== []): ?>
                    <form class="dfms-farm-switcher" id="dfmsFarmSwitcher" action="<?= site_url('farms/switch') ?>" method="post" data-farm-switcher>
                        <?php if (function_exists('csrf_field')): ?><?= csrf_field() ?><?php endif; ?>
                        <label class="visually-hidden" for="dfmsFarmSelect"><?= esc(lang('DFMS.component.select_farm')) ?></label>
                        <span class="dfms-farm-icon" aria-hidden="true"><i class="bi bi-buildings"></i></span>
                        <select class="form-select form-select-sm" id="dfmsFarmSelect" name="farm_id" data-farm-select aria-label="<?= esc(lang('DFMS.component.select_farm'), 'attr') ?>">
                            <?php foreach ($dfmsFarms as $farm): ?>
                                <?php
                                $farmId   = (string) ($dfmsRead($farm, 'id', '') ?? '');
                                $farmName = (string) ($dfmsRead($farm, 'name', '') ?? '');
                                $farmCode = (string) ($dfmsRead($farm, 'farm_code', '') ?? '');
                                ?>
                                <option value="<?= esc($farmId, 'attr') ?>"<?= $farmId === $dfmsActiveFarmId ? ' selected' : '' ?>>
                                    <?= esc($farmName) ?><?= $farmCode !== '' ? ' (' . esc($farmCode) . ')' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                <?php else: ?>
                    <span class="dfms-farm-empty d-none d-sm-inline-flex">
                        <i class="bi bi-buildings" aria-hidden="true"></i>
                        <span><?= esc($dfmsActiveFarmName !== '' ? $dfmsActiveFarmName : lang('DFMS.component.select_farm')) ?></span>
                    </span>
                <?php endif; ?>

                <div class="dropdown">
                    <button class="btn btn-icon dfms-language-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="<?= esc(lang('DFMS.component.language'), 'attr') ?>">
                        <i class="bi bi-translate" aria-hidden="true"></i>
                        <span class="d-none d-sm-inline"><?= esc(strtoupper($dfmsLocale)) ?></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><h6 class="dropdown-header"><?= esc(lang('DFMS.component.language')) ?></h6></li>
                        <?php foreach (\Config\Regional::LANGUAGES as $code => [$label]): ?>
                            <li>
                                <a class="dropdown-item<?= $dfmsLocale === $code ? ' active' : '' ?>" href="<?= site_url('language/' . $code) ?>" hreflang="<?= esc($code, 'attr') ?>" lang="<?= esc($code, 'attr') ?>">
                                    <?= esc($label) ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <div class="dropdown">
                    <button class="btn btn-icon dfms-notification-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="<?= esc(lang('DFMS.component.notifications'), 'attr') ?>">
                        <i class="bi bi-bell" aria-hidden="true"></i>
                        <?php if ($dfmsNotificationCount > 0): ?>
                            <span class="dfms-notification-badge" aria-label="<?= esc((string) $dfmsNotificationCount, 'attr') ?>"><?= esc($dfmsNotificationCount > 99 ? '99+' : (string) $dfmsNotificationCount) ?></span>
                        <?php endif; ?>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end dfms-notification-menu">
                        <div class="dfms-notification-head">
                            <strong><?= esc(lang('DFMS.component.notifications')) ?></strong>
                            <?php if ($dfmsNotificationCount > 0): ?>
                                <span class="badge text-bg-primary"><?= esc((string) $dfmsNotificationCount) ?></span>
                            <?php endif; ?>
                        </div>
                        <?php if ($dfmsNotifications === []): ?>
                            <div class="dfms-notification-empty">
                                <i class="bi bi-bell-slash" aria-hidden="true"></i>
                                <span><?= esc(lang('DFMS.component.no_notifications')) ?></span>
                            </div>
                        <?php else: ?>
                            <div class="dfms-notification-list">
                                <?php foreach (array_slice($dfmsNotifications, 0, 6) as $notification): ?>
                                    <a class="dropdown-item dfms-notification-item" href="<?= site_url('notifications') ?>">
                                        <span class="dfms-notification-title"><?= esc((string) ($dfmsRead($notification, 'title', '') ?? '')) ?></span>
                                        <span class="dfms-notification-text"><?= esc((string) ($dfmsRead($notification, 'message', '') ?? '')) ?></span>
                                        <time class="dfms-notification-time"><?= esc((string) ($dfmsRead($notification, 'created_at', '') ?? '')) ?></time>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        <a class="dropdown-item dfms-notification-all" href="<?= site_url('notifications') ?>"><?= esc(lang('DFMS.component.view_all_notifications')) ?></a>
                    </div>
                </div>

                <div class="dropdown">
                    <button class="btn dfms-profile-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="dfms-avatar" aria-hidden="true"><?= esc($dfmsInitials($dfmsUserName)) ?></span>
                        <span class="dfms-profile-meta d-none d-xl-flex">
                            <strong><?= esc($dfmsUserName) ?></strong>
                            <small><?= esc($dfmsUserEmail) ?></small>
                        </span>
                        <i class="bi bi-chevron-down d-none d-xl-inline" aria-hidden="true"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li class="px-3 py-2">
                            <div class="fw-semibold"><?= esc($dfmsUserName) ?></div>
                            <div class="small text-body-secondary"><?= esc($dfmsUserEmail) ?></div>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="<?= site_url('profile') ?>"><i class="bi bi-person me-2" aria-hidden="true"></i><?= esc(lang('DFMS.component.profile')) ?></a></li>
                        <li><a class="dropdown-item" href="<?= site_url('settings') ?>"><i class="bi bi-sliders me-2" aria-hidden="true"></i><?= esc(lang('DFMS.component.settings')) ?></a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form action="<?= site_url('logout') ?>" method="post" class="px-1">
                                <?php if (function_exists('csrf_field')): ?><?= csrf_field() ?><?php endif; ?>
                                <button class="dropdown-item text-danger" type="submit" data-confirm="<?= esc(lang('DFMS.auth.logout_confirm'), 'attr') ?>">
                                    <i class="bi bi-box-arrow-right me-2" aria-hidden="true"></i><?= esc(lang('DFMS.component.logout')) ?>
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <main class="dfms-content" id="dfms-main-content" tabindex="-1">
            <div class="dfms-page-header">
                <div class="dfms-page-heading">
                    <?= $dfmsBreadcrumbHtml ?>
                    <h1 class="dfms-page-title"><?= esc($dfmsTitle) ?></h1>
                </div>
                <?php if (trim($dfmsActionHtml) !== ''): ?>
                    <div class="dfms-page-actions"><?= $dfmsActionHtml ?></div>
                <?php endif; ?>
            </div>

            <?php foreach ($dfmsFlash as $flash): ?>
                <?= view('components/alert', [
                    'type'        => $flash['type'],
                    'message'     => $flash['message'],
                    'dismissible' => true,
                ]) ?>
            <?php endforeach; ?>

            <?= $dfmsContentHtml ?>
        </main>

        <footer class="dfms-footer">
            <span>&copy; <?= esc(date('Y')) ?> <?= esc(lang('DFMS.app.name')) ?>. <?= esc(lang('DFMS.app.copyright')) ?></span>
            <span class="dfms-footer-meta"><?= esc(lang('DFMS.app.version')) ?> 1.0.0</span>
        </footer>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
<script src="<?= base_url('assets/js/app.js') ?>"></script>
<script src="<?= base_url('assets/js/modules/datatables.js') ?>"></script>
<script src="<?= base_url('assets/js/modules/forms.js') ?>"></script>
<script src="<?= base_url('assets/js/modules/charts.js') ?>"></script>
<script src="<?= base_url('assets/js/modules/notifications.js') ?>"></script>
<script>window.DFMS_I18N = <?= json_encode(['tableTools' => [
    'sl'        => lang('DFMS.list.sl'),
    'records'   => lang('DFMS.list.records', ['{0}']),
    'selected'  => lang('DFMS.list.selected', ['{0}']),
    'selectAll' => lang('DFMS.action.select_all'),
    'selectRow' => lang('DFMS.action.select'),
    'print'     => lang('DFMS.action.print'),
    'export'    => lang('DFMS.action.export'),
    'xlsx'      => lang('DFMS.list.export_xlsx'),
]], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>;</script>
<script src="<?= base_url('assets/js/modules/table-tools.js') ?>"></script>
<?= $this->renderSection('scripts') ?>
<?php if (isset($scripts) && $scripts !== '' && $scripts !== null): ?>
    <?= is_array($scripts) ? implode("\n", $scripts) : $scripts ?>
<?php endif; ?>
</body>
</html>
