# Service Providers (`app/Providers`)

## Module Purpose

Holds the framework-level Laravel service provider. Domain and application bindings live in `app/Infrastructure/Providers/DomainServiceProvider.php`.

## Primary Responsibility

Register container bindings and bootstrap framework services.

## Existing Features

- `AppServiceProvider` exists with empty `register()` and `boot()` methods.
- It is registered in `bootstrap/providers.php`.
- `App\Infrastructure\Providers\DomainServiceProvider` is also registered and binds `UserRepositoryInterface` to `EloquentUserRepository`.
- No event listeners or bootstrapped services exist.

## Internal & External Dependencies

- `illuminate/support` — `ServiceProvider`.
- `bootstrap/providers.php` — provider registration.
- `app/Infrastructure/Providers/DomainServiceProvider.php` — domain bindings.

## Related Modules

| Module | Relationship |
|---|---|
| `bootstrap/providers.php` | Registers `AppServiceProvider` and `DomainServiceProvider`. |
| `app/Infrastructure/Providers/` | Owns repository and port bindings. |
| `app/Domain/` | Provides the repository contract. |
| `app/Infrastructure/Database/` | Provides the repository adapter. |
| `SDD/System_Architecture.md` | Defines the binding rules (AR-030). |

## Entry Points

- `AppServiceProvider::register()` — no-op.
- `AppServiceProvider::boot()` — no-op.

## Key Flows

The container boots `AppServiceProvider` and `DomainServiceProvider` during application startup. `DomainServiceProvider` binds the User repository contract to its Eloquent adapter, which is then injected into the User use cases and the GraphQL resolver.

## Critical Files

| File | Summary |
|---|---|
| `AppServiceProvider.php` | Empty scaffold provider registered at boot. |
| `../Infrastructure/Providers/DomainServiceProvider.php` | Binds `UserRepositoryInterface` to `EloquentUserRepository`. |

## Technical Notes & Identified Debt

- `AppServiceProvider` remains empty; add framework-specific bindings here only when needed.
- The target architecture keeps domain/application bindings under `app/Infrastructure/Providers/`.
- Request-scoped services must use `scoped` bindings to remain Octane-safe.
- The providers have no direct tests; their behavior is exercised by the GraphQL feature tests.
