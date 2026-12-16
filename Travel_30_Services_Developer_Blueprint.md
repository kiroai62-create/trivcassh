# Travel Services: Developer Implementation Blueprint

**30 service modules | India-first design | Research date: 16 December 2026 | Version 1.0**

**Audience:** product owner, tech lead, backend/frontend developers, QA and operations.  
**Language:** simple Hinglish + developer English.  
**Use:** Is file ko developer/agency ko directly handoff kiya ja sakta hai. Har module independently ya shared travel platform ke part ke roop mein build ho sakta hai.

> **Sabse important:** Niche diye gaye URLs ki publicly available website pages/search extracts research date par check kiye gaye. Site par described functionality ko “Public observation” kaha gaya hai. Humne vendor ke private source code, production databases, private APIs, proprietary ML model ya infrastructure inspect nahi kiya. Sab backend design, API paths, algorithms, table names, TTLs aur tests **proposed implementation** hain, website ke actual internal design ka claim nahi. Search-result/page extraction se functionality ka description verify hota hai; login, payment, end-to-end checkout ya production reliability independently test nahi hui. Provider availability, terms aur interfaces badal sakte hain.

## 1. Project outcome aur scope

Ek modular web/PWA product jo 30 travel tools expose kare: rail, flights, hotels, bus, visa, insurance, eSIM, airport, planning, alerts aur concierge. Har module ko alag deploy karna zaroori nahi. **Recommendation:** pehle modular monolith; baad mein actual load/ownership ke hisaab se services split karein.

**Must ship across modules:** Hindi/English responsive UI; accessibility; timestamps/time zones; clear prices and policy terms; provider failures as UNKNOWN; audit; consent; user deletion; anti-abuse; support queue. Actual inventory/booking/insurance/telecom integrations ke liye signed contracts and provider-specific permissions required.

### MVP boundaries

- **Self-contained without live inventory:** expense splitter, budget using user inputs, packing list using templates, document organizer, photo crop, curated itinerary. Production still needs data security and valid sources.
- **Provider-dependent:** FX, status, price watch, maps, rail data, travel rules, eSIM, insurance and all real bookings. Provider access/pricing not guaranteed.
- **Safest commercial phase 1:** external partner referral with consent and disclosure; no claim that redirect equals confirmed booking. Phase 2: approved API-driven bookings after contracts, settlement and operational support are ready.

## 2. Shared system architecture — proposed, not vendor internals

```text
Browser / mobile PWA / WhatsApp approved channel
  → CDN + WAF → Web UI (Next.js example) → API (NestJS/TypeScript or FastAPI)
    → Auth/RBAC + validation + consent + rate limiter
    → Domain modules (rail, travel search, documents, planning, alerts, booking)
    → Provider adapter interfaces → licensed provider APIs
    → PostgreSQL (business records) + Redis (cache / locks) + Queue (jobs)
    → encrypted object storage (documents) + notifications + operator console
    → metrics / logs (redacted) / tracing / audit + backup
```

Choice of framework is interchangeable. Use PostgreSQL transaction isolation for ledger and critical changes, a worker queue for provider calls and notifications, and a server-side adapter per supplier. Never expose provider secrets in the client. Currency values are integer minor units or decimal, never floating point; instants stored UTC plus IANA timezone where local time matters. A provider timestamp and source must accompany dynamic status/prices/rules.

### Provider adapter contract

```ts
type Quote = { provider: string; providerOfferId: string; currency: string;
  totalMinor: number; observedAt: string; expiresAt?: string;
  termsUrl?: string; restrictions: string[] };
interface ProviderAdapter<I,O> {
  search(input:I, ctx:{requestId:string}): Promise<O>;
  // only where partner agreement permits:
  reprice?(offerId:string): Promise<Quote>;
  book?(request:unknown, idempotencyKey:string): Promise<unknown>;
}
```

Adapters should map partner authentication, errors and rate limits into a canonical schema. Use strict validation, per-provider timeout, bounded retries with jitter for safe operations, circuit breaker, per-supplier concurrency and dead-letter queue. **Do not retry a purchase blindly after a timeout:** query/reconcile the provider first.

### Example search algorithm

```text
validate(query)
results = parallel_bounded(each eligible contracted provider, timeout=provider_limit)
for each successful provider response:
    normalize → mark observed_at, expires_at and supplier terms
    discard malformed records; retain provider error metadata for ops
merge only truly comparable offers; deduplicate by canonical fingerprint
rank using disclosed business rules; label sponsored/affiliate placements
return partial results + provider_unavailable flags; never fake complete inventory
```

### Booking + payment state machine

```text
DRAFT → QUOTED → PAYMENT_PENDING → PAYMENT_CONFIRMED → BOOKING_PENDING
      → CONFIRMED | FAILED | RECONCILIATION_REQUIRED
CONFIRMED → CANCEL_REQUESTED → CANCELLED/REFUND_PENDING → REFUNDED
```

Quote first; reprice/validate expiry and user agreement before payment. Provider reservation and payment cannot be assumed to share one atomic DB transaction: implement saga, idempotent commands and reconciliation. Store internal order ID, payment ID, supplier request ID and idempotency key. For asynchronous webhooks: verify signature on raw body, dedupe event ID, persist event before async processing; allow out-of-order and duplicate events. Validate actual gateway/provider contracts and build a manual review queue for uncertain payments. Never mark booking CONFIRMED from browser redirect alone. See Razorpay validation guidance: https://razorpay.com/docs/webhooks/validate-test

### Shared API conventions

All paths below are **example APIs to build**, not live provider endpoints. HTTPS; `Authorization: Bearer ...` for private resources; request ID; ISO-8601 times; errors `{code,message,request_id,retryable}`; cursor pagination; `Idempotency-Key` on purchases/mutations. JSON schemas should validate input server-side. Example search response:

```json
{"search_id":"srch_demo","offers":[{"id":"offer_demo","total_minor":450000,"currency":"INR","observed_at":"2026-12-16T04:00:00Z","expires_at":"2026-12-16T04:10:00Z","provider":"partner","terms_url":"https://example.com/terms"}],"partial":false}
```

The numbers and IDs here are illustrative, not real quotes.

### Shared minimum data model

`users`, `consents`, `trips`, `trip_members`, `search_sessions`, `quotes`, `bookings`, `booking_items`, `payment_attempts`, `refunds`, `provider_requests`, `documents`, `notification_preferences`, `notification_events`, `support_cases`, `audit_events`. Tables use UUID primary keys, `created_at`, `updated_at`; tenant/user ownership on every row. Add module-specific tables below. Avoid saving unnecessary passport, payment card or precise location data.

### Security, privacy, compliance gates

- Strong tenant isolation; authorization on every resource (including documents and job results); least-privilege IAM; encryption in transit/at rest; secret manager; sanitized logs; signed upload/download URLs with short expiry; malware checks and upload size/type limits.
- Collect minimum personal data with purpose-specific consent, retention/deletion schedules, privacy policy, breach response and verified data-subject workflows. Obtain legal advice on DPDP Act/Rules and their phased applicability: https://www.meity.gov.in/documents/act-and-policies/digital-personal-data-protection-rules-2025-gDOxUjMtQWa
- **Rail:** follow IRCTC/authorized PSP rules; do not bypass CAPTCHA, use unauthorized automation, or scrape restricted feeds: https://contents.irctc.co.in/en/Rules%20%26%20Regulations%20for%20the%20Agents.pdf
- **Insurance:** do not imply intermediary activity is automatically allowed; legal assessment and appropriately authorized partner/certification needed: https://irdai.gov.in/web/guest/insurance-web-aggregators
- **Payments:** use hosted gateway checkout/tokenization to minimize PCI scope; no raw card storage. Follow current RBI/gateway requirements and charge/refund policy with counsel.
- Visa/rules are not legal advice; link official sources and last-reviewed date. AI output and OCR are suggestions, not official approval. Images, supplier data, reviews and copyrighted text require usage rights.
- Use explicit opt-in for notifications/marketing; offer unsubscribe; never sell user information silently. Avoid storing PNRs, passports or sensitive medical information where unnecessary.

### Reliability and cross-module QA

Set initial internal targets (not contractual guarantees): search p95 < 3s excluding slow providers; page remains usable on partial failure; track provider success/latency, stale data, booking conversion, reconciliation backlog, notification delivery and error rate. Backups and restore drills; staging fixtures (no real passports/cards); accessible keyboard navigation; Hindi and English translations; no fake live inventory. Test: unit, property-based arithmetic, contract mocks, integration sandbox, concurrent hold, webhook replay/out-of-order, authorization, timezone, load, disaster recovery and deletion. Provider sandbox success does not prove production access.

## 3. Module-by-module implementation

**Reading guide:** Every module lists a public example and visible/described functionality, then a concrete proposed build. The algorithm is a sensible implementation choice, not a reverse-engineered claim. “API” is your own platform endpoint. “Dependencies” are gating items; vendor availability and costs need confirmation.

### 01. PNR Status Checker

**Public example:** https://www.ixigo.com/trains/pnr-status  
**Public observation:** ixigo describes 10-digit PNR lookup, current booking status and prediction.

**Inputs / UI:** 10-digit PNR; optional alert opt-in.

**Dependencies / access:** Licensed railway/authorized PNR status provider; verify redistribution rights, freshness and personal-data fields.

**Proposed backend flow:** Validate digits and length; request provider with timeout; normalize train, journey date, chart status, passenger WL/RAC/CNF and seat; show source/time; never invent status; optionally subscribe to changes.

**Logic / algorithm:** Hash PNR for lookup deduplication; compare previous normalized snapshot to new snapshot; alert only on state/seat change. Prediction is optional: calibrated model on legally licensed historical movements; disclose model probability, never guarantee.

**Proposed API:** `POST /v1/rail/pnr/check {pnr}; POST /v1/rail/pnr/alerts {pnr,channel,consent}; response {status,passengers,chart_status,observed_at,source}.`

**Module data:** `pnr_watch(id,user_id,pnr_ciphertext,pnr_hmac,last_snapshot,expires_at); purge after trip + retention window.`

**Edge cases:** Malformed PNR, provider unavailable, partial passenger data, stale snapshot, chart prepared.

**Acceptance tests:** Test invalid lengths, source timeout, duplicate watches, change-only alert and expiry deletion.

### 02. Live Train Running Status

**Public example:** https://www.railyatri.in/  
**Public observation:** RailYatri publicly lists live train tracking, timetable and seat availability.

**Inputs / UI:** Train number/name and journey origin date; optional boarding station.

**Dependencies / access:** Authorized operational feed: train run ID, schedule, actuals, position, station sequence, source timestamp.

**Proposed backend flow:** Resolve the particular run by number plus date; join scheduled stops with latest run events; show last reported station, delay, upcoming stops and timestamp. Do not claim live GPS if feed is station-event based.

**Logic / algorithm:** delay_minutes = actual_arrival - scheduled_arrival after timezone normalization; next_stop is first sequence after last passed. ETA = provider ETA when licensed; otherwise last_delay propagated with explicit ESTIMATED label; no exact GPS fabricated.

**Proposed API:** `GET /v1/trains/{number}/runs?date=; GET /v1/train-runs/{id}/status.`

**Module data:** `train_run(id,number,service_date); stop_event(run_id,station,seq,scheduled_at,actual_at,feed_at).`

**Edge cases:** Overnight service, repeated train numbers, missing event, cancellation, reroute or stale feed.

**Acceptance tests:** Test midnight crossing, station order, negative/early delay and feed outage.

### 03. Train Seat Availability

**Public example:** https://www.ixigo.com/trains  
**Public observation:** ixigo describes train search, seat availability and authorized ticket booking.

**Inputs / UI:** From/to station, journey date, class, quota, passenger count.

**Dependencies / access:** Authorized fare and inventory availability feed; quota and class mapping; access and rate limits subject to contract.

**Proposed backend flow:** Find applicable runs; fetch and normalize availability class/quota-wise; show available/WL/RAC and observation time. Search alternative dates without parallel request explosion.

**Logic / algorithm:** availability key = (train,origin,destination,date,class,quota); display only provider-returned counts. If missing, UNKNOWN not zero; short cache TTL based on provider policy.

**Proposed API:** `POST /v1/rail/availability/search {origin,destination,date,class,quota,pax}.`

**Module data:** `availability_snapshot(key,provider_status,count,observed_at,expires_at).`

**Edge cases:** Intermediate boarding segments, quota restrictions, race condition, waitlist, stale data.

**Acceptance tests:** Verify no zero substitution for unknown; class/quota filtering; unavailable provider response; time to expiry.

### 04. Train Ticket Booking

**Public example:** https://www.ixigo.com/trains  
**Public observation:** ixigo identifies itself as an IRCTC-authorized platform for train booking.

**Inputs / UI:** Selected train/class/quota, travelers, contact details, user authorization and final fare.

**Dependencies / access:** IRCTC / authorized partner agreement, approved integration and ticketing rules; payment gateway.

**Proposed backend flow:** Revalidate availability and price; collect traveler details; take explicit consent and pay; initiate only through permitted partner flow; reconcile booking outcome asynchronously; issue ticket only after confirmed provider response.

**Logic / algorithm:** State: DRAFT→QUOTE→PAYMENT_PENDING→BOOKING_PENDING→CONFIRMED or FAILED/UNKNOWN; reconcile UNKNOWN before any retry/refund; require idempotency key per operation.

**Proposed API:** `POST /v1/rail/bookings/quote; POST /v1/rail/bookings {quote_id,passengers,idempotency_key}; GET /v1/bookings/{id}.`

**Module data:** `booking, booking_passenger, payment, provider_attempt, refund; encrypted PII; audit log.`

**Edge cases:** Sold out after quote, user abandons payment, duplicate request, provider timeout, RAC/WL, cancellation.

**Acceptance tests:** Mock paid-but-timeout; duplicate webhook; confirmed after timeout; correct refund state; partner rules.

### 05. Flight Price Comparison

**Public example:** https://www.skyscanner.com/  
**Public observation:** Skyscanner describes searching and comparing flights before booking with the provider.

**Inputs / UI:** Origin/destination, dates, passenger counts, cabin, trip type and baggage preferences.

**Dependencies / access:** Licensed flight search/GDS/aggregator API, airport data, taxes and provider deep links.

**Proposed backend flow:** Fan out searches to authorized providers under timeouts; normalize segments, dates, transfer rules, final prices and fare conditions; deduplicate identical itineraries while retaining vendors; sort/filter; redirect or start booking.

**Logic / algorithm:** Canonical fingerprint = ordered(segment carrier,flight_no,departure_UTC,arrival_UTC)+fare_family+baggage; rank score = weighted normalized price, duration, stops; clearly label sponsored results. Reprice before purchase.

**Proposed API:** `POST /v1/flights/search; GET /v1/offers/{id}; POST /v1/offers/{id}/reprice; POST /v1/outbound-clicks.`

**Module data:** `search_session, offer_snapshot, segment, supplier_link, click_attribution.`

**Edge cases:** Mixed airports, overnight/daylight shifts, self-transfer, currency mismatch, fares expiring.

**Acceptance tests:** Verify timezone equivalence, sorting with missing fares, expired quote, sponsored labeling.

### 06. Hotel Price Comparison

**Public example:** https://www.kayak.com/  
**Public observation:** KAYAK publicly provides search across flights, hotels and cars.

**Inputs / UI:** City/property, check-in/out, rooms, guests, child ages, currency.

**Dependencies / access:** Licensed hotel inventory/metasearch providers with room/occupancy pricing, taxes, cancellation rules and mapping rights.

**Proposed backend flow:** Query partners; map equivalent properties cautiously; compare room-level offers using same dates/occupancy; expose total taxes, cancellation and pay-now/pay-later; link to seller or revalidate/checkout.

**Logic / algorithm:** Candidate property match = geo-distance + normalized name + address score; do not auto-merge low-confidence matches. cheapest = minimum comparable total, not room nightly price.

**Proposed API:** `POST /v1/hotels/search; GET /v1/properties/{id}/offers; POST /v1/hotel-offers/{id}/reprice.`

**Module data:** `property, provider_property_map, room_offer, cancellation_policy, reviews_source.`

**Edge cases:** Resort fees, child age restrictions, unmatched duplicates, sold-out rooms, timezone/check-in rules.

**Acceptance tests:** Same hotel differing room policies stay separate; price includes all known fees; mapping review queue.

### 07. Bus Ticket Booking

**Public example:** https://www.redbus.in/  
**Public observation:** redBus describes bus search, operator choices, booking and ticket services.

**Inputs / UI:** Origin, destination, journey date, passenger counts, seat choice, contact.

**Dependencies / access:** Licensed bus operator/aggregator inventory API; route, schedules, seat map, boarding/drop points, fare and cancellation terms.

**Proposed backend flow:** Search schedules; choose boarding and seats; place temporary provider hold if supported; show full fare and terms; collect passenger data; charge then confirm; deliver booking reference.

**Logic / algorithm:** Use inventory hold expiry and idempotent booking; never rely on local seat map as inventory authority. Seat status = AVAILABLE/HELD/SOLD from provider; apply freshness timestamp.

**Proposed API:** `POST /v1/buses/search; GET /v1/bus-trips/{id}/seats; POST /v1/bus-holds; POST /v1/bus-bookings.`

**Module data:** `bus_trip, seat_hold, booking, passenger, payment, supplier_confirmation.`

**Edge cases:** Hold expires during payment; seat taken; operator cancels; unclear pickup; partial refund.

**Acceptance tests:** Concurrency test two users choosing same seat; expired hold; late payment webhook; supplier failure.

### 08. Holiday Package Finder

**Public example:** https://www.easemytrip.com/  
**Public observation:** EaseMyTrip lists holidays along with flights, hotels, buses and other products.

**Inputs / UI:** Destination, travel dates/month, travelers, origin, budget, interests.

**Dependencies / access:** Supplier-approved package catalog, inclusions/exclusions, static or live inventory, agent CRM.

**Proposed backend flow:** Filter packages by destination, dates, budget and party; quote optional components separately; show itinerary, inclusions, cancellation, price basis; capture inquiry or make reservation.

**Logic / algorithm:** Score = destination/date eligibility first; then weighted budget fit, duration fit, preferences; do not rank unavailable packages as bookable. Quote = per-person items + per-booking fees + taxes; label assumptions.

**Proposed API:** `GET /v1/packages?destination=&date=&pax=; POST /v1/packages/{id}/quote; POST /v1/leads.`

**Module data:** `package, departure, package_component, quote, inquiry, lead_assignment.`

**Edge cases:** Per-person twin-sharing assumption, seasonal price, sold-out hotel, visa excluded, family ages.

**Acceptance tests:** Verify quote arithmetic, price validity, inclusions displayed and no silent substitutions.

### 09. Cab Booking and Fare Calculator

**Public example:** https://www.goibibo.com/  
**Public observation:** Goibibo publicly lists cab booking alongside other travel services.

**Inputs / UI:** Pickup/drop coordinates, one-way/return, date/time, vehicle, passengers and bags.

**Dependencies / access:** Routing/distance API, licensed cab fleet or aggregator inventory, supplier fare/toll rules.

**Proposed backend flow:** Geocode; compute route; calculate indicative estimate; collect vehicle/time; obtain supplier quote; disclose toll, parking, waiting and night charges; book only after final confirmation.

**Logic / algorithm:** estimate = base + km*per_km + minutes*per_min + toll_estimate + time_surcharge + tax - discount; apply minimum charge; quote expiry. Do not call estimate guaranteed final fare.

**Proposed API:** `POST /v1/cabs/estimate; POST /v1/cabs/quotes; POST /v1/cab-bookings.`

**Module data:** `route_quote, supplier_vehicle, fare_rule_version, reservation, driver_assignment.`

**Edge cases:** Airport zones, address mismatch, outstation minimum km, cancellation/driver no-show.

**Acceptance tests:** Golden tests for rounding, toll inclusion, timezone night rate and expiry; permission geolocation.

### 10. Flight Status Tracker

**Public example:** https://www.flightaware.com/live/  
**Public observation:** FlightAware provides a public live flight tracker; availability of details differs by source.

**Inputs / UI:** Flight number, local departure date, or airport and route.

**Dependencies / access:** Licensed flight status feed with scheduled/estimated/actual times; avoid unlicensed scraping.

**Proposed backend flow:** Resolve matching operating flight/date; ingest provider updates; display scheduled versus latest departure/arrival, cancellation and last update; show unknown where unavailable.

**Logic / algorithm:** Flight identity includes operating carrier, flight number, origin airport and service date; store timestamps UTC plus IANA airport zone; discard out-of-order data except explicit correction.

**Proposed API:** `GET /v1/flights/status?flight=&date=; GET /v1/airports/{iata}/departures.`

**Module data:** `flight_instance, flight_status_event, airport, provider_cursor.`

**Edge cases:** Code shares, flight number reused, terminal unavailable, divergent sources, DST.

**Acceptance tests:** Test codeshare resolution, event ordering, cross-midnight and stale-source warnings.

### 11. Visa Eligibility Checker

**Public example:** https://www.ivisa.com/visas  
**Public observation:** iVisa describes checking travel visa requirements based on nationality and destination.

**Inputs / UI:** Passport nationality, destination, residence, travel date, purpose, stay length, transit and optional existing visa.

**Dependencies / access:** Versioned rules from official government sources or licensed immigration data; expert review and dated citations.

**Proposed backend flow:** Evaluate exact passport/destination/purpose rules, exceptions and entry date; return visa-free/eVisa/advance visa/unknown with official link, source date and eligibility caveats.

**Logic / algorithm:** Rule engine predicates: nationality AND destination AND purpose AND date interval AND stay ≤ limit AND exceptions. If any required field unknown or conflicting rule → NEEDS_REVIEW, not an invented answer.

**Proposed API:** `POST /v1/visa/check {passport,destination,residence,purpose,arrival,days,transit}; response {decision,conditions,source_url,verified_at}.`

**Module data:** `visa_rule(id,conditions_json,effective_from,to,source_url,reviewed_at,confidence).`

**Edge cases:** Dual nationality, transit airside vs entry, residence exception, sudden rule changes.

**Acceptance tests:** Rule precedence, effective-date boundary, unknown data and official-source required.

### 12. Visa Document Checklist

**Public example:** https://uk.krosz.com/tools  
**Public observation:** Krosz lists visa eligibility and personalized document checklist tools.

**Inputs / UI:** Nationality, destination, visa type, employment category, travel dates, family members.

**Dependencies / access:** Versioned government/consulate checklist, translations and country-specific sources; professional review.

**Proposed backend flow:** Map profile to required, conditional and recommended documents; indicate authority source; accept completion status; remind about expiry but never claim acceptance guaranteed.

**Logic / algorithm:** Decision table maps (visa_type,applicant_profile,condition) → requirement; select highest specificity; annotate uncertainty and last_reviewed.

**Proposed API:** `POST /v1/visa/checklists; PATCH /v1/checklists/{id}/items/{item}; GET /v1/checklists/{id}.`

**Module data:** `checklist_template(version,source); requirement(condition,required_level); user_checklist(item,status).`

**Edge cases:** Minor travelling with one parent, employment variations, source ambiguity, expired passport.

**Acceptance tests:** Test conditional document visibility, rule versioning, consent before storing uploaded documents.

### 13. Travel Insurance Comparison

**Public example:** https://www.policybazaar.com/travel-insurance/  
**Public observation:** Policybazaar lists travel insurance and the protections offered by policies.

**Inputs / UI:** Origin, destinations, trip dates, traveler age, trip type, optional medical declarations on approved flow.

**Dependencies / access:** Licensed insurer quotes / authorized partner; policy wording, exclusions, claim channels; applicable IRDAI legal review.

**Proposed backend flow:** Capture minimum permitted inputs; request eligible quotes; display premium, cover, sublimits, deductibles, exclusions and policy links; user selects and completes insurer/authorized checkout.

**Logic / algorithm:** Normalize coverage with explicit currency and terms; rank only after hard requirement checks, then premium/coverage; UNKNOWN coverage cannot be treated as covered. Never calculate insurer premiums yourself as official quotes.

**Proposed API:** `POST /v1/insurance/quotes; GET /v1/insurance/plans/{id}; POST /v1/insurance/referrals.`

**Module data:** `quote_request, insurer_plan_version, quote, disclosure_version, partner_referral.`

**Edge cases:** Pre-existing conditions, adventure exclusions, visa-specific minimums, geo exclusions, data sensitivity.

**Acceptance tests:** Fixtures for exclusion shown before purchase, age boundary, expired quote and authorized redirect.

### 14. International eSIM Finder

**Public example:** https://matrix.in/  
**Public observation:** Matrix advertises eSIM country packages, compatibility checks and QR delivery subject to conditions.

**Inputs / UI:** Destination(s), dates, estimated data, eSIM-compatible unlocked device, preferred voice/SMS.

**Dependencies / access:** eSIM partner package/order APIs, supported network/coverage data, device compatibility catalog and KYC rules.

**Proposed backend flow:** Filter by country, validity, data and device compatibility; show speed caps, activation timing and whether voice/SMS included; reprice then partner order; securely deliver activation instructions.

**Logic / algorithm:** Eligible = coverage covers destinations AND validity ≥ trip length AND device compatible; sort by total payable price, with fair-use flags. Unknown compatibility is NOT compatible=true.

**Proposed API:** `GET /v1/esim/packages?country=&days=; POST /v1/esim/orders; GET /v1/esim/orders/{id}/instructions.`

**Module data:** `esim_package, device_model, esim_order, fulfillment_event, encrypted_activation_reference.`

**Edge cases:** KYC delays, one-time QR, incompatible locked phone, regional coverage, activation window.

**Acceptance tests:** Duplicate order idempotency, QR access authorization, expired offer, refund eligibility; never log activation code.

### 15. Currency Converter

**Public example:** https://www.xe.com/currencyconverter/  
**Public observation:** Xe shows currency conversion and distinguishes its mid-market reference rate from transfer rates.

**Inputs / UI:** Base currency, target currency, amount, optional conversion date.

**Dependencies / access:** Licensed FX reference rate provider; ISO currency precision and provider refresh timestamp.

**Proposed backend flow:** Fetch base rates; calculate cross-rate; display conversion, rate source, rate time and reference-only warning; optional rate watch alerts.

**Logic / algorithm:** if r[X] = units of X per 1 base, convert A→B = amount_A / r[A] * r[B]. Use Decimal; round for display using target currency minor-unit rules; show not equal to cash/card quote.

**Proposed API:** `GET /v1/fx/convert?from=INR&to=USD&amount=1000; GET /v1/fx/rates.`

**Module data:** `fx_snapshot(base,rates,observed_at,source); fx_alert(user,threshold,direction).`

**Edge cases:** Zero/negative amount, unsupported currency, stale rates, non-trading weekends, rounding.

**Acceptance tests:** Golden tests direct and cross rate, zero decimal currencies and stale warnings.

### 16. Airport Transfer Booking

**Public example:** https://airport.online/  
**Public observation:** Airport Online lists airport transfer and lounge services.

**Inputs / UI:** Airport, flight arrival/departure, pickup/drop, local date/time, passengers, luggage, vehicle.

**Dependencies / access:** Airport transfer aggregator / local operators, place search, schedules and cancellation terms.

**Proposed backend flow:** Validate location and local time; query supply; show full price, baggage capacity, meet point, waiting time, flight-delay rules; book after confirmation; send supplier voucher.

**Logic / algorithm:** pickup_at = flight_estimated_arrival + configurable buffer (default configurable, not universal); compare capacity and constraints before sorting; ensure timezone-aware event updates.

**Proposed API:** `POST /v1/transfers/search; POST /v1/transfer-bookings; POST /v1/transfer-bookings/{id}/change-request.`

**Module data:** `transfer_offer, airport_terminal, reservation, passenger_contact, supplier_voucher.`

**Edge cases:** Late flights, immigration delays, terminal change, late night, child seats.

**Acceptance tests:** Test daylight-saving transition, capacity, flight change notification and no supplier guarantee without confirmation.

### 17. Airport Lounge Finder

**Public example:** https://airport.online/  
**Public observation:** Airport Online lists lounge booking as a service.

**Inputs / UI:** Airport, terminal, departure/arrival side, date/time, passengers and eligibility/payment method.

**Dependencies / access:** Lounge provider catalog, opening hours, access rules, capacity/booking API.

**Proposed backend flow:** Search airport and terminal; filter by opening time and landside/airside; show eligibility, child fees, duration and entry terms; book paid pass or link to card issuer.

**Logic / algorithm:** Eligible = terminal match AND opening window overlaps intended stay AND access rules satisfied; unknown card eligibility marked UNKNOWN; verify overnight opening intervals.

**Proposed API:** `GET /v1/lounges?airport=&terminal=&datetime=; POST /v1/lounge-bookings.`

**Module data:** `lounge, opening_window, lounge_rule_version, quote, voucher.`

**Edge cases:** Terminal inaccessible, international/domestic restrictions, card denial, lounge full.

**Acceptance tests:** Overnight opening test; airport time conversion; card unknown; no guarantee for walk-in.

### 18. International Roaming Comparison

**Public example:** https://www.grabasim.com/roamingcosts  
**Public observation:** Graba SIM describes comparison of roaming bundles and published operator charges.

**Inputs / UI:** Home operator/plan, destination, duration, estimated data/voice/SMS, device.

**Dependencies / access:** Operator published terms or permitted feed, roaming tariff versions and eSIM offers.

**Proposed backend flow:** Show only matching home plan and destination; compute scenario cost for required data and duration; display activation method, rollover, throttling and out-of-bundle rates with source date.

**Logic / algorithm:** min_cost = minimum across eligible bundle combinations plus expected excess; small N use bounded dynamic programming across days/data; unsupported/unknown excess rate => UNKNOWN total, not free.

**Proposed API:** `POST /v1/roaming/compare {operator,destination,days,data_gb,voice_minutes}; GET /v1/roaming/plans/{id}.`

**Module data:** `roaming_plan, destination_coverage, allowance, tariff_version, source_verified_at.`

**Edge cases:** Pack valid on arrival vs activation, regional roaming, data fair use, pay-as-you-go shock.

**Acceptance tests:** Unit tests split-day boundaries, plan stacking permissions and missing excess tariff.

### 19. Attraction Ticket Booking

**Public example:** https://tourezee.com/  
**Public observation:** TourEzee lists attraction tickets, tours and transfers.

**Inputs / UI:** Destination, attraction, date, time slot, party composition and language.

**Dependencies / access:** Licensed attractions supplier API: availability, slot, child age, tickets, cancellation and voucher delivery.

**Proposed backend flow:** Search catalog, show inclusions and live slot inventory; select date/party; obtain final quote; pay and confirm with supplier; issue downloadable voucher after confirmation.

**Logic / algorithm:** Normalize product option = supplier_product + slot + variant + timezone; atomic hold/confirm where available; avoid overbooking by relying on supplier confirmation.

**Proposed API:** `GET /v1/activities; GET /v1/activities/{id}/availability; POST /v1/activity-bookings.`

**Module data:** `activity, product_option, slot_snapshot, booking, traveler, voucher.`

**Edge cases:** Age rules, non-refundable tickets, inventory changes, time zones, voucher delivery failure.

**Acceptance tests:** Concurrent last-seat test, duplicate webhook, invalid child age and delayed voucher retries.

### 20. Visa / Passport Photo Tool

**Public example:** https://openphotoid.com/  
**Public observation:** OpenPhotoId describes an open-source, browser-based passport-photo tool with checks.

**Inputs / UI:** Country/document type and user image, consent and output format.

**Dependencies / access:** Official photo size/background/head-position rules with versions; face landmark library; preferably local client processing.

**Proposed backend flow:** Load applicable rule; read image locally; check resolution, lighting and face count; align/crop using landmarks; allow manual review; export required dimensions/file size.

**Logic / algorithm:** face_box → eye midpoint → scale so head height fits policy range → center and crop → encode to requested pixels/KB; warn uncertain checks and never promise approval.

**Proposed API:** `POST /v1/photo-rules/resolve (or local rules JSON); photo processing can remain entirely in browser; upload only with explicit need/consent.`

**Module data:** `photo_rule(version,document,crop_dims,source); avoid storing original image by default.`

**Edge cases:** Multiple faces, tilted head, low resolution, lighting, mobile EXIF rotation, rule changes.

**Acceptance tests:** Golden image tests, no upload network test, pixel bounds, correct EXIF rotation, uncertainty disclaimer.

### 21. AI Itinerary Planner

**Public example:** https://triptrekr.com/home  
**Public observation:** TripTrekr describes day-by-day itinerary planning, shared expenses and AI planning.

**Inputs / UI:** Destination, dates, travelers, budget, pace, preferences, accessibility and fixed bookings.

**Dependencies / access:** Licensed place/opening-hours data, routing times, optional verified activities; LLM structured output optional.

**Proposed backend flow:** Retrieve actual places; eliminate closed/inaccessible/out-of-budget items; construct day schedule; add travel buffers and fixed reservations; allow user edits; verify every suggested entity and cost.

**Logic / algorithm:** Candidate ranking = interest fit − travel-time penalty − budget penalty; greedy insertion into available time windows or constraint solver; LLM proposes IDs only from retrieved results, deterministic validator checks.

**Proposed API:** `POST /v1/itineraries/generate; PATCH /v1/itineraries/{id}/items; POST /v1/itineraries/{id}/validate.`

**Module data:** `trip, day, itinerary_item, place_source, constraints, generation_version.`

**Edge cases:** Closed venues, transit delays, too many stops, hallucinated venues, inaccessible routes.

**Acceptance tests:** Fixtures for impossible schedule, time zone, fabricated place ID and user edited booked item.

### 22. Trip Budget Calculator

**Public example:** https://pack-lightly.com/tool/budget-calculator/  
**Public observation:** Pack Lightly describes a category-based trip budget calculator with editable estimates.

**Inputs / UI:** Dates or days/nights, people, rooms, destination, style, transport and user overrides.

**Dependencies / access:** Versioned destination benchmarks, FX reference rates, user-entered prices; distinguish live quotes from estimates.

**Proposed backend flow:** Estimate each category, expose quantity/unit cost and assumptions; let user override; compute group and per-person totals, contingency and low/high ranges.

**Logic / algorithm:** total = airfare*pax + room_rate*rooms*nights + food_day*pax*days + activities + transfers + visas + insurance + eSIM + contingency; no double-count shared costs.

**Proposed API:** `POST /v1/budgets/calculate; PATCH /v1/budgets/{id}; GET /v1/budgets/{id}.`

**Module data:** `budget, budget_line(quantity,unit,currency,source,override), fx_snapshot.`

**Edge cases:** Zero nights, child pricing, mixed currencies, missing benchmark, taxes.

**Acceptance tests:** Golden arithmetic tests, shared room rounding, foreign currency and missing estimate not treated as zero.

### 23. Flight Price-Drop Alerts

**Public example:** https://help.skyscanner.net/hc/en-us/articles/115002499829-How-do-I-set-up-or-cancel-email-price-alerts  
**Public observation:** Skyscanner states that signed-in users can track route/date price changes via email.

**Inputs / UI:** Origin/destination, travel dates, passengers, cabin, price threshold, channel, consent.

**Dependencies / access:** Permitted flight pricing/search feed, scheduled job queue, notification provider and suppression rules.

**Proposed backend flow:** Save exact comparable search; poll within provider quota; normalize total fare; notify on threshold or material drop; provide unsubscribe; link to live reprice.

**Logic / algorithm:** trigger = current_total <= target OR (last_notified−current)/last_notified ≥ configured_drop; dedupe on watch+price_bucket+cooldown; only compare same itinerary/currency/conditions.

**Proposed API:** `POST /v1/price-watches; GET /v1/price-watches; DELETE /v1/price-watches/{id}.`

**Module data:** `price_watch, price_observation, notification_delivery, consent.`

**Edge cases:** Cheapest fare changes baggage/route, provider quota, invalid email, expired journey.

**Acceptance tests:** Test threshold boundary, dedupe, expiry, unsubscribe, out-of-order delivery.

### 24. Baggage Allowance Checker

**Public example:** https://www.airindia.com/in/en/travel-information/baggage-guidelines/baggage-calculator.html  
**Public observation:** Air India offers a baggage calculator using booking reference and last name.

**Inputs / UI:** Airline, route, fare family, cabin, dates, passenger type/status; booking lookup only via authorized provider.

**Dependencies / access:** Airline baggage policy versions, fare conditions or authorized reservation details, codeshare handling.

**Proposed backend flow:** Resolve applicable policy by operating/marketing carrier and fare; show cabin and checked pieces, weight/dimensions and source; if insufficient booking data, return range or unknown.

**Logic / algorithm:** Rules ordered by specificity (ticket-specific > fare/route > default); do not assume universal codeshare rules; version and effective date are mandatory.

**Proposed API:** `POST /v1/baggage/resolve {airline,route,fare_family,cabin,date}; optional approved booking lookup.`

**Module data:** `baggage_rule, fare_family_mapping, policy_version, source_link.`

**Edge cases:** Multi-airline itinerary, weight vs piece, status allowance, sports gear, changing rules.

**Acceptance tests:** Test rule precedence, codeshare unknown, outdated policy, infant allowance and differing cabin dimensions.

### 25. Travel Expense Splitter

**Public example:** https://www.splitwise.com/  
**Public observation:** Splitwise describes group expenses, balances and settling up.

**Inputs / UI:** Group members, expense amount/currency, payer, participants, split type, payment records.

**Dependencies / access:** Application ledger, FX source optional; no payment gateway needed just to record settlements.

**Proposed backend flow:** Create expense; split equally/exact/percentage; allocate minor-unit remainder deterministically; calculate per-user balances; record settlement separately from actual external transfer.

**Logic / algorithm:** net[user] = paid − owed; sum(net)=0 per currency. For suggestions, match largest debtor/creditor greedily until balances zero; valid settlement, not guaranteed globally minimum transaction count.

**Proposed API:** `POST /v1/groups; POST /v1/groups/{id}/expenses; GET /v1/groups/{id}/balances; POST /v1/settlements.`

**Module data:** `group, membership, expense, expense_share, settlement, currency.`

**Edge cases:** Unequal shares, editing a settled expense, forex rounding, user leaves, offline edits.

**Acceptance tests:** Property tests sum(net)=0, minor-unit exactness, no negative settlement and permission checks.

### 26. Trip Document Organizer

**Public example:** https://tripprudent.com/  
**Public observation:** Trip Prudent describes organizing flights, bookings and travel documents.

**Inputs / UI:** Manual trip details, optional uploads or forwarded booking emails, explicit sharing permissions.

**Dependencies / access:** Object storage with encryption and signed URLs; OCR/parser optional; email ingest with verified ownership.

**Proposed backend flow:** Create trip; upload or forward confirmation; scan file; extract proposed fields with confidence and request user confirmation; attach original and user-approved event to itinerary; share by role.

**Logic / algorithm:** extract → validate fields → duplicate candidate match by provider+reference+date → user confirms → persist; never execute actions from document text.

**Proposed API:** `POST /v1/trips; POST /v1/documents/upload-url; POST /v1/documents/{id}/extract; POST /v1/trips/{id}/shares.`

**Module data:** `trip, trip_member, document_metadata, encrypted_object_key, extracted_field, audit_event.`

**Edge cases:** Malware, password-protected PDF, OCR errors, malicious prompt content, revoke share.

**Acceptance tests:** IDOR tests, signed URL expiry, file content validation, permission revoke and deletion.

### 27. Flight Delay and Cancellation Alerts

**Public example:** https://www.plot.travel/features/flight-alerts  
**Public observation:** Plot describes flight alerts for schedule changes, delays and cancellations.

**Inputs / UI:** Flight identity, travel date, channels, event preferences and explicit notification consent.

**Dependencies / access:** Licensed status update feed/webhooks or compliant polling; push/email/SMS gateway.

**Proposed backend flow:** Watch flight; compare provider events; send user only meaningful changes; surface source, updated time and deep link; end monitoring after trip.

**Logic / algorithm:** Normalize events; event fingerprint = flight_instance + event_type + new_value + event_version; dedupe and order; escalate cancellation immediately while rate-limiting repeated noisy delay updates.

**Proposed API:** `POST /v1/flight-watches; DELETE /v1/flight-watches/{id}; POST /v1/hooks/flight-provider.`

**Module data:** `flight_watch, flight_event, alert_rule, notification_attempt.`

**Edge cases:** Out-of-order feed events, code-share duplication, cancelled then reinstated, quiet hours.

**Acceptance tests:** Replay same webhook 10 times → one alert; correction event; unsubscribe and deliverability failure.

### 28. Travel Packing Checklist

**Public example:** https://www.packpnt.com/  
**Public observation:** PackPoint says lists are based on trip length, destination weather and activities.

**Inputs / UI:** Destination, trip dates/duration, weather, activities, user preferences, laundry frequency.

**Dependencies / access:** Maintained checklist templates and licensed weather forecast; no account required for basic local use.

**Proposed backend flow:** Start with base essentials; apply duration/laundry caps; add weather and activity items; allow users to customize/check off and share.

**Logic / algorithm:** underwear = min(days, laundry_interval + buffer) configurable; add rain gear if forecast rain risk exceeds threshold; if weather unavailable display generic seasonal fallback explicitly.

**Proposed API:** `POST /v1/packing-lists/generate; PATCH /v1/packing-lists/{id}/items; GET /v1/packing-lists/{id}.`

**Module data:** `template, template_rule, packing_list, packing_item, checked_status.`

**Edge cases:** Forecast too far out, infant needs, medical items, shared versus personal items.

**Acceptance tests:** Deterministic generation, forecast missing, quantity caps, list edits and share permission.

### 29. Local Experiences Finder

**Public example:** https://tourezee.com/  
**Public observation:** TourEzee describes city tours, attraction tickets and experiences.

**Inputs / UI:** City, dates, group, interests, price range, accessibility, language.

**Dependencies / access:** Tours/activities catalog and availability partner; licensed places content and geolocation.

**Proposed backend flow:** Filter options by date, opening hours, language, mobility, cancellation and budget; rank; show true slot price and partner/booking terms; link or book.

**Logic / algorithm:** rank = interest_similarity + verified quality signals − distance/time − price penalty; sponsored placements labeled; no made-up reviews or confirmed availability.

**Proposed API:** `GET /v1/experiences?city=&date=&category=; GET /v1/experiences/{id}/availability; POST /v1/experience-referrals.`

**Module data:** `experience, provider_product, slot, category, attribution.`

**Edge cases:** Weather closures, inaccessible tour, age restrictions, review licensing, time slot mismatch.

**Acceptance tests:** Availability filters, sponsored label, currency rounding and empty results with safe alternatives.

### 30. Travel Concierge

**Public example:** https://play.google.com/store/apps/details?hl=en_IN&id=com.pickyourtrail  
**Public observation:** Pickyourtrail app listing describes personalized planning and an on-trip concierge.

**Inputs / UI:** Destination, dates, group, budget, constraints and requested level of human service.

**Dependencies / access:** CRM/case management, agent availability, communication channels, licensed booking providers; optional LLM assist.

**Proposed backend flow:** Collect structured brief; auto-draft options from verified suppliers; agent reviews; ask user to approve itinerary/price; route questions to support; track every supplier action and outcome.

**Logic / algorithm:** Lead triage = urgency + travel date + complexity; SLA timers based on published staffing hours; AI retrieval can suggest but no payment, promise or booking without verified action and user approval.

**Proposed API:** `POST /v1/concierge/cases; POST /v1/concierge/cases/{id}/messages; POST /v1/concierge/cases/{id}/approve.`

**Module data:** `case, message, assignment, proposal, approval, supplier_action, SLA_event.`

**Edge cases:** No agent available, emergency outside staffing, ambiguous approval, high-risk medical/visa advice.

**Acceptance tests:** Approval guard test, no fabricated live availability, handoff failure and escalation log.

## 4. Practical cross-module examples

### A. Expense splitting — pseudocode with correct currency accounting

```text
function equal_split(amount_minor, member_ids):
    assert amount_minor >= 0 and len(member_ids) > 0
    ids = stable_sort(member_ids)
    base, remainder = divmod(amount_minor, len(ids))
    shares = {id: base + (1 if position < remainder else 0) for position,id in enumerate(ids)}
    assert sum(shares.values()) == amount_minor
    return shares

function balances(expenses, settlements):
    for expense in expenses:
        net[expense.currency][expense.payer] += expense.total_minor
        for share in expense.shares:
            net[expense.currency][share.member] -= share.amount_minor
    # A payer-to-payee settlement reduces payer debt and payee credit.
    for s in settlements:
        net[s.currency][s.from_user] += s.amount_minor
        net[s.currency][s.to_user] -= s.amount_minor
    assert sum(net per currency) == 0
```

Example: ₹1,000.00 = 100,000 paise split across 3 members => 33,334 / 33,333 / 33,333 paise. If A paid it all, net A = +66,666; B = −33,333; C = −33,333. Separate currency ledgers unless every member agrees to an explicit FX conversion and its timestamp.

### B. Price watch — pseudocode

```text
for watch in active_watches_due_now:
    if watch.trip_date < today: expire(watch); continue
    quote = authorized_provider.search_same_criteria(watch)
    if quote is unavailable or quote.expired: record_unknown(); continue
    if quote.currency != watch.currency or quote.fare_attributes != watch.fare_attributes:
        mark_not_comparable(); continue
    if threshold_crossed(quote.total_minor, watch.target_minor) and
       no_recent_identical_notice(watch, quote):
        enqueue_notification_after_consent_check(watch, quote)
```

Supplier polling intervals, thresholds and cooldown are configuration—not statements about a competitor or live fare. A changed fare is not a guaranteed bookable fare; link to refresh.

### C. Visa rule engine — pseudocode

```text
rules = rules_active_on(travel_date, nationality, destination, purpose)
candidates = evaluate_specific_conditions(rules, residency, transit, stay_days)
if candidates ambiguous OR required_input_missing OR source_expired:
    return {decision: "NEEDS_REVIEW", official_link, verified_at}
return {decision: best_specific_rule, conditions, official_link, verified_at}
```

### D. Supplier reservation and reconciliation

```text
require user approval of final terms and valid quote
order = create_or_get_idempotent_order(user, idempotency_key)
payment = create_gateway_order(order)
on verified gateway event:
    record_event_once(event_id)
    if payment settled and order not confirmed:
        result = supplier.book(order, stable_supplier_key)
        if result confirmed: persist voucher + mark CONFIRMED
        elif result explicitly rejected: mark FAILED; start refund policy
        else: mark RECONCILIATION_REQUIRED; check supplier status; alert operations
```

Never issue a fake ticket or send another purchase when an uncertain operation could have succeeded. Some suppliers require a hold before payment; implement their agreed flow instead of assuming all suppliers work alike.

## 5. Suggested phased delivery and ownership

**Phase 0 — discovery / access:** Confirm 30 modules and priority with owner; talk to 10–20 target users; get current provider quotes, licensing and API sandbox access; privacy/legal review; decide which modules redirect instead of checkout. Outputs: approved scope, contract matrix, operating hours, acceptance criteria and source-owner.

**Phase 1 — core platform:** account/guest mode, locale, audit, consent, common error handling, trip model, provider adapters, admin CMS for sources, observability, notifications and QA infrastructure. Standalone first: 15, 20, 22, 25, 28 using a permitted FX feed and official policy rules where applicable.

**Phase 2 — discovery and referrals:** 5, 6, 8, 9, 11, 12, 14, 17, 18, 19, 21, 23, 29 with provider contracts; route users to partners until deeper integration is approved.

**Phase 3 — live operations:** 1–4, 7, 10, 13, 16, 24, 26, 27, 30 depending on licensed data, ticketing approval, support staffing and reconciliation readiness. This order is suggested, not a promise of launch time.

Owners: product manager defines rules/UX; legal and partnerships approve providers; backend owns adapters, payments and data; frontend owns accessible flows; QA owns contract/concurrency and privacy tests; ops owns support, supplier discrepancies, source review and incident escalation.

### Definition of done for every module

1. Public example/source and proposed feature boundary documented; source verification date shown.
2. API contracts, storage schemas, authorization, failure/unknown behavior and deletion defined.
3. No expired/unconfirmed offer treated as purchasable; payments and provider bookings reconciled.
4. Tests for happy path, validation, provider outage, stale data, race conditions, localization and accessibility pass.
5. Analytics and operational dashboard ready; legal/provider approvals signed; user-facing help and escalation available.
6. Any AI output traceable to data and visibly uncertain; no hidden automated purchase or sharing.

## 6. Research and integration references

All example links appear in their respective modules; they are official/public descriptions, not proof of hidden implementation. Additional primary references:

- Amadeus flight search, pricing and booking tutorial: https://raw.githubusercontent.com/amadeus4dev/developer-guides/master/docs/resources/flights.md
- Airalo partner API documentation and access requirements: https://developers.partners.airalo.com/quick-start-2508979f0
- Google Maps Routes API reference: https://developers.google.com/maps/documentation/routes/reference/rest/v2/TopLevel/computeRoutes
- Payment webhooks, validation and replay safety: https://razorpay.com/docs/webhooks/validate-test
- Railway agent authorization rules: https://contents.irctc.co.in/en/Rules%20%26%20Regulations%20for%20the%20Agents.pdf
- IRDAI information on insurance web aggregators: https://irdai.gov.in/web/guest/insurance-web-aggregators
- India DPDP Rules and enforcement timeline documents: https://www.meity.gov.in/documents/act-and-policies/digital-personal-data-protection-rules-2025-gDOxUjMtQWa

**Handoff note:** Before coding, convert each module's proposed API text into an OpenAPI schema, write provider-specific mapping documents after actual onboarding, and obtain product-owner approval of exact UI, fees, market and privacy policy. This blueprint is a starting specification, not a substitute for credentials, supplier contracts, legal review, production access or verified engineering estimates.
