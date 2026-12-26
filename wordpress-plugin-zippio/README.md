# Zippio WordPress Plugin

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
wordpress-plugin-zippio/
├── wordpress/
│   ├── docker/development/     # WP-CLI install scripts
│   └── wp-content/
│       ├── plugins/zippio/
│       │   ├── wp/       # WordPress plugin (mounted into the container)
│       │   ├── admin/    # Admin form builder (Vite + TypeScript)
│       │   ├── public/   # Frontend form renderer (Vite + TypeScript)
│       │   └── schema/   # Shared field-type schema (codegen → PHP constants)
│       └── themes/zippio/        # Zippio block theme (local dev site skin)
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

From this application directory:

```bash
cp .env.example .env
# Edit .env with real values (passwords, API keys, encryption key)
make init
```

After `make init`, the site is available at:

| Service | URL |
|---------|-----|
| WordPress | http://localhost:8000 |
| WP Admin | http://localhost:8000/wp-admin |
| phpMyAdmin | http://localhost:8001 (`make phpmyadmin` — not started by `make up`) |
| Admin Vite dev server | http://localhost:8002 |
| Public Vite dev server | http://localhost:8003 |
| Zia widget Vite dev server | http://localhost:8004 |

The WordPress admin password defaults to `WORDPRESS_ADMIN_PASSWORD` in `.env`. If unset, a random password is printed during first install.

### Day-to-day commands

```bash
make up              # Start Docker services
make phpmyadmin      # Start phpMyAdmin only
make down            # Stop services (including phpMyAdmin if running)
make restart         # Restart stack
make update-deps     # Update frontend npm deps and restart (no Composer packages)
make plugin-wp-zip   # Build release ZIP (dist/zippio-<version>.zip)
```

## Development

Frontend npm scripts and WP-CLI run inside Docker. PHPUnit (`make plugin-wp-test`), schema codegen (`make plugin-schema-codegen`), and PHPCS (`make phpcs`) run on the host. `make lint` runs ESLint inside Docker.

### Frontend assets

`ZIPPIO_DEV_ASSETS=true` (the docker-compose default) loads scripts from the Vite dev servers on ports 8002 (admin), 8003 (public), and 8004 (Zia widget in plugin admin and the marketing theme) even after a production asset build. With that flag off, `make plugin-assets-build` selects the compiled `manifest.json`; if no manifest exists, `WORDPRESS_ENV=development` uses Vite. For production builds:

```bash
make plugin-assets-build   # Plugin wp/assets/ + rsync zia-widget into themes/zippio/assets/zia-widget/ (both gitignored)
```

### PHP tests and linting

```bash
make plugin-wp-test        # PHPUnit (builds plugin assets if missing; downloads phar if needed)
make plugin-admin-npm-test
make plugin-public-npm-test
make lint                  # PHPCS + ESLint + release metadata check
make ci                    # Full CI pipeline locally
make plugin-wp-compat      # WordPress/PHP corner smoke (separate Docker project)
make plugin-wp-compat-cell CELL=floor
```

`make ci` runs on the host PHP against WordPress stubs. It does not boot WordPress. Compatibility with a real core and PHP is `make plugin-wp-compat`, which reads [`compat/matrix.txt`](compat/matrix.txt) and starts project `zippio-compat` on `127.0.0.1:8010`. The daily stack (`wordpress:7.2-php8.2-apache`) is left running.

The matrix corners are the oldest promised WordPress and PHP (`floor`), `Tested up to` on minimum PHP (`tested` — same WordPress as `docker-compose.yml`, currently **7.2**), an in-place core upgrade from the floor (`upgrade`), and one **`php-next`** row for the newest PHP you smoke-test on that dev WordPress (currently **8.6** — bump only this cell when 8.7+ appears; do not add separate `php-8.x` lines). `make plugin-wp-check-metadata` enforces `floor`/`tested` against the plugin header and validates `php-next`.

Example: `make plugin-wp-compat-cell CELL=php-next` runs WordPress **7.2** on the `php-next` PHP without changing `Requires PHP: 8.2`.

When a new WordPress minor is stable, add a `fresh` row for it and run that cell. Move the `tested` row, `Tested up to` in `wordpress/wp-content/plugins/zippio/wp/zippio.php`, and `readme.txt` together only after the cell passes. Raise `Requires at least` / `Requires PHP` only when older client sites are no longer supported; the setup wizard blocks anything below those minimums. Patch releases stay on the existing minor (`7.2`, not `7.2.1`). A failed cell is left up for inspection; `make plugin-wp-compat-down` removes it.

### Schema codegen

Field types are defined once in `wordpress/wp-content/plugins/zippio/schema/field-types.json` and generated into PHP:

```bash
make plugin-schema-codegen
```

### WP-CLI

```bash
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

This builds frontend assets, verifies release artifacts, injects Freemius config from `.env.production` (or `.env` if production file is missing), and outputs `dist/zippio-<version>.zip`. Proxy URLs from that file (including the marketing-site Zia widget base) are written into the plugin’s shipped `proxy-product-config.php`; the live theme host does not need a `.env` file — only the Zippio plugin installed with those baked constants.

To test the ZIP locally with compiled assets instead of Vite dev servers, create `.env.production` (see `.env.production.example`) and restart with production overrides:

```bash
cp .env.production.example .env.production
# Set ZIPPIO_FS_* in .env.production, then:
docker compose --env-file .env.production up -d
```

Docker Compose still loads `.env` for database and mailer settings; `.env.production` overrides `WORDPRESS_ENV` and related flags.

## Rollback

To undo a bad plugin release on a customer site, **install the previous Freemius ZIP** through the same channel you used for the broken build (WordPress plugin upload or Freemius deployment). That replaces plugin files only.

- **Database:** Tables are created on activation via `dbDelta` only. There is no stored schema version or in-plugin upgrade runner. Existing rows in plugin tables are **kept**. Rollback does not run a down-migration, drop tables, or delete data.
- **Uninstall is separate:** Removing the plugin via WordPress uninstall still runs the uninstall routine and **drops plugin tables**. Do not uninstall the plugin when you only need to roll back to an older ZIP.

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
