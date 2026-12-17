# Feature Specification: Auth Account Lifecycle and Auth-Only GraphQL Schema

**Feature Branch**: `001-auth-account-lifecycle`

**Created**: 2026-12-17

**Status**: Approved

**Input**: User description: "register a new user on table users, return the created user only; users need to confirm email to activate login; users need to reset password by sending an email with a hash; remove schemas related to user, let just auth for now; registration confirmation and password reset emails should be sent using queued Jobs backed by the existing Redis queue configuration"

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Register a new account (Priority: P1)

An anonymous visitor creates an account by providing a name, email address, and password. The account is persisted in the `users` table with a hashed password and remains unverified until the email address is confirmed. The mutation returns the created user without issuing an access token.

**Why this priority**: Registration is the entry point for every authenticated user. Without a persisted account there is no one to verify or authenticate.

**Independent Test**: Can be fully tested by calling the `register` mutation with valid input and asserting that a `users` row is created, the password is hashed, `email_verified_at` is null, and the response contains the created user and no access token.

**Acceptance Scenarios**:

1. **Given** no account exists for `visitor@example.com`, **When** the visitor registers with name `Visitor`, email `Visitor@Example.com`, and a valid password, **Then** one user is created with normalized email `visitor@example.com`, a hashed password, `email_verified_at` set to null, and the response returns the created user without a password or access token.
2. **Given** an account already exists for `visitor@example.com`, **When** a visitor registers with `VISITOR@example.com`, **Then** no new account is created and a duplicate-email error is returned.
3. **Given** the visitor omits the name, email, or password, **When** they call `register`, **Then** validation fails and no user is created.

---

### User Story 2 - Confirm email to activate login (Priority: P1)

After registering, the visitor receives an email containing a single-use confirmation token. Confirming the email marks the account as verified and allows the user to log in with the existing `login` mutation. Users whose email is not verified cannot log in.

**Why this priority**: Unverified accounts must not be able to authenticate. Email confirmation completes the registration flow and activates account access.

**Independent Test**: Can be fully tested with a pre-created unverified user by asserting that login is rejected, confirming the email with a valid token sets `email_verified_at`, and login then returns an access token.

**Acceptance Scenarios**:

1. **Given** an unverified user with valid credentials, **When** the user calls `login`, **Then** no access token is returned and the response indicates that the email must be confirmed.
2. **Given** an unverified user and a valid, unexpired confirmation token, **When** the user confirms the email, **Then** `email_verified_at` is set, the token cannot be reused, and login with valid credentials succeeds.
3. **Given** an already verified user, **When** the user attempts to use a previously consumed confirmation token, **Then** the confirmation is rejected without changing the account.
4. **Given** a valid registration request, **When** the account is created, **Then** a confirmation email job is dispatched to the queue and the registration response returns without waiting for external email delivery to complete.

---

### User Story 3 - Reset a forgotten password (Priority: P1)

A user who forgot their password requests a reset by submitting their email address. If an account exists, the system sends an email containing a single-use reset token, stored as a hash. The user submits the token with a new password, and can then log in with the new password.

**Why this priority**: Users must be able to recover access to their accounts without administrator intervention.

**Independent Test**: Can be fully tested by requesting a reset for an existing verified user, extracting the emailed token, completing the reset with a new password, and asserting that the old password fails and the new password succeeds.

**Acceptance Scenarios**:

1. **Given** a verified user exists for `user@example.com`, **When** a reset is requested for that email, **Then** a reset email job is dispatched to the queue, only the token hash is persisted, and the queued job sends an email containing the raw token to the user.
2. **Given** an unknown email address, **When** a reset is requested, **Then** the response is the same generic success response and no reset email job is dispatched or email sent.
3. **Given** a valid reset token for the user's email, **When** the user submits the token with a new password, **Then** the stored password hash is updated, the token is consumed, the old password no longer works, and the new password works for login.
4. **Given** an expired, invalid, or previously used reset token, **When** the user submits it, **Then** the reset is rejected and the user's password is unchanged.

---

### User Story 4 - Expose an auth-only GraphQL schema (Priority: P2)

API consumers can use only authentication operations for now. The existing `user` and `users` read queries are removed from the GraphQL schema, while the `User` type remains available for auth responses.

**Why this priority**: User read endpoints are currently unauthenticated and should not remain exposed. Keeping only auth operations reduces public surface area while auth lifecycle work is completed.

**Independent Test**: Can be fully tested with GraphQL introspection or query assertions showing that `user` and `users` query fields are absent, auth mutations are present, and `User` remains usable in auth payloads.

**Acceptance Scenarios**:

1. **Given** the updated GraphQL schema, **When** a client queries `user` or `users`, **Then** the request fails with a GraphQL validation error because the fields do not exist.
2. **Given** the updated GraphQL schema and a verified user, **When** the user calls `login`, **Then** the response still includes the `User` type fields through the existing auth payload.
3. **Given** the updated GraphQL schema, **When** the registration, email confirmation, password reset, and login mutations are introspected, **Then** all auth lifecycle operations are present.

---

### Edge Cases

- What happens when registration receives an email with leading/trailing whitespace or uppercase characters? The email is trimmed, lowercased, and checked for duplicates case-insensitively.
- What happens when registration receives an invalid email format or a password that does not satisfy the application's minimum rules? Validation fails with field-level errors and no user is created.
- What happens when a confirmation token is malformed, unknown, expired, or already used? Confirmation fails without changing `email_verified_at` and without revealing whether the token ever existed.
- What happens when an unverified user supplies a wrong password? Login fails with the existing invalid-credentials behavior rather than revealing account verification state to an unauthenticated caller.
- What happens when an already verified user confirms their email again? The request is rejected without changing the account.
- What happens when the confirmation or reset email cannot be delivered? The queued job fails and is retried according to queue configuration, the failure is reported to application logging without exposing internal details to the client, and the account state remains valid.
- What happens when a queued email job is retried after a transient mail failure? Retries must be safe and must not create conflicting active tokens or expose raw tokens in logs or failed-job records.
- What happens when Redis is unavailable or no queue worker is running? The request must not expose internal queue errors to the client; failed dispatch or job execution must be logged, and pending email work must be processed when the queue and worker are available.
- What happens when a password reset is requested multiple times for the same email? Each request is handled safely; only valid, unexpired, unconsumed tokens may be used, and unknown emails always produce the same response as known emails.
- What happens when a reset token is submitted for a different email or with a new password that violates password rules? The request is rejected and neither the token nor the password is changed.
- What happens when a client requests the removed `user` or `users` queries? GraphQL rejects the query at validation time; no user data is returned.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: System MUST provide a `register` mutation that accepts `name`, `email`, and `password` only.
- **FR-002**: System MUST validate registration input, normalize email addresses by trimming and lowercasing, reject duplicate emails case-insensitively, hash the password, and persist the user in the `users` table with `email_verified_at` unset.
- **FR-003**: The registration response MUST return the created user's public fields only and MUST NOT include the password or issue an access token.
- **FR-004**: System MUST dispatch a queued job after successful registration to send a confirmation email containing a random, single-use email confirmation token whose persistent storage is a hash, not the raw token; the registration request MUST NOT wait for external email delivery to complete.
- **FR-005**: System MUST provide an email confirmation mutation that accepts a token, validates it as known, unexpired, unused, and associated with an unverified user, and then sets the user's `email_verified_at`.
- **FR-006**: System MUST reject email confirmation attempts for unknown, expired, already-used, or already-verified tokens without changing the account.
- **FR-007**: System MUST reject login attempts for users whose `email_verified_at` is unset, issuing no access token and returning a client-visible error indicating that email confirmation is required.
- **FR-008**: System MUST preserve existing login behavior for verified users, returning an access token and the user through the existing auth payload.
- **FR-009**: System MUST provide a password reset request operation that accepts an email address and returns the same generic response whether or not an account exists, dispatching a queued reset email job only for existing accounts and not waiting for external email delivery to complete.
- **FR-010**: Password reset emails MUST contain a random, single-use token stored only as a hash; the token MUST expire and MUST be associated with the requested email address.
- **FR-011**: System MUST provide a password reset completion operation that accepts the email, token, and new password, verifies the token belongs to that email and is valid and unconsumed, updates the password with a fresh hash, and consumes the token.
- **FR-012**: Password reset completion MUST reject invalid, expired, reused, or mismatched tokens without changing the password, and a successful reset MUST make the old password fail and the new password succeed for login.
- **FR-013**: System MUST never return raw passwords or raw confirmation/reset tokens in API responses or logs, and MUST never persist raw confirmation/reset tokens.
- **FR-014**: GraphQL schema MUST remove the `user` and `users` query fields and their dedicated query resolver/use-case surface while retaining the `User` type needed by auth responses.
- **FR-015**: GraphQL API MUST expose only auth operations for user access in this scope: registration, email confirmation, password reset request/completion, and login.
- **FR-016**: System MUST process confirmation and password reset emails through queued Jobs using the configured Laravel queue connection, where Redis is the non-test default configured in `.env.example`; runtime environments MUST have a queue worker running to process these jobs.
- **FR-017**: Queued auth email Jobs MUST be retry-safe and MUST NOT place raw confirmation or reset tokens in persisted queue payloads, failed-job storage, or logs.

### Key Entities *(include if feature involves data)*

- **User**: An account stored in the `users` table with a name, unique normalized email, hashed password, optional `email_verified_at` timestamp, and timestamps. A user must be verified to log in.
- **Email Verification Token**: A single-use secret associated with a user's email address, stored as a hash with an expiration time and consumed state; it establishes that the user controls the email address.
- **Password Reset Token**: A single-use secret associated with an email address, stored as a hash with an expiration time and consumed state; it authorizes setting a new password.
- **Access Token**: The existing Sanctum personal access token issued by `login` for verified users; not issued during registration or password reset.
- **Auth Email Job**: Asynchronous queued work that sends a confirmation or password reset email; it must be retry-safe and must not persist raw tokens in queue or failed-job payloads.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: 100% of valid registration requests create exactly one user in `users` with a hashed password and null `email_verified_at`, return the created user without an access token, and never return the password; duplicate-email registration attempts create zero users.
- **SC-002**: 100% of login attempts by unverified users are rejected without issuing an access token, and after successful email confirmation 100% of login attempts with valid credentials succeed.
- **SC-003**: 100% of invalid, expired, already-used, or mismatched confirmation and reset tokens are rejected without changing account state.
- **SC-004**: A password reset request produces indistinguishable external responses for existing and unknown emails, and 100% of successful resets allow login only with the new password and reject the old password.
- **SC-005**: GraphQL introspection and queries show zero exposed `user` or `users` query fields, while all auth lifecycle operations remain available and `User` remains present for auth payloads.
- **SC-006**: 100% of tested responses and logs contain no raw password or raw confirmation/reset token, and persisted token records contain hashes only.
- **SC-007**: 100% of successful registrations and existing-account password reset requests dispatch queued email Jobs instead of sending email synchronously; unknown-email reset requests dispatch zero Jobs, and running queue workers deliver 100% of dispatched auth emails.

## Assumptions

- Registration requires only `name`, `email`, and `password`; password confirmation is not required.
- Registration returns the created user only and does not automatically authenticate the user.
- Email verification is mandatory for login, including accounts created through this flow; existing verified accounts and the seeded verified account remain able to log in.
- Confirmation tokens are assumed to expire after 24 hours and password reset tokens after 1 hour, configurable through application settings; [NEEDS CLARIFICATION: confirm exact expiry durations if different values are required].
- Email delivery uses queued Laravel Jobs and the application's Laravel mail configuration; local development may use the log mailer, while production requires a configured mail transport and a running queue worker.
- The system already defines a Redis service in `docker-compose.yml` and selects `QUEUE_CONNECTION=redis` (with `REDIS_CLIENT=phpredis`) in `.env.example`; however, no application Jobs, listeners, or queue workers exist yet. This feature introduces the auth email Jobs and depends on a running queue worker in local and production runtimes.
- The test environment in `phpunit.xml` currently selects the `sync` queue; automated tests should assert queued Job dispatch (for example with queue fakes) without requiring a live Redis worker.
- Existing `password_reset_tokens` storage may be reused or extended, and a verification token storage mechanism will be added as an implementation detail.
- The `User` GraphQL type remains because auth responses still return user data; only the user read queries are removed.
- Resend-confirmation and change-email flows are [NEEDS CLARIFICATION: not specified whether they belong in this iteration or a follow-up spec].
- Rate limiting, CAPTCHA, social login, multi-factor authentication, logout, account deletion, and role management are out of scope for this specification.
