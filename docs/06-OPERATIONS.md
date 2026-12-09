# Operations: monitoring, incidents and runbooks

## Tracing a problem end to end

Every request gets an `X-Request-Id` (ULID). It is:

- returned in the response header and in every API error body (`error.request_id`);
- added to every log line (`Log::withContext`);
- stored on grouped errors (`system_errors.last_request_id`), AI calls (`ai_usage_logs.request_id`)
  and provider API calls (`provider_call_logs.request_id`).

When a user or the mobile app reports a problem, ask for the request id and search:

```bash
grep "01JXXXXXXXXXXXXXXX" storage/logs/laravel*.log
```

## Error inbox (Admin → Operations → Errors)

Unexpected exceptions (HTTP 5xx, not validation/auth/404) are grouped by fingerprint
(class + file + line + message shape). Each incident shows occurrences, first/last seen, last URL,
user and request id, and a trace excerpt.

Workflow: **open → investigating (assign a person) → resolved (write the fix in the note)**, or
**ignored** for known noise. A resolved incident that happens again is re-opened automatically and
alerts again (regression).

Alerts: set `ops.alert_email` and/or `ops.slack_webhook_secret` (any Slack-compatible incoming
webhook) in Admin → Settings → ops. One alert per incident per 15 minutes.

## Health checks (Admin → Operations)

Database, cache, queue backlog and failed jobs, storage write, scheduler heartbeat, AI providers,
email and SMS/WhatsApp delivery, payment gateways, debug mode, HTTPS URL, alert channel. Public
liveness: `GET /up`.

Provider API health: calls, errors, error rate, average and max latency per partner (24 h).
AI provider health: calls, errors, latency per provider (24 h); recent AI errors on the AI providers page.

## Scheduler and queue

```bash
* * * * * cd /var/www/backend && php artisan schedule:run >> /dev/null 2>&1   # cron
php artisan queue:work --tries=3 --max-time=3600                              # supervisor
```

Scheduled: cashback maturing (hourly), offer pruning (03:00), retention pruning (03:30),
ops heartbeat (every 5 min — if it stops, the health check turns red).

## Data retention

| Data | Kept |
|---|---|
| Analytics events | 13 months |
| AI usage logs | 6 months |
| Provider call logs | 30 days |
| Processed payment webhooks | 1 year |
| Payments, cashback, withdrawals, audit logs | Not pruned (financial/legal records) |

## Runbooks

**Site returns 500 for everyone**
1. Admin → Operations: check Database and Cache. If admin is down too, `docker compose logs app --tail=200`.
2. Recent deploy? Roll back to the previous image/tag, then investigate the incident in the error inbox.
3. `php artisan config:clear && php artisan route:clear && php artisan view:clear`.

**Search shows no live prices**
Expected for partners without an API. If an `api` partner stopped returning prices: Operations →
Provider API health shows its error rate; open the provider in Admin → Providers, re-enter the key,
check the partner's status page. Users still see "Check price on partner site" links meanwhile.

**AI planner says "busy"**
AI providers page: look at recent errors (quota, invalid key, model renamed). Add or enable a
second provider so fallback works. Providers with 3 consecutive failures are skipped for 2 minutes.

**OTP codes not arriving**
Email: check `MAIL_*` and the mail provider dashboard. Phone: Admin → Integrations (Twilio SMS or
WhatsApp Cloud API) and send a test. In production a failed send returns an error to the user
instead of pretending the code was sent.

**Partner paid but application shows unpaid**
Admin → Partner applications → open it → Payments. Razorpay: confirm the webhook
(`/api/v1/payments/razorpay/webhook`, events `order.paid`, `payment.failed`) and its secret. If the
gateway dashboard shows the payment captured, set payment status to *paid* manually (audit-logged).

**Cashback disputes**
Bookings and the cashback ledger in Admin show click id → booking → cashback. The partner's
confirmation is the source of truth; never credit cashback that the partner has not confirmed.

## Backups

Daily `mysqldump` plus off-box copy (see deployment doc). Test a restore monthly into a separate
database and record the result.
