# Infrastructure Layer (`app/Infrastructure`)

## Module Purpose

Implements Domain/Application contracts and provides delivery adapters. Owns framework-specific code: Eloquent, Lighthouse schema/resolvers, Sanctum/Laravel security adapters, and service-provider bindings.

## Primary Responsibility

Translate between the framework and the application core without owning business rules.

## Existing Features

- `Database/Eloquent/UserModel.php` — Eloquent `Authenticatable` model on `users`, uses `HasApiTokens`, `HasFactory`, `Notifiable`; `#[Fillable(['name', 'email', 'password'])]`, `#[Hidden(['password', 'remember_token'])]`; casts `email_verified_at` to `datetime` and `password` to `hashed`; `newFactory()` returns `UserFactory`.
- `Database/Eloquent/Repositories/EloquentUserRepository.php` — implements `UserRepositoryInterface`; find by id/email, `LIKE` name filter, `orderBy('id')` offset/limit pagination, count, and map to `App\Domain\User\Model\User`.
- `GraphQL/schema.graphql` — declares `DateTime` scalar (`Nuwave\Lighthouse\Schema\Types\Scalars\DateTime`) and imports `user.graphql` and `auth.graphql`.
- `GraphQL/user.graphql` — `User` type (`id`, `name`, `email`, `email_verified_at`, `created_at`, `updated_at`), `Query.user(id, email)` with `@rules` + `@field`, `Query.users(name)` with `@paginate(defaultCount: 10, maxCount: 100)`; `@rename` for timestamp fields.
- `GraphQL/auth.graphql` — `Mutation.login(email, password, device)` with `@rules`, returns `AuthPayload` (`access_token` renamed to `accessToken`, `user`).
- `GraphQL/Resolvers/Queries/UserQueryResolver.php` — resolves `user`/`users` via `FindUserByIdUseCase`, `FindUserByEmailUseCase`, `ListUsersUseCase`; wraps page DTO in `LengthAwarePaginator`.
- `GraphQL/Resolvers/Mutations/AuthMutationResolver.php` — resolves `login` via `LoginUseCase`; maps `InvalidCredentialsException` to `InvalidCredentialsError`.
- `GraphQL/Errors/InvalidCredentialsError.php` — `ClientAware` + `ProvidesExtensions` error with `code = INVALID_CREDENTIALS`.
- `Security/LaravelPasswordHasher.php` — `Hash::check` implementation of `PasswordHasherInterface`.
- `Security/SanctumTokenIssuer.php` — loads `UserModel` by id, throws `RuntimeException` if missing, returns `createToken($deviceName)->plainTextToken`.
- `Providers/DomainServiceProvider.php` — binds `UserRepositoryInterface` → `EloquentUserRepository`, `PasswordHasherInterface` → `LaravelPasswordHasher`, `TokenIssuerInterface` → `SanctumTokenIssuer`.
- `Http/` — empty placeholder (`.gitkeep`).

No category, transaction, installment, report, or cache adapter exists.

## Internal & External Dependencies

- `laravel/framework` — Eloquent, pagination, auth base model, service provider, Hash.
- `laravel/sanctum` — `HasApiTokens`, personal access tokens.
- `nuwave/lighthouse` — resolver contracts (`ResolveInfo`, `GraphQLContext`), directives, scalars.
- `graphql/graphql-php` types via Lighthouse error contracts (`ClientAware`, `ProvidesExtensions`).
- `App\Application\User\*` and `App\Application\Auth\*` use cases, DTOs, ports.
- `App\Domain\User\Repository\UserRepositoryInterface`, `App\Domain\User\Model\UserId`, `InvalidCredentialsException`.

## Related Modules

| Module | Relationship |
|---|---|
| `app/Domain/` | Defines contracts implemented here. |
| `app/Application/` | Defines use cases called by GraphQL resolvers. |
| `config/lighthouse.php` | Sets `schema_path` to `GraphQL/schema.graphql`. |
| `config/auth.php` | Points Eloquent provider at `UserModel`. |
| `database/` | Provides migrations, factory, seeder for `UserModel`. |
| `bootstrap/` | Registers `DomainServiceProvider`. |
| `tests/Feature/GraphQL/` | Exercises adapter path end to end. |
| `plugins/restclient/` | Manual `.http` requests against GraphQL. |
| `docs/System_Architecture.md` | Global architecture reference. |

## Entry Points

- GraphQL: `UserQueryResolver::user()`, `UserQueryResolver::users()`, `AuthMutationResolver::login()`.
- `UserModel` — Eloquent model, Laravel auth provider model, Sanctum token source.
- `EloquentUserRepository`, `LaravelPasswordHasher`, `SanctumTokenIssuer` — port implementations.
- `DomainServiceProvider::register()`.

## Key Flows

1. Lighthouse instantiates a resolver through the container.
2. Resolver calls an Application use case.
3. Use case calls contracts; `EloquentUserRepository` queries `UserModel` and maps rows to domain entities.
4. Use case maps entities to DTOs; resolver returns DTO or `LengthAwarePaginator`.
5. Lighthouse applies `@rename` for snake_case fields.
6. For `login`, `AuthMutationResolver` builds `LoginInputDTO`, calls `LoginUseCase` (hasher + token issuer ports), returns `AuthOutputDTO`; `InvalidCredentialsException` becomes `INVALID_CREDENTIALS`.

## Critical Files

| File | Summary |
|---|---|
| `Database/Eloquent/UserModel.php` | Eloquent/auth model; table `users`; factory override. |
| `Database/Eloquent/Repositories/EloquentUserRepository.php` | Repository adapter and domain mapper. |
| `GraphQL/schema.graphql` | Root schema: `DateTime` scalar and imports. |
| `GraphQL/user.graphql` | User type and query contract. |
| `GraphQL/auth.graphql` | Login mutation and `AuthPayload`. |
| `GraphQL/Resolvers/Queries/UserQueryResolver.php` | Query delivery adapter. |
| `GraphQL/Resolvers/Mutations/AuthMutationResolver.php` | `login` delivery adapter. |
| `GraphQL/Errors/InvalidCredentialsError.php` | `INVALID_CREDENTIALS` error mapping. |
| `Security/LaravelPasswordHasher.php` | Password verification adapter. |
| `Security/SanctumTokenIssuer.php` | Token issuance adapter. |
| `Providers/DomainServiceProvider.php` | Interface bindings. |

## Technical Notes & Identified Debt

- `user`/`users` queries are unauthenticated; authorization must be added before shared deployment.
- Login-issued tokens are not enforced on any GraphQL field; no `@guard` and no Sanctum guard wired to resolvers.
- Tokens are stored in `personal_access_tokens` with no expiry configured (`config/sanctum.php` `expiration = null`) and no revocation endpoint.
- `SanctumTokenIssuer` couples directly to `UserModel` instead of the repository contract and throws generic `RuntimeException` when the user row is missing.
- Repository reads the hashed password into the domain entity; DTO never exposes it.
- No PHPStan/PHPArkitect boundary checks exist; no `Core` shared kernel.
- `config/lighthouse.php` namespace defaults point to non-existent `App\GraphQL\*` paths; current schema uses fully-qualified resolver names.
