<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Generated from the database schema; keep in sync with migrations.
 */
class FeedRecipeItemsModel extends BaseModel
{
    protected $table = 'feed_recipe_items';

    protected $farmScoped = true;

    protected $allowedFields = [
        'farm_id',
        'recipe_id',
        'feed_product_id',
        'quantity_per_animal',
        'unit',
    ];

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'farm_id' => 'required|integer',
        'recipe_id' => 'required|integer',
        'feed_product_id' => 'required|integer',
        'quantity_per_animal' => 'required|numeric',
        'unit' => 'required|max_length[20]',
    ];

    /**
     * @var list<string>
     */
    protected $searchable = [
        'unit',
    ];
}
