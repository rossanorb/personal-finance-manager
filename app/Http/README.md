# HTTP Delivery (`app/Http`)

## Module Purpose

Contains the HTTP delivery scaffold inherited from Laravel. It is not used by the current GraphQL API; `app/Infrastructure/Http/` is an empty placeholder for future HTTP delivery adapters.

## Primary Responsibility

Transport-level HTTP primitives (currently just an abstract base controller).

## Existing Features

- `app/Http/Controllers/Controller.php` — abstract base controller with no behavior.
- No concrete controller, middleware, form request, or presenter exists.
- No application route uses this directory. The only web route is a closure in `routes/web.php`.

## Internal & External Dependencies

- `laravel/framework` (base controller inheritance not used directly; class has no imports).
- No application, domain, or infrastructure class depends on this directory.
- GraphQL requests are handled by Lighthouse package classes, not by this directory.

## Related Modules

| Module | Relationship |
|---|---|
| `routes/` | Defines the web route and package/framework routes. |
| `app/Infrastructure/GraphQL/` | Handles the domain API independently of this directory. |
| `app/Providers/` | Registers providers; no controllers referenced. |
| `docs/System_Architecture.md` | Global architecture reference. |

## Entry Points

- `App\Http\Controllers\Controller` — autoloadable but not referenced by any route or class.
- No controller action is reachable over HTTP.

## Key Flows

No application flow uses this directory. `/` uses a route closure; `/graphql` is handled by Lighthouse.

## Critical Files

| File | Summary |
|---|---|
| `Controller.php` | Empty abstract base controller from the Laravel scaffold. |

## Technical Notes & Identified Debt

- Unused scaffold code; candidate for removal or relocation once HTTP delivery is needed.
- No controller tests exist.
- Authentication middleware, CSRF/CORS configuration, and rate limiting are not configured in the application; only the framework default JSON exception condition exists in `bootstrap/app.php`.
