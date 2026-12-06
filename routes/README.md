# Routes (`routes/`)

## Module Purpose

Defines HTTP and console entry points. The domain API is GraphQL and is registered by Lighthouse; this directory contains only the framework scaffold routes.

## Primary Responsibility

Map incoming HTTP requests and console commands to handlers.

## Existing Features

- `routes/web.php`: `GET /` closure that returns the `welcome` Blade view, with the `web` middleware group.
- `routes/console.php`: `inspire` Artisan command that prints an inspiring quote.
- Framework/package routes not declared here:
  - `GET|POST /graphql` — Lighthouse.
  - `GET /graphiql` — GraphiQL (development).
  - `GET|HEAD /up` — Laravel health check.
  - `GET|HEAD /storage/{path}` and `PUT /storage/{path}` — local storage routes.

No API routes, authentication routes, or domain endpoints exist.

## Internal & External Dependencies

- `laravel/framework` routing and health check.
- `nuwave/lighthouse` — GraphQL route registration.
- `mll-lab/laravel-graphiql` — explorer route.
- `resources/views/welcome.blade.php` — view returned by `/`.

## Related Modules

| Module | Relationship |
|---|---|
| `app/Infrastructure/GraphQL/` | Provides the schema served by the `/graphql` route. |
| `resources/` | Provides the welcome view. |
| `app/Http/` | No route uses a controller from this directory. |
| `bootstrap/app.php` | Registers web and console route files and the health endpoint. |

## Entry Points

| Method | URI | Handler |
|---|---|---|
| `GET|HEAD` | `/` | Closure returning `welcome` view. |
| `GET|HEAD` | `/graphiql` | GraphiQL controller. |
| `GET|POST|HEAD` | `/graphql` | Lighthouse `GraphQLController`. |
| `GET|HEAD` | `/up` | Laravel health check. |
| `GET|HEAD`, `PUT` | `/storage/{path}` | Local filesystem routes. |

## Key Flows

1. `GET /` renders the default welcome page.
2. `POST /graphql` enters Lighthouse and executes the GraphQL document.
3. `GET /up` returns a framework health response.
4. `php artisan inspire` prints a quote.

## Critical Files

| File | Summary |
|---|---|
| `web.php` | Single welcome route; no domain routing. |
| `console.php` | Single `inspire` command; no scheduled tasks. |

## Technical Notes & Identified Debt

- No REST domain API exists or is planned; GraphQL is the contract (AR-002).
- No authentication, CSRF, CORS, or rate-limit routes/middleware are configured.
- The welcome route is scaffold-only and will be removed or replaced when a first-party client is considered (A-001, Q-010).
- Route caching must be rebuilt after deployment and followed by `octane:reload`.
- No route tests exist beyond the example feature test for `/`.
