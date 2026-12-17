# GraphQL Delivery (`app/Infrastructure/GraphQL`)

## Module Purpose

Owns the GraphQL delivery adapter: Lighthouse schema files, custom resolvers, and client-safe error mapping. The schema is the external API contract; resolvers translate GraphQL operations into Application use cases.

## Primary Responsibility

Declare GraphQL scalars and types and keep custom resolvers thin. Business rules stay in Application and Domain.

## Existing Features

- `schema.graphql`:
  - Declares `DateTime` scalar backed by `Nuwave\Lighthouse\Schema\Types\Scalars\DateTime`.
  - Imports `user.graphql` and `auth.graphql`.
- `user.graphql`:
  - `Query.user(id, email)`: `id` and `email` mutually exclusive, one required; email validated; custom resolver via `@field`.
  - `Query.users(name)`: paginated user list with optional `LIKE` name filter via `@paginate(defaultCount: 10, maxCount: 100, resolver: ...)`.
  - `User` type: `id`, `name`, `email`, `email_verified_at`, `created_at`, `updated_at`.
  - Snake_case timestamp fields use `@rename` to read camelCase `UserOutputDTO` properties.
- `auth.graphql`:
  - `Mutation.login(email, password, device)`: validates email/string; returns `AuthPayload`.
  - `AuthPayload`: `access_token` (renamed to `accessToken`), `user`.
- `Resolvers/Queries/UserQueryResolver.php`: resolves `user` and `users` through Application use cases; returns DTO or `LengthAwarePaginator`.
- `Resolvers/Mutations/AuthMutationResolver.php`: resolves `login` through `LoginUseCase`; catches `InvalidCredentialsException` and throws `InvalidCredentialsError`.
- `Errors/InvalidCredentialsError.php`: `ClientAware` error with `isClientSafe(): true` and `extensions.code = INVALID_CREDENTIALS`.

No `me` query, logout mutation, registration, or financial domain types exist.

## Internal & External Dependencies

- `nuwave/lighthouse` — GraphQL server, directives (`@field`, `@paginate`, `@rules`, `@rename`), scalars, schema loading, `ResolveInfo`, `GraphQLContext`.
- `graphql/graphql-php` — `ClientAware`, `ProvidesExtensions` error contracts.
- `mll-lab/laravel-graphiql` (dev) — `/graphiql` explorer route.
- `laravel/sanctum` — personal access token issuance indirectly via `LoginUseCase`/`SanctumTokenIssuer`.
- `App\Application\User\UseCase`, `App\Application\User\DTO`.
- `App\Application\Auth\UseCase`, `App\Application\Auth\DTO`, `App\Domain\User\Exception\InvalidCredentialsException`.
- `config/lighthouse.php` — `schema_path` points at this directory.

## Related Modules

| Module | Relationship |
|---|---|
| `app/Application/User/` | Provides use cases invoked by `UserQueryResolver`. |
| `app/Application/Auth/` | Provides `LoginUseCase` invoked by `AuthMutationResolver`. |
| `app/Domain/User/` | Supplies entities/exceptions used indirectly via Application. |
| `routes/` | Lighthouse registers `/graphql`; GraphiQL registers `/graphiql`. |
| `database/` | Provides `users` and `personal_access_tokens` tables. |
| `plugins/restclient/` | Manual `.http` requests for current GraphQL operations. |
| `docs/System_Architecture.md` | Global architecture reference. |

## Entry Points

- `GET|POST|HEAD /graphql` — Lighthouse `GraphQLController`.
- `GET|HEAD /graphiql` — GraphiQL explorer (dev).
- Root schema: `app/Infrastructure/GraphQL/schema.graphql` via `config('lighthouse.schema_path')`.
- `UserQueryResolver::user()`, `UserQueryResolver::users()`, `AuthMutationResolver::login()`.

## Key Flows

1. Client sends a GraphQL document to `/graphql`.
2. Lighthouse parses/validates it against the schema and applies `@rules`.
3. `@field`/`@paginate` instantiate the resolver through the container.
4. Resolver builds DTOs/arguments and calls the matching use case.
5. Use case reads through contracts; Infrastructure adapters map rows to entities/DTOs.
6. Lighthouse serializes DTO properties, applying `@rename` where the schema uses snake_case.
7. No authorization check runs on any field today.
8. `AuthMutationResolver` calls `LoginUseCase`; invalid credentials become an `INVALID_CREDENTIALS` GraphQL error.

## Critical Files

| File | Summary |
|---|---|
| `schema.graphql` | Root schema: `DateTime` scalar and imports. |
| `user.graphql` | `User` type, `user`/`users` queries, custom resolver wiring, field renames. |
| `auth.graphql` | `login` mutation and `AuthPayload` type. |
| `Resolvers/Queries/UserQueryResolver.php` | Delivery adapter for user queries. |
| `Resolvers/Mutations/AuthMutationResolver.php` | Delivery adapter for `login`. |
| `Errors/InvalidCredentialsError.php` | `INVALID_CREDENTIALS` GraphQL error mapping. |

## Technical Notes & Identified Debt

- `user` and `users` expose account data (including email) without authentication; guard or remove before shared deployment.
- Login-issued tokens are not required or validated by any query; no `@guard` directive exists and no Sanctum guard is wired to Lighthouse fields.
- `login` has no rate limiting/throttling.
- `users` defaults to 10 items and caps at 100 through `@paginate`; the resolver also relies on `ListUsersUseCase` clamping to 100.
- `name` filter passes SQL `LIKE` wildcards (`%`, `_`) through unchanged, matching the schema description.
- `login` is the only mutation; `AuthPayload` is the only payload; `User` is the only object type besides payload.
- GraphQL depth, complexity, and introspection remain package defaults (`max_query_depth`/`max_query_complexity` disabled; introspection enabled unless env disables it).
- No domain schema files exist for categories, transactions, installments, or reports.
- Resolvers remain thin and do not query Eloquent directly.
- `config/lighthouse.php` `namespaces` still point at non-existent `App\GraphQL\*` paths; resolvers use fully-qualified names in directives, so this is a convention inconsistency rather than a failure.
