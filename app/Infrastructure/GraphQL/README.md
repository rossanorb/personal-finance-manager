# GraphQL Delivery (`app/Infrastructure/GraphQL`)

## Module Purpose

Owns the GraphQL delivery adapter: Lighthouse schema files and custom resolvers. The schema is the external domain API contract; resolvers translate GraphQL operations into Application use cases.

## Primary Responsibility

Declare GraphQL scalars, types, inputs, queries, and mutations, and keep custom resolvers thin. Business rules stay in Application and Domain.

## Existing Features

- `schema.graphql`:
  - Declares the `DateTime` scalar backed by `Nuwave\Lighthouse\Schema\Types\Scalars\DateTime`.
  - Imports `user.graphql`.
- `user.graphql`:
  - `Query.user(id, email)`: finds one user by primary key or email using `@rules` and a custom resolver.
  - `Query.users(name)`: paginated user list with an optional `LIKE` name filter using a custom `@paginate` resolver.
  - `User` type: `id`, `name`, `email`, `email_verified_at`, `created_at`, `updated_at`.
  - The three snake_case timestamp fields use `@rename` to read the camelCase properties of `UserOutputDTO`.
- `Resolvers/UserQueryResolver.php`: resolves `user` and `users` through Application use cases.

No authentication mutations, `me` query, or domain types exist.

## Internal & External Dependencies

- `nuwave/lighthouse` — GraphQL server, directives, scalars, and schema loading.
- `mll-lab/laravel-graphiql` (dev) — `/graphiql` explorer route.
- `App\Application\User\UseCase` — use cases called by the resolver.
- `config/lighthouse.php` — published; `schema_path` points at this directory.

## Related Modules

| Module | Relationship |
|---|---|
| `app/Application/User/` | Provides the use cases invoked by the resolver. |
| `app/Domain/User/` | Defines the data returned through the User DTOs. |
| `routes/` | Lighthouse registers `/graphql`; GraphiQL registers `/graphiql`. |
| `database/` | Provides the `users` table read by the repository adapter. |
| `SDD/System_Architecture.md` | Defines the target GraphQL architecture and naming conventions. |
| `SDD/System_Purpose.md` | Defines the planned operation surface. |

## Entry Points

- `POST /graphql` (also `GET`/`HEAD`) — Lighthouse `GraphQLController`.
- `GET /graphiql` — GraphiQL explorer in development.
- `schema.graphql` is the root schema imported by Lighthouse via `config('lighthouse.schema_path')`.
- `UserQueryResolver::user()` and `UserQueryResolver::users()`.

## Key Flows

1. A client sends a GraphQL document to `/graphql`.
2. Lighthouse parses and validates it against the schema.
3. `@field` and `@paginate` instantiate `UserQueryResolver` through the container.
4. The resolver calls the matching Application use case.
5. The use case reads through `UserRepositoryInterface`; the Eloquent adapter maps rows to domain entities and DTOs.
6. Lighthouse serializes the DTO properties, applying `@rename` where the schema uses snake_case.
7. No authorization check runs yet.

## Critical Files

| File | Summary |
|---|---|
| `schema.graphql` | Root schema: `DateTime` scalar and domain file imports. |
| `user.graphql` | `User` type, unauthenticated `user`/`users` queries, custom resolver wiring, and field renames. |
| `Resolvers/UserQueryResolver.php` | Delivery adapter for the User queries. |

## Technical Notes & Identified Debt

- The `user` and `users` queries expose email addresses without authentication (R-017, AR-025). They MUST be guarded or removed before shared deployment.
- `users` defaults to 10 items and caps requests at 100 through the directive (`defaultCount: 10`, `maxCount: 100`).
- The resolver returns `LengthAwarePaginator`; `paginatorInfo` is available when requested.
- The `name` filter passes SQL `LIKE` wildcards through unchanged, matching the schema description.
- No input types, mutations, payloads, or domain schema files exist.
- GraphQL depth, complexity, and introspection behavior remain package defaults until configured further in `config/lighthouse.php`.
- The planned domain files (`category.graphql`, `transaction.graphql`, `installment.graphql`, `report.graphql`) do not exist.
- Resolvers must remain thin delivery adapters and must not query Eloquent directly; `UserQueryResolver` follows this rule.
- Schema naming MUST follow the conventions in `SDD/System_Architecture.md` §4.4.
