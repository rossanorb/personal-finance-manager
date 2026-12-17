# Configuration (`config/`)

## Module Purpose

Contains Laravel framework and package configuration files. Application code reads runtime configuration through `config()`; environment variable access belongs here.

## Primary Responsibility

Define runtime configuration for application, authentication, cache, database, filesystems, GraphQL, hashing, logging, mail, Octane, queues, Sanctum, services, and sessions.

## Existing Features

| File | Current configuration |
|---|---|
| `app.php` | Default application name, environment, debug, URL, timezone, locale, encryption key, and maintenance settings. |
| `auth.php` | Session guard `web`; Eloquent provider using `App\Infrastructure\Database\Eloquent\UserModel`; password reset table `password_reset_tokens`; password timeout 10800 seconds. |
| `cache.php` | Default store from `CACHE_STORE` (fallback `database`); array, database, file, storage, memcached, Redis, DynamoDB, and Octane stores. |
| `database.php` | Default connection from `DB_CONNECTION`; SQLite, MySQL, MariaDB, PostgreSQL, SQL Server; Redis databases 0/1 with application prefix. |
| `filesystems.php` | Local and public disks plus S3 driver configuration. |
| `lighthouse.php` | Published Lighthouse config: HTTP route (default `/graphql`), `schema_path` set to `app/Infrastructure/GraphQL/schema.graphql`, `guards = null`, depth/complexity disabled, introspection enabled unless `LIGHTHOUSE_SECURITY_DISABLE_INTROSPECTION=true`; namespace defaults still reference `App\GraphQL\*`. |
| `logging.php` | `stack` channel with single file channel and standard drivers. |
| `mail.php` | Default mailer from `MAIL_MAILER`; `.env.example` uses `log`. |
| `octane.php` | Server selection, HTTPS, listeners, warm/flush bindings, Swoole tables, cache table, watch paths, garbage collection, execution time, state file, and RoadRunner options; default server `roadrunner` while `.env.example` sets `OCTANE_SERVER=swoole`. |
| `queue.php` | Default connection from `QUEUE_CONNECTION` (fallback `database`); sync, database, SQS, Redis, deferred, background, failover; batching and failed-job settings. |
| `sanctum.php` | Stateful domains defaults, `guard = ['web']`, `expiration = null`, token prefix from `SANCTUM_TOKEN_PREFIX` (empty), middleware and cookie settings. |
| `services.php` | Third-party service credentials (Postmark, Resend, SES, Slack); none referenced by application code. |
| `session.php` | Driver, 120-minute lifetime, encryption, path, connection/table, cache store, lottery, cookie settings, JSON serialization. |

Note: `config/hashing.php` and `config/view.php` are not published; framework defaults apply.

## Internal & External Dependencies

- `laravel/framework`.
- `laravel/octane` for `octane.php`.
- `laravel/sanctum` for `sanctum.php`.
- `nuwave/lighthouse` reads `config/lighthouse.php`.
- Environment variables from `.env` / `.env.example`.
- `App\Infrastructure\Database\Eloquent\UserModel` referenced by `auth.php`.

## Related Modules

| Module | Relationship |
|---|---|
| `app/` | Reads configuration through the framework. |
| `app/Infrastructure/GraphQL/` | Schema path and GraphQL runtime settings are governed by `lighthouse.php`. |
| `app/Infrastructure/Security/` | Token behavior is governed by `sanctum.php`; hash verification by framework hashing defaults. |
| `database/` | Database connections and Redis databases. |
| `docker/` | Supplies environment values at runtime. |
| `tests/` | `phpunit.xml` overrides environment values for testing. |

## Entry Points

- Laravel `config()` helper and configuration repository.
- Environment loading during bootstrap.
- `php artisan config:cache`, `config:clear`, and `optimize:clear`.
- `php artisan lighthouse:cache` / `lighthouse:clear-cache` for the schema cache.

## Key Flows

1. Laravel loads environment variables.
2. Configuration files resolve values.
3. Services (auth, database, Lighthouse, Sanctum, Octane) read configuration through `config()`.
4. In optimized deployments, configuration is cached; caches are cleared and Octane reloaded after changes.

## Critical Files

| File | Summary |
|---|---|
| `auth.php` | Session guard and Eloquent user provider. |
| `database.php` | MySQL, SQLite, and Redis connection definitions. |
| `lighthouse.php` | GraphQL route, schema path, cache, auth guards, and security limits. |
| `sanctum.php` | Sanctum guards, token expiration (`null`), and stateful domains. |
| `octane.php` | Swoole/RoadRunner runtime and state-reset configuration. |
| `session.php` | Session driver and cookie security settings. |
| `queue.php` | Queue connection settings; no worker runs. |

## Technical Notes & Identified Debt

- `APP_TIMEZONE` is not set in `.env.example`; the framework default applies.
- `octane.php` defaults to `roadrunner`, while the Docker entrypoint explicitly starts Swoole and `.env.example` sets `OCTANE_SERVER=swoole`.
- `.env.example` commits a concrete `APP_KEY` and database credentials (`root`/`102030`), and `docker-compose.yml` hard-codes the MySQL root password; these values must not be reused in shared environments.
- `auth.php` defines only the `web` session guard; no `sanctum` guard is listed there, and Lighthouse `guards` is `null`.
- `sanctum.expiration` is `null`, so issued tokens do not expire.
- `lighthouse.namespaces` still default to `App\GraphQL\*` even though resolvers live under `App\Infrastructure\GraphQL`; schema directives use fully-qualified resolver class names, avoiding runtime failure.
- GraphQL query depth and complexity limits are disabled; introspection is enabled by default.
- Queue connection points to Redis in `.env.example`, but no worker service exists.
