# Docker Runtime (`docker/`)

## Module Purpose

Defines the containerized runtime for local development and the declared MVP deployment: the application image, the entrypoint, Nginx configuration, and MySQL data persistence.

## Primary Responsibility

Build and start the Laravel Octane application, the Nginx reverse proxy, MySQL, and Redis with the configuration required by the project.

## Existing Features

- `Dockerfile`:
  - Base image `php:8.4-cli-alpine`.
  - Installs Bash, Curl, libpng, libzip, zip/unzip, Git, Supervisor, Node.js, npm, and `su-exec`.
  - Installs globally `chokidar` for Octane watch.
  - Installs PHP extensions `pdo_mysql`, `zip`, `pcntl`, `gd`, `swoole`, `opcache`, and `redis`.
  - Installs Composer.
  - Creates a non-root `appuser` with configurable UID/GID.
  - Creates storage and bootstrap cache directories.
  - Copies `docker/entrypoint.sh` and sets it as the entrypoint.
- `entrypoint.sh`:
  - Re-executes itself as `appuser` when started as root.
  - Installs Composer dependencies if `vendor/` is missing.
  - Creates `.env` from `.env.example` if missing.
  - Generates `APP_KEY` if missing.
  - Installs Octane if missing from `composer.json`.
  - Publishes Octane configuration if missing.
  - Runs `php artisan migrate --force`.
  - Starts `php artisan octane:start --server=swoole --host=0.0.0.0 --port=8000 --watch`.
- `nginx/default.conf`: virtual host that serves `/var/www/public` and proxies PHP/other requests to the application.
- `docker-compose.yml` at repository root defines `app`, `nginx`, `mysql`, and `redis` services on `personal_finance_manager_network`.
- `docker/mysql_data/` is the local MySQL data bind mount, gitignored except `.gitkeep`.

## Internal & External Dependencies

- `Dockerfile` and `docker/entrypoint.sh`.
- `docker-compose.yml` (root).
- `.env` / `.env.example` for runtime configuration.
- `composer.json` and `composer.lock` for PHP dependencies.
- `package.json` and `vite.config.js` for the asset scaffold and `chokidar` watch behavior.
- Images: `php:8.4-cli-alpine`, `composer:latest`, `nginx:alpine`, `mysql:5.7`, `redis:latest`.
- Host directories: repository root bind mount and `docker/mysql_data`.

## Related Modules

| Module | Relationship |
|---|---|
| `config/` | Consumed through environment variables. |
| `database/` | Migrations run by the entrypoint. |
| `routes/` | `/up` health endpoint checked by the stack. |
| `app/` | Application source bind-mounted into the container. |
| `resources/` | Vite build inputs and static assets. |
| `SDD/System_Architecture.md` | Defines runtime and deployment requirements (Appendix C). |

## Entry Points

- `docker compose up -d --build` starts the stack.
- `docker compose logs -f app` follows application logs.
- `docker compose down` stops the stack.
- `docker/entrypoint.sh` is the container entrypoint.
- Host ports: `80` (Nginx), `8000` (Octane), `3306` (MySQL), `6379` (Redis).

## Key Flows

1. Compose builds the application image and starts MySQL and Redis with health checks.
2. The `app` container runs the entrypoint as root, drops to `appuser`, ensures dependencies and `.env`, and starts Octane.
3. Nginx proxies non-static requests to `app:8000`.
4. MySQL persists data in `docker/mysql_data`; Redis has no volume.
5. Octane reloads workers when watched files change during development.

## Critical Files

| File | Summary |
|---|---|
| `Dockerfile` | Application image definition with PHP 8.4, Swoole, Composer, Node, and `appuser`. |
| `entrypoint.sh` | Development bootstrap: ownership, dependencies, key, migrations, Octane start. |
| `nginx/default.conf` | Reverse proxy and static file configuration. |
| `mysql_data/` | Local MySQL data directory; gitignored. |

## Technical Notes & Identified Debt

- The entrypoint is development-only: it installs dependencies, generates secrets, mutates `composer.json`, runs migrations, and enables `--watch`. Production must separate these steps (R-005).
- MySQL root credentials are hard-coded in `docker-compose.yml` and `.env.example`; rotate and use a dedicated user (R-006).
- Images other than the built application are unpinned (R-007).
- Redis has no persistence or authentication (R-016).
- TLS is not configured (R-022).
- `APP_URL` uses port 8000 while Nginx exposes port 80 (R-018).
- No queue worker, scheduler, backup, metrics, or monitoring service exists.
- The stack was not verified with `docker compose up` in this documentation session.
- `docker/mysql_data` contains local database files that must not be committed.
