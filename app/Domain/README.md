# Domain Layer (`app/Domain`)

## Module Purpose

Contains enterprise business rules in pure PHP. It is the innermost layer and does not depend on Laravel, Eloquent, GraphQL, HTTP, or Infrastructure.

## Primary Responsibility

Define entities, value objects, repository contracts, and domain exceptions for each business module.

## Existing Features

- `User/Model/User.php` — `final readonly` user entity with `UserId` id, `name`, `email`, nullable `password` hash, nullable `emailVerifiedAt` (`DateTimeImmutable`), `createdAt`, `updatedAt`; getters only, no behavior beyond accessors.
- `User/Model/UserId.php` — `final readonly` non-empty identifier; constructor rejects empty/whitespace with `InvalidArgumentException`; `fromString`, `getValue`, `equals`, `__toString`.
- `User/Repository/UserRepositoryInterface.php` — read contract:
  - `findById(UserId $id): ?User`
  - `findByEmail(string $email): ?User`
  - `search(?string $name, int $limit, int $offset): list<User>`
  - `count(?string $name): int`
- `User/Exception/InvalidCredentialsException.php` — `RuntimeException` with message `Invalid credentials.`.

No category, transaction, installment, report, or shared value object exists.

## Internal & External Dependencies

- PHP standard library only (`DateTimeImmutable`, `InvalidArgumentException`, `RuntimeException`).
- No Laravel, Eloquent, Lighthouse, HTTP, or Infrastructure imports.

## Related Modules

| Module | Relationship |
|---|---|
| `app/Application/User/` | Calls repository contract and maps entities to DTOs. |
| `app/Application/Auth/` | Uses repository contract and `InvalidCredentialsException`. |
| `app/Infrastructure/Database/` | Implements `UserRepositoryInterface` and maps rows to entities. |
| `app/Infrastructure/GraphQL/` | Never imports Domain directly; Application DTOs are the boundary. |
| `docs/System_Architecture.md` | Global architecture reference. |

## Entry Points

- `UserRepositoryInterface::findById(UserId $id): ?User`.
- `UserRepositoryInterface::findByEmail(string $email): ?User`.
- `UserRepositoryInterface::search(?string $name, int $limit, int $offset): array`.
- `UserRepositoryInterface::count(?string $name): int`.
- Getters on `User` and `UserId`; `UserId::fromString()`, `UserId::equals()`, `UserId::getValue()`, `(string) UserId`.
- `InvalidCredentialsException` thrown on failed login.

## Key Flows

1. Application creates `UserId` from a scalar id and calls the repository contract.
2. Infrastructure adapter returns domain `User` entities or `null`.
3. Application maps entities to DTOs; Domain never knows about GraphQL.

## Critical Files

| File | Summary |
|---|---|
| `User/Model/User.php` | Immutable user entity with getters. |
| `User/Model/UserId.php` | Typed identity value object with validation and equality. |
| `User/Repository/UserRepositoryInterface.php` | Read contract implemented by Infrastructure. |
| `User/Exception/InvalidCredentialsException.php` | Authentication failure exception. |

## Technical Notes & Identified Debt

- `UserRepositoryInterface` has no `save`/write methods; registration and profile changes are not possible through the contract.
- Missing users are represented by `null`; there is no `UserNotFoundException`.
- No domain unit tests exist; GraphQL feature tests and `LoginUseCaseTest` exercise entities indirectly.
- No `Domain/Shared/ValueObject` exists.
- Boundary rules are enforced by convention only; no automated architecture checks are configured.
