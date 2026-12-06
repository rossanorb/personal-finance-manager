# Storage (`storage/`)

## Module Purpose

Writable runtime storage for application files, framework caches, sessions, compiled views, and logs. It is not a domain module and contains no application logic.

## Primary Responsibility

Provide isolated, writable filesystem areas for Laravel and Octane runtime state.

## Existing Features

| Path | Current contents |
|---|---|
| `storage/app/private/` | Private application files (empty). |
| `storage/app/public/` | Publicly linkable files (empty; no `public/storage` link exists). |
| `storage/framework/cache/data/` | File/database cache payloads when the file store is used. |
| `storage/framework/cache/locks/` | Cache locks. |
| `storage/framework/sessions/` | File-based session data, if configured. |
| `storage/framework/testing/` | Test artifacts. |
| `storage/framework/views/` | Compiled Blade views. |
| `storage/logs/` | `laravel.log`, `octane-server-state.json`, and `swoole_http.log`. |

All contents are ignored by Git; only `.gitignore` placeholders are tracked.

## Internal & External Dependencies

- Laravel filesystem abstraction and `config/filesystems.php`.
- Laravel cache, session, and view services (`config/cache.php`, `config/session.php`, `config/view.php`).
- Laravel Octane/Swoole writes server state and Swoole logs here.
- Docker entrypoint creates the directories and chowns `storage` and `bootstrap/cache` to `appuser`.

## Related Modules

| Module | Relationship |
|---|---|
| `config/` | Defines disks, cache stores, session driver, and view compilation paths. |
| `bootstrap/` | Owns cached configuration/route/service manifests in `bootstrap/cache`; not stored here. |
| `public/` | Checks `storage/framework/maintenance.php`; serves linked public files if a link exists. |
| `docker/` | Entrypoint creates directories and sets ownership. |
| `resources/` | Blade views compile into `storage/framework/views`. |

## Entry Points

There are no PHP entry points, routes, or commands in this directory. Access is through filesystem paths configured by Laravel; `helpers` such as `storage_path()` resolve them.

## Key Flows

1. A Blade view is rendered and its compiled form is written to `storage/framework/views`.
2. A session or cache write goes to the configured store (Redis in Docker; file storage remains available).
3. An exception or log record is appended to `storage/logs/laravel.log`.
4. Octane writes runtime state to `storage/logs/octane-server-state.json` and Swoole writes `swoole_http.log`.
5. Deployment or local maintenance creates `storage/framework/maintenance.php` to enable maintenance mode.

## Critical Files

| File | Summary |
|---|---|
| `app/.gitignore` | Keeps the directory but ignores private/public contents. |
| `framework/.gitignore` | Ignores framework-generated files and caches. |
| `logs/.gitignore` | Ignores all logs. |
| `logs/laravel.log` | Local runtime log; may contain sensitive request data. |
| `logs/octane-server-state.json` | Octane worker state snapshot. |

## Technical Notes & Identified Debt

- Log files currently exist locally and may contain sensitive data; they are Git-ignored and must never be committed or shared (R-012).
- Permissions are world-writable (`rwxrwxrwx`) in the current checkout; tighten to the application user and group.
- No log rotation or retention policy is configured (R-012).
- Redis is the configured session/cache backend in Docker, so file-based session and cache paths are fallback/unused unless configuration changes.
- No `storage:link` has been created; `storage/app/public` is not web-accessible yet.
- The Octane state file and Swoole log bypass Laravel's logging abstraction; review their retention and exposure.
- Tests do not cover storage permissions or log hygiene.
