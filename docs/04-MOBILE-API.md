# TrivCash Mobile / Public REST API — v1

Base URL: `https://trivcash.com/api/v1` (override per build with `--dart-define=API_BASE_URL=...`).

All requests and responses are JSON (`Accept: application/json`). Authenticated calls send
`Authorization: Bearer <token>`. Every response carries an `X-Request-Id` header; quote it when
reporting a problem so support can find the exact request in the logs.

## Envelope

Success:

```json
{ "data": { ... }, "meta": { ... } }
```

Paginated lists add `meta`: `{ "current_page": 1, "last_page": 3, "per_page": 20, "total": 51 }`.

Error (any 4xx/5xx):

```json
{ "error": { "code": "validation_failed", "message": "The code field is required.", "fields": { "code": ["The code field is required."] }, "request_id": "01J..." } }
```

| HTTP | `code` | Meaning |
|---|---|---|
| 401 | `unauthenticated` | Missing/expired token. Clear token, go to login. |
| 403 | `forbidden` | Not allowed (e.g. suspended account). |
| 404 | `not_found` | Resource does not exist or is not yours. |
| 409 | `conflict` | State conflict (e.g. email already used). |
| 422 | `validation_failed` | See `fields`. |
| 429 | `rate_limited` | Slow down; `Retry-After` header is set. |
| 503 | `feature_disabled` / `service_unavailable` | Feature switched off by admin or upstream down. |
| 500 | `server_error` | Unexpected; show generic message + request id. |

## Objects

**User** `{ id, name, email, phone, avatar_url, referral_code, kyc_status, email_verified, phone_verified, created_at }`

**AuthResult** `{ token, token_type: "Bearer", expires_at, is_new_user, user: User }`

**Offer** (live price from an official provider API)
`{ provider_slug, provider_name, logo_url, category, title, price, currency, cashback, cashback_eligible, rating, review_count, images[], amenities[], stops, duration_minutes, attributes{}, go_url, fetched_at }`

**PartnerLink** (provider with no live price — user checks the price on the partner site)
`{ provider_slug, provider_name, logo_url, category, mode: "affiliate"|"link", cashback_eligible, cashback_label, go_url, note }`

**SponsoredListing** `{ id, title, category, city, description, image_url, cta_label, click_url, label: "Sponsored" }`

**TripItem** `{ id, day, sort_order, time, type: "activity"|"stay"|"transport"|"food"|"note", title, location, notes, est_cost, category, booking_ref, booking_provider, booking_status: "none"|"planned"|"booked"|"cancelled", options_url }`

**Trip**
```
{ id (uuid), title, destination, origin, start_date, end_date, days_count, travellers, budget, currency,
  notes, source: "ai"|"manual", share_url|null, created_at, updated_at,
  days: [ { day, date|null, title, items: [TripItem] } ],
  expenses: [ { id, title, category, amount, spent_on } ],
  checklist: [ { id, kind: "packing"|"essential", title, checked } ],
  tips: [string],
  totals: { estimated, spent, remaining } }
```
A **TripDraft** (planner output, not saved yet) has the same shape with `id: null`, plus
`disclaimer` (string) and per-item `options` (`{ offers: [Offer], partners: [PartnerLink] }`) where relevant.

## Public endpoints

| Method | Path | Body / query | Returns |
|---|---|---|---|
| GET | `/app/config` | – | `{ name, tagline, domain, support_email, currency, categories:[{key,label,icon}], features:{planner,cashback,sponsors,google_login,email_otp,phone_otp}, links:{privacy,terms,refund,cookies,disclaimer,affiliate_disclosure,cashback_terms,sponsor_terms,grievance,partner_apply}, min_app_version, latest_app_version }` |
| POST | `/auth/otp/send` | `{ channel: "email"|"phone", identifier }` (phone in E.164, e.g. `+919876543210`) | `{ sent, channel, expires_in, resend_in, debug_code? }` (`debug_code` only outside production) |
| POST | `/auth/otp/verify` | `{ channel, identifier, code, device_name, name? }` | AuthResult. Creates the account on first verify. |
| POST | `/auth/google` | `{ id_token, device_name }` | AuthResult |
| POST | `/auth/register` | `{ name, email, password, password_confirmation, device_name, referral_code? }` | AuthResult (201) |
| POST | `/auth/login` | `{ email, password, device_name }` | AuthResult |
| GET | `/categories` | – | `[{ key, label, icon }]` |
| GET | `/cities` | `q` | `[{ name, code, country }]` |
| GET | `/search` | `category, origin?, destination?, depart_date?, return_date?, travellers?, rooms?, sort?` | `{ offers:[Offer], partners:[PartnerLink], sponsored:[SponsoredListing] }` + `meta{ count, response_ms, disclaimer }` |
| GET | `/destinations` | – | `[{ name, slug, tag, image_url, category }]` |
| GET | `/guides` | `page` | paginated `[{ slug, title, answer, city, category, updated_at, url }]` |
| GET | `/guides/{slug}` | – | `{ slug, title, answer, body_html, faqs:[{q,a}], city, category, updated_at, url }` |
| GET | `/sponsored` | `city?, category?` | `[SponsoredListing]` |
| GET | `/legal/{slug}` | – | `{ slug, title, body_html, version, effective_at }` |
| POST | `/planner/generate` | `{ destination, origin?, start_date?, days (1–14), travellers (1–20), budget, currency?, interests?:[string], pace?: "relaxed"|"balanced"|"packed", notes? }` | TripDraft (rate limited; works without login) |
| POST | `/ai/assistant` | `{ message, history? }` | `{ message, provider_used, suggestions, offers }` |

## Authenticated endpoints (Bearer)

| Method | Path | Body | Returns |
|---|---|---|---|
| GET | `/auth/me` | – | User |
| PUT | `/auth/me` | `{ name?, email?, phone? }` | User |
| POST | `/auth/logout` | – | `{ ok: true }` |
| POST | `/auth/refresh` | `{ device_name }` | AuthResult |
| POST | `/devices` | `{ platform: "android"|"ios"|"web", push_token, device_name }` | `{ ok: true }` |
| GET | `/trips` | `page` | paginated Trip (without `days/expenses/checklist`) |
| POST | `/trips` | Trip fields; may include `days` and `checklist` from a TripDraft | Trip (201) |
| GET | `/trips/{id}` | – | Trip |
| PUT | `/trips/{id}` | `{ title?, destination?, origin?, start_date?, end_date?, travellers?, budget?, currency?, notes? }` | Trip |
| DELETE | `/trips/{id}` | – | `{ ok: true }` |
| POST | `/trips/{id}/items` | TripItem fields (without id) | TripItem (201) |
| PUT | `/trips/{id}/items/{itemId}` | TripItem fields | TripItem |
| DELETE | `/trips/{id}/items/{itemId}` | – | `{ ok: true }` |
| POST | `/trips/{id}/expenses` | `{ title, category?, amount, spent_on? }` | expense (201) |
| DELETE | `/trips/{id}/expenses/{expenseId}` | – | `{ ok: true }` |
| POST | `/trips/{id}/checklist` | `{ kind, title }` | checklist item (201) |
| PUT | `/trips/{id}/checklist/{itemId}` | `{ title?, checked? }` | checklist item |
| DELETE | `/trips/{id}/checklist/{itemId}` | – | `{ ok: true }` |
| POST | `/trips/{id}/share` | `{ enabled: bool }` | `{ share_url|null }` |
| GET | `/trips/{id}/pdf` | – | `application/pdf` (free) |
| GET | `/wallet` | – | `{ currency, balance, pending_balance, lifetime_earned, lifetime_withdrawn, min_withdrawal }` |
| GET | `/wallet/transactions` | `page` | paginated `[{ id, type, direction, amount, currency, balance_after, description, created_at }]` |
| GET | `/cashback` | `page` | paginated `[{ id, provider_name, category, booking_amount, amount, currency, status, matures_at, created_at }]` |
| GET | `/bookings` | `page` | paginated tracked bookings `[{ id, provider_name, category, title, amount, currency, status, booked_at, travel_date }]` |
| GET | `/withdrawals` | `page` | paginated `[{ id, amount, currency, method, status, created_at }]` |
| POST | `/withdrawals` | `{ amount, method: "upi"|"bank"|"paypal", payout_details: {...} }` | withdrawal (201). Requires approved KYC (KYC is completed on the website). |
| GET | `/referrals` | – | `{ referral_code, share_url, referrals:[{ name, status, reward, created_at }] }` |
| GET | `/support/tickets` | `page` | paginated tickets |
| POST | `/support/tickets` | `{ subject, category?, message }` | ticket (201) |
| GET | `/support/tickets/{id}` | – | ticket with `messages[]` |
| POST | `/support/tickets/{id}/reply` | `{ message }` | message (201) |

## Rules the app must follow

1. **Open every `go_url` and `click_url` in the system browser** (`url_launcher`, `LaunchMode.externalApplication`), never in a WebView. Affiliate tracking cookies only work in the real browser; a WebView breaks cashback tracking.
2. Show `cashback` only when `cashback_eligible` is `true`. Otherwise show "No cashback on this option".
3. Show the search `meta.disclaimer` and the TripDraft `disclaimer` text as returned.
4. Mark every SponsoredListing with its `label`.
5. AI budget numbers are estimates. Show "Estimated" next to `est_cost` and `totals.estimated`.
6. Payments for bookings never happen in the app. Partner apply / sponsor payment opens `links.partner_apply` in the browser.
