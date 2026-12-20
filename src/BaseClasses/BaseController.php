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
     * enforce drops a top-level key only when the client sent it, no rule validated it,
     * and the form request left it as the client sent it. So a field with no rule
     * (company_id, is_admin...) never reaches fill(), while what the request set itself
     * stays: a company_id merged from the authenticated user in prepareForValidation() or
     * passedValidation(), a hashed password, a Point. Values always come from all().
     * Override it to change what one controller saves.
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
        $sent = $this->clientInput($request);

        $unvalidated = [];
        foreach ($input as $key => $value) {
            $setByTheRequest = !array_key_exists($key, $sent) || $sent[$key] !== $value;
            if (!in_array($key, $allowed, true) && !$setByTheRequest) {
                $unvalidated[] = $key;
            }
        }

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

        return Arr::except($input, $unvalidated);
    }

    /**
     * What the client sent, before the form request changed anything. Read from the raw
     * sources, not from all(): a form request shares the JSON input bag with the request
     * it was made from, so a merge() in passedValidation() would show up there too.
     *
     * @return array<string, mixed>
     */
    protected function clientInput(mixed $request): array
    {
        $client = app('request');
        $source = $client instanceof Request ? $client : $request;

        if ($source->isJson()) {
            $body = json_decode((string) $source->getContent(), true);
            $body = is_array($body) ? $body : [];
        } else {
            $body = $source === $request ? $request->request->all() : $source->request->all();
        }

        return array_replace($source->query->all(), $body, $source->files->all());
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