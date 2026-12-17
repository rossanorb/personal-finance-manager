# Documentation

As-is technical documentation for the Personal Finance Manager repository, generated following `docs/draft-zero.txt`.

| Document | Content |
|---|---|
| `docs/System_Purpose.md` | Core purpose, problems solved, implemented business flows, actors, implemented vs missing capabilities, product vision, and operational context. |
| `docs/System_Architecture.md` | Architectural overview, patterns, architectural rules, conventions, separation of concerns, communication flows, critical dependencies, risks, and implementation guidelines. |
| `docs/draft-zero.txt` | Documentation-generation pattern used as the base for this documentation set. |

Local module documentation lives in each directory:

- `app/README.md`, `app/Application/README.md`, `app/Application/Auth/README.md`, `app/Application/User/README.md`
- `app/Domain/README.md`, `app/Domain/User/README.md`
- `app/Http/README.md`, `app/Providers/README.md`
- `app/Infrastructure/README.md`, `app/Infrastructure/Database/README.md`, `app/Infrastructure/Providers/README.md`, `app/Infrastructure/Security/README.md`, `app/Infrastructure/GraphQL/README.md`
- `bootstrap/README.md`, `config/README.md`, `database/README.md`, `docker/README.md`, `plugins/restclient/README.md`, `public/README.md`, `resources/README.md`, `routes/README.md`, `storage/README.md`, `tests/README.md`

Guiding rule for every document: it describes the system **as it is**. Anything not verifiable from code is marked `[Hypothesis]`, and unimplemented product features are explicitly listed as not implemented.

Note: files under `notes/` and `memory-bank/` are Git-ignored working drafts and are not part of this as-is documentation baseline.
