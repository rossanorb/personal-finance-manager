# System Architecture — Personal Finance Manager

**Status:** Initial (as-is) documentation
**Last updated:** 2026-12-17
**Scope:** Describes the repository as it exists at the time of writing.
**Documentation pattern:** `docs/draft-zero.txt`

## How to read this document

- **Implemented / Current** means directly verifiable in source code, configuration, migrations, or tests.
- **Not implemented** means the capability is absent from the codebase.
- `[Hypothesis]` marks an inference that is not directly verifiable from code and must be validated before being treated as a requirement.
- Normative words (`MUST`, `MUST NOT`, `SHOULD`, `SHOULD NOT`, `MAY`) describe constraints that future changes must respect to keep the current design consistent.

The system currently implements a Laravel 13 backend with a schema-first GraphQL endpoint exposing a small User/Auth slice. Broad personal-finance capabilities named in the project README are not implemented in code and are therefore not described as existing behavior.

---

## 1. Architectural Overview

### 1.1 What the system is today

- A monolithic Laravel 13.42 application (`composer.json`) exposing GraphQL through Lighthouse 6.77 at `/graphql`.
- The implemented application code follows a Clean Architecture layering:
  - `app/Domain` — pure-PHP entities, value objects, repository contracts, and domain exceptions.
  - `app/Application` — use cases, DTOs, and ports.
  - `app/Infrastructure` — Eloquent persistence, GraphQL delivery, security adapters, and service-provider bindings.
- A transitional Laravel scaffold remains at `app/Http/Controllers/Controller.php` and `app/Providers/AppServiceProvider.php`.
- `app/Core/` (referenced in the source project brief) does **not** exist.
- The only implemented domain slice is:
  - `login` mutation: authenticates a user by email/password and issues a Laravel Sanctum personal access token.
  - `user` query: find one user by id or email.
  - `users` query: paginated user listing with optional name `LIKE` filter.
- Runtime is Laravel Octane with Swoole (Docker entrypoint starts `octane:start --server=swoole`), behind Nginx, with MySQL 5.7 and Redis declared in `docker-compose.yml`.
- Tests use PHPUnit 12.5.43 with SQLite in-memory (see `phpunit.xml`). Current suite: 14 tests, 34 assertions passing.

### 1.2 Runtime topology

```mermaid
flowchart LR
    Client["GraphQL client / GraphiQL / REST Client"] -->|HTTP :80| Nginx["nginx:alpine"]
    Nginx -->|proxy to app:8000| App["Laravel 13 + Octane/Swoole"]
    App -->|POST /graphql| Lighthouse["Lighthouse schema + resolvers"]
    Lighthouse --> UseCases["Application use cases / DTOs / ports"]
    UseCases --> Domain["Domain entities / value objects / contracts"]
    UseCases -. port implementations .-> Infra["Infrastructure adapters"]
    Infra --> MySQL[("MySQL 5.7\nusers, personal_access_tokens, password_reset_tokens")]
    App --> Redis[("Redis\nconfigured for session/cache/queue")]
    GraphiQL["/graphiql (dev)"] --> Nginx
```

Evidence:
- `docker-compose.yml` defines `app`, `nginx`, `mysql`, and `redis` services and network `personal_finance_manager_network`.
- `docker/nginx/default.conf` proxies non-static requests to `app:8000` and serves `/var/www/public`.
- `docker/entrypoint.sh` starts Octane with Swoole on port 8000.
- `config/lighthouse.php` sets `route.uri = /graphql` and `schema_path = app/Infrastructure/GraphQL/schema.graphql`.
- `.env.example` selects `DB_CONNECTION=mysql`, `SESSION_DRIVER=redis`, `CACHE_STORE=redis`, `QUEUE_CONNECTION=redis`, `OCTANE_SERVER=swoole`.

### 1.3 Actual source layout

```text
app/
├── Domain/
│   └── User/
│       ├── Exception/InvalidCredentialsException.php
│       ├── Model/User.php
│       ├── Model/UserId.php
│       └── Repository/UserRepositoryInterface.php
├── Application/
│   ├── Auth/
│   │   ├── DTO/{AuthOutputDTO.php, LoginInputDTO.php}
│   │   ├── Port/{PasswordHasherInterface.php, TokenIssuerInterface.php}
│   │   └── UseCase/LoginUseCase.php
│   └── User/
│       ├── DTO/{UserOutputDTO.php, UserPageOutputDTO.php}
│       └── UseCase/{FindUserByEmailUseCase.php, FindUserByIdUseCase.php, ListUsersUseCase.php}
├── Infrastructure/
│   ├── Database/Eloquent/
│   │   ├── UserModel.php
│   │   └── Repositories/EloquentUserRepository.php
│   ├── GraphQL/
│   │   ├── schema.graphql
│   │   ├── user.graphql
│   │   ├── auth.graphql
│   │   ├── Errors/InvalidCredentialsError.php
│   │   └── Resolvers/
│   │       ├── Queries/UserQueryResolver.php
│   │       └── Mutations/AuthMutationResolver.php
│   ├── Http/                      # placeholder (.gitkeep only)
│   ├── Providers/DomainServiceProvider.php
│   └── Security/
│       ├── LaravelPasswordHasher.php
│       └── SanctumTokenIssuer.php
├── Http/Controllers/Controller.php  # unused scaffold
└── Providers/AppServiceProvider.php # empty scaffold
bootstrap/
config/
database/{migrations,factories,seeders}
docker/{entrypoint.sh,nginx/default.conf,mysql_data}
plugins/restclient/user.graphql.http
public/
resources/                         # Laravel/Vite scaffold
routes/{web.php,console.php}
storage/
tests/{Unit,Feature}
```

### 1.4 Architectural characteristics

| Characteristic | Current decision | Evidence |
|---|---|---|
| Application style | Layered monolith | Single Laravel app; no microservices or separate deployable modules |
| Dependency direction | Infrastructure → Application → Domain; Domain and Application are framework-free | Imports in `app/Domain` and `app/Application` are PHP-only plus `App\` classes |
| API style | Schema-first GraphQL via Lighthouse only | `app/Infrastructure/GraphQL/schema.graphql` + imports; no REST domain routes |
| Authentication | Login issues a Sanctum personal access token; GraphQL fields are not guarded | `LoginUseCase` + `SanctumTokenIssuer`; no `@guard` in schema |
| Persistence | Eloquent behind a repository contract | `UserRepositoryInterface` bound to `EloquentUserRepository` |
| Delivery adapters | Thin resolvers delegating to use cases | `UserQueryResolver`, `AuthMutationResolver` |
| Runtime | Octane/Swoole + Nginx via Docker Compose | `Dockerfile`, `docker/entrypoint.sh`, `docker-compose.yml` |
| Database portability | SQLite in-memory for tests; MySQL 5.7 in runtime | `phpunit.xml`, `.env.example`, `docker-compose.yml` |
| Async processing | None implemented; no jobs, listeners, events, or queue workers | No `app/Jobs`, listeners, or queue dispatch calls |

---

## 2. Design & Implementation Patterns

### 2.1 Clean Architecture layering

The implemented slice separates concerns into three real layers:

1. **Domain** (`app/Domain/User`): framework-free `final readonly` `User` entity and `UserId` value object, `UserRepositoryInterface`, and `InvalidCredentialsException`.
2. **Application** (`app/Application/User`, `app/Application/Auth`): use cases that orchestrate domain entities and ports and return DTOs.
3. **Infrastructure** (`app/Infrastructure`): Eloquent model/repository, Lighthouse schema/resolvers/errors, Sanctum/password-hasher adapters, and `DomainServiceProvider`.

Framework and third-party imports (`Illuminate\*`, `Laravel\*`, `Nuwave\*`, `GraphQL\*`) appear only under `app/Infrastructure`, with the expected exception of the unused scaffold `app/Http`/`app/Providers`.

### 2.2 Dependency inversion through ports and contracts

`DomainServiceProvider::register()` (`app/Infrastructure/Providers/DomainServiceProvider.php`) binds:

- `UserRepositoryInterface` → `EloquentUserRepository`
- `PasswordHasherInterface` → `LaravelPasswordHasher`
- `TokenIssuerInterface` → `SanctumTokenIssuer`

`LoginUseCase` depends only on `UserRepositoryInterface`, `PasswordHasherInterface`, and `TokenIssuerInterface`. The use cases never instantiate infrastructure classes or Eloquent models.

### 2.3 Use case pattern

- `FindUserByIdUseCase`, `FindUserByEmailUseCase`, and `ListUsersUseCase` expose `execute(...)`.
- `LoginUseCase` is invokable (`__invoke(LoginInputDTO)`).
- All use cases are `final readonly` classes with constructor injection.
- Input normalization is minimal:
  - `FindUserByIdUseCase` and `FindUserByEmailUseCase` return `null` for empty/whitespace input.
  - `ListUsersUseCase` clamps `page >= 1` and `1 <= perPage <= 100`, and converts `name === ''` to `null`.
  - `LoginUseCase` does not trim or normalize email.

### 2.4 DTO boundary

- `UserOutputDTO` is the explicit output boundary consumed by GraphQL. It exposes `id`, `name`, `email`, `emailVerifiedAt`, `createdAt`, `updatedAt` and is built with `UserOutputDTO::fromDomain(User)`. It excludes the password hash.
- `UserPageOutputDTO` carries `items`, `total`, `perPage`, `currentPage`.
- `LoginInputDTO` carries `email`, `password`, `device` (default `api`).
- `AuthOutputDTO` carries `accessToken` and `UserOutputDTO`.

### 2.5 Eloquent repository mapper

`EloquentUserRepository` translates between Eloquent `UserModel` rows and the pure domain `User`:

- Queries `UserModel::query()` statically.
- `findById` uses primary-key lookup; `findByEmail` uses `where('email', $email)->first()`.
- `search` applies an optional `name LIKE <value>` filter, orders by `id`, then applies `offset`/`limit`.
- `toDomain` creates `UserId::fromString`, casts fields, passes the stored password hash, and falls back to `new DateTimeImmutable` if timestamps are null.
- No `save` method exists on the contract or adapter.

### 2.6 Schema-first GraphQL delivery

- Root schema `app/Infrastructure/GraphQL/schema.graphql` declares the `DateTime` scalar and `#import`s `user.graphql` and `auth.graphql`.
- Domain operations bind to resolvers via explicit fully-qualified class names in directives:
  - `@field(resolver: "App\\Infrastructure\\GraphQL\\Resolvers\\Queries\\UserQueryResolver@user")`
  - `@paginate(defaultCount: 10, maxCount: 100, resolver: "...UserQueryResolver@users")`
  - `@field(resolver: "App\\Infrastructure\\GraphQL\\Resolvers\\Mutations\\AuthMutationResolver@login")`
- Input validation is declared in schema with Lighthouse `@rules` directives:
  - `user`: `id` and `email` are mutually exclusive and one is required; `email` must be an email.
  - `login`: `email` must be an email; `password` must be a string; `device` is optional.
- Schema uses snake_case for timestamp and token fields and maps them to camelCase DTO properties through `@rename` (`email_verified_at` → `emailVerifiedAt`, `created_at` → `createdAt`, `updated_at` → `updatedAt`, `access_token` → `accessToken`).
- `users` returns a `LengthAwarePaginator` built by `UserQueryResolver`, exposing `data` and `paginatorInfo`.

### 2.7 Error translation at the delivery boundary

- Domain/Application throw `InvalidCredentialsException`.
- `AuthMutationResolver` catches it and throws `InvalidCredentialsError`, which implements `ClientAware` (`isClientSafe(): true`) and `ProvidesExtensions` returning `['code' => 'INVALID_CREDENTIALS']`.
- Unknown email, wrong password, and missing stored hash all map to the same client-safe error with no token creation.

### 2.8 Framework integration patterns

- `UserModel` extends `Illuminate\Foundation\Auth\User`, uses `HasApiTokens`, `HasFactory`, `Notifiable`, declares `#[Fillable]` and `#[Hidden]` attributes, sets `$table = 'users'`, casts `email_verified_at` to `datetime` and `password` to `hashed`, and overrides `newFactory()` to return `Database\Factories\UserFactory`.
- `config/auth.php` configures the default `web` session guard with an Eloquent provider pointed at `App\Infrastructure\Database\Eloquent\UserModel`.
- `config/sanctum.php` uses `'guard' => ['web']` and `'expiration' => null`.
- `bootstrap/providers.php` registers `AppServiceProvider` and `DomainServiceProvider`.
- Laravel Boost (`laravel/boost` 2.11.1) is installed as a dev dependency and adds the `_boost/browser-logs` route visible in `php artisan route:list`.

### 2.9 Testing patterns

- Feature tests use `RefreshDatabase`, Lighthouse `MakesGraphQLRequests`, and the SQLite in-memory database (`tests/Feature/GraphQL/UserQueryTest.php`, `LoginTest.php`).
- Unit test `tests/Unit/Application/Auth/LoginUseCaseTest.php` extends plain `PHPUnit\Framework\TestCase` and uses hand-written in-memory fakes for repository, hasher, and token issuer (no Mockery usage).
- Placeholder tests exist for `GET /` and a trivial unit assertion.
- Test environment is defined in `phpunit.xml` (`APP_ENV=testing`, SQLite `:memory:`, array cache/session, sync queue, array mail, `BCRYPT_ROUNDS=4`).

---

## 3. Architectural Rules

These are the structural invariants the current code exhibits and that future changes should not violate unless the architecture is deliberately revised.

### 3.1 Hard layering boundaries

| Rule | Current evidence / status |
|---|---|
| Domain MUST NOT import Laravel, Eloquent, Lighthouse, HTTP, or Infrastructure classes. | All `app/Domain` files import only PHP stdlib and `App\Domain` classes. Enforced by convention/review only. |
| Application MUST NOT import Laravel, Eloquent, Lighthouse, or Infrastructure classes. | All `app/Application` files import only PHP stdlib and `App\Domain`/`App\Application` classes. Enforced by convention/review only. |
| Infrastructure is the only layer that may use framework and package APIs. | `app/Infrastructure` contains all `Illuminate`, `Laravel`, `Nuwave`, and `GraphQL` imports. |
| Delivery adapters MUST delegate to Application use cases and MUST NOT query Eloquent directly. | `UserQueryResolver` and `AuthMutationResolver` only construct DTOs/use cases and map results/errors. |
| Interface-to-implementation bindings MUST live in service providers. | `DomainServiceProvider::register()` binds all three contracts. |
| Domain/Application MUST NOT depend on concrete adapters. | They depend on `UserRepositoryInterface` and Auth ports only. |

### 3.2 API and schema invariants

| Rule | Status |
|---|---|
| GraphQL is the only implemented domain API; there are no REST domain endpoints. | True: only `/graphql` exposes application use cases. |
| The schema is schema-first under `app/Infrastructure/GraphQL/`; root schema is `schema.graphql`. | True: `config/lighthouse.php` `schema_path` points there. |
| Resolver bindings MUST reference existing resolver classes. | True for current operations; resolver classes exist. |
| Schema field names that differ from DTO properties MUST use `@rename`. | Applied to the four known snake_case→camelCase fields. |
| Input shape validation belongs in schema `@rules`; business rules belong in use cases/domain. | Observed pattern for current operations. |

### 3.3 Runtime and environment invariants

| Rule | Status |
|---|---|
| Application code MUST NOT read environment variables directly; access goes through `config/`. | `env()` calls appear only in `config/*.php` (verified). |
| Request handlers/use cases MUST be stateless and safe under Octane long-lived workers. | Current application classes are stateless/readonly; no request state stored in singletons/statics. (Test factory `UserFactory::$password` is static test-fixture code only.) |
| Code MUST remain portable between MySQL 5.7 and SQLite tests. | Current queries use Eloquent query builder primitives; no MySQL-only SQL functions or `ENUM` columns. |
| Secrets MUST NOT be committed to the repository. | **Violated today:** `.env.example` contains a concrete `APP_KEY` and development DB credentials; `docker-compose.yml` hard-codes MySQL root credentials. See §8. |
| Migrations MUST be reversible. | The two migrations implement `down()` dropping their tables. |
| Formatting gate is Laravel Pint. | `vendor/bin/pint --test` currently reports a failure in `config/lighthouse.php`; all other app/config files pass. |

### 3.4 Not yet established (do not assume as rules)

- No automated architecture boundary enforcement tool (no PHPStan/Larastan or PHPArkitect configuration).
- No CI pipeline exists.
- No authorization/ownership rules are enforced in code for the current user queries (they are public).
- No financial domain invariants (amounts, categories, installments, reports) exist in code yet.

---

## 4. Technical Conventions

### 4.1 Naming

| Element | Convention observed |
|---|---|
| Namespaces | PSR-4 `App\` → `app/`; layer-first namespaces (`App\Domain`, `App\Application`, `App\Infrastructure`). |
| Classes | PascalCase; use case classes end in `UseCase` (`LoginUseCase`), DTOs end in `DTO` (`UserOutputDTO`, `LoginInputDTO`), repository contracts end in `Interface` (`UserRepositoryInterface`). |
| GraphQL types | PascalCase (`User`, `AuthPayload`); `Query`/`Mutation` root types are split across imported schema files. |
| GraphQL fields | camelCase for most fields; snake_case specifically for `email_verified_at`, `created_at`, `updated_at`, and `access_token`, mapped with `@rename`. |
| Migrations | Laravel default snake_case filename; tables snake_case plural. |
| Tests | `test_it_...` method naming; feature tests under `tests/Feature/GraphQL/`; unit use-case tests under `tests/Unit/Application/Auth/`. |
| Database columns | snake_case; tables `users`, `password_reset_tokens`, `personal_access_tokens`. |

### 4.2 Typing and class style

- `declare(strict_types=1);` is used in all source classes under `app/Application`, `app/Domain`, `app/Infrastructure`, and the GraphQL tests, **except** `app/Application/Auth/Port/TokenIssuerInterface.php` (missing).
- Application/Domain classes are `final readonly` where state is immutable (`User`, `UserId`, `LoginUseCase`, DTOs, use cases, resolvers).
- Return and parameter types are explicit; PHPDoc generics are used for `list<User>` and resolver argument arrays.
- Eloquent `UserModel` relies on documented Laravel attribute classes (`#[Fillable]`, `#[Hidden]`) and method `casts()`.
- Scaffold files (`Controller.php`, `AppServiceProvider.php`, `UserFactory.php`, `DatabaseSeeder.php`, base tests) do not use `declare(strict_types=1)`.

### 4.3 Directory organization

- Business concerns are grouped by domain module first, then layer responsibility: `Domain/User/...`, `Application/Auth/...`, `Application/User/...`.
- Infrastructure is grouped by technical concern (`Database/Eloquent`, `GraphQL/Resolvers/{Queries,Mutations}`, `GraphQL/Errors`, `Security`, `Providers`).
- Laravel conventions are kept where they do not conflict: `routes/`, `config/`, `database/`, `resources/`, `public/`, `storage/`, `tests/`.

### 4.4 Error handling

- Domain failure: `InvalidCredentialsException` (`RuntimeException` subclass, message `Invalid credentials.`).
- Delivery translation: `InvalidCredentialsError` implements `ClientAware` and `ProvidesExtensions`; client receives `errors[].extensions.code = "INVALID_CREDENTIALS"`.
- Read use cases represent "not found" as `null` rather than throwing a domain exception.
- Missing user during token issuance throws `RuntimeException('User record not found for token issuance.')` inside `SanctumTokenIssuer`.
- `bootstrap/app.php` renders JSON exceptions only when the request is `api/*` or explicitly expects JSON; GraphQL errors are handled by Lighthouse.

### 4.5 Configuration and environment

- All environment access uses `config/*.php` and `env()` inside config files only.
- Timezone is hard-coded to `UTC` in `config/app.php`; `APP_TIMEZONE` is not used.
- Local runtime defaults (`.env.example`): MySQL on host `mysql`, Redis on host `redis`, `SESSION_DRIVER=redis`, `CACHE_STORE=redis`, `QUEUE_CONNECTION=redis`, `OCTANE_SERVER=swoole`, `APP_URL=http://localhost:8000`.
- Lighthouse config enables query cache by default (`query_cache.enable` default true, store = default cache store) and disables schema cache only when `APP_ENV=local`.
- Lighthouse security settings leave `max_query_complexity` and `max_query_depth` disabled, and introspection enabled unless `LIGHTHOUSE_SECURITY_DISABLE_INTROSPECTION` is true.

### 4.6 Formatting and tooling

- `.editorconfig`: LF, 4-space indent, final newline, trim trailing whitespace (except Markdown); 2-space YAML; 4-space Compose.
- Laravel Pint is the formatter (`vendor/bin/pint`); `vendor/bin/pint --test` currently fails on `config/lighthouse.php` only.
- PHPUnit 12 for tests; `composer test` clears config then runs `php artisan test`.

---

## 5. Separation of Concerns

| Module / directory | Owns | Must not contain | Current state |
|---|---|---|---|
| `app/Domain` | Entities, value objects, repository contracts, domain exceptions; pure PHP business rules | Laravel, Eloquent, GraphQL, HTTP, DTOs from other layers | Only `Domain/User` exists: `User`, `UserId`, `UserRepositoryInterface`, `InvalidCredentialsException` |
| `app/Application` | Use cases, input/output DTOs, ports; orchestration and transaction boundaries | Eloquent models, controllers, GraphQL schema, framework facades | `Application/Auth` (login) and `Application/User` (read use cases + DTOs) |
| `app/Infrastructure/Database` | Eloquent model and repository adapter; ORM-to-domain mapping | Business rules | `UserModel` + `EloquentUserRepository` |
| `app/Infrastructure/Security` | Password hashing verification and token issuance adapters | Business rules | `LaravelPasswordHasher`, `SanctumTokenIssuer` |
| `app/Infrastructure/GraphQL` | Schema files, resolvers, GraphQL error mapping; transport translation | Business logic, direct Eloquent queries in resolvers | `schema/user/auth.graphql`, two resolvers, `InvalidCredentialsError` |
| `app/Infrastructure/Providers` | Container bindings for contracts to adapters | Business rules | `DomainServiceProvider` binds three contracts |
| `app/Infrastructure/Http` | Intended HTTP delivery adapters | — | Empty placeholder (`.gitkeep`) |
| `app/Http` | Laravel scaffold HTTP primitives | Domain logic | Unused abstract `Controller` only |
| `app/Providers` | Framework-level Laravel provider | Domain bindings | Empty `AppServiceProvider` |
| `bootstrap` | Application composition, routing registration, provider list, exception JSON condition | Domain logic | `app.php`, `providers.php`, generated `cache/` |
| `routes` | HTTP/console route declarations and closure endpoints | Domain logic | `GET /` welcome closure and `inspire` command; GraphQL/GraphiQL/health routes come from packages/framework |
| `config` | Runtime configuration from environment variables | Application code / secrets in code | Standard Laravel plus `lighthouse.php`, `octane.php`, `sanctum.php` |
| `database` | Migrations, factories, seeders | Domain logic | `users`, `password_reset_tokens`, `personal_access_tokens`; `UserFactory`; `DatabaseSeeder` |
| `docker` | Image build, entrypoint bootstrap, Nginx proxy config, MySQL data mount | Application logic | Dev-oriented entrypoint + Nginx config |
| `plugins/restclient` | Developer `.http` request collection | Runtime application code | Login and user query requests |
| `resources` | Laravel/Vite scaffold assets and welcome view | Product UI (none exists) | Default welcome page, Tailwind/JS entry points |
| `public` | Front controller `index.php`, `.htaccess`, static files | Application logic | Front controller and placeholder assets |
| `storage` | Writable runtime caches, sessions, compiled views, logs | Application code | Framework/Octane runtime files; logs present locally |
| `tests` | Unit and feature tests, test config | Production behavior | 14 passing tests covering login and user queries |

---

## 6. Inter-Module Communication Flow

All inter-module communication is **synchronous in-process method calls** or synchronous HTTP. There are no domain events, message queues, async jobs, webhooks, or inter-service calls implemented.

### 6.1 GraphQL request lifecycle (generic)

1. Client sends `GET`/`POST`/`HEAD` to `/graphql` (Nginx port 80 proxies to Octane `app:8000`, or direct port 8000).
2. Lighthouse middleware configured in `config/lighthouse.php` runs: `AcceptJson` and `AttemptAuthentication` (plus optional directives). `EnsureXHR` and query logging are commented out.
3. Lighthouse parses/validates the document against `schema.graphql` + imports and applies `@rules` validation on arguments.
4. `@field`/`@paginate` asks the container to instantiate the resolver class; constructor dependencies are resolved through `DomainServiceProvider` bindings.
5. Resolver constructs DTOs/arguments, calls one Application use case.
6. Use case calls `UserRepositoryInterface` and/or Auth ports.
7. Infrastructure adapters query/write MySQL through Eloquent or Sanctum and map rows to domain entities.
8. Use case returns output DTO; resolver returns DTO or paginator; Lighthouse applies `@rename` and serializes.
9. Exceptions intended for the client are translated by the resolver into `ClientAware` GraphQL errors.

### 6.2 Query flow: `user`

`UserQueryResolver::user` → `FindUserByIdUseCase` (when `id` present) or `FindUserByEmailUseCase` (when `email` present) → `UserRepositoryInterface` → `EloquentUserRepository` → `UserModel` → `users` table → domain `User` → `UserOutputDTO` → GraphQL `User` fields. Returns `null` when absent. No authentication or authorization runs.

### 6.3 Query flow: `users`

`UserQueryResolver::users` reads `page`, `first`, and `name` from GraphQL args (with fallback `ListUsersUseCase::defaultPerPage()` = 10), calls `ListUsersUseCase::execute` → `UserRepositoryInterface::count` + `search` → `EloquentUserRepository` (optional `name LIKE` filter, `orderBy('id')`, `offset`/`limit`) → domain entities → `UserPageOutputDTO` → resolver wraps items in `LengthAwarePaginator` with `Paginator::resolveCurrentPath()` → `@paginate` serializes `data` and `paginatorInfo`. Default 10 and max 100 are enforced both by the directive (`defaultCount: 10`, `maxCount: 100`) and the use case (`MAX_PER_PAGE = 100`). No authentication or authorization runs.

### 6.4 Mutation flow: `login`

`AuthMutationResolver::login` builds `LoginInputDTO(email, password, device ?? 'api')` → `LoginUseCase::__invoke` → `UserRepositoryInterface::findByEmail` → `EloquentUserRepository` → `UserModel` → domain `User`. If user/password hash missing or `PasswordHasherInterface::verify` fails (`LaravelPasswordHasher` → `Hash::check`), throws `InvalidCredentialsException`. Resolver converts to `InvalidCredentialsError` (`INVALID_CREDENTIALS`). On success, `TokenIssuerInterface::issueToken` (`SanctumTokenIssuer`) loads `UserModel` by id and calls `createToken($deviceName)->plainTextToken`, inserting into `personal_access_tokens`; returns `AuthOutputDTO(accessToken, UserOutputDTO)`. GraphQL returns `AuthPayload { access_token, user }`.

### 6.5 Persistence and ephemeral state flow

- MySQL 5.7 is the primary relational store, configured through `config/database.php` and `.env.example`.
- Redis is selected by environment for session, cache, and queue drivers. Application PHP code does not call Redis directly. The cache store is used indirectly by Lighthouse's query cache (`query_cache.enable` default true, store = default cache store) when the default store is Redis.
- No queue jobs or listeners exist, so the configured Redis queue connection is unused by application code.
- Sanctum also registers `GET|HEAD /sanctum/csrf-cookie` via its service provider.

### 6.6 Startup and bootstrap flow

1. `public/index.php` loads Composer autoload, checks `storage/framework/maintenance.php`, builds the app from `bootstrap/app.php`, and handles the request.
2. `bootstrap/app.php` configures routing (`routes/web.php`, `routes/console.php`, health `/up`), empty middleware closure, and JSON exception rendering for `api/*` or JSON-expecting requests.
3. `bootstrap/providers.php` registers `AppServiceProvider` and `DomainServiceProvider`.
4. In Docker, `docker/entrypoint.sh` drops to `appuser`, installs Composer dependencies if `vendor/` missing, creates `.env` if missing, generates `APP_KEY` if absent, installs/publishes Octane if missing, runs `php artisan migrate --force`, and starts Octane with Swoole and `--watch`.

### 6.7 Module dependency direction

```mermaid
flowchart TD
    Delivery[GraphQL Delivery\napp/Infrastructure/GraphQL] --> App[Application\napp/Application]
    App --> Domain[Domain\napp/Domain]
    Infra[Infrastructure adapters\nDatabase / Security] -. implements .-> Domain
    Infra -. implements .-> App
    Provider[DomainServiceProvider] -. binds .-> Infra
    Delivery --> Provider
    Eloquent[EloquentUserRepository] --> UserModel[UserModel]
    UserModel --> DB[(MySQL)]
    Sanctum[SanctumTokenIssuer] --> UserModel
    Sanctum --> Tokens[(personal_access_tokens)]
```

No circular module dependencies were observed. `Domain` has zero outgoing dependencies outside PHP and itself; `Application` depends only on `Domain` and itself; `Infrastructure` depends inward on `Application`/`Domain` and on framework packages.

---

## 7. Critical Dependencies

### 7.1 Internal dependencies

| Dependency | Depended on by | Why / how |
|---|---|---|
| `app/Domain/User` | `Application/User`, `Application/Auth`, `Infrastructure/Database`, `Infrastructure/Security` | Source of `User`, `UserId`, `UserRepositoryInterface`, `InvalidCredentialsException` |
| `app/Application/User` | `Infrastructure/GraphQL/Resolvers/Queries/UserQueryResolver` | Provides user read use cases and output DTOs |
| `app/Application/Auth` | `Infrastructure/GraphQL/Resolvers/Mutations/AuthMutationResolver`, `Infrastructure/Security` (port implementations) | Provides `LoginUseCase`, `LoginInputDTO`, `AuthOutputDTO`, and password/token ports |
| `app/Infrastructure/Database` | `Infrastructure/Providers/DomainServiceProvider`, `Infrastructure/Security/SanctumTokenIssuer` | Implements repository contract and provides auth Eloquent model |
| `config/lighthouse.php` | Lighthouse runtime | Sets route `/graphql` and `schema_path` to the GraphQL module |
| `config/auth.php` | Laravel auth | Points default `web` guard Eloquent provider at `UserModel` |
| `database/migrations` | Eloquent models/tests/factory/seeder | Defines `users`, `password_reset_tokens`, `personal_access_tokens` |
| `bootstrap/providers.php` | Laravel boot | Registers `DomainServiceProvider` bindings |
| `docker/entrypoint.sh` + `docker-compose.yml` + `docker/nginx/default.conf` | Runtime | Builds, migrates, and serves the app |

### 7.2 Third-party PHP packages (installed versions)

| Package | Version | Why / how the system relies on it |
|---|---|---|
| `laravel/framework` | 13.42.0 | Application kernel, routing, Eloquent, container, auth, pagination, migrations, testing |
| `nuwave/lighthouse` | 6.77.0 | GraphQL server, schema loading, directives (`@field`, `@paginate`, `@rules`, `@rename`), `ResolveInfo`/`GraphQLContext`, query cache, validation |
| `laravel/sanctum` | 4.5.0 | `HasApiTokens` on `UserModel`; `createToken()` personal access tokens; `personal_access_tokens` migration and `sanctum/csrf-cookie` route |
| `laravel/octane` | 2.24.0 | Persistent Swoole runtime; `config/octane.php` |
| `laravel/tinker` | 3.1.0 | `php artisan tinker` REPL (dev/ops helper) |
| `mll-lab/laravel-graphiql` | 4.2.0 | Registers `/graphiql` explorer route (dev) |
| `laravel/boost` | 2.11.1 | Dev tooling package; registers `_boost/browser-logs` route |
| `phpunit/phpunit` | 12.5.43 | Unit/feature test execution |
| `laravel/pint` | 1.32.2 | Code formatting and formatting check |
| `laravel/pail` | 1.3.0 | Log tailing (dev) |
| `laravel/pao` | 1.1.5 | Agent-oriented test/test-output tooling (dev) |
| `nunomaduro/collision` | 8.9.6 | Console error rendering for CLI/tests |
| `mockery/mockery` | 1.6.15 | Test mocking library installed; current tests use hand-written fakes |
| `fakerphp/faker` | 1.24.1 | Model factory fake data via `UserFactory` |

### 7.3 Frontend/build dependencies (scaffold only)

- `vite` ^8, `laravel-vite-plugin` ^3, `tailwindcss` ^4, `@tailwindcss/vite` ^4, `concurrently` ^10, optional `@laravel/multiplex` ^0.4 (`package.json`).
- `vite.config.js` builds `resources/css/app.css` and `resources/js/app.js` with Tailwind and Bunny `Instrument Sans` fonts. No product UI consumes the GraphQL API.

### 7.4 Runtime/infrastructure dependencies

- PHP `^8.4` required (`composer.json`); Docker image `php:8.4-cli-alpine` with extensions `pdo_mysql`, `zip`, `pcntl`, `gd`, `swoole`, `opcache`, `redis`, plus Node.js/npm and global `chokidar`.
- Nginx `nginx:alpine` reverse proxy on port 80; Octane/Swoole exposed on port 8000 (`docker-compose.yml` exposes both 80 and 8000, plus 3306 MySQL and 6379 Redis).
- MySQL `mysql:5.7` with persistent bind mount `./docker/mysql_data` and health check.
- Redis `redis:latest` with health check, no persistence volume.
- Composer `composer:latest` used in image build to install Composer binary.
- Build/runtime tooling: Node.js/npm, Vite, `chokidar` (Octane `--watch`), `sed`/`su-exec`/`bash` in entrypoint.

---

## 8. Technical Risks & Key Couplings

### 8.1 Security and authorization risks (high)

1. **Unauthenticated user queries expose account data.** `Query.user` and `Query.users` have no `@guard` or authorization check; anyone can read id, name, email, and timestamps for all users. The `Authorization` header in `plugins/restclient/user.graphql.http` is accepted but not enforced. Evidence: `app/Infrastructure/GraphQL/user.graphql`, `UserQueryResolver`, resolver/service code has no auth checks.
2. **Issued tokens are not consumed or enforced.** `login` creates a Sanctum token, but no GraphQL field validates it; `config/auth.php` only defines a `web` session guard and `config/sanctum.php` sets `guard => ['web']`. Token issuance is currently a disconnected capability. Evidence: schema has no `@guard`; `AttemptAuthentication` middleware uses Laravel guards, but no guard/field enforces token authorization on `user`/`users`.
3. **No token expiry or revocation.** `config/sanctum.php` `expiration` is `null`; tokens have no `expires_at` set; no logout/revoke mutation or route exists. Tokens remain valid until manually deleted from `personal_access_tokens`.
4. **No rate limiting or brute-force protection on `login`.** No rate-limit middleware, throttle, or lockout exists in the route/schema.
5. **Committed development secrets/credentials.** `.env.example` (tracked) contains a concrete `APP_KEY` value and DB credentials (`root`/`102030`); `docker-compose.yml` hard-codes `MYSQL_ROOT_PASSWORD: 102030`; `DatabaseSeeder` creates `master@master.com` with a weak password. These must be rotated/replaced before any shared deployment.
6. **GraphQL introspection and query limits are open by default.** `config/lighthouse.php` keeps `max_query_depth` and `max_query_complexity` at `DISABLED` and introspection enabled unless env disables it. Potential resource exhaustion once domain data grows.
7. **Error/stack trace exposure in local debug.** `config/lighthouse.php` default debug flags include trace/debug message; `APP_DEBUG=true` in `.env.example`. Production environment must override. `[Hypothesis: production config is not defined in the repository]`

### 8.2 Coupling and architecture risks (medium)

1. **`SanctumTokenIssuer` couples token issuance directly to Eloquent `UserModel`.** Unlike other adapters, it queries `UserModel` directly instead of using `UserRepositoryInterface`, so a domain-to-persistence substitution cannot replace it without changing this adapter; it also throws a generic `RuntimeException` if the user row is missing.
2. **`TokenIssuerInterface` lacks `strict_types`.** Convention inconsistency (`app/Application/Auth/Port/TokenIssuerInterface.php`).
3. **Email lookup is not normalized consistently.** `FindUserByEmailUseCase` only trims for the empty check and then passes the original string to the repository; `LoginUseCase` does not trim or lowercase email. Case sensitivity depends on MySQL collation, while SQLite tests may behave differently. Potential mismatch between `login` and `user(email:)`.
4. **No input validation for user id format.** `FindUserByIdUseCase` accepts any non-empty string and `UserRepositoryInterface::findById` passes it to Eloquent `find()`. Non-numeric IDs rely on ORM behavior; there is no explicit rejection or domain validation beyond `UserId` non-empty check.
5. **Name filter exposes raw `LIKE` wildcards.** `EloquentUserRepository::applyNameFilter` passes user input directly to `where('name', 'like', $name)` without escaping `%`/`_`. This is documented in the schema description, but allows broad scans (mitigated per page by `maxCount: 100`).
6. **Read use cases use `null` instead of typed not-found exceptions.** This is a consistent but implicit error style; any future `NOT_FOUND` error contract will require changes.
7. **Transitional scaffold and orphan modules.** `app/Http/Controllers/Controller.php` is unused; `app/Infrastructure/Http/` contains only `.gitkeep`; `app/Providers/AppServiceProvider.php` is empty; `app/Core/` does not exist; `config/lighthouse.php` namespace defaults point to non-existent `App\GraphQL\*` directories (current schema uses fully-qualified resolver class names, so it works, but convention is inconsistent).
8. **`bootstrap/app.php` JSON exception scope mismatch.** `shouldRenderJsonWhen` checks `api/*` but the API is `/graphql`; GraphQL errors bypass this through Lighthouse, so it is dead/misleading behavior for the current API.
9. **Repository implementation and factory access models statically.** `EloquentUserRepository`, `SanctumTokenIssuer`, and the seeder call `UserModel::query()`/factory statically; acceptable now but reduces testability/substitutability and couples adapters to the concrete model.
10. **No automated boundary enforcement.** Layer rules rely on manual review; nothing prevents future `Application` → `Infrastructure` or `Domain` → `Illuminate` imports.

### 8.3 Runtime and deployment risks (medium)

1. **Docker entrypoint is development-only.** It mutates dependencies (`composer require laravel/octane` if missing), generates secrets, runs `migrate --force` on every start, enables Octane `--watch` with `chokidar`, and assumes bind-mounted source (`.:/var/www`). Not suitable as-is for production.
2. **Unpinned images and EOL MySQL.** `nginx:alpine`, `redis:latest`, `composer:latest` are unpinned; `mysql:5.7` is end-of-life. Reproducibility and security patching are at risk.
3. **Redis has no persistence or authentication.** Sessions, cache, and queue state are lost on restart; service is exposed on host port 6379 without password.
4. **APP_URL/port mismatch.** `.env.example` sets `APP_URL=http://localhost:8000` while Nginx exposes port 80 and the REST Client uses `http://localhost:8000`; deployment URL is not reconciled.
5. **No TLS, backups, monitoring, queue worker, or scheduler.** No production deployment configuration exists in the repo. `QUEUE_CONNECTION=redis` is configured but no jobs/worker exist.
6. **SQLite test parity gap.** Tests run SQLite in-memory (`phpunit.xml`); MySQL 5.7-specific behavior (collation, strictness, locks) is not exercised; no MySQL test job/CI exists.
7. **Pint baseline is red.** `vendor/bin/pint --test` fails on `config/lighthouse.php` (`fully_qualified_strict_types`, `blank_line_after_opening_tag`, `concat_space`), so the formatting gate cannot currently be used as a clean pass/fail check without fixing it.
8. **Local file ownership/permission issues observed.** Test run prints a warning that `.phpunit.result.cache` is not writable; workspace files and `vendor/` show mixed root/owner permissions. `storage/` is world-writable in this checkout.
9. **Documentation drift.** Root `README.md` referenced a non-existent `SDD/` directory and stale counts; ignored `notes/` and `memory-bank/` drafts describe planned features not present in code. These are now superseded by `docs/` as the as-is baseline.

### 8.4 Orphans, circular dependencies, and dead code

- **Orphan/unused:** `app/Http/Controllers/Controller.php`, `app/Providers/AppServiceProvider.php` (empty), `app/Infrastructure/Http/.gitkeep`, `app/Infrastructure/Security/.gitkeep`, `password_reset_tokens` table (no reset routes/use case), `resources/views/welcome.blade.php` (scaffold), `tests/Unit/ExampleTest.php` and `tests/Feature/ExampleTest.php` (placeholders), `config/filesystems.php`/`mail.php`/`services.php` (default unused by current features).
- **Circular dependencies:** none observed between application modules.
- **Architectural boundary violations:** none observed in the implemented User/Auth slice. The only boundary-adjacent anomalies are the unused transitional `app/Http`/`app/Providers` scaffold and the `SanctumTokenIssuer` direct Eloquent access described in §8.2.

---

## 9. Guidelines for Future Implementations

### 9.1 Adding or extending a domain module

1. **Domain first:** create pure-PHP entities/value objects/contracts/exceptions under `app/Domain/<Module>/`. Keep imports to PHP stdlib and `App\Domain\...`; use `declare(strict_types=1);`, `final readonly` where immutable, explicit types, constructor validation for invariants.
2. **Application next:** create use cases under `app/Application/<Module>/UseCase`, DTOs under `.../DTO`, and any framework-independent ports under `.../Port`. Use cases MUST depend only on Domain contracts/entities and Application ports. Keep input normalization explicit.
3. **Infrastructure last:** implement contracts with Eloquent models/repositories under `app/Infrastructure/Database`, security adapters under `app/Infrastructure/Security`, and bind every interface in a service provider (`app/Infrastructure/Providers/DomainServiceProvider.php` or a new provider registered in `bootstrap/providers.php`). Prefer constructor injection over static model calls in new adapters.
4. **Migrations and fixtures:** add reversible migrations in `database/migrations/` (with `up()` and `down()`), update `database/factories/UserFactory.php`-style factories or add new ones, and avoid committing real credentials. Keep queries portable to SQLite in-memory tests.
5. **GraphQL contract:** add a schema file under `app/Infrastructure/GraphQL/`, import it from `schema.graphql`, define `@rules` for input shape, and bind only to thin resolvers under `app/Infrastructure/GraphQL/Resolvers/{Queries,Mutations}`. Use `@rename` when schema field names differ from DTO properties; keep resolver logic to argument/DTO mapping, one use-case call, and result/error translation.
6. **Errors:** translate domain/application failures into `ClientAware` errors with stable `extensions.code` values (follow `InvalidCredentialsError`). Do not leak internals in production.
7. **Tests:** add unit tests for use cases with hand-written fakes (no database) and feature tests under `tests/Feature/GraphQL/` using `MakesGraphQLRequests` + `RefreshDatabase`; assert response shape, error codes, and database state where relevant. Keep `phpunit.xml` environment overrides working.
8. **Formatting and docs:** run `vendor/bin/pint` on changed files (and avoid spreading the existing `config/lighthouse.php` failure); update the affected module `README.md` and `docs/System_Architecture.md` / `docs/System_Purpose.md` when behavior or boundaries change.

### 9.2 Preserving current architectural guarantees

- Keep dependencies pointing inward; do not import `Illuminate\*`, `Laravel\*`, `Nuwave\*`, or `GraphQL\*` in `app/Domain` or `app/Application`.
- Keep resolvers thin; do not add Eloquent queries or business rules to resolvers.
- Keep configuration and environment access in `config/`; do not call `env()` in application code.
- Keep classes stateless/readonly for Octane; use `bind`/`scoped` appropriately for request-scoped services and avoid mutable static/global request state.
- Keep GraphQL schema-first under `app/Infrastructure/GraphQL/` with `config/lighthouse.php` `schema_path` intact; clear schema/route/config caches and reload Octane after schema or config changes.
- Preserve reversible migrations and MySQL 5.7/SQLite query portability unless a migration/test strategy change is deliberately made.
- Do not treat login token issuance as authorization: before exposing any user-owned data, add and verify authentication/authorization on GraphQL fields (and ownership checks in use cases) rather than relying on unguarded queries.

### 9.3 Recommended pre-release hardening (not yet implemented)

- Add `@guard`/authorization to `user`/`users`, configure a Sanctum guard for GraphQL, and add token expiry/revocation.
- Add login rate limiting and GraphQL depth/complexity/introspection limits.
- Replace committed `.env.example` secrets and hard-coded DB credentials; add secret management.
- Add CI running `composer test`, `vendor/bin/pint --test`, and a MySQL-backed test job; add PHPStan/PHPArkitect-style boundary enforcement.
- Separate production Docker build/startup from the dev entrypoint; pin base images; persist/protect Redis; reconcile `APP_URL` and Nginx ports; add TLS and backups.
- Remove or relocate scaffold `app/Http` / `app/Providers` / `resources` code, and decide on the missing `app/Core` shared kernel only if needed.
