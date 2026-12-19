# Feature Specification: Authenticated Category Creation and SPA Session Authentication

**Feature Branch**: `002-authenticated-category-creation`

**Created**: `2026-12-19`

**Status**: Draft

**Input**: User description: "Protect the createCategory GraphQL mutation with authentication so only authenticated users can create categories. A React SPA must authenticate with a Sanctum session cookie, while non-browser clients may pass a bearer token. The resolver must identify the authenticated user from the session or token. Scope is limited to protecting the mutation and exposing the authenticated user id; category persistence and ownership wiring are out of scope."

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Reject unauthenticated category creation (Priority: P1)

An anonymous caller invokes `createCategory` without a session cookie or bearer token. The request is rejected before any category is created.

**Why this priority**: The mutation must not be usable without proving identity; this is the core security outcome.

**Independent Test**: Call `createCategory` with no credentials and assert a client-safe `UNAUTHENTICATED` error and zero persisted categories.

**Acceptance Scenarios**:

1. **Given** no session and no bearer token, **When** `createCategory` is called, **Then** the response contains an authentication error with code `UNAUTHENTICATED` and no category is created.
2. **Given** a malformed or expired bearer token, **When** `createCategory` is called, **Then** the request is rejected with `UNAUTHENTICATED` and no category is created.
3. **Given** a stateful SPA request with a missing or invalid CSRF token, **When** `createCategory` is called, **Then** the request is rejected by CSRF protection and no category is created.

---

### User Story 2 - SPA authenticates with a session cookie (Priority: P1)

A user signs in through the React SPA. The login mutation establishes a web session and the browser stores the session cookie. Subsequent `createCategory` calls carry the cookie, and the resolver identifies the user from that session.

**Why this priority**: The SPA is the primary client and must not depend on storing a bearer token in the browser.

**Independent Test**: Perform a stateful login, then call `createCategory` with the session cookie and assert success and that the authenticated user id equals the logged-in user.

**Acceptance Scenarios**:

1. **Given** a verified user and a stateful SPA request, **When** the user logs in, **Then** a web session is established, the session id is regenerated, and the session cookie is returned.
2. **Given** an established SPA session, **When** `createCategory` is called, **Then** the request succeeds and the resolver obtains the authenticated user id from the session.
3. **Given** an established SPA session, **When** `createCategory` is called with a client-supplied user id argument, **Then** that value is not trusted and identity comes only from the authenticated session.

---

### User Story 3 - Token clients authenticate with a bearer token (Priority: P2)

A non-browser client logs in, receives an access token, and calls `createCategory` with `Authorization: Bearer <token>`. The resolver identifies the token owner.

**Why this priority**: Existing token issuance must remain usable for CLI, mobile, and REST-client integrations.

**Independent Test**: Create a personal access token, call `createCategory` with the bearer header, and assert success and that the authenticated user matches the token owner.

**Acceptance Scenarios**:

1. **Given** a valid Sanctum personal access token, **When** `createCategory` is called with the bearer header, **Then** the request succeeds and the resolver obtains the token owner's user id.
2. **Given** a token belonging to another user, **When** `createCategory` is called, **Then** identity is resolved to that token owner and not to any client-supplied value.
3. **Given** no session and no bearer token, **When** `createCategory` is called, **Then** it is rejected as unauthenticated.

---

### User Story 4 - CSRF protection for stateful SPA requests (Priority: P2)

Because SPA authentication uses cookies, stateful GraphQL requests are protected against CSRF. The SPA first obtains a CSRF cookie and sends the matching token header with mutations.

**Why this priority**: Cookie-based authentication without CSRF protection would allow cross-site request forgery.

**Independent Test**: Send a stateful `createCategory` request from the configured SPA origin without a CSRF token and assert rejection; repeat with a valid token and assert success.

**Acceptance Scenarios**:

1. **Given** the SPA origin, **When** the client requests the CSRF cookie endpoint, **Then** a CSRF cookie is set and readable by the SPA.
2. **Given** a stateful SPA request with a valid CSRF token, **When** `createCategory` is called, **Then** the request passes CSRF validation and proceeds to authentication.
3. **Given** a stateful SPA request without a valid CSRF token, **When** `createCategory` is called, **Then** the request is rejected and no category is created.

---

### Edge Cases

- What happens when a session cookie is expired, invalid, or references a deleted user? The request is treated as unauthenticated and no category is created.
- What happens when a bearer token is expired, revoked, malformed, or belongs to another provider? The request is rejected with `UNAUTHENTICATED`.
- What happens when both a session cookie and a bearer token are present? Sanctum resolves the session-backed web user first; identity must never mix the two.
- What happens when a stateful request lacks an `Origin`/`Referer` matching a configured stateful domain? It is treated as non-stateful, the session is not started, and cookie-only authentication fails.
- What happens when the SPA is served from a cross-site domain while cookies are `SameSite=lax`? The cookie is not sent and the request is unauthenticated; deployment must use a supported same-site/shared-domain arrangement.
- What happens when the CORS preflight (`OPTIONS`) comes from the SPA origin with credentials? It must succeed with credentialed CORS headers for `graphql` and `sanctum/csrf-cookie`.
- What happens when the CSRF cookie is missing, expired, or does not match the header? The stateful mutation is rejected.
- What happens when the session store (Redis) is unavailable? The request fails without creating a category and without exposing internals.
- What happens when a client attempts to spoof another user through an input argument? Any client-supplied user identifier is ignored; identity comes only from the authenticated principal.
- What happens when an unverified user attempts to log in to establish a session? Login continues to reject unverified users.
- What happens when logout, token revocation, or token expiry is requested? These are out of scope for this specification.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: `createCategory` MUST require authentication through the Sanctum guard on the field itself; other fields remain unaffected.
- **FR-002**: Unauthenticated `createCategory` requests MUST fail with a client-safe error carrying `extensions.code = "UNAUTHENTICATED"` and MUST NOT create or modify any category data.
- **FR-003**: `createCategory` MUST NOT accept a user identifier as an input argument; user identity MUST be derived only from the authenticated principal.
- **FR-004**: The resolver MUST read the authenticated user from the GraphQL context and derive a non-empty user id for downstream use.
- **FR-005**: The GraphQL route MUST apply Sanctum's stateful middleware so that requests from configured SPA origins have a session started and CSRF validated.
- **FR-006**: Sanctum stateful domains MUST be configurable through environment-backed configuration and MUST include the React SPA origin.
- **FR-007**: CORS MUST allow credentialed requests from configured SPA origins and MUST cover the `graphql` and `sanctum/csrf-cookie` paths, allowing at least `Content-Type`, `Accept`, `X-Requested-With`, and `X-XSRF-TOKEN`.
- **FR-008**: The login mutation MUST establish an authenticated web session for stateful requests and MUST regenerate the session id on successful login.
- **FR-009**: The login mutation MUST continue to return an access token so token clients remain supported.
- **FR-010**: Bearer-token clients MUST authenticate `createCategory` through the `Authorization: Bearer` header.
- **FR-011**: The Sanctum guard MUST support both session-backed and token-backed authentication, resolving the session-backed user first when both are present.
- **FR-012**: Invalid, expired, malformed, or revoked credentials MUST be rejected with `UNAUTHENTICATED` and MUST NOT create a category.
- **FR-013**: Stateful `createCategory` requests MUST be subject to CSRF validation; missing or invalid CSRF tokens MUST be rejected.
- **FR-014**: The CSRF cookie endpoint MUST remain reachable so the SPA can obtain a token before mutating.
- **FR-015**: Session cookies MUST be `HttpOnly`, use the configured `SameSite` policy, and be `Secure` when served over HTTPS.
- **FR-016**: The authenticated principal MUST correspond to the user who owns the session or token; no cross-user resolution is permitted.
- **FR-017**: Raw session identifiers, bearer tokens, passwords, and CSRF secrets MUST NOT appear in API responses or logs.
- **FR-018**: Client-visible authentication failures MUST use stable `extensions.code` values consistent with existing error translation.
- **FR-019**: Any session-authentication adapter MUST live in Infrastructure and be bound to an Application port; Domain and Application layers MUST remain free of Laravel, Sanctum, Lighthouse, and HTTP dependencies.
- **FR-020**: Category persistence and ownership wiring are out of scope; this specification only protects the mutation and exposes the authenticated user id to the resolver.
- **FR-021**: Configuration and environment changes required for stateful domains, CORS, and session cookies MUST be documented for local and production deployment.
- **FR-022**: Logout, token revocation, token expiry, and rate limiting are out of scope for this specification.

### Key Entities *(include if feature involves data)*

- **User**: An existing account in `users`; the authenticated principal whose id is derived from the session or token.
- **Session**: The server-side web-guard session referenced by the browser cookie; established at login for stateful SPA requests.
- **Personal Access Token**: An existing Sanctum token issued by login and presented by non-browser clients as a bearer credential.
- **CSRF Token**: A token issued by the CSRF cookie endpoint and echoed by the SPA on stateful mutations.
- **Category**: An existing `categories` record with a required owner (`user_id`); persistence and ownership enforcement are not wired by this feature.
- **GraphQL Auth Context**: The Lighthouse context carrying the authenticated user into the resolver.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: 100% of `createCategory` calls without a valid session or token are rejected with `UNAUTHENTICATED`, and zero categories are created in those cases.
- **SC-002**: 100% of tested SPA flows that log in and then call `createCategory` succeed, and the resolved user id equals the logged-in user.
- **SC-003**: 100% of tested bearer-token flows succeed with a valid token, and 100% of invalid or expired tokens are rejected.
- **SC-004**: 100% of stateful `createCategory` requests without a valid CSRF token are rejected, while requests with a valid token succeed.
- **SC-005**: Credentialed CORS preflight requests from the configured SPA origin succeed for `graphql` and `sanctum/csrf-cookie`.
- **SC-006**: 0 raw passwords, session identifiers, bearer tokens, or CSRF secrets appear in tested API responses or logs.
- **SC-007**: Automated tests cover unauthenticated rejection, SPA session success, bearer-token success, CSRF enforcement, and the configured CORS/stateful behavior.

## Assumptions

- The SPA is a first-party client served from a configured Sanctum stateful domain.
- Laravel Sanctum and the `HasApiTokens` trait are already installed and used by the existing login flow.
- The existing login mutation remains the entry point; this feature adds session establishment for stateful requests while preserving token issuance.
- The `createCategory` mutation currently does not persist categories; wiring persistence and `user_id` ownership is a follow-up specification.
- Other GraphQL fields remain public; only `createCategory` is guarded.
- Redis remains the configured session store; a running Redis instance is available.
- `[NEEDS CLARIFICATION: the exact SPA origin(s) and whether the SPA is same-site or cross-site with the API]`
- `[NEEDS CLARIFICATION: whether the access token should remain in the login response or be removed for session-only clients]`
- `[NEEDS CLARIFICATION: the intended session lifetime and whether "remember me" behavior is required]`
- `[NEEDS CLARIFICATION: the desired client-visible error code/format for CSRF failures]`
- `[NEEDS CLARIFICATION: whether category persistence and ownership must ship with this feature or in a follow-up]`
- `[NEEDS CLARIFICATION: whether logout and token revocation are required in the near term]`
