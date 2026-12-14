<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class FeedRecipesModel extends BaseModel
{
    protected $table = 'feed_recipes';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id',
        'name',
        'animal_category_id',
        'instructions',
        'is_active',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'name' => 'required|max_length[150]',
        'animal_category_id' => 'permit_empty|integer',
        'instructions' => 'permit_empty',
        'is_active' => 'permit_empty|integer',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'name',
        'instructions',
    ];
}
