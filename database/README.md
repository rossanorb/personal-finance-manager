# Database (`database/`)

## Module Purpose

Holds Laravel database migrations, factories, and seeders. In the target Clean Architecture layout, migrations may move to `app/Infrastructure/Database/Migrations/`; factories and seeders are test/development fixtures.

## Primary Responsibility

Create and evolve the relational schema and provide test/development data fixtures.

## Existing Features

- Migration `0001_01_01_000000_create_users_table.php`:
  - Creates `users` with `id`, `name`, `email` (unique), `email_verified_at`, `password`, `remember_token`, and timestamps.
  - Creates `password_reset_tokens` with `email` (primary), `token`, and `created_at`.
  - Drops both tables in `down()`.
- `UserFactory`:
  - Generates a unique safe email, a name, a verified timestamp, a cached hashed password, and a random remember token.
  - Provides an `unverified()` state.
- `DatabaseSeeder`:
  - Creates a single user named `master` with email `master@master.com` and password `102030`.
  - Uses `WithoutModelEvents`.

No category, transaction, installment-plan, or report tables exist.

## Internal & External Dependencies

- `laravel/framework` — schema builder, Eloquent factories, seeding.
- `App\Infrastructure\Database\Eloquent\UserModel` — model targeted by the migration, factory, and seeder.
- `phpunit.xml` — uses SQLite in-memory for tests.
- `docker-compose.yml` — MySQL 5.7 service persists data in `./docker/mysql_data`.

## Related Modules

| Module | Relationship |
|---|---|
| `app/Infrastructure/Database/Eloquent/` | Maps to the `users` table and implements the domain repository contract. |
| `app/Infrastructure/GraphQL/` | Queries the `users` table through Application use cases and the repository adapter. |
| `config/database.php` | Defines MySQL and SQLite connections and Redis databases. |
| `docker/` | Provides the MySQL container and data volume. |
| `tests/` | Uses the schema with SQLite in-memory. |

## Entry Points

- `php artisan migrate` — applies migrations.
- `php artisan db:seed` — runs `DatabaseSeeder`.
- `Database\Factories\UserFactory` — used by tests and seeders.
- `php artisan migrate:fresh --seed` — development reset flow.

## Key Flows

1. Application startup (Docker entrypoint) runs `php artisan migrate --force`.
2. Eloquent factories create users for tests.
3. The seeder creates the development `master` user.
4. GraphQL `user`/`users` queries read the table through `EloquentUserRepository`.

## Critical Files

| File | Summary |
|---|---|
| `migrations/0001_01_01_000000_create_users_table.php` | Creates `users` and `password_reset_tokens`. |
| `factories/UserFactory.php` | Default user factory with an unverified state. |
| `seeders/DatabaseSeeder.php` | Creates the development `master` user. |

## Technical Notes & Identified Debt

- The seeder contains a weak development password and must not run in production (R-006).
- `password_reset_tokens` is unused while password reset is out of MVP scope (A-002, A-022).
- Only the default scaffold schema exists; categories, transactions, installment plans, and indexes are not implemented.
- Test database is SQLite in-memory; MySQL-specific features are prohibited unless a MySQL test job is added (AR-008, R-002).
- The target migration location conflicts with Laravel's default. The path must be decided before moving files or adding domain migrations (R-028).
- No data seeding for default categories is planned in the MVP (Q-004).
- `database/.gitignore` exists; the MySQL data directory is gitignored except `.gitkeep`.
