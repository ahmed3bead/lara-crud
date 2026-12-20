# Changelog

## v0.9.2

### Fixed

- **`enforce` still dropped keys the request set itself on JSON requests.** A form request shares the JSON input bag with the request it was made from, so a `merge()` in `passedValidation()` also changed what 0.9.1 took as the client's input, and a `company_id` set from the authenticated user looked as if the client had sent it. The client's input is now read from the raw body (`getContent()` for JSON, the original form bag otherwise), plus the query string and files. `monitor` no longer reports those keys.

## v0.9.1

### Fixed

- **`enforce` dropped keys the form request set itself.** 0.9.0 kept only the keys `validated()` returned, so a value the request merged in `prepareForValidation()` or `passedValidation()`, such as a `company_id` or `vendor_id` taken from the authenticated user, was dropped and the row was saved without it. `enforce` now drops a top-level key only when the client sent it, no rule validated it, and the request left it as the client sent it. A key the request added or overwrote stays, with the request's value. `monitor` reports only the keys `enforce` would drop.

## v0.9.0

Two security changes. Both change behaviour, so this is a minor release; both have a setting.

### Changed

- **`create()` and `update()` save only validated fields** (`lara_crud.input_filter`, env `LARA_CRUD_INPUT_FILTER`, default `enforce`). `BaseController` passed `$request->all()` to the service, so a client could send a field the request has no rule for (`company_id`, `is_admin`, ...) and models with `$guarded = ['id']` saved it. The controller now keeps only the top-level keys that `validated()` returned. Their values are still taken from `all()`, so what `passedValidation()` merged (a hashed password, a `Point`) is kept: `validated()` alone would have stored the plain password.
  - `monitor` saves everything, as before, and logs a warning with the keys `enforce` would drop. It logs key names only, never values. Use it to find the requests that rely on a field without a rule before you switch to `enforce`.
  - `off` saves everything, as before.
  - Any other value counts as `enforce`.
  - Override `validatedInput()` to change what one controller saves.
- **`?getAllRecords` is capped** (`lara_crud.get_all_records_limit`, env `LARA_CRUD_GET_ALL_RECORDS_LIMIT`, default `1000`; `0` or less means no limit). Any client could add `?getAllRecords` to an index and download a whole table. The limit applies in the database query, and a response that hits it is logged as a warning.
  - The new `BaseService::allRecords($limit)` calls the service's own `all()` inside `BaseRepository::withAllLimit()`, which removes the limit afterwards, also on failure. Repositories live across requests under Octane, so the limit must not stay set.
  - A service that overrides `all()` keeps its behaviour. A repository that overrides `all()` is not capped unless it reads the limit itself.

### Upgrading

- A form request whose controller relies on a field without a rule loses that field under `enforce`. Set `LARA_CRUD_INPUT_FILTER=monitor` first, read the warnings, add the missing rules, then switch to `enforce`.
- A client that reads more than 1000 rows through `?getAllRecords` gets the first 1000. Raise `LARA_CRUD_GET_ALL_RECORDS_LIMIT` or page instead.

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
