# Frontend Scaffold (`resources/`)

## Module Purpose

Contains the Laravel/Vite frontend scaffold: a Blade welcome view and CSS/JavaScript entry points. It is not a product UI; the current API surface is GraphQL-only.

## Primary Responsibility

Provide the default asset build configuration and the framework welcome page.

## Existing Features

- `views/welcome.blade.php`: default Laravel welcome page.
- `css/app.css`: Tailwind CSS entry point.
- `js/app.js`: default JavaScript entry point.
- Vite/Tailwind build configuration in `vite.config.js` (repo root), including the Bunny font for Instrument Sans.
- `package.json` scripts: `dev` (`vite`) and `build` (`vite build`).

No product screens, components, or client application exist.

## Internal & External Dependencies

- `vite` ^8, `laravel-vite-plugin` ^3 (devDependencies).
- `tailwindcss` ^4 and `@tailwindcss/vite` ^4.
- `routes/web.php` renders the `welcome` view.
- `package.json` and `vite.config.js` at the repository root.
- `public/build` is the Vite output directory (not present; Git-ignored by default).

## Related Modules

| Module | Relationship |
|---|---|
| `routes/` | `GET /` returns the `welcome` view. |
| `public/` | Destination for built assets. |
| `package.json` | Declares scripts and frontend dependencies. |
| `docker/` | Installs Node/npm in the app image. |

## Entry Points

- `resources/views/welcome.blade.php` via `GET /`.
- `resources/css/app.css` and `resources/js/app.js` via Vite.
- `npm run dev` and `npm run build`.

## Key Flows

1. `GET /` renders the Blade welcome view.
2. Vite serves or builds the CSS/JavaScript entries.
3. No client calls the GraphQL API; GraphiQL is the interactive development client.

## Critical Files

| File | Summary |
|---|---|
| `views/welcome.blade.php` | Default Laravel welcome page. |
| `css/app.css` | Tailwind entry point. |
| `js/app.js` | Default JavaScript entry point. |

## Technical Notes & Identified Debt

- The view and asset entries are scaffold code, not product functionality.
- The welcome route/view can be removed if only the API is retained.
- No built assets or `public/storage` link exist.
- No UI or accessibility tests exist because there is no product UI.
