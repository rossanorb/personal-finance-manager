# Configuration (`config/`)

## Module Purpose

Contains Laravel framework configuration. All environment variable access MUST pass through this directory; application code uses `config()`.

## Primary Responsibility

Define runtime configuration for application, authentication, cache, database, filesystem, logging, mail, Octane, queues, services, and sessions.

## Existing Features

| File | Current configuration |
|---|---|
| `app.php` | Default application name, environment, debug, URL, timezone, locale, encryption key, and maintenance settings. |
| `auth.php` | Session guard `web`; Eloquent user provider using `App\Infrastructure\Database\Eloquent\UserModel` by default; password reset table `password_reset_tokens`; password timeout 10800 seconds. |
| `cache.php` | Default store from `CACHE_STORE` (fallback `database`); array, database, file, storage, memcached, Redis, DynamoDB, and Octane stores defined. |
| `database.php` | Default connection from `DB_CONNECTION`; SQLite, MySQL, MariaDB, PostgreSQL, SQL Server connections; Redis default database 0 and cache database 1 with application prefix. |
| `filesystems.php` | Local and public disks plus S3 driver configuration. |
| `logging.php` | `stack` channel with a `single` file channel and standard drivers. |
| `mail.php` | Default mailer from `MAIL_MAILER`; current `.env.example` uses the `log` driver. |
| `octane.php` | Server selection, HTTPS, listeners, warm/flush bindings, Swoole tables, cache table, watch paths, garbage collection, execution time, state file, and RoadRunner options. |
| `queue.php` | Default connection from `QUEUE_CONNECTION`; sync, database, beanstalkd, SQS, Redis, deferred, background, and failover connections; batching and failed-job settings. |
| `services.php` | Third-party service credentials (Postmark, Resend, SES, Slack). None are used by the MVP. |
| `session.php` | Session driver, lifetime 120 minutes, encryption, files path, connection/table, cache store, lottery, cookie, secure/HTTP-only/SameSite settings, and JSON serialization. |

`lighthouse.php` is published; `schema_path` points at `app/Infrastructure/GraphQL/schema.graphql`.

## Internal & External Dependencies

- `laravel/framework`.
- `laravel/octane` for `octane.php`.
- `nuwave/lighthouse` reads `config/lighthouse.php`.
- Environment variables from `.env` / `.env.example`.
- `App\Infrastructure\Database\Eloquent\UserModel` is referenced by `auth.php`.

## Related Modules

| Module | Relationship |
|---|---|
| `app/` | Reads configuration through the framework. |
| `app/Infrastructure/GraphQL/` | Schema path and GraphQL runtime settings are governed by `lighthouse.php`. |
| `database/` | Connections and Redis databases. |
| `docker/` | Provides environment values at runtime. |
| `tests/` | `phpunit.xml` overrides environment values for testing. |

## Entry Points

- Laravel's `config()` helper and configuration repository.
- Environment loading during bootstrap.
- `php artisan config:cache`, `config:clear`, and `optimize:clear`.

## Key Flows

1. Laravel loads environment variables.
2. Configuration files resolve values.
3. Services read configuration through `config()`.
4. In production, configuration is cached; after changes, caches are cleared and Octane is reloaded.

## Critical Files

| File | Summary |
|---|---|
| `auth.php` | Session guard and Eloquent user provider. |
| `database.php` | MySQL, SQLite, and Redis connection definitions. |
| `octane.php` | Swoole runtime and state-reset configuration. |
| `session.php` | Redis session driver and cookie security settings. |
| `queue.php` | Redis queue configuration with no worker. |
| `lighthouse.php` | GraphQL route, schema path, cache, and runtime defaults. |

## Technical Notes & Identified Debt

- `APP_TIMEZONE` is not configured; the business-day boundary is unresolved (A-030, Q-003).
- `octane.php` defaults the server to `roadrunner`, while `.env.example` sets `OCTANE_SERVER=swoole`; the effective server depends on the environment.
- `cache.php` falls back to `database` and `session.php` falls back to `database`, but the example environment selects Redis for both.
- `queue.php` falls back to `database` and the example selects Redis; no worker runs.
- GraphQL depth, complexity, and introspection settings in `config/lighthouse.php` still follow package defaults until tuned.
- No custom configuration for money, periods, or domain limits exists; such values SHOULD live in configuration once specified.
- Application code MUST NOT call `env()` directly outside this directory.
