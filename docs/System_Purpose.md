# System Purpose — Personal Finance Manager

**Status:** Initial (as-is) documentation
**Last updated:** 2026-12-17
**Scope:** Describes the product purpose and domain behavior that actually exist in the repository at the time of writing, plus explicitly labeled inferences.
**Documentation pattern:** `docs/draft-zero.txt`

## How to read this document

- **Implemented** means verifiable in source code, schema, migrations, or tests.
- **Stated intent** means described in the repository `README.md` but not implemented in code.
- `[Hypothesis]` marks an inference not directly verifiable from code; validate before treating it as a requirement.
- No financial features (categories, transactions, installments, reports) exist in code today. They are mentioned only where needed to distinguish product context from implemented behavior.

---

## 1. Core Purpose

The repository is named **Personal Finance Manager**. The tracked `README.md` states the intended product purpose:

> "Record income, expenses, and investments; classify each movement with a user-owned category; generate installment plans; and report realized spending or project future installments. All users are equal and can access only their own data."

**What the system actually does today (implemented):** it is a backend GraphQL API that provides the identity/account foundation:

1. Authenticate a user with email and password and issue a personal access token (`login` mutation).
2. Look up a single user account by id or email (`user` query).
3. List user accounts with pagination and optional name filtering (`users` query).
4. Enforce API input shape and email/password checks through the GraphQL schema and password hashing.
5. Run as a containerized Laravel Octane/GraphQL stack (Docker Compose: app, Nginx, MySQL, Redis).

In short, the current system is an **authentication and user-read GraphQL backend**, not yet a working personal finance manager. The broader finance purpose exists only as project intent in `README.md` and must not be assumed implemented.

Evidence: `README.md`, `app/Infrastructure/GraphQL/auth.graphql`, `user.graphql`, `app/Application/Auth/UseCase/LoginUseCase.php`, `app/Application/User/UseCase/*`, `routes/web.php`, `docker-compose.yml`.

---

## 2. Problems Solved

### 2.1 Problems addressed by current code

| Problem | Current implementation |
|---|---|
| A client needs to verify user credentials without exposing or comparing raw hashes. | `login` mutation validates email/password shape, loads the user by email, verifies the stored hash through Laravel `Hash::check`, and issues a Sanctum personal access token. Raw password hashes are never returned in output. |
| Unknown users, wrong passwords, and missing password hashes should produce a consistent, non-enumerating failure. | All three cases throw `InvalidCredentialsException`, translated to a client-safe GraphQL error with `extensions.code = "INVALID_CREDENTIALS"` and no token creation. |
| A client needs to retrieve a user account by id or email. | `user(id, email)` query with mutually exclusive/required argument rules and email validation; returns `null` when not found. |
| A client needs to browse users with pagination and name search. | `users(name)` query using Lighthouse offset pagination; default page size 10, capped at 100 by both directive and use case; optional SQL `LIKE` name filter; returns `data` and `paginatorInfo`. |
| The project needs a portable, containerized local runtime and schema-first API contract. | Docker Compose stack (`app`, `nginx`, `mysql`, `redis`), schema-first Lighthouse GraphQL schema, PHPUnit test suite (14 tests / 34 assertions passing). |

### 2.2 Problems stated as intent but NOT solved in code

The tracked `README.md` states the product intends to solve personal finance tracking: recording income/expenses/investments, user-owned categories, installment plans, realized spending reports, and future-installment projections, with ownership isolation. **No code, schema types, tables, or tests for these capabilities exist.** The only tables are `users`, `password_reset_tokens`, and `personal_access_tokens`.

`[Hypothesis]` The repository is an early scaffold/vertical slice built before the remaining personal-finance domain modules. Evidence: Clean Architecture User/Auth slice is implemented end-to-end while `app/Core`, category/transaction/installment/report schema files and migrations are absent; `README.md` describes them as future scope.

---

## 3. Key Business Flows

### 3.1 Implemented flow: Login and token issuance

**Entry point:** GraphQL `Mutation.login(email, password, device)` in `app/Infrastructure/GraphQL/auth.graphql`.

1. Lighthouse validates argument shape: `email` must satisfy Laravel `email` rule; `password` must be a string; `device` is optional.
2. `AuthMutationResolver::login` builds `LoginInputDTO(email, password, device ?? 'api')`.
3. `LoginUseCase` calls `UserRepositoryInterface::findByEmail(email)`.
4. `EloquentUserRepository` queries `UserModel` (`users` table by email) and maps the row to domain `User` (including the stored password hash).
5. `PasswordHasherInterface::verify` (`LaravelPasswordHasher` → `Hash::check`) compares the plain password with the stored hash.
6. If the user is missing, the hash is missing, or verification fails → `InvalidCredentialsException` → `AuthMutationResolver` throws `InvalidCredentialsError` → GraphQL response `errors[].extensions.code = "INVALID_CREDENTIALS"`; no token is created.
7. On success, `TokenIssuerInterface::issueToken(userId, deviceName)` (`SanctumTokenIssuer`) loads the `UserModel` by id and calls `createToken(deviceName)`; a row is inserted into `personal_access_tokens`.
8. Returns `AuthOutputDTO(accessToken, UserOutputDTO)` serialized as `AuthPayload { access_token, user { id, name, email, email_verified_at, created_at, updated_at } }`.

**State transition:** `anonymous client -> token issued for existing user` (a `personal_access_tokens` row exists). No user record is created or modified by this flow. No registration flow exists.

### 3.2 Implemented flow: Find a user by id or email

**Entry point:** GraphQL `Query.user(id, email)` in `user.graphql`.

1. Schema `@rules` require exactly one of `id` or `email` (`prohibits` + `required_without`) and validate `email` as an email.
2. `UserQueryResolver::user` calls `FindUserByIdUseCase::execute(id)` if `id` is present, otherwise `FindUserByEmailUseCase::execute(email)`; otherwise returns `null`.
3. The use case returns `null` for empty/whitespace input; otherwise calls the repository and maps a found domain `User` to `UserOutputDTO`.
4. Lighthouse serializes the `User` type; snake_case schema fields use `@rename` to read camelCase DTO properties.
5. If no user matches, `data.user` is `null`.

**Authentication:** none. Any caller can query any user's `id`, `name`, `email`, and timestamps.

### 3.3 Implemented flow: List users with pagination and name filter

**Entry point:** GraphQL `Query.users(name)` in `user.graphql` using `@paginate(defaultCount: 10, maxCount: 100)` with custom resolver.

1. Lighthouse supplies pagination arguments (`first`, `page`) and the optional `name`.
2. `UserQueryResolver::users` reads `page` (default 1), `perPage` from `first` (default `ListUsersUseCase::defaultPerPage()` = 10), and `name`.
3. `ListUsersUseCase` clamps `page >= 1`, `perPage` into `[1, 100]`, converts empty `name` to `null`, calls `count(name)` and `search(name, perPage, (page-1)*perPage)`.
4. `EloquentUserRepository` applies `name LIKE <input>` when a name is given (wildcards `%` and `_` pass through), orders by `id`, and applies offset/limit; it maps rows to domain `User` entities.
5. Use case maps to `UserPageOutputDTO`; resolver wraps items in `LengthAwarePaginator` with current path.
6. Response exposes `data` (list of `User`) and `paginatorInfo` (`total`, `perPage`, `currentPage`, `lastPage`, etc.) when requested.

**Authentication:** none.

### 3.4 Implemented operational flow: Runtime bootstrap

1. `docker compose up` starts `mysql` and `redis` with health checks, then `app` and `nginx`.
2. `docker/entrypoint.sh` runs as root, fixes ownership for `storage`/`bootstrap/cache`/`.env`, re-executes as `appuser`, installs Composer packages if `vendor/` is missing, creates `.env` from `.env.example` if missing, generates `APP_KEY` if absent, installs/publishes Octane if missing, runs `php artisan migrate --force`, and starts `php artisan octane:start --server=swoole --host=0.0.0.0 --port=8000 --watch`.
3. `nginx` proxies non-static requests to `app:8000`.
4. Schema-driven GraphQL requests are served at `/graphql`; GraphiQL is available at `/graphiql`.

Evidence: `docker-compose.yml`, `docker/entrypoint.sh`, `docker/nginx/default.conf`.

### 3.5 User/account lifecycle states in code

| State / action | Implemented? | Evidence |
|---|---|---|
| User record created by migration/factory/seeder | Yes (database fixture/seed only) | `database/migrations/0001_01_01_000000_create_users_table.php`, `UserFactory`, `DatabaseSeeder` |
| Public self-registration | No | No register mutation/use case |
| Login issues token | Yes | `login` mutation, `LoginUseCase`, `SanctumTokenIssuer` |
| Token required to call API | No | No `@guard`/authorization on queries |
| Logout / token revoke | No | No mutation/route |
| `me` current-user query | No | Not in schema |
| Password reset | No (table exists but unused) | `password_reset_tokens` migration; no route/use case |
| Email verification | No | `email_verified_at` column exists; no flow |
| Profile update / soft delete / account deletion | No | No write use cases/contracts |

---

## 4. Actors & Stakeholders

### 4.1 Human actors

| Actor | Description | Current interactions |
|---|---|---|
| API client (anonymous or logged-in) | Any consumer of `/graphql`; currently treated identically because queries are unauthenticated. | Execute `login`, `user`, `users`; request `access_token`; read `User` fields and errors. |
| Registered user | A row in `users`; may authenticate via `login`. There are no roles or admin accounts. | Can obtain a token; cannot currently use it to access protected fields because none are protected. |
| Developer / operator | Runs the repository locally or in Docker, runs Artisan/PHPUnit/Pint, seeds the database, inspects logs. | Uses Docker Compose, `php artisan migrate`, `db:seed`, `composer test`, Pint, GraphiQL, VS Code REST Client, Tinker. |
| Product owner / maintainer | Defines intended finance functionality. `[Hypothesis]` based on README and project briefs. | Not an in-application role. |

### 4.2 System/automated actors

| Actor | Role in current system |
|---|---|
| Nginx (`nginx:alpine`) | Serves `/var/www/public` static files and proxies other requests to `app:8000`. |
| Laravel Octane/Swoole app process | Runs the Laravel application in persistent workers; started with `--watch` in Docker. |
| Lighthouse GraphQL runtime | Parses/validates queries, executes directives, instantiates resolvers, serializes responses/errors. |
| Sanctum | Provides `HasApiTokens`, token creation, `personal_access_tokens` storage, and the `sanctum/csrf-cookie` route. |
| MySQL 5.7 | Persists `users`, `password_reset_tokens`, `personal_access_tokens` in `./docker/mysql_data`. |
| Redis | Configured backend for session, cache, and queue drivers; also usable by Lighthouse query cache through the default cache store. No application-level Redis code. |
| Docker entrypoint | Bootstraps ownership, dependencies, env/key, migrations, and Octane startup. |
| PHPUnit | Runs unit and feature tests against SQLite in-memory. |

### 4.3 External systems / integrations

- No external business integrations exist (no payment, bank/Open Finance, email provider usage, or third-party API calls).
- `mail.php` and `services.php` contain default configuration only; `MAIL_MAILER=log` in `.env.example`. No mail is sent by current code.
- Development tooling integrations: VS Code REST Client reads `plugins/restclient/user.graphql.http`; GraphiQL provides `/graphiql`.

---

## 5. Core Capabilities

### 5.1 Implemented capabilities

| ID | Capability | Notes / evidence |
|---|---|---|
| CAP-01 | **Login / token issuance** | GraphQL `login(email, password, device)` validates input, verifies hashed password, issues Sanctum personal access token; failure returns `INVALID_CREDENTIALS`. Evidence: `auth.graphql`, `LoginUseCase`, `LaravelPasswordHasher`, `SanctumTokenIssuer`, `LoginTest`, `LoginUseCaseTest`. |
| CAP-02 | **User lookup** | GraphQL `user(id, email)` finds by primary key or email, returns `null` when absent, validates mutually exclusive inputs and email format. Unauthenticated. Evidence: `user.graphql`, `UserQueryResolver`, `FindUserByIdUseCase`, `FindUserByEmailUseCase`, `UserQueryTest`. |
| CAP-03 | **User listing** | GraphQL `users(name)` paginated list, default 10/max 100, optional `LIKE` name filter, ordered by `id`. Unauthenticated. Evidence: `user.graphql`, `ListUsersUseCase`, `EloquentUserRepository`, `UserQueryTest`. |
| CAP-04 | **User schema and fixtures** | Tables `users`, `password_reset_tokens`, `personal_access_tokens`; `UserModel`, `UserFactory` (with `unverified()`), `DatabaseSeeder` creating a `master` user. Evidence: `database/`. |
| CAP-05 | **GraphQL API surface** | Single `/graphql` endpoint with `DateTime` scalar, `User` type, `Query.user`, `Query.users`, `Mutation.login`, `AuthPayload`; `@rules`, `@rename`, `@field`, `@paginate`; stable client error code `INVALID_CREDENTIALS`. Evidence: `app/Infrastructure/GraphQL/`. |
| CAP-06 | **Containerized runtime** | Docker Compose services `app`, `nginx`, `mysql`, `redis`; Octane/Swoole startup; Nginx reverse proxy; MySQL data volume. Evidence: `Dockerfile`, `docker-compose.yml`, `docker/entrypoint.sh`, `docker/nginx/default.conf`. |
| CAP-07 | **Developer/observability scaffold** | GraphiQL route, health `/up`, welcome `/`, Laravel Boost dev route, REST Client `.http` requests, structured logging config, `inspire` command. Evidence: `routes/`, `plugins/restclient/`, `config/`. |
| CAP-08 | **Automated tests** | PHPUnit suites: 14 passing tests, 34 assertions covering login and user queries plus placeholders. Evidence: `tests/`, `phpunit.xml`. |

### 5.2 Capabilities NOT implemented (stated intent only)

| Intended capability (from `README.md`) | Status |
|---|---|
| User registration, logout, `me` query, password reset, email verification | Not implemented |
| Authorization/ownership enforcement on user data | Not implemented; `user`/`users` are public and issued tokens are not enforced |
| User-owned categories (`INCOME`, `EXPENSE`, `INVESTMENT`) | Not implemented (no migration, model, schema, use case, tests) |
| Transactions (income/expense/investment) | Not implemented |
| Installment plans and generated installments | Not implemented |
| Reports (period summary, category breakdown, monthly trend) | Not implemented |
| Future spending projection | Not implemented |
| Money/date/ownership business rules | Not implemented (no financial domain code exists) |
| First-party web/mobile UI | Not implemented; `resources/` is Laravel/Vite scaffold only |
| CI pipeline, static analysis/architecture checks, production deployment config | Not implemented |

---

## 6. Product Vision

`[Hypothesis]` The following direction is inferred from the tracked `README.md`, the Clean Architecture scaffolding, and the presence of auth/user vertical slice; it is not verifiable as implemented behavior.

- **Intended product:** a backend-only GraphQL personal finance manager where users record income, expenses, and investments, classify movements with user-owned categories, create installment plans, and view reports or future-installment projections, with every user equal and isolated to their own data (`README.md`).
- **Intended architecture:** continue the monolithic Clean Architecture layout (`Domain`, `Application`, `Infrastructure`, plus `Core` as a shared kernel if needed), with pure-PHP domain rules, use cases, Eloquent adapters, and schema-first Lighthouse GraphQL files per domain module (`README.md`, source project brief in ignored `notes/draf-zero-new-project.txt`).
- **Intended platform:** stay on Laravel 13 + Octane/Swoole + Lighthouse + MySQL 5.7 + Redis + Docker Compose, with PHPUnit and Pint, and expand tests for each feature (`README.md`).
- **Intended evolution from current state:** first harden authentication/authorization and add account lifecycle, then introduce category, transaction, installment, report, and projection modules following the established User/Auth vertical-slice pattern.

These are predictions only. Nothing beyond the User/Auth read slice and login mutation exists in code.

---

## 7. Operational Context

### 7.1 Runtime environment

- **Application:** PHP `^8.4` (local CLI tested 8.5.12), Laravel Framework 13.42.0, Lighthouse 6.77.0, Sanctum 4.5.0, Octane 2.24.0, PHPUnit 12.5.43, Pint 1.32.2.
- **Docker images:** `php:8.4-cli-alpine` (built app image `laravel:octane`), `composer:latest`, `nginx:alpine`, `mysql:5.7`, `redis:latest` (`Dockerfile`, `docker-compose.yml`).
- **Docker services/ports:** `app` 8000:8000; `nginx` 80:80; `mysql` 3306:3306; `redis` 6379:6379; all on `personal_finance_manager_network`. MySQL data is bind-mounted at `./docker/mysql_data`.
- **Application entrypoint:** `docker/entrypoint.sh` (drops to `appuser` UID/GID default 1000; installs deps, creates `.env`, generates key, ensures Octane, runs `migrate --force`, starts Octane/Swoole `--watch`).
- **Container health/startup dependencies:** `app` waits for healthy `mysql` and `redis`; `nginx` depends on `app`.
- **Environment defaults (`.env.example`):** `APP_ENV=local`, `APP_DEBUG=true`, `APP_URL=http://localhost:8000`, timezone fixed `UTC` in `config/app.php`, MySQL database `personal_finance_manager` at host `mysql`, Redis at host `redis`, `SESSION_DRIVER=redis`, `CACHE_STORE=redis`, `QUEUE_CONNECTION=redis`, `MAIL_MAILER=log`, `OCTANE_SERVER=swoole`. `.env.example` contains a concrete `APP_KEY` and development DB credentials (security debt).
- **Logging:** `LOG_CHANNEL=stack`, `LOG_STACK=single`, `LOG_LEVEL=debug`; local logs in `storage/logs/` (`laravel.log`, Octane state file, `swoole_http.log`).

### 7.2 Runtime endpoints

| Endpoint | Method(s) | Provider | Purpose |
|---|---|---|---|
| `/graphql` | GET/POST/HEAD | Lighthouse `GraphQLController` | Domain GraphQL API |
| `/graphiql` | GET/HEAD | `mll-lab/laravel-graphiql` | GraphQL explorer (dev) |
| `/up` | GET/HEAD | Laravel health check | Liveness check |
| `/` | GET/HEAD | `routes/web.php` closure | Default welcome Blade view (scaffold) |
| `/sanctum/csrf-cookie` | GET/HEAD | Sanctum | CSRF cookie route (package default) |
| `/_boost/browser-logs` | POST | Laravel Boost dev package | Dev browser log sink |
| `/storage/{path}` | GET/HEAD/PUT | Laravel local disk route | Local file serving/upload |

### 7.3 Configuration and operational constraints

- **Testing:** `php artisan test` / `composer test`; `phpunit.xml` forces `APP_ENV=testing`, SQLite in-memory, array cache/session, sync queue, array mail, `BCRYPT_ROUNDS=4`. Last verified result during this documentation pass: 14 tests passed, 34 assertions; PHPUnit warns `.phpunit.result.cache` is not writable in this checkout.
- **Formatting:** `vendor/bin/pint --test` currently fails on `config/lighthouse.php` only (pre-existing formatting issues); all other files pass.
- **Migrations/seeding:** `php artisan migrate` creates three tables; `php artisan db:seed` creates `master@master.com` with password `102030` via `DatabaseSeeder`; `php artisan migrate:fresh --seed` resets a development database. The seeder's credentials are development-only.
- **GraphQL tooling:** `plugins/restclient/user.graphql.http` targets `http://localhost:8000` and chains the `Login` request to capture `@token`; `login` returns the token in plaintext.
- **Dependency/tooling constraints:** no CI configuration exists; no static analysis/architecture enforcement; `composer install`/`vendor/` ownership may vary locally; Laravel Boost 2.11.1 is installed.
- **Production readiness gaps:** entrypoint is development-oriented; images un-pinned; MySQL 5.7 is EOL; Redis has no persistence/auth; TLS, backups, monitoring, queue workers, schedulers, rate limiting, and deployed HTTPS/`APP_URL` alignment are absent; secrets are present in tracked example/compose files.
- **Data handling constraints in code:** timestamps are `UTC` (`config/app.php`); `users.email` is unique; passwords are stored hashed through `UserModel` `'password' => 'hashed'` cast and `UserFactory` `Hash::make`; `UserModel` hides `password` and `remember_token`; `UserOutputDTO` never includes the password.
