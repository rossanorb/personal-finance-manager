# Security Infrastructure (`app/Infrastructure/Security`)

## Module Purpose

Implements the Application authentication ports using Laravel and Sanctum primitives, keeping application use cases free of framework security details.

## Primary Responsibility

Verify password hashes and issue API personal access tokens.

## Existing Features

- `LaravelPasswordHasher.php` — implements `PasswordHasherInterface::verify(string $plainPassword, string $passwordHash): bool` using `Illuminate\Support\Facades\Hash::check`.
- `SanctumTokenIssuer.php` — implements `TokenIssuerInterface::issueToken(UserId $userId, string $deviceName): string`:
  - Loads `UserModel` by id.
  - Throws `RuntimeException('User record not found for token issuance.')` if missing.
  - Returns `createToken($deviceName)->plainTextToken`.

Both classes are `final`, declare `strict_types=1`, and are stateless.

No token revocation, refresh, expiry policy, or login throttling implementation exists.

## Internal & External Dependencies

- `laravel/framework` — `Hash` facade.
- `laravel/sanctum` — `HasApiTokens::createToken()` used through `UserModel`.
- `App\Application\Auth\Port\PasswordHasherInterface` and `TokenIssuerInterface`.
- `App\Domain\User\Model\UserId`.
- `App\Infrastructure\Database\Eloquent\UserModel`.
- Framework hashing defaults (no published `config/hashing.php`) and `config/sanctum.php` (`expiration = null`).

## Related Modules

| Module | Relationship |
|---|---|
| `app/Application/Auth/` | Defines the ports implemented here and consumes them in `LoginUseCase`. |
| `app/Infrastructure/Providers/` | Binds the ports to these adapters. |
| `app/Infrastructure/Database/` | Provides `UserModel` on table `users`. |
| `database/` | `personal_access_tokens` migration stores issued tokens. |
| `config/sanctum.php` | Token expiration and guard settings. |
| `app/Infrastructure/GraphQL/` | `login` mutation indirectly invokes both adapters. |

## Entry Points

- `LaravelPasswordHasher::verify(string $plainPassword, string $passwordHash): bool`.
- `SanctumTokenIssuer::issueToken(UserId $userId, string $deviceName): string`.
- Both are resolved through the container via their interfaces.

## Key Flows

1. `LoginUseCase` loads the domain user and passes the password hash to `PasswordHasherInterface::verify`.
2. On success, `LoginUseCase` calls `TokenIssuerInterface::issueToken` with the user id and device name (default `api` from `LoginInputDTO`).
3. `SanctumTokenIssuer` loads `UserModel` and persists a new token in `personal_access_tokens`, returning the plaintext token string.
4. `AuthOutputDTO` returns the token and user DTO to the GraphQL resolver.

## Critical Files

| File | Summary |
|---|---|
| `LaravelPasswordHasher.php` | `Hash::check`-based password verification adapter. |
| `SanctumTokenIssuer.php` | Sanctum personal access token issuance adapter. |

## Technical Notes & Identified Debt

- `config/sanctum.php` sets `expiration = null`, so issued tokens do not expire; no revocation endpoint exists.
- No token abilities are passed; Sanctum defaults to `['*']`.
- Issued tokens are not currently enforced on any GraphQL field; authentication is effectively unused outside the login response.
- No login rate limiting/throttling is implemented.
- `SanctumTokenIssuer` queries `UserModel` directly instead of using `UserRepositoryInterface`, coupling the security adapter to Eloquent.
- If the referenced user row disappears between lookup and issuance, a generic `RuntimeException` propagates rather than a domain error.
- Neither adapter has dedicated tests; they are exercised indirectly by `tests/Feature/GraphQL/LoginTest.php`.
