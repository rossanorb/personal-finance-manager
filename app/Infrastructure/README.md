# Infrastructure Layer (`app/Infrastructure`)

## Module Purpose

Implements the ports defined by Domain and Application and provides delivery adapters. This layer owns framework-specific code: Eloquent, Lighthouse resolvers, pagination, authentication integration, and service providers.

## Primary Responsibility

Translate between the framework and the application core without owning business rules.

## Existing Features

- `Database/Eloquent/UserModel.php`: Eloquent `Authenticatable` model on the `users` table, with factory, casts, fillable, and hidden attributes.
- `Database/Eloquent/Repositories/EloquentUserRepository.php`: implements `UserRepositoryInterface` and maps rows to `App\Domain\User\Model\User`.
- `GraphQL/schema.graphql` and `GraphQL/user.graphql`: Lighthouse schema contract for the User read surface.
- `GraphQL/Resolvers/UserQueryResolver.php`: resolves `user` and `users` through Application use cases.
- `Providers/DomainServiceProvider.php`: binds `UserRepositoryInterface` to `EloquentUserRepository`.
- `Http/` and `Security/`: reserved directories for future delivery and auth adapters.

No category, transaction, installment, report, security, HTTP, or cache adapter exists yet.

## Internal & External Dependencies

- `laravel/framework` — Eloquent, pagination, auth base model, service provider.
- `nuwave/lighthouse` — resolver contracts and `ResolveInfo`.
- `App\Application\User\UseCase` and DTOs.
- `App\Domain\User\Repository\UserRepositoryInterface`.
- `config/auth.php` points the Eloquent user provider at `UserModel`.

## Related Modules

| Module | Relationship |
|---|---|
| `app/Domain/` | Defines the contracts implemented here. |
| `app/Application/` | Defines the use cases called by the GraphQL resolver. |
| `config/lighthouse.php` | Points `schema_path` at `GraphQL/schema.graphql`. |
| `database/` | Provides migrations, factory, and seeder for `UserModel`. |
| `config/` | Configures the auth provider to use `UserModel`. |
| `bootstrap/` | Registers `DomainServiceProvider`. |
| `tests/Feature/GraphQL/` | Exercises the full adapter path. |

## Entry Points

- `UserQueryResolver::user()` and `UserQueryResolver::users()`.
- `UserModel` — Eloquent model and Laravel auth provider model.
- `EloquentUserRepository` — implementation of the domain repository contract.
- `DomainServiceProvider::register()`.

## Key Flows

1. Lighthouse instantiates `UserQueryResolver` through the container.
2. The resolver calls an Application use case.
3. The use case calls `UserRepositoryInterface`.
4. `EloquentUserRepository` queries `UserModel`, filters by name, counts, paginates, and maps rows to domain entities.
5. The use case maps entities to DTOs; the resolver returns a DTO or wraps page DTOs in `LengthAwarePaginator`.
6. Lighthouse applies `@rename` for `email_verified_at`, `created_at`, and `updated_at`.

## Critical Files

| File | Summary |
|---|---|
| `Database/Eloquent/UserModel.php` | Eloquent/auth model; table `users`; factory override. |
| `Database/Eloquent/Repositories/EloquentUserRepository.php` | Repository adapter and domain mapper. |
| `GraphQL/schema.graphql` | Root Lighthouse schema and domain imports. |
| `GraphQL/user.graphql` | User type and query contract. |
| `GraphQL/Resolvers/UserQueryResolver.php` | Delivery adapter for the User queries. |
| `Providers/DomainServiceProvider.php` | Interface binding. |

## Technical Notes & Identified Debt

- The GraphQL resolver is unauthenticated; authorization must be added before shared deployment.
- `app/Http/Controllers/Controller.php` is still in the scaffold location rather than `app/Infrastructure/Http/`; the Infrastructure `Http/` and `Security/` directories are reserved placeholders.
- The repository reads the hashed password into the domain entity but the DTO never exposes it.
- `UserModel` relies on `UserFactory` and `config/auth.php`; both were updated to the new namespace.
- No PHPStan/PHPArkitect boundary checks exist; manual review enforces the dependency rule.
- There is no `Core` shared kernel or security adapter yet.
