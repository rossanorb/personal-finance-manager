# User Domain (`app/Domain/User`)

## Module Purpose

Defines the User business module in pure PHP: the immutable user entity, typed user identity value object, read repository contract, and invalid-credentials domain exception.

## Primary Responsibility

Hold the framework-free model and contracts that Application and Infrastructure depend on, without depending on either.

## Existing Features

- `Model/User.php`:
  - `final readonly` entity.
  - Constructor properties: `UserId $id`, `string $name`, `string $email`, `?string $password` (nullable hash), `?DateTimeImmutable $emailVerifiedAt`, `DateTimeImmutable $createdAt`, `DateTimeImmutable $updatedAt`.
  - Getters: `getId`, `getName`, `getEmail`, `getPassword`, `getEmailVerifiedAt`, `getCreatedAt`, `getUpdatedAt`.
  - No setters or mutation methods.
- `Model/UserId.php`:
  - `final readonly` value object wrapping a string.
  - Constructor throws `InvalidArgumentException('User ID cannot be empty.')` when `trim($value) === ''`.
  - `fromString(string $value): self`, `getValue(): string`, `equals(self $other): bool`, `__toString(): string`.
- `Repository/UserRepositoryInterface.php`:
  - `findById(UserId $id): ?User`.
  - `findByEmail(string $email): ?User`.
  - `search(?string $name, int $limit, int $offset): array` (documented `list<User>`).
  - `count(?string $name): int`.
- `Exception/InvalidCredentialsException.php`:
  - `final` subclass of `RuntimeException` with message `'Invalid credentials.'`.

No other domain entity, aggregate, domain service, or write contract exists.

## Internal & External Dependencies

- PHP standard library only: `DateTimeImmutable`, `InvalidArgumentException`, `RuntimeException`.
- All files in this module start with `declare(strict_types=1);`.

## Related Modules

| Module | Relationship |
|---|---|
| `app/Application/User/` | Calls `UserRepositoryInterface` and maps `User` entities to DTOs. |
| `app/Application/Auth/` | Calls `UserRepositoryInterface`, reads the password hash, and throws `InvalidCredentialsException`. |
| `app/Infrastructure/Database/` | `EloquentUserRepository` implements the repository contract and constructs `User`/`UserId`. |
| `app/Infrastructure/GraphQL/` | Does not import Domain; interacts only through Application DTOs/use cases (one exception class is caught by `AuthMutationResolver`). |
| `tests/Unit/Application/Auth/LoginUseCaseTest.php` | Constructs `User` and `UserId` with fakes. |

## Entry Points

- `User::__construct(UserId $id, string $name, string $email, ?string $password, ?DateTimeImmutable $emailVerifiedAt, DateTimeImmutable $createdAt, DateTimeImmutable $updatedAt)`.
- `User` getters.
- `UserId::fromString(string $value): self`, `UserId::getValue()`, `UserId::equals()`, `(string) UserId`.
- `UserRepositoryInterface::findById()`, `findByEmail()`, `search()`, `count()`.
- `InvalidCredentialsException` — thrown by `LoginUseCase` and translated by GraphQL delivery.

## Key Flows

1. Application creates a `UserId` from scalar input and calls the repository contract.
2. Infrastructure returns `User` entities or `null`.
3. Application maps `User` entities to `UserOutputDTO`; the password hash never crosses the DTO boundary.
4. `LoginUseCase` compares the verified credentials and throws `InvalidCredentialsException` on any failure path.

## Critical Files

| File | Summary |
|---|---|
| `Model/User.php` | Immutable domain user entity with getters only. |
| `Model/UserId.php` | Non-empty string identity value object with equality. |
| `Repository/UserRepositoryInterface.php` | Read-only repository contract. |
| `Exception/InvalidCredentialsException.php` | Generic authentication failure exception. |

## Technical Notes & Identified Debt

- The entity stores the hashed password, so a domain object can carry a credential if constructed from persistence; no dedicated `UserCredentials` value object exists.
- Email is a plain string; no email value object or normalization rule exists in Domain.
- Repository has no write methods, so registration or profile updates cannot be expressed yet.
- Missing users are represented by `null`; there is no `UserNotFoundException`.
- No `Domain/Shared` types exist; there are no unit tests directly targeting Domain classes.
- Architecture boundaries are enforced by convention only.
