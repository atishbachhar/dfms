<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use Throwable;

class ResourceController extends BaseApiController
{
    public function index(string $key)
    {
        $config = $this->config($key);

        if ($config === null) {
            return $this->failure(lang('DFMS.common.no_records'), [], 404);
        }

        $farmId = $this->farmId();

        if ($farmId === null) {
            return $this->failure(lang('DFMS.farms.no_access'), [], 403);
        }

        if (! $this->allowed($config, 'view')) {
            return $this->failure(lang('DFMS.forbidden'), [], 403);
        }

        $model   = $this->model($config);
        $builder = $this->scopedBuilder($config, $farmId);
        $search  = trim((string) $this->request->getGet('q'));

        if ($search !== '' && $model->searchableColumns() !== []) {
            $builder->groupStart();
            foreach ($model->searchableColumns() as $index => $column) {
                $builder->{$index === 0 ? 'like' : 'orLike'}('t.' . $column, $search);
            }
            $builder->groupEnd();
        }

        $status = trim((string) $this->request->getGet('status'));

        if ($status !== '' && db_connect()->fieldExists('status', $config['table'])) {
            $builder->where('t.status', $status);
        }

        $dateField = $config['date_field'] ?? null;

        if (is_string($dateField) && $dateField !== '') {
            $from = trim((string) $this->request->getGet('from'));
            $to   = trim((string) $this->request->getGet('to'));

            if ($from !== '') {
                $builder->where('t.' . $dateField . ' >=', $from);
            }

            if ($to !== '') {
                $builder->where('t.' . $dateField . ' <=', $to . ' 23:59:59');
            }
        }

        $sortable = array_merge($model->allowedFieldNames(), ['id']);
        $sort     = (string) ($this->request->getGet('sort') ?? 'id');
        $sort     = in_array($sort, $sortable, true) ? $sort : 'id';
        $dir      = strtolower((string) ($this->request->getGet('dir') ?? 'desc')) === 'asc' ? 'ASC' : 'DESC';
        $page     = max(1, (int) ($this->request->getGet('page') ?? 1));
        $perPage  = max(1, min(100, (int) ($this->request->getGet('per_page') ?? 25)));

        $total = (clone $builder)->countAllResults(false);
        $rows  = $builder->orderBy('t.' . $sort, $dir)
            ->limit($perPage, ($page - 1) * $perPage)
            ->get()->getResultArray();

        $rows = $this->attachLookups($rows, $config, $farmId);

        return $this->success($rows, '', [
            'page'     => $page,
            'per_page' => $perPage,
            'total'    => $total,
            'pages'    => (int) ceil($total / $perPage),
        ]);
    }

    public function show(string $key, int $id)
    {
        $config = $this->config($key);

        if ($config === null) {
            return $this->failure(lang('DFMS.common.no_records'), [], 404);
        }

        $farmId = $this->farmId();

        if ($farmId === null) {
            return $this->failure(lang('DFMS.farms.no_access'), [], 403);
        }

        if (! $this->allowed($config, 'view')) {
            return $this->failure(lang('DFMS.forbidden'), [], 403);
        }

        $row = $this->find($config, $id, $farmId);

        if ($row === null) {
            return $this->failure(lang('DFMS.common.no_records'), [], 404);
        }

        return $this->success($this->attachLookups([$row], $config, $farmId)[0]);
    }

    public function create(string $key)
    {
        $config = $this->config($key);

        if ($config === null) {
            return $this->failure(lang('DFMS.common.no_records'), [], 404);
        }

        $farmId = $this->farmId();

        if ($farmId === null) {
            return $this->failure(lang('DFMS.farms.no_access'), [], 403);
        }

        if (! $this->allowed($config, 'create')) {
            return $this->failure(lang('DFMS.forbidden'), [], 403);
        }

        $model = $this->model($config);
        $data  = $this->payload($config, $model);

        if (($config['farm'] ?? true)) {
            $data['farm_id'] = $farmId;
        }

        if (! $model->insert($data)) {
            return $this->failure(lang('DFMS.message.validation_failed'), $model->errors(), 422);
        }

        $id = (int) $model->getInsertID();
        service('auditService')->log('create', $config['table'], $id, null, $data, $farmId, $this->userId());

        return $this->success($this->find($config, $id, $farmId), lang('DFMS.message.created'), null, 201);
    }

    public function update(string $key, int $id)
    {
        $config = $this->config($key);

        if ($config === null) {
            return $this->failure(lang('DFMS.common.no_records'), [], 404);
        }

        $farmId = $this->farmId();

        if ($farmId === null) {
            return $this->failure(lang('DFMS.farms.no_access'), [], 403);
        }

        if (! $this->allowed($config, 'edit')) {
            return $this->failure(lang('DFMS.forbidden'), [], 403);
        }

        $before = $this->find($config, $id, $farmId);

        if ($before === null) {
            return $this->failure(lang('DFMS.common.no_records'), [], 404);
        }

        $model = $this->model($config);
        $data  = $this->payload($config, $model);
        unset($data['farm_id']);

        if (! $model->update($id, $data)) {
            return $this->failure(lang('DFMS.message.validation_failed'), $model->errors(), 422);
        }

        service('auditService')->log('update', $config['table'], $id, $before, $data, $farmId, $this->userId());

        return $this->success($this->find($config, $id, $farmId), lang('DFMS.message.updated'));
    }

    public function delete(string $key, int $id)
    {
        $config = $this->config($key);

        if ($config === null) {
            return $this->failure(lang('DFMS.common.no_records'), [], 404);
        }

        $farmId = $this->farmId();

        if ($farmId === null) {
            return $this->failure(lang('DFMS.farms.no_access'), [], 403);
        }

        if (! $this->allowed($config, 'delete')) {
            return $this->failure(lang('DFMS.forbidden'), [], 403);
        }

        $before = $this->find($config, $id, $farmId);

        if ($before === null) {
            return $this->failure(lang('DFMS.common.no_records'), [], 404);
        }

        try {
            $this->model($config)->delete($id);
        } catch (Throwable $e) {
            log_message('warning', 'API delete failed: {message}', ['message' => $e->getMessage()]);

            return $this->failure(lang('DFMS.message.action_failed'), [], 409);
        }

        service('auditService')->log('delete', $config['table'], $id, $before, null, $farmId, $this->userId());

        return $this->success([], lang('DFMS.message.deleted'));
    }

    /**
     * @return array<string, mixed>|null
     */
    private function find(array $config, int $id, int $farmId): ?array
    {
        $builder = db_connect()->table($config['table'])->where('id', $id);

        if (($config['farm'] ?? true)) {
            $builder->where('farm_id', $farmId);
        }

        return $builder->get()->getRowArray();
    }

    private function allowed(array $config, string $action): bool
    {
        // Read-only registers are written only through their domain services.
        if (! empty($config['readonly']) && in_array($action, ['create', 'edit', 'delete'], true)) {
            return false;
        }

        // Registers that declare an action unavailable ('create' => false, ...).
        if (($config[$action] ?? true) === false) {
            return false;
        }

        if (isset($config['permissions'][$action])) {
            return $this->can($config['permissions'][$action]);
        }

        $prefix = (string) $config['permission'];

        $candidates = match ($action) {
            'view'   => [$prefix . '.view', $prefix . '.manage'],
            'create' => [$prefix . '.create', $prefix . '.manage', $prefix . '.add'],
            'edit'   => [$prefix . '.edit', $prefix . '.manage', $prefix . '.update'],
            'delete' => [$prefix . '.delete', $prefix . '.manage'],
            default  => [$prefix . '.view'],
        };

        $farmId = $this->farmId();

        return $farmId !== null && service('permissionService')->canAny($candidates, $this->userId(), $farmId);
    }
}
