# Docker Runtime (`docker/`)

## Module Purpose

Defines the containerized local runtime: application image, entrypoint, Nginx configuration, and MySQL data persistence. The compose stack also runs Redis. This directory contains the Dockerfile support files (`entrypoint.sh`, `nginx/default.conf`, `mysql_data/`); `Dockerfile` and `docker-compose.yml` are at the repository root.

## Primary Responsibility

Build and start the Laravel Octane application with Swoole behind Nginx, plus MySQL and Redis, using the project's environment.

## Existing Features

- `Dockerfile` (repo root):
  - Base `php:8.4-cli-alpine`; installs bash, curl, libpng-dev, libzip-dev, zip, unzip, git, supervisor, nodejs, npm, su-exec, global chokidar.
  - Installs PHP extensions via `mlocati/php-extension-installer`: `pdo_mysql`, `zip`, `pcntl`, `gd`, `swoole`, `opcache`, `redis`.
  - Installs Composer from `composer:latest`.
  - Creates non-root `appuser` with configurable `USER_ID`/`GROUP_ID` args (default 1000).
  - Creates `storage/*` and `bootstrap/cache` directories, chowns them to `appuser`.
  - Copies `docker/entrypoint.sh` to `/usr/local/bin/entrypoint.sh`, strips CRLF, sets it as `ENTRYPOINT`; exposes port 8000.
- `entrypoint.sh`:
  - When run as root: creates storage/cache directories, chowns `storage`, `bootstrap/cache`, and `.env` to `appuser`, then `exec su-exec appuser "$0" "$@"`.
  - Installs Composer dependencies if `vendor/` missing.
  - Copies `.env.example` to `.env` if missing.
  - Generates `APP_KEY` if missing/empty.
  - Installs `laravel/octane` into `composer.json` if absent.
  - Publishes `config/octane.php` via `octane:install --server=swoole` if absent.
  - Runs `php artisan migrate --force`.
  - Starts `php artisan octane:start --server=swoole --host=0.0.0.0 --port=8000 --watch`.
- `nginx/default.conf`:
  - Upstream `app:8000`; listens on port 80 with `root /var/www/public`.
  - Serves existing static files; proxies everything else to Octane (`@octane`).
  - Disables favicon/robots logging; denies `/.ht` access.
- `docker-compose.yml` (repo root):
  - Services: `app` (built image `laravel:octane`, bind mounts `.` to `/var/www`, exposes `8000`, depends on healthy MySQL/Redis), `nginx` (`nginx:alpine`, port `80`, mounts project and config), `mysql` (`mysql:5.7`, port `3306`, environment `MYSQL_ROOT_PASSWORD=102030`, `MYSQL_DATABASE=personal_finance_manager`, bind mount `./docker/mysql_data:/var/lib/mysql`, healthcheck), `redis` (`redis:latest`, port `6379`, healthcheck, no volume).
  - Bridge network `personal_finance_manager_network`.
- `docker/mysql_data/`: local MySQL data directory bind mount (contains local database files; intended to be Git-ignored except `.gitkeep`/`gitkeep`).

## Internal & External Dependencies

- `Dockerfile` (repo root), `docker-compose.yml` (repo root), `docker/entrypoint.sh`, `docker/nginx/default.conf`.
- `.env` / `.env.example` — runtime configuration (database host `mysql`, Redis host `redis`, `OCTANE_SERVER=swoole`).
- `composer.json` / `composer.lock` — PHP dependencies; entrypoint may mutate `composer.json` when installing Octane.
- `package.json` — Node/Vite scaffold; Dockerfile installs Node/npm and `chokidar` for `octane:start --watch`.
- Images: `php:8.4-cli-alpine`, `mlocati/php-extension-installer` (unpinned tag), `composer:latest`, `nginx:alpine`, `mysql:5.7`, `redis:latest`.

## Related Modules

| Module | Relationship |
|---|---|
| `config/` | Consumes environment variables from `.env` provided by compose. |
| `database/` | Migrations run by the entrypoint; MySQL data persists in `docker/mysql_data`. |
| `routes/` | `/up` health endpoint; `/graphql` served through Nginx proxy. |
| `app/` | Source code bind-mounted into `/var/www`. |
| `resources/` | Vite build inputs served through Nginx/Octane when built. |
| `bootstrap/` | Cache directory chowned by entrypoint. |
| `storage/` | Writable directories chowned by entrypoint. |

## Entry Points

- `docker compose up -d --build` — start the stack.
- `docker compose logs -f app` — follow application logs.
- `docker compose down` — stop the stack.
- Entrypoint script `/usr/local/bin/entrypoint.sh`.
- Published host ports: `80` (Nginx), `8000` (Octane directly), `3306` (MySQL), `6379` (Redis).

## Key Flows

1. Compose builds the application image and starts MySQL and Redis, waiting for their healthchecks.
2. `app` entrypoint drops privileges to `appuser`, installs deps if needed, creates `.env`, generates `APP_KEY`, optionally installs Octane, runs migrations, and starts Octane with `--watch`.
3. Nginx serves static assets from `/var/www/public` and proxies dynamic requests to `app:8000`.
4. MySQL persists data in `docker/mysql_data`; Redis holds ephemeral state without persistence.
5. Developers access GraphQL via `http://localhost:8000/graphql` (Octane direct) or `http://localhost/graphql` (Nginx); `.env.example` sets `APP_URL=http://localhost:8000`.

## Critical Files

| File | Summary |
|---|---|
| `entrypoint.sh` | Development bootstrap: permissions, dependencies, env/key setup, migrations, Octane start. |
| `nginx/default.conf` | Static-file and reverse-proxy configuration to `app:8000`. |
| `mysql_data/` | Local MySQL data directory (not intended for version control). |
| `../Dockerfile` | Application image definition. |
| `../docker-compose.yml` | Stack definition for app, nginx, mysql, redis. |

## Technical Notes & Identified Debt

- The entrypoint is development-oriented: it can install dependencies, mutate `composer.json`, generate secrets, run migrations, and enables file watching (`--watch`). Production deployment should separate these steps.
- `docker-compose.yml` hard-codes the MySQL root password; `.env.example` also commits `APP_KEY` and DB credentials.
- Base images other than the built app image are unpinned (`composer:latest`, `redis:latest`, `mlocati/php-extension-installer` without digest).
- Redis has no volume, authentication, or persistence configuration.
- TLS is not configured; Nginx serves plain HTTP on port 80.
- `APP_URL` (`http://localhost:8000`) differs from the Nginx port (`80`).
- No queue worker, scheduler, backup, metrics, or monitoring service exists in compose.
- The stack was not verified with `docker compose up` in this documentation session; configuration was reviewed statically.
- `docker/mysql_data` contains live local database files in the working tree; they must not be committed.
