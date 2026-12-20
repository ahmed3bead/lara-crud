<?php

namespace Ahmed3bead\LaraCrud\Tests;

use Ahmed3bead\LaraCrud\BaseClasses\KeywordSearchFilter;
use Ahmed3bead\LaraCrud\BaseClasses\KeywordSearchFilterInTranslations;
use Ahmed3bead\LaraCrud\BaseClasses\KeywordSearchFilterInTranslationsWithRelation;
use Ahmed3bead\LaraCrud\Tests\Fixtures\Category;
use Ahmed3bead\LaraCrud\Tests\Fixtures\Post;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionMethod;
use Spatie\QueryBuilder\Filters\Filter;

/**
 * spatie/laravel-query-builder 7 declares Filter::__invoke(Builder, mixed $value, string): void;
 * a class that does not match fails to load.
 */
class KeywordFiltersTest extends TestCase
{
    /**
     * @return array<string, array{class-string}>
     */
    public static function filters(): array
    {
        return [
            'KeywordSearchFilter' => [KeywordSearchFilter::class],
            'KeywordSearchFilterInTranslations' => [KeywordSearchFilterInTranslations::class],
            'KeywordSearchFilterInTranslationsWithRelation' => [KeywordSearchFilterInTranslationsWithRelation::class],
        ];
    }

    /**
     * @param class-string $class
     */
    #[DataProvider('filters')]
    public function test_the_filter_matches_the_installed_filter_interface(string $class): void
    {
        $this->assertContains(Filter::class, class_implements($class));

        $invoke = new ReflectionMethod($class, '__invoke');
        $this->assertSame('mixed', (string) $invoke->getParameters()[1]->getType());
        $this->assertSame('void', (string) $invoke->getReturnType());
    }

    public function test_keyword_search_matches_any_field_case_insensitively(): void
    {
        $query = Post::query();

        (new KeywordSearchFilter(['name', 'status']))($query, 'DRAFT', 'keyword');

        $this->assertSame(['Alpha launch'], $query->pluck('name')->all());
    }

    public function test_keyword_search_accepts_an_array_value(): void
    {
        $query = Post::query();

        (new KeywordSearchFilter(['name']))($query, ['gamma'], 'keyword');

        $this->assertSame(['Gamma report'], $query->pluck('name')->all());
    }

    public function test_keyword_search_in_translations_matches_the_english_text(): void
    {
        $query = Post::query();

        (new KeywordSearchFilterInTranslations(['title']))($query, 'beta', 'keyword');

        $this->assertSame(['Beta match'], $query->pluck('name')->all());
    }

    public function test_keyword_search_with_relation_constrains_the_query_in_place(): void
    {
        $query = Post::query();

        (new KeywordSearchFilterInTranslationsWithRelation(['title'], 'category'))($query, 'NEWS', 'keyword');

        $sql = $query->toSql();
        $this->assertStringContainsString('exists', $sql);
        $this->assertStringContainsString('JSON_UNQUOTE(JSON_EXTRACT(`title`, \'$.en\')) LIKE ?', $sql);
        $this->assertSame(['%news%', '%news%'], $query->getBindings());
    }

    public function test_keyword_search_without_relation_constrains_the_query_in_place(): void
    {
        $query = Category::query();

        (new KeywordSearchFilterInTranslationsWithRelation(['title']))($query, 'Sport', 'keyword');

        $this->assertStringNotContainsString('exists', $query->toSql());
        $this->assertSame(['%sport%', '%sport%'], $query->getBindings());
    }
}
