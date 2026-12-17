# Personal Finance Manager

Backend-only GraphQL API for personal finance management. The project is in the specification phase and follows Spec-Driven Development: requirements are written and reviewed before domain implementation starts.

## Purpose

Record income, expenses, and investments; classify each movement with a user-owned category; generate installment plans; and report realized spending or project future installments. All users are equal and can access only their own data.

## Stack

| Component | Choice |
|---|---|
| Backend | Laravel 13 / PHP 8.4 |
| Runtime | Laravel Octane with Swoole |
| API | GraphQL through Lighthouse (schema-first) |
| Database | MySQL 5.7 |
| Ephemeral state | Redis (sessions, cache, queues) |
| Runtime environment | Docker Compose: `app`, `nginx`, `mysql`, `redis` |
| Tests | PHPUnit |
| Formatting | Laravel Pint |

The code organization is a monolithic Clean Architecture layout with `Core`, `Domain`, `Application`, and `Infrastructure` layers. The User read slice is implemented; the remaining scaffold is transitional. See `SDD/System_Architecture.md`.

## Current state

- Laravel 13.42 scaffold with Lighthouse 6.77 and Octane 2.24 configured.
- Clean Architecture User slice: domain entity/value object, repository contract, Application use cases/DTOs, Eloquent model/repository, and GraphQL resolver.
- `users` migration, factory, seeder, and auth provider now use `App\Infrastructure\Database\Eloquent\UserModel`.
- GraphQL `user` and `users` queries use custom resolvers instead of Lighthouse model directives (unauthenticated; must be guarded or removed before shared deployment).
- Token authentication is implemented with Laravel Sanctum: the `login` mutation issues a personal access token through `LoginUseCase`, and invalid credentials return `INVALID_CREDENTIALS`.
- No category, transaction, installment, report, or registration mutation exists yet.
- `app/Core/` and the rest of the domain modules do not exist yet.

## Documentation

The `SDD/` directory is the source of truth:

| Document | Content |
|---|---|
| `SDD/README.md` | SDD conventions, document map, and current next actions. |
| `SDD/System_Purpose.md` | Product purpose, problems, business flows, actors, capabilities, vision, operational context, requirements, and domain model. |
| `SDD/System_Architecture.md` | Architecture, patterns, rules, conventions, layer boundaries, flows, dependencies, risks, and implementation guidelines. |
| `SDD/Open_Questions.md` | Assumptions (`A-###`), open questions (`Q-###`), and the decision log. |
| `SDD/Architecture_Diagram.md` | Mermaid architecture diagram, importable into Whimsical. |
| `SDD/draf-zero-new-project.txt` | Immutable source brief. |
| `SDD/draft-zero.txt` | Documentation-generation pattern. |
| `specs/` | Numbered feature specifications with a feature slug, generated from `SDD/spec-template.md`. |

Local module documentation lives in each relevant directory:

`app/`, `app/Application/`, `app/Domain/`, `app/Http/`, `app/Infrastructure/`, `app/Providers/`, `bootstrap/`, `config/`, `database/`, `docker/`, `app/Infrastructure/GraphQL/`, `public/`, `resources/`, `routes/`, `storage/`, `tests/`, and `plugins/restclient/`.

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

Manual GraphQL requests are in `plugins/restclient/user.graphql.http` (VS Code REST Client). Run the `Login` request first so the access token is captured for the remaining requests.

## Constraints

- Domain application code MUST NOT be written until the P0 questions in `SDD/Open_Questions.md` are answered and the first feature spec is accepted.
- GraphQL is the only domain API; no REST domain endpoints are planned.
- Money uses `DECIMAL(15,2)` and decimal strings, never floating point.
- Every user-owned operation must be authenticated and ownership-checked.
- Code must be Octane-safe.
- Database queries must remain portable between MySQL 5.7 and SQLite tests.
