# Partners, affiliate networks and cashback

## Provider modes (Admin → Providers → Display mode)

| Mode | Shows | Needs | Cashback |
|---|---|---|---|
| `link` (default) | "Check price on partner site", pre-filled when a search URL template exists | Website URL, optional search URL template | Never |
| `affiliate` | Same link, but through your tracking template | Tracking template with `{click_id}` sub-id + `{target}` | Only if **cashback eligible** is ticked |
| `api` | Live prices with time stamp | Official API base URL + key (and an adapter that understands the response) | Only if **cashback eligible** is ticked |

Tick **cashback eligible** only after both are true:
1. a test booking shows your sub-id/click id in the network's report (tracking works), and
2. the program's terms allow cashback / incentivised traffic.

Cashback can never exceed the commission (the calculator caps it).

## Search URL templates

Per category, e.g. Booking.com hotels:
`https://www.booking.com/searchresults.html?ss={city}&checkin={checkin}&checkout={checkout}&group_adults={adults}&no_rooms={rooms}`

Placeholders: `{city}` `{destination}` `{origin}` `{checkin}` `{checkout}` `{date}` `{return_date}`
`{travellers}` `{adults}` `{rooms}`. Values are URL-encoded. Only Booking.com and Agoda templates are
seeded; test each template with a real search after deployment because partners change URLs.
Without a template the user lands on the partner's home page.

## Tracking templates

Placeholders: `{target}` (the partner URL above, URL-encoded), `{click_id}` (our unique click id —
pass it as the network's sub-id), `{host}`, `{offer_ref}`.

- **Travelpayouts**: use the link format from your dashboard and put `{click_id}` in the SubID
  parameter. Bookings can be read from the Travelpayouts statistics API and turned into postbacks.
  Note Travelpayouts' rule that many brands accept cashback projects only from about 20,000 monthly
  active users; register the project type honestly.
- **EarnKaro**: its "Profit Links" are made for sharing. Check in your dashboard whether you can add
  a sub-id per link and see it in reports. Without a per-click sub-id, cashback cannot be attributed
  automatically; keep such partners in `affiliate` mode **without** cashback, or credit cashback only
  through a manual claim checked against the EarnKaro report.
- **Cuelinks / direct programs**: same pattern; most support a `subid` parameter.

## Postbacks (automatic cashback)

`POST /api/v1/postback/{network-slug}` with an HMAC signature (`X-Signature` header, secret per
network in Admin → Affiliate networks). Payload: `provider` (slug), `click_id` (or `subid`), `booking_ref` (or `order_id`),
`amount`, `commission`, `currency`, `status`. Networks that cannot sign requests need a small relay that pulls
their report API and posts signed payloads.

## Partner / sponsor applications

`/partners` → apply (listing or sponsorship) → pay the review fee → admin review → approve creates a
**Sponsored** listing (search, planner, guides, home). Fee: Settings → sponsors
(`sponsor.fee_enabled`, `sponsor.fee_amount`, `sponsor.fee_currency`, default USD 9).

Payments: Razorpay (Orders API + checkout signature + webhook; USD requires International Payments on
your Razorpay account) and PayPal (Orders v2, capture on return). Keys in Settings → payments.
Razorpay webhook URL: `https://trivcash.com/api/v1/payments/razorpay/webhook`, events `order.paid`
and `payment.failed`.

Hotels and operators can share API/booking-engine details in the application. Connect a live API
only after approval and a written agreement; store credentials in the provider's encrypted config,
never in the application text.
