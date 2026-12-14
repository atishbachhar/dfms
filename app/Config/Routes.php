<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// -----------------------------------------------------------------------------
// Public / authentication
// -----------------------------------------------------------------------------
$routes->get('/', 'Home::index');
$routes->get('login', 'Auth\AuthController::login');
$routes->post('login', 'Auth\AuthController::attemptLogin');
$routes->get('register', 'Auth\AuthController::register');
$routes->post('register', 'Auth\AuthController::attemptRegister');
$routes->post('logout', 'Auth\AuthController::logout');
$routes->get('language/(:segment)', 'LanguageController::switch/$1');
$routes->post('language', 'Auth\AuthController::switchLanguage');
$routes->get('activate', 'ActivationController::index');
$routes->post('activate', 'ActivationController::activate');
$routes->get('license/status', 'LicenseController::status', ['filter' => 'dfms.auth']);
$routes->post('license/status/recheck', 'LicenseController::recheck', ['filter' => 'dfms.auth']);
$routes->post('license/deactivate', 'LicenseController::deactivate', ['filter' => 'dfms.auth']);

// -----------------------------------------------------------------------------
// Dashboard and cross-cutting screens
// -----------------------------------------------------------------------------
$routes->get('dashboard', 'DashboardController::index');
$routes->get('dashboard/farm-comparison', 'DashboardController::farmComparison');
$routes->post('farms/switch', 'FarmController::switch');

$routes->get('profile', 'ProfileController::index');
$routes->post('profile', 'ProfileController::update');
$routes->post('profile/password', 'ProfileController::password');

$routes->get('settings', 'SettingsController::index');
$routes->post('settings', 'SettingsController::update');

$routes->get('admin/backups', 'BackupController::index');
$routes->post('admin/backups/create', 'BackupController::create');
$routes->post('admin/backups/upload', 'BackupController::upload');
$routes->get('admin/backups/download/(:segment)', 'BackupController::download/$1');
$routes->post('admin/backups/delete/(:segment)', 'BackupController::delete/$1');
$routes->post('admin/backups/restore/(:segment)', 'BackupController::restore/$1');

$routes->get('notifications', 'NotificationController::index');
$routes->post('notifications/(:num)/read', 'NotificationController::markRead/$1');
$routes->post('notifications/read-all', 'NotificationController::markAllRead');

$routes->get('search', 'SearchController::index');

$routes->get('admin/users', 'AdminController::users');
$routes->get('admin/users/create', 'UserAdminController::form');
$routes->post('admin/users', 'UserAdminController::save');
$routes->get('admin/users/(:num)', 'UserAdminController::form/$1');
$routes->post('admin/users/(:num)', 'UserAdminController::save/$1');
$routes->post('admin/users/(:num)/password', 'UserAdminController::password/$1');
$routes->get('admin/roles', 'AdminController::roles');
$routes->get('admin/roles/create', 'AdminController::roleForm');
$routes->post('admin/roles', 'AdminController::roleSave');
$routes->get('admin/roles/(:num)', 'AdminController::roleForm/$1');
$routes->post('admin/roles/(:num)', 'AdminController::roleSave/$1');
$routes->post('admin/roles/(:num)/delete', 'AdminController::roleDelete/$1');
$routes->get('admin/farms', 'AdminController::farmsList');
$routes->get('admin/farms/create', 'AdminController::farmForm');
$routes->post('admin/farms', 'AdminController::farmSave');
$routes->get('admin/farms/(:num)', 'AdminController::farmForm/$1');
$routes->post('admin/farms/(:num)', 'AdminController::farmSave/$1');
$routes->get('admin/audit-logs', 'AdminController::auditLogs');

// -----------------------------------------------------------------------------
// Reports
// -----------------------------------------------------------------------------
$routes->get('reports', 'ReportController::index');
$routes->get('reports/milk', 'ReportController::milk');
$routes->get('reports/livestock', 'ReportController::livestock');
$routes->get('reports/health', 'ReportController::health');
$routes->get('reports/feed', 'ReportController::feed');
$routes->get('reports/inventory', 'ReportController::inventory');
$routes->get('reports/sales', 'ReportController::sales');
$routes->get('reports/finance', 'ReportController::finance');
$routes->get('reports/payroll', 'ReportController::payroll');

$routes->get('finance/reports/trial-balance', 'ReportController::trialBalance');
$routes->get('finance/reports/profit-loss', 'ReportController::profitLoss');
$routes->get('finance/reports/balance-sheet', 'ReportController::balanceSheet');

// -----------------------------------------------------------------------------
// Generic CRUD resources
// -----------------------------------------------------------------------------
$crud = static function (RouteCollection $routes, string $uri, string $key): void {
    $routes->get($uri . '/create', 'ResourceController::create/' . $key);
    $routes->post($uri, 'ResourceController::store/' . $key);
    $routes->get($uri . '/(:num)/edit', 'ResourceController::edit/' . $key . '/$1');
    $routes->post($uri . '/(:num)/delete', 'ResourceController::delete/' . $key . '/$1');
    $routes->post($uri . '/bulk-delete', 'ResourceController::bulkDelete/' . $key);
    $routes->post($uri . '/(:num)', 'ResourceController::update/' . $key . '/$1');
    $routes->get($uri . '/(:num)', 'ResourceController::show/' . $key . '/$1');
    $routes->get($uri, 'ResourceController::index/' . $key);
};

$resources = [
    'breeds'              => 'breeds',
    'categories'          => 'categories',
    'sheds'               => 'sheds',
    'animals'             => 'animals',
    'weights'             => 'weights',
    'events'              => 'events',
    'transfers'           => 'transfers',
    'milk/quality'        => 'quality',
    'milk/rejections'     => 'rejections',
    'health/medicines'    => 'medicines',
    'breeding/heat'       => 'breeding',
    'breeding/pregnancy'  => 'pregnancy',
    'breeding/calving'    => 'calving',
    'feed/products'       => 'feed-products',
    'feed/recipes'        => 'feed-recipes',
    'feed/recipe-items'   => 'feed-recipe-items',
    'inventory/products'  => 'inventory-products',
    'inventory/batches'   => 'inventory-batches',
    'inventory/stock-ledger' => 'stock-ledger',
    'purchases/suppliers' => 'suppliers',
    'sales/customers'     => 'customers',
    'sales/products'      => 'milk-products',
    'sales/routes'        => 'routes',
    'sales/route-stops'   => 'route-stops',
    'sales/subscriptions' => 'subscriptions',
    'finance/accounts'    => 'accounts',
    'finance/cash-bank'   => 'cash-bank',
    'finance/expenses'    => 'expenses',
    'finance/budgets'     => 'budgets',
    'employees'           => 'employees',
    'employees/attendance' => 'attendance',
    'iot/devices'         => 'iot-devices',
    'iot/readings'        => 'iot-readings',
    'iot/alerts'          => 'iot-alerts',
];

// IoT devices: registration and credential rotation need a dedicated screen;
// list/edit stay on the generic register.
$routes->get('iot/devices/create', 'IotDeviceController::create');
$routes->post('iot/devices', 'IotDeviceController::store');
$routes->get('iot/devices/(:num)', 'IotDeviceController::show/$1');
$routes->post('iot/devices/(:num)/rotate', 'IotDeviceController::rotate/$1');

foreach ($resources as $uri => $key) {
    $crud($routes, $uri, $key);
}

// Bank statement reconciliation against the posted cash/bank ledger.
$routes->get('finance/reconciliations', 'ResourceController::index/bank-reconciliations');
$routes->get('finance/reconciliations/create', 'BankReconciliationController::create');
$routes->post('finance/reconciliations', 'BankReconciliationController::store');
$routes->get('finance/reconciliations/(:num)', 'BankReconciliationController::show/$1');
$routes->post('finance/reconciliations/(:num)/reconcile', 'BankReconciliationController::reconcile/$1');
$routes->post('finance/reconciliations/(:num)/discard', 'BankReconciliationController::discard/$1');

// Manual journals: drafts are entered, posted and reversed only through
// FinanceController. Posted entries are immutable; corrections are reversals.
$routes->get('finance/journals', 'ResourceController::index/journals');
$routes->get('finance/journals/create', 'FinanceController::create');
$routes->post('finance/journals', 'FinanceController::store');
$routes->get('finance/journals/(:num)', 'FinanceController::show/$1');
$routes->post('finance/journals/(:num)/post', 'FinanceController::post/$1');
$routes->post('finance/journals/(:num)/reverse', 'FinanceController::reverse/$1');

// Payroll runs: generate, review, approve, post and pay through PayrollController.
$routes->get('employees/payroll', 'ResourceController::index/payroll');
$routes->get('employees/payroll/create', 'PayrollController::create');
$routes->post('employees/payroll', 'PayrollController::store');
$routes->get('employees/payroll/(:num)', 'PayrollController::show/$1');
$routes->post('employees/payroll/(:num)/items', 'PayrollController::updateItems/$1');
$routes->post('employees/payroll/(:num)/approve', 'PayrollController::approve/$1');
$routes->post('employees/payroll/(:num)/post', 'PayrollController::post/$1');
$routes->post('employees/payroll/(:num)/pay', 'PayrollController::pay/$1');
$routes->post('employees/payroll/(:num)/discard', 'PayrollController::discard/$1');

// Sales invoices and receipts: listed generically, written only through
// SalesService (server-side totals, journal posting, allocation rules).
// Posted documents are never edited or deleted; invoices are cancelled.
$routes->get('sales/invoices', 'ResourceController::index/sales-invoices');
$routes->get('sales/invoices/create', 'SalesInvoiceController::create');
$routes->post('sales/invoices', 'SalesInvoiceController::store');
$routes->get('sales/invoices/(:num)', 'SalesInvoiceController::show/$1');
$routes->post('sales/invoices/(:num)/cancel', 'SalesInvoiceController::cancel/$1');

$routes->get('sales/receipts', 'ResourceController::index/receipts');
$routes->get('sales/receipts/create', 'CustomerPaymentController::create');
$routes->post('sales/receipts', 'CustomerPaymentController::store');
$routes->get('sales/receipts/(:num)', 'CustomerPaymentController::show/$1');
$routes->post('sales/receipts/(:num)/allocate', 'CustomerPaymentController::allocate/$1');
$routes->get('sales/customers/(:num)/open-invoices', 'CustomerPaymentController::openInvoices/$1');

// Purchase to stock: orders and goods receipts are written only through
// InventoryService (server-side totals, batch + stock ledger, payable journal).
$routes->get('purchases/orders', 'ResourceController::index/purchase-orders');
$routes->get('purchases/orders/create', 'PurchaseOrderController::create');
$routes->post('purchases/orders', 'PurchaseOrderController::store');
$routes->get('purchases/orders/(:num)', 'PurchaseOrderController::show/$1');
$routes->post('purchases/orders/(:num)/approve', 'PurchaseOrderController::approve/$1');
$routes->post('purchases/orders/(:num)/cancel', 'PurchaseOrderController::cancel/$1');

$routes->get('purchases/goods-receipts', 'ResourceController::index/goods-receipts');
$routes->get('purchases/goods-receipts/create', 'GoodsReceiptController::create');
$routes->post('purchases/goods-receipts', 'GoodsReceiptController::store');
$routes->get('purchases/goods-receipts/(:num)', 'GoodsReceiptController::show/$1');

// Supplier payments against goods receipt bills (SupplierPaymentService).
$routes->get('purchases/payments', 'ResourceController::index/supplier-payments');
$routes->get('purchases/payments/create', 'SupplierPaymentController::create');
$routes->post('purchases/payments', 'SupplierPaymentController::store');
$routes->get('purchases/payments/(:num)', 'SupplierPaymentController::show/$1');
$routes->post('purchases/payments/(:num)/allocate', 'SupplierPaymentController::allocate/$1');
$routes->post('purchases/payments/(:num)/cancel', 'SupplierPaymentController::cancel/$1');
$routes->get('purchases/payables', 'SupplierPaymentController::payables');
$routes->get('purchases/suppliers/(:num)/open-bills', 'SupplierPaymentController::openBills/$1');

// Feed: issues and rations reduce stock and post Dr Feed Expense / Cr Inventory.
$routes->get('feed/consumption', 'ResourceController::index/feed-consumption');
$routes->get('feed/consumption/create', 'FeedController::issueForm');
$routes->post('feed/consumption', 'FeedController::issue');
$routes->get('feed/consumption/(:num)', 'ResourceController::show/feed-consumption/$1');
$routes->get('feed/ration', 'FeedController::rationForm');
$routes->post('feed/ration', 'FeedController::ration');

$routes->get('inventory/opening', 'StockController::openingForm');
$routes->post('inventory/opening', 'StockController::opening');
$routes->get('inventory/stock', 'StockController::index');
$routes->get('inventory/issue', 'StockController::issueForm');
$routes->post('inventory/issue', 'StockController::issue');
$routes->get('inventory/products/(:num)/batches', 'StockController::batches/$1');

// Milk production is entered from a dedicated screen and listed separately.
$routes->get('milk/production', 'MilkController::entry');
$routes->post('milk/production', 'MilkController::save');
$routes->get('milk/production/register', 'ResourceController::index/milk-productions');
$routes->get('milk/production/register/(:num)', 'ResourceController::show/milk-productions/$1');

// Export of any on-screen table (admin lists, stock, reports) to CSV/XLSX/PDF/print.
$routes->post('table-export', 'TableExportController::export');

// Milk collection batches: listed generically, written only through
// MilkCollectionService (allocation, measurement, quality, reconcile, close).
$routes->get('milk/collections', 'ResourceController::index/collections');
$routes->get('milk/collections/create', 'MilkCollectionController::create');
$routes->post('milk/collections', 'MilkCollectionController::store');
$routes->get('milk/collections/(:num)', 'MilkCollectionController::show/$1');
foreach (['allocate', 'unallocate', 'measure', 'test', 'close', 'discard'] as $action) {
    $routes->post('milk/collections/(:num)/' . $action, 'MilkCollectionController::' . $action . '/$1');
}

// Milk deliveries and delivery billing (DeliveryService).
$routes->get('sales/deliveries', 'ResourceController::index/deliveries');
$routes->get('sales/deliveries/create', 'DeliveryController::create');
$routes->post('sales/deliveries', 'DeliveryController::store');
$routes->get('sales/deliveries/(:num)', 'DeliveryController::show/$1');
$routes->post('sales/deliveries/(:num)/cancel', 'DeliveryController::cancel/$1');
$routes->get('sales/billing', 'DeliveryController::billingForm');
$routes->post('sales/billing', 'DeliveryController::bill');

// Health: treatments and vaccinations use medicines from stock (HealthService).
// Posted records are not edited or deleted; a treatment's progress is updated.
$routes->get('health', 'ResourceController::index/health');
$routes->get('health/create', 'HealthController::treatmentForm');
$routes->post('health', 'HealthController::storeTreatment');
$routes->get('health/(:num)', 'HealthController::show/$1');
$routes->post('health/(:num)/progress', 'HealthController::progress/$1');
$routes->post('health/(:num)/reverse', 'HealthController::reverse/$1');
$routes->get('health/vaccinations', 'ResourceController::index/vaccinations');
$routes->get('health/vaccinations/due', 'HealthController::dueVaccinations');
$routes->get('health/vaccinations/create', 'HealthController::vaccinationForm');
$routes->post('health/vaccinations', 'HealthController::storeVaccination');
$routes->get('health/vaccinations/(:num)', 'HealthController::showVaccination/$1');
$routes->post('health/vaccinations/(:num)/reverse', 'HealthController::reverseVaccination/$1');

// Aliases that share a register.
$routes->get('breeding/insemination', 'ResourceController::index/breeding');
$routes->get('finance/reports', 'ReportController::finance');

// -----------------------------------------------------------------------------
// REST API v1
// -----------------------------------------------------------------------------
$routes->group('api/v1', ['namespace' => 'App\Controllers\Api'], static function (RouteCollection $routes): void {
    $routes->post('auth/login', 'AuthController::login');
    $routes->get('auth/me', 'AuthController::me', ['filter' => 'dfms.api']);
    $routes->post('auth/refresh', 'AuthController::refresh', ['filter' => 'dfms.api']);

    $routes->get('dashboard', 'DashboardController::index', ['filter' => 'dfms.api']);
    $routes->get('dashboard/summary', 'DashboardController::index', ['filter' => 'dfms.api']);

    $routes->get('farms', 'FarmController::index', ['filter' => 'dfms.api']);
    $routes->post('farms', 'FarmController::create', ['filter' => 'dfms.api']);

    // Animal lifecycle workflows (transfer / sale post journals and events).
    $routes->post('animals/(:num)/transfer', 'AnimalController::transfer/$1', ['filter' => 'dfms.api']);
    $routes->post('animals/(:num)/sale', 'AnimalController::sale/$1', ['filter' => 'dfms.api']);

    // Milk production entry, collection batches and quality tests.
    $routes->post('milk-productions', 'MilkController::createProduction', ['filter' => 'dfms.api']);
    $routes->post('milk-collections', 'MilkController::createCollection', ['filter' => 'dfms.api']);
    $routes->post('milk-collections/(:num)/close', 'MilkController::closeCollection/$1', ['filter' => 'dfms.api']);
    $routes->post('milk-quality-tests', 'MilkController::qualityTest', ['filter' => 'dfms.api']);

    // Health treatments, vaccinations and the due worklist.
    $routes->post('health-records', 'HealthController::treatment', ['filter' => 'dfms.api']);
    $routes->post('vaccinations', 'HealthController::vaccination', ['filter' => 'dfms.api']);
    $routes->get('vaccinations/due', 'HealthController::due', ['filter' => 'dfms.api']);

    // Manual journals: draft -> post -> reverse (posted entries immutable).
    $routes->post('journals', 'FinanceController::createJournal', ['filter' => 'dfms.api']);
    $routes->post('journals/(:num)/post', 'FinanceController::post/$1', ['filter' => 'dfms.api']);
    $routes->post('journals/(:num)/reverse', 'FinanceController::reverse/$1', ['filter' => 'dfms.api']);

    // Inventory stock on hand and goods receipt posting.
    $routes->get('inventory/stock', 'InventoryController::stock', ['filter' => 'dfms.api']);
    $routes->post('goods-receipts', 'InventoryController::createGoodsReceipt', ['filter' => 'dfms.api']);
    $routes->post('goods-receipts/(:num)/post', 'InventoryController::postGoodsReceipt/$1', ['filter' => 'dfms.api']);

    // Sales invoice and customer receipt workflows.
    $routes->post('sales-invoices', 'SalesController::createInvoice', ['filter' => 'dfms.api']);
    $routes->post('customer-payments', 'SalesController::createReceipt', ['filter' => 'dfms.api']);

    $apiResources = [
        'animals'       => 'animals',
        'milk'          => 'milk-productions',
        'milk/collections' => 'collections',
        'health'        => 'health',
        'vaccinations'  => 'vaccinations',
        'breeding'      => 'breeding',
        'pregnancy'     => 'pregnancy',
        'calving'       => 'calving',
        'feed/products' => 'feed-products',
        'feed/consumption' => 'feed-consumption',
        'inventory/products' => 'inventory-products',
        'inventory/batches' => 'inventory-batches',
        'purchases/orders' => 'purchase-orders',
        'purchases/receipts' => 'goods-receipts',
        'sales/invoices' => 'sales-invoices',
        'sales/receipts' => 'receipts',
        'finance/accounts' => 'accounts',
        'finance/journals' => 'journals',
        'employees'     => 'employees',
        'employees/payroll' => 'payroll',
        'iot/devices'   => 'iot-devices',
    ];

    foreach ($apiResources as $uri => $key) {
        $routes->get($uri, 'ResourceController::index/' . $key, ['filter' => 'dfms.api']);
        $routes->post($uri, 'ResourceController::create/' . $key, ['filter' => 'dfms.api']);
        $routes->get($uri . '/(:num)', 'ResourceController::show/' . $key . '/$1', ['filter' => 'dfms.api']);
        $routes->match(['put', 'patch'], $uri . '/(:num)', 'ResourceController::update/' . $key . '/$1', ['filter' => 'dfms.api']);
        $routes->delete($uri . '/(:num)', 'ResourceController::delete/' . $key . '/$1', ['filter' => 'dfms.api']);
    }

    $routes->get('reports/milk', 'ReportController::milk', ['filter' => 'dfms.api']);
    $routes->get('reports/milk-production', 'ReportController::milk', ['filter' => 'dfms.api']);
    $routes->get('reports/livestock', 'ReportController::livestock', ['filter' => 'dfms.api']);
    $routes->get('reports/finance', 'ReportController::finance', ['filter' => 'dfms.api']);
    $routes->get('reports/profit-loss', 'ReportController::profitLoss', ['filter' => 'dfms.api']);

    // Blueprint path aliases that share an existing register or report.
    $aliases = [
        'milk-productions'  => 'milk-productions',
        'health-records'    => 'health',
        'breeding-records'  => 'breeding',
        'pregnancy-records' => 'pregnancy',
        'feed-consumptions' => 'feed-consumption',
        'journals'          => 'journals',
        'customer-payments' => 'receipts',
        'iot/readings'      => 'iot-readings',
    ];

    foreach ($aliases as $uri => $key) {
        $routes->get($uri, 'ResourceController::index/' . $key, ['filter' => 'dfms.api']);
    }

    $routes->post('iot/ingest', 'IotIngestionController::ingest');
});
