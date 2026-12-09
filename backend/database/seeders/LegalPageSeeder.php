<?php

namespace Database\Seeders;

use App\Models\LegalPage;
use Illuminate\Database\Seeder;

/**
 * First drafts of every legal page (Markdown, admin-editable in Admin → Legal pages).
 * Version "0.9-draft" marks them for review by a qualified lawyer before launch.
 * Placeholders such as {{legal_name}} are filled from Admin → Settings → business.
 * Existing pages are never overwritten.
 */
class LegalPageSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->pages() as $slug => [$title, $summary, $body]) {
            LegalPage::firstOrCreate(['slug' => $slug], [
                'title' => $title,
                'summary' => $summary,
                'body' => trim($body),
                'version' => '0.9-draft',
                'effective_at' => now()->toDateString(),
                'is_published' => true,
            ]);
        }
    }

    private function pages(): array
    {
        return [
            'terms' => ['Terms of Use', 'The rules for using {{site_name}}, its trip planner, cashback and partner links.', <<<'MD'
These Terms of Use ("Terms") govern your use of {{domain}}, the {{site_name}} mobile app and related services ("Services"), operated by {{legal_name}}, {{address}} ("we", "us"). By using the Services you agree to these Terms. If you do not agree, please do not use the Services.

## 1. What {{site_name}} is — and is not
- {{site_name}} is a travel **comparison, planning and cashback** platform. We show travel options from third-party partners (such as hotels, airlines, online travel agencies, bus, train, cab and activity providers).
- **We do not sell, book or operate any travel service.** When you choose an option, you are sent to the partner's website or app. Your booking, payment, ticket, cancellation and refund are a contract between you and that partner, under the partner's terms.
- We are not a travel agent and do not act on your behalf with partners.

## 2. Prices and information
- Prices marked with a time stamp come from a partner's official API at that time and **may change**. The final price is the one shown on the partner's site.
- For many partners we do not show a price; you check it on the partner's site.
- AI trip plans, budget figures and suggestions are **estimates for planning only**. Check timings, opening hours, prices, visa and safety requirements yourself before you travel.

## 3. Your account
- You must be at least 18 years old to create an account and earn cashback.
- Keep your sign-in codes and devices secure. You are responsible for activity on your account.
- One account per person. We may suspend accounts that use false information, automation, or fraud.

## 4. Cashback
Cashback is governed by the [Cashback Terms](/cashback-terms). In short: it applies only to options marked as cashback-eligible, only after the partner confirms your booking, and it can be reversed if the booking is cancelled or the partner rejects it.

## 5. Sponsored content
Some listings are paid placements. They are always labelled **"Sponsored"**. See [Sponsor & Partner Terms](/sponsor-terms).

## 6. Acceptable use
You must not: scrape or copy the Services at scale; interfere with security or rate limits; create fake clicks, bookings or referrals; upload unlawful content; or use the Services to violate any law.

## 7. Intellectual property
The {{site_name}} name, logo, software and content belong to us or our licensors. Partner names and logos belong to their owners and are used only to identify them.

## 8. Disclaimers and liability
The Services are provided "as is". To the extent permitted by law, we are not liable for partner services, partner pricing, cancellations, delays, or losses arising from travel booked with partners, and our total liability for any claim relating to the Services is limited to the cashback amount in dispute or INR 1,000, whichever is higher. Nothing in these Terms limits liability that cannot be limited under Indian law.

## 9. Changes and termination
We may update these Terms. Material changes will be notified on the site or by email. You may stop using the Services at any time; we may suspend or close accounts that breach these Terms.

## 10. Law and disputes
These Terms are governed by the laws of India. Courts at the city of our registered office have jurisdiction, subject to your rights as a consumer. Please contact our [Grievance Officer](/grievance) first so we can try to resolve any issue.

Contact: {{support_email}}
MD],

            'privacy' => ['Privacy Policy', 'What personal data {{site_name}} collects, why, and your rights under India\'s DPDP Act, 2023.', <<<'MD'
This Privacy Policy explains how {{legal_name}} ("we") processes personal data when you use {{domain}} and the {{site_name}} app. We act as a Data Fiduciary under the Digital Personal Data Protection Act, 2023 (DPDP Act).

## 1. Data we collect
| Data | Why | Basis |
|---|---|---|
| Email and/or mobile number, name | Create your account, sign you in with one-time codes, contact you about your account | Your consent / to provide the service |
| Trips you save (destinations, dates, itinerary text, budget, checklist, booking reference text you choose to add) | Provide the free trip organiser | Consent |
| Partner clicks (time, partner, category, a random click id) | Track bookings for cashback and prevent fraud | Consent / legitimate use for the service you requested |
| Booking confirmations sent by partners (booking value, status, partner reference) | Calculate and pay cashback | Consent |
| KYC and payout details (PAN, UPI id or bank details) — only if you withdraw cashback | Pay you and meet legal/tax obligations | Legal obligation |
| Support messages | Help you | Consent |
| Usage data (pages, coarse device type, traffic source, a random first-party visitor id) | Improve the product and measure features | Legitimate use; you can block cookies |

We do **not** store passport scans or ticket files in the trip organiser, and we do not sell personal data.

## 2. AI features
Trip-planner requests (destination, dates, budget, interests, notes) are sent to the AI model providers we use to generate a plan. Do not include sensitive personal data in planner notes. Providers are contractually or by their terms not permitted to use API data to identify you; we do not send your name, email or phone with planner requests.

## 3. Sharing
- **Travel partners**: when you click a partner, the partner receives the click id needed to attribute the booking. Partners process your booking data under their own privacy policies.
- **Service providers**: hosting, email/SMS/WhatsApp delivery, payment processors (for partner fees and payouts), analytics and AI processing — only as needed.
- **Authorities**: when required by law.

## 4. Retention
Account data is kept while your account is active. Analytics events are deleted after 13 months; AI usage logs after 6 months. Financial records (cashback, withdrawals, payments) are kept as long as tax and accounting laws require.

## 5. Your rights
You can ask to access, correct, or erase your personal data, withdraw consent, and nominate another person to exercise your rights. Email {{grievance_email}}. We respond within the timelines required by law. If you are not satisfied, you may complain to the Data Protection Board of India.

## 6. Security
We use encryption in transit (HTTPS), encryption at rest for secrets and payout details, access controls with audit logs, and rate limits. No system is perfectly secure; tell us at {{support_email}} if you find a vulnerability.

## 7. Children
The Services are not intended for children under 18. We do not knowingly collect their data.

## 8. Contact
Grievance Officer: {{grievance_name}}, {{grievance_email}}. Address: {{address}}.
MD],

            'cookies' => ['Cookie Policy', 'The cookies and similar technologies {{site_name}} uses.', <<<'MD'
We use a small number of cookies:

| Cookie | Purpose | Duration |
|---|---|---|
| Session and security (`*_session`, `XSRF-TOKEN`) | Keep you signed in and protect forms | Session / up to 2 weeks with "remember me" |
| `t_click` | Remember the partner click id so a booking can be credited to you | 30 days |
| `tc_vid` | Random first-party id to count unique visitors (no personal data) | 12 months |
| Optional analytics (Google Analytics / Umami), if enabled | Aggregate usage statistics | As set by the provider |

Partner websites you visit set their own cookies under their own policies; affiliate tracking cookies are what allow cashback to be credited. You can block or delete cookies in your browser; blocking `t_click` or partner cookies may stop cashback from tracking.
MD],

            'disclaimer' => ['Disclaimer', 'Important limits on prices, AI plans and partner services.', <<<'MD'
- {{site_name}} compares and links to travel partners. **We do not sell or book travel** and are not responsible for partner services, prices, availability, cancellations or refunds.
- Prices change constantly. A price shown with a time stamp was received from the partner's API at that time; the partner's site shows the final price.
- AI-generated itineraries and budgets are suggestions and estimates. They can contain mistakes. Verify timings, opening days, prices, distances, visa, health and safety information from official sources before travelling.
- Travel guides are general information, not professional advice.
- Sponsored listings are paid and labelled "Sponsored". A sponsorship is not an endorsement or a quality guarantee.
MD],

            'affiliate-disclosure' => ['Affiliate Disclosure', 'How {{site_name}} earns money.', <<<'MD'
{{site_name}} is free for travellers. We earn money in these ways:

1. **Affiliate commission.** When you book with some partners through our links, the partner (or an affiliate network such as Travelpayouts, EarnKaro or Cuelinks) pays us a commission. You pay the partner's normal price. Where we can track it, we share part of this commission with you as cashback.
2. **Sponsored listings.** Businesses can pay to be reviewed and shown as clearly labelled "Sponsored" listings.
3. **Partner application fees.** Businesses pay a one-time review fee ({{sponsor_fee}}) to apply for a listing or sponsorship.

Commission never changes the price you pay. Partners without a commission relationship are still shown, marked "No cashback on this option", so you can compare honestly.
MD],

            'cashback-terms' => ['Cashback Terms', 'When cashback is earned, confirmed, withdrawn or reversed.', <<<'MD'
## 1. When you earn cashback
- Only on options shown with a **cashback badge**, booked in the same browser/app session right after clicking our link, without using other cashback or coupon sites in between.
- Cashback is a share of the commission the partner pays us. If the partner pays us nothing, there is no cashback.
- The amount shown before booking is an **estimate**. The final amount is based on the confirmed booking value reported by the partner.

## 2. Status of your cashback
1. **Pending** — the partner reported your booking.
2. **Confirmed** — the partner confirmed it after your stay/travel date (this can take 30–90 days depending on the partner).
3. **Withdrawable** — {{hold_days}} days after confirmation (protects against late cancellations).
4. **Paid** — sent to your UPI/bank/PayPal.
5. **Rejected** — the booking was cancelled, modified, refunded, not tracked, or the partner rejected it.

## 3. Withdrawals
- Minimum withdrawal: ₹{{min_withdrawal}}. KYC (name and PAN) is required before the first withdrawal.
- Applicable taxes may be deducted where required by law.
- Payouts are processed after review, usually within 7 working days.

## 4. Missing cashback
If a booking does not appear within 7 days, open a support ticket with the partner booking id and a screenshot of the confirmation. We will raise it with the partner; the partner's decision is final.

## 5. Abuse
Fake bookings, self-referrals, multiple accounts or automated clicks lead to rejection of cashback and account suspension.
MD],

            'refund' => ['Cancellation & Refund Policy', 'Refunds for travel bookings are handled by partners. Refund rules for partner fees.', <<<'MD'
## Travel bookings
{{site_name}} does not take payment for travel. **Cancellations and refunds for hotels, flights, trains, buses, cabs, activities and packages are handled by the partner you booked with**, under that partner's policy. If your booking is cancelled or refunded, related cashback is reversed.

## Partner application fee
- The partner/sponsor application review fee ({{sponsor_fee}}) pays for manual review and is **non-refundable once the review has started**.
- If you were charged twice, or the payment succeeded but your application did not reach us, email {{support_email}} within 30 days with the payment reference; we will refund duplicate or failed-submission charges to the original payment method.
- Approval is not guaranteed by payment.

## Cashback withdrawals
A withdrawal that fails (for example wrong UPI id) is returned to your {{site_name}} wallet.
MD],

            'sponsor-terms' => ['Sponsor & Partner Terms', 'Terms for businesses applying for listings or sponsorship on {{site_name}}.', <<<'MD'
## 1. Application and fee
- Businesses apply through [Partner with us](/partners). A one-time review fee of {{sponsor_fee}} is charged at submission (we may change the fee for future applications).
- The fee covers review only. **Payment does not guarantee approval.** The fee is non-refundable once review has started (see the [Refund Policy](/refund)).

## 2. Review
We check that the business is real and legally operating, the information is accurate, the landing page works and is safe, and the offer is appropriate for travellers. We may ask for documents (registration, GSTIN, licences) and may reject applications at our discretion.

## 3. Listings and sponsorship
- Approved listings are labelled **"Sponsored"** wherever shown.
- We decide placement, design and rotation. Impressions and clicks are counted by us; numbers are provided for information.
- You must keep prices, availability and contact details accurate and honour what your landing page offers. Bookings and payments happen on your own systems; you are responsible for them, for taxes, and for customer service.

## 4. Content
You grant us a licence to display the name, description and images you provide. You confirm you have the rights to them and that they are lawful and not misleading.

## 5. API or data integration
If you share an API or booking-engine access, you confirm you are authorised to do so. Credentials are stored encrypted and used only to show your availability and prices.

## 6. Removal
We may pause or remove a listing that receives serious complaints, becomes inaccurate, or breaches these terms or the law.
MD],

            'grievance' => ['Grievance Redressal', 'How to raise a complaint with {{site_name}}\'s Grievance Officer.', <<<'MD'
In line with the Information Technology (Intermediary Guidelines and Digital Media Ethics Code) Rules, 2021 and the Digital Personal Data Protection Act, 2023, you can contact our Grievance Officer:

- **Name:** {{grievance_name}}
- **Email:** {{grievance_email}}
- **Address:** {{legal_name}}, {{address}}

Please include your registered email or mobile number, a description of the issue, and any booking or ticket references. We acknowledge complaints within 24 hours and aim to resolve them within 15 days.

For cashback and account questions you can also open a support ticket from your dashboard.
MD],
        ];
    }
}
