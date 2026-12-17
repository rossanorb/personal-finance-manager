# Tests (`tests/`)

## Module Purpose

Contains the automated test suite for the implemented User/Auth slice and the Laravel scaffold.

## Primary Responsibility

Verify GraphQL contracts, login behavior, and login use-case edge cases, and prevent regressions through unit and feature tests.

## Existing Features

- `tests/Unit/ExampleTest.php`: asserts `true` is true.
- `tests/Feature/ExampleTest.php`: asserts `GET /` returns HTTP 200.
- `tests/Feature/GraphQL/UserQueryTest.php` (5 tests, using `RefreshDatabase` + `MakesGraphQLRequests`):
  - Find user by id (including timestamp fields).
  - Find user by email.
  - Return `null` when user is not found.
  - List users with pagination and `name` filter.
  - Paginate to the second page.
- `tests/Feature/GraphQL/LoginTest.php` (3 tests, using `RefreshDatabase` + `MakesGraphQLRequests`):
  - Authenticate user and return token; asserts token is a non-empty string, user payload, and `personal_access_tokens` row.
  - Reject invalid password with `errors.0.extensions.code = INVALID_CREDENTIALS` and no token rows.
  - Reject unknown email with `INVALID_CREDENTIALS`.
- `tests/Unit/Application/Auth/LoginUseCaseTest.php` (4 tests, plain PHPUnit with in-memory fakes):
  - Valid credentials return token + user.
  - Missing user throws `InvalidCredentialsException`.
  - Invalid password throws `InvalidCredentialsException`.
  - Missing stored password hash throws `InvalidCredentialsException`.
- `tests/TestCase.php`: base test case extending `Illuminate\Foundation\Testing\TestCase`.
- `phpunit.xml` (repo root): defines `Unit` and `Feature` suites, source coverage for `app/`, and testing env values.

No authorization, ownership, token-enforcement, registration, or financial-domain tests exist.

## Internal & External Dependencies

- `phpunit/phpunit` 12.5.43.
- `laravel/framework` test helpers (`RefreshDatabase`, HTTP testing).
- `nuwave/lighthouse` testing support (`MakesGraphQLRequests`).
- `mockery/mockery`, `nunomaduro/collision` available as dev dependencies.
- `phpunit.xml`:
  - `APP_ENV=testing`, `APP_MAINTENANCE_DRIVER=file`, `BCRYPT_ROUNDS=4`.
  - `BROADCAST_CONNECTION=null`, `CACHE_STORE=array`, `SESSION_DRIVER=array`, `QUEUE_CONNECTION=sync`, `MAIL_MAILER=array`.
  - `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`, `DB_URL=""`.
  - `PULSE_ENABLED=false`, `TELESCOPE_ENABLED=false`, `NIGHTWATCH_ENABLED=false`.
- Composer script `composer test` runs `config:clear`, then `php artisan test`.

## Related Modules

| Module | Relationship |
|---|---|
| `app/` | Covered by User GraphQL feature tests, login feature tests, and the login use-case unit test. |
| `app/Infrastructure/GraphQL/` | `UserQueryTest` exercises `user`/`users`; `LoginTest` exercises `login`. |
| `app/Application/Auth/` | `LoginUseCaseTest` exercises the login use case with fakes. |
| `app/Infrastructure/Database/` | Tests use `UserModel::factory()` and the repository via HTTP. |
| `database/` | Migrations and `UserFactory` are used by `RefreshDatabase`. |
| `routes/` | `Feature/ExampleTest` covers `/`. |
| `plugins/restclient/` | Manual requests mirror the automated GraphQL tests. |

## Entry Points

- `composer test`
- `php artisan test`
- `vendor/bin/phpunit`
- `vendor/bin/pint --test` (formatting check, not a test suite)

## Key Flows

1. PHPUnit boots the Laravel test application via `tests/TestCase.php`.
2. Feature tests send GraphQL requests (`MakesGraphQLRequests`) against SQLite in-memory and assert response paths/DB state.
3. Unit tests exercise pure Application logic with hand-written fakes.
4. Current result: 14 tests pass, 34 assertions pass.
5. PHPUnit emits a warning that it cannot write `.phpunit.result.cache` due to file permissions in this checkout; tests still pass.

## Critical Files

| File | Summary |
|---|---|
| `TestCase.php` | Base test case; no custom helpers. |
| `Unit/ExampleTest.php` | Placeholder unit test. |
| `Feature/ExampleTest.php` | Placeholder feature test for `/`. |
| `Feature/GraphQL/UserQueryTest.php` | User query feature tests with Lighthouse helper and `RefreshDatabase`. |
| `Feature/GraphQL/LoginTest.php` | Login feature tests including `INVALID_CREDENTIALS` error contract. |
| `Unit/Application/Auth/LoginUseCaseTest.php` | Pure login use-case tests with in-memory fakes. |
| `../phpunit.xml` | Test suites and testing environment. |

## Technical Notes & Identified Debt

- Coverage is limited to the User read slice and login; no tests cover unauthenticated access concerns, token enforcement, or financial domain flows (none implemented).
- No MySQL test job exists; SQLite in-memory cannot catch MySQL-specific behavior.
- No CI pipeline configuration runs the suite.
- `.phpunit.result.cache` is present at repo root but not writable by the current runtime user, causing a warning; fix ownership or configure a writable cache path.
- `vendor/bin/pint --test` currently reports formatting issues only in `config/lighthouse.php` (pre-existing).
