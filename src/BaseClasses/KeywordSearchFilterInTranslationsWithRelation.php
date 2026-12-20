<?php

namespace Ahmed3bead\LaraCrud\BaseClasses;

use Illuminate\Database\Eloquent\Builder;
use Spatie\QueryBuilder\Filters\Filter;

class KeywordSearchFilterInTranslationsWithRelation implements Filter
{
    public $fields = [];
    public $relationName;

    public function __construct(array $fields = ['name'], ?string $relationName = null)
    {
        $this->fields = $fields;
        $this->relationName = $relationName;
    }

    public function __invoke(Builder $query, mixed $value, string $property): void
    {
        $value = strtolower($value);

        if ($this->relationName) {
            $query->whereHas($this->relationName, function (Builder $query) use ($value) {
                $query->where(function (Builder $query) use ($value) {
                    foreach ($this->fields as $field) {
                        $query->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(`$field`, '$.en')) LIKE ?", ['%' . $value . '%'])
                            ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(`$field`, '$.ar')) LIKE ?", ['%' . $value . '%']);
                    }
                });
            });
        } else {
            $query->where(function (Builder $query) use ($value) {
                foreach ($this->fields as $field) {
                    $query->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(`$field`, '$.en')) LIKE ?", ['%' . $value . '%'])
                        ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(`$field`, '$.ar')) LIKE ?", ['%' . $value . '%']);
                }
            });
        }
    }
}
