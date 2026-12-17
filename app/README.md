# Application Root (`app/`)

## Module Purpose

Houses the PHP application code under the `App\` PSR-4 namespace and organizes the implemented slices into Clean Architecture layers (`Domain`, `Application`, `Infrastructure`). The Laravel scaffold still contributes `app/Http` and `app/Providers`; `app/Core` does not exist.

## Primary Responsibility

Keep business rules isolated from delivery and persistence concerns:

| Layer | Location | Responsibility |
|---|---|---|
| Domain | `app/Domain/` | Pure-PHP entities, value objects, repository contracts, and domain exceptions. |
| Application | `app/Application/` | Use cases, DTOs, and framework-free ports. |
| Infrastructure | `app/Infrastructure/` | Eloquent adapters, GraphQL schema/resolvers, security adapters, and providers. |
| Core | `app/Core/` (not created) | Not present. |

## Existing Features

Implemented User/Auth slice:

- `App\Domain\User\Model\User` and `UserId` — framework-free entity and value object.
- `App\Domain\User\Repository\UserRepositoryInterface` — read contract (`findById`, `findByEmail`, `search`, `count`).
- `App\Domain\User\Exception\InvalidCredentialsException` — authentication failure.
- `App\Application\User\UseCase` — find by id, find by email, and list users.
- `App\Application\User\DTO` — `UserOutputDTO` and `UserPageOutputDTO`.
- `App\Application\Auth\UseCase\LoginUseCase` — validates credentials through ports and returns `AuthOutputDTO`.
- `App\Application\Auth\DTO` — `LoginInputDTO` and `AuthOutputDTO`.
- `App\Application\Auth\Port` — `PasswordHasherInterface` and `TokenIssuerInterface`.
- `App\Infrastructure\Database\Eloquent\UserModel` — Eloquent `Authenticatable` on `users`.
- `App\Infrastructure\Database\Eloquent\Repositories\EloquentUserRepository` — repository adapter and domain mapper.
- `App\Infrastructure\GraphQL` — schema files, `UserQueryResolver`, `AuthMutationResolver`, `InvalidCredentialsError`.
- `App\Infrastructure\Security` — `LaravelPasswordHasher`, `SanctumTokenIssuer`.
- `App\Infrastructure\Providers\DomainServiceProvider` — binds repository and auth ports.

Scaffold / unused code: `app/Http/Controllers/Controller.php` (unused abstract controller) and `app/Providers/AppServiceProvider.php` (empty provider). `app/Infrastructure/Http/` is an empty placeholder.

## Internal & External Dependencies

- `laravel/framework` — Eloquent, authentication, pagination, container, service provider.
- `nuwave/lighthouse` — GraphQL delivery and resolver contracts.
- `laravel/sanctum` — personal access token issuance (`HasApiTokens`).
- `composer.json` maps `App\` to `app/` via PSR-4.
- `App\Infrastructure\Database\Eloquent\UserModel` is referenced by `config/auth.php`, `database/factories/UserFactory.php`, and `database/seeders/DatabaseSeeder.php`.

## Related Modules

| Module | Relationship |
|---|---|
| `app/Application/` | Use cases and DTOs called by GraphQL resolvers. |
| `app/Domain/` | Contracts and entities consumed by Application and implemented by Infrastructure. |
| `app/Infrastructure/` | Framework adapters and delivery. |
| `database/` | Provides schema and fixtures for `UserModel`. |
| `config/` | Configures auth provider and Lighthouse schema path. |
| `bootstrap/` | Registers `AppServiceProvider` and `DomainServiceProvider`. |
| `tests/` | Exercises the GraphQL-to-database path. |
| `docs/System_Architecture.md` | Global architecture reference. |

## Entry Points

- `App\Infrastructure\GraphQL\Resolvers\Queries\UserQueryResolver::user()`.
- `App\Infrastructure\GraphQL\Resolvers\Queries\UserQueryResolver::users()`.
- `App\Infrastructure\GraphQL\Resolvers\Mutations\AuthMutationResolver::login()`.
- `App\Infrastructure\Providers\DomainServiceProvider::register()`.
- `App\Infrastructure\Database\Eloquent\UserModel` — used by Laravel auth provider, factory, token issuer.
- No HTTP controller action is used by a route.

## Key Flows

1. Lighthouse receives `login`, `user`, or `users` and instantiates the resolver from the container.
2. The resolver calls an Application use case.
3. The use case depends on `UserRepositoryInterface` and/or Auth ports, bound by `DomainServiceProvider`.
4. `EloquentUserRepository` queries `UserModel` and maps rows to pure `Domain\User\Model\User` entities.
5. The use case returns DTOs; Lighthouse resolves fields, using `@rename` for snake_case fields.
6. For `login`, `LaravelPasswordHasher` verifies the hash and `SanctumTokenIssuer` creates a token in `personal_access_tokens`.
7. For `users`, the resolver wraps the page DTO in `LengthAwarePaginator` consumed by `@paginate`.

## Critical Files

| File | Summary |
|---|---|
| `Domain/User/Model/User.php` | Immutable domain user entity. |
| `Domain/User/Model/UserId.php` | Non-empty user identity value object. |
| `Domain/User/Repository/UserRepositoryInterface.php` | Read contract. |
| `Domain/User/Exception/InvalidCredentialsException.php` | Authentication failure exception. |
| `Application/User/UseCase/FindUserByIdUseCase.php` | Find one user by id. |
| `Application/User/UseCase/FindUserByEmailUseCase.php` | Find one user by email. |
| `Application/User/UseCase/ListUsersUseCase.php` | Paginate users with optional name filter. |
| `Application/User/DTO/UserOutputDTO.php` | Safe user output boundary. |
| `Application/Auth/UseCase/LoginUseCase.php` | Credential verification and token issuance. |
| `Infrastructure/Database/Eloquent/UserModel.php` | Eloquent persistence/auth model. |
| `Infrastructure/Database/Eloquent/Repositories/EloquentUserRepository.php` | Repository adapter and mapper. |
| `Infrastructure/GraphQL/Resolvers/Queries/UserQueryResolver.php` | Delivery adapter for user queries. |
| `Infrastructure/GraphQL/Resolvers/Mutations/AuthMutationResolver.php` | Delivery adapter for `login`. |
| `Infrastructure/Providers/DomainServiceProvider.php` | Interface bindings. |

## Technical Notes & Identified Debt

- `user` and `users` queries are unauthenticated and expose emails; login-issued tokens are not enforced by any field.
- No registration, logout, token revocation, `me` query, password reset, or email verification exists.
- `app/Core` is absent; `app/Http` and `AppServiceProvider` are unused scaffold.
- No PHPStan/PHPArkitect boundary enforcement is installed; layer rules rely on review.
- The domain entity carries the hashed password for authentication; `UserOutputDTO` never exposes it.
- `TokenIssuerInterface.php` is missing `declare(strict_types=1);`.
- `EloquentUserRepository` uses raw `LIKE` with caller-provided wildcard behavior, and `SanctumTokenIssuer` queries `UserModel` directly rather than through the repository contract.
