<?php

namespace Ahmed3bead\LaraCrud\BaseClasses;

use Ahmed3bead\LaraCrud\BaseClasses\Hooks\ServiceHookTrait;
use Ahmed3bead\LaraCrud\BaseClasses\traits\ServiceTrait;

abstract class BaseService
{
    use ServiceTrait, ServiceHookTrait;

    private mixed $repository;

    private mixed $mapper = null;

    /** Resource class used for single-item responses (show, create, update). */
    protected string $resourceClass = '';

    /** Resource class used for collection responses (paginate, all). Falls back to $resourceClass. */
    protected string $listResourceClass = '';

    public function __construct(mixed $repository, mixed $mapper = null)
    {
        $this->setRepository($repository);
        $this->mapper = $mapper;
    }

    public function getMapper(): mixed
    {
        return $this->mapper;
    }

    public function setMapper(mixed $mapper): void
    {
        $this->mapper = $mapper;
    }

    /**
     * Web paginate with hook support
     */
    public function webPaginate($request)
    {
        return $this->executeWithHooks(
            'webPaginate',
            function() use ($request) {
                if ($request->has('listing')) {
                    return $this->getRepository()->minimalListWithFilter(limit: (int) $request->query('limit', 250));
                } else {
                    $data = $this->getRepository()->paginate(
                        $request->query(),
                        $request->query('perPage')
                    );
                    return $data;
                }
            },
            $request->query(),
            ['request' => $request, 'has_listing' => $request->has('listing')]
        );
    }

    /**
     * @return mixed
     */
    public function getRepository(): mixed
    {
        return $this->repository;
    }

    /**
     * @param mixed $repository
     */
    public function setRepository(mixed $repository): void
    {
        $this->repository = $repository;
    }

    /**
     * Paginate with hook support
     */
    public function paginate($request)
    {
        return $this->executeWithHooks(
            'paginate',
            function() use ($request) {
                $paginator = $this->getRepository()->paginate($request->query(), $request->query('perPage'));
                $resourceData = $this->getResourceByType('list', $paginator);

                // Mapper mode: fromPaginator() already returns ['items' => [...], 'meta' => [...]]
                if (is_array($resourceData) && array_key_exists('items', $resourceData) && array_key_exists('meta', $resourceData)) {
                    return $this->response()
                        ->setData($resourceData['items'])
                        ->setMeta($resourceData['meta'])
                        ->setStatusCode(HttpStatus::HTTP_OK);
                }

                // Resource/raw mode: build meta from the original paginator
                return $this->response()
                    ->setData($resourceData)
                    ->setMeta([
                        'currentPage' => $paginator->currentPage(),
                        'lastPage'    => $paginator->lastPage(),
                        'path'        => $paginator->path(),
                        'perPage'     => $paginator->perPage(),
                        'total'       => $paginator->total(),
                    ])
                    ->setStatusCode(HttpStatus::HTTP_OK);
            },
            $request->query(),
            ['request' => $request, 'per_page' => $request->query('perPage')]
        );
    }

    /**
     * Transform $data into the response representation for the given $type.
     *
     * Resolution order (first match wins):
     *
     *   1. MAPPER MODE — set via constructor:
     *        public function __construct(MyRepository $repo, MyDTOMapper $mapper)
     *        {
     *            parent::__construct($repo, $mapper);
     *        }
     *      Delegates to BaseDTOMapper::fromPaginator(), fromModel(),
     *      fromCollection(), or fromArray() based on the data type.
     *
     *   2. RESOURCE MODE — declare on the concrete service:
     *        protected string $resourceClass = MyResource::class;
     *      Wraps a single Model with new $resourceClass($data),
     *      or a collection/paginator with $resourceClass::collection($data).
     *
     *   3. RAW FALLBACK — returns $data as-is when neither mapper
     *      nor resourceClass is set.
     *
     * Override this method for full custom control per type ('show', 'list', 'index').
     */
    public function getResourceByType(string $type = 'index', mixed $data = null): mixed
    {
        // 1. Mapper mode (v0.3.x backwards-compatible)
        if ($this->getMapper() !== null) {
            if (is_null($data)) {
                return null;
            }

            if ($data instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator) {
                return $this->getMapper()->fromPaginator($data);
            }

            if ($data instanceof \Illuminate\Database\Eloquent\Model) {
                return $this->getMapper()->fromModel($data);
            }

            if ($data instanceof \Illuminate\Support\Collection) {
                return $this->getMapper()->fromCollection($data);
            }

            if (is_array($data)) {
                return $this->getMapper()->fromArray($data);
            }

            return $data;
        }

        // 2. Resource mode (Laravel API Resource)
        $class = match($type) {
            'list', 'index' => $this->listResourceClass ?: $this->resourceClass,
            default         => $this->resourceClass,
        };

        if ($class) {
            if (is_null($data)) {
                return null;
            }

            if ($data instanceof \Illuminate\Database\Eloquent\Model) {
                return new $class($data);
            }

            return $class::collection($data);
        }

        // 3. Raw fallback
        return $data;
    }

    /**
     * Web create with hook support
     */
    public function webCreate($data)
    {
        return $this->executeWithHooks(
            'webCreate',
            fn() => $this->getRepository()->create($data),
            $data,
            ['data' => $data]
        );
    }

    /**
     * Create with hook support
     */
    public function create($data)
    {
        return $this->executeWithHooks(
            'create',
            function() use ($data) {
                $created = $this->repository->create($data);
                $resourceData = $this->getResourceByType('show', $created);
                return $this->response()
                    ->setData($resourceData)
                    ->setStatusCode(HttpStatus::HTTP_OK);
            },
            $data,
            ['data' => $data]
        );
    }

    /**
     * Web update with hook support
     */
    public function webUpdate($data, $id)
    {
        return $this->executeWithHooks(
            'webUpdate',
            function() use ($data, $id) {
                $model = $this->getRepository()->find($id);
                return $this->getRepository()->update($model, $data);
            },
            $data,
            ['data' => $data, 'id' => $id]
        );
    }

    /**
     * Update with hook support
     */
    public function update($data, $id)
    {
        return $this->executeWithHooks(
            'update',
            function() use ($data, $id) {
                $model = $this->getRepository()->find($id);
                $updated = $this->getRepository()->update($model, $data);
                $resourceData = $this->getResourceByType('show', $updated->fresh());
                return $this->response()
                    ->setData($resourceData)
                    ->setStatusCode(HttpStatus::HTTP_OK);
            },
            $data,
            ['data' => $data, 'id' => $id]
        );
    }

    /**
     * Web delete with hook support
     */
    public function webDelete($id)
    {
        return $this->executeWithHooks(
            'webDelete',
            function() use ($id) {
                $model = $this->getRepository()->find($id);
                return $this->getRepository()->delete($model);
            },
            null,
            ['id' => $id]
        );
    }

    /**
     * Delete with hook support
     */
    public function delete($id)
    {
        return $this->executeWithHooks(
            'delete',
            function() use ($id) {
                $model = $this->getRepository()->find($id);
                $this->getRepository()->delete($model);
                return $this->response()
                    ->setData(['message' => 'Deleted successfully'])
                    ->setStatusCode(HttpStatus::HTTP_DELETED);
            },
            null,
            ['id' => $id]
        );
    }

    /**
     * Show with hook support
     */
    public function show($id)
    {
        return $this->executeWithHooks(
            'show',
            function() use ($id) {
                $model = $this->getRepository()->find($id);
                $resourceData = $this->getResourceByType('show', $model);

                return $this->response()->setData($resourceData)->setStatusCode(HttpStatus::HTTP_OK);
            },
            null,
            ['id' => $id]
        );
    }

    /**
     * Web show with hook support
     */
    public function webShow($id)
    {
        return $this->executeWithHooks(
            'webShow',
            fn() => $this->getRepository()->find($id),
            null,
            ['id' => $id]
        );
    }

    /**
     * Web all with hook support
     */
    public function webAll()
    {
        return $this->executeWithHooks(
            'webAll',
            fn() => $this->getResourceByType('list', $this->getRepository()->all())
        );
    }

    /**
     * all() for `?getAllRecords`: at most $limit rows. Calls this service's own all(), so
     * an override keeps its behaviour; the limit applies where the repository's all()
     * is BaseRepository's.
     */
    public function allRecords(int $limit)
    {
        $repository = $this->getRepository();

        if (!method_exists($repository, 'withAllLimit')) {
            return $this->all();
        }

        return $repository->withAllLimit($limit, fn () => $this->all());
    }

    /**
     * All with hook support
     */
    public function all()
    {
        return $this->executeWithHooks(
            'all',
            function() {
                $resourceData = $this->getResourceByType('list', $this->getRepository()->all());
                return $this->response()
                    ->setData($resourceData)
                    ->setStatusCode(HttpStatus::HTTP_OK);
            }
        );
    }

    /**
     * Override this method in your concrete services to register custom hooks
     *
     * Example:
     * protected function registerHooks(): void
     * {
     *     // Call parent to get default hooks
     *     parent::registerHooks();
     *
     *     // Add custom hooks
     *     $this->addServiceSyncHook('before', 'create', UserValidationHook::class);
     *     $this->addServiceQueuedHook('after', 'create', UserWelcomeEmailHook::class);
     * }
     */
    protected function registerHooks(): void
    {
        // Get configuration for this service
        $config = $this->getHookConfiguration();

        // Register hooks based on configuration
        $this->configureHooks($config);
    }

    /**
     * Override this method to provide service-specific hook configuration
     */
    protected function getServiceHookConfig(): array
    {
        return [
            'global' => true,      // Authentication, authorization, audit logging
            'crud' => true,        // Validation, notifications
            'performance' => false, // Performance monitoring hooks
            'caching' => false     // Cache management hooks
        ];
    }

    /**
     * Helper method to enable hooks for this service instance
     */
    public function enableHooks(bool $enabled = true): self
    {
        $this->enableServiceHooks($enabled);
        return $this;
    }

    /**
     * Helper method to disable hooks for this service instance
     */
    public function disableHooks(): self
    {
        return $this->enableHooks(false);
    }

    /**
     * Add a quick validation hook
     */
    protected function addValidationHook(string $method, string $hookClass, array $options = []): self
    {
        return $this->addServiceSyncHook('before', $method, $hookClass,
            array_merge(['priority' => 15], $options));
    }

    /**
     * Add a quick notification hook
     */
    protected function addNotificationHook(string $method, string $hookClass, array $options = []): self
    {
        return $this->addServiceQueuedHook('after', $method, $hookClass,
            array_merge(['priority' => 80], $options));
    }

    /**
     * Add a quick logging hook
     */
    protected function addLoggingHook(string $method, string $hookClass, array $options = []): self
    {
        return $this->addServiceQueuedHook('after', $method, $hookClass,
            array_merge(['priority' => 90], $options));
    }

    /**
     * Debug method to see all hooks registered for this service
     */
    public function debugHooks(): array
    {
        return $this->debugServiceHooks();
    }
}