# Infrastructure Layer (`app/Infrastructure`)

## Module Purpose

Implements the ports defined by Domain and Application and provides delivery adapters. This layer owns framework-specific code: Eloquent, Lighthouse resolvers, pagination, authentication integration, and service providers.

## Primary Responsibility

Translate between the framework and the application core without owning business rules.

## Existing Features

- `Database/Eloquent/UserModel.php`: Eloquent `Authenticatable` model on the `users` table, with `HasApiTokens`, factory, casts, fillable, and hidden attributes.
- `Database/Eloquent/Repositories/EloquentUserRepository.php`: implements `UserRepositoryInterface` and maps rows to `App\Domain\User\Model\User`.
- `GraphQL/schema.graphql`, `GraphQL/user.graphql`, and `GraphQL/auth.graphql`: Lighthouse schema contract for the User and authentication surfaces.
- `GraphQL/Resolvers/UserQueryResolver.php`: resolves `user` and `users` through Application use cases.
- `GraphQL/Resolvers/Mutations/AuthMutationResolver.php`: resolves `login` through `LoginUseCase`.
- `GraphQL/Errors/InvalidCredentialsError.php`: maps failed authentication to `INVALID_CREDENTIALS`.
- `Security/LaravelPasswordHasher.php` and `Security/SanctumTokenIssuer.php`: adapters for the Application password/token ports.
- `Providers/DomainServiceProvider.php`: binds the user repository and the auth ports to their adapters.
- `Http/`: reserved directory for future HTTP delivery adapters.

No category, transaction, installment, report, or cache adapter exists yet.

## Internal & External Dependencies

- `laravel/framework` — Eloquent, pagination, auth base model, service provider.
- `laravel/sanctum` — `HasApiTokens` and personal access tokens.
- `nuwave/lighthouse` — resolver contracts and `ResolveInfo`.
- `App\Application\User\UseCase` and DTOs.
- `App\Application\Auth\UseCase`, DTOs, and ports.
- `App\Domain\User\Repository\UserRepositoryInterface` and `InvalidCredentialsException`.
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
| `plugins/restclient/` | Manual `.http` requests against the GraphQL endpoint. |

## Entry Points

- `UserQueryResolver::user()` and `UserQueryResolver::users()`.
- `AuthMutationResolver::login()`.
- `UserModel` — Eloquent model, Laravel auth provider model, and Sanctum token source.
- `EloquentUserRepository`, `LaravelPasswordHasher`, and `SanctumTokenIssuer` — port implementations.
- `DomainServiceProvider::register()`.

## Key Flows

1. Lighthouse instantiates `UserQueryResolver` through the container.
2. The resolver calls an Application use case.
3. The use case calls `UserRepositoryInterface`.
4. `EloquentUserRepository` queries `UserModel`, filters by name, counts, paginates, and maps rows to domain entities.
5. The use case maps entities to DTOs; the resolver returns a DTO or wraps page DTOs in `LengthAwarePaginator`.
6. Lighthouse applies `@rename` for `email_verified_at`, `created_at`, and `updated_at`.
7. For `login`, `AuthMutationResolver` calls `LoginUseCase`, which verifies the password via `LaravelPasswordHasher` and issues a Sanctum token via `SanctumTokenIssuer`.

## Critical Files

| File | Summary |
|---|---|
| `Database/Eloquent/UserModel.php` | Eloquent/auth model; table `users`; factory override. |
| `Database/Eloquent/Repositories/EloquentUserRepository.php` | Repository adapter and domain mapper. |
| `GraphQL/schema.graphql` | Root Lighthouse schema and domain imports. |
| `GraphQL/user.graphql` | User type and query contract. |
| `GraphQL/auth.graphql` | Login mutation and `AuthPayload` type. |
| `GraphQL/Resolvers/UserQueryResolver.php` | Delivery adapter for the User queries. |
| `GraphQL/Resolvers/Mutations/AuthMutationResolver.php` | Delivery adapter for the `login` mutation. |
| `GraphQL/Errors/InvalidCredentialsError.php` | `INVALID_CREDENTIALS` error mapping. |
| `Security/LaravelPasswordHasher.php` | Password verification adapter. |
| `Security/SanctumTokenIssuer.php` | Sanctum token issuance adapter. |
| `Providers/DomainServiceProvider.php` | Interface bindings. |

## Technical Notes & Identified Debt

- The `user` and `users` GraphQL queries are unauthenticated; authorization must be added before shared deployment (R-017).
- `app/Http/Controllers/Controller.php` is still in the scaffold location rather than `app/Infrastructure/Http/`; the Infrastructure `Http/` directory remains a placeholder.
- The repository reads the hashed password into the domain entity but the DTO never exposes it.
- `UserModel` relies on `UserFactory` and `config/auth.php`; both were updated to the new namespace.
- Tokens are stored in `personal_access_tokens`; there is no revoke endpoint yet.
- No PHPStan/PHPArkitect boundary checks exist; manual review enforces the dependency rule.
- There is no `Core` shared kernel yet.
