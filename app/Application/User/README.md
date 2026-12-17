# User Application Slice (`app/Application/User`)

## Module Purpose

Implements read-only application use cases and DTOs for users: lookup by id, lookup by email, and paginated listing with optional name filtering.

## Primary Responsibility

Coordinate `UserRepositoryInterface` access, normalize pagination input, and expose safe output DTOs that exclude credentials.

## Existing Features

- `UseCase/FindUserByIdUseCase.php`:
  - `execute(string $id): ?UserOutputDTO`.
  - Returns `null` when `trim($id) === ''`; otherwise converts to `UserId::fromString($id)` and returns `UserOutputDTO` or `null`.
- `UseCase/FindUserByEmailUseCase.php`:
  - `execute(string $email): ?UserOutputDTO`.
  - Returns `null` when `trim($email) === ''`; otherwise queries the repository and maps to `UserOutputDTO` or `null`.
- `UseCase/ListUsersUseCase.php`:
  - `execute(?string $name, int $page, int $perPage): UserPageOutputDTO`.
  - Clamps `page` to at least 1 and `perPage` to `[1, 100]`.
  - Normalizes `''` name to `null` (whitespace-only names are preserved).
  - Fetches `count` and `search` (`offset = (page - 1) * perPage`) and maps entities to DTOs.
  - `defaultPerPage(): int` returns `10`.
- `DTO/UserOutputDTO.php`:
  - Readonly `id` (string), `name`, `email`, `emailVerifiedAt` (`?DateTimeImmutable`), `createdAt`, `updatedAt`.
  - `fromDomain(User $user): self`; never exposes the password hash.
- `DTO/UserPageOutputDTO.php`:
  - Readonly `items` (`list<UserOutputDTO>`), `total`, `perPage`, `currentPage`.

No create/update/delete user use case exists.

## Internal & External Dependencies

- `App\Domain\User\Repository\UserRepositoryInterface`.
- `App\Domain\User\Model\User` and `UserId`.
- PHP standard library (`DateTimeImmutable`); no Laravel, Eloquent, Lighthouse, or HTTP imports.

## Related Modules

| Module | Relationship |
|---|---|
| `app/Domain/User/` | Provides entity, value object, and repository contract. |
| `app/Application/Auth/` | Uses `UserOutputDTO` for the login response; `LoginUseCase` depends on the same repository contract. |
| `app/Infrastructure\Database/` | Implements the repository contract with Eloquent. |
| `app/Infrastructure/GraphQL/` | `UserQueryResolver` invokes these use cases and converts the page DTO into a `LengthAwarePaginator`. |
| `tests/Feature/GraphQL/UserQueryTest.php` | Covers user lookup, not-found, name filter, and pagination through GraphQL. |

## Entry Points

- `FindUserByIdUseCase::execute(string $id): ?UserOutputDTO`.
- `FindUserByEmailUseCase::execute(string $email): ?UserOutputDTO`.
- `ListUsersUseCase::execute(?string $name, int $page, int $perPage): UserPageOutputDTO`.
- `ListUsersUseCase::defaultPerPage(): int`.
- `UserOutputDTO::fromDomain(User $user): self`.

## Key Flows

1. `UserQueryResolver::user()` checks `id` then `email` arguments and calls the matching find use case.
2. The find use case validates non-empty input, calls the repository contract, and returns a DTO or `null`.
3. `UserQueryResolver::users()` reads `page`, `first` (default `ListUsersUseCase::defaultPerPage()`), and `name`, then calls `ListUsersUseCase::execute`.
4. The list use case clamps bounds, counts total rows, fetches the offset slice, and returns `UserPageOutputDTO`.
5. Resolver wraps DTO items in a `LengthAwarePaginator` for Lighthouse `@paginate`.

## Critical Files

| File | Summary |
|---|---|
| `UseCase/FindUserByIdUseCase.php` | Id lookup with empty-input guard. |
| `UseCase/FindUserByEmailUseCase.php` | Email lookup with empty-input guard. |
| `UseCase/ListUsersUseCase.php` | Bounds clamping, counting, offset pagination, name filter. |
| `DTO/UserOutputDTO.php` | Safe user projection. |
| `DTO/UserPageOutputDTO.php` | Paginated result projection. |

## Technical Notes & Identified Debt

- Lookups return `null` instead of throwing a not-found exception.
- `FindUserByEmailUseCase` checks `trim($email)` for emptiness but passes the original `$email` to the repository, so surrounding whitespace is not removed; `ListUsersUseCase` only converts exact `''` to `null`, not whitespace-only strings.
- `FindUserByIdUseCase` relies on `UserId::fromString` to reject empty/whitespace ids; any non-empty string is accepted as an id (no numeric format validation).
- `ListUsersUseCase` runs two repository queries (`count` + `search`) per call and uses SQL offset pagination.
- Input DTOs are not used for user queries; resolver scalars are passed directly.
- No write operations or ownership filtering exist in this slice.
