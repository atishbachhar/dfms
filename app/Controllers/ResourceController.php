<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Config\Resources;
use App\Libraries\TableExporter;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Model;
use Throwable;

/**
 * Generic, permission-checked CRUD controller for master and register screens.
 *
 * Every read and write is scoped to the active farm unless the resource is a
 * global master. Validation comes from the resource model, and the URL contains
 * an allowlisted resource key only - never a table or model name.
 */
class ResourceController extends BaseController
{
    /**
     * URL base for resources whose route does not match the registry key.
     * Must match Config/Routes.php (checked by tests/unit/ResourcePathsTest).
     */
    public const PATHS = [
        'collections'         => 'milk/collections',
        'vaccinations'        => 'health/vaccinations',
        'medicines'           => 'health/medicines',
        'pregnancy'           => 'breeding/pregnancy',
        'calving'             => 'breeding/calving',
        'feed-products'       => 'feed/products',
        'feed-recipes'        => 'feed/recipes',
        'feed-recipe-items'   => 'feed/recipe-items',
        'feed-consumption'    => 'feed/consumption',
        'milk-productions'    => 'milk/production/register',
        'quality'             => 'milk/quality',
        'rejections'          => 'milk/rejections',
        'breeding'            => 'breeding/heat',
        'bank-reconciliations' => 'finance/reconciliations',
        'inventory-products'  => 'inventory/products',
        'inventory-batches'   => 'inventory/batches',
        'stock-ledger'        => 'inventory/stock-ledger',
        'suppliers'           => 'purchases/suppliers',
        'purchase-orders'     => 'purchases/orders',
        'goods-receipts'      => 'purchases/goods-receipts',
        'supplier-payments'   => 'purchases/payments',
        'sales-invoices'      => 'sales/invoices',
        'journals'            => 'finance/journals',
        'customers'           => 'sales/customers',
        'milk-products'       => 'sales/products',
        'receipts'            => 'sales/receipts',
        'routes'              => 'sales/routes',
        'route-stops'         => 'sales/route-stops',
        'deliveries'          => 'sales/deliveries',
        'subscriptions'       => 'sales/subscriptions',
        'accounts'            => 'finance/accounts',
        'cash-bank'           => 'finance/cash-bank',
        'expenses'            => 'finance/expenses',
        'budgets'             => 'finance/budgets',
        'attendance'          => 'employees/attendance',
        'payroll'             => 'employees/payroll',
        'iot-devices'         => 'iot/devices',
        'iot-readings'        => 'iot/readings',
        'iot-alerts'          => 'iot/alerts',
    ];

    /** Row caps for one export: spreadsheets can hold more than a PDF can render. */
    private const EXPORT_LIMITS = ['csv' => 20000, 'xlsx' => 20000, 'pdf' => 2000, 'print' => 2000];

    private const MONEY_COLUMNS = ['amount', 'grand_total', 'subtotal', 'total', 'balance_due', 'paid_total', 'unit_rate', 'unit_cost', 'cost', 'price', 'purchase_price', 'standard_rate', 'budget_amount', 'net_total', 'gross_total', 'deduction_total', 'tax_amount', 'line_total'];

    public function index(string $key): string|ResponseInterface
    {
        $config = $this->config($key);
        $this->authorize($config, 'view');

        $model   = $this->model($config);
        $columns = $this->columns($config, $model);
        [$builder, $filters] = $this->listQuery($config, $model, $columns);

        $export = (string) ($this->request->getGet('export') ?? '');

        if (in_array($export, TableExporter::FORMATS, true)) {
            return $this->export($key, $config, $columns, $builder, $filters, $export);
        }

        $page    = max(1, (int) ($this->request->getGet('page') ?? 1));
        $perPage = (int) ($this->request->getGet('per_page') ?? 25);
        $perPage = max(10, min(100, $perPage));

        $total = (clone $builder)->countAllResults(false);
        $rows  = $builder->orderBy('t.' . $filters['sort'], $filters['dir'])
            ->limit($perPage, ($page - 1) * $perPage)
            ->get()->getResultArray();

        $rows = $this->attachLookups($rows, $config);

        $createUrl = site_url($this->path($key) . '/create');
        $canCreate = $this->allowed($config, 'create');

        // Registers created from a dedicated screen (e.g. milk production entry).
        if (isset($config['create_url'])) {
            $createUrl = site_url((string) $config['create_url']);
            $canCreate = $this->permissions()->can((string) ($config['create_permission'] ?? ($config['permission'] . '.create')));
        }

        return $this->render('modules/index', [
            'title'       => lang('DFMS.' . $config['title']),
            'resourceKey' => $key,
            'config'      => $config,
            'columns'     => $columns,
            'rows'        => $rows,
            'total'       => $total,
            'page'        => $page,
            'perPage'     => $perPage,
            'search'      => $filters['search'],
            'status'      => $filters['status'],
            'from'        => $filters['from'],
            'to'          => $filters['to'],
            'sort'        => $filters['sort'],
            'dir'         => strtolower($filters['dir']),
            'canCreate'   => $canCreate,
            'createUrl'   => $createUrl,
            'canEdit'     => $this->allowed($config, 'edit'),
            'canDelete'   => $this->allowed($config, 'delete'),
            'basePath'    => $this->path($key),
            'dateField'   => $config['date_field'] ?? null,
            'hasStatus'   => in_array('status', array_column($columns, 'name'), true),
        ], lang('DFMS.' . $config['title']), lang('DFMS.' . $config['title']));
    }

    /**
     * Delete several records at once. Each id is checked against the active
     * farm; records other data depends on are skipped, not force-deleted.
     */
    public function bulkDelete(string $key): RedirectResponse
    {
        $config = $this->config($key);
        $this->authorize($config, 'delete');

        $back = redirect()->to(previous_url() ?: site_url($this->path($key)));
        $ids  = array_values(array_unique(array_filter(
            array_map('intval', (array) ($this->request->getPost('ids') ?? [])),
            static fn (int $id): bool => $id > 0,
        )));

        if ($ids === []) {
            dfms_flash(lang('DFMS.list.nothing_selected'), 'warning');

            return $back;
        }

        $ids     = array_slice($ids, 0, 500);
        $model   = $this->model($config);
        $deleted = 0;
        $failed  = 0;

        foreach ($ids as $id) {
            $scope = db_connect()->table($config['table'])->where('id', $id);

            if ($config['farm'] ?? true) {
                $scope->where('farm_id', (int) $this->farmId());
            }

            $before = $scope->get()->getRowArray();

            if ($before === null) {
                $failed++;

                continue;
            }

            try {
                $ok = $model->delete($id) !== false;
            } catch (Throwable $e) {
                log_message('warning', 'Bulk delete failed for {table}/{id}: {message}', [
                    'table' => $config['table'], 'id' => $id, 'message' => $e->getMessage(),
                ]);
                $ok = false;
            }

            if (! $ok) {
                $failed++;

                continue;
            }

            $this->audit()->log('delete', $config['table'], $id, $before, null);
            $deleted++;
        }

        if ($failed === 0) {
            dfms_flash(lang('DFMS.list.bulk_deleted', [$deleted]), 'success');
        } else {
            dfms_flash(lang('DFMS.list.bulk_partial', [$deleted, $failed]), $deleted > 0 ? 'warning' : 'danger');
        }

        return $back;
    }

    /**
     * Shared list query: farm scope, search, status, date range, selected ids
     * and a validated sort column. Returns the unordered builder and filters.
     *
     * @param array<string, mixed>                                 $config
     * @param list<array{name: string, label: string, type: string}> $columns
     *
     * @return array{0: BaseBuilder, 1: array{search: string, status: string, from: string, to: string, sort: string, dir: string}}
     */
    private function listQuery(array $config, Model $model, array $columns): array
    {
        $farmId  = (int) ($this->farmId() ?? 0);
        $builder = db_connect()->table($config['table'] . ' t');

        if (($config['farm'] ?? true) && $farmId > 0) {
            $builder->where('t.farm_id', $farmId);
        }

        $search     = trim((string) $this->request->getGet('q'));
        $searchable = $model->searchableColumns();

        if ($search !== '' && $searchable !== []) {
            $builder->groupStart();
            foreach ($searchable as $index => $column) {
                $method = $index === 0 ? 'like' : 'orLike';
                $builder->{$method}('t.' . $column, $search);
            }
            $builder->groupEnd();
        }

        $status = trim((string) $this->request->getGet('status'));

        if ($status !== '' && in_array('status', array_column($columns, 'name'), true)) {
            $builder->where('t.status', $status);
        } else {
            $status = '';
        }

        $dateField = $config['date_field'] ?? null;
        $from = trim((string) $this->request->getGet('from'));
        $to   = trim((string) $this->request->getGet('to'));

        if (is_string($dateField) && $dateField !== '') {
            if ($from !== '') {
                $builder->where('t.' . $dateField . ' >=', $from . ' 00:00:00');
            }

            if ($to !== '') {
                $builder->where('t.' . $dateField . ' <=', $to . ' 23:59:59');
            }
        }

        // Rows ticked on screen (export/print of a selection).
        $ids = array_filter(array_map('intval', explode(',', (string) $this->request->getGet('ids'))), static fn (int $id): bool => $id > 0);

        if ($ids !== []) {
            $builder->whereIn('t.id', array_slice(array_values($ids), 0, 5000));
        }

        $sortable = array_merge(array_column($columns, 'name'), ['id']);
        $sort = (string) ($this->request->getGet('sort') ?? 'id');
        $sort = in_array($sort, $sortable, true) ? $sort : 'id';
        $dir  = strtolower((string) ($this->request->getGet('dir') ?? 'desc')) === 'asc' ? 'ASC' : 'DESC';

        return [$builder, ['search' => $search, 'status' => $status, 'from' => $from, 'to' => $to, 'sort' => $sort, 'dir' => $dir]];
    }

    /**
     * @param array<string, mixed>                                 $config
     * @param list<array{name: string, label: string, type: string}> $columns
     * @param array<string, string>                                $filters
     */
    private function export(string $key, array $config, array $columns, BaseBuilder $builder, array $filters, string $format): ResponseInterface
    {
        $limit = self::EXPORT_LIMITS[$format];
        $total = (clone $builder)->countAllResults(false);

        if ($total > $limit) {
            dfms_flash(lang('DFMS.list.too_many', [$total, $limit]), 'warning');

            $query = $this->request->getGet();
            unset($query['export']);

            return redirect()->to(site_url($this->path($key)) . ($query !== [] ? '?' . http_build_query($query) : ''));
        }

        $rows = $builder->orderBy('t.' . $filters['sort'], $filters['dir'])->limit($limit)->get()->getResultArray();
        $rows = $this->attachLookups($rows, $config);

        $headers = array_merge([lang('DFMS.list.sl')], array_map(static fn (array $c): string => (string) $c['label'], $columns));
        $cells   = [];

        foreach ($rows as $i => $row) {
            $line = [$i + 1];

            foreach ($columns as $column) {
                $line[] = $this->cellValue($column, $row);
            }

            $cells[] = $line;
        }

        $subtitle = array_filter([
            $filters['search'] !== '' ? lang('DFMS.list.search') . ': ' . $filters['search'] : '',
            $filters['status'] !== '' ? lang('DFMS.list.status') . ': ' . lang('DFMS.status.' . $filters['status']) : '',
            $filters['from'] !== '' ? lang('DFMS.list.from') . ' ' . $filters['from'] : '',
            $filters['to'] !== '' ? lang('DFMS.list.to') . ' ' . $filters['to'] : '',
        ]);

        $this->audit()->log('export', $config['table'], null, null, ['format' => $format, 'rows' => count($cells)]);

        return (new TableExporter(lang('DFMS.' . $config['title']), $headers, $cells, implode(' · ', $subtitle)))->respond($format);
    }

    /**
     * Plain export value for one cell: numbers stay numeric for spreadsheets.
     *
     * @param array{name: string, label: string, type: string} $column
     * @param array<string, mixed>                              $row
     */
    private function cellValue(array $column, array $row): int|float|string|null
    {
        $name  = (string) $column['name'];
        $value = $row[$name . '_label'] ?? $row[$name] ?? null;
        $type  = (string) ($column['type'] ?? 'text');

        if ($value === null || $value === '') {
            return '';
        }

        if ($name === 'status') {
            $label = lang('DFMS.status.' . $value);

            return str_starts_with($label, 'DFMS.') ? ucfirst((string) $value) : $label;
        }

        if (str_starts_with($name, 'is_')) {
            return lang((int) $value === 1 ? 'DFMS.common.yes' : 'DFMS.common.no');
        }

        if ($type === 'lookup' || str_ends_with($name, '_id')) {
            return (string) $value;
        }

        if (str_contains($name, 'date') || str_ends_with($name, '_at')) {
            return html_entity_decode(dfms_date((string) $value), ENT_QUOTES, 'UTF-8');
        }

        $numeric = in_array($name, self::MONEY_COLUMNS, true)
            || in_array($type, ['number', 'decimal'], true)
            || preg_match('/(quantity|qty|litre|weight|rate|percent)/', $name) === 1;

        if ($numeric && is_numeric($value)) {
            return in_array($name, self::MONEY_COLUMNS, true) ? round((float) $value, 2) : (float) $value;
        }

        return (string) $value;
    }

    public function show(string $key, int $id): string
    {
        $config = $this->config($key);
        $this->authorize($config, 'view');

        $row = $this->findRow($config, $id);
        $row = $this->attachLookups([$row], $config)[0];

        return $this->render('modules/show', [
            'title'       => lang('DFMS.' . $config['title']),
            'resourceKey' => $key,
            'config'      => $config,
            'row'         => $row,
            'fields'      => $this->fields($config, $this->model($config)),
            'basePath'    => $this->path($key),
            'canEdit'     => $this->allowed($config, 'edit'),
        ], lang('DFMS.' . $config['title']), lang('DFMS.' . $config['title']));
    }

    public function create(string $key): string
    {
        $config = $this->config($key);
        $this->authorize($config, 'create');

        return $this->form($key, $config, null);
    }

    public function store(string $key)
    {
        $config = $this->config($key);
        $this->authorize($config, 'create');

        if (! empty($config['readonly'])) {
            throw PageNotFoundException::forPageNotFound();
        }

        $model = $this->model($config);
        $data  = $this->payload($config, $model);

        if (($config['farm'] ?? true) && $this->farmId() !== null) {
            $data['farm_id'] = $this->farmId();
        }

        $id = $model->insert($data);

        if ($id === false) {
            return redirect()->back()->withInput()->with('errors', $model->errors());
        }

        $this->audit()->log('create', $config['table'], (int) $id, null, $data);
        dfms_flash(lang('DFMS.message.created'), 'success');

        return redirect()->to(site_url($this->path($key)));
    }

    public function edit(string $key, int $id): string
    {
        $config = $this->config($key);
        $this->authorize($config, 'edit');

        $row = $this->findRow($config, $id);

        return $this->form($key, $config, $row);
    }

    public function update(string $key, int $id)
    {
        $config = $this->config($key);
        $this->authorize($config, 'edit');

        $before = $this->findRow($config, $id);
        $model  = $this->model($config);
        $data   = $this->payload($config, $model);

        if (($config['farm'] ?? true)) {
            unset($data['farm_id']);
        }

        if (! $model->update($id, $data)) {
            return redirect()->back()->withInput()->with('errors', $model->errors());
        }

        $this->audit()->log('update', $config['table'], $id, $before, $data);
        dfms_flash(lang('DFMS.message.updated'), 'success');

        return redirect()->to(site_url($this->path($key)));
    }

    public function delete(string $key, int $id)
    {
        $config = $this->config($key);
        $this->authorize($config, 'delete');

        $before = $this->findRow($config, $id);

        try {
            $this->model($config)->delete($id);
        } catch (Throwable $e) {
            log_message('warning', 'Delete failed for {table}/{id}: {message}', [
                'table' => $config['table'], 'id' => $id, 'message' => $e->getMessage(),
            ]);
            dfms_flash(lang('DFMS.message.action_failed'), 'danger');

            return redirect()->to(site_url($this->path($key)));
        }

        $this->audit()->log('delete', $config['table'], $id, $before, null);
        dfms_flash(lang('DFMS.message.deleted'), 'success');

        return redirect()->to(site_url($this->path($key)));
    }

    /**
     * @param array<string, mixed>      $config
     * @param array<string, mixed>|null $row
     */
    private function form(string $key, array $config, ?array $row): string
    {
        $model = $this->model($config);
        $fields = $this->fields($config, $model);

        foreach ($fields as &$field) {
            $field['options'] = $this->optionsFor($config, $field);
            $field['value']   = $row[$field['name']] ?? $field['default'] ?? '';
        }
        unset($field);

        return $this->render('modules/form', [
            'title'       => lang('DFMS.' . $config['title']),
            'resourceKey' => $key,
            'config'      => $config,
            'row'         => $row,
            'fields'      => $fields,
            'basePath'    => $this->path($key),
            'isEdit'      => $row !== null,
        ], ($row === null ? lang('DFMS.action.create') : lang('DFMS.action.edit')) . ' · ' . lang('DFMS.' . $config['title']), lang('DFMS.' . $config['title']));
    }

    /**
     * @param array<string, mixed> $config
     *
     * @return array<string, mixed>
     */
    private function findRow(array $config, int $id): array
    {
        $builder = db_connect()->table($config['table'])->where('id', $id);

        if (($config['farm'] ?? true)) {
            $builder->where('farm_id', (int) $this->farmId());
        }

        $row = $builder->get()->getRowArray();

        if ($row === null) {
            throw PageNotFoundException::forPageNotFound(lang('DFMS.common.no_records'));
        }

        return $row;
    }

    /**
     * @param array<string, mixed> $config
     *
     * @return list<array{name: string, label: string, type: string}>
     */
    private function columns(array $config, Model $model): array
    {
        $columns = [];
        $preferred = $config['columns'] ?? null;

        if (is_array($preferred)) {
            foreach ($preferred as $name) {
                $columns[] = ['name' => $name, 'label' => $this->label($name), 'type' => $this->columnType($config, $name)];
            }

            return $columns;
        }

        $fields = $this->fields($config, $model);

        foreach ($fields as $field) {
            if (in_array($field['type'], ['textarea', 'json'], true)) {
                continue;
            }

            $columns[] = ['name' => $field['name'], 'label' => $field['label'], 'type' => $field['type']];

            if (count($columns) >= 8) {
                break;
            }
        }

        if ($columns === []) {
            $columns[] = ['name' => 'id', 'label' => 'ID', 'type' => 'number'];
        }

        return $columns;
    }

    /**
     * Field definitions derived from the database schema and model rules.
     *
     * @param array<string, mixed> $config
     *
     * @return list<array<string, mixed>>
     */
    private function fields(array $config, Model $model): array
    {
        $db = db_connect();
        $table = $config['table'];
        $hidden = array_merge(['id', 'farm_id', 'created_at', 'updated_at', 'deleted_at'], $config['hidden_fields'] ?? []);
        $rules = $model->getValidationRules();
        $fields = [];

        foreach ($db->getFieldData($table) as $column) {
            $name = $column->name;

            if (in_array($name, $hidden, true)) {
                continue;
            }

            $type = $this->inputType($config, $column, $name);
            $required = array_key_exists($name, $rules) && str_contains((string) $rules[$name], 'required');

            $fields[] = [
                'name'     => $name,
                'label'    => $this->label($name),
                'type'     => $type,
                'required' => $required,
                'default'  => $this->defaultFor($name, $column->type),
                'help'     => isset($config['help'][$name]) ? lang('DFMS.' . $config['help'][$name]) : null,
            ];
        }

        return $fields;
    }

    /**
     * @param array<string, mixed> $config
     */
    private function inputType(array $config, object $column, string $name): string
    {
        $overrides = $config['field_types'] ?? [];

        if (isset($overrides[$name])) {
            return $overrides[$name];
        }

        if (str_ends_with($name, '_id')) {
            return 'select';
        }

        if (in_array($name, ['status', 'gender', 'session', 'source', 'lifecycle_stage', 'payment_method', 'frequency', 'salary_type', 'severity', 'employment_status'], true)) {
            return 'select';
        }

        $type = strtolower((string) $column->type);

        if (str_contains($type, 'text') || str_contains($type, 'json') || in_array($name, ['notes', 'description', 'address', 'remarks', 'instructions', 'symptoms', 'diagnosis', 'treatment', 'message', 'reason'], true)) {
            return str_contains($type, 'json') ? 'json' : 'textarea';
        }

        if (str_starts_with($type, 'datetime') || str_starts_with($type, 'timestamp')) {
            return 'datetime-local';
        }

        if (str_starts_with($type, 'date')) {
            return 'date';
        }

        if (str_starts_with($type, 'decimal') || str_starts_with($type, 'float') || str_starts_with($type, 'double')) {
            return 'number';
        }

        if (str_starts_with($type, 'int') || str_starts_with($type, 'bigint') || str_starts_with($type, 'smallint') || str_starts_with($type, 'tinyint')) {
            return $name === 'is_active' ? 'checkbox' : 'number';
        }

        if (str_contains($type, 'tinyint(1)')) {
            return 'checkbox';
        }

        if (str_contains($name, 'email')) {
            return 'email';
        }

        return 'text';
    }

    /**
     * @param array<string, mixed> $config
     */
    private function columnType(array $config, string $name): string
    {
        $fields = $config['field_types'] ?? [];

        return $fields[$name] ?? (str_ends_with($name, '_id') ? 'lookup' : 'text');
    }

    /**
     * Build a safe write payload: only model-allowed fields, no authority fields.
     *
     * @param array<string, mixed> $config
     *
     * @return array<string, mixed>
     */
    private function payload(array $config, Model $model): array
    {
        $allowed = $model->allowedFieldNames();
        $data = [];

        foreach ($allowed as $field) {
            if (in_array($field, ['farm_id', 'created_at', 'updated_at', 'deleted_at'], true)) {
                continue;
            }

            if (in_array($field, $config['hidden_fields'] ?? [], true)) {
                continue;
            }

            if (! $this->request->getPost($field) && ! array_key_exists($field, $_POST)) {
                continue;
            }

            $value = $this->request->getPost($field);

            if (is_array($value)) {
                $value = json_encode($value, JSON_UNESCAPED_UNICODE);
            }

            if ($value === '' && ! str_contains((string) ($model->getValidationRules()[$field] ?? ''), 'required')) {
                $value = null;
            }

            $data[$field] = $value;
        }

        // Checkboxes that are unchecked are absent from POST.
        foreach ($model->allowedFieldNames() as $field) {
            $columnName = $field;

            if (! str_starts_with($columnName, 'is_')) {
                continue;
            }

            $data[$columnName] = array_key_exists($columnName, $_POST) ? 1 : 0;
        }

        $userId = $this->auth()->id();
        foreach (['recorded_by', 'created_by', 'issued_by', 'received_by', 'uploaded_by', 'tested_by'] as $actorField) {
            if (in_array($actorField, $allowed, true) && empty($data[$actorField]) && $userId !== null) {
                $data[$actorField] = $userId;
            }
        }

        return $data;
    }

    /**
     * @param array<string, mixed> $config
     */
    private function defaultFor(string $name, string $type): mixed
    {
        if ($name === 'status') {
            return 'active';
        }

        if (str_starts_with($name, 'is_')) {
            return 1;
        }

        if ($name === 'unit') {
            return 'kg';
        }

        if (is_string($type) && str_contains($type, 'date') && $name === 'entry_date') {
            return date('Y-m-d');
        }

        return '';
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @param array<string, mixed>      $config
     *
     * @return list<array<string, mixed>>
     */
    private function attachLookups(array $rows, array $config): array
    {
        if ($rows === []) {
            return $rows;
        }

        $lookupColumns = [];

        foreach (array_keys($rows[0]) as $column) {
            if (str_ends_with($column, '_id')) {
                $lookupColumns[] = $column;
            }
        }

        foreach (array_keys($config['lookups'] ?? []) as $column) {
            $lookupColumns[] = $column;
        }

        foreach (array_unique($lookupColumns) as $column) {
            $definition = $this->lookupDefinition($config, $column);

            if ($definition === null) {
                continue;
            }

            [$table, $display] = $definition;
            $ids = array_values(array_unique(array_filter(array_map(
                static fn (array $row): int => (int) ($row[$column] ?? 0),
                $rows,
            ))));

            if ($ids === []) {
                continue;
            }

            $builder = db_connect()->table($table)->select('id, ' . $display . ' AS label')->whereIn('id', $ids);

            if (db_connect()->fieldExists('farm_id', $table) && ($config['farm'] ?? true)) {
                $builder->where('farm_id', (int) $this->farmId());
            }

            $map = [];
            foreach ($builder->get()->getResultArray() as $lookupRow) {
                $map[(int) $lookupRow['id']] = $lookupRow['label'];
            }

            foreach ($rows as &$row) {
                $id = (int) ($row[$column] ?? 0);
                $row[$column . '_label'] = $map[$id] ?? ($id > 0 ? '#' . $id : '-');
            }
            unset($row);
        }

        return $rows;
    }

    /**
     * @param array<string, mixed> $config
     *
     * @return array{0: string, 1: string}|null
     */
    private function lookupDefinition(array $config, string $column): ?array
    {
        if (isset($config['lookups'][$column])) {
            return $config['lookups'][$column];
        }

        $map = [
            'farm_id'               => ['farms', 'name'],
            'user_id'               => ['users', 'name'],
            'actor_user_id'         => ['users', 'name'],
            'role_id'               => ['roles', 'name'],
            'animal_id'             => ['animals', 'animal_code'],
            'dam_animal_id'         => ['animals', 'animal_code'],
            'calf_animal_id'        => ['animals', 'animal_code'],
            'mother_id'             => ['animals', 'animal_code'],
            'father_id'             => ['animals', 'animal_code'],
            'breed_id'              => ['animal_breeds', 'name'],
            'shed_id'               => ['sheds', 'name'],
            'from_shed_id'          => ['sheds', 'name'],
            'to_shed_id'            => ['sheds', 'name'],
            'customer_id'           => ['customers', 'name'],
            'supplier_id'           => ['suppliers', 'name'],
            'vaccine_id'            => ['vaccines', 'name'],
            'medicine_id'           => ['medicines', 'name'],
            'employee_id'           => ['employees', 'name'],
            'veterinarian_id'       => ['employees', 'name'],
            'technician_id'         => ['employees', 'name'],
            'account_id'            => ['accounts', 'name'],
            'expense_account_id'    => ['accounts', 'name'],
            'payment_account_id'    => ['accounts', 'name'],
            'group_id'              => ['account_groups', 'name'],
            'fiscal_year_id'        => ['fiscal_years', 'name'],
            'collection_id'         => ['milk_collections', 'collection_code'],
            'production_id'         => ['milk_productions', 'id'],
            'invoice_id'            => ['sales_invoices', 'invoice_no'],
            'customer_payment_id'   => ['customer_payments', 'receipt_no'],
            'payroll_run_id'        => ['payroll_runs', 'id'],
            'health_record_id'      => ['health_records', 'id'],
            'recipe_id'             => ['feed_recipes', 'name'],
            'feed_product_id'       => ['feed_products', 'name'],
            'batch_id'              => ['inventory_batches', 'batch_no'],
            'device_id'             => ['iot_devices', 'name'],
            'purchase_order_id'     => ['purchase_orders', 'po_number'],
            'goods_receipt_id'      => ['goods_receipts', 'grn_number'],
            'breeding_record_id'    => ['breeding_records', 'id'],
            'attachment_id'         => ['attachments', 'original_name'],
            'route_id'              => ['delivery_routes', 'name'],
            'journal_entry_id'      => ['journal_entries', 'journal_no'],
        ];

        if ($column === 'category_id') {
            $table = $config['table'];

            return match (true) {
                str_starts_with($table, 'feed_')    => ['feed_categories', 'name'],
                str_starts_with($table, 'inventory_') => ['inventory_categories', 'name'],
                default                              => ['animal_categories', 'name'],
            };
        }

        if ($column === 'product_id') {
            $table = $config['table'];

            return str_starts_with($table, 'sales_')
                ? ['milk_products', 'name']
                : ['inventory_products', 'name'];
        }

        return $map[$column] ?? null;
    }

    /**
     * @param array<string, mixed> $config
     * @param array<string, mixed> $field
     *
     * @return array<int|string, string>
     */
    private function optionsFor(array $config, array $field): array
    {
        $name = $field['name'];

        // A resource can list its own values for a field (e.g. subscription statuses).
        if (isset($config['options'][$name])) {
            $options = [];
            foreach ($config['options'][$name] as $value) {
                $options[$value] = lang('DFMS.status.' . $value);
            }

            return $options;
        }

        $static = [
            'status'            => ['active', 'inactive', 'draft', 'pending', 'approved', 'posted', 'paid', 'partial', 'closed', 'completed', 'cancelled', 'void', 'rejected', 'resolved', 'open', 'sold', 'dead', 'archived'],
            'gender'            => ['male', 'female'],
            'session'           => ['morning', 'evening', 'other'],
            'source'            => ['born', 'purchased', 'gift', 'other'],
            'lifecycle_stage'   => ['calf', 'heifer', 'lactating', 'dry', 'bull', 'breeding_stock'],
            'payment_method'    => ['cash', 'bank', 'upi', 'cheque', 'credit'],
            'frequency'         => ['daily', 'alternate_day', 'weekly', 'monthly'],
            'salary_type'       => ['monthly', 'daily', 'hourly'],
            'severity'          => ['info', 'warning', 'critical'],
            'employment_status' => ['active', 'inactive', 'terminated'],
        ];

        if (isset($static[$name])) {
            $options = [];
            foreach ($static[$name] as $value) {
                $options[$value] = lang('DFMS.status.' . $value);
            }

            return $options;
        }

        if (! str_ends_with($name, '_id')) {
            return [];
        }

        $definition = $this->lookupDefinition($config, $name);

        if ($definition === null) {
            return [];
        }

        [$table, $display] = $definition;

        try {
            $builder = db_connect()->table($table)->select('id, ' . $display . ' AS label')->limit(500);

            if (db_connect()->fieldExists('farm_id', $table) && ($config['farm'] ?? true)) {
                $builder->where('farm_id', (int) $this->farmId());
            }

            if (db_connect()->fieldExists('status', $table)) {
                $builder->where('status !=', 'archived');
            }

            $options = [];
            foreach ($builder->orderBy($display, 'ASC')->get()->getResultArray() as $row) {
                $options[(int) $row['id']] = (string) $row['label'];
            }

            return $options;
        } catch (Throwable) {
            return [];
        }
    }

    private function label(string $name): string
    {
        $key = 'DFMS.field.' . $name;
        $label = lang($key);

        if ($label === $key || $label === '') {
            return ucwords(str_replace('_', ' ', $name));
        }

        return $label;
    }

    /**
     * @param array<string, mixed> $config
     */
    private function model(array $config): Model
    {
        $class = $config['model'];

        return new $class();
    }

    /**
     * @param array<string, mixed> $config
     *
     * @return array<string, mixed>
     */
    private function config(string $key): array
    {
        $config = Resources::get($key);

        if ($config === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $config;
    }

    private function path(string $key): string
    {
        return self::PATHS[$key] ?? $key;
    }

    /**
     * @param array<string, mixed> $config
     */
    private function authorize(array $config, string $action): void
    {
        if (! $this->allowed($config, $action)) {
            throw PageNotFoundException::forPageNotFound(lang('DFMS.forbidden'));
        }
    }

    /**
     * @param array<string, mixed> $config
     */
    private function allowed(array $config, string $action): bool
    {
        // Read-only registers (e.g. posted sales documents) have dedicated
        // controllers for creation and are never edited or deleted here.
        if (! empty($config['readonly']) && in_array($action, ['edit', 'delete'], true)) {
            return false;
        }

        // Registers that declare an action unavailable ('create' => false, ...).
        if (($config[$action] ?? true) === false) {
            return false;
        }

        if (isset($config['permissions'][$action])) {
            return $this->permissions()->can($config['permissions'][$action]);
        }

        $prefix = (string) $config['permission'];

        $candidates = match ($action) {
            'view'          => [$prefix . '.view', $prefix . '.manage'],
            'create'        => [$prefix . '.create', $prefix . '.manage', $prefix . '.add'],
            'edit'          => [$prefix . '.edit', $prefix . '.manage', $prefix . '.update'],
            'delete'        => [$prefix . '.delete', $prefix . '.manage'],
            default         => [$prefix . '.view'],
        };

        return $this->permissions()->canAny($candidates);
    }
}
