# Free travel tools — API v1 contract

Base: `https://trivcash.com/api/v1`. Same envelope, errors and rules as `04-MOBILE-API.md`
(`{data, meta}` / `{error:{code,message,fields,request_id}}`). All tools are free. Every tool is
also a web page at `https://trivcash.com/tools/{slug}`.

Tool `kind` decides how a client renders it:

| kind | What it does | Endpoint(s) |
|---|---|---|
| `partner` | Form → pre-filled links to partner / official sites | `POST /tools/{slug}/partners` |
| `search` | Live prices (if a partner API is connected) + partner links | `GET /search?category={search_category}…` |
| `calculator` | Computed on our server, fully working without any partner | engine-specific (below) |
| `data` | Admin-verified reference data (visa rules, baggage, lounges, roaming packs) | `GET /tools/{slug}/data` |
| `photo` | Runs in the browser only (image never uploaded) | open `web_url` |
| `planner` | AI trip planner | `POST /planner/generate` |
| `organizer` | Trips (bookings, documents refs) | `/trips` endpoints |
| `alerts` | Flight price-drop alerts (needs sign-in) | `/tools/price-alerts` |
| `concierge` | Request a human-planned trip | `POST /tools/concierge` |
| `packages` | Holiday packages: partner links + sponsored + concierge | `GET /search?category=packages…` |

## Objects

**ToolSummary** `{ slug, name, group, group_label, icon, kind, engine|null, search_category|null, summary, web_url }`

**Tool** = ToolSummary + `{ h1, answer, how_to:[string], faqs:[{q,a}], fields:[Field], official_sources:[{label,url}], disclaimer, related:[ToolSummary], live_ready:bool }`
- `live_ready` — for `search`/`alerts` tools: true when a live price API is connected.

**Field** `{ key, label, type: "text"|"number"|"date"|"select"|"city"|"airport"|"country", required, placeholder|null, pattern|null, options:[{value,label}]|null, min|null, max|null }`

**PartnerLink** — same object as in `04-MOBILE-API.md` (`provider_name, go_url, cashback_eligible, cashback_label, note, mode`).

## Endpoints

| Method | Path | Body / query | Returns |
|---|---|---|---|
| GET | `/tools` | – | `[ToolSummary]` + `meta.groups:[{key,label,icon}]` |
| GET | `/tools/{slug}` | – | `Tool` |
| POST | `/tools/{slug}/partners` | `{ vars: { <field key>: value } }` | `{ partners:[PartnerLink], sponsored:[SponsoredListing] }` |
| GET | `/tools/{slug}/data` | any field keys as filters, e.g. `?destination=Thailand` | `{ fields:[Field], entries:[{ id, title, data:{key:value}, source_url, verified_at }] }` |
| GET | `/tools/currency/rates` | `base=INR` | `{ base, date, source, rates:{CODE:number} }` |
| GET | `/tools/currency/convert` | `from, to, amount` | `{ from, to, amount, rate, result, date, source, disclaimer }` |
| POST | `/tools/budget` | see below | `{ currency, lines:[{key,label,amount}], total, per_person, per_day, assumptions:[string] }` |
| POST | `/tools/split` | see below | `{ currency, members:[{name,paid,owed,net}], settlements:[{from,to,amount}], total }` |
| POST | `/tools/packing` | `{ destination, start_date?, days, activities:[string], laundry_every_days?, travellers? }` | `{ weather:{source,summary,days:[{date,t_min,t_max,rain_chance}]}|null, groups:[{key,label,items:[{title,qty|null}]}] }` |
| POST | `/tools/cab-fare` | `{ origin?, destination?, distance_km?, trip: "one_way"|"round_trip", days?, night?:bool }` | `{ distance_km, distance_source:"user"|"estimated", estimates:[{vehicle,label,seats,low,high}], notes:[string] }` |
| GET | `/tools/price-alerts` (auth) | – | `[PriceAlert]` |
| POST | `/tools/price-alerts` (auth) | `{ origin, destination, depart_month: "YYYY-MM", target_price }` | `PriceAlert` (201) |
| DELETE | `/tools/price-alerts/{id}` (auth) | – | `{ ok:true }` |
| POST | `/tools/concierge` | `{ name, email, phone?, destination, travel_dates?, travellers?, budget?, message }` | `{ ok:true, reference }` |
| GET | `/home/fares` | – | `{ routes:[{ origin, destination, label, offers:[Offer] }], fx:{ base:"INR", date, source, rates:{USD,EUR,GBP,AED?,THB,SGD} } }` |

**Budget body** `{ currency:"INR", days, nights, travellers, rooms, flight_per_person, stay_per_night, food_per_person_per_day, local_transport_per_day, activities_total, visa_per_person, insurance_per_person, esim_total, shopping_total, contingency_percent }` — all numbers ≥ 0; missing = 0.

**Split body** `{ currency, members:[string], expenses:[{ title, amount, paid_by, split_between:[string] }] }` — equal split among `split_between` (all members when empty). Amounts are rounded to paise; any rounding remainder goes to the payer.

**PriceAlert** `{ id, origin, destination, depart_month, target_price, currency, last_price|null, last_checked_at|null, last_notified_at|null, is_active }`

## Client rules
- Show `disclaimer` and `official_sources` on every tool.
- Estimated values (cab fare, budget, AI) must be labelled "Estimate".
- Exchange rates are reference rates (source + date shown), not card/cash rates.
- Open all `go_url` / official links in the system browser.
