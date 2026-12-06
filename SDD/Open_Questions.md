# Open Questions and Assumptions

**Status:** Draft v0.2
**Last updated:** 2026-12-06
**Related documents:** `System_Purpose.md`, `System_Architecture.md`
**Source brief:** `draf-zero-new-project.txt`

This document is the single register for unconfirmed assumptions and clarification questions. Any behavior in the other SDD documents that is not explicitly stated in the source brief is marked `[Assumption - Confirm]` and assigned an `A-###` identifier here.

---

## 1. How to use this document

- **P0** questions block the first feature spec and the domain model.
- **P1** questions block the related feature but not the initial scaffold.
- **P2** questions can be deferred past the MVP.
- Every assumption is unconfirmed until its status becomes `Confirmed` or `Rejected`.
- To answer a question, fill in `Answer`, `Rationale`, and `Date`, and record a `D-###` entry in the decision log.
- When an assumption changes, update every affected `FR`, `BR`, `AR`, and acceptance criterion. Do not silently change behavior.

### Decision log

| ID | Decision | Source question | Date | Status |
|---|---|---|---|---|
| — | No decisions recorded yet. | — | — | — |

---

## 2. P0 — Blocking questions

### Q-001 — Authentication transport and client type

**Priority:** P0
**Blocks:** Authentication feature, GraphQL middleware, CORS/CSRF strategy.
**Question:** Should the GraphQL API authenticate users with Laravel session cookies backed by Redis, or with API tokens (Sanctum/Passport)?
**Why it matters:** The source brief specifies Redis for sessions but does not specify the client type. Session cookies imply a stateful first-party client and CSRF protection. API tokens imply a stateless client and a token package that is not currently installed.
**Options:**
1. Session cookie backed by Redis for a first-party SPA.
2. Sanctum personal access tokens for SPA/mobile/third-party clients.
3. Passport/OAuth2 for third-party integrations.
**Recommended default:** Session cookie backed by Redis, because Redis sessions are explicitly required and no token package is installed. Add Sanctum only if a non-cookie client is confirmed.
**Affects:** FR-001 to FR-005, A-026, System_Architecture Appendix E.
**Answer:** _Pending._

### Q-002 — Account lifecycle

**Priority:** P0
**Blocks:** Authentication feature and user onboarding.
**Question:** Which account flows are in the MVP: public self-registration, invite-only registration, email verification, password reset, MFA, account deletion?
**Why it matters:** These flows determine GraphQL mutations, mail configuration, token tables, and security requirements. The source brief only says users register spendings and that all users are equal.
**Recommended default:** Public self-registration; no email verification enforcement; no password reset or MFA in the MVP; no account deletion. The existing `password_reset_tokens` table remains unused until a later phase.
**Affects:** FR-001 to FR-004, A-002, A-022, System_Purpose §3.
**Answer:** _Pending._

### Q-003 — Currency, locale, and timezone

**Priority:** P0
**Blocks:** Money handling, report boundaries, and API formatting.
**Question:** Is the system single-currency? Which currency (for example BRL)? What locale and timezone define "today" and report periods? Is multi-currency or per-user timezone required?
**Why it matters:** Financial totals, installment dates, and report boundaries must be deterministic. A timezone error can move a transaction between months.
**Recommended default:** Single system-wide currency BRL; locale `en`; `APP_TIMEZONE=UTC` initially, configurable; no per-user timezone or multi-currency in the MVP.
**Affects:** FR-010, FR-018 to FR-021, A-003, A-030, System_Architecture Appendix F.
**Answer:** _Pending._

### Q-004 — Category model and defaults

**Priority:** P0
**Blocks:** Categories and transactions features.
**Question:** Are categories specific to income, expense, and investment? Can users create, rename, recolor, archive, and delete them? Are default categories seeded? Are subcategories or hierarchy required?
**Why it matters:** The category model determines uniqueness constraints, transaction validation, and report grouping.
**Recommended default:** Kind-specific categories (`INCOME`, `EXPENSE`, `INVESTMENT`); unique name per user and kind; no hierarchy; no default seed in the MVP; no color/icon fields in the MVP.
**Affects:** FR-006 to FR-009, A-004, A-016, System_Architecture Appendix F.
**Answer:** _Pending._

### Q-005 — Investment semantics

**Priority:** P0
**Blocks:** Domain model and reports.
**Question:** Is an investment a third transaction kind, an expense category, or a separate asset-tracking domain? Should the system track holdings, contributions, returns, or only cash outflow? Should investments count in spending totals and net balance?
**Why it matters:** The source brief says transactions "can include investments", but does not define whether investments are spending or a separate portfolio.
**Recommended default:** A third kind (`INVESTMENT`) that records cash outflow only; no holdings or returns; reported separately; included in net cash flow as a negative movement.
**Affects:** FR-010, FR-019 to FR-021, A-005, A-019, System_Architecture Appendix F.
**Answer:** _Pending._

### Q-010 — Frontend scope

**Priority:** P0
**Blocks:** Authentication, CORS, API shape, and deployment.
**Question:** Is the MVP API-only, or is a first-party web or mobile client required? If a client is required, which stack and authentication flow?
**Why it matters:** The source brief specifies only a backend stack. An API-only MVP can defer CORS, CSRF, and UI work, but a browser client changes the authentication choice.
**Recommended default:** API-only MVP, exercised through GraphiQL in local development and automated tests. A first-party client is a later phase.
**Affects:** FR-001 to FR-005, A-001, A-034, System_Architecture §2.7, Appendix C, and Appendix E.
**Answer:** _Pending._

### Q-018 — Transaction date rules

**Priority:** P0
**Blocks:** Transactions feature and reports.
**Question:** May a regular transaction be future-dated? May users backdate transactions without limit? Should future-dated regular transactions appear in reports or only in a projection?
**Why it matters:** The source brief mentions future spending only through installments. Allowing future regular transactions introduces a second projection source and possible double counting.
**Recommended default:** Regular transactions must be dated between 1900-01-01 and today (inclusive); future planning is done only through installment plans.
**Affects:** FR-010, FR-011, FR-013, A-015, A-025, System_Architecture Appendix H.
**Answer:** _Pending._

### Q-019 — Category deletion policy

**Priority:** P0
**Blocks:** Categories feature.
**Question:** When a user deletes a category that has transactions or installment plans, should the system block deletion, reassign records to another category, archive the category, or cascade-delete records?
**Why it matters:** Financial history must not disappear silently. The choice affects foreign keys, UI behavior, and report integrity.
**Recommended default:** Block deletion while the category is referenced by any transaction or installment plan; no cascade and no reassignment in the MVP. Allow the category kind to change only while it is unused.
**Affects:** FR-008, FR-009, A-016, System_Architecture Appendix F.
**Answer:** _Pending._

---

## 3. P1 and P2 — Later questions

### Q-006 — Installment semantics and lifecycle

**Priority:** P1
**Blocks:** Installment plans and future-spending projection.
**Question:** Are installments equal monthly amounts? Is interest or fees supported? Can the first due date be in the past? Is there a paid/pending status per installment? Can a plan or individual installment be edited or cancelled? What projection horizon is required?
**Why it matters:** Installment generation must be deterministic and must not double-count realized and future spending.
**Recommended default:** Equal monthly installments; no interest or fees; first due date may be past or future; no paid status (business date determines realized vs future); plans can be cancelled but not edited; individual installments cannot be edited or deleted; projection period is explicit and limited to 60 months.
**Affects:** FR-015 to FR-018, A-009 to A-014, A-020, A-021, System_Architecture Appendix H.
**Answer:** _Pending._

### Q-007 — Accounts, wallets, and transfers

**Priority:** P1
**Blocks:** Domain model and reports.
**Question:** Does the user need bank accounts, wallets, cash accounts, or transfers between accounts? Or is every transaction simply an income, expense, or investment?
**Why it matters:** Accounts introduce balances, transfers, and reconciliation rules that are not mentioned in the source brief.
**Recommended default:** No accounts, wallets, or transfers in the MVP. A transaction is a standalone movement classified by a category.
**Affects:** FR-010 to FR-014, A-007, System_Architecture Appendix F.
**Answer:** _Pending._

### Q-008 — Recurring transactions, budgets, goals, and tags

**Priority:** P1
**Blocks:** MVP scope and roadmap.
**Question:** Are recurring transactions, budgets, savings goals, tags, or attachments required in the first release?
**Why it matters:** Each adds its own data model, scheduling, and reporting rules.
**Recommended default:** Deferred to post-MVP. The MVP covers one-off transactions, installment plans, reports, and projection.
**Affects:** System_Purpose §3 and §13, A-008, A-025.
**Answer:** _Pending._

### Q-009 — Reports and projection outputs

**Priority:** P1
**Blocks:** Reports and projection feature.
**Question:** Which reports are required: totals by category, monthly trend, income vs expense, net balance, future installments, export? Should reports use cash basis, due-date basis, or accrual basis? Are charts required, or only structured data?
**Why it matters:** Report definitions determine GraphQL types, SQL aggregation, and acceptance criteria.
**Recommended default:** Period summary, category breakdown, monthly trend, and future installment projection; due-date basis; structured data only (charts are a client concern); no export in the MVP.
**Affects:** FR-018 to FR-021, A-019 to A-021, System_Architecture Appendix H.
**Answer:** _Pending._

### Q-011 — Data lifecycle and compliance

**Priority:** P2
**Blocks:** Account management and production launch.
**Question:** Is account deletion, data export, audit history, or a specific retention period required? Does LGPD/GDPR apply?
**Recommended default:** No account deletion, export, or audit trail in the MVP; revisit before public launch.
**Affects:** A-017, A-022, NFR-011.
**Answer:** _Pending._

### Q-012 — Deployment and operations

**Priority:** P2
**Blocks:** Production launch.
**Question:** Where will the system run? Is the Docker Compose stack local-only or the production model? Are TLS, backups, monitoring, queue workers, and a scheduler required?
**Recommended default:** Docker Compose for local development and a single-host MVP deployment; production hardening (TLS, backups, monitoring, workers) is a separate phase.
**Affects:** A-037, A-041, R-004, R-009, System_Architecture Appendix C and Appendix J.
**Answer:** _Pending._

### Q-013 — MySQL version

**Priority:** P1
**Blocks:** Database design and security posture.
**Question:** Must MySQL 5.7 be retained, or may the project use MySQL 8.0+? MySQL 5.7 reached end of life in October 2023.
**Why it matters:** The source brief mandates MySQL 5.7, but it constrains SQL features, security updates, and hosting options.
**Recommended default:** Keep MySQL 5.7 only if it is a hard constraint; otherwise upgrade to a supported MySQL 8.x version before production.
**Affects:** A-036, R-001, System_Architecture §8 and Appendix F.
**Answer:** _Pending._

### Q-014 — API conventions

**Priority:** P1
**Blocks:** GraphQL schema design.
**Question:** Should the API be versioned? Which pagination style (offset or cursor)? Which error format and error codes? Which rate limits and query complexity limits?
**Recommended default:** No URL versioning; offset pagination; stable error codes in `extensions.code`; rate limits and complexity limits as defined in `System_Architecture.md`.
**Affects:** A-029, A-034, A-035, A-043, System_Architecture Appendix D.
**Answer:** _Pending._

### Q-015 — Attachments and receipts

**Priority:** P2
**Blocks:** Transactions feature only if required.
**Question:** Must users attach receipts, invoices, or files to transactions? If yes, where are files stored and what are the retention and access rules?
**Recommended default:** No attachments in the MVP.
**Affects:** A-008, System_Architecture Appendix C and Appendix F.
**Answer:** _Pending._

### Q-016 — Localization

**Priority:** P1
**Blocks:** API messages and UI (if any).
**Question:** Which languages must be supported? Is pt-BR required? Which date and number formats should clients receive?
**Recommended default:** English API messages and ISO dates; decimal strings for money; pt-BR is a later localization phase.
**Affects:** A-024, A-030, A-031, System_Architecture §4.7 and Appendix D.
**Answer:** _Pending._

### Q-017 — Shared or household finances

**Priority:** P1
**Blocks:** Authorization and data model.
**Question:** Can users share categories, transactions, or reports with another user? Are household accounts required?
**Why it matters:** The source brief says all users are equal, but equality does not define whether data can be shared.
**Recommended default:** Strict single-tenant ownership; no sharing or household accounts in the MVP.
**Affects:** FR-005, A-023, System_Architecture Appendix E.
**Answer:** _Pending._

---

## 4. Assumption register

Every row below is `[Assumption - Confirm]` until its status changes.

### 4.1 Product and domain assumptions

| ID | Assumption | Status | Related questions |
|---|---|---|---|
| A-001 | The MVP is API-only; there is no first-party web or mobile UI. The existing Vite assets are scaffold only. | Unconfirmed | Q-010 |
| A-002 | Public self-registration is enabled; email verification is not enforced; password reset and MFA are not in the MVP. | Unconfirmed | Q-002 |
| A-003 | The system uses a single currency, BRL, with no multi-currency or FX support. | Unconfirmed | Q-003 |
| A-004 | Categories are kind-specific (`INCOME`, `EXPENSE`, `INVESTMENT`), unique by name per user and kind (case-insensitive). The same name may exist under different kinds. | Unconfirmed | Q-004 |
| A-005 | Investment is a third transaction kind that records cash outflow only; holdings, returns, and asset valuation are out of scope. | Unconfirmed | Q-005 |
| A-006 | Transaction amounts are always positive; the kind determines direction. Negative amounts and refunds are out of scope. | Unconfirmed | Q-003, Q-005 |
| A-007 | There are no accounts, wallets, or transfers in the MVP. | Unconfirmed | Q-007 |
| A-008 | Recurring transactions, budgets, goals, tags, and attachments are out of scope for the MVP. | Unconfirmed | Q-008, Q-015 |
| A-009 | Installment plans are expense-only, use equal monthly installments, allow 2 to 120 installments, and have no interest or fees. | Unconfirmed | Q-006 |
| A-010 | Installment amounts are split deterministically: the first N-1 installments are floored to cents and the last installment receives the remainder. The total must be at least N cents. | Unconfirmed | Q-006 |
| A-011 | Installment due dates are anchored to the first due date's day-of-month. Each date is first due date + (n-1) months, clamped to the last day of the target month. The first due date may be in the past or future. | Unconfirmed | Q-006 |
| A-012 | There is no per-installment paid status. The business date determines whether an installment is realized or future. Plan status is `ACTIVE` or `CANCELLED`; "completed" is derived when all due dates are in the past. | Unconfirmed | Q-006 |
| A-013 | Cancelling a plan removes only installments with a due date after today; installments due today or earlier remain. The plan becomes `CANCELLED`. A plan with no future installments cannot be cancelled. | Unconfirmed | Q-006 |
| A-014 | Generated installment transactions are immutable individually. Installment plans cannot be edited in the MVP; users cancel and recreate them. | Unconfirmed | Q-006 |
| A-015 | Regular transactions cannot be future-dated; future planning is expressed only through installment plans. | Unconfirmed | Q-018 |
| A-016 | A category kind is immutable once the category is referenced by any transaction or installment plan. Deletion is blocked while any transaction or plan references the category. There is no cascade or reassignment. | Unconfirmed | Q-004, Q-019 |
| A-017 | There are no soft deletes or audit trail in the MVP. Deletes are hard deletes subject to the stated rules. | Unconfirmed | Q-011 |
| A-018 | Reports are computed synchronously and are not cached in the MVP. | Unconfirmed | Q-009 |
| A-019 | Net balance for a period is `income - expense - investment`. | Unconfirmed | Q-005, Q-009 |
| A-020 | Reports include only transactions whose business date is within the requested period and not after today (in `APP_TIMEZONE`). Future-dated installments appear only in the projection. | Unconfirmed | Q-006, Q-009, Q-018 |
| A-021 | All list, report, and projection periods are limited to 60 months. The future-spending projection requires an explicit period and includes installment due dates after today and up to the end date. An installment due today is not future. | Unconfirmed | Q-006, Q-009 |
| A-022 | Account deletion and data export are out of scope for the MVP. | Unconfirmed | Q-002, Q-011 |
| A-023 | Data is strictly single-tenant per user; there is no household or shared-finance model. | Unconfirmed | Q-017 |
| A-024 | The API locale is English; pt-BR localization is a later phase. | Unconfirmed | Q-016 |
| A-025 | Supported business dates range from 1900-01-01 to 2100-12-31. | Unconfirmed | Q-003, Q-018 |

### 4.2 Technical assumptions

| ID | Assumption | Status | Related questions |
|---|---|---|---|
| A-026 | Authentication uses Laravel session cookies backed by Redis. Sanctum, Passport, and token authentication are not part of the MVP. | Unconfirmed | Q-001 |
| A-027 | Passwords must be 8 to 72 bytes, are hashed with bcrypt cost 12, and require confirmation on registration. | Unconfirmed | Q-002 |
| A-028 | Emails are normalized to lowercase and are unique case-insensitively. | Unconfirmed | Q-002 |
| A-029 | List queries use offset pagination with a default page size of 25 and a maximum of 100. | Unconfirmed | Q-014 |
| A-030 | Business dates use `YYYY-MM-DD`. Timestamps are stored in UTC. Business-day boundaries use `APP_TIMEZONE`. There is no per-user timezone. | Unconfirmed | Q-003 |
| A-031 | Money is stored as `DECIMAL(15,2)` and exposed through the API as decimal strings. Values must be greater than zero and at most 999,999,999,999.99. | Unconfirmed | Q-003 |
| A-032 | Field limits: user name 120 characters; category name 80 characters; transaction and plan description 255 characters; notes 2000 characters. | Unconfirmed | Q-004 |
| A-033 | Automated tests use SQLite in-memory by default. Application queries must remain portable between MySQL 5.7 and SQLite. | Unconfirmed | Q-013 |
| A-034 | The GraphQL endpoint is `/graphql`. GraphiQL is enabled only in local development. There is no REST domain API. | Unconfirmed | Q-010, Q-014 |
| A-035 | Rate limits: authentication mutations 5 attempts per minute per email and IP; authenticated GraphQL 120 requests per minute per user; anonymous GraphQL 30 requests per minute per IP. GraphQL maximum depth is 10 and maximum complexity is 300. | Unconfirmed | Q-014 |
| A-036 | MySQL 5.7 is retained as the target database, and no MySQL 8-only features may be used. | Unconfirmed | Q-013 |
| A-037 | Docker Compose is the supported local and MVP deployment model. Production hardening is a separate phase. | Unconfirmed | Q-012 |
| A-038 | There is no CI pipeline yet. Tests and formatting are run manually through Composer scripts. | Unconfirmed | Q-012 |
| A-039 | Laravel Octane with Swoole is used in every environment. Application code must not rely on mutable static or global request state. | Unconfirmed | Q-012 |
| A-040 | Redis uses database 0 for default, queue, and session storage and database 1 for cache, with application-name prefixes. | Unconfirmed | Q-012 |
| A-041 | No queue worker or scheduler service exists in the Docker Compose stack yet. Async jobs are deferred until those services exist. | Unconfirmed | Q-012 |
| A-042 | GraphQL is schema-first. Business logic lives in Application use cases, not in resolvers, Eloquent models, or infrastructure adapters. | Unconfirmed | Q-014 |
| A-043 | Errors use stable codes in GraphQL `extensions.code`; production responses never expose stack traces or internal details. | Unconfirmed | Q-014 |
| A-044 | Cross-user access returns `NOT_FOUND` instead of `FORBIDDEN` to avoid confirming record existence. | Unconfirmed | Q-014, Q-017 |
| A-045 | Report and projection queries should complete within 1 second at p95 for 10,000 transactions over a 60-month period on the development environment. | Unconfirmed | Q-009 |

---

## 5. Next steps

1. Answer Q-001 to Q-005, Q-010, Q-018, and Q-019. These block the first feature spec.
2. Confirm or reject the related assumptions in section 4.
3. Record decisions in the decision log.
4. Update `System_Purpose.md` and `System_Architecture.md` so they no longer contain unresolved `[Assumption - Confirm]` tags for the first feature.
5. Only then mark the first feature spec as `Accepted`.
