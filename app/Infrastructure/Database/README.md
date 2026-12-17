# Database Infrastructure (`app/Infrastructure/Database`)

## Module Purpose

Provides the Eloquent persistence adapter for the Domain `UserRepositoryInterface` and owns the Eloquent user model used by Laravel authentication, Sanctum token issuance, factories, and seeders.

## Primary Responsibility

Translate between the `users` table and the framework-free `Domain\User\Model\User` entity and keep all Eloquent query details inside Infrastructure.

## Existing Features

- `Eloquent/UserModel.php`:
  - Extends `Illuminate\Foundation\Auth\User` (`Authenticatable`), uses `HasApiTokens`, `HasFactory`, `Notifiable`.
  - Table `users`; `#[Fillable(['name', 'email', 'password'])]`; `#[Hidden(['password', 'remember_token'])]`.
  - Casts `email_verified_at` to `datetime` and `password` to `hashed`.
  - `newFactory()` returns `Database\Factories\UserFactory`.
- `Eloquent/Repositories/EloquentUserRepository.php`:
  - Implements `UserRepositoryInterface`.
  - `findById`: `UserModel::find`.
  - `findByEmail`: `where('email', $email)->first()`.
  - `search(?string $name, int $limit, int $offset)`: applies optional `where('name', 'like', $name)`, orders by `id`, applies `offset`/`limit`, maps to domain entities.
  - `count(?string $name)`: same name filter without pagination.
  - `toDomain()` maps Eloquent attributes to `User`, passing the password hash through, using `new DateTimeImmutable` as fallback for missing timestamps.

No category, transaction, installment-plan, or report persistence exists.

## Internal & External Dependencies

- `laravel/framework` — Eloquent models, query builder, casts, attributes, pagination.
- `laravel/sanctum` — `HasApiTokens` on `UserModel`.
- `App\Domain\User\Model\User` and `UserId`.
- `App\Domain\User\Repository\UserRepositoryInterface`.
- `Database\Factories\UserFactory` referenced by `UserModel::newFactory()`.
- Database schema from `database/migrations/`.

## Related Modules

| Module | Relationship |
|---|---|
| `app/Domain/User/` | Defines the entity and repository contract implemented here. |
| `app/Application/User/` and `app/Application/Auth/` | Consume the contract through the container. |
| `app/Infrastructure/Providers/` | Binds `UserRepositoryInterface` to `EloquentUserRepository`. |
| `app/Infrastructure/Security/` | `SanctumTokenIssuer` queries `UserModel` directly for token issuance. |
| `app/Infrastructure/GraphQL/` | Reads reach this adapter through Application use cases. |
| `config/auth.php` | Configures `UserModel` as the Eloquent user provider model. |
| `database/` | Provides `users` and `personal_access_tokens` tables and the factory. |

## Entry Points

- `EloquentUserRepository::findById(UserId $id): ?User`.
- `EloquentUserRepository::findByEmail(string $email): ?User`.
- `EloquentUserRepository::search(?string $name, int $limit, int $offset): array`.
- `EloquentUserRepository::count(?string $name): int`.
- `UserModel` — used by auth provider, factory, seeder, and `SanctumTokenIssuer`.

## Key Flows

1. GraphQL query → Application use case → `UserRepositoryInterface` → `EloquentUserRepository`.
2. Repository queries `users` through `UserModel`, then maps every row to a `Domain\User\Model\User`.
3. `login` loads a domain user through `findByEmail` and later `SanctumTokenIssuer` loads `UserModel` by id to create a personal access token.
4. Tests and seeders create users through `UserFactory` against `UserModel`.

## Critical Files

| File | Summary |
|---|---|
| `Eloquent/UserModel.php` | Eloquent/auth model in table `users` with Sanctum tokens. |
| `Eloquent/Repositories/EloquentUserRepository.php` | Repository adapter and domain mapper. |

## Technical Notes & Identified Debt

- `findByEmail` performs an exact, case-sensitive lookup as provided by the caller; email normalization is left to the Application layer (which currently does not trim or lowercase).
- `name` filter values are passed to SQL `LIKE` unchanged, so callers control wildcards (`%`, `_`).
- Ordering is always by `id`, and offset-based pagination is used.
- `toDomain` carries the hashed password into the Domain entity; `UserOutputDTO` excludes it from API responses.
- `SanctumTokenIssuer` bypasses this repository and queries `UserModel` directly.
- No write/save methods exist on the repository contract or adapter.
- No automated boundary checks enforce that Eloquent types stay inside Infrastructure.
