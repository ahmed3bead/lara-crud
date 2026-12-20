<?php

namespace Ahmed3bead\LaraCrud\Tests;

use Ahmed3bead\LaraCrud\BaseClasses\BaseRepository;
use Ahmed3bead\LaraCrud\Tests\Fixtures\Category;
use Ahmed3bead\LaraCrud\Tests\Fixtures\Post;
use Ahmed3bead\LaraCrud\Tests\Fixtures\PostSelector;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Spatie\QueryBuilder\Exceptions\InvalidFilterQuery;
use Spatie\QueryBuilder\Exceptions\InvalidIncludeQuery;

/**
 * Runs on spatie/laravel-query-builder 6 and 7: version 7 takes the allowed
 * filters, fields, includes and default sort as variadic arguments only.
 */
class BaseRepositoryTest extends TestCase
{
    private function repository(): BaseRepository
    {
        return new BaseRepository(new Post(), new PostSelector());
    }

    public function test_paginate_without_parameters_sorts_newest_first(): void
    {
        $this->withQuery([]);

        $page = $this->repository()->paginate([]);

        $this->assertSame(3, $page->total());
        $this->assertSame(['Gamma report', 'Beta match', 'Alpha launch'], $page->pluck('name')->all());
    }

    public function test_paginate_works_for_a_model_with_the_default_empty_lists(): void
    {
        $this->withQuery([]);
        $selector = new class {
            public function listing(): array
            {
                return ['id', 'name', 'created_at'];
            }
        };

        $page = (new BaseRepository(new Category(), $selector))->paginate([]);

        $this->assertSame(['Sport', 'News'], $page->pluck('name')->all());
    }

    public function test_paginate_sorts_oldest_first_when_asked(): void
    {
        $this->withQuery(['sortAsc' => 1]);

        $page = $this->repository()->paginate(['sortAsc' => 1]);

        $this->assertSame(['Alpha launch', 'Beta match', 'Gamma report'], $page->pluck('name')->all());
    }

    public function test_paginate_applies_string_exact_nested_and_collection_filters(): void
    {
        $news = Category::where('name', 'News')->value('id');

        $this->withQuery(['filter' => ['name' => 'report']]);
        $this->assertSame(['Gamma report'], $this->repository()->paginate([])->pluck('name')->all());

        $this->withQuery(['filter' => ['status' => 'published']]);
        $this->assertSame(['Gamma report', 'Beta match'], $this->repository()->paginate([])->pluck('name')->all());

        $this->withQuery(['filter' => ['category_id' => $news]]);
        $this->assertSame(['Gamma report', 'Alpha launch'], $this->repository()->paginate([])->pluck('name')->all());

        $this->withQuery(['filter' => ['keyword' => 'MATCH']]);
        $this->assertSame(['Beta match'], $this->repository()->paginate([])->pluck('name')->all());

        $this->withQuery(['filter' => ['title_keyword' => 'alpha']]);
        $this->assertSame(['Alpha launch'], $this->repository()->paginate([])->pluck('name')->all());
    }

    public function test_paginate_rejects_a_filter_the_model_does_not_allow(): void
    {
        $this->withQuery(['filter' => ['created_at' => '2026-01-01']]);

        $this->expectException(InvalidFilterQuery::class);

        $this->repository()->paginate([]);
    }

    public function test_paginate_loads_an_allowed_include_and_skips_empty_entries(): void
    {
        $this->withQuery(['include' => 'category']);

        $page = $this->repository()->paginate([]);

        $this->assertTrue($page->first()->relationLoaded('category'));
        $this->assertSame('News', $page->first()->category->name);
    }

    public function test_paginate_rejects_an_include_the_model_does_not_allow(): void
    {
        $this->withQuery(['include' => 'author']);

        $this->expectException(InvalidIncludeQuery::class);

        $this->repository()->paginate([]);
    }

    public function test_paginate_selects_only_the_requested_fields(): void
    {
        $this->withQuery(['fields' => ['posts' => 'id,name']]);

        $post = $this->repository()->paginate([])->first();

        $this->assertSame(['id', 'name'], array_keys($post->getAttributes()));
    }

    public function test_paginate_keeps_the_request_query_in_the_links(): void
    {
        $this->withQuery(['filter' => ['status' => 'draft']]);

        $page = $this->repository()->paginate(['filter' => ['status' => 'draft']], 1);

        $this->assertSame(1, $page->total());
        $this->assertStringContainsString('filter', urldecode($page->url(1)));
    }

    public function test_all_applies_filters_and_default_sort(): void
    {
        $this->withQuery(['filter' => ['status' => 'published']]);

        $this->assertSame(['Gamma report', 'Beta match'], $this->repository()->all()->pluck('name')->all());
    }

    public function test_find_loads_an_allowed_include(): void
    {
        $id = Post::where('name', 'Beta match')->value('id');
        $this->withQuery(['include' => 'category']);

        $post = $this->repository()->find($id);

        $this->assertSame('Sport', $post->category->name);
        $this->assertSame(['id', 'name', 'status', 'category_id', 'created_at'], array_keys($post->getAttributes()));
    }

    public function test_find_fails_on_an_unknown_id(): void
    {
        $this->withQuery([]);

        $this->expectException(ModelNotFoundException::class);

        $this->repository()->find('01JUNKNOWNUNKNOWNUNKNOWN00');
    }

    public function test_minimal_list_with_filter_applies_where_limit_and_filters(): void
    {
        $news = Category::where('name', 'News')->value('id');
        $this->withQuery(['filter' => ['keyword' => 'a']]);

        $list = $this->repository()->minimalListWithFilter([], [['category_id', '=', $news]], 1);

        $this->assertSame(['Gamma report'], $list->pluck('name')->all());
        $this->assertSame(['id', 'name', 'category_id', 'created_at'], array_keys($list->first()->getAttributes()));
    }
}
