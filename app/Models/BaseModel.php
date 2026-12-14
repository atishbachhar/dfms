<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

/**
 * Base model for every DFMS table.
 *
 * Farm-scoped models keep $farmScoped = true. Controllers must still resolve
 * the active farm server-side and pass it to forFarm(); a farm id coming from
 * the browser is never trusted directly.
 */
abstract class BaseModel extends Model
{
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;
    protected $useSoftDeletes   = false;
    protected $useTimestamps    = true;
    protected $dateFormat       = 'datetime';
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';
    protected $deletedField     = 'deleted_at';

    /**
     * Whether this model's table includes farm_id and must be tenant scoped.
     */
    protected $farmScoped = false;

    /**
     * Columns used by the generic module search box.
     *
     * @var list<string>
     */
    protected $searchable = [];

    /**
     * Restrict the current query to a farm. Returns $this for chaining.
     */
    public function forFarm(?int $farmId): static
    {
        if ($this->farmScoped && $farmId !== null) {
            $this->where($this->table . '.farm_id', $farmId);
        }

        return $this;
    }

    /**
     * Find a record by primary key, scoped to the farm when applicable.
     *
     * @return array<string, mixed>|null
     */
    public function findForFarm(int $id, int $farmId): ?array
    {
        $builder = $this->builder()->where($this->table . '.' . $this->primaryKey, $id);

        if ($this->farmScoped) {
            $builder->where($this->table . '.farm_id', $farmId);
        }

        $row = $builder->get()->getRowArray();

        return $row ?: null;
    }

    /**
     * @return list<string>
     */
    public function searchableColumns(): array
    {
        return $this->searchable;
    }

    /**
     * Fields that may be written through the API/CRUD layer.
     *
     * @return list<string>
     */
    public function allowedFieldNames(): array
    {
        return $this->allowedFields;
    }

    public function isFarmScoped(): bool
    {
        return (bool) $this->farmScoped;
    }

    /**
     * Apply a search term across the model's searchable columns.
     */
    public function applySearch(?string $term): static
    {
        $term = trim((string) $term);

        if ($term === '' || $this->searchable === []) {
            return $this;
        }

        $this->groupStart();

        foreach ($this->searchable as $index => $column) {
            $method = $index === 0 ? 'like' : 'orLike';
            $this->{$method}($this->table . '.' . $column, $term);
        }

        $this->groupEnd();

        return $this;
    }
}
