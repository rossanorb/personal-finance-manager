# HTTP Delivery (`app/Http`)

## Module Purpose

Contains the HTTP delivery layer inherited from the Laravel scaffold. In the target architecture, HTTP controllers, form requests, and presenters belong to `app/Infrastructure/Http`, and GraphQL delivery adapters belong to the Infrastructure layer.

## Primary Responsibility

Transport-level request handling: HTTP controllers, middleware, form requests, and response presenters.

## Existing Features

- `app/Http/Controllers/Controller.php`: an abstract base controller with no behavior.
- No concrete controller, middleware, form request, or presenter exists.
- Domain HTTP routes are not implemented. The only web route is a closure in `routes/web.php`.

## Internal & External Dependencies

- `laravel/framework` for the base controller and future HTTP primitives.
- No application, domain, or infrastructure classes depend on this directory today.
- GraphQL requests are handled by Lighthouse package classes, not by this directory.

## Related Modules

| Module | Relationship |
|---|---|
| `routes/` | Defines the web route and framework/package routes. |
| `app/Infrastructure/GraphQL/` | Handles the domain API independently of this directory. |
| `app/Providers/` | Registers providers, not controllers, at present. |
| `SDD/System_Architecture.md` | Defines the target `Infrastructure/Http` placement. |

## Entry Points

- `App\Http\Controllers\Controller` is autoloadable but not referenced by any route.
- No controller action is reachable over HTTP.

## Key Flows

No application flow uses this directory. The current `/` route uses a closure, and `/graphql` is handled by Lighthouse.

## Critical Files

| File | Summary |
|---|---|
| `Controller.php` | Empty abstract base controller from the Laravel scaffold. |

## Technical Notes & Identified Debt

- The directory is unused scaffold code.
- The target Clean Architecture layout places HTTP delivery under `app/Infrastructure/Http/`.
- No controller tests exist.
- GraphQL resolvers must remain thin delivery adapters and must not contain business logic; no custom resolver exists yet.
- Authentication middleware, CSRF/CORS configuration, and rate limiting are not implemented pending Q-001, Q-010, and Q-014.
