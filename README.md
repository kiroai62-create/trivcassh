# TrivCash — travel comparison, free AI trip planner, cashback

**trivcash.com** · Laravel 12 web platform + REST API + Flutter Android app.

TrivCash shows every travel partner for a search, plans trips for free with AI, and shares
affiliate commission with users as cashback where a partner allows it. **TrivCash never sells or
books travel:** users book and pay on the partner's own site.

| What the user sees | Where the data comes from |
|---|---|
| **Live price** (with "fetched N min ago") | Partner's official API, key added in Admin → Providers (mode `api`) |
| **"Check price on partner site"** + cashback badge | Tracked affiliate deep link (EarnKaro / Travelpayouts / Cuelinks / direct program), mode `affiliate`, admin ticked *cashback eligible* |
| **"Check price on partner site"** + "No cashback on this option" | Plain pre-filled link, mode `link` |
| **Sponsored** card | Approved partner application (paid review fee, default USD 9) |
| **AI trip plan** | Admin-configured AI providers (any OpenAI-compatible base URL + key), with fallback |

No fake prices, offers, reviews or user counts are shown. Homepage numbers come from the database
and small numbers are hidden.

## Repository layout

```
backend/      Laravel 12 app: web (Blade), REST API v1, admin panel, scheduler
mobile/       Flutter Android app (uses /api/v1) — see mobile/README.md
ai-service/   Legacy FastAPI sidecar (optional; AI now runs inside Laravel via AiGateway)
docker/       Nginx / PHP images
docs/         Architecture, DB, API, deployment, operations, SEO, partners
```

## Main modules (backend/app)

| Module | Key files |
|---|---|
| Search: live API offers + partner links + sponsored | `Services/Search/SearchService.php`, `PartnerLinkService.php` |
| Free AI trip planner & organiser (itinerary, budget, checklist, bookings, share, PDF) | `Services/Planner/*`, `Http/Controllers/PlannerController.php`, `User/TripController.php` |
| AI gateway (priority fallback, daily token budget, circuit breaker, usage log) | `Services/Ai/AiGateway.php`, Admin → AI providers |
| Cashback ledger, wallet, withdrawals, referrals | `Services/Cashback`, `Services/Wallet`, `Services/Affiliate` |
| Partner/sponsor applications + payment (Razorpay, PayPal) | `PartnerController.php`, `Services/Payments/*`, `Services/Sponsor/*` |
| Auth: email OTP, mobile OTP (SMS/WhatsApp), Google, password; API tokens | `Services/Auth/*`, `Auth/OtpController.php`, `Api/AuthController.php` |
| SEO / AEO / GEO: meta, canonical, JSON-LD, sitemap, robots, llms.txt, guides | `Services/Seo/Seo.php`, `SeoController.php`, `GuideController.php` |
| Analytics: funnel, AI-referral traffic, AI crawlers, providers, sponsored | `Services/Analytics/*`, Admin → Analytics |
| Operations: request ids, error inbox + alerts, health checks, provider/AI health | `AssignRequestId`, `Services/Ops/ErrorReporter.php`, Admin → Operations |
| 30 free travel tools (PNR, train/flight status, comparisons, visa, currency, budget, split, packing, photo…) | `config/tools.php`, `Services/Tools/*`, `ToolController.php`, `/tools`, API in `docs/09-TOOLS-API.md` |
| Legal pages (versioned, admin-editable) | `LegalPage` model, Admin → Legal pages |

## Quick start (local)

```bash
cp .env.example .env && cp backend/.env.example backend/.env
docker compose up -d --build
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
```

Local demo logins (never seeded in production): `admin@trivcash.test` / `user@trivcash.test`, password `password`.

Production setup, first admin, webhooks and go-live checklist: [`docs/05-DEPLOYMENT.md`](docs/05-DEPLOYMENT.md).

## Documentation

- [`docs/01-ARCHITECTURE.md`](docs/01-ARCHITECTURE.md) — system design
- [`docs/02-DATABASE.md`](docs/02-DATABASE.md) — schema
- [`docs/04-MOBILE-API.md`](docs/04-MOBILE-API.md) — REST API v1 contract (Flutter app)
- [`docs/05-DEPLOYMENT.md`](docs/05-DEPLOYMENT.md) — deploy & go-live checklist
- [`docs/06-OPERATIONS.md`](docs/06-OPERATIONS.md) — monitoring, incidents, runbooks
- [`docs/07-SEO-AEO-GEO.md`](docs/07-SEO-AEO-GEO.md) — what is implemented and the content plan
- [`docs/09-TOOLS-API.md`](docs/09-TOOLS-API.md) — free tools API (web + app)
- [`docs/08-PARTNERS-AND-AFFILIATES.md`](docs/08-PARTNERS-AND-AFFILIATES.md) — connecting EarnKaro, Travelpayouts, APIs; cashback rules

## Status

The code was written in an environment without internet access, so `composer install`, the Laravel
test suite and the Flutter build were **not run** here. Every PHP file passes `php -l`. Run the CI
workflow (or the commands in the deployment doc) before going live.
