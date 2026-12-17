# Database (`database/`)

## Module Purpose

Holds Laravel database migrations, factories, and seeders. Migrations define the relational schema; factories and seeders provide test and development data.

## Primary Responsibility

Create and evolve the database schema and supply fixtures for tests and local development.

## Existing Features

- Migration `0001_01_01_000000_create_users_table.php`:
  - Creates `users`: `id`, `name`, `email` (unique), nullable `email_verified_at`, `password`, `remember_token`, `timestamps`.
  - Creates `password_reset_tokens`: `email` (primary), `token`, nullable `created_at`.
  - Drops both tables in `down()`.
- Migration `2026_12_06_233030_create_personal_access_tokens_table.php` (Sanctum):
  - Creates `personal_access_tokens`: `id`, `morphs('tokenable')`, `name` (text), `token` (string 64, unique), nullable `abilities` (text), nullable `last_used_at`, nullable `expires_at` (indexed), `timestamps`.
  - Drops the table in `down()`.
- `UserFactory`:
  - Model `App\Infrastructure\Database\Eloquent\UserModel`.
  - Default state: fake name, unique safe email, current `email_verified_at`, cached `Hash::make('password')`, random `remember_token`.
  - `unverified()` state sets `email_verified_at` to `null`.
- `DatabaseSeeder`:
  - Uses `WithoutModelEvents`.
  - Creates one user via factory: name `master`, email `master@master.com`, password `102030` (hashed by the model cast).
  - Commented-out example factory line for 10 users.

No category, transaction, installment-plan, or report tables exist.

## Internal & External Dependencies

- `laravel/framework` — schema builder, Eloquent factories, seeding, `WithoutModelEvents`.
- `fakerphp/faker` — fake data in `UserFactory`.
- `laravel/sanctum` — expected schema for `personal_access_tokens`.
- `App\Infrastructure\Database\Eloquent\UserModel` — model targeted by migration, factory, and seeder.
- `phpunit.xml` — SQLite in-memory database for tests.
- `docker-compose.yml` — MySQL 5.7 service persisting data in `./docker/mysql_data`.

## Related Modules

| Module | Relationship |
|---|---|
| `app/Infrastructure/Database/` | Maps `users` via `UserModel` and implements `UserRepositoryInterface`. |
| `app/Infrastructure/Security/` | Sanctum token issuance writes to `personal_access_tokens`. |
| `app/Infrastructure/GraphQL/` | Queries `users` through use cases and the repository adapter. |
| `config/database.php` | Defines MySQL, SQLite, and Redis connections. |
| `docker/` | Provides the MySQL container and bind-mounted data directory. |
| `tests/` | Uses migrations and `UserFactory` under `RefreshDatabase`. |

## Entry Points

- `php artisan migrate` — applies migrations.
- `php artisan db:seed` — runs `DatabaseSeeder`.
- `Database\Factories\UserFactory` — used by tests and seeders.
- `php artisan migrate:fresh --seed` — local reset flow.
- `docker/entrypoint.sh` runs `php artisan migrate --force` on startup.

## Key Flows

1. Docker entrypoint applies migrations before starting Octane.
2. Eloquent factories create users for feature/unit fixtures.
3. The seeder creates the development `master` user used by `plugins/restclient/user.graphql.http`.
4. GraphQL `user`/`users` queries read the table via `EloquentUserRepository`.
5. `login` inserts a row into `personal_access_tokens` through Sanctum.

## Critical Files

| File | Summary |
|---|---|
| `migrations/0001_01_01_000000_create_users_table.php` | Creates `users` and `password_reset_tokens`. |
| `migrations/2026_12_06_233030_create_personal_access_tokens_table.php` | Creates `personal_access_tokens` for Sanctum tokens. |
| `factories/UserFactory.php` | Default user factory with an `unverified()` state. |
| `seeders/DatabaseSeeder.php` | Creates the development `master` user. |

## Technical Notes & Identified Debt

- `DatabaseSeeder` contains a weak development credential (`master@master.com` / `102030`) and must not be run against shared or production databases.
- `password_reset_tokens` exists but no password-reset flow uses it.
- `personal_access_tokens.expires_at` is nullable and no expiry is set because `config/sanctum.php` has `expiration = null`.
- Only the default auth/Sanctum schema exists; no indices beyond unique email, tokenable morph, and expires_at index.
- Tests use SQLite in-memory; database portability is required for MySQL 5.7 compatibility.
- `database/.gitignore` ignores local SQLite data; `docker/mysql_data` is intended to be Git-ignored aside from placeholders.
- No seeding of domain categories or other financial data exists.
