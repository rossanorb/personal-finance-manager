# Personal Finance Manager

Backend-only GraphQL API built with Laravel 13, Lighthouse, Sanctum, and Octane. The repository currently implements only the User/Auth slice; the financial domain (categories, transactions, installments, reports) does not exist yet.

## Purpose

The long-term product goal is to record income, expenses, and investments; classify movements with user-owned categories; generate installment plans; and report realized spending or project future installments. Users are equal and can access only their own data.

**Current implementation:** account registration, email confirmation, password reset, and `login` issuing a Sanctum personal access token. Unverified users cannot log in, verification and password-reset emails are dispatched through Redis-backed queued jobs, and only the authenticated auth payload exposes user data. See `docs/specs/spec01-auth-account-lifecycle.md` for the feature specification and `docs/System_Purpose.md` for product context.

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
- `app/Infrastructure/` — Eloquent adapters, GraphQL schema/resolvers, Jobs, Mailables, Sanctum/Laravel adapters, provider bindings.
- `app/Providers/` — Laravel scaffold (`AppServiceProvider`).

## Current state

- Laravel 13.42 scaffold with Lighthouse 6.77, Sanctum 4.5, and Octane 2.24 configured.
- GraphQL mutations: `register`, `confirmEmail`, `requestPasswordReset`, `resetPassword`, and `login`; `Query.health` exposes the lightweight health field.
- Email verification tokens and password-reset tokens are stored as SHA-256 hashes with expiry; verification tokens are single-use.
- Queued jobs `SendEmailVerificationJob` and `SendPasswordResetEmailJob` send emails through the configured mailer; Redis is required for workers.
- Public `user`/`users` read queries were removed; user data is available through `AuthPayload.user` after login.
- No category, transaction, installment, report, logout, or token-revocation functionality exists.
- Tests: `php artisan test` (PHPUnit 12).

## Documentation

Start at `docs/README.md`:

| Document | Content |
|---|---|
| `docs/README.md` | Documentation index. |
| `docs/System_Purpose.md` | Core purpose, problems solved, implemented flows, actors, capabilities, product vision (`[Hypothesis]`), and operational context. |
| `docs/System_Architecture.md` | Architecture, patterns, rules, conventions, layer boundaries, flows, dependencies, risks, and implementation guidelines. |
| `docs/spec-template.md` | Specification template. |
| `docs/specs/spec01-auth-account-lifecycle.md` | Auth account-lifecycle feature specification. |

## Local development

```bash
# Docker runtime
docker compose up -d --build
docker compose logs -f app
docker compose exec app php artisan queue:work redis --tries=3
docker compose down

# Inside the application environment
composer install
php artisan migrate
composer test
vendor/bin/pint --test
```

The GraphQL endpoint is `/graphql`; GraphiQL is available at `/graphiql` in local development. The health endpoint is `/up`.

Manual GraphQL requests are in `plugins/restclient/user.graphql.http` (VS Code REST Client). Copy verification/reset tokens from the delivered email into the variables at the top of the file.

## Known constraints and risks

- Issued Sanctum tokens do not expire (`sanctum.expiration = null`) and there is no logout/revocation endpoint.
- `login`, registration, and password-reset requests have no rate limiting.
- Email verification and password-reset delivery require a running Redis queue worker; dispatch failures are logged without exposing errors to clients.
- `.env.example` commits a concrete `APP_KEY` and DB credentials, and `docker-compose.yml` hard-codes the MySQL root password.
- GraphQL is the only domain API; no REST domain endpoints are implemented.
- Database queries must remain portable between MySQL 5.7 and SQLite tests.
- Code running under Octane must remain stateless/safe across requests.
