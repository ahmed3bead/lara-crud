<?php

namespace Ahmed3bead\LaraCrud\BaseClasses;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;

class BaseController extends Controller
{
    protected array $requestMap = [];
    private mixed $service;

    public function __construct($service)
    {
        $this->setService($service);
    }

    public function index(FormRequest $request, $perPage = 20)
    {
        $resolvedRequest = $this->resolveRequest('index');
        if ($request->has('getAllRecords')) {
            $limit = (int) config('lara_crud.get_all_records_limit', 1000);
            $service = $this->getService();

            return $service->tryAndResponse(fn() => $limit > 0 && method_exists($service, 'allRecords')
                ? $service->allRecords($limit)
                : $service->all());
        }
        return $this->getService()->tryAndResponse(fn() => $this->getService()->paginate($resolvedRequest));
    }

    /**
     * @return mixed
     */
    public function getService(): mixed
    {
        return $this->service;
    }

    /**
     * @param mixed $service
     */
    public function setService(mixed $service): void
    {
        $this->service = $service;
    }

    public function create(FormRequest $request)
    {
        $resolvedRequest = $this->resolveRequest('create');
        $input = $this->validatedInput($resolvedRequest, 'create');
        return $this->getService()->tryAndResponse(fn() => $this->getService()->create($input));
    }

    public function update(FormRequest $request, $id)
    {
        $resolvedRequest = $this->resolveRequest('update');
        $input = $this->validatedInput($resolvedRequest, 'update');
        return $this->getService()->tryAndResponse(fn() => $this->getService()->update($input, $id));
    }

    public function delete(FormRequest $request, $id)
    {
        $this->resolveRequest('delete');
        return $this->getService()->tryAndResponse(fn() => $this->getService()->delete($id));
    }

    public function show(FormRequest $request, $id)
    {
        $this->resolveRequest(isset($this->requestMap['show']) ? 'show' : 'view');
        return $this->getService()->tryAndResponse(fn() => $this->getService()->show($id));
    }

    /**
     * The input create() and update() save, per `lara_crud.input_filter`.
     *
     * The values come from all(), so what passedValidation() merged (a hashed password,
     * a Point) is kept; enforce keeps only the top-level keys validated() returned, so a
     * field with no rule (company_id, is_admin...) never reaches fill(). Override it to
     * change what one controller saves.
     *
     * @return array<string, mixed>
     */
    protected function validatedInput(mixed $request, string $action): array
    {
        $input = $request->all();
        $mode = config('lara_crud.input_filter', 'enforce');

        if ($mode === 'off' || !method_exists($request, 'validated')) {
            return $input;
        }

        $allowed = array_keys($request->validated());
        $unvalidated = array_values(array_diff(array_keys($input), $allowed));

        if ($unvalidated === []) {
            return $input;
        }

        if ($mode === 'monitor') {
            Log::warning('lara-crud: unvalidated input would be dropped', [
                'controller' => static::class,
                'action' => $action,
                'request' => get_class($request),
                'keys' => $unvalidated,
            ]);

            return $input;
        }

        return Arr::only($input, $allowed);
    }

    /**
     * Resolve a request class from the requestMap, throwing a clear error when missing.
     */
    private function resolveRequest(string $key): mixed
    {
        if (!isset($this->requestMap[$key])) {
            throw new \RuntimeException("No request class mapped for action '{$key}' in " . static::class);
        }
        return resolve($this->requestMap[$key]);
    }
}