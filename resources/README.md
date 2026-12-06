# Frontend Scaffold (`resources/`)

## Module Purpose

Contains the Laravel/Vite frontend scaffold: a Blade welcome view and CSS/JavaScript entry points. It is not the product UI; the MVP is API-only.

## Primary Responsibility

Provide the default asset pipeline and the framework welcome page.

## Existing Features

- `views/welcome.blade.php`: default Laravel welcome page.
- `css/app.css`: Tailwind CSS entry point.
- `js/app.js`: default JavaScript entry point.
- Vite/Tailwind build configuration in `vite.config.js`.
- Bunny font integration for Instrument Sans in the Vite configuration.

No product screens, components, or client application exist.

## Internal & External Dependencies

- `vite` 8 and `laravel-vite-plugin` 3.
- `tailwindcss` 4 and `@tailwindcss/vite`.
- `routes/web.php` renders `welcome`.
- `package.json` and `vite.config.js` at the repository root.
- `public/build` is the Vite output directory (gitignored).

## Related Modules

| Module | Relationship |
|---|---|
| `routes/` | `/` returns the welcome view. |
| `public/` | Receives built assets. |
| `package.json` | Declares build scripts and dependencies. |
| `SDD/System_Purpose.md` | Defines the API-only MVP scope (A-001). |

## Entry Points

- `resources/views/welcome.blade.php` via `GET /`.
- `resources/css/app.css` and `resources/js/app.js` via Vite.
- `npm run dev` and `npm run build`.

## Key Flows

1. `GET /` renders the Blade welcome view.
2. Vite serves or builds the CSS and JavaScript entries.
3. No client calls the GraphQL API.

## Critical Files

| File | Summary |
|---|---|
| `views/welcome.blade.php` | Default Laravel welcome page. |
| `css/app.css` | Tailwind entry point. |
| `js/app.js` | Default JavaScript entry point. |

## Technical Notes & Identified Debt

- This is scaffold code, not product scope (A-001).
- The MVP is API-only; GraphiQL is the only interactive client in development.
- If a first-party client is added, Q-010 determines stack, origin, authentication, and CORS.
- The welcome route and view can be removed when the API-only scope is confirmed.
- No accessibility or UI tests exist because there is no product UI.
