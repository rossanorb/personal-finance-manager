# System Purpose — Personal Finance Manager

**Status:** Draft v0.3
**Last updated:** 2026-12-06
**Document type:** Product and domain specification
**Documentation pattern:** `draft-zero.txt` (system analysis and standardized documentation)
**Source brief:** `draf-zero-new-project.txt` (immutable)
**Related documents:** `System_Architecture.md`, `Open_Questions.md`, `README.md`, module `README.md` files

---

## 0. How to read this document

- `MUST`, `MUST NOT`, `SHOULD`, and `MAY` are used in the normative sense.
- Requirements use the identifiers defined in `README.md`: `CAP-###`, `FR-###`, `AC-###.#`, `BR-###`, `NFR-###`, `A-###`, and `Q-###`.
- Any behavior not explicitly stated in the source brief is marked `[Assumption - Confirm]` and registered in `Open_Questions.md`.
- Acceptance criteria are deterministic: given the same inputs, database state, and clock, the same result is required.
- "Today" means the current calendar date in `APP_TIMEZONE`, unless stated otherwise.
- The repository is in the specification phase. The capabilities described here are planned; they are not implemented unless explicitly stated.

---

## 1. Core Purpose

The Personal Finance Manager helps an individual record income, expenses, and investments, classify every movement with a category, understand where money went in a period, and anticipate future expenses created by installment purchases.

The system is successful when a user can answer three questions without a spreadsheet:

1. "Where did my money go in this period?"
2. "What is my income, expense, investment, and net result for this period?"
3. "What installments will I owe in the coming months?"

The product is a personal record-keeping and reporting tool. It is not an accounting system, a bank, a tax engine, or an investment portfolio manager. `[Assumption - Confirm]` (A-005, A-007)

The project is delivered through a Spec-Driven Development workflow: requirements are written and reviewed before code, and implementation follows accepted, testable specifications.

---

## 2. Problems Solved

| Problem | How the system addresses it |
|---|---|
| Spending is spread across spreadsheets and notes. | A single ledger of income, expense, and investment transactions owned by the user. |
| Users cannot see how much they spend per category. | Category-based reports with totals and percentages for a chosen period. |
| Users forget future installment obligations. | Installment plans generate dated installments and a future-spending projection grouped by month and category. |
| Users cannot compare income against outflows. | A period summary with income, expense, investment, and net totals. |
| Financial history is easily lost or silently changed. | Ownership enforcement, deterministic rules, and deletion restrictions for referenced categories and installment transactions. |

---

## 3. Key Business Flows

### F-01 — Register and authenticate

1. Anonymous visitor submits name, email, and password.
2. System validates the input, normalizes the email, and checks uniqueness.
3. System hashes the password and creates the user.
4. System establishes an authenticated session.
5. User can query `me` and access only their own data.

**State transition:** `anonymous -> registered and authenticated`.

### F-02 — Record a transaction

1. Authenticated user selects a category of kind `INCOME`, `EXPENSE`, or `INVESTMENT`.
2. User submits kind, category, positive amount, and a business date up to today.
3. System verifies ownership and that the category kind matches the transaction kind.
4. System stores the transaction.
5. The transaction becomes visible in lists and in reports for periods that include its business date.

**State transition:** `no record -> realized transaction`.

### F-03 — Create an installment plan

1. Authenticated user selects an `EXPENSE` category and submits description, total amount, installment count, and first due date.
2. System validates the amount, count, date range, and category ownership.
3. System computes installment amounts and due dates deterministically.
4. In one database transaction, system creates the plan and all installment transactions.
5. Installments with due date up to today are realized; installments after today are future and feed the projection.

**State transition:** `no plan -> ACTIVE plan with N installments`.

### F-04 — View a report

1. Authenticated user supplies an inclusive period ending on or before today.
2. System validates the period and its maximum length.
3. System aggregates the user's realized transactions by kind, category, and month as requested.
4. System returns totals, percentages, and counts with decimal-string amounts.

**State transition:** none; read-only.

### F-05 — View the future-spending projection

1. Authenticated user supplies an inclusive period with an end date after today.
2. System validates the period and its maximum length.
3. System selects the user's installment transactions with due date after today and within the period.
4. System groups totals by month and category.
5. System returns the projection with deterministic ordering.

**State transition:** none; read-only.

### F-06 — Cancel an installment plan

1. Authenticated user selects an active plan with at least one future installment.
2. System deletes the future installments and marks the plan `CANCELLED` in one database transaction.
3. Past and same-day installments remain in history and reports.
4. The plan is no longer included in future projections.

**State transition:** `ACTIVE -> CANCELLED`; future installments `existing -> deleted`; past installments unchanged.

### 3.1 Flow-to-capability mapping

| Flow | Capabilities | Primary functional requirements |
|---|---|---|
| F-01 Register and authenticate | CAP-01 | FR-001 to FR-004 |
| F-02 Record a transaction | CAP-02, CAP-03 | FR-006, FR-010 |
| F-03 Create an installment plan | CAP-02, CAP-03, CAP-04 | FR-010, FR-015 |
| F-04 View a report | CAP-05 | FR-019 to FR-021 |
| F-05 View the future-spending projection | CAP-06 | FR-018 |
| F-06 Cancel an installment plan | CAP-04 | FR-017 |

---

## 4. Actors & Stakeholders

| Actor | Description | Capabilities |
|---|---|---|
| Anonymous visitor | A person without an authenticated session. | Register and log in. `[Assumption - Confirm]` (A-002) |
| Registered user | The only authenticated role. Owns all of their categories, transactions, installment plans, and reports. | All product capabilities in section 5. |
| Operator or developer | Builds, deploys, and maintains the system. | Not a product role; no in-application privileges. |
| Automated jobs | Future queue workers or schedulers. | None in the MVP. `[Assumption - Confirm]` (A-041) |
| Documentation consumer | Human contributor or AI coding agent implementing from the SDD. | Reads the specification; no runtime privileges. |

There is no administrator, moderator, or support role. Every registered user has exactly the same product permissions, limited to their own data.

---

## 5. Core Capabilities

### 5.1 Capability map

| ID | Capability | Description | MVP | Current implementation status |
|---|---|---|---|---|
| CAP-01 | Account access | Register, log in, log out, and identify the current user. | Yes | Not implemented. |
| CAP-02 | Category management | Create, list, read, update, and delete user-owned categories. | Yes | Not implemented. |
| CAP-03 | Transaction management | Record, list, read, update, and delete income, expense, and investment transactions. | Yes | Not implemented. |
| CAP-04 | Installment planning | Create and cancel installment plans and inspect their installments. | Yes | Not implemented. |
| CAP-05 | Reporting | Summarize income, expense, investment, and net totals by period, category, and month. | Yes | Not implemented. |
| CAP-06 | Future projection | Show future spending from installment due dates, grouped by month and category. | Yes | Not implemented. |

### 5.2 Scope

#### In scope for the MVP

| Capability | Included | Notes |
|---|---|---|
| Account registration, login, logout, and current-user query | Yes | Transport pending Q-001. |
| User-owned categories with kind `INCOME`, `EXPENSE`, or `INVESTMENT` | Yes | Kind-specific categories. `[Assumption - Confirm]` (A-004) |
| Income, expense, and investment transactions | Yes | Positive amounts; kind determines direction. `[Assumption - Confirm]` (A-005, A-006) |
| Installment plans and future-spending projection | Yes | Expense-only, equal monthly installments. `[Assumption - Confirm]` (A-009 to A-014) |
| Period summary, category breakdown, and monthly trend reports | Yes | Realized transactions only. `[Assumption - Confirm]` (A-020) |
| GraphQL API through Lighthouse | Yes | Single `/graphql` endpoint. `[Assumption - Confirm]` (A-034) |
| Docker-based local runtime | Yes | Compose stack with app, Nginx, MySQL 5.7, and Redis. |
| Automated tests and code formatting | Yes | PHPUnit and Pint. |
| Clean Architecture layer organization | Yes | Mandated by the source brief; see `System_Architecture.md`. |

#### Out of scope for the MVP

| Item | Reason | Assumption |
|---|---|---|
| Bank integrations or Open Finance | Not requested in the source brief. | A-001 |
| Multi-currency and exchange rates | Not requested. | A-003 |
| Shared, household, or team finances | All users are equal, but sharing is not specified. | A-023 |
| Roles, administrators, and permissions | The source brief explicitly states that all users are equal. | BR-001 |
| Accounts, wallets, and transfers | Not requested. | A-007 |
| Recurring transactions | Not requested. | A-008 |
| Budgets, goals, and tags | Not requested. | A-008 |
| Receipt and file attachments | Not requested. | A-008 |
| Soft deletes and audit history | Not requested. | A-017 |
| Account deletion and data export | Not requested. | A-022 |
| First-party web or mobile UI | The target stack is backend-only. | A-001 |
| Password reset and MFA | Not requested; pending account-lifecycle decision. Email verification is not enforced in the MVP. | A-002, Q-002 |
| Tax, accounting, and portfolio valuation | Out of the product purpose. | A-005 |

---

## 6. Product Vision

### 6.1 Vision statement

The product evolves from a reliable personal ledger and reporting API into a personal-finance platform. The MVP establishes trustworthy recording, categorization, installment generation, and reporting. Later phases add convenience, integrations, and deeper financial insight without weakening the ownership and determinism rules.

### 6.2 Roadmap

| Phase | Scope | Status |
|---|---|---|
| Phase 1 — MVP | Authentication, categories, income/expense/investment transactions, installment plans, period reports, future-spending projection, Docker runtime. | Current specification |
| Phase 2 — Personal finance depth | Accounts/wallets, transfers, recurring transactions, budgets, goals, tags, attachments, CSV/JSON export, first-party web UI. `[Assumption - Confirm]` (A-001, A-007, A-008) | Future |
| Phase 3 — Advanced | Bank/Open Finance integrations, multi-currency, shared household finances, investment holdings and returns, forecasting, mobile client. `[Assumption - Confirm]` (A-003, A-005, A-023) | Future |

The roadmap is directional. No Phase 2 or Phase 3 item is part of the current acceptance criteria.

### 6.3 Product principles

1. **Ownership first.** Users only see and change their own data.
2. **Deterministic money.** Amounts are exact, positive, two-decimal values; no floating point.
3. **Explainable reports.** Every total is reproducible from stored transactions and documented rules.
4. **No silent history loss.** Referenced categories and generated installments are protected.
5. **API contract stability.** GraphQL is the only domain API; breaking changes require a deprecation plan.
6. **Spec before code.** Implementation starts only from an accepted feature spec.

---

## 7. Operational Context

### 7.1 Runtime environment

- The backend runs on PHP 8.4 inside Docker.
- Laravel 13 runs under Laravel Octane with Swoole, behind Nginx.
- MySQL 5.7 stores relational data.
- Redis stores sessions, cache, and queued jobs.
- Docker Compose is the supported local and MVP deployment model: `app`, `nginx`, `mysql`, and `redis` services.
- The GraphQL endpoint is `/graphql`; `/graphiql` is a development explorer; `/up` is the health endpoint.

### 7.2 Integration surface

| Integration | Direction | Status |
|---|---|---|
| GraphQL clients | Inbound HTTP API. | Configured; User read queries exist; no domain mutations. |
| MySQL | Outbound persistence. | Configured. |
| Redis | Outbound sessions, cache, queue. | Configured; no worker. |
| Email | Not used in the MVP. | Mail is configured with the `log` driver. |
| External finance or bank APIs | Not integrated. | Out of scope. |
| Object storage / filesystems | Local disk only. | No attachments in the MVP. |

### 7.3 Operational constraints

- MySQL 5.7 is end-of-life and ignores `CHECK` constraints; invariants must be enforced in Application or Domain code.
- Redis has no persistence volume; sessions, cache, and queue data are lost on restart.
- No queue worker or scheduler exists; domain operations must be synchronous.
- No CI pipeline exists; tests and formatting are run manually.
- No TLS, authentication, persistence, or backups are configured for production.
- The Docker entrypoint installs dependencies, generates a key, runs migrations, and starts Octane with `--watch`; this is development convenience, not a production procedure.
- `APP_TIMEZONE` is not configured; the business-day boundary is unresolved (Q-003).
- `.env.example` contains development credentials and an `APP_KEY`; these must be replaced before shared deployment.
- The GraphQL scaffold queries expose email addresses without authentication and must be guarded or removed.

### 7.4 Data sensitivity and privacy

The system stores personal financial records. Passwords, session identifiers, and full financial payloads MUST NOT be written to logs. Access is limited to the owning user. Production responses must not expose stack traces or internal details.

---

## 8. Domain Glossary

| Term | Definition |
|---|---|
| **User** | An individual account owner identified by a unique email address. |
| **Category** | A user-owned classification with a kind: `INCOME`, `EXPENSE`, or `INVESTMENT`. |
| **Kind** | The semantic type of a category or transaction: income, expense, or investment. |
| **Transaction** | A single financial movement. It has a positive amount, a business date, a category, and a kind. It is not a database transaction. |
| **Income** | Money received. A transaction of kind `INCOME`. |
| **Expense** | Money spent. A transaction of kind `EXPENSE`. |
| **Investment** | Money allocated to an investment. A transaction of kind `INVESTMENT`, tracked as an outflow only. `[Assumption - Confirm]` (A-005) |
| **Business date** | The calendar date used for reporting and projection. For regular transactions it is the date the movement occurred; for installments it is the due date. |
| **Installment plan** | A purchase split into 2 to 120 equal monthly installments. `[Assumption - Confirm]` (A-009) |
| **Installment** | A generated transaction belonging to an installment plan, with an installment number and a due date. |
| **Realized transaction** | A transaction whose business date is today or earlier. |
| **Future installment** | An installment whose due date is after today. |
| **Period** | An inclusive range of business dates: `[start_date, end_date]`. |
| **Report** | A computed aggregation of realized transactions for a period. |
| **Future-spending projection** | A computed aggregation of future installments for a period, grouped by month and category. |
| **Net balance** | `income - expense - investment` for a period. `[Assumption - Confirm]` (A-019) |
| **Amount** | A positive decimal value with exactly two fraction digits, stored as `DECIMAL(15,2)`. `[Assumption - Confirm]` (A-031) |

---

## 9. Conceptual Domain Model

The model below is provisional and is the basis for the first migrations. It is not yet implemented.

```mermaid
erDiagram
    USER ||--o{ CATEGORY : owns
    USER ||--o{ TRANSACTION : owns
    USER ||--o{ INSTALLMENT_PLAN : owns
    CATEGORY ||--o{ TRANSACTION : classifies
    CATEGORY ||--o{ INSTALLMENT_PLAN : classifies
    INSTALLMENT_PLAN ||--o{ TRANSACTION : generates
```

### 9.1 Entity definitions

| Entity | Fields | Constraints |
|---|---|---|
| **User** | `id`, `name`, `email`, `password_hash`, `email_verified_at` (nullable), `created_at`, `updated_at` | Email unique case-insensitively; password hashed; no roles. |
| **Category** | `id`, `user_id`, `name`, `kind`, `created_at`, `updated_at` | `user_id` required; name 1-80; kind enum; unique (`user_id`, `kind`, lower(name)); kind immutable once referenced. |
| **InstallmentPlan** | `id`, `user_id`, `category_id`, `description`, `total_amount`, `installments_count`, `first_due_date`, `status`, `created_at`, `updated_at` | Category must be `EXPENSE` and owned by the user; total > 0; count 2-120; status `ACTIVE` or `CANCELLED`; total at least count cents. |
| **Transaction** | `id`, `user_id`, `category_id`, `installment_plan_id` (nullable), `installment_number` (nullable), `kind`, `amount`, `occurred_on`, `description` (nullable), `notes` (nullable), `created_at`, `updated_at` | Category owned by user and kind matches; amount > 0 with two decimals; business date range; installment fields set together; unique (`installment_plan_id`, `installment_number`). |

### 9.2 Enumerations

| Enum | Values |
|---|---|
| `Kind` | `INCOME`, `EXPENSE`, `INVESTMENT` |
| `InstallmentPlanStatus` | `ACTIVE`, `CANCELLED`, plus derived `COMPLETED` |

### 9.3 Model invariants

1. A transaction's `user_id` MUST equal its category's `user_id`.
2. A transaction's `user_id` MUST equal its installment plan's `user_id` when `installment_plan_id` is present.
3. A transaction's `category_id` MUST equal its installment plan's `category_id` when `installment_plan_id` is present.
4. `installment_plan_id` and `installment_number` MUST be either both null or both non-null.
5. An installment plan's generated transactions MUST have kind `EXPENSE`.
6. A category referenced by any transaction or plan MUST NOT be deleted.
7. A category kind MUST NOT change while referenced.
8. Amounts are always positive; direction is expressed by `kind`.
9. `occurred_on` is a calendar date; timestamps are UTC.
10. No record is visible to a user other than its owner.

### 9.4 Derived report shapes

These are computed, not stored:

| Shape | Fields |
|---|---|
| `PeriodSummary` | `start_date`, `end_date`, `income_total`, `expense_total`, `investment_total`, `net_total`, `transaction_count` |
| `CategoryTotal` | `category_id`, `category_name`, `kind`, `total`, `percentage` |
| `MonthlyTotal` | `month`, `income_total`, `expense_total`, `investment_total`, `net_total` |
| `FutureSpendingReport` | `start_date`, `end_date`, `total`, `months[]`, `categories[]` |
| `FutureSpendingMonth` | `month`, `total`, `installments_count` |
| `FutureSpendingCategory` | `category_id`, `category_name`, `total` |

### 9.5 Domain model placement

In the target Clean Architecture pattern:

- Domain entities and value objects live under `app/Domain/<Module>/Model/`.
- Repository interfaces live under `app/Domain/<Module>/Repository/`.
- Use cases and DTOs live under `app/Application/<Module>/`.
- Eloquent models and repository implementations live under `app/Infrastructure/Database/Eloquent/`.

The User read slice implements these directories. The remaining domain modules do not exist yet. See `System_Architecture.md` §2 and §8.1 (R-025).

---

## 10. Functional Requirements

### FR-001 — Register an account

**Status:** Draft · **Priority:** Must

**Statement:** An anonymous visitor MUST be able to create a user account with a name, email address, and password. On success, the user MUST be authenticated for the current session.

**Rules:**
- Name is required and MUST be 1 to 120 characters. `[Assumption - Confirm]` (A-032)
- Email is required, MUST be a valid email address, MUST be normalized to lowercase, and MUST be unique case-insensitively. `[Assumption - Confirm]` (A-028)
- Password MUST be 8 to 72 bytes and MUST match `password_confirmation`. `[Assumption - Confirm]` (A-027)
- The password MUST be hashed with bcrypt cost 12 and MUST never be returned or logged. `[Assumption - Confirm]` (A-027)
- Registration is public. `[Assumption - Confirm]` (A-002)
- Email verification is not required in the MVP. `[Assumption - Confirm]` (A-002)

**Acceptance criteria:**
- `AC-001.1` Given valid, unique input, when `register` is called, then a user is created, the response contains the user without the password, and the session is authenticated.
- `AC-001.2` Given an existing email with different casing, when `register` is called, then the request fails with `EMAIL_TAKEN` and no user is created.
- `AC-001.3` Given an invalid email, a password shorter than 8 bytes, or a mismatched confirmation, when `register` is called, then the request fails with `VALIDATION_ERROR` and no user is created.
- `AC-001.4` Given more than 5 registration attempts in one minute from the same email and IP, when `register` is called, then the request fails with `RATE_LIMITED`.

**Assumptions:** A-002, A-026, A-027, A-028, A-032, A-035
**Questions:** Q-001, Q-002

---

### FR-002 — Log in

**Status:** Draft · **Priority:** Must

**Statement:** A registered user MUST be able to authenticate with their email and password.

**Rules:**
- The email is normalized to lowercase before lookup.
- Invalid credentials MUST return the generic error `INVALID_CREDENTIALS`, whether the email exists or not.
- Successful login MUST establish an authenticated session.
- Login attempts are rate-limited. `[Assumption - Confirm]` (A-035)

**Acceptance criteria:**
- `AC-002.1` Given valid credentials, when `login` is called, then the response contains the user and the session is authenticated.
- `AC-002.2` Given a wrong password or unknown email, when `login` is called, then the request fails with `INVALID_CREDENTIALS`.
- `AC-002.3` Given more than 5 failed attempts in one minute for the same email and IP, when `login` is called, then the request fails with `RATE_LIMITED`.
- `AC-002.4` Given a successful login, when the session cookie is inspected, then it MUST be HTTP-only and MUST NOT contain the password or financial data.

**Assumptions:** A-026, A-035
**Questions:** Q-001, Q-002

---

### FR-003 — Log out

**Status:** Draft · **Priority:** Must

**Statement:** An authenticated user MUST be able to terminate the current session.

**Rules:**
- Logout invalidates only the current session; it does not terminate other sessions.
- Logout is idempotent from the client's perspective: after a successful logout, the session is unauthenticated.

**Acceptance criteria:**
- `AC-003.1` Given an authenticated user, when `logout` is called, then it returns `true` and the current session is invalidated.
- `AC-003.2` Given the session invalidated by `AC-003.1`, when `me` is queried, then the request fails with `UNAUTHENTICATED`.
- `AC-003.3` Given an unauthenticated request, when `logout` is called, then the request fails with `UNAUTHENTICATED`.

**Assumptions:** A-026
**Questions:** Q-001

---

### FR-004 — Query the current user

**Status:** Draft · **Priority:** Must

**Statement:** An authenticated user MUST be able to retrieve their own user record through the `me` query.

**Rules:**
- `me` returns only the authenticated user.
- The response MUST NOT expose the password hash, remember token, or other secrets.

**Acceptance criteria:**
- `AC-004.1` Given an authenticated user, when `me` is queried, then the response contains that user's `id`, `name`, and `email`.
- `AC-004.2` Given an unauthenticated request, when `me` is queried, then the request fails with `UNAUTHENTICATED`.

**Assumptions:** A-026
**Questions:** Q-001

---

### FR-005 — Enforce user ownership

**Status:** Draft · **Priority:** Must

**Statement:** Every user-scoped query and mutation MUST operate only on records owned by the authenticated user.

**Rules:**
- The client MUST NOT supply `user_id` in any input type.
- A request for another user's record by identifier MUST fail with `NOT_FOUND`, not `FORBIDDEN`, to avoid confirming the record's existence. `[Assumption - Confirm]` (A-044)
- List queries MUST exclude records owned by other users.
- Mutations MUST verify ownership before changing any record.

**Acceptance criteria:**
- `AC-005.1` Given users A and B, and a category owned by B, when A queries that category by ID, then the request fails with `NOT_FOUND`.
- `AC-005.2` Given users A and B, when A lists categories, transactions, or plans, then no record owned by B is returned.
- `AC-005.3` Given users A and B, and a transaction owned by B, when A attempts to update or delete it, then the request fails with `NOT_FOUND` and B's transaction is unchanged.
- `AC-005.4` Given an input containing `user_id`, when the operation is executed, then GraphQL validation rejects the unknown field.

**Assumptions:** A-023, A-034, A-042, A-044
**Questions:** Q-001, Q-017

---

### FR-006 — Create a category

**Status:** Draft · **Priority:** Must

**Statement:** An authenticated user MUST be able to create a category with a name and a kind.

**Rules:**
- `name` is required, trimmed, and MUST be 1 to 80 characters. `[Assumption - Confirm]` (A-032)
- `kind` is required and MUST be one of `INCOME`, `EXPENSE`, or `INVESTMENT`.
- `name` MUST be unique per user and kind, case-insensitively. The same name MAY exist under different kinds. `[Assumption - Confirm]` (A-004)
- The category MUST belong to the authenticated user.

**Acceptance criteria:**
- `AC-006.1` Given valid input, when `createCategory` is called, then the category is created and returned with its `id`, `name`, and `kind`.
- `AC-006.2` Given an existing category with the same name and kind but different casing, when `createCategory` is called, then the request fails with `CATEGORY_EXISTS`.
- `AC-006.3` Given the same name under a different kind, when `createCategory` is called, then the category is created.
- `AC-006.4` Given a missing or invalid kind, when `createCategory` is called, then the request fails with `VALIDATION_ERROR`.
- `AC-006.5` Given an unauthenticated request, when `createCategory` is called, then the request fails with `UNAUTHENTICATED`.

**Assumptions:** A-004, A-032
**Questions:** Q-004

---

### FR-007 — List and read categories

**Status:** Draft · **Priority:** Must

**Statement:** An authenticated user MUST be able to list their categories and read a single category by ID.

**Rules:**
- Lists contain only the authenticated user's categories.
- An optional `kind` filter narrows the result.
- Ordering is `name` ascending, then `id` ascending.
- Pagination is offset-based with a default of 25 and a maximum of 100. `[Assumption - Confirm]` (A-029)
- Reading another user's category by ID fails with `NOT_FOUND`.

**Acceptance criteria:**
- `AC-007.1` Given three categories, when `categories` is queried without filters, then all three are returned in name order.
- `AC-007.2` Given categories of different kinds, when `categories` is queried with `kind: EXPENSE`, then only expense categories are returned.
- `AC-007.3` Given a page size greater than 100, when `categories` is queried, then the effective page size is 100.
- `AC-007.4` Given a category owned by another user, when `category(id:)` is queried, then the request fails with `NOT_FOUND`.

**Assumptions:** A-004, A-029
**Questions:** Q-004

---

### FR-008 — Update a category

**Status:** Draft · **Priority:** Must

**Statement:** An authenticated user MUST be able to rename their category and, while it is unused, change its kind.

**Rules:**
- The new name MUST satisfy the same rules as FR-006.
- The kind MAY change only while the category is referenced by no transaction and no installment plan. Once referenced, a kind change fails with `CATEGORY_KIND_IMMUTABLE`. `[Assumption - Confirm]` (A-016)
- Updating another user's category fails with `NOT_FOUND`.

**Acceptance criteria:**
- `AC-008.1` Given an unused category, when `updateCategory` changes its kind, then the change succeeds.
- `AC-008.2` Given a category referenced by a transaction, when `updateCategory` changes its kind, then the request fails with `CATEGORY_KIND_IMMUTABLE` and the category is unchanged.
- `AC-008.3` Given a rename that conflicts with another category of the same kind, when `updateCategory` is called, then the request fails with `CATEGORY_EXISTS`.
- `AC-008.4` Given another user's category, when `updateCategory` is called, then the request fails with `NOT_FOUND`.

**Assumptions:** A-004, A-016
**Questions:** Q-004, Q-019

---

### FR-009 — Delete a category

**Status:** Draft · **Priority:** Must

**Statement:** An authenticated user MUST be able to delete a category only while it is unreferenced.

**Rules:**
- A category referenced by any transaction or installment plan MUST NOT be deleted; the request fails with `CATEGORY_IN_USE`. `[Assumption - Confirm]` (A-016)
- Deletion is a hard delete. `[Assumption - Confirm]` (A-017)
- There is no cascade and no automatic reassignment.
- Deleting another user's category fails with `NOT_FOUND`.

**Acceptance criteria:**
- `AC-009.1` Given an unreferenced category, when `deleteCategory` is called, then the category is permanently removed.
- `AC-009.2` Given a category referenced by a transaction, when `deleteCategory` is called, then the request fails with `CATEGORY_IN_USE` and the category and transaction remain.
- `AC-009.3` Given a category referenced only by an installment plan, when `deleteCategory` is called, then the request fails with `CATEGORY_IN_USE`.
- `AC-009.4` Given another user's category, when `deleteCategory` is called, then the request fails with `NOT_FOUND`.

**Assumptions:** A-016, A-017
**Questions:** Q-019

---

### FR-010 — Create a transaction

**Status:** Draft · **Priority:** Must

**Statement:** An authenticated user MUST be able to record an income, expense, or investment transaction.

**Rules:**
- `kind` is required and MUST be `INCOME`, `EXPENSE`, or `INVESTMENT`.
- `category_id` is required and MUST reference a category owned by the user.
- The category's kind MUST equal the transaction kind; otherwise the request fails with `CATEGORY_KIND_MISMATCH`.
- `amount` is required, greater than zero, has exactly two fraction digits, and is at most 999,999,999,999.99. `[Assumption - Confirm]` (A-031)
- `occurred_on` is required and MUST be between 1900-01-01 and today, inclusive. Future regular transactions are not allowed. `[Assumption - Confirm]` (A-015, A-025)
- `description` is optional and at most 255 characters. `[Assumption - Confirm]` (A-032)
- `notes` is optional and at most 2000 characters. `[Assumption - Confirm]` (A-032)

**Acceptance criteria:**
- `AC-010.1` Given valid input, when `createTransaction` is called, then the transaction is created and returned with its category and amount.
- `AC-010.2` Given a category whose kind differs from the transaction kind, when `createTransaction` is called, then the request fails with `CATEGORY_KIND_MISMATCH`.
- `AC-010.3` Given another user's category, when `createTransaction` is called, then the request fails with `NOT_FOUND`.
- `AC-010.4` Given a date after today, when `createTransaction` is called, then the request fails with `FUTURE_DATE_NOT_ALLOWED`.
- `AC-010.5` Given a date before 1900-01-01, when `createTransaction` is called, then the request fails with `DATE_OUT_OF_RANGE`.
- `AC-010.6` Given zero, a negative amount, or more than two fraction digits, when `createTransaction` is called, then the request fails with `INVALID_AMOUNT` or `INVALID_AMOUNT_SCALE`.
- `AC-010.7` Given an amount above the maximum, when `createTransaction` is called, then the request fails with `AMOUNT_TOO_LARGE`.

**Assumptions:** A-004, A-005, A-006, A-015, A-025, A-031, A-032
**Questions:** Q-003, Q-005, Q-018

---

### FR-011 — List and filter transactions

**Status:** Draft · **Priority:** Must

**Statement:** An authenticated user MUST be able to list their transactions with optional filters.

**Rules:**
- Filters: inclusive period (`start_date`, `end_date`), `kind`, and `category_id`. Multiple filters combine with logical AND.
- When no period is supplied, all of the user's transactions are eligible.
- A supplied period MUST have `start_date <= end_date`; otherwise the request fails with `INVALID_PERIOD`.
- A supplied period MUST NOT exceed 60 months; otherwise the request fails with `PERIOD_TOO_LONG`. `[Assumption - Confirm]` (A-021)
- Ordering is `occurred_on` descending, then `id` descending.
- Pagination is offset-based with a default of 25 and a maximum of 100. `[Assumption - Confirm]` (A-029)
- Lists contain only the authenticated user's transactions, including future installment transactions.

**Acceptance criteria:**
- `AC-011.1` Given transactions across two months, when `transactions` is queried with a period covering only the first month, then only that month's transactions are returned.
- `AC-011.2` Given a `kind` and `category_id` filter, when `transactions` is queried, then only transactions matching both filters are returned.
- `AC-011.3` Given `start_date > end_date`, when `transactions` is queried, then the request fails with `INVALID_PERIOD`.
- `AC-011.4` Given a period longer than 60 months, when `transactions` is queried, then the request fails with `PERIOD_TOO_LONG`.
- `AC-011.5` Given records owned by another user, when `transactions` is queried, then none are returned.

**Assumptions:** A-021, A-029, A-030
**Questions:** Q-009, Q-018

---

### FR-012 — Read a transaction

**Status:** Draft · **Priority:** Must

**Statement:** An authenticated user MUST be able to read one of their transactions by ID.

**Rules:**
- The response includes the transaction's category and, when applicable, its installment plan ID and installment number.
- Reading another user's transaction fails with `NOT_FOUND`.

**Acceptance criteria:**
- `AC-012.1` Given an owned transaction, when `transaction(id:)` is queried, then the transaction, its category, and its installment metadata (if any) are returned.
- `AC-012.2` Given another user's transaction, when `transaction(id:)` is queried, then the request fails with `NOT_FOUND`.

**Assumptions:** A-005, A-012
**Questions:** Q-009

---

### FR-013 — Update a transaction

**Status:** Draft · **Priority:** Must

**Statement:** An authenticated user MUST be able to update a regular transaction.

**Rules:**
- Editable fields: `amount`, `occurred_on`, `description`, `notes`, `category_id`, and `kind`.
- If `category_id` is supplied without `kind`, the kind becomes the category's kind.
- If `kind` is supplied without `category_id`, the existing category MUST match the new kind; otherwise the request fails with `CATEGORY_KIND_MISMATCH`.
- The resulting category MUST belong to the user and MUST match the resulting kind.
- `occurred_on` MUST be between 1900-01-01 and today, inclusive. `[Assumption - Confirm]` (A-015, A-025)
- A transaction generated by an installment plan MUST NOT be updated individually; the request fails with `INSTALLMENT_TRANSACTION_IMMUTABLE`. `[Assumption - Confirm]` (A-014)
- Updating another user's transaction fails with `NOT_FOUND`.

**Acceptance criteria:**
- `AC-013.1` Given an owned regular transaction, when `updateTransaction` changes its amount and description, then the changes are persisted.
- `AC-013.2` Given an owned regular transaction, when `updateTransaction` changes its category to one of the same kind, then the category is updated.
- `AC-013.3` Given an installment-generated transaction, when `updateTransaction` is called, then the request fails with `INSTALLMENT_TRANSACTION_IMMUTABLE` and the transaction is unchanged.
- `AC-013.4` Given a date after today, when `updateTransaction` is called, then the request fails with `FUTURE_DATE_NOT_ALLOWED`.
- `AC-013.5` Given another user's transaction, when `updateTransaction` is called, then the request fails with `NOT_FOUND`.

**Assumptions:** A-006, A-014, A-016, A-031
**Questions:** Q-006, Q-018

---

### FR-014 — Delete a transaction

**Status:** Draft · **Priority:** Must

**Statement:** An authenticated user MUST be able to delete a regular transaction.

**Rules:**
- Deletion is a hard delete. `[Assumption - Confirm]` (A-017)
- An installment-generated transaction MUST NOT be deleted individually; the request fails with `INSTALLMENT_TRANSACTION_IMMUTABLE`. `[Assumption - Confirm]` (A-014)
- Deleting another user's transaction fails with `NOT_FOUND`.

**Acceptance criteria:**
- `AC-014.1` Given an owned regular transaction, when `deleteTransaction` is called, then the transaction is permanently removed.
- `AC-014.2` Given an installment-generated transaction, when `deleteTransaction` is called, then the request fails with `INSTALLMENT_TRANSACTION_IMMUTABLE` and the transaction remains.
- `AC-014.3` Given another user's transaction, when `deleteTransaction` is called, then the request fails with `NOT_FOUND`.

**Assumptions:** A-014, A-017
**Questions:** Q-006

---

### FR-015 — Create an installment plan

**Status:** Draft · **Priority:** Must

**Statement:** An authenticated user MUST be able to register an expense purchase and split it into equal monthly installments.

**Rules:**
- `description` is required and MUST be 1 to 255 characters. `[Assumption - Confirm]` (A-032)
- `category_id` is required, MUST belong to the user, and MUST have kind `EXPENSE`. `[Assumption - Confirm]` (A-009)
- `total_amount` MUST be greater than zero, have exactly two fraction digits, and be at most 999,999,999,999.99. `[Assumption - Confirm]` (A-031)
- `installments_count` MUST be an integer from 2 to 120. `[Assumption - Confirm]` (A-009)
- `total_amount` MUST be at least `installments_count * 0.01`, so every installment has a positive amount. `[Assumption - Confirm]` (A-010)
- `first_due_date` MUST be between 1900-01-01 and 2100-12-31. The last generated due date MUST also be at most 2100-12-31. `[Assumption - Confirm]` (A-011, A-025)
- Installments are generated atomically: either the plan and all installments are created, or nothing is created.
- Amounts: the first N-1 installments receive `floor(total_amount / N)` rounded to cents; the last installment receives the remainder. `[Assumption - Confirm]` (A-010)
- Due dates: each installment date is `first_due_date + (n-1) months`, using the first due date's day-of-month and clamping to the last day of the target month. `[Assumption - Confirm]` (A-011)
- Generated transactions have kind `EXPENSE`, the same user and category, and `occurred_on` equal to their due date.
- The plan status is `ACTIVE`; "completed" is derived when the last due date is before today. `[Assumption - Confirm]` (A-012)

**Acceptance criteria:**
- `AC-015.1` Given a total of 100.00 and 3 installments, when the plan is created, then the installment amounts are 33.33, 33.33, and 33.34.
- `AC-015.2` Given a first due date of 2026-01-31 and 3 installments, when the plan is created, then the due dates are 2026-01-31, 2026-02-28, and 2026-03-31.
- `AC-015.3` Given valid input, when the plan is created, then the sum of generated installment amounts equals `total_amount` and exactly `installments_count` transactions exist.
- `AC-015.4` Given a total smaller than `installments_count` cents, when the plan is created, then the request fails with `INSTALLMENT_AMOUNT_TOO_SMALL`.
- `AC-015.5` Given a count outside 2 to 120, when the plan is created, then the request fails with `INSTALLMENT_COUNT_OUT_OF_RANGE`.
- `AC-015.6` Given a category of kind `INCOME` or `INVESTMENT`, when the plan is created, then the request fails with `CATEGORY_KIND_MISMATCH`.
- `AC-015.7` Given a failure while generating installments, when the operation completes, then no plan and no installment transaction exist.
- `AC-015.8` Given another user's category, when the plan is created, then the request fails with `NOT_FOUND`.

**Assumptions:** A-009, A-010, A-011, A-012, A-025, A-031, A-032
**Questions:** Q-005, Q-006, Q-018

---

### FR-016 — List and read installment plans

**Status:** Draft · **Priority:** Must

**Statement:** An authenticated user MUST be able to list their installment plans and read one plan with its installments.

**Rules:**
- Lists contain only the authenticated user's plans.
- Optional filters: `status` (`ACTIVE`, `CANCELLED`, `COMPLETED`) and `category_id`.
- Ordering is `first_due_date` descending, then `id` descending.
- Pagination is offset-based with a default of 25 and a maximum of 100. `[Assumption - Confirm]` (A-029)
- Reading a plan returns its installments ordered by installment number ascending.
- Reading another user's plan fails with `NOT_FOUND`.

**Acceptance criteria:**
- `AC-016.1` Given two plans, when `installmentPlans` is queried, then both are returned in the defined order.
- `AC-016.2` Given a plan with 3 installments, when `installmentPlan(id:)` is queried, then the plan and its 3 installments are returned in installment-number order.
- `AC-016.3` Given a plan whose last due date is before today, when the plan is queried, then its derived status is `COMPLETED`.
- `AC-016.4` Given another user's plan, when `installmentPlan(id:)` is queried, then the request fails with `NOT_FOUND`.

**Assumptions:** A-012, A-029
**Questions:** Q-006

---

### FR-017 — Cancel an installment plan

**Status:** Draft · **Priority:** Must

**Statement:** An authenticated user MUST be able to cancel an active installment plan that still has future installments.

**Rules:**
- Cancellation removes all installments with a due date after today and sets the plan status to `CANCELLED`, atomically. `[Assumption - Confirm]` (A-013)
- Installments due today or earlier remain and continue to appear in reports.
- A plan with no future installments MUST NOT be cancelled; the request fails with `PLAN_NOT_CANCELLABLE`.
- A plan already `CANCELLED` MUST NOT be cancelled again; the request fails with `PLAN_NOT_CANCELLABLE`.
- Cancelling another user's plan fails with `NOT_FOUND`.
- The plan's original `total_amount` and `installments_count` are retained for history.

**Acceptance criteria:**
- `AC-017.1` Given a plan with one past installment, one due today, and two future installments, when it is cancelled, then only the two future installments are removed and the past and today installments remain.
- `AC-017.2` Given a plan with no future installments, when it is cancelled, then the request fails with `PLAN_NOT_CANCELLABLE`.
- `AC-017.3` Given a cancelled plan, when it is cancelled again, then the request fails with `PLAN_NOT_CANCELLABLE`.
- `AC-017.4` Given a failure during cancellation, when the operation completes, then no installments are removed and the status is unchanged.
- `AC-017.5` Given another user's plan, when it is cancelled, then the request fails with `NOT_FOUND`.

**Assumptions:** A-012, A-013, A-014, A-017
**Questions:** Q-006

---

### FR-018 — Future-spending projection

**Status:** Draft · **Priority:** Must

**Statement:** An authenticated user MUST be able to project future spending from installments for an explicit period.

**Rules:**
- Inputs: `start_date` and `end_date`, both required and inclusive.
- `start_date <= end_date`; otherwise the request fails with `INVALID_PERIOD`.
- `end_date` MUST be after today; otherwise the request fails with `INVALID_PERIOD`.
- The period MUST NOT exceed 60 months; otherwise the request fails with `PERIOD_TOO_LONG`. `[Assumption - Confirm]` (A-021)
- Only installment-generated transactions with `occurred_on > today` and `occurred_on` within the period are included. `[Assumption - Confirm]` (A-021)
- Non-installment transactions are excluded.
- Results are grouped by month (`YYYY-MM`) and by category.
- Month ordering is chronological; category ordering is total descending, then name ascending.
- Only the authenticated user's records are included.

**Acceptance criteria:**
- `AC-018.1` Given an installment due today and another due tomorrow, when the projection starts today, then only the installment due tomorrow is included.
- `AC-018.2` Given a regular future-dated transaction (which should not exist) and a future installment, when the projection is queried, then only the installment is included.
- `AC-018.3` Given installments in January and February, when the projection covers both months, then two month groups are returned in chronological order.
- `AC-018.4` Given `end_date <= today`, when the projection is queried, then the request fails with `INVALID_PERIOD`.
- `AC-018.5` Given a period longer than 60 months, when the projection is queried, then the request fails with `PERIOD_TOO_LONG`.
- `AC-018.6` Given no future installments, when the projection is queried, then the response has a zero total and empty groups.
- `AC-018.7` Given another user's installments, when the projection is queried, then none are included.

**Assumptions:** A-009, A-012, A-020, A-021, A-030
**Questions:** Q-006, Q-009

---

### FR-019 — Period summary report

**Status:** Draft · **Priority:** Must

**Statement:** An authenticated user MUST be able to obtain a summary of realized income, expense, investment, and net balance for a period.

**Rules:**
- Inputs: `start_date` and `end_date`, both required and inclusive.
- `start_date <= end_date`; otherwise the request fails with `INVALID_PERIOD`.
- `end_date` MUST NOT be after today; otherwise the request fails with `INVALID_PERIOD`. `[Assumption - Confirm]` (A-020)
- The period MUST NOT exceed 60 months; otherwise the request fails with `PERIOD_TOO_LONG`. `[Assumption - Confirm]` (A-021)
- Included transactions are all of the user's transactions whose `occurred_on` is within the period, including installment transactions by due date.
- The response contains `income_total`, `expense_total`, `investment_total`, `net_total`, and `transaction_count`.
- `net_total = income_total - expense_total - investment_total`. `[Assumption - Confirm]` (A-019)
- Empty periods return zero totals and a zero count.

**Acceptance criteria:**
- `AC-019.1` Given income 1000.00, expense 400.00, and investment 100.00 in the period, when the summary is queried, then the totals are 1000.00, 400.00, 100.00, and the net is 500.00.
- `AC-019.2` Given an empty period, when the summary is queried, then all totals are 0.00 and the count is 0.
- `AC-019.3` Given `end_date` after today, when the summary is queried, then the request fails with `INVALID_PERIOD`.
- `AC-019.4` Given a period longer than 60 months, when the summary is queried, then the request fails with `PERIOD_TOO_LONG`.
- `AC-019.5` Given another user's transactions in the same period, when the summary is queried, then they are excluded.

**Assumptions:** A-019, A-020, A-021, A-030
**Questions:** Q-005, Q-009

---

### FR-020 — Category breakdown report

**Status:** Draft · **Priority:** Must

**Statement:** An authenticated user MUST be able to obtain totals per category for a period, optionally filtered by kind.

**Rules:**
- Period validation is the same as FR-019.
- An optional `kind` filter limits the result to one kind.
- Each row contains `category_id`, `category_name`, `kind`, `total`, and `percentage`.
- Only categories with at least one included transaction are returned.
- `percentage` is `category_total / kind_total * 100`, rounded to two decimals using half-up rounding. When `kind` is omitted, the percentage is calculated within each category's kind. Percentages MAY not sum to exactly 100.00 due to rounding.
- Ordering is total descending, then category name ascending.

**Acceptance criteria:**
- `AC-020.1` Given expenses of 300.00 in category A and 100.00 in category B, when the breakdown is queried for `EXPENSE`, then A has 75.00% and B has 25.00%.
- `AC-020.2` Given a category with no transactions in the period, when the breakdown is queried, then the category is absent.
- `AC-020.3` Given transactions of multiple kinds and no `kind` filter, when the breakdown is queried, then rows for all kinds are returned with percentages calculated within each kind.
- `AC-020.4` Given another user's transactions, when the breakdown is queried, then they are excluded.

**Assumptions:** A-004, A-019, A-020, A-021
**Questions:** Q-005, Q-009

---

### FR-021 — Monthly trend report

**Status:** Draft · **Priority:** Must

**Statement:** An authenticated user MUST be able to obtain monthly totals for a period.

**Rules:**
- Period validation is the same as FR-019.
- The response contains one entry per calendar month from the start month to the end month, inclusive, in chronological order.
- Each entry contains `month` (`YYYY-MM`), `income_total`, `expense_total`, `investment_total`, and `net_total`.
- Months with no transactions return zero totals.
- Only the authenticated user's realized transactions are included.

**Acceptance criteria:**
- `AC-021.1` Given transactions in January and March but none in February, when the trend is queried from January to March, then three entries are returned and February has zero totals.
- `AC-021.2` Given a single-month period, when the trend is queried, then exactly one entry is returned.
- `AC-021.3` Given another user's transactions, when the trend is queried, then they are excluded.

**Assumptions:** A-019, A-020, A-021, A-030
**Questions:** Q-009

---

## 11. Business Rules

| ID | Rule | Related requirements |
|---|---|---|
| BR-001 | All users are equal. There are no roles, administrators, or elevated permissions. | FR-001 to FR-005 |
| BR-002 | Every category, transaction, and installment plan belongs to exactly one user. | FR-005 |
| BR-003 | A transaction's kind MUST equal its category's kind. | FR-010, FR-013, FR-015 |
| BR-004 | Amounts are positive and have exactly two fraction digits. Floats MUST NOT be used for money. | FR-010, FR-015, FR-019 to FR-021 |
| BR-005 | Category names are unique per user and kind, case-insensitively. | FR-006, FR-008 |
| BR-006 | A category kind is immutable once referenced; a referenced category cannot be deleted. | FR-008, FR-009 |
| BR-007 | The sum of generated installment amounts MUST equal the plan total. | FR-015 |
| BR-008 | Installment amounts are split with the defined floor-and-remainder algorithm. | FR-015 |
| BR-009 | Installment due dates use the defined month-anchor-and-clamp algorithm. | FR-015 |
| BR-010 | Installment-generated transactions are immutable individually. | FR-013, FR-014 |
| BR-011 | Cancelling a plan removes only future installments and preserves history. | FR-017 |
| BR-012 | Regular transactions cannot be future-dated. | FR-010, FR-013 |
| BR-013 | Reports include only realized transactions, meaning business date on or before today. | FR-019 to FR-021 |
| BR-014 | The projection includes only future installments, meaning due date after today. | FR-018 |
| BR-015 | Net balance is income minus expense minus investment. | FR-019, FR-021 |
| BR-016 | Cross-user access returns `NOT_FOUND`, never `FORBIDDEN`. | FR-005 |
| BR-017 | Clients never supply `user_id`; ownership comes from the authenticated session. | FR-005 |
| BR-018 | Deletes are hard deletes unless a rule forbids deletion. | FR-009, FR-014, FR-017 |
| BR-019 | Emails are unique case-insensitively. | FR-001 |
| BR-020 | Business dates are limited to 1900-01-01 through 2100-12-31. | FR-010, FR-013, FR-015 |
| BR-021 | Report and list periods are inclusive and cannot exceed 60 months. | FR-011, FR-018 to FR-021 |
| BR-022 | A plan total must be at least the number of installments in cents. | FR-015 |
| BR-023 | Plan status is `ACTIVE` or `CANCELLED`; `COMPLETED` is derived from due dates. | FR-016, FR-017 |
| BR-024 | No user may read or mutate another user's data through any operation. | FR-005, all mutations |

---

## 12. Non-Functional Requirements

| ID | Requirement | Acceptance evidence |
|---|---|---|
| NFR-001 | Security: passwords are hashed; every user-owned operation is authenticated and ownership-checked; cross-user access returns `NOT_FOUND`. | Feature tests for FR-005 and every mutation. |
| NFR-002 | Privacy: passwords, session identifiers, and full financial payloads MUST NOT be written to logs. | Log review and tests that assert secrets are absent. |
| NFR-003 | Performance: report and projection queries SHOULD complete within 1 second at p95 for 10,000 transactions and a 60-month period on the development environment. `[Assumption - Confirm]` (A-045) | Benchmark test or documented measurement. |
| NFR-004 | Reliability: installment creation and cancellation MUST be atomic; a failure MUST NOT leave partial installments. | Tests that simulate failures inside the transaction. |
| NFR-005 | Portability: the application MUST run through Docker Compose and MUST keep database queries portable between MySQL 5.7 and SQLite tests. | Compose smoke test and test suite. |
| NFR-006 | Observability: the application exposes `/up` and logs errors with a correlation identifier. | Health check and log inspection. |
| NFR-007 | Maintainability: code follows the Clean Architecture layers, Laravel conventions where compatible, and Pint; every requirement is traceable to tests. | `vendor/bin/pint --test`, boundary checks, and test mapping. |
| NFR-008 | API: domain operations are exposed only through GraphQL; no REST domain endpoints are added. `[Assumption - Confirm]` (A-034) | Route/schema review. |
| NFR-009 | Timezone: business-day boundaries use `APP_TIMEZONE`; timestamps are stored in UTC. `[Assumption - Confirm]` (A-030) | Boundary tests around midnight. |
| NFR-010 | Backup: the MySQL data volume is the MVP persistence mechanism; automated backups are not in the MVP. `[Assumption - Confirm]` (A-037) | Deployment documentation. |
| NFR-011 | Compliance: LGPD/GDPR requirements are pending. | Q-011 answered. |
| NFR-012 | Rate limiting: authentication and GraphQL requests are rate-limited. `[Assumption - Confirm]` (A-035) | Tests for `RATE_LIMITED`. |
| NFR-013 | Octane safety: no mutable static or global request state; services are request-scoped. `[Assumption - Confirm]` (A-039) | Code review checklist. |
| NFR-014 | Documentation: every implemented feature updates the SDD documents, the affected module `README.md`, and its feature spec. | Definition of Done. |
| NFR-015 | Localization: the MVP returns English API messages and ISO dates. `[Assumption - Confirm]` (A-024) | API contract review. |
| NFR-016 | Accessibility: not applicable while the MVP is API-only. `[Assumption - Confirm]` (A-001) | Q-010 answered. |
| NFR-017 | Architecture: Domain and Application code MUST remain independent of Infrastructure and framework classes as defined in `System_Architecture.md`. | PHPStan/PHPArkitect checks or documented review evidence. |

---

## 13. MVP Definition of Done

The MVP is complete when:

1. FR-001 through FR-021 are implemented and every acceptance criterion has an automated test.
2. The Docker Compose stack starts with `docker compose up` and the application responds on the documented port.
3. Registration, login, categories, transactions, installment plans, reports, and projection work end to end through GraphQL.
4. Ownership isolation is proven by tests with at least two users.
5. Installment generation is proven atomic and deterministic, including rounding and month-end dates.
6. Reports and projection exclude future and cross-user data correctly.
7. `composer test` and `vendor/bin/pint --test` pass.
8. The SDD documents, module READMEs, and feature specs reflect the implemented behavior.
9. No critical or high security issue remains in the implemented scope.
10. The P0 questions are answered and the related assumptions are confirmed or explicitly accepted.
11. Domain, Application, and Infrastructure code follow the Clean Architecture boundaries and the boundary checks pass.

---

## 14. Traceability Matrix

| Capability | Functional requirements | Business rules | Non-functional requirements | Blocking questions |
|---|---|---|---|---|
| CAP-01 Account access | FR-001 to FR-005 | BR-001, BR-002, BR-016, BR-017, BR-019, BR-024 | NFR-001, NFR-002, NFR-012 | Q-001, Q-002, Q-017 |
| CAP-02 Category management | FR-006 to FR-009 | BR-003, BR-005, BR-006, BR-018, BR-024 | NFR-001, NFR-004 | Q-004, Q-019 |
| CAP-03 Transaction management | FR-010 to FR-014 | BR-003, BR-004, BR-012, BR-016, BR-018, BR-020, BR-024 | NFR-001, NFR-004, NFR-009 | Q-003, Q-005, Q-018 |
| CAP-04 Installment planning | FR-015 to FR-018 | BR-007 to BR-011, BR-014, BR-021 to BR-023 | NFR-003, NFR-004, NFR-009 | Q-006 |
| CAP-05 Reporting | FR-019 to FR-021 | BR-013, BR-015, BR-021 | NFR-003, NFR-009 | Q-005, Q-009 |
| CAP-06 Future projection | FR-018 | BR-014, BR-021 | NFR-003, NFR-009 | Q-006, Q-009 |

---

## 15. Clarifying Questions Required Before the First Feature Spec

The full questions, options, and recommended defaults are in `Open_Questions.md`. The following P0 questions MUST be answered before the domain model and first feature spec are finalized:

1. **Q-001 — Authentication transport:** session cookie backed by Redis, API token, or OAuth2? Which clients must the MVP support?
2. **Q-002 — Account lifecycle:** public registration, email verification, password reset, MFA, account deletion?
3. **Q-003 — Currency, locale, and timezone:** single BRL? Which timezone defines "today"? Multi-currency later?
4. **Q-004 — Category model:** kind-specific categories? default categories? hierarchy? rename/archive rules?
5. **Q-005 — Investment semantics:** third kind, expense category, or full portfolio tracking? Included in net balance?
6. **Q-010 — Frontend scope:** API-only MVP or a first-party web/mobile client?
7. **Q-018 — Transaction date rules:** can regular transactions be future-dated, or only installments?
8. **Q-019 — Category deletion policy:** block, reassign, archive, or cascade?

P1 questions that block later features are Q-006 (installments), Q-007 (accounts/wallets), Q-008 (recurring/budgets), Q-009 (reports), Q-013 (MySQL version), Q-014 (API conventions), Q-016 (localization), and Q-017 (shared finances).

P2 questions that can wait are Q-011 (data lifecycle), Q-012 (deployment), and Q-015 (attachments).

---

## 16. Change Log

| Version | Date | Change |
|---|---|---|
| 0.1 | 2026-11-30 | Initial product and domain specification derived from the source brief. |
| 0.2 | 2026-12-06 | Restructured according to `draft-zero.txt`; added explicit core purpose, problems, key business flows, actors, capabilities, product vision, and operational context sections; aligned terminology with the Clean Architecture pattern and module documentation. |
| 0.3 | 2026-12-06 | Recorded implementation of the User read slice and its Clean Architecture placement; product scope and requirements are unchanged. |
