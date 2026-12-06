# Domain Layer (`app/Domain`)

## Module Purpose

Contains the enterprise business rules in pure PHP. The layer is the innermost part of the architecture and must not depend on Laravel, Eloquent, GraphQL, HTTP, or Infrastructure.

## Primary Responsibility

Define entities, value objects, repository contracts, and domain exceptions for each business module.

## Existing Features

- `User/Model/User.php`: immutable user entity with identity, name, email, password hash, verification timestamp, and audit timestamps.
- `User/Model/UserId.php`: non-empty user identifier value object with `getValue()` and equality.
- `User/Repository/UserRepositoryInterface.php`: contracts for find by id, find by email, name search, and count.

No category, transaction, installment, report, or shared value object exists yet.

## Internal & External Dependencies

- PHP 8.4 standard library only (`DateTimeImmutable`, `InvalidArgumentException`).
- No Laravel, Eloquent, Lighthouse, or Infrastructure imports.
- The User entity holds the password hash for future authentication work but does not hash or verify it.

## Related Modules

| Module | Relationship |
|---|---|
| `app/Application/` | Calls the repository contracts and consumes entities. |
| `app/Infrastructure/` | Implements the repository contracts and maps Eloquent rows to entities. |
| `app/Infrastructure/GraphQL/` | Never imports Domain directly; Application DTOs are the boundary. |
| `SDD/System_Architecture.md` | Defines the dependency rule (AR-026, AR-027). |

## Entry Points

- `UserRepositoryInterface::findById(UserId $id): ?User`.
- `UserRepositoryInterface::findByEmail(string $email): ?User`.
- `UserRepositoryInterface::search(?string $name, int $limit, int $offset): array`.
- `UserRepositoryInterface::count(?string $name): int`.
- Domain getters on `User` and `UserId`.

## Key Flows

1. An Application use case creates a `UserId` from a scalar identifier.
2. The use case calls the repository contract.
3. The Infrastructure adapter returns domain `User` entities.
4. The use case maps entities to Application DTOs; Domain never knows about the GraphQL schema.

## Critical Files

| File | Summary |
|---|---|
| `User/Model/User.php` | Immutable domain entity. |
| `User/Model/UserId.php` | Typed identity value object. |
| `User/Repository/UserRepositoryInterface.php` | Read contract implemented by Infrastructure. |

## Technical Notes & Identified Debt

- `User` has no behavior beyond data access; registration, password verification, and profile changes are not implemented.
- There is no `Domain/User/Exception/` yet; missing users are represented by `null` in read use cases.
- `Domain/Shared/ValueObject/` does not exist; shared value objects should be added only when reused.
- No domain unit tests exist; GraphQL feature tests exercise the layer indirectly.
- Boundary enforcement is manual until PHPStan/PHPArkitect is added (R-026).
