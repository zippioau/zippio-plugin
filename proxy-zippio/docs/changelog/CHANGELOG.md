# Changelog

## Zia AI setup assistant (Stage 1)

- Operator settings for Claude model, API key, daily caps, destination emails, marketing CORS origins, and Zippio ServiceM8 OAuth.
- Versioned knowledge packs with seeded fallback and plugin-version copy; Freemius live prices injected at chat time.
- Plugin and public website chat routes with install auth, visitor caps, redacted chat logs, and 90-day purge.
- Waitlist and website-quote hand-offs (email plus operator ServiceM8 writes).
- Admin SPA: Zia settings, knowledge packs, ServiceM8 connect, and recent chat log viewer.

## Proxy error alerts

Operators can configure proxy failure email alerts from **Settings → Proxy alerts** in the admin SPA.

- **Recipients:** one or more operator inboxes (at least one required); all configured addresses receive the same queued message on one mail route.
- **Throttle:** duplicate failures share a cache key per endpoint and failure class; the default window is 60 minutes (configurable from 1–1440 minutes).
- **Failure classes:** `http_5xx` and `unhandled_exception` on external Google Places and ServiceM8 routes; `oauth_failure` when ServiceM8 authorization is rejected or code exchange fails; `test` from the force-test button.
- **Content:** emails include timestamp, endpoint, failure class, redacted safe message, and request ID — never OAuth codes, tokens, or upstream bodies.
- **Force test:** admins with update permission can queue a labeled test alert to verify recipients, SMTP, and throttling.

### Local Docker queue listener

`make up` starts the `api-queue-listen` service, which runs `php artisan queue:listen` against the default database queue so alert mail (and other queued notifications) drain in local development. Production keeps its existing queue worker configuration; this listener is for local Docker only.