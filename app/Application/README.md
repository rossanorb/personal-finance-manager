# Application Layer (`app/Application`)

## Module Purpose

Coordinates use cases. The layer orchestrates domain objects and ports, applies transaction or validation boundaries, and returns DTOs to delivery adapters.

## Primary Responsibility

Implement application-specific business flows without depending on Infrastructure or delivery frameworks.

## Existing Features

- `User/UseCase/FindUserByIdUseCase.php`: returns a user DTO or `null`.
- `User/UseCase/FindUserByEmailUseCase.php`: returns a user DTO or `null`.
- `User/UseCase/ListUsersUseCase.php`: validates page/size bounds, counts, searches, and maps results.
- `User/DTO/UserOutputDTO.php`: presentation-safe user fields; excludes the password hash.
- `User/DTO/UserPageOutputDTO.php`: items, total, per-page, and current page.
- `Auth/UseCase/LoginUseCase.php`: authenticates by email/password and returns an `AuthOutputDTO`.
- `Auth/DTO/LoginInputDTO.php`: email, password, and device name.
- `Auth/DTO/AuthOutputDTO.php`: access token plus `UserOutputDTO`.
- `Auth/Port/PasswordHasherInterface.php` and `Auth/Port/TokenIssuerInterface.php`: framework-free ports implemented in Infrastructure.

No category, transaction, installment, report, or projection use case exists.

## Internal & External Dependencies

- `App\Domain\User\Repository\UserRepositoryInterface` and domain entities.
- `App\Domain\User\Exception\InvalidCredentialsException` for failed authentication.
- PHP standard library only; no Laravel, Eloquent, or GraphQL imports.
- `ListUsersUseCase` caps page size at 100 and normalizes page numbers to at least 1.
- `LoginUseCase` verifies the password through a port and issues the token through a port.

## Related Modules

| Module | Relationship |
|---|---|
| `app/Domain/User/` | Provides entities, value objects, and repository contracts. |
| `app/Infrastructure/GraphQL/` | Calls the use cases from the GraphQL resolvers. |
| `app/Infrastructure/Database/` | Implements the repository contract injected into the use cases. |
| `app/Infrastructure/Security/` | Implements the password hasher and token issuer ports. |
| `tests/Feature/GraphQL/` | Exercises the use cases through GraphQL. |
| `SDD/System_Architecture.md` | Defines the dependency rule (AR-027, AR-029). |

## Entry Points

- `FindUserByIdUseCase::execute(string $id): ?UserOutputDTO`.
- `FindUserByEmailUseCase::execute(string $email): ?UserOutputDTO`.
- `ListUsersUseCase::execute(?string $name, int $page, int $perPage): UserPageOutputDTO`.
- `LoginUseCase::__invoke(LoginInputDTO $input): AuthOutputDTO`.

## Key Flows

1. `UserQueryResolver` calls a find or list use case.
2. The use case normalizes input and calls the repository contract.
3. The use case maps domain entities to `UserOutputDTO` instances.
4. The list use case returns a page DTO; the resolver converts it to a Laravel paginator.
5. `LoginUseCase` loads the user, verifies the password through the hasher port, and issues a token through the token-issuer port.

## Critical Files

| File | Summary |
|---|---|
| `User/UseCase/FindUserByIdUseCase.php` | Single-user lookup by id. |
| `User/UseCase/FindUserByEmailUseCase.php` | Single-user lookup by email. |
| `User/UseCase/ListUsersUseCase.php` | Pagination and name filtering. |
| `User/DTO/UserOutputDTO.php` | Output boundary and GraphQL field source. |
| `User/DTO/UserPageOutputDTO.php` | Paginated result boundary. |
| `Auth/UseCase/LoginUseCase.php` | Credential verification and token issuance flow. |
| `Auth/Port/PasswordHasherInterface.php` | Password verification port. |
| `Auth/Port/TokenIssuerInterface.php` | Access token issuance port. |

## Technical Notes & Identified Debt

- Read use cases return `null` instead of throwing a domain not-found exception.
- Password hashing lives behind `PasswordHasherInterface`; there is no `Application/User/Port/`.
- `LoginInputDTO` is the only input DTO; the user queries still take scalar arguments.
- `LoginUseCaseTest` covers the auth use case with in-memory fakes; user read coverage remains through GraphQL feature tests.
- Database transactions are not needed for the read-only User slice.
- The layer has no framework dependencies; keep it that way (AR-027).
