# System Architecture — Personal Finance Manager

**Status:** Draft v0.3
**Last updated:** 2026-12-06
**Document type:** Technical architecture specification
**Documentation pattern:** `draft-zero.txt` (system analysis and standardized documentation)
**Source brief:** `draf-zero-new-project.txt` (immutable)
**Related documents:** `System_Purpose.md`, `Open_Questions.md`, `README.md`, module `README.md` files

---

## 0. How to read this document

This document is the technical source of truth for the Personal Finance Manager. It describes the repository as it exists today and the target architecture that the project brief requires.

Evidence labels used throughout:

| Label | Meaning |
|---|---|
| **Implemented** | Verifiable in the current repository files and configuration. |
| **Planned** | Specified in `System_Purpose.md`, `Open_Questions.md`, or the source brief, but not implemented. |
| **Target pattern** | Structure mandated by the source brief for future implementation. Not a claim that it exists today. |
| `[Hypothesis]` | An inference that is not directly verifiable from code or the brief. It must be validated before being treated as a requirement. |

Normative keywords:

| Keyword | Meaning |
|---|---|
| **MUST / MUST NOT** | Mandatory constraint. |
| **SHOULD / SHOULD NOT** | Expected unless a documented exception exists. |
| **MAY** | Optional. |

The project is in the specification phase. Per `README.md`, domain application code MUST NOT be written until the P0 questions are answered and the first feature spec is accepted.

---

## 1. Architectural Overview

### 1.1 Purpose

The Personal Finance Manager is a monolithic Laravel 13 backend that exposes a GraphQL API through Lighthouse. It records income, expenses, and investments, categorizes them, generates installment transactions, and produces reports and future-spending projections.

The runtime is Laravel Octane with Swoole behind Nginx, MySQL 5.7 for relational data, Redis for sessions, cache, and queues, and Docker Compose as the supported local runtime.

The project is a modular monolith. Modules are separated by business domain and by Clean Architecture layer, not by independently deployed services.

### 1.2 Target structural pattern

The source brief defines the following structural rules, which are the selected project pattern:

- The application is monolithic.
- The code is organized by Clean Architecture layers: `Core`, `Domain`, `Application`, and `Infrastructure`.
- The Domain layer contains enterprise business rules and is pure PHP with no framework dependency.
- The Application layer contains use cases, DTOs, and output ports.
- The Infrastructure layer contains framework and external-driver implementations: Eloquent models and repositories, HTTP delivery, security adapters, and service providers.
- Dependencies point inward: Infrastructure depends on Application and Domain; Application depends on Domain; Domain depends on nothing framework-specific.
- The external API is GraphQL through Lighthouse. REST domain endpoints are not part of the design.
- The repository follows Laravel conventions where they do not conflict with the layer boundaries above.

The source brief also allows "simple MVC or HMVC". This specification resolves that allowance by selecting a monolithic Clean Architecture layout with Laravel as the delivery and infrastructure framework. HMVC modules are not used.

### 1.3 Target flow

```mermaid
flowchart LR
    Client[GraphQL client] -->|HTTP :80| Nginx[Nginx]
    Nginx -->|proxy :8000| Octane[Laravel Octane + Swoole]
    Octane --> Delivery[GraphQL delivery adapter]
    Delivery --> UseCase[Application use case]
    UseCase --> Domain[Domain entity / value object]
    UseCase --> Port[Repository or service port]
    Port -. implemented by .-> Adapter[Infrastructure adapter]
    Adapter --> MySQL[(MySQL 5.7)]
    Octane --> Redis[(Redis: sessions, cache, queues)]
```

### 1.4 Architectural characteristics

| Characteristic | Target decision | Current state |
|---|---|---|
| Style | Modular monolith with Clean Architecture layers. | Clean Architecture User slice implemented; remaining scaffold is transitional. |
| Delivery | GraphQL API through Lighthouse. | Lighthouse installed; `user`/`users` use custom resolvers. |
| Application layer | Use cases with input/output DTOs. | User find/list use cases and DTOs implemented. |
| Domain layer | Pure-PHP entities, value objects, repository ports, domain exceptions. | User entity, `UserId`, and repository contract implemented. |
| Persistence | MySQL 5.7 through Eloquent adapters. | `users` table with `App\Infrastructure\Database\Eloquent\UserModel` and repository adapter. |
| Ephemeral state | Redis for sessions, cache, and queues. | Configured in `.env.example`; no queue worker. |
| Runtime | Octane with Swoole behind Nginx. | Configured; Docker stack declared. |
| Deployment | Docker Compose for local and MVP runtime. | Compose stack declared, not verified in this session. |
| Module strategy | Domain-oriented modules inside the four layers. | User module exists; other domain modules do not. |
| Multi-tenancy | Single instance; strict per-user ownership. | Not implemented. |

### 1.5 Current versus target summary

The repository contains a Laravel 13 baseline with Lighthouse and Octane configuration. The User read slice now follows the target layout: a pure-PHP domain entity and repository contract, Application use cases and DTOs, an Eloquent infrastructure adapter, a GraphQL resolver, and a domain service provider. Categories, transactions, installment plans, reports, projection, and authentication mutations remain unimplemented.

`app/Models/User.php` was removed. The Eloquent persistence model is `App\Infrastructure\Database\Eloquent\UserModel`; the framework-free entity is `App\Domain\User\Model\User`. The remaining default `app/Http/` and `app/Providers/AppServiceProvider` scaffold is transitional (see §8 and §9).

Detailed current-state evidence is in Appendix A.

---

## 2. Design & Implementation Patterns

### 2.1 Clean Architecture dependency rule

The target dependency direction is:

```text
Core        <- shared kernel, usable inward only when appropriate
Domain      <- no dependency on Application, Infrastructure, or framework
Application <- depends on Domain and on its own ports
Infrastructure -> depends on Application and Domain; implements ports
Delivery (GraphQL/HTTP) -> calls Application use cases
```

Hard consequences:

- A Domain entity or value object MUST NOT import Eloquent, Illuminate classes, GraphQL types, HTTP classes, or DTOs from other layers.
- An Application use case MUST NOT import an Eloquent model, a controller, or a Lighthouse resolver.
- Infrastructure adapters MAY import Application and Domain types and MUST implement their interfaces.
- Core MAY contain framework-adjacent shared infrastructure such as base exceptions and providers. Core MUST NOT become a dumping ground for domain logic.

### 2.2 Target directory layout

The layout below is the target pattern from the source brief. The User portion is implemented; the remaining paths and modules are planned.

```text
app/
├── Core/                             # Core infrastructure and shared kernel
│   ├── Exception/
│   └── Providers/
├── Domain/                           # Enterprise business rules (pure PHP)
│   ├── User/
│   │   ├── Model/
│   │   │   ├── User.php
│   │   │   └── UserId.php
│   │   ├── Repository/
│   │   │   └── UserRepositoryInterface.php
│   │   └── Exception/
│   │       └── UserNotFoundException.php
│   └── Shared/
│       └── ValueObject/
├── Application/                      # Application business rules and use cases
│   ├── User/
│   │   ├── UseCase/
│   │   │   ├── RegisterUserUseCase.php
│   │   │   ├── FindUserByIdUseCase.php
│   │   │   ├── FindUserByEmailUseCase.php
│   │   │   └── ListUsersUseCase.php
│   │   ├── DTO/
│   │   │   ├── RegisterUserInputDTO.php
│   │   │   ├── UserOutputDTO.php
│   │   │   └── UserPageOutputDTO.php
│   │   └── Port/
│   │       └── PasswordHasherInterface.php
└── Infrastructure/                   # Framework and external-driver implementations
    ├── Database/
    │   ├── Eloquent/
    │   │   ├── UserModel.php
    │   │   └── Repositories/
    │   │       └── EloquentUserRepository.php
    │   └── Migrations/
    ├── GraphQL/
    │   ├── schema.graphql
    │   ├── user.graphql
    │   └── Resolvers/
    │       └── UserQueryResolver.php
    ├── Http/
    │   ├── Controllers/
    │   ├── Requests/
    │   └── Presenters/
    ├── Security/
    │   └── BcryptPasswordHasher.php
    └── Providers/
        └── DomainServiceProvider.php
```

The future domain modules (`Category`, `Transaction`, `InstallmentPlan`, `Report`) MUST follow the same shape:

```text
app/Domain/<Module>/{Model,Repository,Exception}
app/Application/<Module>/{UseCase,DTO,Port}
app/Infrastructure/Database/Eloquent/Repositories/
```

GraphQL schema files and custom Lighthouse resolvers live under `app/Infrastructure/GraphQL/`, because they are delivery adapters that depend on Lighthouse directives and resolver wiring. Schema files sit beside `Resolvers/` (for example `UserQueryResolver`); they MUST NOT leak into Domain or Application. `config/lighthouse.php` sets `schema_path` to `app/Infrastructure/GraphQL/schema.graphql`.

Migration location: the source brief places migrations under `app/Infrastructure/Database/Migrations/`, while the current repository uses Laravel's default `database/migrations/`. The effective migration path MUST be configured and documented before files are moved. `[Hypothesis]` Factories and seeders may remain under the root `database/` directory, which is a Laravel convention and is not a business layer.

### 2.3 Use case pattern

Application use cases orchestrate one business operation each:

1. Receive an input DTO.
2. Validate application-level invariants that need domain or persisted state.
3. Load or create domain entities through repository ports.
4. Apply domain operations.
5. Persist through repository ports.
6. Return an output DTO.

Use cases are stateless between requests and MUST be safe under Octane. They receive dependencies through constructor injection.

Planned pattern, adapted from the source brief:

```php
final readonly class RegisterUserUseCase
{
    public function __construct(
        private UserRepositoryInterface $userRepository,
        private PasswordHasherInterface $passwordHasher,
    ) {}

    public function execute(RegisterUserInputDTO $dto): UserOutputDTO
    {
        // validate, hash, create domain entity, persist, return DTO
    }
}
```

### 2.4 Port and adapter pattern

- Repository interfaces live in `Domain/<Module>/Repository/`.
- Password hashing, clocks, and other external capabilities live in `Application/<Module>/Port/` or `Domain/Shared` as appropriate.
- Infrastructure classes implement the interfaces: Eloquent repositories, bcrypt password hasher, framework clock adapters, and future external clients.
- Service providers bind interfaces to implementations. The source brief specifies `App\Infrastructure\Providers\DomainServiceProvider`.

Current state: `AppServiceProvider` remains empty; `App\Infrastructure\Providers\DomainServiceProvider` binds `UserRepositoryInterface` to `EloquentUserRepository`. The User GraphQL resolver is injected with Application use cases.

### 2.5 Entity mapping pattern

The target has two distinct User representations:

| Representation | Layer | Responsibility |
|---|---|---|
| `Domain\User\Model\User` | Domain | Framework-free identity, name, email, password hash behavior. |
| `Domain\User\Model\UserId` | Domain | Typed identifier value object. |
| `Infrastructure\Database\Eloquent\UserModel` | Infrastructure | Eloquent persistence mapping, table, casts, hidden attributes. |
| `EloquentUserRepository` | Infrastructure | Converts between `UserModel` rows and domain `User` entities. |

Mapping preserves identity and does not expose Eloquent models outside Infrastructure. The User slice implements this mapping; `README.md` and the GraphQL feature tests document the current behavior.

### 2.6 GraphQL delivery pattern

- The root schema is `app/Infrastructure/GraphQL/schema.graphql`; it imports one file per domain.
- The API is schema-first. Inline schemas in PHP are not allowed.
- Lighthouse directives may perform simple field resolution and input-shape validation.
- Multi-step operations MUST delegate to an Application use case.
- Resolvers MUST NOT contain persistence orchestration or report aggregation.
- Error codes are stable values in `extensions.code`.
- Pagination, limits, and naming follow §4.5.

### 2.7 Security and ownership pattern

Planned authentication uses Laravel session cookies backed by Redis, pending Q-001. Regardless of the final transport:

- Ownership is derived from the authenticated session, never from client input.
- Every user-owned operation verifies ownership in the Application layer; GraphQL directives or policies alone are insufficient.
- Cross-user access returns `NOT_FOUND`.
- Passwords are hashed with bcrypt cost 12 and never returned or logged.
- Session IDs are regenerated on login.
- GraphiQL and introspection are disabled outside local development.

`[Hypothesis]` Laravel's authentication guard requires an `Authenticatable` implementation. The likely target is to authenticate the Infrastructure `UserModel` and map its identifier into the Domain `User`/`UserId`; the Domain entity itself must remain framework-free. This mapping must be validated during the authentication feature spec.

### 2.8 Data patterns

- Money uses `DECIMAL(15,2)` and decimal strings; never floats.
- Business dates are date-only (`DATE` / `YYYY-MM-DD`); timestamps are UTC.
- "Today" is evaluated in `APP_TIMEZONE`.
- Multi-row writes run inside a database transaction.
- Installment generation and cancellation are deterministic and atomic.
- Reports include realized transactions; projections include future installments only.
- Application queries remain portable between MySQL 5.7 and SQLite tests.

### 2.9 Error handling pattern

- Domain and Application exceptions are translated by the delivery adapter into GraphQL errors.
- Every client-visible error uses a stable `extensions.code`.
- Validation errors MAY include a field-keyed `validation` extension.
- Production responses never expose stack traces, SQL, file paths, or secrets.
- Unexpected exceptions are logged with a correlation identifier and returned as `INTERNAL_ERROR`.

### 2.10 Octane-safe pattern

- No request data in static properties, singletons, or long-lived service instances.
- Request-scoped services use `scoped` container bindings.
- Database locks and connections are released at the end of a request.
- Caches and routes are rebuilt after deployment, followed by `octane:reload`.
- Critical flows are tested under Octane, not only under PHP's built-in server.

### 2.11 Testing pattern

- Unit tests cover domain algorithms and value objects without booting Laravel where possible.
- Application use case tests use fake repository and port implementations.
- Feature tests exercise the GraphQL endpoint and database integration.
- Every acceptance criterion maps to at least one automated test.
- SQLite in-memory is the default test database; MySQL-sensitive behavior requires a MySQL test job.

### 2.12 Documentation pattern

This documentation set follows the analysis-and-documentation pattern in `draft-zero.txt`:

- `SDD/System_Architecture.md`: global technical architecture.
- `SDD/System_Purpose.md`: product and domain specification.
- `README.md` inside each relevant module or directory: local module documentation.
- `SDD/Open_Questions.md`: assumptions, questions, and decisions.
- `SDD/README.md`: document map and SDD conventions.

Documentation MUST remain aligned with code and with the other documents. Hypotheses MUST be labeled.

### 2.13 Boundary enforcement pattern

The source brief recommends enforcing layer boundaries with PHPStan and PHPArkitect. Neither tool is installed today. The target is:

- Static analysis for type correctness.
- Architecture rules that assert Domain does not depend on Application/Infrastructure and Application does not depend on Infrastructure.
- The architecture check runs in CI before merge.

Until enforcement exists, boundary violations are a review responsibility and a documented risk (R-026).

---

## 3. Architectural Rules

These rules are permanent identifiers. A rule may be revised, but its identifier MUST NOT be renumbered.

| ID | Rule |
|---|---|
| AR-001 | The application is a modular monolith organized by Clean Architecture layers (`Core`, `Domain`, `Application`, `Infrastructure`). No microservices, no HMVC modules, and no default-MVC placement for new domain code. |
| AR-002 | GraphQL is schema-first. Schema files live under `app/Infrastructure/GraphQL/`; no inline schema definitions in PHP. |
| AR-003 | Delivery adapters are thin. Multi-step business logic lives in Application use cases, not in resolvers, controllers, or Eloquent models. |
| AR-004 | Every user-owned operation is authenticated and authorized by ownership. |
| AR-005 | Clients never supply `user_id`; ownership is derived from the authenticated session. |
| AR-006 | Money uses `DECIMAL(15,2)` and decimal strings, never floating point. |
| AR-007 | Multi-row writes run inside a database transaction. |
| AR-008 | Application queries remain portable between MySQL 5.7 and SQLite unless a MySQL test environment is added. |
| AR-009 | Octane-safe code: no mutable static or global request state; request-scoped services use `scoped` bindings. |
| AR-010 | No secrets in the repository. `.env.example` contains placeholders only. |
| AR-011 | Docker Compose is the supported runtime for local development and the MVP deployment. |
| AR-012 | Migrations are reversible and run as a separate deployment step in production. |
| AR-013 | Installment generation and cancellation are deterministic and atomic. |
| AR-014 | A category referenced by a transaction or installment plan cannot be deleted, and its kind cannot change. |
| AR-015 | Business dates are date-only; timestamps are UTC; business-day boundaries use `APP_TIMEZONE`. |
| AR-016 | GraphQL depth, complexity, and rate limits are configured before public exposure. |
| AR-017 | No domain operation depends on asynchronous jobs until a queue worker service exists. |
| AR-018 | If caching is added, keys are user-scoped and invalidated on writes. |
| AR-019 | Errors use stable codes and never expose internals in production. |
| AR-020 | Every implemented requirement has automated tests mapped to its acceptance criteria. |
| AR-021 | Cross-user access returns `NOT_FOUND`, never `FORBIDDEN`. |
| AR-022 | Regular transactions cannot be future-dated; future planning uses installment plans only. |
| AR-023 | Reports include realized transactions only; projection includes future installments only. |
| AR-024 | New dependencies require justification, version pinning, and a security review. |
| AR-025 | The default `user`/`users` GraphQL queries must be guarded or removed before any shared deployment. |
| AR-026 | Domain code is pure PHP and MUST NOT depend on Laravel, Eloquent, GraphQL, HTTP, or any Infrastructure class. |
| AR-027 | Application use cases MAY depend only on Domain code and Application ports. They MUST NOT import Infrastructure classes or Eloquent models. |
| AR-028 | Infrastructure implements ports defined inward. It MUST NOT define business rules that belong to Domain or Application. |
| AR-029 | Delivery adapters validate transport shape, call exactly one use case per operation, and map results and errors. They MUST NOT orchestrate persistence. |
| AR-030 | Interface-to-implementation bindings are declared in service providers. Domain and Application code MUST NOT instantiate Infrastructure classes directly. |
| AR-031 | The target directory layout in §2.2 is authoritative for new code. The User slice follows it; `app/Http/Controllers/Controller.php` and `app/Providers/AppServiceProvider.php` are the remaining transitional scaffold. New domain code MUST NOT be added under `app/Models` or `app/Services`. |
| AR-032 | Layer-boundary violations are defects. PHPStan and PHPArkitect checks SHOULD be added to CI; until then, reviewers enforce the rule manually. |

---

## 4. Technical Conventions

### 4.1 Language and runtime

| Item | Convention |
|---|---|
| PHP | 8.4 runtime (Docker image). New PHP files SHOULD declare `strict_types=1`. |
| Laravel | 13.x with the framework's service container, configuration, and Eloquent. |
| Namespaces | PSR-4; `App\` maps to `app/`. |
| Dependencies | Constructor injection; no service locator calls in Domain or Application. |

### 4.2 Directory and class naming

| Element | Convention | Example |
|---|---|---|
| Domain module | `App\Domain\<Module>` | `App\Domain\User` |
| Domain entity | Singular noun | `App\Domain\User\Model\User` |
| Domain value object | Descriptive noun | `App\Domain\User\Model\UserId` |
| Repository port | `<Entity>RepositoryInterface` | `UserRepositoryInterface` |
| Domain exception | `<Condition>Exception` | `UserNotFoundException` |
| Use case | `<Verb><Entity>UseCase` | `RegisterUserUseCase` |
| Input DTO | `<Verb><Entity>InputDTO` | `RegisterUserInputDTO` |
| Output DTO | `<Entity>OutputDTO` | `UserOutputDTO` |
| Application port | `<Capability>Interface` | `PasswordHasherInterface` |
| Eloquent model | `<Entity>Model` under Infrastructure | `UserModel` |
| Repository adapter | `Eloquent<Entity>Repository` | `EloquentUserRepository` |
| Service provider | `<Scope>ServiceProvider` | `DomainServiceProvider` |

Names MUST NOT collide across layers. In particular, the Infrastructure Eloquent model and the Domain entity MUST have distinct class names.

### 4.3 PHP conventions

- One class per file; file name matches the class name.
- All parameters, properties, and return values have explicit types.
- Prefer `final` classes unless extension is intentional.
- Prefer immutable `readonly` objects for value objects and DTOs.
- Use PHP enums for closed value sets such as transaction kind and plan status.
- Throw specific domain or application exceptions; do not return error arrays from Domain.
- Do not use `env()` outside `config/*.php`; use `config()` in application code.
- Do not use floating point for money.
- Do not place business logic in model events, accessors, mutators, or GraphQL resolvers.
- Avoid static mutable state; use dependency injection.
- Comments and identifiers are written in English.

### 4.4 GraphQL naming

| Element | Convention | Example |
|---|---|---|
| Object types | PascalCase, singular | `Category`, `InstallmentPlan` |
| Enums | PascalCase type, SCREAMING_SNAKE values | `TransactionKind`, `EXPENSE` |
| Queries | camelCase noun | `categories`, `futureSpending` |
| Mutations | camelCase verb + noun | `createCategory`, `cancelInstallmentPlan` |
| Input types | PascalCase + `Input` | `CreateTransactionInput` |
| Payload types | PascalCase + `Payload` | `AuthPayload` |
| Fields | camelCase | `occurredOn`, `totalAmount` |
| Error codes | SCREAMING_SNAKE in `extensions.code` | `CATEGORY_IN_USE` |

### 4.5 GraphQL conventions

- Endpoint: `/graphql`.
- Root schema: `app/Infrastructure/GraphQL/schema.graphql`; one domain file per module.
- Explorer: GraphiQL in local development only.
- Pagination: offset-based; default 25, maximum 100 for domain lists.
- Validation is layered: GraphQL shape → input rules → Application invariants → database constraints.
- Schema changes are additive where possible; breaking changes require a deprecation or versioning plan.
- The User query uses a custom resolver with an explicit default of 10 and a maximum of 100; planned domain lists use default 25 and maximum 100. The User queries remain unauthenticated scaffold operations.

### 4.6 Error handling

- Stable error codes are the API contract (see Appendix D.6).
- Domain exceptions are translated at the delivery boundary.
- Validation failures identify the field path and use `VALIDATION_ERROR`.
- Internal failures are logged and returned as `INTERNAL_ERROR`.
- Logs include a correlation identifier and never include passwords, tokens, session identifiers, or full financial payloads.

### 4.7 Data and type conventions

- API money values are decimal strings with exactly two fraction digits.
- Database money columns are `DECIMAL(15,2)`.
- Business dates are `YYYY-MM-DD`; timestamps are ISO 8601 UTC.
- Identifiers are opaque `ID` values in GraphQL and `BIGINT UNSIGNED` in the database.
- Closed sets are PHP enums and GraphQL enums; storage uses strings for SQLite portability.
- `user_id` is never an input field.

### 4.8 Formatting and static checks

- Laravel Pint formats PHP (`vendor/bin/pint`).
- `vendor/bin/pint --test` is the formatting gate.
- `composer test` runs the test suite.
- PHPStan and PHPArkitect are the intended boundary/type gates (not installed yet).
- Markdown documentation follows one heading hierarchy per document and keeps cross-references valid.

### 4.9 Migration and fixture conventions

- Migrations are additive and reversible; never edit a migration that has run outside local development.
- Migrations define foreign keys and indexes for documented access patterns.
- Factories produce valid domain data for tests.
- Seeders MUST NOT create production users or production financial data.
- The existing `DatabaseSeeder` creates a `master` user with a weak development password; it MUST NOT be used in production.

---

## 5. Separation of Concerns

### 5.1 Layer responsibilities

| Layer | Owns | Must not contain | May depend on |
|---|---|---|---|
| Delivery (`Infrastructure/GraphQL`, `Infrastructure/Http`) | HTTP/GraphQL parsing, input shape, authentication middleware, result and error mapping. | Business rules, persistence orchestration, report aggregation. | Application, Infrastructure provider bindings. |
| Application | Use cases, transaction boundaries, DTOs, port definitions, application exceptions. | Eloquent models, controllers, GraphQL types, framework facades. | Domain, Application ports. |
| Domain | Entities, value objects, repository interfaces, domain exceptions, pure business rules and algorithms. | Eloquent, Laravel facades, HTTP, GraphQL, DTOs from other layers, database access. | Nothing framework-specific. |
| Infrastructure | Eloquent mappings, repository adapters, migrations, password hashing, external services, service providers. | Domain decisions that belong in entities or use cases. | Application, Domain, framework. |
| Core | Shared kernel exceptions and framework infrastructure that is not domain logic. | Business rules. | Framework; must stay small. |

### 5.2 Responsibility boundaries by concern

| Concern | Owner |
|---|---|
| Input shape, required fields, enum values, string lengths | GraphQL schema and input rules. |
| Ownership and category-kind matching | Application use case. |
| Date-range validation and period length | Application use case or a domain period value object. |
| Installment arithmetic and due-date rules | Domain value objects/services with unit tests. |
| Unique category names | Application check plus database unique index. |
| Referential integrity | Database foreign keys and Application conflict handling. |
| Error translation and HTTP/GraphQL formatting | Delivery adapter. |
| Persistence mapping | Infrastructure repository. |

### 5.3 Module boundaries

Planned modules:

| Module | Domain responsibility | Application responsibility | Infrastructure responsibility |
|---|---|---|---|
| User | User identity and credentials rules. | Register, authenticate, find current user. | Eloquent user model, password hasher, auth guard integration. |
| Category | Category ownership, name, kind rules. | CRUD use cases and reference checks. | Eloquent category model and repository. |
| Transaction | Transaction amount, kind, date, category rules. | Create, list, read, update, delete. | Eloquent transaction model and repository. |
| InstallmentPlan | Plan status, installment schedule rules. | Create and cancel plans. | Eloquent plan model, atomic persistence. |
| Report | Report shapes and aggregation contracts. | Period summary, category breakdown, monthly trend, projection. | Query adapters and aggregation. |

Modules MUST NOT reach into each other's Eloquent models. Cross-module collaboration happens through Application use cases and domain interfaces.

---

## 6. Inter-Module Communication Flow

The MVP is a synchronous, in-process monolith. There is no message bus, no event streaming, and no async domain processing.

### 6.1 External request flow

1. The client sends HTTP to Nginx on port 80.
2. Nginx serves static files or proxies to the Octane server at `app:8000`.
3. A Swoole worker handles the request and Laravel boots the application context.
4. Middleware handles sessions, authentication, CORS, and rate limiting.
5. Lighthouse parses the GraphQL document, validates it against the schema, and applies field directives.
6. The delivery adapter (directive, resolver, or controller) maps the request to an input DTO.
7. The Application use case executes; it uses domain entities and repository/port interfaces.
8. The Infrastructure adapter reads or writes MySQL or Redis.
9. The use case returns an output DTO.
10. The delivery adapter maps the DTO or exception to the GraphQL response with stable error codes.
11. Octane resets request-scoped state and returns the worker to the pool.

### 6.2 Internal module flow

```mermaid
flowchart TD
    GQL[Infrastructure/GraphQL/*.graphql] --> R[Delivery adapter]
    R --> UC[Application use case]
    UC --> E[Domain entity / value object]
    UC --> P[Repository port]
    P --> REPO[Eloquent repository]
    REPO --> DB[(MySQL)]
    UC --> PORT[Other application port]
    PORT --> INFRA[Infrastructure adapter]
```

Rules:

- A delivery adapter calls one use case per GraphQL operation.
- A use case may call multiple repository ports, but it must not call another use case's HTTP or GraphQL entry point.
- When one use case needs another use case's behavior, prefer extracting shared domain behavior or a dedicated domain service rather than chaining delivery calls.
- Domain entities do not call repositories; they express rules and state transitions.
- Infrastructure adapters never call delivery adapters.

### 6.3 Shared data

- The database is shared infrastructure, but table ownership belongs to the module that owns the concept.
- `transactions` references categories and plans; ownership consistency is enforced in Application code because foreign keys alone cannot express it.
- Redis is shared ephemeral infrastructure for sessions, cache, and queues.
- The GraphQL schema is the only external domain communication contract.

### 6.4 Asynchronous communication

No asynchronous flow is active:

- `QUEUE_CONNECTION=redis` is configured, but no queue worker service exists.
- Domain operations MUST be synchronous until a worker service exists.
- If queues are introduced, messages MUST be idempotent, retry-safe, and monitored.

---

## 7. Critical Dependencies

### 7.1 Internal dependencies

| Component | Role | Why it matters |
|---|---|---|
| `app/Core` (target) | Shared kernel and infrastructure. | Must stay small; changes ripple across modules. |
| `app/Domain` (target) | Business rules. | The most stable layer; must remain framework-free. |
| `app/Application` (target) | Use case orchestration. | Couples delivery to domain behavior. |
| `app/Infrastructure` (target) | Framework and external adapters. | Replaces current default Laravel placement. |
| `app/Infrastructure/GraphQL/` | External API contract and GraphQL delivery adapters. | A schema change requires coordinated resolver, use case, test, and documentation changes. |
| `config/` | Runtime configuration. | All environment access must pass through it. |
| `docker/` + `docker-compose.yml` | Runtime environment. | The supported development and MVP deployment model. |

### 7.2 Third-party dependencies

| Dependency | Version | Role | Coupling and notes |
|---|---|---|---|
| `laravel/framework` | 13.42.0 | Application framework, container, Eloquent, validation. | Required by Infrastructure and Delivery; must not leak into Domain. |
| `laravel/octane` | 2.24.0 | Long-running Swoole runtime. | Imposes state-isolation rules on all request-scoped code. |
| `nuwave/lighthouse` | 6.77.0 | Schema-first GraphQL server. | Depends on schema directives and Eloquent conventions; custom resolvers must stay thin. |
| `mll-lab/laravel-graphiql` | 4.2.0 | GraphQL explorer (dev). | Must not be exposed publicly. |
| PHP | 8.4 | Language runtime. | Docker image differs from host PHP; runtime behavior follows the container. |
| Swoole | Installed extension | Octane worker runtime. | Long-lived workers require memory and state discipline. |
| MySQL | 5.7 | Primary database. | End-of-life; constrains SQL features and security. |
| Redis | `redis:latest` | Sessions, cache, queues. | Unpinned image; no persistence configured. |
| Nginx | `nginx:alpine` | Reverse proxy. | Unpinned image; serves static files and proxies Octane. |
| PHPUnit | 12.5.43 | Test runner. | Default suite uses SQLite in-memory. |
| Laravel Pint | 1.32.2 | Formatter. | Formatting gate passes. |
| Composer | 2.x | Dependency management. | `composer.lock` is committed. |
| Node.js / npm / Vite | Docker image + package.json | Asset scaffold and Octane watch. | Not product scope; `--watch` must not be used in production. |

### 7.3 Dependency policy

- New dependencies require a documented reason, license review, and compatibility with PHP 8.4 and Laravel 13.
- `composer.lock` MUST remain committed.
- Domain and Application code MUST NOT depend on optional packages unless the dependency is part of an explicitly defined port.
- Docker images SHOULD be pinned by version or digest (see R-007).

---

## 8. Technical Risks & Key Couplings

### 8.1 Risks

| ID | Risk | Likelihood | Impact | Mitigation |
|---|---|---|---|---|
| R-001 | MySQL 5.7 is end-of-life and no longer receives security fixes. | High | High | Answer Q-013; upgrade to MySQL 8.x if the constraint allows. |
| R-002 | SQLite tests diverge from MySQL 5.7 behavior, especially dates, decimals, and raw SQL. | Medium | High | Prefer portable queries; add a MySQL test job; test date and decimal edge cases. |
| R-003 | Octane state leaks between requests through static or singleton state. | Medium | High | Use scoped services, avoid mutable globals, test under Octane, reload workers on deploy. |
| R-004 | No queue worker exists, so queued jobs would never run. | High | High if jobs are added | Keep domain operations synchronous until a worker exists. |
| R-005 | Entrypoint runs migrations on every container start and can race with replicas. | Medium | Medium | Move migrations to a deployment step in production. |
| R-006 | Development secrets and root database credentials are committed in example files. | High | High | Rotate secrets, replace example values, use a secret manager, restrict network access. |
| R-007 | Docker images such as `redis:latest` and `nginx:alpine` are unpinned. | Medium | Medium | Pin image versions or digests. |
| R-008 | Authentication transport is unresolved. | High | High | Answer Q-001 before implementing authentication. |
| R-009 | Single MySQL and Redis instances have no high availability. | Medium | High | Define a production topology and failover plan. |
| R-010 | GraphQL queries can be abused with deep or expensive selections. | Medium | Medium | Configure depth, complexity, and rate limits. |
| R-011 | Report and projection queries can become slow as data grows. | Medium | Medium | Add indexes, cap periods, benchmark, cache later if justified. |
| R-012 | Installment rounding and month-end date arithmetic have edge cases. | High | High | Use integer cents, deterministic algorithms, exhaustive unit tests. |
| R-013 | Timezone and daylight-saving changes can move transactions between days or months. | Medium | Medium | Use date-only business dates, a fixed `APP_TIMEZONE`, boundary tests. |
| R-014 | API-only scope may not match an expectation of a UI. | Medium | Medium | Answer Q-010 before building a client. |
| R-015 | No CI pipeline means regressions can merge unnoticed. | Medium | Medium | Add a pipeline before the first production release. |
| R-016 | Redis has no volume or persistence; sessions, cache, and queues are lost on restart. | High in production | Medium | Add persistence and monitoring, or accept local-only use. |
| R-017 | The scaffold GraphQL `user`/`users` queries expose email addresses without authentication. | High if deployed as-is | High | Guard or remove before any shared deployment. |
| R-018 | `APP_URL` uses port 8000 while Nginx exposes port 80. | Medium | Low | Align `APP_URL` with the public URL. |
| R-019 | Docker bind mounts can be slow on non-Linux hosts and obscure image immutability. | Low | Medium | Use bind mounts for local development only. |
| R-020 | Financial data is sensitive; logging or error handling may leak it. | Medium | High | Redact logs, disable debug in production, review error payloads. |
| R-021 | No automated backups exist for the MySQL data volume. | High in production | High | Define backup frequency, retention, and restore tests. |
| R-022 | No TLS is configured in the Compose stack. | High in production | High | Terminate TLS at Nginx or an external load balancer. |
| R-023 | Unpinned dependency updates can introduce breaking changes. | Low | Medium | Keep `composer.lock` committed and review updates. |
| R-024 | No static analysis catches type errors in a growing codebase. | Medium | Medium | Add Larastan or PHPStan in the hardening phase. |
| R-025 | The Clean Architecture layout is implemented only for the User read slice; the rest of the domain is not implemented and the repository still contains scaffold HTTP/provider code. | Medium | High | Add each new domain module inside the target layers and migrate the remaining scaffold when it becomes active. |
| R-026 | Without boundary enforcement, Domain or Application code may import Infrastructure and silently erode the architecture. | High | High | Add PHPStan and PHPArkitect rules; enforce in review and CI. |
| R-027 | The dual User representation (domain entity plus Eloquent model) can drift in identity, validation, and password semantics. | Medium | Medium | The explicit mapping and GraphQL round-trip tests exist; add authentication integration tests when auth is implemented. |
| R-028 | The source brief places migrations under `app/Infrastructure`, while Laravel defaults to `database/migrations`. | Medium | Medium | Decide and configure the migration path before moving files; keep factories and seeders working. |

### 8.2 Key couplings

- **GraphQL contract ↔ delivery ↔ use cases.** A schema change requires coordinated DTO, use case, resolver, test, and documentation changes.
- **Installment plan ↔ transactions.** Generated installments encode the plan identifier, number, amount, and due date. Changing generation rules changes historical data semantics.
- **Reports ↔ transaction conventions.** Report results depend on date and kind semantics. Changing those conventions changes historical report output.
- **Authentication ↔ transport ↔ session storage ↔ client.** The unresolved authentication choice couples middleware, CSRF/CORS, and client architecture.
- **Docker entrypoint ↔ dependencies ↔ migrations ↔ runtime.** The entrypoint performs several deployment concerns at startup; production must separate them.
- **Domain User ↔ Eloquent UserModel ↔ Laravel auth guard.** The target separation requires an explicit mapping and a guard strategy that keeps the domain model pure.
- **Shared kernel ↔ all modules.** `App\Core` and `App\Domain\Shared` are easy to overuse; unrelated helpers MUST NOT be placed there.

### 8.3 Architecture audit findings

| Finding | Evidence | Status |
|---|---|---|
| Orphaned base controller | `app/Http/Controllers/Controller.php` is abstract and unused. | Scaffold remainder. |
| Empty provider | `AppServiceProvider::register` and `boot` are empty. | Intentional placeholder; `DomainServiceProvider` owns the User repository binding. |
| Scaffold GraphQL queries | `app/Infrastructure/GraphQL/user.graphql` exposes `user` and `users` without authentication. | Custom resolver implemented; authorization still missing. |
| Unused password reset table | `password_reset_tokens` exists but password reset is out of MVP scope. | Intentional scaffold; revisit with Q-002/Q-011. |
| Unused frontend scaffold | `resources/` and Vite/Tailwind assets are not product UI. | Scaffold remainder under A-001. |
| Weak seeded user | `DatabaseSeeder` creates `master` with password `102030`. | Development-only; must not reach production. |
| Partial domain modules | The User module exists across `Domain`, `Application`, and `Infrastructure`; `Core` and other domain modules do not. | User slice follows the target; add remaining modules incrementally. |
| No boundary enforcement | No PHPStan/PHPArkitect configuration. | See R-026. |
| No CI pipeline | No workflow files or pipeline configuration. | See R-015. |
| Circular dependencies | None detected in the current User slice or scaffold. | Target rules must prevent future cycles. |

---

## 9. Guidelines for Future Implementations

### 9.1 Feature implementation checklist

1. Write or update the feature spec in `SDD/features/` (directory planned).
2. Map every requirement to acceptance criteria and tests.
3. Confirm that no blocking `Q-###` remains.
4. Update the domain model, GraphQL surface, and data model in the spec.
5. Add or update Domain entities, value objects, exceptions, and repository ports.
6. Add or update Application use cases, DTOs, and ports.
7. Add or update Infrastructure adapters, Eloquent models, repositories, and migrations.
8. Add GraphQL schema files, inputs, operations, and thin delivery adapters.
9. Bind interfaces to implementations in a service provider.
10. Add unit tests for domain rules and use cases with fake ports.
11. Add feature tests for happy path, validation, authentication, ownership, boundaries, and error codes.
12. Update `System_Purpose.md`, `System_Architecture.md`, the relevant module `README.md`, and `Open_Questions.md`.
13. Run `vendor/bin/pint` and `composer test`.

### 9.2 Adding a new domain module

Create the following in order:

1. `app/Domain/<Module>/Model/` entity and value objects.
2. `app/Domain/<Module>/Repository/<Entity>RepositoryInterface.php`.
3. `app/Domain/<Module>/Exception/` specific exceptions.
4. `app/Application/<Module>/DTO/` input and output DTOs.
5. `app/Application/<Module>/UseCase/` one class per operation.
6. `app/Application/<Module>/Port/` interfaces for external capabilities.
7. `app/Infrastructure/Database/Eloquent/` model and `Repositories/` adapter.
8. `app/Infrastructure/Providers/` binding of the repository and ports.
9. `app/Infrastructure/GraphQL/<module>.graphql`, the root import, and a resolver under `app/Infrastructure/GraphQL/Resolvers/` when custom delivery logic is needed.
10. Tests and documentation.

The module MUST NOT be added under `app/Models` or `app/Services` as a shortcut. `app/Models` was removed with the User migration; `app/Services` was never added.

### 9.3 Adding a GraphQL operation

- Add the type, input, and operation to the correct domain schema file.
- Keep the delivery adapter thin; delegate to one use case.
- Add validation rules for input shape and value ranges.
- Add authentication and ownership checks before any read or write.
- Add the stable error codes used by the operation.
- Add feature tests for authenticated, unauthenticated, cross-user, validation, and success cases.
- Update the operation table in Appendix D.3 and the feature spec.

### 9.4 Adding a database table or column

- Add a migration in the agreed migration path; do not edit an existing migration after it has run outside local development.
- Define foreign keys and indexes for expected access patterns.
- Use `DECIMAL` for money and `DATE` for business dates.
- Avoid MySQL-only features that break SQLite tests.
- Add a factory in the Infrastructure/Database or root `database/factories` location agreed by the team.
- Document the change in the data architecture appendix and the relevant module README.

### 9.5 Adding a dependency

- Confirm the package is maintained and compatible with PHP 8.4 and Laravel 13.
- Check license and security posture.
- Commit `composer.lock`.
- Avoid adding a package for behavior that can be implemented safely with the framework.
- Document the dependency's role and the layer that may use it.

### 9.6 Adding a queue job or scheduled task

- Do not add asynchronous behavior until a queue worker or scheduler service exists.
- Make jobs idempotent and safe to retry.
- Define failure handling and retry limits.
- Do not hold request state in jobs.
- Add monitoring for queue depth and failed jobs.

### 9.7 Adding caching

- Do not cache financial data without a user-scoped key and invalidation strategy.
- Include the user ID, filters, period, and a schema version in the key.
- Invalidate on transaction, category, and plan writes.
- Measure before caching; prefer indexes and query improvements first.

### 9.8 Architecture enforcement setup

When the tooling is added, the intended PHPArkitect shape is:

```php
$architecture
    ->component('Domain')->definedBy('App\Domain\*')
    ->component('Application')->definedBy('App\Application\*')
    ->component('Infrastructure')->definedBy('App\Infrastructure\*');

$architecture
    ->where('Domain')->shouldNotDependOnComponents('Application', 'Infrastructure')
    ->where('Application')->shouldNotDependOnComponents('Infrastructure');
```

PHPStan rules SHOULD additionally reject framework symbols in `App\Domain` and `App\Application` where they violate this document. Neither tool is installed; adding them is part of the hardening phase.

### 9.9 Code review checklist

- [ ] The requirement and acceptance criteria are referenced.
- [ ] The code is in the correct Clean Architecture layer.
- [ ] Domain and Application code do not import Infrastructure or framework classes.
- [ ] Ownership is enforced in the Application layer.
- [ ] Money uses decimal or integer arithmetic.
- [ ] Dates respect `APP_TIMEZONE` and the supported range.
- [ ] Multi-row writes are transactional.
- [ ] Errors use stable codes.
- [ ] No secrets or financial payloads are logged.
- [ ] No N+1 queries.
- [ ] No Octane-unsafe state.
- [ ] Tests cover happy path, validation, authorization, and boundaries.
- [ ] Documentation is updated.

### 9.10 Prohibited patterns

- Business logic in GraphQL resolvers, controllers, model events, or accessors.
- A Domain entity extending an Eloquent model or importing `Illuminate\*`.
- An Application use case importing an Eloquent model or an Infrastructure class.
- `env()` calls outside configuration files.
- `FLOAT` or `DOUBLE` for money.
- Raw SQL concatenation with user input.
- Returning another user's record with `FORBIDDEN` instead of `NOT_FOUND`.
- Accepting `user_id` from the client.
- Deleting a referenced category or a generated installment transaction individually.
- Running migrations from application startup in production.
- Depending on queued jobs without a worker.
- Disabling authorization checks for convenience.
- Adding new domain code under default `app/Models` or `app/Services`.

---

## Appendix A — Current Repository Baseline

This appendix is factual and describes the repository as of 2026-12-06.

### A.1 Implemented

| Area | Current state |
|---|---|
| Framework | Laravel Framework 13.42.0. |
| Runtime | Docker image based on `php:8.4-cli-alpine` with Swoole, OPcache, Redis, PDO MySQL, PCNTL, GD, and ZIP extensions. |
| Application server | Laravel Octane 2.24.0 configured for Swoole (`OCTANE_SERVER=swoole`). |
| GraphQL | Lighthouse 6.77.0 installed. `app/Infrastructure/GraphQL/schema.graphql` defines `DateTime` and imports `app/Infrastructure/GraphQL/user.graphql`. |
| GraphQL explorer | `mll-lab/laravel-graphiql` 4.2.0 installed as a development dependency; `/graphiql` route exists. |
| Users | `App\Infrastructure\Database\Eloquent\UserModel` on the `users` table; `password_reset_tokens` migration, factory, and seeder also exist. |
| GraphQL user surface | `user(id/email)` and `users(name)` queries plus the `User` type, resolved by `UserQueryResolver`. No mutations. |
| HTTP | Default `/` welcome route and `/up` health endpoint. |
| Routes | `/` (web closure), `graphiql`, `graphql`, storage local (GET/PUT), `/up`. |
| Tests | PHPUnit 12.5.43 with seven tests (example tests plus five User GraphQL tests); all pass. |
| Formatting | Laravel Pint 1.32.2 installed; `pint --test` passes. |
| Docker | Compose stack with `app`, `nginx`, `mysql:5.7`, and `redis:latest`. |
| Sessions, cache, queues | `.env.example` configures Redis for all three. |
| Frontend | Default Vite/Tailwind scaffold; no product UI. |
| Clean Architecture directories | User slice present under `app/Domain/User`, `app/Application/User`, and `app/Infrastructure`; `app/Core` absent. |

### A.2 Not implemented

- `app/Core` shared kernel.
- Domain entities, value objects, and repository interfaces beyond the User module.
- Application use cases and DTOs beyond User find/list operations.
- Infrastructure Eloquent models and repository adapters beyond User.
- Category, transaction, installment-plan, report, and projection domain models.
- GraphQL types, inputs, and mutations beyond the User query surface.
- Authentication mutations, current-user query, and authorization policies.
- Domain services, validation rules, and report aggregations.
- Database migrations beyond the default users and password-reset tables.
- Queue worker and scheduler services.
- Production deployment hardening.
- Automated CI pipeline.
- PHPStan/PHPArkitect enforcement.

### A.3 Current schema risk

`app/Infrastructure/GraphQL/user.graphql` currently exposes `user` and `users` queries without authentication. The `User` type includes the email address. This is acceptable only as a local scaffold. Before any shared or production deployment, these queries MUST be guarded, restricted, or removed. See R-017 and AR-025.

---

## Appendix B — Technology Stack

| Component | Version or constraint | Role |
|---|---|---|
| PHP | 8.4 (Docker runtime) | Application language. |
| Laravel | 13.42.0 (constraint `^13.17`) | Application framework. |
| Laravel Octane | 2.24.0 (constraint `^2.24`) | Long-running application server integration. |
| Swoole | Installed through `install-php-extensions` | Octane worker runtime. |
| Lighthouse | 6.77.0 (constraint `^6.77`) | Schema-first GraphQL server. |
| GraphiQL | 4.2.0 (dev dependency) | Local GraphQL explorer. |
| MySQL | 5.7 | Primary relational database. |
| Redis | `redis:latest` image | Sessions, cache, queues. |
| Nginx | `nginx:alpine` image | Reverse proxy and static file server. |
| PHPUnit | 12.5.43 | Automated tests. |
| Laravel Pint | 1.32.2 | Code style. |
| Composer | 2.x | PHP dependency management. |
| Node.js and npm | Installed in the application image | Vite build and Octane watch support. |

Version policy:

- Composer dependencies are locked by `composer.lock`.
- Docker images other than the application image are not pinned by digest. This is a reproducibility risk (R-007).
- PHP 8.4 is the supported runtime even if the host has a different PHP version.

---

## Appendix C — Runtime and Deployment

### C.1 Docker Compose services

| Service | Image | Container | Host port | Purpose | Health dependency |
|---|---|---|---|---|---|
| `app` | Built from `Dockerfile` | `personal_finance_manager_php` | 8000 | PHP 8.4, Swoole, Octane, Composer, Node. | Waits for MySQL and Redis health checks. |
| `nginx` | `nginx:alpine` | `personal_finance_manager_nginx` | 80 | Reverse proxy to `app:8000`; serves static files from `/var/www/public`. | Waits for `app`. |
| `mysql` | `mysql:5.7` | `personal_finance_manager_mysql` | 3306 | Primary database. | `mysqladmin ping` health check. |
| `redis` | `redis:latest` | `personal_finance_manager_redis` | 6379 | Sessions, cache, queues. | `redis-cli ping` health check. |

All services share the bridge network `personal_finance_manager_network`.

### C.2 Volumes

| Volume | Type | Purpose |
|---|---|---|
| `.:/var/www` | Bind mount | Application source code and `.env` inside the `app` container. |
| `.:/var/www` | Bind mount | Static files and Nginx configuration inside the `nginx` container. |
| `./docker/mysql_data:/var/lib/mysql` | Bind mount | MySQL data persistence. |
| `./docker/nginx/default.conf` | Bind mount | Nginx virtual host configuration. |

Redis has no volume. Sessions, cache entries, and queued jobs are lost when the Redis container is recreated. This is acceptable for local development but is a risk for any environment that relies on durable sessions or queues (R-016).

### C.3 Application entrypoint

`docker/entrypoint.sh` performs the following steps:

1. If running as root, create storage and bootstrap cache directories, fix ownership, and re-execute itself as `appuser`.
2. If `vendor/` is missing, run `composer install --no-interaction`.
3. If `.env` is missing, copy `.env.example` to `.env`.
4. If `APP_KEY` is missing or empty, run `php artisan key:generate --no-interaction`.
5. If `laravel/octane` is missing from `composer.json`, require it.
6. If `config/octane.php` is missing, run `octane:install --server=swoole`.
7. Run `php artisan migrate --force`.
8. Start `php artisan octane:start --server=swoole --host=0.0.0.0 --port=8000 --watch`.

Implications:

- The entrypoint is designed for local development convenience, not production. It mutates dependencies, generates secrets, and runs migrations on every container start.
- `--watch` uses Node and chokidar to reload workers when files change. It SHOULD NOT be used in production.
- Migrations on startup can race if multiple application replicas start simultaneously. Production deployment MUST run migrations as a separate, single step (R-005).

### C.4 Environment configuration

| Variable | Current example value | Meaning |
|---|---|---|
| `APP_ENV` | `local` | Application environment. |
| `APP_URL` | `http://localhost:8000` | Application URL. Nginx exposes port 80, so this value and the public URL should be reconciled (R-018). |
| `APP_TIMEZONE` | Not set in `.env.example`; Laravel default applies | Business-day boundary timezone. `[Assumption - Confirm]` (A-030) |
| `DB_CONNECTION` | `mysql` | Database driver. |
| `DB_HOST` | `mysql` | Compose service hostname. |
| `DB_DATABASE` | `personal_finance_manager` | Database name. |
| `DB_USERNAME` | `root` | Database user. Development only. |
| `DB_PASSWORD` | (development value; rotate) | Database password. Development only. |
| `SESSION_DRIVER` | `redis` | Session storage. |
| `SESSION_STORE` | `redis` | Session cache store. |
| `CACHE_STORE` | `redis` | Cache storage. |
| `QUEUE_CONNECTION` | `redis` | Queue backend. |
| `QUEUE_FAILED_DRIVER` | `file` | Failed-job storage. |
| `REDIS_CLIENT` | `phpredis` | Redis PHP client. |
| `REDIS_HOST` | `redis` | Compose service hostname. |
| `OCTANE_SERVER` | `swoole` | Octane server. |

Configuration rules:

- Application code MUST use `config()` and MUST NOT call `env()` outside configuration files.
- `APP_KEY`, database passwords, and other secrets MUST NOT be committed to the repository. The current `.env.example` contains a concrete `APP_KEY` and development credentials; these MUST be replaced before any shared deployment (R-006).
- `APP_URL` MUST match the externally reachable URL. The current example uses port 8000 while Nginx uses port 80.

### C.5 Development versus production

| Concern | Development | Production requirement |
|---|---|---|
| Application server | `octane:start --watch` | `octane:start` without watch; multiple workers as needed. |
| Source code | Bind mount | Immutable image or release artifact. |
| Dependencies | Installed by entrypoint if missing | Installed during image build. |
| Migrations | Run by entrypoint | Run once by the deployment pipeline. |
| Secrets | `.env` file with development values | Secret manager or protected environment variables. |
| Database | MySQL 5.7 container with root credentials | Dedicated user, strong password, restricted network. |
| Redis | No persistence, no password | Authentication, persistence, and restricted network. |
| TLS | None | Terminate TLS at Nginx or an external load balancer. |
| Queue workers | None | Dedicated worker service. |
| Scheduler | None | Dedicated scheduler service if scheduled jobs are added. |
| Observability | Logs in `storage/logs` | Centralized logs, metrics, and alerting. |

---

## Appendix D — GraphQL Architecture

### D.1 Endpoint and schema organization

| Item | Decision |
|---|---|
| Endpoint | `/graphql` (Lighthouse default). `[Assumption - Confirm]` (A-034) |
| Root schema | `app/Infrastructure/GraphQL/schema.graphql`. |
| Domain schema files | One file per domain, imported by the root schema. |
| Explorer | GraphiQL available in local development only. |
| REST domain API | Not allowed. |
| Schema style | Schema-first; no inline schema definitions in PHP. `[Assumption - Confirm]` (A-042) |

Current schema files:

- `app/Infrastructure/GraphQL/schema.graphql`: `DateTime` scalar and import of `user.graphql`.
- `app/Infrastructure/GraphQL/user.graphql`: `Query.user`, `Query.users`, and `User`; both queries are wired to `App\Infrastructure\GraphQL\Resolvers\UserQueryResolver` with `@field` and `@paginate(resolver:)`.

Planned schema files:

- `app/Infrastructure/GraphQL/category.graphql`
- `app/Infrastructure/GraphQL/transaction.graphql`
- `app/Infrastructure/GraphQL/installment.graphql`
- `app/Infrastructure/GraphQL/report.graphql`

`config/lighthouse.php` is published; `schema_path` points at `app/Infrastructure/GraphQL/schema.graphql`. Depth, complexity, and introspection settings still follow package defaults until tuned.

### D.2 Naming conventions

See §4.4.

### D.3 Planned operation surface

The following is provisional and will be finalized in feature specs:

| Operation | Type | Purpose |
|---|---|---|
| `me` | Query | Return the authenticated user. |
| `categories` | Query | Paginated list of the user's categories. |
| `category` | Query | Read one owned category. |
| `transactions` | Query | Paginated, filtered list of the user's transactions. |
| `transaction` | Query | Read one owned transaction. |
| `installmentPlans` | Query | Paginated list of the user's plans. |
| `installmentPlan` | Query | Read one owned plan with installments. |
| `reportSummary` | Query | Period totals by kind and net balance. |
| `reportByCategory` | Query | Category totals and percentages. |
| `reportMonthly` | Query | Monthly totals for a period. |
| `futureSpending` | Query | Future installment projection. |
| `register` | Mutation | Create an account and authenticate. |
| `login` | Mutation | Authenticate an existing account. |
| `logout` | Mutation | Invalidate the current session. |
| `createCategory` | Mutation | Create a category. |
| `updateCategory` | Mutation | Rename or change the kind of an unused category. |
| `deleteCategory` | Mutation | Delete an unreferenced category. |
| `createTransaction` | Mutation | Record an income, expense, or investment. |
| `updateTransaction` | Mutation | Update a regular transaction. |
| `deleteTransaction` | Mutation | Delete a regular transaction. |
| `createInstallmentPlan` | Mutation | Create a plan and generate installments. |
| `cancelInstallmentPlan` | Mutation | Remove future installments and cancel a plan. |

### D.4 Pagination

- Offset pagination is used for the MVP. `[Assumption - Confirm]` (A-029)
- Lists accept `first` (page size) and `page`.
- Default page size is 25; maximum is 100 for domain lists.
- Responses include paginator metadata: current page, last page, total, and per-page.
- Cursor pagination is not used in the MVP.
- The User query uses an explicit default of 10 and maximum of 100; planned domain lists use default 25 and maximum 100.

### D.5 Validation

Validation is layered:

1. **GraphQL shape validation:** Lighthouse rejects unknown fields, wrong types, and missing required inputs.
2. **Input validation:** Lighthouse `@rules` or dedicated validators enforce length, format, enum, and range rules.
3. **Application invariants:** Use cases enforce ownership, kind matching, category references, installment arithmetic, and date rules.
4. **Database constraints:** Foreign keys, unique indexes, and non-null constraints provide a final safety net.

Database constraints are not a substitute for application validation. MySQL 5.7 ignores `CHECK` constraints, so invariants that cannot be expressed as foreign keys or unique indexes MUST be enforced in use cases or domain value objects.

### D.6 Error format

Errors are returned as GraphQL errors with a stable code in `extensions.code`. Validation errors MAY also include a `validation` extension keyed by field.

| Code | Meaning |
|---|---|
| `UNAUTHENTICATED` | No authenticated session. |
| `NOT_FOUND` | Record does not exist or belongs to another user. |
| `VALIDATION_ERROR` | Input shape or value is invalid. |
| `EMAIL_TAKEN` | Email is already registered. |
| `INVALID_CREDENTIALS` | Login failed. |
| `RATE_LIMITED` | Rate limit exceeded. |
| `CATEGORY_EXISTS` | Category name already exists for the user and kind. |
| `CATEGORY_KIND_IMMUTABLE` | Category kind cannot change while referenced. |
| `CATEGORY_IN_USE` | Category is referenced and cannot be deleted. |
| `CATEGORY_KIND_MISMATCH` | Transaction or plan kind does not match its category. |
| `INVALID_AMOUNT` | Amount is zero, negative, or malformed. |
| `INVALID_AMOUNT_SCALE` | Amount has more than two fraction digits. |
| `AMOUNT_TOO_LARGE` | Amount exceeds the supported maximum. |
| `DATE_OUT_OF_RANGE` | Business date is outside the supported range. |
| `FUTURE_DATE_NOT_ALLOWED` | Regular transaction date is after today. |
| `INVALID_PERIOD` | Period is reversed, ends in the future where not allowed, or is otherwise invalid. |
| `PERIOD_TOO_LONG` | Period exceeds 60 months. |
| `INSTALLMENT_COUNT_OUT_OF_RANGE` | Installment count is outside 2 to 120. |
| `INSTALLMENT_AMOUNT_TOO_SMALL` | Plan total is smaller than the number of installments in cents. |
| `INSTALLMENT_TRANSACTION_IMMUTABLE` | Generated installment transaction cannot be changed individually. |
| `PLAN_NOT_CANCELLABLE` | Plan has no future installments or is already cancelled. |
| `INTERNAL_ERROR` | Unexpected server error; details are logged, not returned. |

Rules:

- Error messages MUST NOT reveal whether another user's record exists.
- Production responses MUST NOT contain stack traces, SQL, file paths, or secrets. `[Assumption - Confirm]` (A-043)
- Unexpected exceptions MUST be logged with a correlation identifier and returned as `INTERNAL_ERROR`.

### D.7 Query complexity and abuse controls

- Maximum query depth: 10. `[Assumption - Confirm]` (A-035)
- Maximum query complexity: 300. `[Assumption - Confirm]` (A-035)
- Authentication mutations: 5 attempts per minute per email and IP.
- Authenticated requests: 120 requests per minute per user.
- Anonymous requests: 30 requests per minute per IP.
- Introspection and GraphiQL MUST be disabled outside local development. `[Assumption - Confirm]` (A-034)

These limits will be configured in Lighthouse and Laravel middleware once Q-014 is answered.

### D.8 Schema evolution

- The API is not URL-versioned in the MVP. This is pending Q-014.
- Additive changes are preferred: new optional fields, new types, and new operations.
- Removing or renaming a field is a breaking change and MUST NOT happen without a versioning or deprecation plan.
- Deprecated fields SHOULD use GraphQL `@deprecated` with a reason and a removal target.
- Every schema change MUST update the corresponding feature spec and tests.

---

## Appendix E — Authentication and Authorization

### E.1 Authentication

The current specification assumes Laravel session cookies backed by Redis. `[Assumption - Confirm]` (A-026)

- Registration, login, logout, and `me` are defined in `System_Purpose.md`.
- Session data is stored in Redis using the `redis` session driver.
- The session lifetime is 120 minutes by default.
- Passwords are hashed with bcrypt cost 12.
- Email verification is not enforced in the MVP.
- Password reset and MFA are not in the MVP.

This decision is pending Q-001. If token authentication is selected, the architecture MUST add Sanctum or Passport, a token table, token revocation rules, and client-specific authentication flows.

### E.2 Authorization

- There are no roles or permissions beyond ownership.
- Every user-owned query and mutation MUST verify that the authenticated user owns the record.
- Ownership is enforced in Application use cases, not only in GraphQL directives.
- Clients never supply `user_id`. Ownership is derived from the authenticated session.
- Cross-user access returns `NOT_FOUND`.
- Global scopes MAY be used as defense in depth, but use cases MUST still scope queries explicitly.

### E.3 Transport security

| Concern | Decision |
|---|---|
| CSRF | Required for cookie-based authentication; exact middleware pending Q-001. |
| CORS | Only required if a browser client is hosted on a different origin; pending Q-010. |
| HTTPS | Required outside local development; TLS is not configured in the current Compose stack. |
| Cookies | `HttpOnly`, `Secure` in production, `SameSite=Lax` or stricter. |
| Rate limiting | Applied to authentication and GraphQL endpoints. |
| Session fixation | Session ID MUST be regenerated on login. |

### E.4 Password handling

- Passwords are never logged, returned, or stored in plaintext.
- Password hashes use bcrypt with cost 12. `[Assumption - Confirm]` (A-027)
- Password length is 8 to 72 bytes. `[Assumption - Confirm]` (A-027)
- Registration requires password confirmation. `[Assumption - Confirm]` (A-027)
- Login errors are generic to prevent user enumeration.

---

## Appendix F — Data Architecture

### F.1 Database

| Property | Value |
|---|---|
| Engine | MySQL 5.7. `[Assumption - Confirm]` (A-036) |
| Storage engine | InnoDB. |
| Character set | `utf8mb4`. |
| Collation | `utf8mb4_unicode_ci`. |
| SQL mode | Strict mode through Laravel's MySQL connection. |
| Migrations | Laravel migrations, one feature per migration set. |
| Test database | SQLite in-memory by default. `[Assumption - Confirm]` (A-033) |

MySQL 5.7 reached end of life in October 2023. It is retained only because the source brief mandates it. See R-001 and Q-013.

### F.2 Current tables

| Table | Columns | Notes |
|---|---|---|
| `users` | `id`, `name`, `email`, `email_verified_at`, `password`, `remember_token`, `created_at`, `updated_at` | Email unique. |
| `password_reset_tokens` | `email`, `token`, `created_at` | Present but unused while password reset is out of scope. |
| `migrations` | Laravel migration tracking. | Managed by the framework. |

### F.3 Planned tables

The following schema is provisional and is finalized in the corresponding feature specs. The target Clean Architecture placement is an Eloquent model in Infrastructure and a domain entity in Domain.

#### `categories`

| Column | Type | Constraints |
|---|---|---|
| `id` | `BIGINT UNSIGNED` | Primary key. |
| `user_id` | `BIGINT UNSIGNED` | Foreign key to `users.id`; indexed. |
| `name` | `VARCHAR(80)` | Required. |
| `kind` | `VARCHAR(20)` | Required; application enum `INCOME`, `EXPENSE`, `INVESTMENT`. |
| `created_at`, `updated_at` | `TIMESTAMP` | UTC. |

Indexes and constraints:

- Unique (`user_id`, `kind`, lower(`name`)) or an equivalent normalized-name column. MySQL 5.7 does not support functional indexes directly; use a generated normalized column or enforce uniqueness in a transaction plus an application check.
- Index (`user_id`, `kind`).

`kind` is stored as a string rather than a database `ENUM` to keep SQLite tests portable. The application casts it to a PHP enum.

#### `installment_plans`

| Column | Type | Constraints |
|---|---|---|
| `id` | `BIGINT UNSIGNED` | Primary key. |
| `user_id` | `BIGINT UNSIGNED` | Foreign key to `users.id`; indexed. |
| `category_id` | `BIGINT UNSIGNED` | Foreign key to `categories.id`; restrict on delete. |
| `description` | `VARCHAR(255)` | Required. |
| `total_amount` | `DECIMAL(15,2)` | Greater than zero. |
| `installments_count` | `SMALLINT UNSIGNED` | 2 to 120. |
| `first_due_date` | `DATE` | Supported date range. |
| `status` | `VARCHAR(20)` | `ACTIVE` or `CANCELLED`. |
| `created_at`, `updated_at` | `TIMESTAMP` | UTC. |

Indexes and constraints:

- Index (`user_id`, `status`).
- Index (`user_id`, `first_due_date`).
- Index (`category_id`).

#### `transactions`

| Column | Type | Constraints |
|---|---|---|
| `id` | `BIGINT UNSIGNED` | Primary key. |
| `user_id` | `BIGINT UNSIGNED` | Foreign key to `users.id`; indexed. |
| `category_id` | `BIGINT UNSIGNED` | Foreign key to `categories.id`; restrict on delete. |
| `installment_plan_id` | `BIGINT UNSIGNED` | Nullable foreign key to `installment_plans.id`; cascade on plan deletion if plans are ever hard-deleted. |
| `installment_number` | `SMALLINT UNSIGNED` | Nullable; 1-based. |
| `kind` | `VARCHAR(20)` | Required; application enum. |
| `amount` | `DECIMAL(15,2)` | Greater than zero. |
| `occurred_on` | `DATE` | Business date. |
| `description` | `VARCHAR(255)` | Nullable. |
| `notes` | `VARCHAR(2000)` | Nullable. |
| `created_at`, `updated_at` | `TIMESTAMP` | UTC. |

Indexes and constraints:

- Index (`user_id`, `occurred_on`).
- Index (`user_id`, `category_id`).
- Index (`user_id`, `kind`).
- Index (`installment_plan_id`).
- Unique (`installment_plan_id`, `installment_number`).
- A check that `installment_plan_id` and `installment_number` are both null or both non-null is enforced in the application because MySQL 5.7 ignores `CHECK`.

### F.4 Money representation

- Money is stored as `DECIMAL(15,2)`, never as `FLOAT` or `DOUBLE`. `[Assumption - Confirm]` (A-031)
- The API accepts and returns decimal strings with exactly two fraction digits.
- Amounts are always positive. Direction is expressed by `kind`.
- Arithmetic for installment generation is performed in integer cents.
- Rounding is half-up only where specified; installment splitting uses the floor-and-remainder algorithm in Appendix H.
- Comparisons and sums MUST use decimal or integer arithmetic, not floating point.

### F.5 Date and time representation

- Business dates use `DATE` columns and `YYYY-MM-DD` strings. `[Assumption - Confirm]` (A-030)
- Timestamps use UTC.
- "Today" for business rules is computed in `APP_TIMEZONE`.
- There is no per-user timezone in the MVP.
- Reports and projections use date-only comparisons; no time-of-day is stored for business dates.
- Monthly grouping uses calendar months in `APP_TIMEZONE`.

### F.6 Referential integrity and ownership

- Foreign keys enforce record existence.
- Ownership consistency (transaction user equals category user equals plan user) MUST be enforced in Application code because foreign keys cannot express it without composite keys.
- Category deletion is restricted while referenced by transactions or plans.
- User deletion is out of scope; if added, the deletion policy MUST be specified.
- Installment plan cancellation deletes future transactions; past transactions remain and keep their category reference.

### F.7 Query and indexing strategy

Expected access patterns:

- List transactions by user and date range.
- List transactions by user and category.
- List transactions by user and kind.
- Aggregate transactions by user, date range, category, and kind.
- List installments by plan.
- Project future installments by user and due date.

Indexes in section F.3 target these patterns. Report queries SHOULD be measured with realistic data before adding further indexes. N+1 queries MUST be avoided by eager loading category and installment-plan relationships.

### F.8 Migrations and seeders

- Each feature adds its own migration set.
- Migrations MUST be reversible unless a documented irreversible data migration is approved.
- Migrations MUST NOT rely on MySQL-only syntax that breaks SQLite tests.
- Seeders MUST NOT create production users or financial data.
- Default category seeding is not in the MVP; it is pending Q-004.
- Production migrations run once in the deployment pipeline, not from the application entrypoint.
- The migration path (`database/migrations` versus `app/Infrastructure/Database/Migrations`) MUST be decided before new domain migrations are added (R-028).

### F.9 Test database portability

The default test suite uses SQLite in-memory (`phpunit.xml`). This keeps tests fast but creates a divergence from MySQL 5.7. Rules:

- Prefer Eloquent and the query builder over raw SQL.
- Avoid MySQL-only functions, `ENUM`, generated columns, full-text indexes, and `CHECK` constraints in application logic.
- When a MySQL-specific feature is unavoidable, add a MySQL-backed test job before relying on it.
- Test decimal and date behavior explicitly on both engines if the feature is sensitive to driver differences.

---

## Appendix G — Redis Architecture

### G.1 Current configuration

| Use | Connection | Database | Prefix source |
|---|---|---|---|
| Sessions | Default Redis connection | 0 | Cache/session prefix from configuration. |
| Cache | `cache` Redis connection | 1 | Cache prefix. |
| Queues | Default Redis connection | 0 | Application prefix. |
| Failed jobs | File driver | Not Redis | `QUEUE_FAILED_DRIVER=file`. |

`[Assumption - Confirm]` (A-040)

### G.2 Responsibilities

- **Sessions:** Store authenticated session state. Losing Redis logs users out.
- **Cache:** Store application cache entries. Report caching is not in the MVP.
- **Queues:** Store queued jobs. No worker consumes them yet.

### G.3 Key naming and isolation

- Use separate logical Redis databases for default/session/queue and cache where practical.
- Use application-specific prefixes to avoid collisions in shared Redis instances.
- Cache keys for user data MUST include the user ID and the relevant filters.
- Queue names SHOULD be domain-specific when multiple queues are introduced.

### G.4 Persistence and failure behavior

The current Redis service has no volume and no persistence configuration. A Redis restart loses sessions, cache, and queued jobs. This is acceptable for local development only (R-016).

Before any production use:

- Configure Redis authentication and network isolation.
- Enable an appropriate persistence mode (AOF or RDB) if sessions or queues must survive restarts.
- Configure an eviction policy that does not evict queue or session data.
- Add monitoring and alerting for memory usage and evictions.

### G.5 Queue workers and scheduler

No queue worker or scheduler service exists in the Compose stack. `[Assumption - Confirm]` (A-041)

Until those services exist:

- Domain operations MUST NOT depend on asynchronous jobs.
- Installment generation and cancellation MUST run synchronously inside a database transaction.
- Reports and projections MUST run synchronously.
- Any future job MUST be idempotent and safe to retry.

---

## Appendix H — Application Services and Domain Algorithms

### H.1 Planned use cases

| Module | Planned use cases |
|---|---|
| User | `RegisterUserUseCase`, `AuthenticateUserUseCase`, `LogoutUserUseCase`, `FindUserByIdUseCase`. |
| Categories | `CreateCategoryUseCase`, `ListCategoriesUseCase`, `FindCategoryUseCase`, `UpdateCategoryUseCase`, `DeleteCategoryUseCase`. |
| Transactions | `CreateTransactionUseCase`, `ListTransactionsUseCase`, `FindTransactionUseCase`, `UpdateTransactionUseCase`, `DeleteTransactionUseCase`. |
| Installments | `CreateInstallmentPlanUseCase`, `ListInstallmentPlansUseCase`, `FindInstallmentPlanUseCase`, `CancelInstallmentPlanUseCase`. |
| Reports | `BuildPeriodSummaryUseCase`, `BuildCategoryBreakdownUseCase`, `BuildMonthlyTrendUseCase`, `BuildFutureSpendingProjectionUseCase`. |
| Shared | Domain value objects such as `Money`, `DateRange`, and `Period`. |

Use cases are request-scoped and MUST NOT hold state between requests.

### H.2 Installment amount algorithm

Given `total_cents` and `count`:

1. Validate `count` is between 2 and 120.
2. Validate `total_cents >= count`.
3. `base = intdiv(total_cents, count)`.
4. The first `count - 1` installments receive `base` cents.
5. The last installment receives `total_cents - base * (count - 1)` cents.

Example: `100.00` and `3` installments produce `33.33`, `33.33`, and `33.34`.

The algorithm is deterministic and guarantees:

- Every installment is at least one cent.
- The sum equals the plan total.
- The remainder is always in the last installment.

### H.3 Installment date algorithm

Given `first_due_date` and `count`:

1. Record the anchor day as the day-of-month of `first_due_date`.
2. For installment `n` from 1 to `count`, compute the target month as `first_due_date + (n - 1) months`.
3. Use `min(anchor_day, days_in_target_month)` as the day.
4. The due date is the resulting calendar date.

Example: first due date `2026-01-31` with 3 installments produces `2026-01-31`, `2026-02-28`, and `2026-03-31`. The anchor does not drift after a short month.

Leap years are handled by the calendar library. Date arithmetic MUST be tested for February in leap and non-leap years, 30-day months, and year boundaries.

### H.4 Report aggregation

- Period validation: start and end are required, inclusive, start <= end, end <= today, and the span is at most 60 months.
- Reports include realized transactions only: `occurred_on` within the period.
- Installment transactions are included by their `occurred_on` due date.
- Totals are computed per kind and per category.
- Net is `income - expense - investment`.
- Monthly grouping uses `YYYY-MM` in `APP_TIMEZONE`.
- For portability, grouping by month MAY be performed in PHP after fetching only the needed rows. For large data sets, a driver-aware SQL expression can be introduced with tests for both MySQL and SQLite.
- Percentages use half-up rounding to two decimals.
- Ordering is deterministic: totals descending, then name ascending; months chronological.

### H.5 Future projection

- Period validation: start and end are required, inclusive, start <= end, end > today, and the span is at most 60 months.
- Include only transactions with a non-null `installment_plan_id` and `occurred_on > today`.
- Exclude regular transactions even if they are future-dated; the transaction creation rule prevents them.
- Group by month and category.
- Order months chronologically and categories by total descending, then name ascending.
- A cancelled plan has no future installments because they were deleted during cancellation.

### H.6 Database transactions and concurrency

- Plan creation runs in a single database transaction that inserts the plan and all installments.
- Plan cancellation runs in a single database transaction that deletes future installments and updates the plan status.
- Category deletion checks references and deletes in one transaction.
- Transaction updates that change category and kind validate both in one transaction.
- Unique constraints protect against duplicate categories and duplicate installment numbers under concurrency.
- Deadlocks MUST be allowed to surface as retryable errors; the client MAY retry idempotent reads.

### H.7 Validation ownership

| Validation | Layer |
|---|---|
| Required fields, types, enum values, string lengths | GraphQL input rules. |
| Ownership and category-kind matching | Application use case. |
| Date range and period length | Application use case or domain value object. |
| Installment arithmetic and sum | Domain value objects and unit tests. |
| Unique category names | Application use case plus database unique index. |
| Referential integrity | Database foreign keys. |

---

## Appendix I — Testing Strategy

### I.1 Test suites

| Suite | Location | Purpose |
|---|---|---|
| Unit | `tests/Unit` | Money arithmetic, installment splitting, date arithmetic, period validation, domain rules. |
| Feature | `tests/Feature` | GraphQL operations, authentication, authorization, database persistence, validation errors. |

Current tests: two Laravel example tests and five User GraphQL feature tests (`tests/Feature/GraphQL/UserQueryTest.php`).

### I.2 Database strategy

- Tests use SQLite in-memory by default. `[Assumption - Confirm]` (A-033)
- Feature tests use `RefreshDatabase`.
- Factories create users, categories, transactions, and plans.
- Tests MUST NOT depend on execution order or shared state.
- Sensitive date and decimal behavior MUST be tested with fixed dates and explicit decimal strings.
- If a MySQL-specific query is introduced, a MySQL test environment MUST be added before merging.

### I.3 GraphQL tests

- Feature tests call the GraphQL endpoint or use Lighthouse test helpers.
- `UserQueryTest` covers find by id, find by email, not found, name filtering, and pagination.
- Each acceptance criterion in `System_Purpose.md` maps to at least one test.
- Authentication tests cover authenticated, unauthenticated, and cross-user access.
- Validation tests assert the stable error code.
- Pagination tests assert default and maximum page sizes.
- Report tests assert exact totals, ordering, and percentage rounding.
- Projection tests assert the boundary between today and tomorrow.

### I.4 Domain algorithm tests

Unit tests MUST cover:

- Installment split with exact division, remainder, minimum total, and maximum count.
- Due dates across February, leap years, 30-day months, and year boundaries.
- Period validation: reversed dates, future end dates, and 60-month limits.
- Percentage rounding and ordering ties.
- Money parsing, formatting, and rejection of more than two decimals.

### I.5 Static analysis and formatting

- Laravel Pint is the formatter.
- `vendor/bin/pint --test` passes for the current codebase.
- PHPStan/PHPArkitect are not installed; adding them is a hardening improvement (AR-032, R-024, R-026).
- Formatting is checked with `vendor/bin/pint --test`.

### I.6 Continuous integration

No CI pipeline exists.

Before the MVP is considered production-ready, CI SHOULD run:

1. `composer install --no-interaction`.
2. `vendor/bin/pint --test`.
3. `php artisan test`.
4. A MySQL-backed test job for driver-sensitive features.
5. A schema validation step for Lighthouse.
6. PHPStan and PHPArkitect checks.

### I.7 Coverage expectations

- Every acceptance criterion has at least one automated test.
- Critical domain algorithms have both happy-path and edge-case tests.
- A numeric coverage threshold is not imposed in the MVP.

---

## Appendix J — Observability and Operations

### J.1 Health and readiness

- `/up` is the framework health endpoint.
- The Compose stack also relies on MySQL and Redis health checks.
- A production readiness check SHOULD verify database connectivity, Redis connectivity, and migration status.

### J.2 Logging

- Laravel's `stack` channel writes to `storage/logs`.
- Log levels are controlled by `LOG_LEVEL`.
- Production logs SHOULD be shipped to a centralized system.
- Financial payloads and secrets MUST NOT be logged.

### J.3 Metrics and tracing

No metrics or tracing are configured. This is acceptable for the MVP but is a production gap. Future work SHOULD add request latency, error rate, query duration, queue depth, and Redis memory metrics.

### J.4 Backups and recovery

- MySQL data is persisted in `./docker/mysql_data`.
- Redis is not persisted.
- Automated backups are not configured. `[Assumption - Confirm]` (A-037)
- A production deployment MUST define backup frequency, retention, restore testing, and disaster recovery.

### J.5 Deployment procedure

For a production-like deployment:

1. Build an immutable application image.
2. Inject secrets from a secure source.
3. Run migrations once, separately from application startup.
4. Warm configuration, route, and view caches.
5. Start or reload Octane workers.
6. Start queue workers and the scheduler if they exist.
7. Verify `/up` and a read-only GraphQL query.
8. Monitor errors and latency.

### J.6 Production checklist

- [ ] MySQL 5.7 risk accepted or upgraded (Q-013).
- [ ] `APP_DEBUG=false`.
- [ ] `APP_KEY` rotated and stored securely.
- [ ] Database credentials rotated; root login disabled.
- [ ] MySQL and Redis ports not publicly exposed.
- [ ] TLS enabled.
- [ ] Secure, HTTP-only session cookies.
- [ ] GraphiQL and introspection disabled.
- [ ] Rate limits and query complexity limits enabled.
- [ ] Queue worker and scheduler services added if needed.
- [ ] Redis persistence and eviction policy configured.
- [ ] Automated backups and restore tests.
- [ ] Centralized logs, metrics, and alerts.
- [ ] CI pipeline passing.
- [ ] P0 questions answered and assumptions confirmed.
- [ ] Clean Architecture layers implemented and boundary checks enabled.

---

## Appendix K — Assumptions and Open Questions

The full register is in `Open_Questions.md`. Architecture-critical assumptions are:

| ID | Assumption |
|---|---|
| A-026 | Authentication uses session cookies backed by Redis; no token package in the MVP. |
| A-029 | Offset pagination with default 25 and maximum 100. |
| A-030 | Date-only business dates, UTC timestamps, and `APP_TIMEZONE` boundaries. |
| A-031 | `DECIMAL(15,2)` money and decimal-string API values. |
| A-033 | SQLite in-memory tests with portable queries. |
| A-034 | `/graphql` endpoint, GraphiQL in development only, no REST domain API. |
| A-035 | Rate limits and query complexity limits as specified. |
| A-036 | MySQL 5.7 retained with no MySQL 8-only features. |
| A-037 | Docker Compose for local and MVP deployment; production hardening later. |
| A-038 | No CI pipeline yet. |
| A-039 | Octane/Swoole in every environment and Octane-safe code. |
| A-040 | Redis databases and prefixes as specified. |
| A-041 | No queue worker or scheduler service yet. |
| A-042 | Schema-first GraphQL with business logic in use cases. |
| A-043 | Stable error codes and no internal details in production errors. |
| A-044 | Cross-user access returns `NOT_FOUND` instead of `FORBIDDEN`. |
| A-045 | Report and projection p95 target of 1 second for 10,000 transactions over 60 months on the development environment. |

Questions that directly affect this document:

| Question | Architectural impact |
|---|---|
| Q-001 | Authentication transport, middleware, CSRF/CORS, and session usage. |
| Q-003 | Timezone, currency, and report boundaries. |
| Q-004 | Category model, uniqueness, and deletion constraints. |
| Q-006 | Installment status model, cancellation, projection, and data model. |
| Q-009 | Report and projection types, aggregation, and caching. |
| Q-010 | Frontend scope, CORS, and client authentication. |
| Q-012 | Deployment topology, TLS, backups, workers, and monitoring. |
| Q-013 | MySQL version and SQL feature set. |
| Q-014 | Versioning, pagination, error format, rate limits, and complexity limits. |
| Q-017 | Authorization model and data isolation. |
| Q-019 | Category deletion policy and foreign-key behavior. |

---

## Appendix L — Change Log

| Version | Date | Change |
|---|---|---|
| 0.1 | 2026-11-30 | Initial architecture specification derived from the source brief and current repository baseline. |
| 0.2 | 2026-12-06 | Restructured according to `draft-zero.txt`; adopted the Clean Architecture layer pattern from the source brief; added Design & Implementation Patterns, Technical Conventions, Separation of Concerns, Inter-Module Communication Flow, Critical Dependencies, audit findings, and module-level documentation references. |
| 0.3 | 2026-12-06 | Implemented the User read slice: domain entity/value object/repository contract, Application use cases/DTOs, Eloquent `UserModel` and repository adapter, GraphQL `UserQueryResolver`, and `DomainServiceProvider`; updated baseline, risks, tests, and formatting status. |
