# Zippio Wordpress Plugin

A WordPress plugin for building custom forms that deliver submissions to email and CRM systems. Includes a form editor, a modern frontend form renderer, and integrations with ServiceM8, SMTP email, address autocomplete, and reCAPTCHA.

**Requirements:** WordPress 6.7.2+, PHP 8.2+

## Features

- **Visual form builder** — Create forms in the WordPress admin with drag-and-drop field ordering, a WordPress rich-text editor block, and one-click shortcode copy.
- **Rich field types** — Text, email, textarea, select, address (autocomplete), date/time pickers, file uploads, and content blocks.
- **CRM integrations** — ServiceM8 sync with cached metadata for field mapping (subscription-gated via [Freemius](https://freemius.com/)).
- **Email delivery** — Customer and admin notification emails over SMTP.
- **Async submission pipeline** — Submissions are persisted immediately; CRM sync and email run in the background with retry support.
- **Security** — reCAPTCHA verification, rate limiting, encrypted secret storage, and input sanitization.
- **Subscription licensing** — Freemius-powered license management with domain authorization for premium features.

## Tech stack

| Layer | Stack |
|-------|-------|
| Plugin core | PHP 8.2, WordPress hooks, custom DB schema |
| Admin UI | TypeScript, Vite, SCSS, SortableJS |
| Public forms | TypeScript, Vite, Flatpickr, proxy-backed address autocomplete |
| Local dev | Docker Compose, Traefik, MariaDB, WP-CLI |
| Testing | PHPUnit, Vitest, ESLint, PHP_CodeSniffer |

## Project structure

```
zippio/
├── plugin/
│   ├── wp/          # WordPress plugin (PHP hooks, repositories, integrations)
│   ├── admin/       # Admin form builder (Vite + TypeScript)
│   ├── public/      # Frontend form renderer (Vite + TypeScript)
│   └── schema/      # Shared field-type schema (codegen → PHP constants)
├── theme/wp/        # Minimal starter theme for local development
├── wordpress/       # Docker install scripts and dev tooling
├── docs/              # Application documentation (changelog)
├── scripts/         # Release verification and Docker helper scripts
├── .env             # Local environment variables (passwords, API keys, config)
├── Makefile         # Development commands
└── docker-compose.yml
```

## Quick start

### Prerequisites

- [Docker](https://docs.docker.com/get-docker/) and Docker Compose
- `make`

### Setup

```bash
# 1. Clone and configure environment
git clone <repo-url> zippio && cd zippio
cp .env.example .env

# 2. Edit .env with real values (passwords, API keys, encryption key)

# 3. Bootstrap everything: Docker, WordPress, dependencies, demo data
make init
```

After `make init`, the site is available at:

| Service | URL |
|---------|-----|
| WordPress | http://localhost:8000 |
| WP Admin | http://localhost:8000/wp-admin |
| phpMyAdmin | http://localhost:8001 |
| Admin Vite dev server | http://localhost:8002 |
| Public Vite dev server | http://localhost:8003 |

The WordPress admin password defaults to `WORDPRESS_ADMIN_PASSWORD` in `.env`. If unset, a random password is printed during first install. A demo form and plugin settings are seeded automatically when `WORDPRESS_ENV=development`.

### Day-to-day commands

```bash
make up              # Start Docker services
make down            # Stop services
make restart         # Restart stack
make seed            # Re-run development seeder (demo form + settings)
make update-deps     # Update Node/Composer deps and restart
make plugin-wp-zip   # Build release ZIP (dist/zippio-<version>.zip)
```

## Development

All commands (Node, PHP, WP-CLI) run inside Docker containers — not on the host.

### Frontend assets

In development (`WORDPRESS_ENV=development`), the plugin loads scripts from the Vite dev servers on ports 8002 (admin) and 8003 (public) when `ZIPPIO_DEV_ASSETS=true` (the docker-compose default). After `make plugin-assets-build`, compiled assets take precedence unless the dev override is enabled. For production builds:

```bash
make plugin-assets-build   # Build admin + public assets into plugin/wp/assets/
```

### PHP tests and linting

```bash
make plugin-wp-test        # PHPUnit (downloads phar if needed)
make plugin-admin-npm-test
make plugin-public-npm-test
make lint                  # PHPCS + ESLint + release metadata check
make ci                    # Full CI pipeline locally
```

### Schema codegen

Field types are defined once in `plugin/schema/field-types.json` and generated into PHP:

```bash
make plugin-schema-codegen
```

### WP-CLI

```bash
docker compose run --rm wordpress-cli wp zippio seed
docker compose run --rm wordpress-cli wp plugin list
```

### Running commands in containers

```bash
# Admin Node
docker compose run --rm plugin-admin-node-cli npm run <script>

# Public Node
docker compose run --rm plugin-public-node-cli npm run <script>

# WordPress shell
docker compose exec wordpress <cmd>
```

## Configuration

### Environment variables (`.env`)

Copy `.env.example` to `.env` and set passwords, API keys, and other settings. See [`.env.example`](.env.example) for the full list.

| Variable | Purpose |
|----------|---------|
| `DB_PASSWORD` / `DB_ROOT_PASSWORD` | MariaDB app user and root passwords |
| `WORDPRESS_ADMIN_PASSWORD` | WP admin password for install |
| `MAILER_PASSWORD` | SMTP password |
| `ZIPPIO_ENCRYPTION_KEY` | Encrypts stored secrets (32+ chars) |
| `ZIPPIO_INSTALL_CHECKOUT_URL` | Optional paid-install checkout URL. Hidden when unset or not `http`/`https`. Shown below the setup-wizard action buttons (left), on the version-block error, on ServiceM8 connect failures, and on connection-lost warnings. A release ZIP may bake in this value (including an empty string). |
| `ZIPPIO_FS_SECRET_KEY` | Freemius sandbox secret key |
| `ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL` | ServiceM8 OAuth proxy base URL (server-side only; OAuth app credentials live on the proxy) |
| `ZIPPIO_PLACES_PROXY_URL` | Address autocomplete proxy base URL (server-side only) |
| `GOOGLE_RECAPTCHA_SECRET_KEY` | reCAPTCHA secret key |
| `PLACES_COUNTRY` (optional) | Default country for address autocomplete demo settings when seeding |

Non-secret settings (database host/name, mailer host, Freemius public product ID/key, debug flags) are also in `.env`.

### ServiceM8 OAuth

ServiceM8 uses OAuth 2 instead of API keys. The ServiceM8 Store Connect **client ID and secret are configured on the zippio-proxy server**, not in WordPress. Each site sets `ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL` (from `.env` in local dev, or baked into the release ZIP in production). Outbound proxy calls use **Freemius install authentication** after license activation — not shared HMAC or Bearer secrets in the plugin package. Address autocomplete uses the same proxy model.

**Local setup**

1. Deploy or run **zippio-proxy** with the ServiceM8 app registered (redirect URI on the proxy — not `admin-post.php` on your WordPress site).
2. Add `ZIPPIO_SERVICEM8_OAUTH_PROXY_BASE_URL` to `.env` and activate the sandbox Freemius license on the dev site (see `.env.example`).
3. Restart Docker so the WordPress container picks up the new values (`make restart`).
4. In WP Admin → **Zippio → Settings → ServiceM8**, click **Connect to ServiceM8** and approve access in ServiceM8.

After connecting, access and refresh tokens are stored encrypted in the database. The plugin refreshes tokens via the proxy automatically before expiry and shows a reconnect notice if the connection is lost.

### Address autocomplete

Address suggestions are provided through a **server-side proxy**. Enable address autocomplete and set a country in **Settings → Form**. Configure `ZIPPIO_PLACES_PROXY_URL` in `.env` (build-time constant, not WordPress admin or `wp_options`). The Google API key stays on the proxy server; the plugin signs requests with Freemius install credentials.

## Building a release ZIP

```bash
make plugin-wp-zip
```

This builds frontend assets, verifies release artifacts, injects Freemius config from `.env.production` (or `.env` if production file is missing), and outputs `dist/zippio-<version>.zip`.

To test the ZIP locally with compiled assets instead of Vite dev servers, create `.env.production` (see `.env.production.example`) and restart with production overrides:

```bash
cp .env.production.example .env.production
# Set ZIPPIO_FS_* in .env.production, then:
docker compose --env-file .env.production up -d
```

Docker Compose still loads `.env` for database and mailer settings; `.env.production` overrides `WORDPRESS_ENV` and related flags.

## Form usage

Embed a form on any page or post with the shortcode:

```
[zippio-form id="1"]
```

Shortcodes can be copied from the form editor or forms list in the admin.

## Documentation

Documentation:

- [Application docs](docs/README.md)
- [Changelog](docs/changelog/CHANGELOG.md)
