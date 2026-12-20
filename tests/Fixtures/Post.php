<?php

namespace Ahmed3bead\LaraCrud\Tests\Fixtures;

use Ahmed3bead\LaraCrud\BaseClasses\BaseModel;
use Ahmed3bead\LaraCrud\BaseClasses\KeywordSearchFilter;
use Ahmed3bead\LaraCrud\BaseClasses\KeywordSearchFilterInTranslations;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;
use Spatie\QueryBuilder\AllowedFilter;

class Post extends BaseModel
{
    protected $table = 'posts';

    protected $guarded = ['id'];

    protected $casts = ['title' => 'array'];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Mixes the shapes real models return: plain strings, AllowedFilter objects,
     * a nested array and a collection.
     */
    public static function getAllowedFilters(): array
    {
        return [
            'name',
            AllowedFilter::exact('status'),
            [AllowedFilter::exact('category_id')],
            new Collection([
                AllowedFilter::custom('keyword', new KeywordSearchFilter(['name', 'status'])),
                AllowedFilter::custom('title_keyword', new KeywordSearchFilterInTranslations(['title'])),
            ]),
        ];
    }

    public static function getAllowedIncludes(): array
    {
        return ['category', null];
    }

    public static function getAllowedFields(): array
    {
        return ['id', 'name', 'status', 'category_id', 'created_at'];
    }
}
