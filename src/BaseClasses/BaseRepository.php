<?php

namespace Ahmed3bead\LaraCrud\BaseClasses;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use ReflectionMethod;
use Spatie\QueryBuilder\QueryBuilder;

class BaseRepository
{
    private mixed $model;

    private mixed $selector;

    /** Set only while withAllLimit() runs; repositories live across requests under Octane. */
    private ?int $allLimit = null;

    public function __construct($model, $selector)
    {
        $this->setModel($model);
        $this->setSelector($selector);
    }

    /**
     * @return mixed
     */
    public function getSelector(): mixed
    {
        return $this->selector;
    }

    /**
     * @param mixed $selector
     */
    public function setSelector(mixed $selector): void
    {
        $this->selector = $selector;
    }

    /**
     * @return mixed
     */
    public function getModel(): mixed
    {
        return $this->model;
    }

    /**
     * @param mixed $model
     */
    public function setModel(mixed $model): void
    {
        $this->model = $model;
    }

    public function paginate($requestQuery, $perPage = 20)
    {
        $sortAsc = (bool) ($requestQuery['sortAsc'] ?? false);
        $query = QueryBuilder::for($this->getModel()->select($this->columns($this->getSelector()->listing())));

        return $this->applyModelLists($query, $this->getModel()->getDefaultSort($sortAsc))
            ->paginate($perPage)
            ->appends($requestQuery);
    }

    public function all()
    {
        $query = QueryBuilder::for($this->getModel()->select($this->columns($this->getSelector()->listing())));
        $this->applyModelLists($query, $this->getModel()->getDefaultSort());

        if ($this->allLimit === null) {
            return $query->get();
        }

        $rows = $query->limit($this->allLimit + 1)->get();
        if ($rows->count() > $this->allLimit) {
            Log::warning('lara-crud: getAllRecords cut at the limit', [
                'repository' => static::class,
                'limit' => $this->allLimit,
            ]);
            $rows = $rows->take($this->allLimit)->values();
        }

        return $rows;
    }

    /**
     * Runs the callback with all() limited to $limit rows, then removes the limit
     * (also on failure). A subclass that overrides all() decides for itself.
     */
    public function withAllLimit(?int $limit, callable $callback): mixed
    {
        $previous = $this->allLimit;
        $this->allLimit = $limit !== null && $limit > 0 ? $limit : null;

        try {
            return $callback();
        } finally {
            $this->allLimit = $previous;
        }
    }

    public function find(string $id)
    {
        $query = QueryBuilder::for($this->getModel()->query())
            ->select($this->columns($this->getSelector()->show()));

        return $this->applyList($query, 'allowedIncludes', $this->getModel()->getAllowedIncludes())
            ->findOrFail($id);
    }

    public function create(array $data)
    {
        return $this->getModel()->create($data);
    }

    public function update($model, array $data)
    {
        $model->fill($data)->save();

        return $model;
    }

    public function delete($model)
    {
        return $model->delete();
    }

    public function getMinimalList()
    {
        return $this->getModel()->listing()->get();
    }

    public function minimalListWithFilter(
        array $with = [],
        array $where = [],
        int   $limit = 250
    ): Collection {
        $query = $this->getModel()->query();
        if (!empty($with) && empty($where)) {
            $query = $query->with($with);
        }
        if (!empty($where) && empty($with)) {
            $query = $query->where($where);
        }
        if (!empty($with) && !empty($where)) {
            $query = $query->with($with)->where($where);
        }

        $query = QueryBuilder::for($query)
            ->select($this->columns($this->getSelector()->minimum()))
            ->limit($limit);

        return $this->applyModelLists($query, $this->getModel()->getDefaultSort())
            ->get();
    }

    public function count(array $filters = []): int
    {
        $query = $this->getModel()->query();
        if (!empty($filters)) {
            $query->where($filters);
        }
        return $query->count();
    }

    public function exists(array $filters): bool
    {
        return $this->getModel()->where($filters)->exists();
    }

    public function findMany(array $ids): Collection
    {
        return $this->getModel()->findMany($ids);
    }

    public function createMany(array $records): bool
    {
        return $this->getModel()->insert($records);
    }

    public function findWhere(array $conditions): Collection
    {
        return $this->getModel()->where($conditions)->get();
    }

    public function firstWhere(array $conditions): ?Model
    {
        return $this->getModel()->where($conditions)->first();
    }

    /**
     * Applies the model's allowed filters, fields and includes, then the default sort,
     * in the order version 6 requires (fields before includes).
     */
    protected function applyModelLists(QueryBuilder $query, mixed $defaultSort): QueryBuilder
    {
        $this->applyList($query, 'allowedFilters', $this->getModel()->getAllowedFilters());
        $this->applyList($query, 'allowedFields', $this->getModel()->getAllowedFields());
        $this->applyList($query, 'allowedIncludes', $this->getModel()->getAllowedIncludes());

        return $this->applyList($query, 'defaultSort', $defaultSort);
    }

    /**
     * Calls one of the query builder's list methods (allowedFilters, allowedFields,
     * allowedIncludes, defaultSort) with the list a model returns.
     *
     * spatie/laravel-query-builder 7 takes these lists as variadic arguments only
     * (`allowedFilters(AllowedFilter|string ...$filters)`), so an array is a TypeError
     * there; versions 5 and 6 take an array. The list is flattened, its null and empty
     * string entries dropped, and passed in the form the installed version accepts.
     */
    protected function applyList(QueryBuilder $query, string $method, mixed $items): QueryBuilder
    {
        $list = static::flattenQueryList($items);

        return static::queryBuilderIsVariadic($method)
            ? $query->{$method}(...$list)
            : $query->{$method}($list);
    }

    /**
     * @return list<mixed>
     */
    protected static function flattenQueryList(mixed $items): array
    {
        if ($items === null || $items === '') {
            return [];
        }

        if (!is_iterable($items)) {
            return [$items];
        }

        $flat = [];
        foreach ($items as $item) {
            array_push($flat, ...static::flattenQueryList($item));
        }

        return $flat;
    }

    /**
     * Whether the installed query builder takes this method's list as variadic
     * arguments (version 7) rather than one array (versions 5 and 6). The answer
     * depends only on the installed package, so it is the same for every request.
     */
    protected static function queryBuilderIsVariadic(string $method): bool
    {
        static $variadic = [];

        return $variadic[$method] ??= (new ReflectionMethod(QueryBuilder::class, $method))->isVariadic();
    }

    /**
     * An empty selector compiles to `select  from …` (invalid SQL), because
     * Laravel only defaults to `*` when the column list is null. Generated
     * selectors are empty whenever the generator found no fields.
     */
    private function columns(array $columns): array
    {
        return $columns === [] ? ['*'] : $columns;
    }
}
