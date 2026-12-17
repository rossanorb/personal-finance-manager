# Storage (`storage/`)

## Module Purpose

Writable runtime storage for application files, framework caches, sessions, compiled views, and logs. It is not a domain module and contains no application logic.

## Primary Responsibility

Provide isolated writable filesystem areas for Laravel and Octane runtime state.

## Existing Features

| Path | Current contents |
|---|---|
| `storage/app/private/` | Private application files; contains generated `lighthouse-schema.graphql` cache. |
| `storage/app/public/` | Publicly linkable files (empty; no `public/storage` link exists). |
| `storage/framework/cache/data/` | File cache payloads when the file store is used. |
| `storage/framework/sessions/` | File-based session data, if configured. |
| `storage/framework/testing/` | Test artifacts. |
| `storage/framework/views/` | Compiled Blade views (currently many compiled files exist locally). |
| `storage/logs/` | `laravel.log`, `octane-server-state.json`, and `swoole_http.log`. |

Runtime contents are ignored by Git; only `.gitignore` placeholders are tracked.

## Internal & External Dependencies

- Laravel filesystem abstraction and `config/filesystems.php`.
- Laravel cache, session, and view services.
- Laravel Octane/Swoole writes server state and Swoole logs here.
- Lighthouse caches the compiled schema via its schema cache path (observed at `storage/app/private/lighthouse-schema.graphql`).
- Docker entrypoint creates directories and chowns `storage` and `bootstrap/cache` to `appuser`.

## Related Modules

| Module | Relationship |
|---|---|
| `config/` | Defines disks, cache stores, session driver, and view compilation paths. |
| `bootstrap/` | Owns package/service/config manifests in `bootstrap/cache` (and Lighthouse cache config). |
| `public/` | Checks `storage/framework/maintenance.php`; serves linked public files if a storage link exists. |
| `docker/` | Entrypoint creates directories and sets ownership. |
| `resources/` | Blade views compile into `storage/framework/views`. |
| `app/Infrastructure/GraphQL/` | Lighthouse schema cache lives in `storage/app/private/`. |

## Entry Points

There are no PHP entry points, routes, or commands in this directory. Access is through filesystem paths resolved by Laravel helpers such as `storage_path()`.

## Key Flows

1. Blade renders a view and writes compiled output to `storage/framework/views`.
2. Session/cache writes go to the configured store (Redis in Docker; file stores remain available).
3. Exceptions/log records append to `storage/logs/laravel.log`.
4. Octane writes runtime state to `storage/logs/octane-server-state.json`; Swoole writes `swoole_http.log`.
5. Lighthouse caches the schema to `storage/app/private/lighthouse-schema.graphql` when schema caching is enabled.
6. Maintenance mode creates `storage/framework/maintenance.php`.

## Critical Files

| File | Summary |
|---|---|
| `app/.gitignore` | Keeps directories but ignores runtime contents. |
| `framework/.gitignore` | Ignores framework-generated files and caches. |
| `logs/.gitignore` | Ignores logs. |
| `logs/laravel.log` | Local runtime log; may contain sensitive request data. |
| `logs/octane-server-state.json` | Octane worker state snapshot. |
| `app/private/lighthouse-schema.graphql` | Generated Lighthouse schema cache. |

## Technical Notes & Identified Debt

- Log files and compiled/cached files currently exist locally; they are Git-ignored and must not be committed or shared.
- Directory permissions in the current checkout are world-writable (`rwxrwxrwx`); tighten to the application user and group.
- No log rotation or retention policy is configured.
- Redis is the configured session/cache backend in Docker, so file-based session/cache paths are fallback/unused unless configuration changes.
- No `storage:link` exists; `storage/app/public` is not web-accessible.
- Octane state and Swoole logs bypass Laravel's logging abstraction.
- Tests do not cover storage permissions or log hygiene.
