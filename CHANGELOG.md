# Changelog

## v0.8.2

Works with `spatie/laravel-query-builder` 7 as well as 5 and 6. The constraint stays `^5|^6|^7`.

### Fixed

- **query-builder 7: `BaseRepository` passed arrays.** Version 7 takes the allowed filters, fields, includes and default sort as variadic arguments only (`allowedFilters(AllowedFilter|string ...$filters)`), so `paginate()`, `all()`, `find()` and `minimalListWithFilter()` failed with a `TypeError`. The repository now flattens the model's lists (nested arrays and collections included, `null` and `''` dropped) and passes them the way the installed version takes them: spread on 7, one array on 5 and 6. The new protected `applyList()` and `applyModelLists()` do this for subclasses too.
- **query-builder 7: the keyword filters failed to load.** `KeywordSearchFilter`, `KeywordSearchFilterInTranslations` and `KeywordSearchFilterInTranslationsWithRelation` now declare `__invoke(Builder $query, mixed $value, string $property): void`, as version 7's `Filter` interface requires. The `WithRelation` filter no longer returns the builder (no version used the return value).
- **`tryAndResponse()` left the transaction open on an `Error`.** It caught only `\Exception`, so a `TypeError` or `Error` in the callback skipped the rollback, and a long-running worker (Octane) kept the open transaction for later requests. It now catches `\Throwable`, rolls back and rethrows.
- **Hook conditions crashed.** `BaseHookJob::shouldExecute()` called the stored condition array instead of its callable, so any hook using `addCondition()`, `onlyForMethods()`, `onlyForPhase()`, `onlyForUser()` or `onlyForModel()` threw an `Error`.
- **`localTimezone()` read `env('APP_TIMEZONE')`.** `env()` returns `null` once the configuration is cached. The three base models now use `config('app.timezone')`.
- **`BaseWebController` called `dd()`** in the `index()` and `store()` error paths, which stopped the request with a dump. The redirect with the error message that followed now runs.
- **Scopes:** `activeAndRecent()` called a scope that does not exist (`active`, now `isActive`); `isParent()` required an unused argument (now optional).
- **`BaseDTOMapper::fromArray()` and `fromCollection()`** used `self::`, so a subclass's `fromModel()` was never called. They now use `static::`.

### Added

- A PHPUnit suite (Orchestra Testbench, in-memory SQLite) covering the repository, the keyword filters and the fixes above, and a GitHub Actions matrix that runs it on query-builder 6 and 7.

### Changed

- `composer.json`: homepage and support URLs point to `ahmed3bead/lara-crud`; `composer test` runs PHPUnit; the Pest, PHPStan, Pint and Rector scripts that had no dev dependency behind them are removed.

## v0.8.1

### Fixed

- **Empty selectors produced invalid SQL.** `BaseRepository::paginate()`, `all()`, `find()` and `minimalListWithFilter()` passed the selector's column list straight to `select()`. A selector returning `[]` (the generator emits one when it finds no fields) compiled to `select  from …` and failed with MySQL error 1064. An empty list now falls back to `['*']`.

## v0.8.0

### Removed

- **Test stub generation.** The `lara-crud:unit-test` command and the test-generation prompt in `lara-crud:go` have been removed. The emitted stubs contained placeholder assertions, unfilled factory data, and incorrect route names, producing tests that either passed vacuously or errored on missing factories and routes. Projects should write tests tailored to their own domain.
