# Studio Lumi: from a brochure site to SaaS

A fictional Warsaw hair salon built in stages, from a static site to a system for salon chains. Each finished stage is a live demo on its own subdomain. The salon, people, prices and reviews are invented, nothing is sent outside the demo server, and search indexing is off.

**Hub:** https://lumi.lukaszzychal.dev (Polish and English)

| Stage | What it shows | Live | Stack |
|---|---|---|---|
| A1 | **Brochure site** in Polish and English: prices, gallery, click-to-load map with route planning | [lumi-wizytowka](https://lumi-wizytowka.lukaszzychal.dev/) | Astro, TypeScript, Tailwind CSS, Cloudflare Pages |
| A2 | **Online bookings**: service, person, free slot, confirmation and reminder e-mails, calendar file, cancellation by link, salon panel, blog | [lumi-rezerwacje](https://lumi-rezerwacje.lukaszzychal.dev/) | WordPress block theme, own plugin (PHP 8.4), Interactivity API, Vue 3 + TypeScript panel, MariaDB, Docker |
| A3 | **Cosmetics shop**: the stylist's after-visit note as product sets, parcel lockers, card and BLIK payments in test mode, gift card for services usable when booking, discount code, online withdrawal | [lumi-sklep](https://lumi-sklep.lukaszzychal.dev/sklep/) | WooCommerce, own plugin (PHP 8.4), Stripe (test mode), Interactivity API, Docker |
| A4 | **Client app** (installable PWA): next visit, history, booking through the A2 rules, loyalty points, push reminders, owner statistics; login with an e-mail code | [lumi-aplikacja](https://lumi-aplikacja.lukaszzychal.dev/) | Nuxt 4, Vue 3, TypeScript, own WordPress plugin (PHP 8.4) on the A2 install, Web Push |
| A5 | **SaaS for salon chains** (Lumi Cloud): four roles, calendar, clients, per-salon stock, reports, SMS reminders, Stripe subscriptions in test mode, platform operator panel with MRR | [lumi-cloud](https://lumi-cloud.lukaszzychal.dev/logowanie) | Laravel 13, Inertia + Vue 3 + TypeScript, Filament 5, PostgreSQL 17, Redis, Pest, Docker |

## Try it in ten minutes

1. Open [the booking page](https://lumi-rezerwacje.lukaszzychal.dev/rezerwacja/), pick a service, a person and a free slot. Use invented details.
2. On the last screen add the visit to your calendar, read the e-mails a client would get, or cancel it.
3. Log in to the [salon panel](https://lumi-rezerwacje.lukaszzychal.dev/wp-login.php) with `demo` / `lumi-demo`. Phone numbers are masked. Everything resets daily at 3:00 (Europe/Warsaw).
4. In [the shop](https://lumi-sklep.lukaszzychal.dev/sklep/) pick the note for a visit, add its set, choose a parcel locker and pay with the test card `4242 4242 4242 4242` (any future date, any CVC) or BLIK `123456`. No real money moves.
5. Buy a gift card from the last tile: the order page shows its code, which works when [booking a visit](https://lumi-sklep.lukaszzychal.dev/rezerwacja/). Then [withdraw](https://lumi-sklep.lukaszzychal.dev/odstapienie/) from an order and refund it in the [shop panel](https://lumi-sklep.lukaszzychal.dev/wp-login.php) (`demo` / `lumi-demo`, "Zamówienia sklepu").
6. Open [the client app](https://lumi-aplikacja.lukaszzychal.dev/) and press "Wejdź jako klientka (demo)": see the next visit, book one, swap points for a reward. "Wejdź jako właścicielka (demo)" adds a statistics tab. Visits booked here show up in the A2 salon panel.
7. In [Lumi Cloud](https://lumi-cloud.lukaszzychal.dev/logowanie) enter as the chain owner, salon manager, reception or stylist (buttons on the page, password `lumi-demo`). The owner can pay for the plan with the test card in "Abonament". The platform operator panel is at [/admin](https://lumi-cloud.lukaszzychal.dev/admin) (`platforma@lumi-cloud.test` / `lumi-demo`, read-only).

## Engineering highlights (A2)

- **Pure domain core.** Free slots, booking, reminder and calendar rules are plain PHP without WordPress functions (`bookings/plugins/lumi-booking/src/Domain`), with an injected clock and unit tests, including daylight saving changes.
- **No double bookings.** The database decides: occupied half-hours have a primary key of person and time, so of eight parallel attempts exactly one wins (`make race`, and the same check over HTTP in `make e2e`).
- **One reminder, once.** A reminder is claimed with one conditional update before sending, so overlapping runs cannot send it twice; a failed e-mail is retried.
- **Security.** Nonces, honeypot, per-address limits, 128-bit cancellation tokens kept out of referrers and calendar files, no user enumeration, CSP, and a demo role that can open only the panel.
- **Accessibility.** axe on 39 states without violations, keyboard, 320 px and 200 % zoom checks (`make a11y`, `make a11y-manual`).
- **Speed.** Lighthouse mobile on the live site (2026-11-29): performance, accessibility and best practices 100 on the home, booking and blog pages. SEO is lower only because indexing is off.
- **Operations.** Nightly reset to a golden state, hourly uptime check, and a runbook with rollback ([bookings/docs/DEPLOY.md](bookings/docs/DEPLOY.md)).

## Engineering highlights (A3)

- **Same salon, one more plugin.** The shop is a separate install that reuses the A2 booking plugin and theme and adds WooCommerce with its own plugin (`shop/plugins/lumi-shop`); A2 only gained generic hooks (extra booking fields, mail sections, cancellation event).
- **Gift card ledger.** Codes are stored only as HMAC hashes; balance changes are append-only lines (issue, hold for a visit, release, settle) written in a transaction with a row lock, so six parallel 80 zł charges on a 200 zł card take exactly 200 zł.
- **Prices by the rules.** The lowest price of the 30 days before a reduction (a deeper cut keeps the first reference) and the price per 100 ml, both as tested domain code.
- **Withdrawal online.** Two steps: the same answer whether or not an order exists, a signed 24-hour link sent only to the order's e-mail, refunds that share order discounts to the grosz, and a dated proof by e-mail.
- **Payments in test mode only.** The gateway is switched off for any non-test key; Stripe scripts load only in the cart and checkout, and the parcel locker list comes through the shop's server.
- **Checks.** 129 unit tests, browser tests for every flow (also run against the live demo), axe on 12 pages at 320, 390 and 1440 px without violations ([shop/docs/audit](shop/docs/audit/AUDIT-2026-12-06.md)).

## Engineering highlights (A4)

- **One booking system.** The app books through the same A2 domain rules and database; the plugin `lumi-client` adds only a REST layer, and Caddy exposes only its routes.
- **Passwordless login.** One-time 6-digit codes, the same answer for every address, lock after 5 attempts, limits per IP and address, HttpOnly session cookie. In the demo, codes go only to `.example` addresses.
- **Points as a ledger.** Append-only entries, points once per completed visit, FIFO expiry after 12 months tested across a daylight saving change.
- **PWA.** Installable, offline shell, update prompt, push reminders hooked into the A2 reminder job; CSP without `unsafe-inline` (hashes from the build).
- **Checks.** Domain and live-REST tests, Playwright e2e, axe on 36 checks without violations, Lighthouse mobile 89-100 ([app/docs/audit](app/docs/audit/AUDIT-2026-12-10.md)).

## Engineering highlights (A5)

- **Tenant isolation in three layers.** A global scope, composite `tenant_id` keys in the schema and a write guard; feature tests check every role against another chain's data.
- **The database guards the rules.** An exclusion constraint stops overlapping visits; the stock ledger is append-only through triggers. Concurrency tests run parallel processes against real PostgreSQL.
- **Pure domain core.** Roles, plans and limits, slot grid, stock ledger, SMS and CSV in `cloud/app/Domain` without the framework; features split by business area.
- **Billing.** Laravel Cashier with Stripe in test mode only (live keys are refused, webhook signature always checked); a paying chain swaps its one subscription, and a plan smaller than the chain's salons and team is not offered.
- **Operator view.** Filament panel with MRR, ARR, trials, conversion, churn and plan usage.
- **Checks.** 235 Pest tests, Larastan level 6, Playwright for every role on desktop and phone (also against the live demo), a crawl of every link and button per role, axe at 320/390/1440 px ([cloud/docs/audit](cloud/docs/audit/AUDIT-2026-12-11.md)).

```mermaid
flowchart LR
  C[Customer browser] -->|REST + nonce| P[Booking plugin: WordPress adapter]
  O[Salon panel: Vue] -->|REST + capability| P
  P --> D[Pure domain: slots, booking, reminders]
  P --> M[(MariaDB: bookings, occupied slots)]
  P -->|e-mail| T[Test mailbox, nothing leaves the server]
  X[Caddy: HTTPS] --> P
```

## Repository layout

| Path | Contents |
|---|---|
| `site/` | A1 site (Astro, PL + EN) |
| `bookings/` | A2: `plugins/lumi-booking` (domain, WordPress adapter, blocks, Vue panel), `theme/lumi`, `server/` (demo server), `tests/` (accessibility, mobile, screenshots) |
| `shop/` | A3: `plugins/lumi-shop` (domain, WooCommerce adapter), `theme/lumi-shop` (child of the A2 theme), `server/` (demo server), `tests/e2e` (browser tests) |
| `app/` | A4: `web` (Nuxt PWA), `plugins/lumi-client` (WordPress plugin on the A2 install), `server/` (demo server) |
| `cloud/` | A5: Laravel app (`app/Domain`, `app/Features`, `app/Tenancy`), `tests/` (unit, feature, concurrency, e2e), `server/` (demo server) |
| `hub/` | Page linking the stages (PL + EN) |
| `*/docs/` | Briefs, decisions (ADR), audits and screenshots, in Polish |

## Run locally

```bash
cd bookings && (cd plugins/lumi-booking && composer install) && make panel-install panel-build
make up && make wp-install          # http://localhost:8080, e-mails: http://localhost:8025
make test panel-test e2e race reminders
cd ../shop && cp .env.example .env  # add Stripe TEST keys for payments
(cd plugins/lumi-shop && composer install) && make up && make wp-install   # http://localhost:8081, e-mails: :8026
make test audit
cd ../app && make env up install build preview   # A4: http://localhost:3005, A2 underneath on :8082
cd ../cloud && make install up migrate-seed      # A5: http://localhost:8090
cd ../site && npm ci && npm run dev
cd ../hub && npm ci && make test
```

Needs Docker, PHP 8.4 with Composer and Node 22 or newer.

## Known limits

- The content security policy still allows inline scripts, because WordPress prints them.
- A screen-reader pass by a person is pending.
- Rate limits in A2 and A4 use WordPress transients, which is enough for a demo, not for heavy traffic.
- Push delivery in A4 is checked on a real phone by hand; browser tests have no push service.

## Development

Designed and built by Łukasz Zychal with the support of AI (Claude Code). Decisions and trade-offs are recorded in the ADRs. Project notes are in Polish.

## Licence

Code: MIT ([LICENSE](LICENSE)). Fonts: SIL OFL 1.1. The salon photos are AI-generated illustrations ([bookings/docs/CREDITS.md](bookings/docs/CREDITS.md)).
