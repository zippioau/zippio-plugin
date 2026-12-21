# Changelog

Source of the same notes as `wordpress/wp-content/plugins/zippio/wp/readme.txt` (stable tag 1.0.8).

## Unreleased

- Zia widget Stage 1 handoff compliance: website quote and register-interest action blocks stay visible until the visitor acts, even when a later chat reply omits `handoff`.
- Website quote **No** tune-up copy omits footer Install wording when no checkout URL is configured; support footer label includes **support@zippio.com.au**.
- Plugin Zia loads on all Zippio admin screens while setup shell mode is active (not only the setup wizard page); after-setup shell still enqueues everywhere.
- After-setup congratulations intro collapses to **Need help?** immediately after the one-time messages and register-interest offer are shown.
- Configure a valid Freemius/proxy install checkout URL for the **Book and pay for an install** footer link to appear; empty URL hides Install without blocking chat.
- Zia widget: register-interest footer uses **Yes, let me know when it launches**; waitlist submit records permission without a checkbox.
- Register interest is plugin after-setup only (not on the marketing site or during setup); once dismissed or submitted, a site option hides later waitlist handoffs.
- Website Yes/No quote buttons respect per-visitor close state (localStorage) after **No** or successful quote submit.

## 1.0.8

- Zia AI setup assistant: hosted-proxy chat widget in admin during setup and after completion (Need help?), with screenshot attach and licence gate.
- Setup wizard email steps reordered to Email delivery, Form email notifications, then Customer email; in-progress wizard step remap on upgrade.
- Marketing theme bundles the Zia website widget for site checks, waitlist interest, and website quote requests.
- Website Zia chat, waitlist, and quote use a server-issued visitor token; public handoffs match ServiceM8 companies by email and merge badges instead of trusting business name alone.
- Plugin chat prompt prices prefer the Freemius plan-price cache with stale fallback when the API is unavailable.
- Active Freemius trial unlocks paid plugin features (Places, ServiceM8, Zia) alongside a paying licence.
- Zia widget action blocks follow proxy `handoff`; Install and Support keep labelled destinations with `support@zippio.com.au` fallback when the proxy is unreachable.
- Canned first-open lines for site check and setup; after-setup congratulations and receptionist mention play once per site (stored option), then **Need help?** reopens the panel without replaying the intro.
- Home hero adds **Will Zippio work on my website?** to open Zia; wizard step 11 asks for a test enquiry to ServiceM8.

## 1.0.7

- Tested up to WordPress 7.2.

## 1.0.6

- ServiceM8 appointment booking: public calendar, minimum-notice and closed-slot rules, slot holds with overlap checks against diary blocking intervals, and automatic hold release when jobs complete.
- Form appearance: expanded preset themes, brand color and “Match my website” palette chips, Styles tab refinements, and copying setup-wizard appearance into global defaults; appearance editor with container styles, Labels/Inputs/Buttons tabs, spacing and sizing controls; stronger shortcode styles and live preview with working date/time pickers.
- Calendar appearance controls tied to brand color, including day background and text colors; time picker format, masked options, sorted options on save, and clearer 12-hour editing.
- Phone field with country selector (aligned with address autocomplete), public Inputmask formatting, and server-side validation.
- Failed deliveries: admin notices, a failures screen, and requeue actions when email or ServiceM8 jobs exhaust retries.
- Custom Zippio logo in the WordPress admin menu.
- Public forms: accessibility labels, keyboard-operable custom selects and time widget, validation announcements, and a no-JavaScript fallback; rate limiting on public slot-list requests.
- Submission queue: retention purge for finished jobs, daily cron cleanup, and uninstall data removal via Freemius `after_uninstall` (no root `uninstall.php`, per Freemius deployment requirements).
- Optional paid professional-install checkout link on the setup wizard, ServiceM8 connection errors, and admin notices (baked into the Freemius release ZIP when configured).
- ServiceM8 integration is OAuth 2 only; legacy API key storage and related migrations removed.
- Setup wizard reports platform version failures when WordPress, PHP, or other minimums are not met.
- Freemius WordPress.org compliance gatekeeper included in release builds.
- Fresh-install activation only (no in-plugin database upgrade path for prior releases).

## 1.0.5

- Freemius trial aligned with product dashboard: 7 days with payment method required at signup (`is_require_payment`).
- Vendored Freemius WordPress SDK 2.13.5 (no integration changes).

## 1.0.4

- Bake production ServiceM8 OAuth and Google Places proxy URLs into the Freemius release ZIP so customer sites work without wp-config secrets.
- Authenticate outbound proxy requests with Freemius install credentials instead of shared HMAC or API keys in the distributed package.
- Send Google Places (New) session tokens on autocomplete and place-details requests so billing groups as one session.
- Setup wizard can create a published "Get a Quote" page containing your form shortcode.
- Author contact URI and expanded plugin readme for release metadata.

## 1.0.3

- Zippio product rebrand (plugin slugs, text domain, shortcode).
- Eleven-step activation setup wizard; form appearance customization with presets and live preview.
- ServiceM8 OAuth 2 connect flow via hosted proxy; async form submission with delivery job queue and retries.
- Server-side address autocomplete proxy (no browser-exposed API keys).
- Freemius licensing, copy-shortcode controls, and form editor UX improvements.