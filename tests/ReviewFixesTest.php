<?php

namespace Ahmed3bead\LaraCrud\Tests;

use Ahmed3bead\LaraCrud\BaseClasses\BaseDTOMapper;
use Ahmed3bead\LaraCrud\BaseClasses\Hooks\BaseHookJob;
use Ahmed3bead\LaraCrud\BaseClasses\Hooks\HookContext;
use Ahmed3bead\LaraCrud\BaseClasses\traits\ServiceTrait;
use Ahmed3bead\LaraCrud\Tests\Fixtures\Post;
use Illuminate\Support\Facades\DB;
use TypeError;

class ReviewFixesTest extends TestCase
{
    public function test_try_and_response_rolls_back_on_an_error_that_is_not_an_exception(): void
    {
        $service = new class {
            use ServiceTrait;
        };

        try {
            $service->tryAndResponse(function () {
                Post::query()->update(['status' => 'changed']);

                throw new TypeError('boom');
            });
            $this->fail('The error was not rethrown.');
        } catch (TypeError) {
        }

        $this->assertSame(0, DB::transactionLevel());
        $this->assertSame(0, Post::where('status', 'changed')->count());
    }

    public function test_a_hook_condition_is_called_with_the_context(): void
    {
        $hook = new class extends BaseHookJob {
            public function __construct()
            {
                $this->onlyForMethods(['create']);
            }

            public function handle(HookContext $context): void
            {
            }
        };

        $context = fn (string $method) => new HookContext($method, 'after', [], [], null, new \stdClass());

        $this->assertTrue($hook->shouldExecute($context('create')));
        $this->assertFalse($hook->shouldExecute($context('update')));
    }

    public function test_is_parent_scope_needs_no_argument(): void
    {
        $this->assertStringContainsString('"parent_id" is null', Post::query()->isParent()->toSql());
    }

    public function test_active_and_recent_scope_uses_the_is_active_scope(): void
    {
        $sql = Post::query()->activeAndRecent()->toSql();

        $this->assertStringContainsString('"is_active" = ?', $sql);
        $this->assertStringContainsString('"created_at" >= ?', $sql);
    }

    public function test_from_array_calls_the_subclass_from_model(): void
    {
        $mapper = new class extends BaseDTOMapper {
            public function __construct()
            {
            }

            public static function fromModel($model, $listing = false): string
            {
                return 'mapped:' . $model->name;
            }
        };

        $this->assertSame(['mapped:Alpha launch'], $mapper::fromArray([Post::where('name', 'Alpha launch')->first()]));
    }
}
