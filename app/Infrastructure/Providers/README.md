# Infrastructure Service Providers (`app/Infrastructure/Providers`)

## Module Purpose

Registers container bindings that connect Application/Domain contracts to Infrastructure implementations.

## Primary Responsibility

Wire interface-to-adapter bindings at application boot without exposing implementation details to Application code.

## Existing Features

- `DomainServiceProvider.php` — `final` provider extending `Illuminate\Support\ServiceProvider`:
  - `UserRepositoryInterface` → `EloquentUserRepository` (scoped to the container as a `bind` binding, resolved per lookup).
  - `PasswordHasherInterface` → `LaravelPasswordHasher`.
  - `TokenIssuerInterface` → `SanctumTokenIssuer`.
  - Registered in `bootstrap/providers.php`.

No other bindings, boot logic, deferred providers, or tagged bindings exist.

## Internal & External Dependencies

- `laravel/framework` — `ServiceProvider`, container `bind()`.
- `App\Domain\User\Repository\UserRepositoryInterface`.
- `App\Application\Auth\Port\PasswordHasherInterface` and `TokenIssuerInterface`.
- `App\Infrastructure\Database\Eloquent\Repositories\EloquentUserRepository`.
- `App\Infrastructure\Security\LaravelPasswordHasher` and `SanctumTokenIssuer`.
- `bootstrap/providers.php` — provider registration.

## Related Modules

| Module | Relationship |
|---|---|
| `bootstrap/` | Registers this provider through `bootstrap/providers.php`. |
| `app/Domain/User/` | Provides `UserRepositoryInterface`. |
| `app/Application/Auth/` | Provides password and token port interfaces. |
| `app/Application/User/` | Resolves the repository contract through the container. |
| `app/Infrastructure/Database/` | Supplies `EloquentUserRepository`. |
| `app/Infrastructure/Security/` | Supplies hasher and token issuer adapters. |
| `app/Infrastructure/GraphQL/` | Resolvers receive use cases constructed with these bindings. |

## Entry Points

- `DomainServiceProvider::register()` — called during application bootstrap.
- `DomainServiceProvider::boot()` — not defined (inherits no-op default).

## Key Flows

1. Laravel boots providers listed in `bootstrap/providers.php`.
2. `DomainServiceProvider::register()` binds the three contracts.
3. `UserQueryResolver` and `AuthMutationResolver` are resolved by Lighthouse with use cases whose constructor dependencies are satisfied from these bindings.
4. `LoginUseCase` receives the repository, password hasher, and token issuer bindings.

## Critical Files

| File | Summary |
|---|---|
| `DomainServiceProvider.php` | Binds repository, password hasher, and token issuer contracts to their adapters. |

## Technical Notes & Identified Debt

- All bindings use `bind()`, creating fresh adapter instances per resolution; adapters are stateless, so this is Octane-safe.
- No interface-to-implementation map exists outside this provider; `config/app.php` does not declare aliases.
- The provider has no dedicated tests; bindings are exercised by `tests/Feature/GraphQL/*`.
