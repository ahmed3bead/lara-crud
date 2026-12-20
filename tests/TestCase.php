<?php

namespace Ahmed3bead\LaraCrud\Tests;

use Ahmed3bead\LaraCrud\LaraCrudServiceProvider;
use Ahmed3bead\LaraCrud\Tests\Fixtures\Category;
use Ahmed3bead\LaraCrud\Tests\Fixtures\Post;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Orchestra\Testbench\TestCase as Orchestra;
use Spatie\QueryBuilder\QueryBuilderServiceProvider;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [QueryBuilderServiceProvider::class, LaraCrudServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
    }

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('categories', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name');
            $table->json('title')->nullable();
            $table->timestamps();
        });

        Schema::create('posts', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('category_id')->nullable();
            $table->string('name');
            $table->string('status');
            $table->json('title')->nullable();
            $table->timestamps();
        });

        $news = Category::create(['name' => 'News', 'title' => ['en' => 'news', 'ar' => 'اخبار'], 'created_at' => '2026-01-01 00:00:00']);
        $sport = Category::create(['name' => 'Sport', 'title' => ['en' => 'sport', 'ar' => 'رياضة'], 'created_at' => '2026-01-02 00:00:00']);

        Post::create(['category_id' => $news->id, 'name' => 'Alpha launch', 'status' => 'draft', 'title' => ['en' => 'alpha', 'ar' => 'الف'], 'created_at' => '2026-01-01 00:00:00']);
        Post::create(['category_id' => $sport->id, 'name' => 'Beta match', 'status' => 'published', 'title' => ['en' => 'beta', 'ar' => 'باء'], 'created_at' => '2026-01-02 00:00:00']);
        Post::create(['category_id' => $news->id, 'name' => 'Gamma report', 'status' => 'published', 'title' => ['en' => 'gamma', 'ar' => 'جيم'], 'created_at' => '2026-01-03 00:00:00']);
    }

    /**
     * Makes the query builder read these query parameters, as a request would carry them.
     *
     * @param array<string, mixed> $query
     */
    protected function withQuery(array $query): void
    {
        $this->app->instance('request', Request::create('/posts', 'GET', $query));
    }
}
