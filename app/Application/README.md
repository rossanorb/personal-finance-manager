# Application Layer (`app/Application`)

## Module Purpose

Coordinates application use cases. Orchestrates domain contracts and framework-free ports and returns DTOs to delivery adapters.

## Primary Responsibility

Implement application-specific flows for the User read slice and login without depending on Infrastructure, Laravel, Eloquent, or GraphQL.

## Existing Features

- `User/UseCase/FindUserByIdUseCase.php` — returns `UserOutputDTO` or `null`; `null` for empty/whitespace input.
- `User/UseCase/FindUserByEmailUseCase.php` — returns `UserOutputDTO` or `null`; `null` for empty/whitespace input.
- `User/UseCase/ListUsersUseCase.php` — clamps `page >= 1` and `perPage` to `[1, 100]`, normalizes empty `name` to `null`, counts/searches via repository, maps to `UserPageOutputDTO`; `defaultPerPage()` returns 10.
- `User/DTO/UserOutputDTO.php` — `id`, `name`, `email`, `emailVerifiedAt`, `createdAt`, `updatedAt`; `fromDomain(User)`; excludes password hash.
- `User/DTO/UserPageOutputDTO.php` — `items`, `total`, `perPage`, `currentPage`.
- `Auth/UseCase/LoginUseCase.php` — finds user by email, verifies password hash via port, throws `InvalidCredentialsException` on missing user/hash or failed verification, issues token via port, returns `AuthOutputDTO`.
- `Auth/DTO/LoginInputDTO.php` — `email`, `password`, `device` (default `api`).
- `Auth/DTO/AuthOutputDTO.php` — `accessToken`, `UserOutputDTO`.
- `Auth/Port/PasswordHasherInterface.php` — `verify(string $plainPassword, string $passwordHash): bool`.
- `Auth/Port/TokenIssuerInterface.php` — `issueToken(UserId $userId, string $deviceName): string`.

No category, transaction, installment, report, or projection use case exists.

## Internal & External Dependencies

- `App\Domain\User\Repository\UserRepositoryInterface`, `User`, `UserId`.
- `App\Domain\User\Exception\InvalidCredentialsException`.
- PHP standard library only (`DateTimeImmutable`, `RuntimeException` via domain); no Laravel/Eloquent/GraphQL imports.

## Related Modules

| Module | Relationship |
|---|---|
| `app/Domain/User/` | Provides entities, value objects, repository contract, and exception. |
| `app/Infrastructure/GraphQL/` | Invokes use cases from resolvers and translates exceptions. |
| `app/Infrastructure/Database/` | Implements `UserRepositoryInterface`. |
| `app/Infrastructure/Security/` | Implements `PasswordHasherInterface` and `TokenIssuerInterface`. |
| `tests/Feature/GraphQL/` | Exercises use cases through GraphQL. |
| `tests/Unit/Application/Auth/` | Exercises `LoginUseCase` with hand-written fakes. |
| `docs/System_Architecture.md` | Global architecture reference. |

## Entry Points

- `FindUserByIdUseCase::execute(string $id): ?UserOutputDTO`.
- `FindUserByEmailUseCase::execute(string $email): ?UserOutputDTO`.
- `ListUsersUseCase::execute(?string $name, int $page, int $perPage): UserPageOutputDTO`.
- `ListUsersUseCase::defaultPerPage(): int` (returns 10).
- `LoginUseCase::__invoke(LoginInputDTO $input): AuthOutputDTO`.

## Key Flows

1. `UserQueryResolver` calls a find/list use case or `AuthMutationResolver` builds a `LoginInputDTO` and calls `LoginUseCase`.
2. Read use cases normalize input and call the repository contract; login loads the user and uses hasher/token ports.
3. Use cases map domain entities to DTOs.
4. `ListUsersUseCase` returns a page DTO; the resolver converts it to a Laravel paginator.
5. `LoginUseCase` verifies the password via `PasswordHasherInterface` and issues the token via `TokenIssuerInterface`.

## Critical Files

| File | Summary |
|---|---|
| `User/UseCase/FindUserByIdUseCase.php` | Single-user lookup by id. |
| `User/UseCase/FindUserByEmailUseCase.php` | Single-user lookup by email. |
| `User/UseCase/ListUsersUseCase.php` | Pagination bounds and name filtering. |
| `User/DTO/UserOutputDTO.php` | User output boundary. |
| `User/DTO/UserPageOutputDTO.php` | Paginated result boundary. |
| `Auth/UseCase/LoginUseCase.php` | Login flow. |
| `Auth/DTO/LoginInputDTO.php` | Login input boundary. |
| `Auth/DTO/AuthOutputDTO.php` | Token + user output boundary. |
| `Auth/Port/PasswordHasherInterface.php` | Password verification port. |
| `Auth/Port/TokenIssuerInterface.php` | Token issuance port. |

## Technical Notes & Identified Debt

- Read use cases return `null` instead of throwing a not-found domain exception.
- `FindUserByEmailUseCase` trims only for the emptiness check but passes the untrimmed email to the repository; `LoginUseCase` does not trim/normalize email.
- `FindUserByIdUseCase` accepts any non-empty id string; no format validation.
- `LoginInputDTO` is the only input DTO; user query inputs are scalar resolver arguments.
- `TokenIssuerInterface.php` lacks `declare(strict_types=1);`.
- No transactions are needed for current read/login flows.
- Layer has no framework imports; keep it that way.
