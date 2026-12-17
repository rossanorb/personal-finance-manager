# GraphQL HTTP Client (`plugins/restclient`)

## Module Purpose

Manual GraphQL request collection for exercising the API from the editor with the VS Code REST Client extension (`humao.rest-client`). It is developer tooling, not runtime application code.

## Primary Responsibility

Keep executable `.http` requests aligned with the current Lighthouse schema and authentication flow so the API can be explored and smoke-tested without a GraphiQL session.

## Existing Features

- `user.graphql.http`:
  - Login with the seeded master user, capturing the access token for subsequent requests.
  - Login with invalid credentials to exercise the `INVALID_CREDENTIALS` error.
  - Find a user by ID.
  - Find a user by email.
  - Paginated user list with an optional name filter.

## Prerequisites

- VS Code with the REST Client extension.
- The application reachable at `http://localhost:8000` (for example `docker compose up -d` or `php artisan serve`).
- A migrated and seeded database: `php artisan migrate:fresh --seed` creates `master@master.com` with password `102030`.
- Run the `Login` request first. The `@token` file variable uses REST Client request chaining to read `login.response.body.$.data.login.access_token`.

## Internal & External Dependencies

- VS Code REST Client extension — executes the `.http` file and resolves `{{...}}` variables.
- Lighthouse GraphQL endpoint — `POST /graphql`.
- `App\Infrastructure\GraphQL\auth.graphql` and `user.graphql` — schema source of truth for these requests.
- The Sanctum `personal_access_tokens` table — stores issued tokens.

## Related Modules

| Module | Relationship |
|---|---|
| `app/Infrastructure/GraphQL/` | Defines the schema and resolvers exercised here. |
| `app/Application/Auth/` | Implements the login use case behind the `login` mutation. |
| `database/seeders/` | Creates the seeded master user used by the login request. |
| `tests/Feature/GraphQL/` | Automated coverage for the same operations. |

## Entry Points

- `POST /graphql` — the single GraphQL endpoint.
- `login`, `user`, and `users` operations in `user.graphql.http`.

## Key Flows

1. Run the `Login` request with the seeded credentials.
2. REST Client stores the response and resolves `@token` from `data.login.access_token`.
3. Run the user requests; `Authorization: Bearer {{token}}` sends the captured token.
4. Re-run `Login` whenever the token is revoked or expired.

## Critical Files

| File | Summary |
|---|---|
| `user.graphql.http` | Login, invalid-login, user-by-id, user-by-email, and users-list requests. |

## Technical Notes & Identified Debt

- The access token is a secret. It is returned in plain text and stored in `personal_access_tokens`; never commit a real token.
- To revoke a token, delete its row from `personal_access_tokens` (for example with `php artisan tinker`).
- The `user` and `users` queries are currently unguarded (R-017). The `Authorization` header is accepted but not enforced until a Sanctum guard is added to those fields.
- Update this file whenever `auth.graphql` or `user.graphql` changes.
