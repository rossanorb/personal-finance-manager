# Bootstrap (`bootstrap/`)

## Module Purpose

Composes the Laravel application kernel and provider list. It is the bridge between the public front controller and the framework runtime.

## Primary Responsibility

Configure the application container, routing, middleware, exception rendering, and service provider registration.

## Existing Features

- `bootstrap/app.php` creates the application with `Application::configure(basePath: dirname(__DIR__))`.
- Registers `routes/web.php`, `routes/console.php`, and the `/up` health endpoint.
- Declares an empty middleware configuration closure.
- Renders JSON exceptions when the request is under `api/*` or explicitly expects JSON.
- `bootstrap/providers.php` registers `App\Providers\AppServiceProvider`.
- `bootstrap/cache/` holds generated package discovery and service manifests (`packages.php`, `services.php`).

No custom middleware, exception handler class, or route group is configured; only the JSON rendering condition is defined.

## Internal & External Dependencies

- `laravel/framework` application bootstrapping, routing, middleware pipeline, and exception handling.
- `routes/web.php` and `routes/console.php`.
- `app/Providers/AppServiceProvider.php` and `app/Infrastructure/Providers/DomainServiceProvider.php`.
- Composer autoloader via `vendor/autoload.php`.
- `bootstrap/cache/` for cached package, service, config, and route manifests.
- `bootstrap/providers.php` for provider discovery.

## Related Modules

| Module | Relationship |
|---|---|
| `public/` | Loads `bootstrap/app.php` and handles the request. |
| `routes/` | Registered by `bootstrap/app.php`. |
| `app/Providers/` | Registered by `bootstrap/providers.php`. |
| `app/Infrastructure/Providers/` | Provides the domain repository binding registered here. |
| `config/` | Read during application bootstrap. |
| `storage/` | Stores runtime caches, sessions, compiled views, and logs. |

## Entry Points

| Entry point | Purpose |
|---|---|
| `bootstrap/app.php` | Returns the configured `Application` instance. |
| `bootstrap/providers.php` | Returns the provider class list. |

Both are PHP files loaded by the framework; there are no HTTP routes or console commands in this directory.

## Key Flows

1. `public/index.php` requires `bootstrap/app.php`.
2. `Application::configure()` sets the base path and registers routing, middleware, and exception configuration.
3. `withRouting()` wires the web routes, console routes, and `/up` health check.
4. `withExceptions()` configures JSON rendering for `api/*` or JSON-expecting requests.
5. `create()` builds the application container and boots the registered providers.
6. In optimized deployments, `bootstrap/cache` may contain cached config, route, event, and service manifests.

## Critical Files

| File | Summary |
|---|---|
| `app.php` | Application composition: routing, middleware, exceptions, health endpoint. |
| `providers.php` | Provider registration list. |
| `cache/packages.php` | Generated package manifest; do not edit. |
| `cache/services.php` | Generated service manifest; do not edit. |

## Technical Notes & Identified Debt

- The middleware closure is empty; authentication, CORS, CSRF, and rate limiting are not configured (Q-001, R-010).
- JSON exception rendering targets `api/*`, but the domain API is `/graphql`; GraphQL errors are handled by Lighthouse instead. Review this rule when the API surface is finalized.
- `bootstrap/cache` must be writable by the application user; the Docker entrypoint chowns it.
- Cached manifests must be cleared after configuration or package changes (`php artisan optimize:clear`) and Octane must be reloaded.
- There are no tests that target bootstrap configuration directly.
- Provider registration will need a domain service provider when the target Clean Architecture layout is implemented (AR-030).
