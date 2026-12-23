# Zippio Proxy

Admin application and API gateway for **Google API** configuration, **Google Cloud billing** balance monitoring, a secure **Google Places** proxy, and a **ServiceM8 OAuth hub** for trusted backend clients.

- **Backend:** Laravel (`api/`) — REST API + external proxy
- **Frontend:** Vue 3 SPA (`frontend/`) — operator UI
- **Docs:** [docs/README.md](docs/README.md)

## Prerequisites

- Docker and Docker Compose
- Make
- Copy environment file: `cp .env.example .env` and adjust values (see [Environment](#environment))

## Quick start

From the repository root:

```bash
make init   # build images, install deps, migrate, seed, passport keys
make up     # start containers in background
```

`make up` also starts `api-queue-listen`, a local-only queue listener (`php artisan queue:listen`) that drains the default database queue (registration mail, billing alerts, proxy error alerts). Production deployments keep their existing queue workers.

Open the app:

| Service | URL |
|---------|-----|
| SPA | http://localhost:8200 |
| API | http://api.localhost:8200 |
| phpMyAdmin | http://127.0.0.1:8201 (`make phpmyadmin` — not started by `make up`) |

The SPA calls same-origin `/api`. Frontend nginx proxies that prefix to Laravel, so `.env.example` sets `APP_URL=http://localhost:8200`. That host is what ServiceM8 must redirect to locally (`{APP_URL}/api/external/servicem8/oauth/callback`). `http://api.localhost:8200` is a direct Traefik route to the API and is not the default `APP_URL`.

After seeding, a local superadmin is available (see `api/database/seeders/AdminUserSeeder.php`) — change credentials outside local dev. `make init` runs `DatabaseSeeder` and then `DemoSeeder`, which in `APP_ENV=local` seeds Google API, ServiceM8, SMTP, proxy alerts, and Zia LLM/destination settings from the variables documented in `.env.example` (including `MAIL_*` for SMTP).

## Development commands

Run tooling **only inside Docker** (never on the host):

| Task | Command |
|------|---------|
| CI (API tests, ESLint, Vitest, frontend build) | `make ci` |
| Start / stop | `make up` / `make down` |
| phpMyAdmin | `make phpmyadmin` (optional; `make down` stops it too) |
| Full reset + init | `make init` |
| Artisan | `docker compose exec api php artisan <command>` |
| Composer (API) | `docker compose run --rm api-php-cli composer <command>` |
| npm (frontend) | `docker compose run --rm frontend-node-cli npm run <script>` |
| Frontend lint (CI, no auto-fix) | `make frontend-npm-lint` |
| Frontend unit tests | `make frontend-npm-test` |
| Frontend typecheck | `make frontend-npm-type-check` |
| Frontend build | `make frontend-npm-build` |
| Clear API caches | `make api-clear-cache` |

## Environment

Single `.env` at the repo root is mounted into API containers. Important variables:

| Variable | Purpose |
|----------|---------|
| `APP_KEY` | Laravel encryption |
| `APP_URL` | Public app/API base URL; also builds ServiceM8 OAuth `redirect_uri` (`{APP_URL}/api/external/servicem8/oauth/callback`) — must match Store Connect |
| `TRUSTED_PROXIES` | Production/staging: `*` or comma-separated proxy IPs so Laravel honors `X-Forwarded-*` for HTTPS URLs and OAuth redirects behind your edge. Unset in `APP_ENV=local` (Docker trusts all proxies automatically). |
| `DB_*` | MariaDB connection |
| `FRONTEND_URL` | Links in auth emails |
| `FREEMIUS_PRODUCT_ID` | Freemius product ID (same numeric value as plugin `ZIPPIO_FS_ID`) |
| `FREEMIUS_API_BEARER_TOKEN` | Product API Bearer token (Dashboard → Product → API & Keys); install/license lookups |
| `FREEMIUS_API_SANDBOX` | When `true`, default API host is `sandbox-api.freemius.com` (optional) |
| `MAIL_*` | Outbound mail for verification / reset; in local dev, also copied into **Settings → SMTP** by `DemoSeeder` |
| `GOOGLE_API_*`, `GOOGLE_BILLING_CREDENTIALS_FILE` | Local dev seed for **Settings → Google API** |
| `SERVICEM8_*` | Local dev seed for **Settings → ServiceM8** |
| `PROXY_ALERT_*` | Local dev seed for **Settings → Proxy alerts** |
| `ZIA_LLM_*`, `ZIA_*_EMAIL`, `ZIA_WEBSITE_QUOTE_RECIPIENTS`, `ZIA_MARKETING_CORS_ORIGINS` | Local dev seed for **Settings → Zia** (LLM and destination emails) |

Do not commit `.env`. Use `.env.example` as a template. Full variable list is in `.env.example`.

## Project layout

```
├── api/              Laravel application
├── frontend/         Vue SPA
├── docker-compose.yml
├── Makefile
└── docs/             Application documentation (changelog, handoff notes)
```

## API overview

- **Authenticated API:** `POST /api/auth/login`, settings, users, profile — Passport Bearer token
- **External proxy:** Google Places and ServiceM8 OAuth routes use **Freemius install auth** (`X-Zippio-*` headers); customer plugin builds never ship shared secrets
- **ServiceM8 OAuth hub:** Install-signed browser `GET /api/external/servicem8/oauth/connect`, callback, then S2S `POST .../exchange` and `POST .../refresh`

## Production deploy checklist (handoff)

Complete before pointing production traffic at the proxy:

1. **`APP_URL`** — Public HTTPS API base (no trailing slash). Drives ServiceM8 `redirect_uri`: `{APP_URL}/api/external/servicem8/oauth/callback`.
2. **ServiceM8 Store Connect** — Register that redirect URI exactly; set activation/return URL on the **same host** as `APP_URL`. Enable scopes matching `api/config/servicem8.php` (includes `manage_attachments` for form uploads).
3. **Freemius API** — Set `FREEMIUS_PRODUCT_ID` and `FREEMIUS_API_BEARER_TOKEN` in production `.env` (never in plugin ZIP).
4. **Google Cloud** — Configure Places API key in admin UI; restrict key by **proxy egress IP**.
5. **Smoke test** — Licensed staging WordPress site: ServiceM8 connect → handoff exchange with install headers; Places autocomplete with `sessionToken` on autocomplete + place-details.

Deliver to integrators: production `APP_URL`, callback path above, and the space-separated OAuth scope list from `api/config/servicem8.php`.
