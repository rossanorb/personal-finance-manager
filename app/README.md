# Application Root (`app/`)

## Module Purpose

Houses the PHP application code under the `App\` PSR-4 namespace and organizes it into the Clean Architecture layers required by the project brief: `Domain`, `Application`, `Infrastructure`, and (eventually) `Core`.

## Primary Responsibility

Keep business rules isolated from delivery and persistence concerns:

| Layer | Location | Responsibility |
|---|---|---|
| Domain | `app/Domain/` | Pure-PHP entities, value objects, and repository contracts. |
| Application | `app/Application/` | Use cases, DTOs, and application ports. |
| Infrastructure | `app/Infrastructure/` | Eloquent adapters, GraphQL delivery, security adapters, and providers. |
| Core | `app/Core/` (not created) | Shared kernel and framework infrastructure. |

## Existing Features

The User read slice is implemented:

- `App\Domain\User\Model\User` and `UserId` — framework-free entity and value object.
- `App\Domain\User\Repository\UserRepositoryInterface` — read contract.
- `App\Application\User\UseCase` — find by id, find by email, and list users.
- `App\Application\User\DTO` — user output and page output DTOs.
- `App\Infrastructure\Database\Eloquent\UserModel` — Eloquent `Authenticatable` mapped to `users`.
- `App\Infrastructure\Database\Eloquent\Repositories\EloquentUserRepository` — adapter for the domain contract.
- `App\Infrastructure\GraphQL\Resolvers\UserQueryResolver` — delivery adapter for `user` and `users`.
- `App\Infrastructure\Providers\DomainServiceProvider` — binds the repository contract.

The Laravel scaffold still contributes `app/Http/Controllers/Controller.php` and `app/Providers/AppServiceProvider.php`. They are not used by the User queries.

## Internal & External Dependencies

- `laravel/framework` — Eloquent, authentication, pagination, and the service container.
- `nuwave/lighthouse` — GraphQL delivery; resolves the custom query resolver.
- `App\Infrastructure\Database\Eloquent\UserModel` is referenced by `config/auth.php`, `database/factories/UserFactory.php`, and `database/seeders/DatabaseSeeder.php`.
- `composer.json` maps `App\` to `app/` through PSR-4.

## Related Modules

| Module | Relationship |
|---|---|
| `app/Infrastructure/GraphQL/` | Declares `user` and `users` and points them at `UserQueryResolver`. |
| `database/` | Owns the `users` table and the factory/seeder used by tests. |
| `config/` | Configures the auth guard to use `UserModel`. |
| `bootstrap/` | Registers `AppServiceProvider` and `DomainServiceProvider`. |
| `tests/` | Exercises the full GraphQL-to-database path. |
| `SDD/System_Architecture.md` | Defines the layer rules and target layout. |

## Entry Points

- `App\Infrastructure\GraphQL\Resolvers\UserQueryResolver::user()`.
- `App\Infrastructure\GraphQL\Resolvers\UserQueryResolver::users()`.
- `App\Infrastructure\Providers\DomainServiceProvider::register()`.
- `App\Infrastructure\Database\Eloquent\UserModel` — used by Laravel's auth provider and the factory.
- No HTTP controller action is used by a route.

## Key Flows

1. Lighthouse receives `user` or `users` and instantiates `UserQueryResolver` through the container.
2. The resolver calls `FindUserByIdUseCase`, `FindUserByEmailUseCase`, or `ListUsersUseCase`.
3. The use case depends on `UserRepositoryInterface`, bound by `DomainServiceProvider`.
4. `EloquentUserRepository` queries `UserModel` and maps rows to pure `Domain\User\Model\User` entities.
5. The use case returns DTOs; Lighthouse resolves the `User` fields, using `@rename` for snake_case fields.
6. For `users`, the resolver wraps the DTO page in a `LengthAwarePaginator` consumed by `@paginate`.

## Critical Files

| File | Summary |
|---|---|
| `Domain/User/Model/User.php` | Immutable domain user entity. |
| `Domain/User/Model/UserId.php` | User identity value object. |
| `Domain/User/Repository/UserRepositoryInterface.php` | Read contract for user lookups and listing. |
| `Application/User/UseCase/FindUserByIdUseCase.php` | Finds one user by id. |
| `Application/User/UseCase/FindUserByEmailUseCase.php` | Finds one user by email. |
| `Application/User/UseCase/ListUsersUseCase.php` | Paginates users with an optional name filter. |
| `Infrastructure/Database/Eloquent/UserModel.php` | Eloquent persistence and auth model. |
| `Infrastructure/Database/Eloquent/Repositories/EloquentUserRepository.php` | Repository adapter and domain mapper. |
| `Infrastructure/GraphQL/Resolvers/UserQueryResolver.php` | GraphQL query delivery adapter. |
| `Infrastructure/Providers/DomainServiceProvider.php` | Interface binding. |

## Technical Notes & Identified Debt

- The `user` and `users` queries are unauthenticated and expose email addresses (R-017, AR-025). Guard or remove them before shared deployment.
- No authentication mutations, `me` query, registration, or password reset exist yet (Q-001, Q-002).
- `app/Http/Controllers/Controller.php` is an unused scaffold; target HTTP delivery belongs under `app/Infrastructure/Http/`.
- `App\Providers\AppServiceProvider` remains the framework-level provider; domain bindings live in `App\Infrastructure\Providers\DomainServiceProvider`.
- There is no `app/Core/` shared kernel yet.
- No PHPStan/PHPArkitect boundary enforcement is installed (R-026).
- The domain entity carries the hashed password for future authentication work; it is never exposed by the User DTO.
- The repository uses `LIKE` without escaping wildcards to preserve the documented `%`/`_` filter behavior.
