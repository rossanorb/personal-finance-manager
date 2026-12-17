# Auth Application Slice (`app/Application/Auth`)

## Module Purpose

Implements the login application flow: validating credentials and issuing an access token through framework-free ports.

## Primary Responsibility

Orchestrate user lookup, password verification, and token issuance without knowing about Laravel, Sanctum, GraphQL, or HTTP.

## Existing Features

- `UseCase/LoginUseCase.php`:
  - `__invoke(LoginInputDTO $input): AuthOutputDTO`.
  - Loads the user through `UserRepositoryInterface::findByEmail($input->email)`.
  - Reads the domain user's password hash; throws `InvalidCredentialsException` if the user or hash is missing.
  - Verifies the password through `PasswordHasherInterface::verify`.
  - On mismatch, throws `InvalidCredentialsException`.
  - On success, issues a token through `TokenIssuerInterface::issueToken($user->getId(), $input->device)`.
  - Returns `AuthOutputDTO(accessToken, UserOutputDTO)`.
- `DTO/LoginInputDTO.php`:
  - Readonly properties `email`, `password`, and `device` (defaults to `'api'`).
- `DTO/AuthOutputDTO.php`:
  - Readonly properties `accessToken` and `user` (`UserOutputDTO`).
- `Port/PasswordHasherInterface.php`:
  - `verify(string $plainPassword, string $passwordHash): bool`.
- `Port/TokenIssuerInterface.php`:
  - `issueToken(UserId $userId, string $deviceName): string`.

No registration, logout, token refresh/revocation, password reset, or email verification use case exists.

## Internal & External Dependencies

- `App\Domain\User\Repository\UserRepositoryInterface`.
- `App\Domain\User\Exception\InvalidCredentialsException`.
- `App\Domain\User\Model\UserId` (through the token issuer signature).
- `App\Application\User\DTO\UserOutputDTO`.
- `DateTimeImmutable` only through `UserOutputDTO`/domain usage; no Laravel, Eloquent, Lighthouse, or HTTP imports.

## Related Modules

| Module | Relationship |
|---|---|
| `app/Domain/User/` | Provides user entity, repository contract, user id, and the invalid-credentials exception. |
| `app/Application/User/` | Provides `UserOutputDTO` used in `AuthOutputDTO`. |
| `app/Infrastructure/Security/` | Implements `PasswordHasherInterface` and `TokenIssuerInterface`. |
| `app/Infrastructure/Database/` | Implements `UserRepositoryInterface` used by `LoginUseCase`. |
| `app/Infrastructure/GraphQL/` | `AuthMutationResolver` builds `LoginInputDTO` and invokes `LoginUseCase`. |
| `app/Infrastructure/Providers/` | Binds repository and ports. |
| `tests/Unit/Application/Auth/` | `LoginUseCaseTest` with hand-written fakes. |
| `tests/Feature/GraphQL/LoginTest.php` | End-to-end login behavior and error code contract. |

## Entry Points

- `LoginUseCase::__invoke(LoginInputDTO $input): AuthOutputDTO`.
- `LoginInputDTO::__construct(string $email, string $password, string $device = 'api')`.
- `AuthOutputDTO::__construct(string $accessToken, UserOutputDTO $user)`.
- `PasswordHasherInterface::verify(string $plainPassword, string $passwordHash): bool`.
- `TokenIssuerInterface::issueToken(UserId $userId, string $deviceName): string`.

## Key Flows

1. `AuthMutationResolver@login` constructs `LoginInputDTO` from GraphQL arguments (default device `api`).
2. `LoginUseCase` finds the user by email.
3. Missing user, missing hash, or failed `PasswordHasherInterface::verify` all raise `InvalidCredentialsException`.
4. Valid credentials call `TokenIssuerInterface::issueToken` with the user id and device name.
5. `LoginUseCase` returns `AuthOutputDTO` containing the plaintext token and `UserOutputDTO`.
6. The resolver returns it; Lighthouse renames `access_token`/`accessToken` as declared in `auth.graphql`.

## Critical Files

| File | Summary |
|---|---|
| `UseCase/LoginUseCase.php` | Credential verification and token issuance orchestration. |
| `DTO/LoginInputDTO.php` | Login input boundary; default device `api`. |
| `DTO/AuthOutputDTO.php` | Login output boundary with token and user. |
| `Port/PasswordHasherInterface.php` | Password verification port. |
| `Port/TokenIssuerInterface.php` | Token issuance port. |

## Technical Notes & Identified Debt

- `LoginUseCase` does not trim or normalize the email before lookup; whitespace or case differences fail the lookup.
- `Port/TokenIssuerInterface.php` is the only file here without `declare(strict_types=1)`.
- The same `InvalidCredentialsException` covers unknown email, missing hash, and wrong password, preventing account-existence leaks through the GraphQL error.
- Password hash verification uses the stored hash directly; no rehash-on-login behavior exists.
- No throttling, lockout, or magic-link/MFA flow exists at the Application layer.
- LoginUseCase is covered by `tests/Unit/Application/Auth/LoginUseCaseTest.php` (4 tests).
