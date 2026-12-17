# Personal Finance Manager

Backend-only GraphQL API built with Laravel 13, Lighthouse, Sanctum, and Octane. The repository currently implements only the User/Auth slice (login plus user read queries); the financial domain (categories, transactions, installments, reports) does not exist yet.

## Purpose

The long-term product goal is to record income, expenses, and investments; classify movements with user-owned categories; generate installment plans; and report realized spending or project future installments. Users are equal and can access only their own data.

**Current implementation:** `login` mutation issuing a Sanctum personal access token, and `user(id|email)` / `users(name, pagination)` read queries. User queries are currently unauthenticated, and issued tokens are not enforced on any field. See `docs/System_Purpose.md` for the as-is purpose and clearly marked hypotheses about intended product scope.

## Stack

| Component | Choice |
|---|---|
| Backend | Laravel 13.42 / PHP 8.4 |
| Runtime | Laravel Octane 2.24 (Swoole via Docker entrypoint) |
| API | GraphQL through Lighthouse 6.77 (schema-first) |
| Authentication | Laravel Sanctum 4.5 personal access tokens |
| Database | MySQL 5.7 |
| Ephemeral state | Redis (sessions, cache, queues) |
| Runtime environment | Docker Compose: `app`, `nginx`, `mysql`, `redis` |
| Tests | PHPUnit 12 |
| Formatting | Laravel Pint |

Code is organized in a monolithic Clean Architecture layout under `app/`:

- `app/Domain/` — pure PHP entities, value objects, repository contracts, exceptions.
- `app/Application/` — use cases, DTOs, framework-free ports.
- `app/Infrastructure/` — Eloquent adapters, GraphQL schema/resolvers, Sanctum/Laravel adapters, provider bindings.
- `app/Core/` — not created.
- `app/Http/` and `app/Providers/` — Laravel scaffold (base controller unused; `AppServiceProvider` empty).

## Current state

- Laravel 13.42 scaffold with Lighthouse 6.77, Sanctum 4.5, and Octane 2.24 configured.
- Clean Architecture User slice: `Domain\User\Model\User` / `UserId`, `UserRepositoryInterface`, Application use cases/DTOs, Eloquent `UserModel` / `EloquentUserRepository`, and GraphQL resolvers.
- `users` and `personal_access_tokens` migrations; `UserFactory` and `DatabaseSeeder` target `App\Infrastructure\Database\Eloquent\UserModel`; `config/auth.php` also uses it.
- GraphQL `user` and `users` queries use custom resolvers (unauthenticated; must be guarded or removed before shared deployment).
- `login` mutation issues a Sanctum personal access token through `LoginUseCase`; invalid credentials return GraphQL error code `INVALID_CREDENTIALS`.
- No category, transaction, installment, report, registration, logout, token revocation, or password-reset functionality exists.
- Existing tests: 14 tests, 34 assertions pass (`php artisan test`).

## Documentation

As-is documentation lives in `docs/` (start at `docs/README.md`):

| Document | Content |
|---|---|
| `docs/README.md` | Documentation index and module README map. |
| `docs/System_Purpose.md` | Core purpose, problems solved, implemented flows, actors, capabilities, product vision (`[Hypothesis]`), and operational context. |
| `docs/System_Architecture.md` | Architecture, patterns, rules, conventions, layer boundaries, flows, dependencies, risks, and implementation guidelines. |
| `docs/draft-zero.txt` | Documentation-generation pattern used as the base. |

Local module documentation lives in each relevant directory:

- `app/README.md`, `app/Application/README.md`, `app/Application/Auth/README.md`, `app/Application/User/README.md`
- `app/Domain/README.md`, `app/Domain/User/README.md`
- `app/Http/README.md`, `app/Providers/README.md`
- `app/Infrastructure/README.md`, `app/Infrastructure/Database/README.md`, `app/Infrastructure/Providers/README.md`, `app/Infrastructure/Security/README.md`, `app/Infrastructure/GraphQL/README.md`
- `bootstrap/README.md`, `config/README.md`, `database/README.md`, `docker/README.md`, `plugins/restclient/README.md`, `public/README.md`, `resources/README.md`, `routes/README.md`, `storage/README.md`, `tests/README.md`

Working drafts under `notes/` and `memory-bank/` are Git-ignored and are not part of the as-is documentation baseline.

## Local development

```bash
# Docker runtime
docker compose up -d --build
docker compose logs -f app
docker compose down

# Inside the application environment
composer install
php artisan migrate
composer test
vendor/bin/pint --test
```

The GraphQL endpoint is `/graphql`; GraphiQL is available at `/graphiql` in local development. The health endpoint is `/up`.

Manual GraphQL requests are in `plugins/restclient/user.graphql.http` (VS Code REST Client). Run the `Login` request first to capture the access token; note that `user`/`users` do not enforce it yet.

## Known constraints and risks

- `user` and `users` queries (including emails) are unauthenticated; tokens issued by `login` are not enforced anywhere.
- Issued tokens do not expire (`sanctum.expiration = null`) and there is no revocation endpoint.
- `login` has no rate limiting.
- `.env.example` commits a concrete `APP_KEY` and DB credentials, and `docker-compose.yml` hard-codes the MySQL root password.
- GraphQL is the only domain API; no REST domain endpoints are implemented.
- Database queries must remain portable between MySQL 5.7 and SQLite tests.
- Code running under Octane must remain stateless/safe across requests.
