# Bootstrap (`bootstrap/`)

## Module Purpose

Composes the Laravel application kernel and provider list. It bridges `public/index.php` and the framework runtime.

## Primary Responsibility

Configure the application container, routing, middleware, exception rendering, and service provider registration.

## Existing Features

- `bootstrap/app.php`:
  - Creates the application with `Application::configure(basePath: dirname(__DIR__))`.
  - Registers `routes/web.php`, `routes/console.php`, and the `/up` health endpoint.
  - Declares an empty `withMiddleware()` closure (no custom middleware).
  - Configures `withExceptions()` to render JSON when the request path is `api/*` or `expectsJson()`.
- `bootstrap/providers.php`:
  - Registers `App\Providers\AppServiceProvider` and `App\Infrastructure\Providers\DomainServiceProvider`.
- `bootstrap/cache/`:
  - Generated manifests (`packages.php`, `services.php`) and compiled Lighthouse schema cache (`lighthouse-schema.php`).

No custom middleware group, exception handler class, or route configuration exists.

## Internal & External Dependencies

- `laravel/framework` — application bootstrapping, routing, middleware pipeline, exception handling.
- `routes/web.php` and `routes/console.php`.
- `app/Providers/AppServiceProvider.php`.
- `app/Infrastructure/Providers/DomainServiceProvider.php`.
- `vendor/autoload.php` via `public/index.php`.
- `bootstrap/cache/` for package/service/Lighthouse caches.

## Related Modules

| Module | Relationship |
|---|---|
| `public/` | Loads `bootstrap/app.php` and handles requests. |
| `routes/` | Registered by `bootstrap/app.php`. |
| `app/Providers/` and `app/Infrastructure/Providers/` | Providers registered by `bootstrap/providers.php`. |
| `config/` | Loaded during bootstrap. |
| `storage/` | Stores runtime caches, sessions, compiled views, logs, and the Lighthouse schema cache path. |

## Entry Points

| Entry point | Purpose |
|---|---|
| `bootstrap/app.php` | Returns the configured `Application` instance. |
| `bootstrap/providers.php` | Returns the provider class list. |

## Key Flows

1. `public/index.php` requires `bootstrap/app.php`.
2. `Application::configure()` sets the base path and register routing/middleware/exception callbacks.
3. `withRouting()` wires web routes, console commands, and the `/up` health route.
4. `withExceptions()` defines JSON rendering for `api/*` or JSON-expecting requests.
5. `create()` builds the container and boots providers from `bootstrap/providers.php`, including the domain bindings.
6. Package discovery and Lighthouse schema caches may be read from `bootstrap/cache/`.

## Critical Files

| File | Summary |
|---|---|
| `app.php` | Application composition: routing, middleware, exceptions, health endpoint. |
| `providers.php` | Registers `AppServiceProvider` and `DomainServiceProvider`. |
| `cache/packages.php` | Generated package manifest; do not edit. |
| `cache/services.php` | Generated service manifest; do not edit. |
| `cache/lighthouse-schema.php` | Generated Lighthouse schema cache. |

## Technical Notes & Identified Debt

- The middleware closure is empty; no authentication, CORS, CSRF, or rate-limit middleware configuration exists in application code.
- JSON exception rendering targets `api/*` or JSON-expecting requests, while the domain API is `/graphql`; GraphQL errors are rendered by Lighthouse.
- `bootstrap/cache` must be writable by the runtime user; `docker/entrypoint.sh` chowns it to `appuser`.
- Cached manifests and the Lighthouse schema cache must be refreshed after configuration/schema changes (`php artisan optimize:clear`, etc.) and followed by an Octane reload.
- No tests target bootstrap configuration directly.
