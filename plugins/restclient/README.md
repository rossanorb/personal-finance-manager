# GraphQL HTTP Client (`plugins/restclient`)

## Module Purpose

Manual GraphQL request collection for exercising the API from an editor with the VS Code REST Client extension. It is developer tooling, not runtime application code.

## Primary Responsibility

Keep executable `.http` requests aligned with the current Lighthouse schema so the API can be explored and smoke-tested without GraphiQL.

## Existing Features

- `user.graphql.http`:
  - Login with the seeded master user, capturing the access token into `@token`.
  - Login with invalid credentials (expects `INVALID_CREDENTIALS`).
  - Find a user by id.
  - Find a user by email.
  - Paginated user list with an optional `name` filter (`master%`).

## Prerequisites

- VS Code with the REST Client extension (`humao.rest-client`).
- Application reachable at `http://localhost:8000` (or change `@host`).
- Migrated and seeded database: `php artisan migrate:fresh --seed` creates `master@master.com` with password `102030`.
- Run the `Login` request first; `@token` reads `login.response.body.$.data.login.access_token`.

## Internal & External Dependencies

- VS Code REST Client extension — executes requests and resolves `{{...}}` variables.
- Lighthouse GraphQL endpoint — `POST /graphql`.
- `app/Infrastructure/GraphQL/auth.graphql` and `user.graphql` — schema source of truth.
- `laravel/sanctum` — stores issued tokens in `personal_access_tokens`.

## Related Modules

| Module | Relationship |
|---|---|
| `app/Infrastructure/GraphQL/` | Defines the schema and resolvers exercised here. |
| `app/Application/Auth/` | Implements the login use case behind `login`. |
| `database/seeders/` | Creates the seeded `master` user used by the login request. |
| `tests/Feature/GraphQL/` | Automated coverage for the same operations. |

## Entry Points

- `POST /graphql` — single GraphQL endpoint.
- Operations in `user.graphql.http`: `Login`, invalid login, `User`, `UserByEmail`, and `Users`.

## Key Flows

1. Run the `Login` request with seeded credentials.
2. REST Client stores the response and resolves `@token` from `data.login.access_token`.
3. User requests send `Authorization: Bearer {{token}}`.
4. Tokens do not expire under current configuration (`sanctum.expiration = null`); delete the DB row to revoke manually.

## Critical Files

| File | Summary |
|---|---|
| `user.graphql.http` | Login, invalid-login, user-by-id, user-by-email, and users-list requests. |

## Technical Notes & Identified Debt

- The access token is a secret returned in plain text; never commit a real token.
- The `user` and `users` queries are currently unauthenticated and ignore the `Authorization` header; the token cannot yet restrict access.
- `login` has no throttling.
- Update this file whenever `auth.graphql` or `user.graphql` changes.
