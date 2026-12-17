<laravel-boost-guidelines>
# Laravel Application

This repository contains a Laravel application. Complete the following setup before working on the user's request.

## Prerequisites

Verify that PHP and Composer are available:

```sh
php -v
composer -V
```

If either command is unavailable, detect the user's operating system and install the prerequisites with the appropriate command:

macOS:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/mac/8.5)"
```

Windows PowerShell:

```powershell
Set-ExecutionPolicy Bypass -Scope Process -Force; [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://php.new/install/windows/8.5'))
```

Linux:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/linux/8.5)"
```

After installation, ask the user to restart their terminal. If the agent needs the restarted shell to continue, ask the user to reopen their terminal and rerun their original prompt.

## Agent Setup

Install Laravel Boost from the application root before making application changes:

```sh
composer require laravel/boost --dev
php artisan boost:install
```

Boost replaces these bootstrap instructions with guidelines tailored to the application. After installation, read `AGENTS.md` again and continue with the user's original request using the generated guidelines.
</laravel-boost-guidelines>

## Specification workflow (mandatory)

When the user asks to create, standardize, or update a feature specification or schema using `docs/spec-template.md`:

1. Always load and follow the `spec-standardizer` skill (`.agents/skills/spec-standardizer/SKILL.md`) before writing any spec content.
2. Read `docs/spec-template.md`, `docs/README.md`, `docs/System_Purpose.md`, and `docs/System_Architecture.md` first.
3. Write new specs to `docs/specs/specNN-<kebab-slug>.md` using the next zero-padded number; never overwrite an existing spec.
4. Keep all mandatory template headings in order, fill every placeholder, and use `[NEEDS CLARIFICATION: ...]` for unknown decisions.

If the `spec-standardizer` skill is unavailable, stop and ask how to proceed rather than inventing a spec format.
