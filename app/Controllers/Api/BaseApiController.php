<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Config\Resources;
use CodeIgniter\Controller;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Model;
use Throwable;

/**
 * Shared behaviour for stateless /api/v1 controllers.
 *
 * The API never trusts a client supplied farm id unless it is present in the
 * authenticated user's active farm assignments.
 */
abstract class BaseApiController extends Controller
{
    protected function userId(): ?int
    {
        return service('permissionService')->currentUserId();
    }

    /**
     * Resolve the farm for this request from X-Farm-Id / farm_id, falling back
     * to the user's default farm. Returns null when the user has no farms.
     */
    protected function farmId(): ?int
    {
        $userId = $this->userId();

        if ($userId === null) {
            return null;
        }

        $farms = service('farmContextService')->farms($userId);

        if ($farms === []) {
            return null;
        }

        $requested = (int) ($this->request->getHeaderLine('X-Farm-Id') ?: $this->request->getGet('farm_id'));

        if ($requested > 0) {
            foreach ($farms as $farm) {
                if ((int) $farm['id'] === $requested) {
                    return $requested;
                }
            }

            return null;
        }

        return (int) $farms[0]['id'];
    }

    protected function can(string $permission): bool
    {
        $farmId = $this->farmId();

        return $farmId !== null
            && service('permissionService')->can($permission, $this->userId(), $farmId);
    }

    /**
     * JSON body for API writes, falling back to form data. Browser callers
     * authenticated by session may post forms; token callers send JSON.
     *
     * @return array<string, mixed>
     */
    protected function input(): array
    {
        $json = $this->request->getJSON(true);

        return is_array($json) ? $json : (array) $this->request->getPost();
    }

    /**
     * Farm-scoped row lookup used by the workflow endpoints.
     *
     * @return array<string, mixed>|null
     */
    protected function farmRow(string $table, int $id, int $farmId): ?array
    {
        return db_connect()->table($table)
            ->where('farm_id', $farmId)
            ->where('id', $id)
            ->get()->getRowArray();
    }

    protected function requirePermission(string $permission): ?ResponseInterface
    {
        if (! $this->can($permission)) {
            return $this->failure(lang('DFMS.forbidden'), [], 403);
        }

        return null;
    }

    protected function success(mixed $data = [], string $message = '', ?array $meta = null, int $status = 200): ResponseInterface
    {
        return $this->response->setStatusCode($status)->setJSON([
            'success' => true,
            'message' => $message,
            'errors'  => [],
            'data'    => $data,
            'meta'    => $meta,
        ]);
    }

    protected function failure(string $message, array|string $errors = [], int $status = 400): ResponseInterface
    {
        return $this->response->setStatusCode($status)->setJSON([
            'success' => false,
            'message' => $message,
            'errors'  => is_array($errors) ? $errors : ['general' => $errors],
            'data'    => [],
            'meta'    => null,
        ]);
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function config(string $key): ?array
    {
        return Resources::get($key);
    }

    protected function model(array $config): Model
    {
        $class = $config['model'];

        return new $class();
    }

    /**
     * @return array<string, mixed>
     */
    protected function payload(array $config, Model $model): array
    {
        $json = $this->request->getJSON(true);
        $input = is_array($json) ? $json : (array) $this->request->getPost();

        $data = [];

        foreach ($model->allowedFieldNames() as $field) {
            if (in_array($field, ['farm_id', 'created_at', 'updated_at', 'deleted_at'], true)) {
                continue;
            }

            if (in_array($field, $config['hidden_fields'] ?? [], true)) {
                continue;
            }

            if (array_key_exists($field, $input)) {
                $data[$field] = $input[$field];
            }
        }

        foreach ($model->allowedFieldNames() as $field) {
            if (str_starts_with($field, 'is_')) {
                $data[$field] = ! empty($input[$field]) ? 1 : 0;
            }
        }

        return $data;
    }

    protected function scopedBuilder(array $config, int $farmId): object
    {
        $builder = db_connect()->table($config['table'] . ' t');

        if (($config['farm'] ?? true)) {
            $builder->where('t.farm_id', $farmId);
        }

        return $builder;
    }

    /**
     * @param list<array<string, mixed>> $rows
     *
     * @return list<array<string, mixed>>
     */
    protected function attachLookups(array $rows, array $config, int $farmId): array
    {
        if ($rows === []) {
            return $rows;
        }

        $map = [
            'animal_id'   => ['animals', 'animal_code'],
            'customer_id' => ['customers', 'name'],
            'supplier_id' => ['suppliers', 'name'],
            'breed_id'    => ['animal_breeds', 'name'],
            'shed_id'     => ['sheds', 'name'],
        ];

        foreach (array_keys($rows[0]) as $column) {
            if (! str_ends_with($column, '_id') || ! isset($map[$column])) {
                continue;
            }

            [$table, $display] = $map[$column];
            $ids = array_values(array_unique(array_filter(array_map(static fn (array $row): int => (int) ($row[$column] ?? 0), $rows))));

            if ($ids === []) {
                continue;
            }

            $builder = db_connect()->table($table)->select('id, ' . $display . ' AS label')->whereIn('id', $ids);

            if (db_connect()->fieldExists('farm_id', $table) && ($config['farm'] ?? true)) {
                $builder->where('farm_id', $farmId);
            }

            $labels = [];
            foreach ($builder->get()->getResultArray() as $lookup) {
                $labels[(int) $lookup['id']] = $lookup['label'];
            }

            foreach ($rows as &$row) {
                $id = (int) ($row[$column] ?? 0);
                $row[$column . '_label'] = $labels[$id] ?? null;
            }
            unset($row);
        }

        return $rows;
    }
}
