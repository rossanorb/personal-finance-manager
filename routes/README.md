# Routes (`routes/`)

## Module Purpose

Defines HTTP and console entry points. The domain API is GraphQL and is registered by Lighthouse; this directory contains only framework scaffold routes.

## Primary Responsibility

Map incoming HTTP requests and console commands to handlers.

## Existing Features

- `web.php`:
  - `GET /` closure returning the `welcome` Blade view.
- `console.php`:
  - `inspire` Artisan command printing an inspiring quote.
- Framework/package routes not declared in this directory (verified via `php artisan route:list`, 8 routes total):
  - `GET|HEAD /` — `routes/web.php:5`.
  - `POST _boost/browser-logs` — `boost.browser-logs`, Laravel Boost dev tooling.
  - `GET|HEAD /graphiql` — GraphiQL explorer (`mll-lab/laravel-graphiql`, dev).
  - `GET|POST|HEAD /graphql` — Lighthouse `GraphQLController`.
  - `GET|HEAD /sanctum/csrf-cookie` — Sanctum CSRF cookie route.
  - `GET|HEAD /storage/{path}` and `PUT /storage/{path}` — local filesystem storage routes.
  - `GET|HEAD /up` — Laravel health check.

No API routes, authentication routes, or domain endpoints are declared here.

## Internal & External Dependencies

- `laravel/framework` — routing, health check, storage routes.
- `nuwave/lighthouse` — GraphQL route registration.
- `mll-lab/laravel-graphiql` — `/graphiql` route.
- `laravel/sanctum` — `/sanctum/csrf-cookie` route.
- `laravel/boost` — `/_boost/browser-logs` route.
- `resources/views/welcome.blade.php` — view returned by `/`.

## Related Modules

| Module | Relationship |
|---|---|
| `app/Infrastructure/GraphQL/` | Provides the schema/controllers served by `/graphql`. |
| `resources/` | Provides the welcome view. |
| `app/Http/` | No route uses its base controller; `/` is a closure. |
| `bootstrap/app.php` | Registers web/console route files and the `/up` health endpoint. |
| `plugins/restclient/` | Manual requests target `/graphql`. |

## Entry Points

| Method | URI | Handler |
|---|---|---|
| `GET|HEAD` | `/` | Closure returning `welcome` view. |
| `POST` | `/_boost/browser-logs` | Laravel Boost route. |
| `GET|HEAD` | `/graphiql` | GraphiQL controller. |
| `GET|POST|HEAD` | `/graphql` | Lighthouse `GraphQLController`. |
| `GET|HEAD` | `/sanctum/csrf-cookie` | Sanctum CSRF cookie. |
| `GET|HEAD`, `PUT` | `/storage/{path}` | Local filesystem routes. |
| `GET|HEAD` | `/up` | Laravel health check. |

## Key Flows

1. `GET /` renders the default welcome page.
2. `POST /graphql` enters Lighthouse and executes the GraphQL document (`login`, `user`, `users`).
3. `GET /graphiql` serves the explorer in development.
4. `GET /sanctum/csrf-cookie` is available but unused by the current token-based login flow.
5. `GET /up` returns a framework health response.
6. `php artisan inspire` prints a quote.

## Critical Files

| File | Summary |
|---|---|
| `web.php` | Single welcome route; no domain routing. |
| `console.php` | Single `inspire` command; no scheduled tasks. |

## Technical Notes & Identified Debt

- No REST domain API exists; GraphQL is the only domain API.
- No authentication, CORS, CSRF, or rate-limit configuration is added in application middleware.
- The welcome route is scaffold-only.
- Route caching must be rebuilt after changes and followed by `octane:reload`.
- No route tests exist beyond `tests/Feature/ExampleTest.php` for `/`.
