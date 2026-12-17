# Service Providers (`app/Providers`)

## Module Purpose

Holds the application-level Laravel service provider scaffold. Domain and infrastructure contract bindings live in `app/Infrastructure/Providers/DomainServiceProvider.php`.

## Primary Responsibility

Provide a place for framework-level container bindings and boot logic expressed as a Laravel `ServiceProvider`.

## Existing Features

- `AppServiceProvider.php` — extends `Illuminate\Support\ServiceProvider`; `register()` and `boot()` are empty.
- Registered in `bootstrap/providers.php` alongside `App\Infrastructure\Providers\DomainServiceProvider`.
- No event listeners, observers, gates, or bootstrapped services exist.

## Internal & External Dependencies

- `laravel/framework` — `Illuminate\Support\ServiceProvider`.
- `bootstrap/providers.php` — provider registration.

## Related Modules

| Module | Relationship |
|---|---|
| `bootstrap/providers.php` | Registers `AppServiceProvider` and `DomainServiceProvider`. |
| `app/Infrastructure/Providers/` | Owns repository, hasher, and token issuer bindings. |
| `app/Infrastructure/GraphQL/` | Resolved via container wiring configured by the registered providers. |

## Entry Points

- `AppServiceProvider::register()` — no-op.
- `AppServiceProvider::boot()` — no-op.

## Key Flows

1. Laravel reads `bootstrap/providers.php` during bootstrap.
2. Both `AppServiceProvider` and `DomainServiceProvider` are registered.
3. `DomainServiceProvider` binds `UserRepositoryInterface`, `PasswordHasherInterface`, and `TokenIssuerInterface`; `AppServiceProvider` currently does nothing.

## Critical Files

| File | Summary |
|---|---|
| `AppServiceProvider.php` | Empty scaffold provider. |
| `../Infrastructure/Providers/DomainServiceProvider.php` | Registers the three domain/application contract bindings. |

## Technical Notes & Identified Debt

- `AppServiceProvider` is unused scaffold; no framework-specific bindings are needed yet.
- The provider has no direct tests; startup is exercised by every feature test.
- `TokenIssuerInterface` etc. are only bound in `DomainServiceProvider`, not here.
