<?php

declare(strict_types=1);

namespace App\Config;

use App\Models\AccountGroupsModel;
use App\Models\AccountingPeriodsModel;
use App\Models\AccountsModel;
use App\Models\AnimalBreedsModel;
use App\Models\AnimalCategoriesModel;
use App\Models\AnimalDeathsModel;
use App\Models\AnimalEventsModel;
use App\Models\AnimalPurchasesModel;
use App\Models\AnimalSalesModel;
use App\Models\AnimalShedAssignmentsModel;
use App\Models\AnimalTransfersModel;
use App\Models\AnimalWeightsModel;
use App\Models\AnimalsModel;
use App\Models\AttachmentsModel;
use App\Models\AuditLogsModel;
use App\Models\BankReconciliationsModel;
use App\Models\BreedingRecordsModel;
use App\Models\BudgetsModel;
use App\Models\CalvingRecordsModel;
use App\Models\CashBankAccountsModel;
use App\Models\CustomerPaymentsModel;
use App\Models\CustomersModel;
use App\Models\DeliveryRoutesModel;
use App\Models\DeliveryStopsModel;
use App\Models\MilkDeliveriesModel;
use App\Models\EmployeeAttendanceModel;
use App\Models\EmployeesModel;
use App\Models\ExpenseVouchersModel;
use App\Models\FarmSettingsModel;
use App\Models\FarmUserAccessModel;
use App\Models\FarmsModel;
use App\Models\FeedCategoriesModel;
use App\Models\FeedConsumptionsModel;
use App\Models\FeedProductsModel;
use App\Models\FeedRecipeItemsModel;
use App\Models\FeedRecipesModel;
use App\Models\FiscalYearsModel;
use App\Models\GoodsReceiptItemsModel;
use App\Models\GoodsReceiptsModel;
use App\Models\HealthRecordMedicinesModel;
use App\Models\HealthRecordsModel;
use App\Models\InventoryBatchesModel;
use App\Models\InventoryCategoriesModel;
use App\Models\InventoryProductsModel;
use App\Models\IotAlertsModel;
use App\Models\IotDevicesModel;
use App\Models\IotReadingsModel;
use App\Models\JournalEntriesModel;
use App\Models\JournalEntryLinesModel;
use App\Models\MedicinesModel;
use App\Models\MilkCollectionItemsModel;
use App\Models\MilkCollectionsModel;
use App\Models\MilkProductionsModel;
use App\Models\MilkProductsModel;
use App\Models\MilkQualityTestsModel;
use App\Models\MilkRejectionsModel;
use App\Models\MilkSubscriptionsModel;
use App\Models\NotificationTemplatesModel;
use App\Models\NotificationsModel;
use App\Models\PaymentAllocationsModel;
use App\Models\PayrollItemsModel;
use App\Models\PayrollRunsModel;
use App\Models\PermissionsModel;
use App\Models\PregnancyRecordsModel;
use App\Models\PurchaseOrderItemsModel;
use App\Models\PurchaseOrdersModel;
use App\Models\RolePermissionsModel;
use App\Models\RolesModel;
use App\Models\SalesInvoiceItemsModel;
use App\Models\SalesInvoicesModel;
use App\Models\ShedsModel;
use App\Models\StockTransactionsModel;
use App\Models\SuppliersModel;
use App\Models\SystemSettingsModel;
use App\Models\SupplierPaymentsModel;
use App\Models\UsersModel;
use App\Models\VaccinationRecordsModel;
use App\Models\VaccinesModel;

/**
 * Registry for the generic CRUD module screens.
 *
 * Each entry describes a table, its model, the permission prefix and a few
 * display hints. Columns and form fields are introspected from the schema so
 * the generic controller stays in sync with migrations without duplication.
 */
class Resources
{
    /**
     * @return array<string, array<string, mixed>>
     */
    public static function all(): array
    {
        return [
            'breeds' => [
                'table' => 'animal_breeds', 'model' => AnimalBreedsModel::class,
                'permission' => 'animals', 'title' => 'nav.breeds', 'farm' => false,
                'display' => 'name', 'global' => true,
            ],
            'categories' => [
                'table' => 'animal_categories', 'model' => AnimalCategoriesModel::class,
                'permission' => 'animals', 'title' => 'nav.categories', 'farm' => false,
                'display' => 'name', 'global' => true,
            ],
            'sheds' => [
                'table' => 'sheds', 'model' => ShedsModel::class,
                'permission' => 'animals', 'title' => 'nav.sheds', 'farm' => true,
                'display' => 'name', 'date_field' => null,
            ],
            'animals' => [
                'table' => 'animals', 'model' => AnimalsModel::class,
                'permission' => 'animals', 'title' => 'livestock.title', 'farm' => true,
                'display' => 'animal_code', 'date_field' => 'date_of_birth',
                'columns' => ['animal_code', 'name', 'breed_id', 'category_id', 'gender', 'status', 'lifecycle_stage', 'current_weight'],
            ],
            'weights' => [
                'table' => 'animal_weights', 'model' => AnimalWeightsModel::class,
                'permission' => 'animals', 'title' => 'nav.weight_records', 'farm' => true,
                'display' => 'weight', 'date_field' => 'measured_at',
            ],
            'events' => [
                'table' => 'animal_events', 'model' => AnimalEventsModel::class,
                'permission' => 'animals', 'title' => 'nav.lifecycle_events', 'farm' => true,
                'display' => 'event_type', 'date_field' => 'event_date',
            ],
            'transfers' => [
                'table' => 'animal_transfers', 'model' => AnimalTransfersModel::class,
                'permission' => 'animals', 'title' => 'nav.transfers', 'farm' => true,
                'display' => 'transfer_date', 'date_field' => 'transfer_date',
            ],
            'milk-productions' => [
                'table' => 'milk_productions', 'model' => MilkProductionsModel::class,
                'permission' => 'milk', 'title' => 'nav.production_register', 'farm' => true,
                'display' => 'quantity_litre', 'date_field' => 'production_date',
                'columns' => ['production_date', 'session', 'animal_id', 'quantity_litre', 'status'],
                // Entered herd-wide on the Production entry sheet (MilkController).
                'create' => false, 'edit' => false, 'delete' => false,
                'create_url' => 'milk/production', 'create_permission' => 'milk.create',
            ],
            'collections' => [
                'table' => 'milk_collections', 'model' => MilkCollectionsModel::class,
                'permission' => 'milk', 'title' => 'nav.collections', 'farm' => true,
                'display' => 'collection_code', 'date_field' => 'collection_date',
                'columns' => ['collection_code', 'collection_date', 'session', 'total_quantity_litre', 'accepted_quantity_litre', 'rejected_quantity_litre', 'status'],
                // Batches are built and closed on the batch screen; a closed batch is immutable.
                'readonly' => true,
                'permissions' => ['create' => 'milk.collection.create'],
            ],
            'quality' => [
                'table' => 'milk_quality_tests', 'model' => MilkQualityTestsModel::class,
                'permission' => 'milk', 'title' => 'nav.quality_tests', 'farm' => true,
                'display' => 'result', 'date_field' => 'tested_at',
                'columns' => ['tested_at', 'collection_id', 'fat_percent', 'snf_percent', 'temperature_c', 'acidity', 'adulteration_status', 'result'],
                // Recorded on a collection batch so the farm's acceptance rules decide the result.
                'readonly' => true, 'create' => false,
            ],
            'rejections' => [
                'table' => 'milk_rejections', 'model' => MilkRejectionsModel::class,
                'permission' => 'milk', 'title' => 'nav.rejections', 'farm' => true,
                'display' => 'reason', 'date_field' => 'rejected_at',
                'columns' => ['rejected_at', 'collection_id', 'quantity_litre', 'reason'],
                // Written when a batch is closed with rejected volume.
                'readonly' => true, 'create' => false,
            ],
            'health' => [
                'table' => 'health_records', 'model' => HealthRecordsModel::class,
                'permission' => 'health', 'title' => 'nav.health_records', 'farm' => true,
                'display' => 'record_type', 'date_field' => 'record_date',
                'columns' => ['record_date', 'animal_id', 'record_type', 'diagnosis', 'status', 'follow_up_date', 'cost'],
                // Written by HealthService (medicines from stock, vet expense journal).
                'readonly' => true, 'create_url' => 'health/create', 'create_permission' => 'health.create',
                'hidden_fields' => ['journal_entry_id'],
            ],
            'vaccinations' => [
                'table' => 'vaccination_records', 'model' => VaccinationRecordsModel::class,
                'permission' => 'health', 'title' => 'nav.vaccinations', 'farm' => true,
                'display' => 'status', 'date_field' => 'administered_at',
                'columns' => ['administered_at', 'animal_id', 'vaccine_id', 'dose', 'next_due_date', 'cost', 'status'],
                'readonly' => true, 'create_url' => 'health/vaccinations/create', 'create_permission' => 'health.vaccination.create',
                'hidden_fields' => ['journal_entry_id'],
            ],
            'medicines' => [
                'table' => 'medicines', 'model' => MedicinesModel::class,
                'permission' => 'health', 'title' => 'nav.medicines', 'farm' => true,
                'display' => 'name', 'date_field' => null,
                // Linked automatically to its batch-tracked stock item on creation.
                'hidden_fields' => ['inventory_product_id'],
            ],
            'breeding' => [
                'table' => 'breeding_records', 'model' => BreedingRecordsModel::class,
                'permission' => 'breeding', 'title' => 'nav.heat_records', 'farm' => true,
                'display' => 'event_type', 'date_field' => 'event_date',
            ],
            'pregnancy' => [
                'table' => 'pregnancy_records', 'model' => PregnancyRecordsModel::class,
                'permission' => 'breeding', 'title' => 'nav.pregnancy', 'farm' => true,
                'display' => 'diagnosis_result', 'date_field' => 'diagnosis_date',
            ],
            'calving' => [
                'table' => 'calving_records', 'model' => CalvingRecordsModel::class,
                'permission' => 'breeding', 'title' => 'nav.calving', 'farm' => true,
                'display' => 'calving_outcome', 'date_field' => 'calving_date',
            ],
            'feed-products' => [
                'table' => 'feed_products', 'model' => FeedProductsModel::class,
                'permission' => 'feed', 'title' => 'nav.feed_products', 'farm' => true,
                'display' => 'name', 'date_field' => null,
                // Linked automatically to its stock item on creation.
                'hidden_fields' => ['inventory_product_id'],
            ],
            'feed-recipes' => [
                'table' => 'feed_recipes', 'model' => FeedRecipesModel::class,
                'permission' => 'feed', 'title' => 'nav.ration_recipes', 'farm' => true,
                'display' => 'name', 'date_field' => null,
            ],
            'feed-recipe-items' => [
                'table' => 'feed_recipe_items', 'model' => FeedRecipeItemsModel::class,
                'permission' => 'feed', 'title' => 'nav.recipe_items', 'farm' => true,
                'display' => 'quantity_per_animal', 'date_field' => null,
                'columns' => ['recipe_id', 'feed_product_id', 'quantity_per_animal', 'unit'],
                'permissions' => ['view' => 'feed.view', 'create' => 'feed.manage', 'edit' => 'feed.manage', 'delete' => 'feed.manage'],
            ],
            'feed-consumption' => [
                'table' => 'feed_consumptions', 'model' => FeedConsumptionsModel::class,
                'permission' => 'feed', 'title' => 'nav.consumption', 'farm' => true,
                'display' => 'quantity', 'date_field' => 'consumption_date',
                'columns' => ['consumption_date', 'feed_product_id', 'quantity', 'unit_cost', 'shed_id', 'animal_id', 'issued_by'],
                // Written only through FeedService (stock + journal); never edited.
                'readonly' => true,
                'permissions' => ['view' => 'feed.view', 'create' => 'feed.create'],
                'lookups' => ['issued_by' => ['users', 'name']],
            ],
            'inventory-products' => [
                'table' => 'inventory_products', 'model' => InventoryProductsModel::class,
                'permission' => 'inventory', 'title' => 'nav.products', 'farm' => true,
                'display' => 'name', 'date_field' => null,
                'lookups' => ['category_id' => ['inventory_categories', 'name']],
            ],
            'inventory-batches' => [
                'table' => 'inventory_batches', 'model' => InventoryBatchesModel::class,
                'permission' => 'inventory', 'title' => 'nav.batches', 'farm' => true,
                'display' => 'batch_no', 'date_field' => 'expiry_date',
                'create' => false, 'edit' => false, 'delete' => false,
            ],
            'stock-ledger' => [
                'table' => 'stock_transactions', 'model' => StockTransactionsModel::class,
                'permission' => 'inventory', 'title' => 'nav.stock_ledger', 'farm' => true,
                'display' => 'transaction_type', 'date_field' => 'transaction_date',
                'create' => false, 'edit' => false, 'delete' => false,
            ],
            'suppliers' => [
                'table' => 'suppliers', 'model' => SuppliersModel::class,
                'permission' => 'purchase', 'title' => 'nav.suppliers', 'farm' => true,
                'display' => 'name', 'date_field' => null,
            ],
            'purchase-orders' => [
                'table' => 'purchase_orders', 'model' => PurchaseOrdersModel::class,
                'permission' => 'purchase', 'title' => 'nav.purchase_orders', 'farm' => true,
                'display' => 'po_number', 'date_field' => 'order_date',
                'columns' => ['po_number', 'supplier_id', 'order_date', 'expected_date', 'status', 'grand_total'],
                // Written only through InventoryService.
                'readonly' => true,
                'permissions' => ['view' => 'purchase.view', 'create' => 'purchase.create'],
            ],
            'goods-receipts' => [
                'table' => 'goods_receipts', 'model' => GoodsReceiptsModel::class,
                'permission' => 'purchase', 'title' => 'nav.goods_receipts', 'farm' => true,
                'display' => 'grn_number', 'date_field' => 'received_date',
                'columns' => ['grn_number', 'supplier_id', 'supplier_invoice_no', 'received_date', 'due_date', 'bill_amount', 'paid_amount', 'status'],
                // Posted GRNs are immutable; corrections use returns/adjustments.
                'readonly' => true,
                'permissions' => ['view' => 'purchase.view', 'create' => 'inventory.grn.post'],
                'lookups' => ['received_by' => ['users', 'name']],
            ],
            'supplier-payments' => [
                'table' => 'supplier_payments', 'model' => SupplierPaymentsModel::class,
                'permission' => 'purchase', 'title' => 'nav.supplier_payments', 'farm' => true,
                'display' => 'payment_no', 'date_field' => 'payment_date',
                'columns' => ['payment_no', 'payment_date', 'supplier_id', 'payment_method', 'reference_no', 'amount', 'status'],
                // Posted through SupplierPaymentService; cancelled (reversed), never edited.
                'readonly' => true,
                'permissions' => ['view' => 'purchase.view', 'create' => 'purchase.payment.create'],
            ],
            'sales-invoices' => [
                'table' => 'sales_invoices', 'model' => SalesInvoicesModel::class,
                'permission' => 'sales', 'title' => 'nav.invoices', 'farm' => true,
                'display' => 'invoice_no', 'date_field' => 'invoice_date',
                'columns' => ['invoice_no', 'invoice_date', 'customer_id', 'grand_total', 'paid_total', 'balance_due', 'status'],
                // Written only through SalesService; posted invoices are immutable.
                'readonly' => true,
                'permissions' => ['view' => 'sales.view', 'create' => 'sales.invoice.create'],
            ],
            'customers' => [
                'table' => 'customers', 'model' => CustomersModel::class,
                'permission' => 'sales', 'title' => 'nav.customers', 'farm' => true,
                'display' => 'name', 'date_field' => null,
            ],
            'milk-products' => [
                'table' => 'milk_products', 'model' => MilkProductsModel::class,
                'permission' => 'sales', 'title' => 'nav.milk_products', 'farm' => true,
                'display' => 'name', 'date_field' => null,
            ],
            'receipts' => [
                'table' => 'customer_payments', 'model' => CustomerPaymentsModel::class,
                'permission' => 'sales', 'title' => 'nav.receipts', 'farm' => true,
                'display' => 'receipt_no', 'date_field' => 'payment_date',
                'columns' => ['receipt_no', 'payment_date', 'customer_id', 'amount', 'payment_method', 'status'],
                // Written only through SalesService; posted receipts are immutable.
                'readonly' => true,
                'permissions' => ['view' => 'sales.view', 'create' => 'sales.payment.create'],
            ],
            'routes' => [
                'table' => 'delivery_routes', 'model' => DeliveryRoutesModel::class,
                'permission' => 'sales', 'title' => 'nav.routes', 'farm' => true,
                'display' => 'name', 'date_field' => null,
            ],
            'route-stops' => [
                'table' => 'delivery_stops', 'model' => DeliveryStopsModel::class,
                'permission' => 'sales', 'title' => 'nav.route_stops', 'farm' => true,
                'display' => 'sequence_no', 'date_field' => null,
                'columns' => ['route_id', 'sequence_no', 'customer_id', 'planned_quantity'],
            ],
            'deliveries' => [
                'table' => 'milk_deliveries', 'model' => MilkDeliveriesModel::class,
                'permission' => 'sales', 'title' => 'nav.deliveries', 'farm' => true,
                'display' => 'delivery_no', 'date_field' => 'delivery_date',
                'columns' => ['delivery_no', 'delivery_date', 'session', 'route_id', 'total_quantity', 'total_amount', 'status'],
                // Recorded on the delivery sheet; cancelled, never edited.
                'readonly' => true,
                'permissions' => ['create' => 'sales.delivery.create'],
            ],
            'subscriptions' => [
                'table' => 'milk_subscriptions', 'model' => MilkSubscriptionsModel::class,
                'permission' => 'sales', 'title' => 'nav.subscriptions', 'farm' => true,
                'display' => 'frequency', 'date_field' => 'start_date',
                // Customer price; blank = the product's default rate (DeliveryService).
                'help' => ['unit_rate' => 'delivery.subscription_rate_help'],
                // Only active subscriptions are planned for delivery.
                'options' => ['status' => ['active', 'paused', 'ended']],
            ],
            'accounts' => [
                'table' => 'accounts', 'model' => AccountsModel::class,
                'permission' => 'finance', 'title' => 'nav.chart_of_accounts', 'farm' => true,
                'display' => 'name', 'date_field' => null,
                'columns' => ['account_code', 'name', 'group_id', 'account_type', 'is_control_account', 'is_active'],
                'lookups' => ['group_id' => ['account_groups', 'name']],
            ],
            'journals' => [
                'table' => 'journal_entries', 'model' => JournalEntriesModel::class,
                'permission' => 'finance', 'title' => 'nav.journals', 'farm' => true,
                'display' => 'journal_no', 'date_field' => 'entry_date',
                'columns' => ['journal_no', 'entry_date', 'source_type', 'description', 'debit_total', 'credit_total', 'status'],
                // Posted journals are immutable. Drafts are created/posted/reversed through FinanceController.
                'readonly' => true,
                'create_url' => 'finance/journals/create',
                'create_permission' => 'finance.journal.create',
                'permissions' => ['view' => 'finance.view', 'create' => 'finance.journal.create'],
            ],
            'cash-bank' => [
                'table' => 'cash_bank_accounts', 'model' => CashBankAccountsModel::class,
                'permission' => 'finance', 'title' => 'nav.cash_bank', 'farm' => true,
                'display' => 'name', 'date_field' => null,
            ],
            'expenses' => [
                'table' => 'expense_vouchers', 'model' => ExpenseVouchersModel::class,
                'permission' => 'finance', 'title' => 'nav.expenses', 'farm' => true,
                'display' => 'voucher_no', 'date_field' => 'voucher_date',
            ],
            'budgets' => [
                'table' => 'budgets', 'model' => BudgetsModel::class,
                'permission' => 'finance', 'title' => 'nav.budgets', 'farm' => true,
                'display' => 'budget_amount', 'date_field' => null,
            ],
            'bank-reconciliations' => [
                'table' => 'bank_reconciliations', 'model' => BankReconciliationsModel::class,
                'permission' => 'finance', 'title' => 'nav.bank_reconciliation', 'farm' => true,
                'display' => 'statement_date', 'date_field' => 'statement_date',
                'columns' => ['statement_date', 'cash_bank_account_id', 'statement_closing_balance', 'status', 'reconciled_by'],
                // Statements are captured and reconciled only through BankReconciliationController.
                'readonly' => true,
                'create_url' => 'finance/reconciliations/create',
                'create_permission' => 'finance.account.manage',
                'permissions' => ['view' => 'finance.view', 'create' => 'finance.account.manage'],
                'lookups' => [
                    'cash_bank_account_id' => ['cash_bank_accounts', 'name'],
                    'reconciled_by'        => ['users', 'name'],
                ],
            ],
            'employees' => [
                'table' => 'employees', 'model' => EmployeesModel::class,
                'permission' => 'employees', 'title' => 'nav.employees', 'farm' => true,
                'display' => 'name', 'date_field' => 'joining_date',
            ],
            'attendance' => [
                'table' => 'employee_attendance', 'model' => EmployeeAttendanceModel::class,
                'permission' => 'employees', 'title' => 'nav.attendance', 'farm' => true,
                'display' => 'status', 'date_field' => 'attendance_date',
            ],
            'payroll' => [
                'table' => 'payroll_runs', 'model' => PayrollRunsModel::class,
                'permission' => 'employees', 'title' => 'nav.payroll', 'farm' => true,
                'display' => 'period_start', 'date_field' => 'period_start',
                'columns' => ['period_start', 'period_end', 'gross_total', 'deduction_total', 'net_total', 'status'],
                // Runs are generated, approved, posted and paid through PayrollController.
                'readonly' => true,
                'create_url' => 'employees/payroll/create',
                'create_permission' => 'payroll.process',
                'permissions' => ['view' => 'employees.view', 'create' => 'payroll.process'],
            ],
            'iot-devices' => [
                'table' => 'iot_devices', 'model' => IotDevicesModel::class,
                'permission' => 'iot', 'title' => 'nav.devices', 'farm' => true,
                'display' => 'name', 'date_field' => null,
                'columns' => ['device_code', 'name', 'device_type', 'status', 'last_seen_at'],
                'create_url' => 'iot/devices/create',
                'create_permission' => 'iot.manage',
                'permissions' => ['view' => 'iot.view', 'create' => 'iot.manage'],
                'hidden_fields' => ['secret_hash'],
            ],
            'iot-readings' => [
                'table' => 'iot_readings', 'model' => IotReadingsModel::class,
                'permission' => 'iot', 'title' => 'nav.live_readings', 'farm' => true,
                'display' => 'metric', 'date_field' => 'recorded_at',
                'create' => false, 'edit' => false, 'delete' => false,
            ],
            'iot-alerts' => [
                'table' => 'iot_alerts', 'model' => IotAlertsModel::class,
                'permission' => 'iot', 'title' => 'nav.alerts', 'farm' => true,
                'display' => 'alert_type', 'date_field' => 'triggered_at',
                'create' => false, 'delete' => false,
            ],
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function get(string $key): ?array
    {
        return self::all()[$key] ?? null;
    }
}
