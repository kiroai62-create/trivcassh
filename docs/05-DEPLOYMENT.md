# Deployment — Single Ubuntu VPS

Target box: 4 vCPU / 8 GB RAM / 160 GB SSD running Docker. All services come up with one
Compose file.

## 1. Prerequisites
```bash
# On a fresh Ubuntu 22.04/24.04 VPS
sudo apt update && sudo apt install -y docker.io docker-compose-plugin git
sudo usermod -aG docker $USER   # re-login after this
```

## 2. Clone & configure
```bash
git clone <your-repo> travelcash && cd travelcash
cp .env.example .env                      # compose-level DB/Meili secrets
cp backend/.env.example backend/.env      # Laravel app config
cp ai-service/.env.example ai-service/.env

# Edit the three .env files: set strong DB passwords, MEILI_MASTER_KEY,
# APP_URL=https://yourdomain.com, and (optionally) AI provider keys + Google OAuth.
```

## 3. Boot the stack
```bash
docker compose up -d --build
docker compose exec app composer install --no-dev --optimize-autoloader
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --force
docker compose exec app php artisan db:seed --force          # production: config only, no demo users/data
docker compose exec app php artisan trivcash:create-admin you@yourcompany.com
docker compose exec app php artisan storage:link
docker compose exec app php artisan config:cache && docker compose exec app php artisan route:cache && docker compose exec app php artisan view:cache
docker compose exec app php artisan scout:import "App\Models\CachedOffer"   # optional: warm index
```
Services: `app` (php-fpm), `queue`, `scheduler`, `nginx` (:80/:443), `mysql`, `redis`,
`meilisearch`, `ai` (FastAPI, optional — AI calls now run in Laravel through Admin → AI providers).

## 4. TLS / Cloudflare
- **Recommended:** point your domain at Cloudflare, set SSL mode to *Full*, and let
  Cloudflare terminate TLS to Nginx :80. Laravel forces HTTPS URLs in production.
- **Origin TLS (optional):** drop `fullchain.pem` + `privkey.pem` into
  `docker/nginx/certs/` and add a `:443 ssl` server block.

## 5. Production Tailwind build (replaces the Play CDN)
The app ships with Tailwind via the Play CDN for instant startup. For production, compile:
```bash
cd backend
npm install
npm run build          # outputs to public/build (Vite)
```
Then swap `@include('partials.tailwind')` for the compiled stylesheet. The theme tokens in
`partials/tailwind.blade.php` mirror what belongs in `tailwind.config.js`.

## 6. Backups
```bash
# MySQL (cron daily)
docker compose exec -T mysql mysqldump -u root -p"$DB_ROOT_PASSWORD" travelcash | gzip > backup-$(date +%F).sql.gz
# Volumes: mysql_data, redis_data, meili_data are persisted by Compose.
```

## 7. Monitoring & logs
- App logs: `docker compose logs -f app` / Laravel `storage/logs`.
- Health: `GET /up` (Laravel) and `GET /ai/health` (sidecar).
- Queue: `docker compose logs -f queue`; scheduler runs `cashback:mature` hourly + nightly prune.

## 8. Go-live checklist
- [ ] `APP_DEBUG=false`, strong `APP_KEY`, unique DB/Meili/JWT secrets
- [ ] `TC_PROVIDER_ALLOWED_HOSTS` set (SSRF allow-list) once real provider APIs are added
- [ ] Real provider API keys entered in **Admin → Providers** (flips demo → live)
- [ ] Google OAuth credentials + redirect URI
- [ ] Cloudflare WAF + rate limiting in front
- [ ] Off-box backup destination for the daily dump
- [ ] Compile Tailwind for production (step 5)
```


## 9. TrivCash go-live checklist (added)

**Environment** (`backend/.env`)
- [ ] `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://trivcash.com`, `TC_DOMAIN=trivcash.com`
- [ ] `TC_ALLOW_DEMO_OFFERS=false` (default) — production never shows sample prices anyway
- [ ] Mail (`MAIL_*`) working — email OTP depends on it
- [ ] `GOOGLE_CLIENT_ID/SECRET` (web) and `GOOGLE_ANDROID_CLIENT_ID` (app) if Google sign-in is used

**Admin panel**
- [ ] Settings → business: legal name, address, GSTIN, grievance officer name + email (used in legal pages)
- [ ] Legal pages: have a lawyer review every page (they are seeded as `0.9-draft`), then bump the version
- [ ] AI providers: add at least two (e.g. Groq + Gemini) with keys; press **Test** on each
- [ ] Integrations: Twilio SMS or WhatsApp Cloud API for mobile OTP; choose OTP channel
- [ ] Providers: set each partner's mode (`link` / `affiliate` / `api`), tracking template, search URL templates; tick *cashback eligible* only after a tracked test booking (see docs/08)
- [ ] Settings → payments: Razorpay key id/secret/webhook secret and/or PayPal client id/secret, `paypal_mode=live`
- [ ] Razorpay dashboard webhook → `https://trivcash.com/api/v1/payments/razorpay/webhook` (events `order.paid`, `payment.failed`)
- [ ] Settings → sponsors: fee amount/currency (default USD 9)
- [ ] Settings → ops: alert email and/or Slack webhook
- [ ] Settings → seo: Google/Bing verification codes, `same_as` social URLs; submit `/sitemap.xml` in Search Console + Bing Webmaster
- [ ] Operations page: all checks green (scheduler heartbeat needs cron + `queue:work` under supervisor)

**After deploy of an existing install**
```bash
php artisan migrate --force
php artisan db:seed --class=RolePermissionSeeder --force   # new permissions: sponsors.manage, ops.view
php artisan db:seed --class=SettingsSeeder --force         # adds new keys, keeps existing values
php artisan db:seed --class=AiProviderSeeder --force       # moves old ai.*_key settings into AI providers
php artisan db:seed --class=LegalPageSeeder --force        # creates missing legal pages only
php artisan db:seed --class=ProviderSeeder --force         # adds new partners, never resets your setup
```

**PDF**: itinerary PDFs use mPDF (pure PHP, needs `gd` + `mbstring`, already in the PHP image). It
writes temp files to `storage/framework/cache/mpdf`.

**Mobile app**: see `mobile/README.md`. Set `app.min_version` / `app.latest_version` in Settings → mobile
to force or suggest updates.
