# Public (`public/`)

## Module Purpose

Web server document root. It exposes the application front controller and public static files.

## Primary Responsibility

Translate an incoming web request into a Laravel application request.

## Existing Features

- `index.php`: front controller that loads the Composer autoloader, checks for maintenance mode, builds the application from `bootstrap/app.php`, and calls `handleRequest()`.
- `.htaccess`: Apache rewrite rules for the front controller, authorization/XSRF header forwarding, and trailing-slash normalization.
- `favicon.ico`: empty scaffold placeholder (0 bytes).
- `robots.txt`: allows all agents and disallows nothing.

No compiled frontend assets, uploaded files, or public storage link currently exist.

## Internal & External Dependencies

- `vendor/autoload.php` from Composer.
- `bootstrap/app.php`.
- `storage/framework/maintenance.php` (when maintenance mode is active).
- `laravel/framework` request handling.
- Nginx serves this directory as `/var/www/public` in the Docker runtime.

## Related Modules

| Module | Relationship |
|---|---|
| `bootstrap/` | Provides the configured application instance. |
| `storage/` | Holds maintenance mode and framework runtime files. |
| `docker/` | Nginx configuration sets this directory as the document root. |
| `resources/` | Source assets and views; no built assets are present here yet. |

## Entry Points

| Entry point | Purpose |
|---|---|
| `index.php` | Single PHP front controller for all application requests. |
| `robots.txt` | Public crawler policy. |

## Key Flows

1. Nginx serves an existing static file directly from this directory.
2. Otherwise Nginx proxies the request to Octane at `app:8000`; Octane serves the Laravel application whose front controller is `public/index.php`.
3. `index.php` checks `storage/framework/maintenance.php` and returns the maintenance response if present.
4. It loads `vendor/autoload.php`, creates the application through `bootstrap/app.php`, and handles the captured request.
5. Under Apache, `.htaccess` forwards non-file/non-directory requests to `index.php` and preserves authorization/XSRF headers.

## Critical Files

| File | Summary |
|---|---|
| `index.php` | Front controller and maintenance-mode entry point. |
| `.htaccess` | Apache-specific rewrite and header rules. |
| `robots.txt` | Allows all crawlers. |
| `favicon.ico` | Empty scaffold placeholder. |

## Technical Notes & Identified Debt

- `.htaccess` is unused in the Docker setup because Nginx is the web server; keep it only for Apache compatibility.
- There is no `public/build` output or `storage:link`; Vite assets exist only as scaffold configuration.
- `robots.txt` allows indexing; add authentication and production routes before public exposure.
- The front controller has no direct test; coverage comes from feature tests through the HTTP kernel.
- Security headers, HTTPS redirects, and static-asset caching are configured at the Nginx layer, not here.
