# Tests (`tests/`)

## Module Purpose

Contains the automated test suite. The target is to prove every acceptance criterion in `System_Purpose.md` and every domain algorithm from `System_Architecture.md`.

## Primary Responsibility

Verify application behavior through unit and feature tests and prevent regressions.

## Existing Features

- `tests/Unit/ExampleTest.php`: asserts that `true` is true.
- `tests/Feature/ExampleTest.php`: asserts that `GET /` returns HTTP 200.
- `tests/Feature/GraphQL/UserQueryTest.php`: covers find by id, find by email, not found, name filtering, and pagination for the User GraphQL queries.
- `tests/Feature/GraphQL/LoginTest.php`: covers successful login, token persistence, invalid password, and unknown email.
- `tests/Unit/Application/Auth/LoginUseCaseTest.php`: covers the login use case with in-memory repository, hasher, and token-issuer fakes.
- `tests/TestCase.php`: base test case extending Laravel's testing test case.
- `phpunit.xml` defines `Unit` and `Feature` suites, source coverage for `app/`, and testing environment values.

No authorization, ownership, or domain algorithm tests exist yet.

## Internal & External Dependencies

- `phpunit/phpunit` 12.5.43.
- `laravel/framework` test helpers.
- `mockery/mockery` and `nunomaduro/collision` for testing support.
- `phpunit.xml`:
  - `APP_ENV=testing`.
  - SQLite in-memory database.
  - Array cache and session.
  - Sync queue and array mail.
  - `BCRYPT_ROUNDS=4`.
- Composer script `composer test` clears configuration and runs `php artisan test`.

## Related Modules

| Module | Relationship |
|---|---|
| `app/` | Covered by the User GraphQL feature tests and the placeholder unit test. |
| `app/Infrastructure/GraphQL/` | `UserQueryTest` exercises `user`/`users`; `LoginTest` exercises `login`. |
| `app/Application/Auth/` | `LoginUseCaseTest` exercises the login use case with fakes. |
| `database/` | Migrations and `UserFactory` are used by `RefreshDatabase` in the GraphQL tests. |
| `routes/` | The example feature test covers `/`. |
| `SDD/System_Purpose.md` | Acceptance criteria map to planned tests. |
| `SDD/System_Architecture.md` | Defines the testing strategy (Appendix I). |

## Entry Points

- `composer test`
- `php artisan test`
- `vendor/bin/phpunit`
- `vendor/bin/pint --test` (formatting gate, not a test suite)

## Key Flows

1. PHPUnit boots the Laravel test application.
2. Feature tests send HTTP or GraphQL requests and assert responses and database state.
3. Unit tests exercise pure logic without a database.
4. Current results: 14 tests pass, 34 assertions pass.
5. PHPUnit cannot write `.phpunit.result.cache` in this workspace due to file ownership.

## Critical Files

| File | Summary |
|---|---|
| `TestCase.php` | Base test case; no custom helpers yet. |
| `Unit/ExampleTest.php` | Placeholder unit test. |
| `Feature/ExampleTest.php` | Placeholder feature test for `/`. |
| `Feature/GraphQL/UserQueryTest.php` | User query feature tests using `RefreshDatabase` and Lighthouse's test helper. |
| `Feature/GraphQL/LoginTest.php` | Login feature tests, including the `INVALID_CREDENTIALS` error contract. |
| `Unit/Application/Auth/LoginUseCaseTest.php` | Pure use-case tests with in-memory fakes. |
| `../phpunit.xml` | Test suites and testing environment. |

## Technical Notes & Identified Debt

- The suite covers the User read slice and the login flow; domain algorithms and registration remain untested.
- `RefreshDatabase` and `UserFactory` are used by the GraphQL tests.
- No ownership, authorization, or algorithm tests exist.
- No MySQL test job; SQLite in-memory diverges from MySQL 5.7 (R-002).
- No CI pipeline runs the tests (R-015).
- `.phpunit.result.cache` is not writable in this workspace; this is a local environment issue.
- Every acceptance criterion must map to at least one automated test before the MVP is considered done (AR-020, NFR-007).
