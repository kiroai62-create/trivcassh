# SEO, AEO and GEO on TrivCash

**SEO** = rank in Google/Bing. **AEO** = be the direct answer (featured snippets, "People also ask").
**GEO** = be cited by AI assistants (ChatGPT search, Perplexity, Gemini, Copilot, Claude).
No site can guarantee placement in any of these; the platform is built so that good content can win.

## Implemented in code

| Area | What | Where |
|---|---|---|
| Titles & descriptions | Per page, set by controllers through `Seo` | `app/Services/Seo/Seo.php`, `partials/seo.blade.php` |
| Canonical URLs | Without tracking parameters; search result pages canonicalise to the category page | `SearchController` |
| Robots meta | `noindex` for search results with filters/destinations, drafts, shared trips, partner payment pages, all non-production hosts | `Seo::isNoindex()` |
| Open Graph / Twitter cards | Title, description, image, locale `en_IN` | `partials/seo.blade.php` |
| JSON-LD | Organization, WebSite + SearchAction, BreadcrumbList, FAQPage (home, planner, guides), Article (guides) | `Seo::allSchemas()` |
| Sitemap | `/sitemap.xml` (home, planner, guides, categories, legal); cached 1 h, cleared when guides change | `SeoController::sitemap` |
| robots.txt | Production: welcomes search and AI-answer crawlers (OAI-SearchBot, ChatGPT-User, PerplexityBot, ClaudeBot, Google-Extended, Bingbot…), blocks private paths; staging: blocks all. Option to block AI *training* crawlers only: `seo.allow_ai_training_bots` | `SeoController::robots` |
| llms.txt | `/llms.txt` summary and `/llms-full.txt` with guide text (an emerging convention, not a standard) | `SeoController` |
| Server-rendered HTML | All public pages are Blade (no client rendering), so crawlers that do not run JavaScript see the content | — |
| Guides (content) | Admin → SEO guides: title ≤60, meta ≤155, **Quick answer** block (AEO), Markdown body, FAQs, city/category → partner links + planner CTA | `SeoPage`, `GuideController` |
| AI drafts | Admin can generate a draft; it is saved as **draft** and must be reviewed before publishing | `SeoPageController::generate` |
| Trust signals | Legal pages, grievance officer, affiliate disclosure, "Sponsored" labels, no fake stats or reviews | — |
| Measurement | AI-referral traffic (chatgpt.com, perplexity.ai, gemini…) and AI crawler hits per bot in Admin → Analytics | `TrafficClassifier` |
| Verification | Google and Bing site-verification meta tags from Settings → seo | — |

## What you need to do

1. Set `APP_URL=https://trivcash.com` and `APP_ENV=production` (otherwise everything is `noindex`).
2. Verify the domain in **Google Search Console** and **Bing Webmaster Tools** (paste the codes in
   Settings → seo) and submit `https://trivcash.com/sitemap.xml` to both. Bing matters for GEO because
   several AI assistants use Bing's index.
3. Fill Settings → seo → `seo.same_as` with your official social profile URLs (comma separated).
4. Compile Tailwind instead of the Play CDN for speed (see deployment doc) and check Core Web Vitals.
5. Publish guides steadily. Start with high-intent pages and real detail:
   - "Hotels in {city} under ₹{budget}", "Where to stay in {city} with family"
   - "{A} to {B} by train / bus / flight — options and time"
   - "{N}-day {city} itinerary on ₹{budget}"
   Write the **Quick answer** as 2–4 plain sentences with specific numbers and dates; add 4–6 FAQs;
   add your own experience, photos and the "Updated" date. Do not mass-publish unedited AI text.
6. Earn mentions off-site (Reddit, Quora, YouTube, travel blogs, local news). AI assistants mostly
   cite sources that many others reference.
7. Watch Admin → Analytics → "AI assistants" and "Crawlers" monthly, and Search Console queries.
