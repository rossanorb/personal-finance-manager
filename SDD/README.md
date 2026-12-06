# Personal Finance Manager — SDD Documentation

**Status:** Draft v0.3
**Last updated:** 2026-12-06
**Source brief:** `draf-zero-new-project.txt`
**Documentation pattern:** `draft-zero.txt`
**Current phase:** Specification only. Domain application code must not be written until the P0 questions are answered and the first feature spec is accepted.

---

## 1. Purpose

This directory is the single source of truth for the product and technical specification of the Personal Finance Manager. It follows Spec-Driven Development (SDD): requirements are written first, reviewed, and then implemented against stable, testable acceptance criteria.

The documentation describes:

- What the product does, for whom, and under which business rules.
- How the system is built, deployed, secured, tested, and evolved.
- Which decisions are confirmed, which are assumptions, and which questions block implementation.

---

## 2. Document map

| Document | Role | Source of truth for |
|---|---|---|
| `System_Purpose.md` | Product and domain specification | Core purpose, problems solved, key business flows, actors, capabilities, product vision, operational context, glossary, functional requirements, business rules, acceptance criteria, domain model, MVP scope, roadmap. |
| `System_Architecture.md` | Technical architecture specification | Architectural overview, design and implementation patterns, architectural rules, technical conventions, separation of concerns, inter-module communication, dependencies, risks, guidelines, stack, Docker runtime, GraphQL design, authentication, data model, Redis, algorithms, testing, operations. |
| `Open_Questions.md` | Assumption and decision register | `A-###` assumptions, `Q-###` questions, decision log, priorities, recommended defaults. |
| `draf-zero-new-project.txt` | Original project brief | Immutable product and architecture input. Do not edit. |
| `draft-zero.txt` | Documentation-generation pattern | Required structure and evidence rules for the global documents and module `README.md` files. |
| Module `README.md` files | Local module documentation | Purpose, responsibility, features, dependencies, related modules, entry points, flows, critical files, debt for `app/`, `app/Application/`, `app/Domain/`, `app/Infrastructure/`, `bootstrap/`, `config/`, `database/`, `docker/`, `app/Infrastructure/GraphQL/`, `public/`, `resources/`, `routes/`, `storage/`, and `tests/`. |

---

## 3. Current repository state

The repository contains a Laravel 13 scaffold plus the implemented User read slice. The remaining domain is unimplemented:

- Laravel 13.42, PHP 8.4 runtime in Docker, Laravel Octane 2.24 with Swoole.
- Lighthouse 6.77 GraphQL package with a minimal `User` schema.
- Docker Compose stack with `app`, `nginx`, `mysql:5.7`, and `redis:latest`.
- Default Laravel `User` model replaced by `App\Infrastructure\Database\Eloquent\UserModel`; users migration, factory, seeder, and auth provider updated.
- Clean Architecture User read slice implemented: `Domain/User`, `Application/User`, `Infrastructure/Database/Eloquent`, `Infrastructure/GraphQL`, and `Infrastructure/Providers`.
- GraphQL `user` and `users` use `UserQueryResolver` (`@field` / `@paginate(resolver:)`) instead of Lighthouse model directives.
- No category, transaction, installment, report, registration, or authentication mutation is implemented.
- `app/Core/` and the remaining domain modules do not exist yet. `app/Http/` and `app/Providers/AppServiceProvider` remain transitional.

The current `user` and `users` GraphQL queries are unauthenticated and must be guarded or removed before any shared deployment.

Local module documentation exists under `app/`, `app/Application/`, `app/Domain/`, `app/Http/`, `app/Infrastructure/`, `app/Providers/`, `bootstrap/`, `config/`, `database/`, `docker/`, `app/Infrastructure/GraphQL/`, `public/`, `resources/`, `routes/`, `storage/`, and `tests/`.

---

## 4. SDD conventions

### 4.1 Normative language

| Keyword | Meaning |
|---|---|
| **MUST / MUST NOT** | Mandatory requirement. |
| **SHOULD / SHOULD NOT** | Expected unless a documented exception exists. |
| **MAY** | Optional. |

### 4.2 Identifiers

| Prefix | Meaning |
|---|---|
| `CAP-###` | Product capability. |
| `FR-###` | Functional requirement. |
| `AC-###.#` | Acceptance criterion. |
| `BR-###` | Business rule. |
| `NFR-###` | Non-functional requirement. |
| `AR-###` | Architecture rule. |
| `R-###` | Technical or product risk. |
| `A-###` | Assumption. |
| `Q-###` | Open question. |
| `D-###` | Recorded decision, created after a question is answered. |

Identifiers are permanent. Do not renumber a requirement after it has been referenced. If a requirement is withdrawn, mark it `Deprecated` and keep its identifier.

### 4.3 Requirement status lifecycle

| Status | Meaning |
|---|---|
| `Draft` | Written but not reviewed. |
| `Accepted` | Reviewed, assumptions resolved, ready to implement. |
| `Implemented` | Implemented and covered by tests. |
| `Deprecated` | No longer in effect; kept for traceability. |

### 4.4 Assumption convention

Any statement not explicitly present in the source brief is marked `[Assumption - Confirm]` and registered in `Open_Questions.md` with an `A-###` identifier.

An assumption MUST be confirmed, rejected, or explicitly accepted as a risk before the related requirement becomes `Accepted`. If an assumption changes, update every affected `FR`, `BR`, `AR`, and acceptance criterion.

### 4.5 Source-of-truth precedence

1. Accepted feature spec and accepted global specification.
2. Recorded decision (`D-###`) in `Open_Questions.md`.
3. Existing code and configuration, for current behavior only.
4. Draft brief and documentation pattern, for context only.

If code and an accepted specification disagree, the specification wins and the code is a defect.

### 4.6 Requirement format

Every feature spec MUST contain:

1. Requirement ID and title.
2. Status and priority.
3. Normative statement or user story.
4. Rules and constraints.
5. Acceptance criteria with deterministic inputs and outputs.
6. Dependencies, assumptions (`A-###`), and open questions (`Q-###`).
7. Test plan mapped to `AC-###.#`.

### 4.7 Definition of Ready

A feature spec is ready to implement when:

- All `MUST` requirements have testable acceptance criteria.
- Every behavior-affecting assumption is confirmed or explicitly accepted as a risk.
- The data model and GraphQL surface are defined.
- Authorization and error behavior are specified.
- No blocking `Q-###` remains.
- The affected global documents are updated.

### 4.8 Definition of Done

A feature is done when:

- All acceptance criteria are covered by automated tests.
- `composer test` passes.
- `vendor/bin/pint --test` passes.
- The GraphQL schema and SDD documents are updated.
- No new critical or high security issue is introduced.
- Ownership, validation, and error codes are tested.
- The feature is traceable to `FR-###` and `AC-###.#`.

---

## 5. Planned feature-spec sequence

Feature specs will be created under `SDD/features/` after the blocking questions are answered:

1. `001-authentication.md`
2. `002-categories.md`
3. `003-transactions.md`
4. `004-installment-plans.md`
5. `005-reports-and-projections.md`
6. `006-hardening.md`

Each spec will reference the global requirements and add implementation-level detail without changing the global rules.

---

## 6. Key decisions already made

These decisions come directly from the source brief:

| Decision | Source |
|---|---|
| Backend uses Laravel 13. | Source brief |
| Runtime uses Laravel Octane with Swoole. | Source brief |
| API uses GraphQL through Lighthouse. | Source brief |
| Database is MySQL 5.7. | Source brief |
| Redis is used for sessions, cache, and jobs. | Source brief |
| Architecture is a monolithic Clean Architecture layout with `Core`, `Domain`, `Application`, and `Infrastructure` layers. | Source brief |
| Domain code is pure PHP and dependencies point inward. | Source brief |
| All users are equal; there are no roles. | Source brief |
| Users record income, expenses, and investments with categories. | Source brief |
| Reports show spending and income by category. | Source brief |
| Future spending is projected from installments. | Source brief |

The User read slice now follows the target layout. The remaining default `app/Http/` and `app/Providers/AppServiceProvider` scaffold is transitional, not a target pattern.

Everything else is an assumption or an open question.

---

## 7. Current next actions

1. Answer the P0 questions in `Open_Questions.md`:
   - Q-001 authentication transport.
   - Q-002 account lifecycle.
   - Q-003 currency, locale, and timezone.
   - Q-004 category model.
   - Q-005 investment semantics.
   - Q-010 frontend scope.
   - Q-018 transaction date rules.
   - Q-019 category deletion policy.
2. Confirm or reject the related assumptions in the register.
3. Record decisions in the decision log.
4. Update `System_Purpose.md` and `System_Architecture.md` to remove unresolved assumptions for the first feature.
5. Write and accept `features/001-authentication.md`; the User read slice and clean-architecture scaffold already exist.
6. Implement only after the spec is `Accepted`.

---

## 8. Cross-document consistency rules

- The glossary in `System_Purpose.md` is authoritative for domain terms.
- The error-code table in `System_Architecture.md` Appendix D.6 is authoritative for API errors.
- The layer names and dependency rules in `System_Architecture.md` §2, §3, and §5 (AR-026 to AR-032) are authoritative for code placement.
- The assumption register in `Open_Questions.md` is authoritative for unconfirmed behavior.
- Each module `README.md` is authoritative for the local purpose, entry points, and identified debt of its directory.
- Requirements reference assumptions and questions by ID, never by restating them with different wording.
- A change to a business rule MUST update the corresponding functional requirement, acceptance criteria, architecture rule if applicable, and tests.
- A change to the GraphQL surface MUST update the operation table and the affected feature spec.
- A change to the data model MUST update the data architecture section and the affected feature spec.
- A change to code placement MUST update `System_Architecture.md` and the affected module `README.md`.

---

## 9. Change log

| Version | Date | Change |
|---|---|---|
| 0.1 | 2026-11-30 | Initial SDD documentation set created from the project brief and current repository baseline. |
| 0.2 | 2026-12-06 | Applied the `draft-zero.txt` documentation pattern, restructured the global documents, adopted the Clean Architecture pattern from the source brief, and added module-level `README.md` files. |
| 0.3 | 2026-12-06 | Implemented the User read slice in the Clean Architecture layout and replaced Lighthouse model directives with custom GraphQL resolvers; updated the current-state and next-action references. |
