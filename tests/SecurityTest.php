<?php

namespace Ahmed3bead\LaraCrud\Tests;

require_once __DIR__ . '/Fixtures/AppController.php';

use Ahmed3bead\LaraCrud\BaseClasses\BaseController;
use Ahmed3bead\LaraCrud\BaseClasses\BaseRepository;
use Ahmed3bead\LaraCrud\BaseClasses\BaseService;
use Ahmed3bead\LaraCrud\Tests\Fixtures\ListPostRequest;
use Ahmed3bead\LaraCrud\Tests\Fixtures\Post;
use Ahmed3bead\LaraCrud\Tests\Fixtures\PostRequest;
use Ahmed3bead\LaraCrud\Tests\Fixtures\PostSelector;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * 0.9.0: create()/update() save only validated keys (lara_crud.input_filter), and
 * `?getAllRecords` is capped (lara_crud.get_all_records_limit).
 */
class SecurityTest extends TestCase
{
    /** @var array<string, mixed>|null what the service was asked to save */
    public static ?array $saved = null;

    protected function setUp(): void
    {
        parent::setUp();
        self::$saved = null;
    }

    private function service(): BaseService
    {
        return new class(new BaseRepository(new Post(), new PostSelector())) extends BaseService {
            public function create($data)
            {
                SecurityTest::$saved = $data;

                return $this->response()->setData($data);
            }

            public function update($data, $id)
            {
                SecurityTest::$saved = $data;

                return $this->response()->setData($data);
            }
        };
    }

    private function controller(?BaseService $service = null): BaseController
    {
        return new class($service ?? $this->service()) extends BaseController {
            protected array $requestMap = [
                'index' => ListPostRequest::class,
                'create' => PostRequest::class,
                'update' => PostRequest::class,
            ];
        };
    }

    /**
     * @param array<string, mixed> $input
     */
    private function send(string $method, array $input, bool $json = false): void
    {
        $base = $json
            ? Request::create('/posts', $method, [], [], [], ['CONTENT_TYPE' => 'application/json'], json_encode($input))
            : Request::create('/posts', $method, $input);
        $this->app->instance('request', $base);
        $request = $this->app->make(PostRequest::class);

        $method === 'POST'
            ? $this->controller()->create($request)
            : $this->controller()->update($request, 'some-id');
    }

    public function test_enforce_saves_only_validated_keys_with_their_processed_values(): void
    {
        config(['lara_crud.input_filter' => 'enforce']);

        $this->send('POST', ['name' => 'A', 'password' => 'secret', 'company_id' => 'other-tenant', 'is_admin' => 1]);

        $this->assertSame(['name' => 'A', 'password' => 'hashed:secret'], self::$saved);
    }

    public function test_enforce_keeps_a_key_the_request_set_itself(): void
    {
        config(['lara_crud.input_filter' => 'enforce']);

        $this->send('POST', ['name' => 'A', 'owned' => 1]);

        $this->assertSame(['name' => 'A', 'owned' => 1, 'company_id' => 'company-of-the-user'], self::$saved);
    }

    public function test_enforce_keeps_the_server_value_when_the_request_overwrote_a_client_key(): void
    {
        config(['lara_crud.input_filter' => 'enforce']);

        $this->send('POST', ['name' => 'A', 'owned' => 1, 'company_id' => 'other-tenant']);

        $this->assertSame('company-of-the-user', self::$saved['company_id']);
    }

    public function test_monitor_does_not_report_a_key_the_request_set_itself(): void
    {
        config(['lara_crud.input_filter' => 'monitor']);
        Log::spy();

        $this->send('POST', ['name' => 'A', 'owned' => 1]);

        Log::shouldNotHaveReceived('warning');
    }

    public function test_enforce_keeps_a_key_the_request_set_itself_on_a_json_request(): void
    {
        config(['lara_crud.input_filter' => 'enforce']);

        $this->send('POST', ['name' => 'A', 'owned' => true], json: true);

        $this->assertSame('company-of-the-user', self::$saved['company_id'] ?? null);
    }

    public function test_enforce_drops_an_unvalidated_key_on_a_json_request(): void
    {
        config(['lara_crud.input_filter' => 'enforce']);

        $this->send('POST', ['name' => 'A', 'is_admin' => true], json: true);

        $this->assertSame(['name' => 'A'], self::$saved);
    }

    public function test_enforce_keeps_the_server_value_over_a_client_key_on_a_json_request(): void
    {
        config(['lara_crud.input_filter' => 'enforce']);

        $this->send('PUT', ['name' => 'A', 'owned' => true, 'company_id' => 'other-tenant'], json: true);

        $this->assertSame('company-of-the-user', self::$saved['company_id'] ?? null);
    }

    public function test_monitor_does_not_report_a_key_the_request_set_itself_on_a_json_request(): void
    {
        config(['lara_crud.input_filter' => 'monitor']);
        Log::spy();

        $this->send('POST', ['name' => 'A', 'owned' => true], json: true);

        Log::shouldNotHaveReceived('warning');
    }

    public function test_enforce_also_applies_to_update(): void
    {
        config(['lara_crud.input_filter' => 'enforce']);

        $this->send('PUT', ['name' => 'B', 'company_id' => 'other-tenant']);

        $this->assertSame(['name' => 'B'], self::$saved);
    }

    public function test_enforce_is_the_default_and_an_unknown_mode_counts_as_enforce(): void
    {
        $this->assertSame('enforce', config('lara_crud.input_filter'));

        config(['lara_crud.input_filter' => 'typo']);
        $this->send('POST', ['name' => 'A', 'company_id' => 'x']);

        $this->assertSame(['name' => 'A'], self::$saved);
    }

    public function test_monitor_keeps_everything_and_logs_the_key_names_only(): void
    {
        config(['lara_crud.input_filter' => 'monitor']);
        Log::spy();

        $this->send('POST', ['name' => 'A', 'company_id' => 'secret-value']);

        $this->assertSame(['name' => 'A', 'company_id' => 'secret-value'], self::$saved);
        Log::shouldHaveReceived('warning')->once()->withArgs(function (string $message, array $context) {
            return str_contains($message, 'unvalidated input')
                && $context['keys'] === ['company_id']
                && $context['action'] === 'create'
                && !str_contains(json_encode($context), 'secret-value');
        });
    }

    public function test_monitor_logs_nothing_when_every_key_is_validated(): void
    {
        config(['lara_crud.input_filter' => 'monitor']);
        Log::spy();

        $this->send('POST', ['name' => 'A']);

        Log::shouldNotHaveReceived('warning');
    }

    public function test_off_saves_everything(): void
    {
        config(['lara_crud.input_filter' => 'off']);

        $this->send('POST', ['name' => 'A', 'company_id' => 'x']);

        $this->assertSame(['name' => 'A', 'company_id' => 'x'], self::$saved);
    }

    /**
     * @return list<string>
     */
    private function getAllRecords(?BaseService $service = null): array
    {
        $this->app->instance('request', Request::create('/posts', 'GET', ['getAllRecords' => 1]));
        $request = $this->app->make(ListPostRequest::class);

        return collect($this->controller($service)->index($request)->getData())->pluck('name')->all();
    }

    public function test_get_all_records_is_capped_and_logged_when_cut(): void
    {
        config(['lara_crud.get_all_records_limit' => 2]);
        Log::spy();

        $this->assertSame(['Gamma report', 'Beta match'], $this->getAllRecords());
        Log::shouldHaveReceived('warning')->once()->withArgs(fn (string $message, array $context) => str_contains($message, 'getAllRecords') && $context['limit'] === 2);
    }

    public function test_get_all_records_under_the_limit_is_not_logged(): void
    {
        config(['lara_crud.get_all_records_limit' => 3]);
        Log::spy();

        $this->assertCount(3, $this->getAllRecords());
        Log::shouldNotHaveReceived('warning');
    }

    public function test_get_all_records_limit_zero_means_no_limit(): void
    {
        config(['lara_crud.get_all_records_limit' => 0]);

        $this->assertCount(3, $this->getAllRecords());
    }

    public function test_the_default_limit_is_1000(): void
    {
        $this->assertSame(1000, config('lara_crud.get_all_records_limit'));
    }

    public function test_the_limit_is_removed_after_the_call_even_when_it_fails(): void
    {
        $repository = new BaseRepository(new Post(), new PostSelector());
        $this->app->instance('request', Request::create('/posts', 'GET'));

        $this->assertCount(1, $repository->withAllLimit(1, fn () => $repository->all()));
        $this->assertCount(3, $repository->all());

        try {
            $repository->withAllLimit(1, fn () => throw new RuntimeException('boom'));
        } catch (RuntimeException) {
        }
        $this->assertCount(3, $repository->all());
    }

    public function test_a_service_that_overrides_all_keeps_its_behaviour(): void
    {
        config(['lara_crud.get_all_records_limit' => 1]);
        $service = new class(new BaseRepository(new Post(), new PostSelector())) extends BaseService {
            public function all()
            {
                return $this->response()->setData(Post::query()->where('status', 'published')->orderBy('name')->get());
            }
        };

        $this->assertSame(['Beta match', 'Gamma report'], $this->getAllRecords($service));
    }
}
